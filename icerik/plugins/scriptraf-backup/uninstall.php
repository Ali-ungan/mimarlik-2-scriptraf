<?php
/**
 * Eklenti silinince sunucudaki yedekler de silinir: içlerinde veritabanı ve kişisel veri var, sahipsiz kalmamalı.
 *
 * @package ScriptRaf_Backup
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

require_once __DIR__ . '/includes/motor.php';

srbk_iptal();
$srbk_klasor = srbk_klasor();
if ( ! is_wp_error( $srbk_klasor ) ) {
	foreach ( array_merge( (array) glob( $srbk_klasor . '*' ), (array) glob( $srbk_klasor . '.htaccess' ) ) as $srbk_dosya ) {
		wp_delete_file( $srbk_dosya );
	}
	@rmdir( $srbk_klasor ); // phpcs:ignore WordPress.PHP.NoSilencedErrors, WordPress.WP.AlternativeFunctions
}
delete_option( 'srbk_is' );
delete_transient( 'srbk_kilit' );
