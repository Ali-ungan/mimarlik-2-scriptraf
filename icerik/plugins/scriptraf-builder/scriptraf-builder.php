<?php
/**
 * Plugin Name:       ScriptRaf Builder
 * Description:       Sayfaları hazır bölümlerden (modüllerden) kurmanızı ve site ayarlarını tek yerden yönetmenizi sağlar.
 * Version:           1.1.0
 * Requires at least: 6.4
 * Requires PHP:      7.4
 * Author:            ScriptRaf
 * Author URI:        https://scriptraf.com
 * License:           GPL-2.0-or-later
 * Text Domain:       scriptraf-builder
 * Update URI:        https://scriptraf.com/scriptraf-builder
 *
 * @package ScriptRaf_Builder
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'SRB_FILE', __FILE__ );
define( 'SRB_DIR', plugin_dir_path( __FILE__ ) );

require SRB_DIR . 'includes/schema.php';
require SRB_DIR . 'includes/values.php';
require SRB_DIR . 'includes/api.php';
if ( is_admin() ) {
	require SRB_DIR . 'includes/fields.php';
	require SRB_DIR . 'includes/admin.php';
}
