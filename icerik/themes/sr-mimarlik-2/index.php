<?php
/**
 * Yedek şablon: home.php / archive.php / search.php'nin karşılamadığı listeler aynı blog düzenini kullanır.
 *
 * @package Mimarl_k_2
 */

get_header();
sr_component( 'blog-liste', array( 'baslik' => wp_strip_all_tags( is_archive() ? get_the_archive_title() : get_bloginfo( 'name' ) ) ) );
get_footer();
