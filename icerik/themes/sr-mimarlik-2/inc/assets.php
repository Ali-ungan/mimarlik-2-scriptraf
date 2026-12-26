<?php
/**
 * Tema asset'leri. Sürüm = dosya değiştirilme zamanı (önbellek kendiliğinden tazelenir).
 *
 * @package Mimarl_k_2
 */

add_action(
	'wp_enqueue_scripts',
	function () {
		$css = 'assets/dist/app.css';
		$js  = 'assets/js/app.js';

		wp_enqueue_style( 'sr-mimarlik-2', get_theme_file_uri( $css ), array(), (string) filemtime( get_theme_file_path( $css ) ) );
		wp_enqueue_script( 'sr-mimarlik-2', get_theme_file_uri( $js ), array(), (string) filemtime( get_theme_file_path( $js ) ), array( 'in_footer' => true, 'strategy' => 'defer' ) );

		// Tema blok kullanmıyor: blok kütüphanesinin stilleri yüklenmez.
		wp_dequeue_style( 'wp-block-library' );
		wp_dequeue_style( 'classic-theme-styles' );
		wp_dequeue_style( 'global-styles' );
	},
	20
);

// Sora, CSS indirilip çözülmeden önce istenir: metin ilk boyamada doğru yazıyla çıkar, font değişimi sayfayı kaydırmaz.
// Başlıklar 200, gövde 300 kullanır. Adres CSS'teki url() ile birebir aynı olmalı (sürümsüz).
add_filter(
	'wp_preload_resources',
	function ( $resources ) {
		foreach ( array( 'extralight', 'light' ) as $kalinlik ) {
			$resources[] = array(
				'href'        => get_theme_file_uri( 'assets/fonts/sora-' . $kalinlik . '.woff2' ),
				'as'          => 'font',
				'type'        => 'font/woff2',
				'crossorigin' => 'anonymous',
			);
		}
		return $resources;
	}
);
