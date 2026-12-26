<?php
/**
 * Eklenti silinince dil kayıtları kalkar; çeviri olarak oluşturulan sayfa ve yazılar silinmez.
 *
 * @package ScriptRaf_Languages
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

global $wpdb;
$srl_settings = get_option( 'srl_settings', array() );
foreach ( array_keys( (array) ( $srl_settings['langs'] ?? array() ) ) as $srl_slug ) {
	delete_option( 'srl_strings_' . $srl_slug );
}
delete_option( 'srl_settings' );
delete_option( 'srl_slugs' );
delete_option( 'srl_db_version' );
$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}sr_translations" ); // phpcs:ignore WordPress.DB
