<?php
/**
 * Tema desteği, ScriptRaf sözleşmesi, menüler ve builder denetimi.
 *
 * @package Mimarl_k_2
 */

add_action(
	'after_setup_theme',
	function () {
		load_theme_textdomain( 'sr-mimarlik-2', get_theme_file_path( 'languages' ) );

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
function mimar2_builder_ready() {
	return function_exists( 'sr_render_modules' );
}

// Builder yoksa fatal yerine: panelde uyarı, ön yüzde sade "kurulum tamamlanmadı" sayfası.
add_action(
	'admin_notices',
	function () {
		if ( mimar2_builder_ready() || ! current_user_can( 'activate_plugins' ) ) {
			return;
		}
		printf(
			'<div class="notice notice-error"><p>%s <a href="%s">%s</a></p></div>',
			/* srl:panel */ esc_html__( 'Bu tema ScriptRaf Builder eklentisiyle çalışır. Eklenti etkin olmadan site ziyaretçilere gösterilmez.', 'sr-mimarlik-2' ),
			esc_url( admin_url( 'plugins.php' ) ),
			/* srl:panel */ esc_html__( 'Eklentilere git', 'sr-mimarlik-2' )
		);
	}
);
add_filter(
	'template_include',
	function ( $template ) {
		return mimar2_builder_ready() ? $template : get_theme_file_path( 'inc/setup-incomplete.php' );
	},
	99
);

// Tema kendi sabit öğesini de floating yığınına koyar (sözleşme §4): yukarı çık düğmesi.
add_action(
	'scriptraf/slot/floating',
	function () {
		printf(
			'<button type="button" class="sr-floating__btn" data-to-top hidden aria-label="%s"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m18 15-6-6-6 6"/></svg></button>',
			esc_attr__( 'Sayfanın başına dön', 'sr-mimarlik-2' )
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

// Sayfalarda özet (arama sonucu açıklaması, Blog sayfasının giriş metni); yazılarda panel sırası (sürükle-bırak).
add_action(
	'init',
	function () {
		add_post_type_support( 'page', 'excerpt' );
		add_post_type_support( 'post', 'page-attributes' );
	}
);

// Sayfa düzenlerken Özet kutusu varsayılan kapalı gelir (Ekran seçeneklerinden açılır).
add_filter(
	'default_hidden_meta_boxes',
	function ( $hidden, $screen ) {
		if ( 'page' === $screen->post_type ) {
			$hidden[] = 'postexcerpt';
		}
		return $hidden;
	},
	10,
	2
);

// Blog listeleri panel sırasıyla gelir; sırası verilmemiş (0) yazılarda en yeni önce.
add_action(
	'pre_get_posts',
	function ( $query ) {
		if ( ! is_admin() && $query->is_main_query() && ( $query->is_home() || $query->is_category() || $query->is_tag() ) && ! $query->get( 'orderby' ) ) {
			$query->set( 'orderby', array( 'menu_order' => 'ASC', 'date' => 'DESC' ) );
		}
	}
);

// Modül seçicide sekme sırası (scriptraf-builder).
add_filter( 'scriptraf/builder/module_categories', fn() => array( 'Anasayfa', 'Hakkımızda', 'Hizmetler', 'Projeler', 'İletişim', 'Genel' ) );

// Tam ekran fotoğraflar (kubbe, kapak, çağrı) retina ekranda keskin kalsın: büyük görseller 2560 px'e kadar korunur.
add_filter( 'big_image_size_threshold', fn() => 2560, 20 );
