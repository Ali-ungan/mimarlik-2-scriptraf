<?php
/**
 * Plugin Name:       ScriptRaf Önbellek
 * Description:       Sayfalarınızın hazır kopyasını saklar; ziyaretçiler siteyi çok daha hızlı açar. Ayar gerektirmez: içerik ya da ayar değiştirdiğinizde önbellek kendiliğinden yenilenir. Kodlara (JS/CSS) dokunmaz, site işlevlerini bozmaz.
 * Version:           1.0.0
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            ScriptRaf
 * Author URI:        https://scriptraf.com
 * License:           GPL-2.0-or-later
 * Text Domain:       scriptraf-cache
 * Update URI:        https://scriptraf.com/scriptraf-cache
 *
 * Yalnız sayfa önbelleği: giriş yapmamış ziyaretçiye giden HTML <içerik>/cache/scriptraf/'a yazılır,
 * sonraki istekte advanced-cache.php (→ serve.php) WordPress'i yüklemeden verir.
 * Önbelleğe girmez: giriş yapmış kullanıcı, POST, sorgu parametreli adres, arama, 404, akış, önizleme,
 * şifreli yazı, DONOTCACHEPAGE (WooCommerce sepet/ödeme), çerez yazan sayfa, 200 dışı yanıt.
 * Her içerik/ayar değişikliğinde bütün önbellek silinir (modüller başka sayfaların içeriğini de gösterir).
 *
 * @package ScriptRaf_Cache
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/key.php';

define( 'SRCH_MARK', 'ScriptRaf Önbellek' );

/*
 * ---------------------------------------------------------------------------
 * Kurulum: advanced-cache.php + WP_CACHE
 * ---------------------------------------------------------------------------
 */

/**
 * wp-config.php yolu (bir üst klasörde de durabilir).
 *
 * @return string
 */
function srch_config_file() {
	if ( is_file( ABSPATH . 'wp-config.php' ) ) {
		return ABSPATH . 'wp-config.php';
	}
	$up = dirname( ABSPATH ) . '/wp-config.php';

	return is_file( $up ) && ! is_file( dirname( ABSPATH ) . '/wp-settings.php' ) ? $up : '';
}

/**
 * Kurulum durumu: '' çalışıyor | baska (başka eklentinin advanced-cache.php'si) | dropin | config | kapali (WP_CACHE false).
 *
 * @return string
 */
