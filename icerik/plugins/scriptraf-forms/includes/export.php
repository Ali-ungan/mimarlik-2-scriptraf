<?php
/**
 * Gönderimleri dışa aktarma: Kopyala (TSV), CSV, Excel (XLSX) ve Yazdır/PDF. Panel süzgeci aynen uygulanır.
 * Dış kütüphane yok: XLSX, PHP'nin ZipArchive'i ile birkaç XML dosyasından üretilir.
 *
 * @package ScriptRaf_Forms
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action(
	'admin_post_srf_export',
	function () {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- nonce check_admin_referer ile doğrulanıyor.
		$form = srf_get_form( absint( $_GET['form'] ?? 0 ) );
		check_admin_referer( 'srf_export_' . ( $form ? $form->id : 0 ) );
		if ( ! $form || ! current_user_can( 'edit_pages' ) ) {
			wp_die( esc_html__( 'Bu işlem için yetkiniz yok.', 'scriptraf-forms' ), 403 );
		}
		$format = sanitize_key( $_GET['format'] ?? 'csv' );
		list( $items ) = srf_entries( $form->id, srf_filters( $_GET ) );
		// phpcs:enable

		$columns = srf_columns( $form, $items );
		$table   = array( array_merge( array( __( 'Tarih', 'scriptraf-forms' ) ), array_values( $columns ) ) );
		foreach ( $items as $item ) {
			$values  = wp_list_pluck( $item->rows, 'value', 'name' );
			$line    = array( mysql2date( 'd.m.Y H:i', $item->created_at ) );
			foreach ( array_keys( $columns ) as $key ) {
				$line[] = (string) ( $values[ $key ] ?? '' );
			}
			$table[] = $line;
		}
		$file = sanitize_file_name( get_bloginfo( 'name' ) . '-' . $form->title . '-' . wp_date( 'Y-m-d' ) );

		if ( 'print' === $format ) {
			srf_export_print( $form, $table );
		} elseif ( 'xlsx' === $format && class_exists( 'ZipArchive' ) ) {
			srf_export_xlsx( $table, $file );
		} else {
			srf_export_delimited( $table, $file, 'tsv' === $format ? "\t" : ',' );
		}
		exit;
	}
);

/**
 * CSV / TSV. CSV, Excel'in Türkçe karakterleri doğru açması için UTF-8 BOM ile başlar.
 *
 * @param array  $table     Satırlar (ilk satır başlık).
 * @param string $file      Dosya adı (uzantısız).
 * @param string $delimiter Ayraç.
 */
function srf_export_delimited( $table, $file, $delimiter ) {
	$tsv = "\t" === $delimiter;
	header( 'Content-Type: ' . ( $tsv ? 'text/plain' : 'text/csv' ) . '; charset=UTF-8' );
	if ( ! $tsv ) {
		header( 'Content-Disposition: attachment; filename="' . $file . '.csv"' );
	}
	$out = fopen( 'php://output', 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	if ( ! $tsv ) {
		fwrite( $out, "\xEF\xBB\xBF" ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	}
	foreach ( $table as $line ) {
		// Formül enjeksiyonu: =, +, -, @ ile başlayan hücre tablo programında komut gibi çalışmasın.
		$line = array_map( fn( $v ) => preg_match( '/^[=+\-@\t\r]/', $v ) ? "'" . $v : $v, $line );
		if ( $tsv ) {
			fwrite( $out, implode( "\t", array_map( fn( $v ) => str_replace( array( "\t", "\r", "\n" ), ' ', $v ), $line ) ) . "\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		} else {
			fputcsv( $out, $line, ',', '"', '' );
		}
	}
	fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions
}

/**
 * En küçük geçerli XLSX: hücreler satır içi metin, stil dosyası yok.
 *
 * @param array  $table Satırlar (ilk satır başlık).
 * @param string $file  Dosya adı (uzantısız).
 */
function srf_export_xlsx( $table, $file ) {
	$xml   = fn( $v ) => htmlspecialchars( preg_replace( '/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}]/u', '', $v ), ENT_XML1 | ENT_QUOTES, 'UTF-8' );
	$sheet = '';
	foreach ( $table as $r => $line ) {
		$sheet .= '<row r="' . ( $r + 1 ) . '">';
		foreach ( $line as $value ) {
			$sheet .= '<c t="inlineStr"><is><t xml:space="preserve">' . $xml( $value ) . '</t></is></c>';
		}
		$sheet .= '</row>';
	}

	$path = wp_tempnam( $file . '.xlsx' );
	$zip  = new ZipArchive();
	$zip->open( $path, ZipArchive::OVERWRITE );
	$zip->addFromString( '[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/></Types>' );
	$zip->addFromString( '_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>' );
	$zip->addFromString( 'xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="Gönderimler" sheetId="1" r:id="rId1"/></sheets></workbook>' );
	$zip->addFromString( 'xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/></Relationships>' );
	$zip->addFromString( 'xl/worksheets/sheet1.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>' . $sheet . '</sheetData></worksheet>' );
	$zip->close();

	header( 'Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' );
	header( 'Content-Disposition: attachment; filename="' . $file . '.xlsx"' );
	header( 'Content-Length: ' . filesize( $path ) );
	readfile( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	wp_delete_file( $path );
}

/**
 * Yazdırma görünümü: tarayıcının yazdır penceresinden kâğıda ya da PDF'e.
 *
 * @param object $form  Form.
 * @param array  $table Satırlar (ilk satır başlık).
 */
function srf_export_print( $form, $table ) {
	$head = array_shift( $table );
	?>
	<!DOCTYPE html>
	<html lang="tr">
	<head>
		<meta charset="utf-8">
		<title><?php echo esc_html( get_bloginfo( 'name' ) . ' – ' . $form->title ); ?></title>
		<style>
			@page { size: A4 landscape; margin: 12mm; }
			body { font: 12px/1.45 -apple-system, "Segoe UI", Roboto, Arial, sans-serif; color: #111; margin: 24px; }
			h1 { font-size: 18px; margin: 0 0 4px; }
			p { margin: 0 0 16px; color: #555; }
			table { width: 100%; border-collapse: collapse; }
			th, td { border: 1px solid #d5d8dc; padding: 6px 8px; text-align: left; vertical-align: top; word-break: break-word; }
			th { background: #f3f4f6; }
			tr { break-inside: avoid; }
		</style>
	</head>
	<body onload="window.print()">
		<h1><?php echo esc_html( $form->title ); ?></h1>
		<?php /* translators: 1: site adı, 2: gönderim sayısı, 3: tarih */ ?>
		<p><?php echo esc_html( sprintf( __( '%1$s · %2$s gönderim · %3$s', 'scriptraf-forms' ), get_bloginfo( 'name' ), number_format_i18n( count( $table ) ), wp_date( 'd.m.Y H:i' ) ) ); ?></p>
		<table>
			<thead><tr><?php foreach ( $head as $cell ) : ?><th><?php echo esc_html( $cell ); ?></th><?php endforeach; ?></tr></thead>
			<tbody>
				<?php foreach ( $table as $line ) : ?>
					<tr><?php foreach ( $line as $cell ) : ?><td><?php echo nl2br( esc_html( $cell ) ); ?></td><?php endforeach; ?></tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	</body>
	</html>
	<?php
}
