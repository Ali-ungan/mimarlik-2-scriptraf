<?php
/**
 * Arama sonuçları (dizine girmez: inc/seo.php).
 *
 * @package Mimarl_k_2
 */

get_header();
sr_component(
	'blog-liste',
	array(
		/* translators: %s: aranan kelime */
		'baslik' => sprintf( __( '“%s”', 'sr-mimarlik-2' ), get_search_query() ),
		/* translators: %s: sonuç sayısı */
		'etiket' => sprintf( _n( '%s sonuç', '%s sonuç', (int) $GLOBALS['wp_query']->found_posts, 'sr-mimarlik-2' ), number_format_i18n( (int) $GLOBALS['wp_query']->found_posts ) ),
	)
);
get_footer();
