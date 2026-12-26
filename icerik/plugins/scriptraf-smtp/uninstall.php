<?php
/**
 * Eklenti silinince ayarları ve günlüğü kaldırır.
 *
 * @package ScriptRaf_SMTP
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}
delete_option( 'srs_settings' );
delete_option( 'srs_log' );
