<?php
/**
 * Plugin Name:       ScriptRaf Formlar
 * Description:       İletişim ve başvuru formları kurar; gelen gönderimleri panelde listeler ve size e-postayla bildirir. Spam korumalıdır.
 * Version:           1.2.0
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            ScriptRaf
 * Author URI:        https://scriptraf.com
 * License:           GPL-2.0-or-later
 * Text Domain:       scriptraf-forms
 * Update URI:        https://scriptraf.com/scriptraf-forms
 *
 * @package ScriptRaf_Forms
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'SRF_FILE', __FILE__ );
define( 'SRF_DIR', plugin_dir_path( __FILE__ ) );
define( 'SRF_DB_VERSION', '1' );

require SRF_DIR . 'includes/mail.php';
require SRF_DIR . 'includes/render.php';
require SRF_DIR . 'includes/submit.php';
if ( is_admin() ) {
	require SRF_DIR . 'includes/admin.php';
	require SRF_DIR . 'includes/export.php';
}

/**
 * Tablolar: form tanımları ve gönderimler. Sürüm değişince dbDelta sütunları günceller.
 */
function srf_install() {
	global $wpdb;
	$charset = $wpdb->get_charset_collate();
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';

	dbDelta(
		"CREATE TABLE {$wpdb->prefix}sr_forms (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			title varchar(190) NOT NULL,
			form_html longtext NOT NULL,
			success_message text NOT NULL,
			recipients varchar(255) NOT NULL DEFAULT '',
			mail_subject varchar(255) NOT NULL DEFAULT '',
			mail_body longtext NOT NULL,
			send_autoreply tinyint(1) NOT NULL DEFAULT 1,
			autoreply_subject varchar(255) NOT NULL DEFAULT '',
			autoreply_body longtext NOT NULL,
			created_at datetime NOT NULL,
			updated_at datetime NOT NULL,
			PRIMARY KEY  (id)
		) $charset;
		CREATE TABLE {$wpdb->prefix}sr_form_entries (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			form_id bigint(20) unsigned NOT NULL,
			data longtext NOT NULL,
			created_at datetime NOT NULL,
			PRIMARY KEY  (id),
			KEY form_created (form_id,created_at)
		) $charset;"
	);
	update_option( 'srf_db_version', SRF_DB_VERSION, false );
}
register_activation_hook( __FILE__, 'srf_install' );

add_action(
	'plugins_loaded',
	function () {
		if ( SRF_DB_VERSION !== get_option( 'srf_db_version' ) ) {
			srf_install();
		}
	}
);

/**
 * Tek form tanımı.
 *
 * @param int $id Form kimliği.
 * @return object|null
 */
function srf_get_form( $id ) {
	global $wpdb;

	return $id ? $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}sr_forms WHERE id = %d", $id ) ) : null; // phpcs:ignore WordPress.DB.DirectDatabaseQuery
}

/**
 * Genel form ayarları (Formlar › Ayarlar), varsayılanlarıyla.
 *
 * @return array
 */
function srf_settings() {
	$saved = get_option( 'srf_settings', array() );

	return wp_parse_args(
		is_array( $saved ) ? $saved : array(),
		array(
			'recipients'  => 'info@scriptraf.com', // Varsayılan alıcı; müşteri Formlar › Ayarlar'dan değiştirir.
			'logo'        => 0,
			'rate_limit'  => 5,
			'min_seconds' => 3,
		)
	);
}

// Ziyaretçinin gördüğü metinler Diller › Sabit metinler ekranında çevrilebilir.
add_filter( 'scriptraf/languages/string_files', fn( $files ) => array_merge( $files, array( SRF_DIR . 'includes/render.php', SRF_DIR . 'includes/submit.php', SRF_DIR . 'includes/mail.php' ) ) );

// Demo modunda (scriptraf-demo) bu uçlar engellenmez: gönderim demo davranışını kendisi uygular, dışa aktarma yalnız okur.
add_filter(
	'scriptraf/demo/safe_actions',
	function ( $actions ) {
		return array_merge( $actions, array( 'srf_submit', 'srf_export' ) );
	}
);
