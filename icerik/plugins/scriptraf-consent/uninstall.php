<?php
/**
 * Eklenti silinince izleme kodlarını ve çerez bandı metinlerini (bütün dillerde) kaldırır.
 *
 * @package ScriptRaf_Consent
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}
global $wpdb;
$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name IN ( 'sr_settings_izleme', 'sr_settings_cerez' ) OR option_name LIKE 'sr\\_settings\\_cerez\\_\\_%'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
