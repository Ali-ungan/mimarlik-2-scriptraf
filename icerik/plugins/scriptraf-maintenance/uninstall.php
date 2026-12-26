<?php
/**
 * Eklenti silinince bakım ayarlarını kaldırır.
 *
 * @package ScriptRaf_Maintenance
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}
delete_option( 'sr_settings_bakim' );
