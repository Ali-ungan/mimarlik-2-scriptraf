<?php
/**
 * Mail şablonları: varsayılanlar, yer tutucular ve gönderim.
 *
 * Yer tutucular: {{logo}} {{form_name}} {{site_name}} {{date}} {{year}} {{fields}} {{field.alan_adi}} {{alan_adi}}.
 *
 * @package ScriptRaf_Forms
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Yöneticiye giden bildirimin varsayılan şablonu.
 *
 * @return string
 */
function srf_default_mail_body() {
	return <<<'HTML'
<!DOCTYPE html>
<html lang="tr">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>{{form_name}}</title>
	<style>
	body{margin:0;padding:24px 0;background:#f3f4f6;font-family:-apple-system,'Segoe UI',Roboto,Arial,sans-serif;-webkit-text-size-adjust:100%;}
	table{border-collapse:collapse;border-spacing:0;}
	img{border:0;display:block;max-width:100%;height:auto;}
	.container{max-width:600px;width:100%;margin:0 auto;background:#fff;border-radius:12px;overflow:hidden;}
	.header{text-align:center;padding:28px 20px 8px;}
	.logo{width:150px;max-width:80%;margin:0 auto;}
	.content{padding:24px 32px;color:#1f2937;}
	.content h2{margin:0 0 20px;font-size:20px;font-weight:600;color:#111827;}
	.table{width:100%;}
	.table td{padding:10px 4px;border-bottom:1px solid #e5e7eb;vertical-align:top;}
	.label{width:40%;font-size:14px;font-weight:600;color:#374151;}
	.value{font-size:15px;color:#4b5563;word-break:break-word;}
	@media only screen and (max-width:600px){.content{padding:20px;}.table td{display:block;width:100%;padding:4px 0;border:0;}.table tr{display:block;padding:10px 0;border-bottom:1px solid #e5e7eb;}}
	</style>
</head>
<body>
	<div class="container">
		<div class="header">{{logo}}</div>
		<div class="content">
			<h2>{{form_name}}</h2>
			<table class="table">
				<tr><td class="label">Tarih</td><td class="value">{{date}}</td></tr>
				{{fields}}
			</table>
		</div>
	</div>
</body>
</html>
HTML;
}

/**
 * Formu dolduran kişiye giden teşekkür mailinin varsayılan şablonu.
 *
 * @return string
 */
function srf_default_autoreply_body() {
	return <<<'HTML'
<!DOCTYPE html>
<html lang="tr">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>{{site_name}}</title>
	<style>
	body{margin:0;padding:24px 0;background:#f3f4f6;font-family:-apple-system,'Segoe UI',Roboto,Arial,sans-serif;-webkit-text-size-adjust:100%;}
	img{border:0;display:block;max-width:100%;height:auto;}
	.container{max-width:600px;width:100%;margin:0 auto;background:#fff;border-radius:12px;overflow:hidden;}
	.header{text-align:center;padding:28px 20px 8px;}
	.logo{width:150px;max-width:60%;margin:0 auto;}
	.content{padding:24px 32px;color:#1f2937;}
	.content h2{margin:0 0 18px;font-size:20px;font-weight:600;color:#111827;}
	.content p{margin:0 0 16px;font-size:15px;line-height:1.6;color:#4b5563;}
	@media only screen and (max-width:600px){.content{padding:20px;}}
	</style>
</head>
<body>
	<div class="container">
		<div class="header">{{logo}}</div>
		<div class="content">
			<h2>Mesajınızı aldık, teşekkürler!</h2>
			<p>Web sitemiz üzerinden gönderdiğiniz form bize ulaştı. En kısa sürede sizinle iletişime geçeceğiz.</p>
			<p>Saygılarımızla,<br><strong>{{site_name}}</strong></p>
		</div>
	</div>
</body>
</html>
HTML;
}

/**
 * Şablondaki yer tutucuları doldurur. Değerler escape edilir; bilinmeyen yer tutucular silinir.
 *
 * @param string $template Şablon.
 * @param array  $context  form_name, date (Y-m-d H:i:s), rows.
 * @param bool   $html     false ise düz metin (konu satırı).
 * @return string
 */
function srf_render_template( $template, $context, $html = true ) {
	$esc  = $html ? 'esc_html' : 'wp_strip_all_tags';
	$map  = array();
	$rows = '';
	foreach ( $context['rows'] as $row ) {
		$value                                = '' !== $row['value'] ? $row['value'] : '—';
		$map[ '{{' . $row['name'] . '}}' ]       = $esc( $row['value'] );
		$map[ '{{field.' . $row['name'] . '}}' ] = $esc( $row['value'] );
		$rows                                .= '<tr><td class="label">' . esc_html( $row['label'] ) . '</td><td class="value">' . nl2br( esc_html( $value ) ) . '</td></tr>';
	}

	// Ayrılmış adlar aynı adlı form alanından önce gelir.
	$logo = (int) srf_settings()['logo'];
	$logo = $logo ? wp_get_attachment_image_url( $logo, 'medium' ) : get_site_icon_url( 192 );

	$map['{{form_name}}'] = $esc( $context['form_name'] );
	$map['{{site_name}}'] = $esc( get_bloginfo( 'name' ) );
	$map['{{date}}']      = $esc( mysql2date( 'd.m.Y H:i', $context['date'] ) );
	$map['{{year}}']      = wp_date( 'Y' );
	$map['{{fields}}']    = $html ? $rows : '';
	$map['{{logo}}']      = $html && $logo ? '<img class="logo" src="' . esc_url( $logo ) . '" alt="' . esc_attr( get_bloginfo( 'name' ) ) . '">' : '';

	$out = preg_replace( '/\{\{\s*[\w.\-]+\s*\}\}/', '', strtr( $template, $map ) );
	if ( ! $html ) {
		return trim( preg_replace( '/\s+/u', ' ', $out ) );
	}
	// Alt satır şablonda değil: panelde şablon değiştirilse de her iki mailin sonunda durur.
	$footer = '<div style="max-width:600px;margin:0 auto;padding:16px;text-align:center;font-family:-apple-system,\'Segoe UI\',Roboto,Arial,sans-serif;font-size:13px;color:#9ca3af;"><strong><a href="https://scriptraf.com" style="color:#6b7280;text-decoration:none;">ScriptRaf</a></strong> - Tüm hakları saklıdır - ' . wp_date( 'Y' ) . '</div>';

	return false !== stripos( $out, '</body>' ) ? preg_replace( '#</body>#i', $footer . '</body>', $out, 1 ) : $out . $footer;
}

/**
 * Yöneticiye bildirim ve isteğe bağlı teşekkür maili.
 *
 * @param object $form     Form tanımı.
 * @param array  $rows     Etiket/değer satırları.
 * @param string $reply_to Doldurana ait e-posta.
 * @param string $date     Gönderim zamanı (yerel, Y-m-d H:i:s).
 */
function srf_mail( $form, $rows, $reply_to, $date ) {
	$context = array(
		'form_name' => $form->title,
		'date'      => $date,
		'rows'      => $rows,
	);
	$headers = array( 'Content-Type: text/html; charset=UTF-8' );
	$to      = '' !== $form->recipients ? $form->recipients : srf_settings()['recipients'];
	$subject = '' !== $form->mail_subject ? srf_render_template( $form->mail_subject, $context, false ) : '';

	wp_mail(
		$to,
		'' !== $subject ? $subject : sprintf( /* srl:panel */ /* translators: %s: form adı */ __( 'Yeni form kaydı: %s', 'scriptraf-forms' ), $form->title ),
		srf_render_template( '' !== $form->mail_body ? $form->mail_body : srf_default_mail_body(), $context ),
		$reply_to ? array_merge( $headers, array( 'Reply-To: ' . $reply_to ) ) : $headers
	);

	if ( ! $form->send_autoreply || '' === $reply_to ) {
		return;
	}
	$subject = '' !== $form->autoreply_subject ? srf_render_template( $form->autoreply_subject, $context, false ) : '';
	wp_mail(
		$reply_to,
		'' !== $subject ? $subject : sprintf( /* translators: %s: site adı */ __( '%s | Mesajınızı aldık', 'scriptraf-forms' ), get_bloginfo( 'name' ) ),
		srf_render_template( '' !== $form->autoreply_body ? $form->autoreply_body : srf_default_autoreply_body(), $context ),
		$headers
	);
}
