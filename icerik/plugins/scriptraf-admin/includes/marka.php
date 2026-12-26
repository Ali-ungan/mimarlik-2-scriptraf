<?php
/**
 * Panel markası: ScriptRaf logosu, panel görünümü ve altyapı adının arayüzden kaldırılması.
 *
 * @package ScriptRaf_Admin
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Eklentideki bir SVG'yi satır içi verir (rengi currentColor olur).
 *
 * @param string $name assets/img altındaki dosya adı (uzantısız).
 * @return string
 */
function sra_svg( $name ) {
	$svg = (string) file_get_contents( SRA_DIR . 'assets/img/' . $name . '.svg' ); // phpcs:ignore WordPress.WP.AlternativeFunctions -- eklentinin kendi dosyası.
	return str_replace( array( 'fill="#16181d"', '<svg ' ), array( 'fill="currentColor"', '<svg aria-hidden="true" focusable="false" ' ), trim( $svg ) );
}

/**
 * @param string $file assets altındaki yol.
 */
function sra_enqueue( $handle, $file, $deps = array() ) {
	wp_enqueue_style( $handle, SRA_URL . 'assets/' . $file, $deps, (string) filemtime( SRA_DIR . 'assets/' . $file ) );
}

/* -------------------------------------------------------------------------
 * Görünüm
 * ---------------------------------------------------------------------- */

add_action(
	'admin_enqueue_scripts',
	function () {
		sra_enqueue( 'scriptraf-panel', 'panel.css', array( 'common', 'forms', 'colors' ) );
		wp_enqueue_script( 'scriptraf-panel', SRA_URL . 'assets/panel.js', array(), (string) filemtime( SRA_DIR . 'assets/panel.js' ), true );
		wp_localize_script(
			'scriptraf-panel',
			'sraConfirm',
			array(
				'cancel' => __( 'Vazgeç', 'scriptraf-admin' ),
				'ok'     => __( 'Sil', 'scriptraf-admin' ),
				'search' => __( 'Ara', 'scriptraf-admin' ),
			)
		);
	},
	1 // Eklentilerin kendi ekran stilleri bundan sonra gelsin.
);

// Tek panel görünümü var: renk şeması seçimi kaldırılır, hepsi aynı temel şemayı kullanır.
add_filter(
	'get_user_option_admin_color',
	function () {
		return 'modern';
	}
);
add_action(
	'admin_init',
	function () {
		remove_action( 'admin_color_scheme_picker', 'admin_color_scheme_picker' );
	}
);

// Ön yüzdeki araç çubuğu: panel stili orada yüklenmez.
add_action(
	'wp_enqueue_scripts',
	function () {
		if ( is_admin_bar_showing() ) {
			wp_add_inline_style( 'admin-bar', '#wpadminbar{background:#16181d}#wpadminbar #wp-admin-bar-scriptraf>.ab-item{display:flex;align-items:center;padding:0 12px}#wpadminbar #wp-admin-bar-scriptraf svg{height:18px;width:91px;color:#fff}@media(max-width:782px){#wpadminbar #wp-admin-bar-scriptraf{display:none}}' );
		}
	}
);

// Editör içeriği de panelin yazı tipini kullansın (tema editör stili varsa o kazanır).
add_filter(
	'mce_css',
	function ( $css ) {
		$own = SRA_URL . 'assets/editor.css';
		return $css ? $own . ',' . $css : $own;
	}
);

/* -------------------------------------------------------------------------
 * Üst çubuk, alt bilgi, başlıklar
 * ---------------------------------------------------------------------- */

add_action(
	'admin_bar_menu',
	function ( $bar ) {
		$bar->add_node(
			array(
				'id'    => 'scriptraf',
				'title' => sra_svg( 'logo' ) . '<span class="screen-reader-text">' . esc_html__( 'ScriptRaf paneli: başlangıç', 'scriptraf-admin' ) . '</span>',
				'href'  => admin_url(),
			)
		);
	},
	1
);
add_action(
	'admin_bar_menu',
	function ( $bar ) {
		$bar->remove_node( 'wp-logo' );
	},
	99
);

add_filter(
	'admin_footer_text',
	function () {
		return wp_kses_post( sprintf( /* translators: %s: destek e-postası */ __( 'ScriptRaf ile hazırlandı · Destek: %s', 'scriptraf-admin' ), '<a href="mailto:destek@scriptraf.com">destek@scriptraf.com</a>' ) );
	}
);
add_filter( 'update_footer', '__return_empty_string', 99 ); // Çekirdek sürümü: Güncellemeler ekranında zaten yazar.

