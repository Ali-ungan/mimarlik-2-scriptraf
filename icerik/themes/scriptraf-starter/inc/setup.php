<?php
/**
 * Tema desteği, ScriptRaf sözleşmesi, menüler ve builder denetimi.
 *
 * @package ScriptRaf_Starter
 */

add_action(
	'after_setup_theme',
	function () {
		load_theme_textdomain( 'scriptraf-starter', get_theme_file_path( 'languages' ) );

		add_theme_support( 'title-tag' );
		add_theme_support( 'post-thumbnails' );
		add_theme_support( 'html5', array( 'search-form', 'gallery', 'caption', 'style', 'script', 'navigation-widgets' ) );
		add_theme_support( 'responsive-embeds' );

		// Tema–eklenti uyum sözleşmesi: eklentiler bu slotlara ve --sr-* değişkenlerine güvenir.
		add_theme_support(
			'scriptraf',
			array(
				'contract'    => 1,
				'slots'       => array( 'header_actions', 'mobile_menu_after', 'before_content', 'after_content', 'single_after', 'footer_before', 'footer_bottom', 'floating' ),
				'woocommerce' => false,
			)
		);

		// İçerik altyapısı: modüller, ayar sayfaları ve yazı türü alanları bu klasörlerden okunur.
		add_theme_support(
			'scriptraf-builder',
			array(
				'modules'    => get_theme_file_path( 'modules' ),
				'settings'   => get_theme_file_path( 'settings' ),
				'fields'     => get_theme_file_path( 'fields' ),
				'post_types' => array( 'page' ),
			)
		);
	}
);

/**
 * Builder etkin mi. Tema şablonları builder'ın sr_* fonksiyonlarını kullanır.
 *
 * @return bool
 */
function starter_builder_ready() {
	return function_exists( 'sr_render_modules' );
}

// Builder yoksa fatal yerine: panelde uyarı, ön yüzde sade "kurulum tamamlanmadı" sayfası.
add_action(
	'admin_notices',
	function () {
		if ( starter_builder_ready() || ! current_user_can( 'activate_plugins' ) ) {
			return;
		}
		printf(
			'<div class="notice notice-error"><p>%s <a href="%s">%s</a></p></div>',
			/* srl:panel */ esc_html__( 'Bu tema ScriptRaf Builder eklentisiyle çalışır. Eklenti etkin olmadan site ziyaretçilere gösterilmez.', 'scriptraf-starter' ),
			esc_url( admin_url( 'plugins.php' ) ),
			/* srl:panel */ esc_html__( 'Eklentilere git', 'scriptraf-starter' )
		);
	}
);
add_filter(
	'template_include',
	function ( $template ) {
		return starter_builder_ready() ? $template : get_theme_file_path( 'inc/setup-incomplete.php' );
	},
	99
);

// Tema kendi sabit öğesini de floating yığınına koyar (sözleşme §4): yukarı çık düğmesi.
add_action(
	'scriptraf/slot/floating',
	function () {
		printf(
			'<button type="button" class="sr-floating__btn" data-to-top hidden aria-label="%s"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m18 15-6-6-6 6"/></svg></button>',
			esc_attr__( 'Sayfanın başına dön', 'scriptraf-starter' )
		);
	},
	100
);

// Tema logosu giriş ekranında da kullanılsın (scriptraf-admin).
add_filter(
	'scriptraf/admin/login_logo',
	function ( $url ) {
		$logo = function_exists( 'sr_option' ) ? sr_option( 'logo' ) : null;
		return ! empty( $logo['url'] ) ? $logo['url'] : $url;
	}
);
