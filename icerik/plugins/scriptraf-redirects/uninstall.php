<?php
/**
 * Eklenti silinince yönlendirme listesini ve bulunamayan sayfa kaydını kaldırır.
 *
 * @package ScriptRaf_Redirects
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}
delete_option( 'sr_settings_yonlendirme' );
delete_option( 'srrd_404' );
