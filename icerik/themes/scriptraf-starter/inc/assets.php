<?php
/**
 * Tema asset'leri. Sürüm = dosya değiştirilme zamanı (önbellek kendiliğinden tazelenir).
 *
 * @package ScriptRaf_Starter
 */

add_action(
	'wp_enqueue_scripts',
	function () {
		$css = 'assets/dist/app.css';
		$js  = 'assets/js/app.js';

		wp_enqueue_style( 'scriptraf-starter', get_theme_file_uri( $css ), array(), (string) filemtime( get_theme_file_path( $css ) ) );
		wp_enqueue_script( 'scriptraf-starter', get_theme_file_uri( $js ), array(), (string) filemtime( get_theme_file_path( $js ) ), array( 'in_footer' => true, 'strategy' => 'defer' ) );

		// Tema blok kullanmıyor: blok kütüphanesinin stilleri yüklenmez.
		wp_dequeue_style( 'wp-block-library' );
		wp_dequeue_style( 'classic-theme-styles' );
		wp_dequeue_style( 'global-styles' );
	},
	20
);
