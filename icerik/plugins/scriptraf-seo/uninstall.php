<?php
/**
 * Eklenti silinince SEO ayarlarını (bütün dillerde) ve sayfalardaki SEO alanlarını kaldırır.
 *
 * @package ScriptRaf_SEO
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}
global $wpdb;
$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name = 'sr_settings_seo' OR option_name LIKE 'sr\\_settings\\_seo\\_\\_%'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
$wpdb->query( "DELETE FROM {$wpdb->postmeta} WHERE meta_key IN ( '_sr_seo_baslik', '_sr_seo_aciklama', '_sr_seo_gorsel', '_sr_seo_gizle', '_sr_seo_odak', '_sr_seo_sosyal_baslik', '_sr_seo_nofollow', '_sr_seo_kanonik' )" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
$wpdb->query( "DELETE FROM {$wpdb->termmeta} WHERE meta_key IN ( '_sr_seo_baslik', '_sr_seo_aciklama', '_sr_seo_gizle' )" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
