<?php
/**
 * Blog sayfası (Ayarlar › Okuma'da "Yazılar sayfası" seçilen sayfa).
 *
 * @package Mimarl_k_2
 */

get_header();
$blog = (int) get_option( 'page_for_posts' );
sr_component(
	'blog-liste',
	array(
		'baslik'   => $blog ? get_the_title( $blog ) : __( 'Blog', 'sr-mimarlik-2' ),
		'aciklama' => $blog ? get_post_field( 'post_excerpt', $blog ) : '',
	)
);
get_footer();
