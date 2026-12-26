<?php
/**
 * Paneli sadeleştirme: müşterinin işine yaramayan ya da yanlış kullanılınca siteyi bozan ekranlar ve seçenekler.
 *
 * @package ScriptRaf_Admin
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Site adresleri panelden değiştirilemez: tek harf hatası siteyi açılmaz yapar. Çekirdek sabit tanımlıyken alanları
// kilitler ve kayıtta yok sayar; değer veritabanındakidir, yani adres değişmez. Taşıma kurulum aracıyla yapılır.
if ( is_admin() ) {
	if ( ! defined( 'WP_HOME' ) ) {
		define( 'WP_HOME', untrailingslashit( (string) get_option( 'home' ) ) );
	}
	if ( ! defined( 'WP_SITEURL' ) ) {
		define( 'WP_SITEURL', untrailingslashit( (string) get_option( 'siteurl' ) ) );
	}
}

// Güncellemeler elle yapılır (ScriptRaf hesabından indirilir); otomatik güncelleme sekmesi ve sütunu anlamsız.
add_filter( 'plugins_auto_update_enabled', '__return_false' );
add_filter( 'themes_auto_update_enabled', '__return_false' );

add_action(
	'admin_menu',
	function () {
		global $submenu;

		remove_submenu_page( 'index.php', 'update-core.php' );
		remove_submenu_page( 'themes.php', 'theme-install.php' );
		// Özelleştir ekranı kullanılmaz: ayarlar Site Ayarları'ndadır. Adresi dönüş parametresi taşıdığı için ön ekle aranır.
		foreach ( (array) ( $submenu['themes.php'] ?? array() ) as $item ) {
			if ( 0 === strpos( (string) $item[2], 'customize.php' ) ) {
				remove_submenu_page( 'themes.php', $item[2] );
			}
		}
		// Araçlar menüsü yok. Site sağlığı ekranı adresinden açılabilir (destek için).
		remove_menu_page( 'tools.php' );
		// ScriptRaf temalarında menü Site Ayarları › Menü'dedir; WordPress menüleri kullanılmaz.
		remove_submenu_page( 'themes.php', 'nav-menus.php' );
		remove_submenu_page( 'options-general.php', 'options-writing.php' );
		if ( sra_comments_disabled() ) {
			remove_submenu_page( 'options-general.php', 'options-discussion.php' );
		}
	},
	999
);

// Menüden kalkan ekranların adresi doğrudan açılırsa en yakın işe yarar ekrana gidilir.
add_action(
	'admin_init',
	function () {
		global $pagenow;
		$to = array(
			'tools.php'         => 'index.php',
			'import.php'        => 'index.php',
			'export.php'        => 'index.php',
			'nav-menus.php'     => 'themes.php',
			'theme-install.php' => 'themes.php',
			'customize.php'     => 'themes.php',
		);
		if ( isset( $to[ $pagenow ] ) && ! wp_doing_ajax() ) {
			wp_safe_redirect( admin_url( $to[ $pagenow ] ) );
			exit;
		}
	}
);

add_action(
	'admin_bar_menu',
	function ( $bar ) {
		$bar->remove_node( 'customize' );
		$bar->remove_node( 'updates' );
	},
	999
);

// Ortamlar listesi: yükleyen kişi ve "yüklendiği yer" (dosyanın bağlandığı yazı) bu sitelerde bilgi taşımaz
// (görseller modüllerde kullanılır, yazıya bağlanmaz); dosya sütununu daraltıp satırları uzatıyorlardı.
add_filter(
	'manage_media_columns',
	function ( $columns ) {
		unset( $columns['author'], $columns['parent'] );
		return $columns;
	}
);

// Eklenti ekranlarında: tema hazır şablon değil, siteye özel yazıldı; ön yüze dokunan eklenti uyumsuz olabilir.
add_action(
	'admin_notices',
	function () {
		$screen = get_current_screen();
		if ( ! $screen || ! in_array( $screen->id, array( 'plugins', 'plugin-install' ), true ) ) {
			return;
		}
		echo '<div class="notice notice-warning"><p><strong>' . esc_html__( 'Eklenti kurmadan önce okuyun.', 'scriptraf-admin' ) . '</strong> '
			. esc_html__( 'Bu sitenin teması hazır bir şablon değil, size özel geliştirildi. Sitenin görünümüne müdahale eden eklentiler (sayfa oluşturucular, slider, açılır pencere, tasarım eklentileri) temayla uyumlu çalışmayabilir ve sayfaları bozabilir. Emin değilseniz kurmadan önce ScriptRaf destek ekibine danışın.', 'scriptraf-admin' )
			. '</p></div>';
	}
);
