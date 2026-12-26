<?php
/**
 * Plugin Name:       ScriptRaf Koruma
 * Description:       Panel giriş adresini gizler ve sitenin hangi altyapıyla yapıldığını dışarıya göstermez.
 * Version:           1.0.2
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            ScriptRaf
 * Author URI:        https://scriptraf.com
 * License:           GPL-2.0-or-later
 * Text Domain:       scriptraf-guard
 * Update URI:        https://scriptraf.com/scriptraf-guard
 *
 * @package ScriptRaf_Guard
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// wp-config.php'de değiştirilebilir. İçerik klasörünün adı (wp-content) ayrıca wp-config'teki WP_CONTENT_DIR ile değişir.
defined( 'SCRIPTRAF_PANEL_SLUG' ) || define( 'SCRIPTRAF_PANEL_SLUG', 'scpanel' );
defined( 'SCRIPTRAF_AJAX_SLUG' ) || define( 'SCRIPTRAF_AJAX_SLUG', 'ajax' );

/**
 * İsteğin yolu, site kök dizinine göre ("scpanel", "wp-login.php", "wp-admin/edit.php").
 *
 * @return string
 */
function srg_path() {
	$path = (string) wp_parse_url( wp_unslash( $_SERVER['REQUEST_URI'] ?? '' ), PHP_URL_PATH ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
	$base = (string) wp_parse_url( (string) get_option( 'home' ), PHP_URL_PATH ); // home_url() dil öneki alabilir (scriptraf-languages).

	return trim( substr( rawurldecode( $path ), strlen( rtrim( $base, '/' ) ) ), '/' );
}

/**
 * Ziyaretçiye sitenin kendi 404 sayfası. Gizlenen adres sıradan bir olmayan sayfadan ayırt edilmesin.
 */
function srg_not_found() {
	global $wp_query;
	nocache_headers();
	status_header( 404 );
	$wp_query->set_404();
	$template = apply_filters( 'template_include', get_404_template() ); // Tema kendi 404'ünü (ya da kurulum sayfasını) seçebilsin.
	if ( $template ) {
		include $template;
	} else {
		echo '<!DOCTYPE html><title>404</title><h1>404</h1>';
	}
	exit;
}

// /ajax isteği gerçek admin-ajax.php gibi davransın: eklentiler yüklenirken is_admin() doğru dönsün.
// Bu yüzden eklenti, etkin eklentiler listesinde ilk sıraya alınır.
if ( SCRIPTRAF_AJAX_SLUG === srg_path() && ! defined( 'WP_ADMIN' ) ) {
	define( 'WP_ADMIN', true );
}
// REST öneki (/api) kalıcı bağlantı kurallarına yazılsın; kapatınca eski hâline dönsün.
register_activation_hook( __FILE__, 'flush_rewrite_rules' );
register_deactivation_hook(
	__FILE__,
	function () {
		remove_all_filters( 'rest_url_prefix' );
		flush_rewrite_rules();
	}
);

add_action(
	'activated_plugin',
	function () {
		$self   = plugin_basename( __FILE__ );
		$active = (array) get_option( 'active_plugins', array() );
		if ( in_array( $self, $active, true ) && $self !== reset( $active ) ) {
			update_option( 'active_plugins', array_merge( array( $self ), array_values( array_diff( $active, array( $self ) ) ) ) );
		}
	}
);

// --- Panel girişi: /scpanel ---

add_action(
	'wp_loaded',
	function () {
		global $pagenow;
		$path = srg_path();

		if ( SCRIPTRAF_PANEL_SLUG === $path ) {
			if ( is_user_logged_in() && empty( $_REQUEST['action'] ) && empty( $_REQUEST['interim-login'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				wp_safe_redirect( admin_url() );
				exit;
			}
			// wp-login.php'nin kendisi çalışır; yalnız adresi farklıdır.
			$pagenow = 'wp-login.php'; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
			// wp-login.php küresel kapsamda çalışacak biçimde yazılmıştır; burada bir fonksiyonun içinden çağrıldığı için
			// kendi fonksiyonlarının (login_header/login_footer) okuduğu küreselleri buraya bağlarız.
			global $error, $interim_login, $action, $user_login; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
			$user_login = $user_login ?? ''; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
			$error      = $error ?? ''; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
			require ABSPATH . 'wp-login.php';
			exit;
		}

		// Ön yüzdeki istekler wp-admin adresini görmesin: /ajax → admin-ajax.php.
		if ( SCRIPTRAF_AJAX_SLUG === $path ) {
			require ABSPATH . 'wp-admin/admin-ajax.php';
			exit;
		}

		$open_admin = array( 'admin-ajax.php', 'admin-post.php' ); // Ziyaretçi formları bunlara gönderebilir.
		if (
			'wp-login.php' === $pagenow ||
			( is_admin() && ! is_user_logged_in() && ! wp_doing_ajax() && ! in_array( $pagenow, $open_admin, true ) )
		) {
			srg_not_found();
		}
	},
	1
);

/**
 * wp-login.php → /scpanel. Sıfırlama, çıkış ve davet maillerindeki bağlantılar da bu yoldan geçer.
 *
 * @param string $url Adres.
 * @return string
 */
function srg_login_url( $url ) {
	return false === strpos( $url, 'wp-login.php' ) ? $url : preg_replace( '#wp-login\.php#', SCRIPTRAF_PANEL_SLUG, $url, 1 );
}
foreach ( array( 'site_url', 'network_site_url', 'wp_redirect', 'login_url', 'logout_url', 'lostpassword_url', 'register_url' ) as $srg_filter ) {
	add_filter( $srg_filter, 'srg_login_url', 99 );
}

// /login, /admin, /dashboard kısayolları wp-login.php'ye yönlendirip adresi ele vermesin.
remove_action( 'template_redirect', 'wp_redirect_admin_locations', 1000 );

// Ön yüzde admin-ajax adresi nötr adresle değişir (form gönderimleri vb.).
add_filter(
	'admin_url',
	function ( $url, $path ) {
		return ! is_admin() && 'admin-ajax.php' === ltrim( (string) $path, '/' ) ? home_url( '/' . SCRIPTRAF_AJAX_SLUG ) : $url;
	},
	10,
	2
);

// --- Altyapı izleri ---

add_action(
	'init',
	function () {
		foreach (
			array(
				'wp_generator'                    => 10,
				'rsd_link'                        => 10,
				'wlwmanifest_link'                => 10,
				'wp_shortlink_wp_head'            => 10,
				'rest_output_link_wp_head'        => 10,
				'wp_oembed_add_discovery_links'   => 10,
				'wp_oembed_add_host_js'           => 10,
				'feed_links_extra'                => 3,
				'print_emoji_detection_script'    => 7,
			) as $callback => $priority
		) {
			remove_action( 'wp_head', $callback, $priority );
		}
		remove_action( 'wp_head', 'wp_oembed_add_discovery_links', 4 );
		remove_action( 'wp_print_styles', 'print_emoji_styles' );
		remove_action( 'embed_head', 'print_emoji_detection_script' );
		remove_action( 'wp_head', 'wp_enqueue_img_auto_sizes_contain_css_fix', 0 );
		remove_action( 'wp_enqueue_scripts', 'wp_enqueue_emoji_styles' );
		remove_action( 'template_redirect', 'rest_output_link_header', 11 );
		remove_action( 'template_redirect', 'wp_shortlink_header', 11 );
		remove_filter( 'the_content_feed', 'wp_staticize_emoji' );
		remove_filter( 'comment_text_rss', 'wp_staticize_emoji' );
		remove_filter( 'wp_mail', 'wp_staticize_emoji_for_email' );
	}
);

// Klasik temada blok stillerini sayfa sonunda toplayan yer tutucu (:root { --wp-internal-comment … }) basılmasın.
remove_action( 'wp_default_styles', 'wp_load_classic_theme_block_styles_on_demand', 0 );

/*
 * Son HTML'de kalan izler: çekirdeğin satır içi stil/betiklere eklediği sourceURL yorumları, "wp-" ile başlayan
 * asset kimlikleri ve içerik görsellerindeki wp-image-N sınıfı. Çekirdeğin şablon çıktı tamponu kullanılır.
 */
add_filter(
	'wp_template_enhancement_output_buffer',
	function ( $html ) {
		$html = preg_replace( '#\s*(/\*\# sourceURL=[^*]*\*/|//\# sourceURL=\S*)#', '', $html );
		$html = preg_replace( '#(<(?:style|link|script)\b[^>]*?)\s+id=([\'"])wp-[^\'"]*\2#i', '$1', $html );
		$html = preg_replace( '#\s+data-wp-strategy=([\'"])[a-z]*\1#', '', $html );
		return preg_replace( '#\bwp-image-\d+\s*#', '', $html );
	}
);

// Giriş sayfası başlığı "— WordPress" ile bitmesin.
add_filter( 'login_title', fn( $title ) => preg_replace( '/\s*[—&#8212;-]+\s*WordPress$/u', '', $title ) );

// robots.txt panel yolunu (wp-admin) anmasın.
add_filter( 'robots_txt', fn( $out ) => preg_replace( '#^(Disallow: /wp-admin/|Allow: /ajax)\R#m', '', $out ) );

add_filter( 'the_generator', '__return_empty_string' ); // Akışlardaki <generator> da.
add_filter( 'emoji_svg_url', '__return_false' );
add_filter( 'wp_speculation_rules_configuration', '__return_null' ); // Kurallar /wp-admin/* ve /wp-content/* yollarını listeler.
add_filter( 'x_redirect_by', '__return_false' );
add_filter( 'xmlrpc_enabled', '__return_false' );
add_filter( 'pings_open', '__return_false' );

add_filter(
	'wp_headers',
	function ( $headers ) {
		unset( $headers['X-Pingback'] );
		return $headers;
	}
);
add_action(
	'send_headers',
	function () {
		header_remove( 'X-Powered-By' );
	}
);

// xmlrpc.php dosyası kökte durur; istek WordPress'i yüklediği anda 404 ile kesilir.
if ( defined( 'XMLRPC_REQUEST' ) && XMLRPC_REQUEST ) {
	add_action( 'wp_loaded', 'srg_not_found', 0 );
}

// Çekirdek dosyaların ?ver=<WordPress sürümü> ekini kaldırır (sürümü ele verir).
foreach ( array( 'script_loader_src', 'style_loader_src' ) as $srg_filter ) {
	add_filter(
		$srg_filter,
		function ( $src ) {
			return false !== strpos( $src, 'ver=' . get_bloginfo( 'version' ) ) ? remove_query_arg( 'ver', $src ) : $src;
		}
	);
}

// REST API: adres /api, ziyaretçiye kapalı. Ziyaretçiye açık olması gereken ad alanları filtreyle eklenir.
add_filter(
	'rest_url_prefix',
	function () {
		return 'api';
	}
);
add_filter(
	'rest_authentication_errors',
	function ( $result ) {
		if ( null !== $result || is_user_logged_in() ) {
			return $result;
		}
		$route = (string) ( $GLOBALS['wp']->query_vars['rest_route'] ?? '' );
		// scriptraf/v1: ScriptRaf lisans sunucusunun "lisansını şimdi kontrol et" bildirimi (gövdeye güvenilmez, 30 sn sınırlı).
		foreach ( (array) apply_filters( 'scriptraf/guard/public_rest', array( 'scriptraf/v1' ) ) as $namespace ) {
			if ( 0 === strpos( ltrim( $route, '/' ), trim( $namespace, '/' ) . '/' ) ) {
				return $result;
			}
		}
		srg_not_found(); // JSON hata biçimi de altyapıyı ele verir; sıradan 404 sayfası döner.
	}
);

// Yazar arşivi (?author=1) kullanıcı adlarını sızdırır.
add_action(
	'template_redirect',
	function () {
		if ( is_author() || isset( $_GET['author'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			srg_not_found();
		}
	},
	0
);

// wp-*, sayfa şablonu ve kimlik sınıfları ön yüz HTML'inden çıkar (tema kendi sınıflarını kullanır).
add_filter(
	'body_class',
	function ( $classes ) {
		return array_values( preg_grep( '/^(wp-|page-template|page-id-|postid-|parent-pageid-|single-format-|attachment-id-|customize-support|.*-php$)/', $classes, PREG_GREP_INVERT ) );
	},
	99
);
add_filter(
	'post_class',
	function ( $classes ) {
		return array_values( preg_grep( '/^(hentry|status-|format-|post-\d+$|type-)/', $classes, PREG_GREP_INVERT ) );
	},
	99
);
