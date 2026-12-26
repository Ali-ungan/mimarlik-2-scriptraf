<?php
/**
 * Plugin Name:       ScriptRaf SVG
 * Description:       Ortamlar'a SVG (vektörel logo ve simge) yüklemenizi sağlar; dosyalar yüklenirken güvenlik için temizlenir.
 * Version:           1.1.0
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            ScriptRaf
 * Author URI:        https://scriptraf.com
 * License:           GPL-2.0-or-later
 * Text Domain:       scriptraf-svg
 * Update URI:        https://scriptraf.com/scriptraf-svg
 *
 * @package ScriptRaf_SVG
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * SVG'de silinen öğeler (içerikleriyle birlikte).
 */
const SRSVG_DROP = array( 'script', 'foreignobject', 'iframe', 'embed', 'object', 'audio', 'video', 'handler', 'listener', 'set', 'animate' );

add_filter(
	'upload_mimes',
	function ( $mimes ) {
		if ( current_user_can( 'upload_files' ) ) {
			$mimes['svg'] = 'image/svg+xml';
		}
		return $mimes;
	}
);

// WordPress SVG'nin türünü içerikten tanıyamaz; uzantı .svg ise türü kabul eder.
add_filter(
	'wp_check_filetype_and_ext',
	function ( $data, $file, $filename ) {
		if ( 'svg' === strtolower( pathinfo( $filename, PATHINFO_EXTENSION ) ) && current_user_can( 'upload_files' ) ) {
			$data['ext']  = 'svg';
			$data['type'] = 'image/svg+xml';
		}
		return $data;
	},
	10,
	3
);

/**
 * Yüklenen SVG'yi temizler; temizlenemiyorsa yüklemeyi reddeder.
 *
 * @param array $file Yükleme bilgisi.
 * @return array
 */
function srsvg_prefilter( $file ) {
	if ( empty( $file['tmp_name'] ) || 'svg' !== strtolower( pathinfo( (string) $file['name'], PATHINFO_EXTENSION ) ) ) {
		return $file;
	}
	$clean = srsvg_sanitize( (string) file_get_contents( $file['tmp_name'] ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	if ( false === $clean ) {
		$file['error'] = __( 'Bu SVG dosyası güvenli değil ya da bozuk; yüklenmedi.', 'scriptraf-svg' );
		return $file;
	}
	file_put_contents( $file['tmp_name'], $clean ); // phpcs:ignore WordPress.WP.AlternativeFunctions

	return $file;
}
add_filter( 'wp_handle_upload_prefilter', 'srsvg_prefilter' );

/**
 * SVG içeriğini temizler.
 *
 * @param string $svg Ham SVG.
 * @return string|false Temiz SVG; güvensiz ya da okunamıyorsa false.
 */
function srsvg_sanitize( $svg ) {
	// DOCTYPE/ENTITY ile dış dosya okuma (XXE) ve "billion laughs" saldırılarına kapı kapalı.
	if ( '' === trim( $svg ) || preg_match( '/<!(DOCTYPE|ENTITY)/i', $svg ) ) {
		return false;
	}

	$dom      = new DOMDocument();
	$previous = libxml_use_internal_errors( true );
	$loaded   = $dom->loadXML( $svg, LIBXML_NONET );
	libxml_use_internal_errors( $previous );
	if ( ! $loaded || ! $dom->documentElement || 'svg' !== strtolower( $dom->documentElement->localName ) ) {
		return false;
	}

	$xpath = new DOMXPath( $dom );
	foreach ( iterator_to_array( $xpath->query( '//*' ) ) as $node ) {
		if ( in_array( strtolower( $node->localName ), SRSVG_DROP, true ) ) {
			$node->parentNode->removeChild( $node );
			continue;
		}
		foreach ( iterator_to_array( $node->attributes ) as $attr ) {
			$name  = strtolower( $attr->localName );
			$value = strtolower( preg_replace( '/\s+/', '', $attr->value ) );
			$bad   = 0 === strpos( $name, 'on' )
				|| false !== strpos( $value, 'javascript:' )
				|| ( 'href' === $name && '' !== $value && '#' !== $value[0] )
				|| ( 'style' === $name && false !== strpos( $value, 'url(' ) && false === strpos( $value, 'url(#' ) );
			if ( $bad ) {
				$node->removeAttributeNode( $attr );
			}
		}
	}
	foreach ( iterator_to_array( $xpath->query( '//processing-instruction()' ) ) as $pi ) {
		$pi->parentNode->removeChild( $pi );
	}

	return $dom->saveXML( $dom->documentElement );
}

/**
 * SVG'nin doğal boyutu: viewBox, yoksa width/height öznitelikleri. Tema <img width height> basabilsin, sayfa kaymasın (CLS).
 *
 * @param string $file Dosya yolu.
 * @return int[]|null [genişlik, yükseklik]
 */
function srsvg_size( $file ) {
	$svg = is_readable( $file ) ? (string) file_get_contents( $file, false, null, 0, 4096 ) : ''; // phpcs:ignore WordPress.WP.AlternativeFunctions
	if ( ! preg_match( '/<svg\b[^>]*>/i', $svg, $tag ) ) {
		return null;
	}
	if ( preg_match( '/\bviewBox=["\']\s*[-\d.]+[\s,]+[-\d.]+[\s,]+([\d.]+)[\s,]+([\d.]+)/i', $tag[0], $box ) ) {
		$size = array( (float) $box[1], (float) $box[2] );
	} elseif ( preg_match( '/\bwidth=["\']([\d.]+)/i', $tag[0], $w ) && preg_match( '/\bheight=["\']([\d.]+)/i', $tag[0], $h ) ) {
		$size = array( (float) $w[1], (float) $h[1] );
	} else {
		return null;
	}

	return $size[0] > 0 && $size[1] > 0 ? array( (int) round( $size[0] ), (int) round( $size[1] ) ) : null;
}

/**
 * Ek verisine SVG boyutunu ekler (yüklenirken kaydedilir; eski yüklemelerde okunurken tamamlanır).
 *
 * @param array|false $meta Ek verisi.
 * @param int         $id   Ek kimliği.
 * @return array|false
 */
function srsvg_meta( $meta, $id ) {
	if ( ! empty( $meta['width'] ) || 'image/svg+xml' !== get_post_mime_type( $id ) ) {
		return $meta;
	}
	$size = srsvg_size( (string) get_attached_file( $id ) );
	if ( $size ) {
		$meta           = is_array( $meta ) ? $meta : array();
		$meta['width']  = $size[0];
		$meta['height'] = $size[1];
	}

	return $meta;
}
add_filter( 'wp_generate_attachment_metadata', 'srsvg_meta', 10, 2 );
add_filter( 'wp_get_attachment_metadata', 'srsvg_meta', 10, 2 );

// Medya kütüphanesinde SVG önizlemesi 0×0 görünmesin.
add_action(
	'admin_head',
	function () {
		echo '<style>.attachment-preview img[src$=".svg"], .media-icon img[src$=".svg"], img.attachment-post-thumbnail[src$=".svg"] { width: 100%; height: auto; }</style>';
	}
);
