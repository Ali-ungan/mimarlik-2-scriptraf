<?php
/**
 * Plugin Name:       ScriptRaf Bakım Modu
 * Description:       Siteyi hazırlarken ya da güncellerken ziyaretçilere "Yakında / bakımdayız" sayfası gösterir; siz giriş yapmışken siteyi normal görürsünüz. Arama motorlarına geçici kapalı olduğu bildirilir, sıralamanız etkilenmez.
 * Version:           1.0.0
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Requires Plugins:  scriptraf-builder
 * Author:            ScriptRaf
 * Author URI:        https://scriptraf.com
 * License:           GPL-2.0-or-later
 * Text Domain:       scriptraf-maintenance
 * Update URI:        https://scriptraf.com/scriptraf-maintenance
 *
 * Ayarlar Site Ayarları › Bakım modu'nda (bütün dillerde ortak).
 *
 * @package ScriptRaf_Maintenance
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_filter(
	'scriptraf/builder/settings_defs',
	function ( $defs ) {
		$defs['bakim'] = array(
			'name'   => 'bakim',
			'label'  => __( 'Bakım modu', 'scriptraf-maintenance' ),
			'order'  => 90,
			'global' => true,
			'fields' => array(
				array( 'name' => 'bakim_aktif', 'label' => __( 'Bakım modunu aç', 'scriptraf-maintenance' ), 'type' => 'toggle', 'instructions' => __( 'Açıkken ziyaretçiler yalnız aşağıdaki sayfayı görür. Panele giriş yapmış yöneticiler ve editörler siteyi normal görür.', 'scriptraf-maintenance' ) ),
				array( 'name' => 'bakim_baslik', 'label' => __( 'Başlık', 'scriptraf-maintenance' ), 'type' => 'text', 'default' => __( 'Çok yakında buradayız', 'scriptraf-maintenance' ) ),
				array( 'name' => 'bakim_metin', 'label' => __( 'Metin', 'scriptraf-maintenance' ), 'type' => 'textarea', 'rows' => 3, 'default' => __( 'Sitemizi sizin için hazırlıyoruz. Kısa süre sonra tekrar ziyaret edin.', 'scriptraf-maintenance' ) ),
			),
		);
		return $defs;
	}
);

/**
 * Bakım modu açık mı.
 *
 * @return bool
 */
function srmt_on() {
	return function_exists( 'sr_option' ) && (bool) sr_option( 'bakim_aktif' );
}

add_action(
	'template_redirect',
	function () {
		if ( ! srmt_on() || current_user_can( 'edit_posts' ) ) {
			return;
		}
		status_header( 503 );
		header( 'Retry-After: 3600' );
		nocache_headers();
		$logo  = sr_option( 'logo' );
		$title = (string) sr_option( 'bakim_baslik', '' );
		?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="robots" content="noindex">
	<title><?php echo esc_html( $title . ' – ' . get_bloginfo( 'name' ) ); ?></title>
	<style>body{margin:0;min-height:100vh;display:grid;place-items:center;font-family:system-ui,-apple-system,"Segoe UI",sans-serif;background:#f4f5f6;color:#16181d}main{max-width:34rem;padding:2rem;text-align:center}img{max-width:200px;height:auto}h1{font-size:clamp(1.5rem,4vw,2.25rem);line-height:1.2;margin:1.5rem 0 .75rem}p{margin:0;color:#5b616e;line-height:1.6}</style>
</head>
<body>
	<main>
		<?php if ( ! empty( $logo['url'] ) ) : ?>
			<img src="<?php echo esc_url( $logo['url'] ); ?>" width="<?php echo (int) ( $logo['width'] ?: 200 ); ?>" height="<?php echo (int) ( $logo['height'] ?: 60 ); ?>" alt="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>">
		<?php elseif ( has_site_icon() ) : ?>
			<img src="<?php echo esc_url( get_site_icon_url( 192 ) ); ?>" width="72" height="72" alt="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>">
		<?php endif; ?>
		<h1><?php echo esc_html( $title ); ?></h1>
		<p><?php echo nl2br( esc_html( (string) sr_option( 'bakim_metin', '' ) ) ); ?></p>
	</main>
</body>
</html>
		<?php
		exit;
	},
	0
);

// Açıkken üst çubukta kırmızı uyarı: unutulmasın.
add_action(
	'admin_bar_menu',
	function ( $bar ) {
		if ( srmt_on() && current_user_can( 'manage_options' ) ) {
			$bar->add_node(
				array(
					'id'    => 'scriptraf-maintenance',
					'title' => esc_html__( 'Bakım modu açık', 'scriptraf-maintenance' ),
					'href'  => admin_url( 'admin.php?page=srb-bakim' ),
					'meta'  => array( 'title' => __( 'Ziyaretçiler siteyi göremiyor. Kapatmak için tıklayın.', 'scriptraf-maintenance' ) ),
				)
			);
		}
	},
	100
);

add_action(
	'wp_before_admin_bar_render',
	function () {
		if ( srmt_on() ) {
			echo '<style>#wpadminbar #wp-admin-bar-scriptraf-maintenance > .ab-item{background:#b42318;color:#fff}</style>';
		}
	}
);
