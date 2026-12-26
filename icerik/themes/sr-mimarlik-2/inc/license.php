<?php
/**
 * Tema lisansı. Lisans etkin değilken ön yüz çalışmaya devam eder (müşterinin sitesi kapanmaz);
 * panelde kalıcı uyarı gösterilir ve builder'da modül düzenleme kilitlenir.
 *
 * @package Mimarl_k_2
 */

require_once get_theme_file_path( 'inc/license/class-scriptraf-license-client.php' );

/**
 * Temanın lisans istemcisi (tek örnek).
 *
 * @return ScriptRaf_License_Client_1
 */
function mimar2_license() {
	static $client = null;
	if ( null === $client ) {
		$client = new ScriptRaf_License_Client_1( require get_theme_file_path( 'inc/license/scriptraf-license-config.php' ) );
	}
	return $client;
}
add_action( 'after_setup_theme', 'mimar2_license' );

add_action(
	'admin_menu',
	function () {
		add_theme_page(
			__( 'Tema lisansı', 'sr-mimarlik-2' ),
			__( 'Tema lisansı', 'sr-mimarlik-2' ),
			'manage_options',
			'sr-mimarlik-2-lisans',
			function () {
				echo '<div class="wrap"><h1>' . esc_html__( 'Tema lisansı', 'sr-mimarlik-2' ) . '</h1>';
				mimar2_license()->render_box();
				echo '</div>';
			}
		);
	}
);

// Lisans etkin değilse modül düzenleyicisi salt okunur (scriptraf-builder sözleşmesi).
add_filter(
	'scriptraf/builder/locked',
	function () {
		return ! mimar2_license()->is_active();
	}
);

// Tema değiştirilince günlük kontrol kaldırılır; tema geri gelince yeniden kurulur.
add_action(
	'switch_theme',
	function () {
		mimar2_license()->unschedule();
	}
);
