<?php
/**
 * Mimarlık 2 — yalnız dosyaları yükler; iş inc/ altındadır.
 *
 * @package Mimarl_k_2
 */

require get_theme_file_path( 'inc/setup.php' );
require get_theme_file_path( 'inc/assets.php' );
require get_theme_file_path( 'inc/helpers.php' );
require get_theme_file_path( 'inc/post-types.php' );
require get_theme_file_path( 'inc/seo.php' );
require get_theme_file_path( 'inc/license.php' );
require get_theme_file_path( 'inc/compat.php' );

// Panel › Kılavuz (scriptraf-admin gösterir).
add_filter( 'scriptraf/kilavuz', fn( $k ) => $k + require get_theme_file_path( 'kilavuz/konular.php' ) );