function srch_status() {
	$dropin = WP_CONTENT_DIR . '/advanced-cache.php';
	if ( ! is_file( $dropin ) ) {
		return 'dropin';
	}
	if ( false === strpos( (string) file_get_contents( $dropin ), SRCH_MARK ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions
		return 'baska';
	}
	if ( WP_CACHE ) {
		return '';
	}
	$config = srch_config_file();

	// WordPress tanımsız WP_CACHE'i false yapar: dosyada satır yoksa yazamadık, varsa biri false bırakmış.
	return $config && preg_match( '/define\(\s*[\'"]WP_CACHE[\'"]/', (string) file_get_contents( $config ) ) ? 'kapali' : 'config'; // phpcs:ignore WordPress.WP.AlternativeFunctions
}

/**
 * advanced-cache.php'yi yazar, wp-config.php'ye WP_CACHE ekler. Başkasının dosyasına ve elle yazılmış WP_CACHE'e dokunmaz.
 */
function srch_install() {
	$dropin = WP_CONTENT_DIR . '/advanced-cache.php';
	$ours   = ! is_file( $dropin ) || false !== strpos( (string) file_get_contents( $dropin ), SRCH_MARK ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	if ( $ours ) {
		$serve = var_export( __DIR__ . '/serve.php', true ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
		file_put_contents( $dropin, "<?php\n// " . SRCH_MARK . " — scriptraf-cache eklentisi yazdı, eklenti kapatılınca silinir. Elle düzenlemeyin.\nif ( is_file( $serve ) ) {\n\tinclude $serve;\n}\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	}

	$config = srch_config_file();
	if ( $config && is_writable( $config ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions
		$code = (string) file_get_contents( $config ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		if ( ! preg_match( '/define\(\s*[\'"]WP_CACHE[\'"]/', $code ) ) {
			$code = preg_replace( '/^<\?php\r?\n/', "<?php\ndefine( 'WP_CACHE', true ); // " . SRCH_MARK . "\n", $code, 1 ); // Kaldırınca dosya birebir eski haline döner.
			file_put_contents( $config, $code, LOCK_EX ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		}
	}
}

/**
 * Kurulumu geri alır: kendi dosyamız, kendi satırımız ve önbellek klasörü silinir.
 */
function srch_uninstall() {
	$dropin = WP_CONTENT_DIR . '/advanced-cache.php';
	if ( is_file( $dropin ) && false !== strpos( (string) file_get_contents( $dropin ), SRCH_MARK ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions
		unlink( $dropin ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	}
	$config = srch_config_file();
	if ( $config && is_writable( $config ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions
		$code = (string) file_get_contents( $config ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		$new  = str_replace( "define( 'WP_CACHE', true ); // " . SRCH_MARK . "\n", '', $code );
		if ( $new !== $code ) {
			file_put_contents( $config, $new, LOCK_EX ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		}
	}
	srch_purge();
	foreach ( array( SRCH_DIR, dirname( SRCH_DIR ) ) as $dir ) { // cache/ başka eklentinin dosyalarını tutuyorsa boş değildir, kalır.
		if ( is_dir( $dir ) && ! glob( $dir . '/*' ) ) {
			rmdir( $dir ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		}
	}
}

register_activation_hook( __FILE__, 'srch_install' );
register_deactivation_hook( __FILE__, 'srch_uninstall' );

/*
 * ---------------------------------------------------------------------------
 * Yazma: sayfa üretilirken kopyası kaydedilir
 * ---------------------------------------------------------------------------
 */

add_action(
	'template_redirect',
	function () {
		if ( ! defined( 'SRCH_SERVE' ) || 'GET' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || is_user_logged_in() || srch_personal() ) {
			return;
		}
		if ( is_search() || is_404() || is_feed() || is_preview() || is_robots() || is_trackback() || is_customize_preview() || ( is_singular() && post_password_required() ) ) {
			return;
		}
		$host = strtolower( (string) ( $_SERVER['HTTP_HOST'] ?? '' ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$home = wp_parse_url( home_url() );
		if ( $host !== $home['host'] . ( isset( $home['port'] ) ? ':' . $home['port'] : '' ) ) {
			return; // Başka host adıyla gelen istek diske yazılmaz.
		}
		$file = srch_cache_file( $host, (string) ( $_SERVER['REQUEST_URI'] ?? '' ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		if ( '' === $file ) {
			return;
		}

		ob_start(
			function ( $html ) use ( $file ) {
				if ( 200 !== http_response_code() || ( defined( 'DONOTCACHEPAGE' ) && DONOTCACHEPAGE ) || false === stripos( $html, '</html>' ) ) {
					return $html;
				}
				foreach ( headers_list() as $header ) {
					if ( 0 === stripos( $header, 'set-cookie:' ) || ( 0 === stripos( $header, 'content-type:' ) && false === stripos( $header, 'text/html' ) ) ) {
						return $html;
					}
				}
				if ( wp_mkdir_p( SRCH_DIR ) ) {
					$tmp = $file . '.' . wp_generate_password( 8, false ) . '.tmp';
					if ( false !== file_put_contents( $tmp, $html ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions
						rename( $tmp, $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions -- Yarım dosya hiç sunulmasın.
					}
				}
				return $html;
			}
		);
	},
	99
);

/*
 * ---------------------------------------------------------------------------
 * Temizleme
 * ---------------------------------------------------------------------------
 */

/**
 * Bütün önbelleği siler.
 */
function srch_purge() {
	foreach ( (array) glob( SRCH_DIR . '*' ) as $file ) { // Klasörde yalnız bizim .html/.tmp dosyalarımız var.
		unlink( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	}
}

/**
 * İstek sonunda bir kez temizler (bir kayıtta onlarca kanca tetiklenir; kayıt tamamlanınca silinsin).
 */
function srch_purge_later() {
	if ( ! has_action( 'shutdown', 'srch_purge' ) ) {
		add_action( 'shutdown', 'srch_purge' );
	}
}

add_action(
	'wp_after_insert_post',
	function ( $post_id, $post, $update, $before ) {
		$public = 'publish' === $post->post_status || ( $before && 'publish' === $before->post_status );
		if ( $public && is_post_type_viewable( $post->post_type ) && ! wp_is_post_revision( $post_id ) ) {
			srch_purge_later();
		}
	},
	10,
	4
);
foreach ( array( 'deleted_post', 'edit_attachment', 'created_term', 'edited_term', 'delete_term', 'edit_comment', 'wp_set_comment_status', 'switch_theme', 'activated_plugin', 'deactivated_plugin', 'upgrader_process_complete', 'scriptraf/forms/saved', 'scriptraf/forms/deleted' ) as $srch_hook ) {
	add_action( $srch_hook, 'srch_purge_later' );
}
unset( $srch_hook );
add_action(
	'comment_post',
	function ( $id, $approved ) {
		if ( 1 === $approved ) {
			srch_purge_later();
		}
	},
	10,
	2
);

// Sitede görünen ayarlar: Site Ayarları (her dil), diller, form ayarları, site adı, anasayfa, kalıcı bağlantılar, tema.
foreach ( array( 'updated_option', 'added_option', 'deleted_option' ) as $srch_hook ) {
	add_action(
		$srch_hook,
		function ( $name ) {
			if ( preg_match( '/^(sr_settings_|srl_|srf_settings$|blogname$|blogdescription$|site_icon$|show_on_front$|page_on_front$|page_for_posts$|posts_per_page$|permalink_structure$|category_base$|tag_base$|date_format$|time_format$|WPLANG$|blog_public$|theme_mods_|stylesheet$|template$|sidebars_widgets$|widget_)/', (string) $name ) ) {
				srch_purge_later();
			}
		}
	);
}
unset( $srch_hook );

/*
 * ---------------------------------------------------------------------------
 * Panel: üst çubukta "Önbelleği temizle", kurulum sorunu uyarısı
 * ---------------------------------------------------------------------------
 */

add_action(
	'admin_bar_menu',
	function ( $bar ) {
		if ( current_user_can( 'manage_options' ) && '' === srch_status() ) {
			$bar->add_node(
				array(
					'id'    => 'scriptraf-cache',
					'title' => isset( $_GET['srch_purged'] ) ? esc_html__( 'Önbellek temizlendi ✓', 'scriptraf-cache' ) : esc_html__( 'Önbelleği temizle', 'scriptraf-cache' ), // phpcs:ignore WordPress.Security.NonceVerification
					'href'  => wp_nonce_url( admin_url( 'admin-post.php?action=srch_purge' ), 'srch_purge' ),
					'meta'  => array( 'title' => __( 'İçerik değişince önbellek kendiliğinden yenilenir; bu düğme yalnız gerektiğinde.', 'scriptraf-cache' ) ),
				)
			);
		}
	},
	100
);

add_action(
	'admin_post_srch_purge',
	function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Bu işlem için yetkiniz yok.', 'scriptraf-cache' ), 403 );
		}
		check_admin_referer( 'srch_purge' );
		srch_purge();
		$back = wp_get_referer() ? wp_get_referer() : admin_url();
		wp_safe_redirect( add_query_arg( 'srch_purged', 1, $back ) ); // Ön yüzde de görünsün: üst çubuktaki yazı "temizlendi" olur.
		exit;
	}
);

add_action(
	'admin_notices',
	function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		if ( isset( $_GET['srch_purged'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Önbellek temizlendi.', 'scriptraf-cache' ) . '</p></div>';
		}
		$screen = get_current_screen();
		if ( ! $screen || ! in_array( $screen->id, array( 'dashboard', 'plugins' ), true ) ) {
			return;
		}
		$messages = array(
			'baska'  => __( 'Başka bir önbellek eklentisinin dosyası duruyor (advanced-cache.php). O eklentiyi kapatın, sonra ScriptRaf Önbellek\'i kapatıp yeniden etkinleştirin.', 'scriptraf-cache' ),
			'dropin' => __( 'İçerik klasörüne advanced-cache.php yazılamadı. Klasöre yazma izni verip eklentiyi kapatıp yeniden etkinleştirin.', 'scriptraf-cache' ),
			'config' => __( 'wp-config.php dosyasına yazılamadı. Dosyanın başına şu satırı ekleyin: define( \'WP_CACHE\', true );', 'scriptraf-cache' ),
			'kapali' => __( 'wp-config.php dosyasında WP_CACHE false. true yapın: define( \'WP_CACHE\', true );', 'scriptraf-cache' ),
		);
		$status = srch_status();
		if ( isset( $messages[ $status ] ) ) {
			echo '<div class="notice notice-error"><p><strong>' . esc_html__( 'ScriptRaf Önbellek çalışmıyor.', 'scriptraf-cache' ) . '</strong> ' . esc_html( $messages[ $status ] ) . '</p></div>';
		}
	}
);
