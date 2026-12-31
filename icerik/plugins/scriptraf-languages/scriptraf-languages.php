<?php
/**
 * Plugin Name:       ScriptRaf Diller
 * Description:       Sitenize başka diller eklemenizi sağlar; her sayfanın her dilde ayrı içeriği olur.
 * Version:           1.1.1
 * Requires at least: 6.4
 * Requires PHP:      7.4
 * Author:            ScriptRaf
 * Author URI:        https://scriptraf.com
 * License:           GPL-2.0-or-later
 * Text Domain:       scriptraf-languages
 * Update URI:        https://scriptraf.com/scriptraf-languages
 *
 * Kavramlar:
 * - Ana dil (base): sitenin ilk dili. Dil kaydı olmayan her içerik ana dildedir; bu yüzden tek dilli siteye sonradan
 *   dil eklemek mevcut içeriğe dokunmaz. Ana dil silinemez.
 * - Varsayılan dil (default): adresinde önek olmayan dil (/iletisim). Diğerleri /en/contact gibi önekle açılır.
 * - Çeviri grubu (grp): aynı içeriğin dillerdeki karşılıkları. Bir grupta her dilden en fazla bir içerik olur.
 *
 * @package ScriptRaf_Languages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'SRL_FILE', __FILE__ );
define( 'SRL_DIR', plugin_dir_path( __FILE__ ) );
define( 'SRL_DB_VERSION', '1' );

require SRL_DIR . 'includes/core.php';
require SRL_DIR . 'includes/strings.php';
require SRL_DIR . 'includes/copy.php';
require SRL_DIR . 'includes/front.php';
if ( is_admin() ) {
	require SRL_DIR . 'includes/admin.php';
	require SRL_DIR . 'includes/screen.php';
}

/**
 * Çeviri tablosu: hangi içerik hangi dilde, hangi çeviri grubunda.
 */
function srl_install() {
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	dbDelta(
		"CREATE TABLE {$wpdb->prefix}sr_translations (
			object_type varchar(8) NOT NULL,
			object_id bigint(20) unsigned NOT NULL,
			lang varchar(12) NOT NULL,
			grp varchar(20) NOT NULL,
			PRIMARY KEY  (object_type,object_id),
			UNIQUE KEY grp_lang (object_type,grp,lang)
		) {$wpdb->get_charset_collate()};"
	);
	update_option( 'srl_db_version', SRL_DB_VERSION, true );
}
register_activation_hook( __FILE__, 'srl_install' );

add_action(
	'plugins_loaded',
	function () {
		if ( SRL_DB_VERSION !== get_option( 'srl_db_version' ) ) {
			srl_install();
		}
	}
);
