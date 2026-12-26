<?php
/**
 * Kategori, etiket ve tarih arşivi: her biri kendi başlığı ve açıklamasıyla dizinlenen bir sayfadır.
 *
 * @package Mimarl_k_2
 */

get_header();
if ( is_category() ) {
	$etiket = __( 'Kategori', 'sr-mimarlik-2' );
} elseif ( is_tag() ) {
	$etiket = __( 'Etiket', 'sr-mimarlik-2' );
} else {
	$etiket = __( 'Arşiv', 'sr-mimarlik-2' );
}
sr_component(
	'blog-liste',
	array(
		'baslik'   => wp_strip_all_tags( get_the_archive_title() ),
		'aciklama' => get_the_archive_description(),
		'etiket'   => $etiket,
	)
);
get_footer();
