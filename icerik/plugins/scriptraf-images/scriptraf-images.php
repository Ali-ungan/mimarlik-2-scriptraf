<?php
/**
 * Plugin Name:       ScriptRaf Görsel Küçültme
 * Description:       Yüklediğiniz fotoğrafları siteye uygun boyuta küçültür ve sayfalarda kullanılan kopyalarını WebP biçiminde üretir; siteniz daha hızlı açılır. Ayar gerektirmez.
 * Version:           1.0.0
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            ScriptRaf
 * Author URI:        https://scriptraf.com
 * License:           GPL-2.0-or-later
 * Text Domain:       scriptraf-images
 * Update URI:        https://scriptraf.com/scriptraf-images
 *
 * Yalnız yeni yüklemeleri etkiler; asıl dosya da saklanır (WordPress "-scaled" kopyayı kullanır).
 *
 * @package ScriptRaf_Images
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Kenarı 2048 pikseli aşan fotoğraf bu boyuta indirilir (WordPress varsayılanı 2560).
add_filter( 'big_image_size_threshold', fn() => 2048 );

// JPEG ve PNG'nin sayfada kullanılan kopyaları WebP olur; sunucu WebP yazamıyorsa hiçbir şey değişmez.
add_filter(
	'image_editor_output_format',
	function ( $formats ) {
		if ( wp_image_editor_supports( array( 'mime_type' => 'image/webp' ) ) ) {
			$formats['image/jpeg'] = 'image/webp';
			$formats['image/png']  = 'image/webp';
		}
		return $formats;
	}
);
