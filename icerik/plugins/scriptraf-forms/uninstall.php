<?php
/**
 * Eklenti silinince formlar, gönderimler ve ayarlar kaldırılır.
 *
 * @package ScriptRaf_Forms
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

global $wpdb;
$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}sr_form_entries, {$wpdb->prefix}sr_forms" ); // phpcs:ignore WordPress.DB
delete_option( 'srf_settings' );
delete_option( 'srf_db_version' );