foreach ( array( 'admin_title', 'login_title' ) as $sra_hook ) {
	add_filter(
		$sra_hook,
		function ( $title ) {
			return preg_replace( '/ (?:&#8212;|—) (?:WordPress|sistem)$/iu', '', $title );
		}
	);
}

// Yardım sekmeleri genel altyapı metinleridir; destek ScriptRaf'tandır.
add_action(
	'admin_head',
	function () {
		$screen = get_current_screen();
		if ( $screen ) {
			$screen->remove_help_tabs();
			$screen->set_help_sidebar( '' );
		}
	},
	999
);

// Altyapının tanıtım sayfaları.
add_action(
	'admin_init',
	function () {
		global $pagenow;
		if ( in_array( $pagenow, array( 'about.php', 'credits.php', 'freedoms.php', 'contribute.php' ), true ) ) {
			wp_safe_redirect( admin_url() );
			exit;
		}
	}
);

// Blok düzenleyici kapalı olduğundan ona ait ekranlar da menüde durmaz.
add_action(
	'admin_menu',
	function () {
		remove_submenu_page( 'themes.php', 'edit.php?post_type=wp_block' );
		remove_submenu_page( 'themes.php', 'site-editor.php?p=/pattern' );
		remove_submenu_page( 'themes.php', 'font-library.php' );
	},
	999
);

// E-posta ile yazı ve ping servisleri: hazır sitelerde kullanılmaz, Yazma ayarlarını kalabalıklaştırır.
add_filter( 'enable_post_by_email_configuration', '__return_false' );
add_filter( 'enable_update_services_configuration', '__return_false' );

/* -------------------------------------------------------------------------
 * Metinler
 * ---------------------------------------------------------------------- */

/**
 * Türkçe çekirdek metinlerinde "WordPress" yerine "sistem" yazar. İki sözcük aynı ünlü uyumunda olduğundan ekler
 * tutar (WordPress'in → sistemin). WordPress.org ve dosya biçimi adları gerçek adlar olduğu için kalır.
 *
 * @param string $text Çevrilmiş metin.
 * @return string
 */
function sra_neutral_text( $text ) {
	// Tek başına "WordPress" bir ürün adıdır (içe aktarıcı listesi): dokunulmaz.
	if ( false === strpos( $text, 'WordPress' ) || 'WordPress' === $text ) {
		return $text;
	}
	$text = str_replace( 'Bir WordPress sitesi daha', 'Kadıköy’de mimarlık ofisi', $text ); // Slogan örneği.
	$name = 'WordPress(?!\.(?:org|com)| eXtended| Eklenti Dizini)(?:[\'’](?=\p{Ll}))?';
	return (string) preg_replace(
		array( '/(^|[.!?:]\s+|>)' . $name . '/u', '/' . $name . '/u' ),
		array( '$1Sistem', 'sistem' ),
		$text
	);
}

add_action(
	'init',
	function () {
		if ( 0 !== strpos( determine_locale(), 'tr' ) ) {
			return;
		}
		$filter = function ( $translation, $text = '', ...$rest ) {
			return 'default' === end( $rest ) ? sra_neutral_text( $translation ) : $translation;
		};
		add_filter( 'gettext', $filter, 20, 3 );
		add_filter( 'gettext_with_context', $filter, 20, 4 );
		add_filter( 'ngettext', $filter, 20, 5 );
		add_filter( 'ngettext_with_context', $filter, 20, 6 );
	},
	1
);

// Kaldırılan "Yardım" sekmesine gönderme yapan satırlar.
add_filter(
	'gettext',
	function ( $translation, $text ) {
		if ( 'Need help? Use the Help tab above the screen title.' === $text ) {
			return '';
		}
		if ( 0 === strpos( $text, 'Updates may take several minutes to complete.' ) ) {
			return __( 'Güncelleme birkaç dakika sürebilir. Beş dakika sonra hâlâ yanıt yoksa ya da hata görürseniz destek@scriptraf.com adresine yazın.', 'scriptraf-admin' );
		}
		return $translation;
	},
	21,
	2
);

/* -------------------------------------------------------------------------
 * E-posta: varsayılan gönderen (SMTP eklentisinde ayar varsa o kazanır)
 * ---------------------------------------------------------------------- */

add_filter(
	'wp_mail_from_name',
	function ( $name ) {
		return 'WordPress' === $name ? wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) : $name;
	},
	5
);
add_filter(
	'wp_mail_from',
	function ( $email ) {
		return preg_replace( '/^wordpress@/', 'bildirim@', $email );
	},
	5
);
