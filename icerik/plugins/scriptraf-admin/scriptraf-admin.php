<?php
/**
 * Plugin Name:       ScriptRaf Yönetim
 * Description:       Panelin ScriptRaf görünümü, giriş ekranı ve başlangıç sayfası.
 * Version:           1.2.0
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            ScriptRaf
 * Author URI:        https://scriptraf.com
 * License:           GPL-2.0-or-later
 * Text Domain:       scriptraf-admin
 * Update URI:        https://scriptraf.com/scriptraf-admin
 *
 * @package ScriptRaf_Admin
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'SRA_DIR', plugin_dir_path( __FILE__ ) );
define( 'SRA_URL', plugin_dir_url( __FILE__ ) );

// Panelden tema/eklenti kodu düzenlenmez: tek yanlış kayıt siteyi kapatır.
if ( ! defined( 'DISALLOW_FILE_EDIT' ) ) {
	define( 'DISALLOW_FILE_EDIT', true );
}

require_once SRA_DIR . 'includes/marka.php';
require_once SRA_DIR . 'includes/pano.php';
require_once SRA_DIR . 'includes/sade.php';
require_once SRA_DIR . 'includes/yayin.php';
require_once SRA_DIR . 'includes/kilavuz.php';

/* -------------------------------------------------------------------------
 * Giriş ekranı
 * ---------------------------------------------------------------------- */

add_action(
	'login_enqueue_scripts',
	function () {
		sra_enqueue( 'scriptraf-login', 'login.css', array( 'login' ) );

		/**
		 * Giriş ekranındaki logo. Tema müşterinin logosunu verebilir; boşsa ScriptRaf logosu görünür.
		 *
		 * @param string $url Görsel adresi.
		 */
		$logo = (string) apply_filters( 'scriptraf/admin/login_logo', '' );
		$logo = '' !== $logo ? $logo : SRA_URL . 'assets/img/logo.svg';
		wp_add_inline_style( 'scriptraf-login', '.login h1 a { background-image: url("' . esc_url( $logo ) . '"); }' );
	}
);
add_filter( 'login_display_language_dropdown', '__return_false' );
add_filter(
	'login_headerurl',
	function () { // 'home_url' doğrudan verilirse varsayılan adresi yol sanıp ekler.
		return home_url( '/' );
	}
);
add_filter(
	'login_headertext',
	function () {
		return get_bloginfo( 'name' );
	}
);
add_action(
	'login_footer',
	function () {
		echo '<p class="sr-login-credit">' . wp_kses_post( sprintf( /* translators: %s: ScriptRaf bağlantısı */ __( '%s ile hazırlandı', 'scriptraf-admin' ), '<a href="https://scriptraf.com" target="_blank" rel="noopener">ScriptRaf</a>' ) ) . '</p>';
	}
);

/* -------------------------------------------------------------------------
 * Düzenleyici: blok düzenleyici varsayılan olarak kapalı
 * ---------------------------------------------------------------------- */

add_filter(
	'use_block_editor_for_post_type',
	function ( $use, $post_type ) {
		/**
		 * Bir içerik türünde blok düzenleyiciyi açmak için true döndürün.
		 *
		 * @param bool   $use       Varsayılan false.
		 * @param string $post_type İçerik türü.
		 */
		return (bool) apply_filters( 'scriptraf/admin/block_editor', false, $post_type );
	},
	10,
	2
);
add_filter( 'use_widgets_block_editor', '__return_false' );

// Seyrek kullanılan kutular her açılışta kapalı gelir; gereken kutu başlığına tıklanıp açılır.
add_action(
	'current_screen',
	function ( $screen ) {
		if ( 'post' !== $screen->base ) {
			return;
		}
		add_filter(
			'get_user_option_closedpostboxes_' . $screen->id,
			function ( $closed ) {
				/**
				 * Düzenleme ekranında kapalı başlayan kutular.
				 *
				 * @param string[] $boxes Kutu kimlikleri.
				 */
				$boxes = (array) apply_filters( 'scriptraf/admin/closed_boxes', array( 'pageparentdiv', 'postcustom', 'slugdiv', 'authordiv', 'revisionsdiv', 'commentstatusdiv', 'trackbacksdiv', 'srl-box' ) );

				return array_values( array_unique( array_merge( is_array( $closed ) ? $closed : array(), $boxes ) ) );
			}
		);
	}
);

/* -------------------------------------------------------------------------
 * Yorumlar: Ayarlar › Tartışma'dan açılıp kapatılır (varsayılan kapalı)
 * ---------------------------------------------------------------------- */

add_action(
	'admin_init',
	function () {
		register_setting( 'discussion', 'sra_disable_comments', array( 'type' => 'boolean', 'sanitize_callback' => 'rest_sanitize_boolean', 'default' => true ) );
		add_settings_field(
			'sra_disable_comments',
			__( 'Yorumlar', 'scriptraf-admin' ),
			function () {
				printf(
					'<label><input type="checkbox" name="sra_disable_comments" value="1" %s> %s</label>',
					checked( sra_comments_disabled(), true, false ),
					esc_html__( 'Sitede yorumları tamamen kapat (menü, form ve eski yorumlar gizlenir)', 'scriptraf-admin' )
				);
			},
			'discussion',
			'default'
		);
	}
);

/**
 * @return bool
 */
function sra_comments_disabled() {
	return (bool) get_option( 'sra_disable_comments', true );
}

add_action(
	'init',
	function () {
		if ( ! sra_comments_disabled() ) {
			return;
		}
		foreach ( get_post_types() as $type ) {
			remove_post_type_support( $type, 'comments' );
			remove_post_type_support( $type, 'trackbacks' );
		}
		add_filter( 'comments_open', '__return_false', 20 );
		add_filter( 'pings_open', '__return_false', 20 );
		add_filter( 'comments_array', '__return_empty_array', 10 );
		add_action(
			'admin_menu',
			function () {
				remove_menu_page( 'edit-comments.php' );
			}
		);
		add_action(
			'admin_bar_menu',
			function ( $bar ) {
				$bar->remove_node( 'comments' );
			},
			99
		);
		add_action(
			'wp_dashboard_setup',
			function () {
				remove_meta_box( 'dashboard_recent_comments', 'dashboard', 'normal' );
			}
		);
	},
	100
);
