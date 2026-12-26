<?php
/**
 * Yedekler ekranı: yedek al (ilerleme çubuğu), indir, sil.
 *
 * @package ScriptRaf_Backup
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Demo sitesinde yedek alınmaz, indirilmez (scriptraf-demo).
 *
 * @return bool
 */
function srbk_demo() {
	return defined( 'SCRIPTRAF_DEMO' ) && SCRIPTRAF_DEMO;
}

add_action(
	'admin_menu',
	function () {
		add_menu_page( __( 'Yedekler', 'scriptraf-backup' ), __( 'Yedekler', 'scriptraf-backup' ), 'manage_options', 'srbk-yedekler', 'srbk_ekran', 'dashicons-backup', 81 );
	}
);

/**
 * Ekran.
 */
function srbk_ekran() {
	$klasor = srbk_klasor();
	$is     = srbk_is();
	echo '<div class="wrap srbk"><h1>' . esc_html__( 'Yedekler', 'scriptraf-backup' ) . '</h1>';
	echo '<p class="srbk-lead">' . esc_html__( 'Sitenizin bütün dosyalarını ve veritabanını tek bir ZIP dosyası olarak alır. Güncelleme ya da büyük bir değişiklik yapmadan önce yedek alın ve bilgisayarınıza indirin: sunucuda duran yedek, sunucuyla birlikte kaybolabilir.', 'scriptraf-backup' ) . '</p>';

	if ( srbk_demo() ) {
		echo '<div class="notice notice-info inline"><p>' . esc_html__( 'Bu bir demo sitesidir: yedek alınamaz.', 'scriptraf-backup' ) . '</p></div></div>';
		return;
	}
	if ( is_wp_error( $klasor ) ) {
		echo '<div class="notice notice-error inline"><p>' . esc_html( $klasor->get_error_message() ) . '</p></div></div>';
		return;
	}
	if ( isset( $_GET['srbk'] ) && 'silindi' === $_GET['srbk'] ) { // phpcs:ignore WordPress.Security.NonceVerification
		echo '<div class="notice notice-success inline is-dismissible"><p>' . esc_html__( 'Yedek silindi.', 'scriptraf-backup' ) . '</p></div>';
	}

	echo '<div class="srbk-kutu">';
	echo '<button type="button" class="button button-primary button-hero" data-srbk-basla' . ( $is ? ' hidden' : '' ) . '>' . esc_html__( 'Yedek al', 'scriptraf-backup' ) . '</button>';
	if ( $is ) {
		echo '<p class="srbk-yarim" data-srbk-yarim>' . esc_html__( 'Yarım kalmış bir yedek var.', 'scriptraf-backup' ) . ' <button type="button" class="button button-primary" data-srbk-devam>' . esc_html__( 'Devam et', 'scriptraf-backup' ) . '</button> <button type="button" class="button" data-srbk-iptal>' . esc_html__( 'Vazgeç', 'scriptraf-backup' ) . '</button></p>';
	}
	echo '<div class="srbk-ilerleme" data-srbk-ilerleme hidden><div class="srbk-cubuk"><span data-srbk-cubuk></span></div><p data-srbk-mesaj role="status" aria-live="polite"></p><p class="srbk-not">' . esc_html__( 'Yedek alınırken bu sayfayı açık tutun. Kapanırsa yedek kaldığı yerden devam eder.', 'scriptraf-backup' ) . '</p></div>';
	echo '<p class="srbk-hata" data-srbk-hata role="alert" hidden></p>';
	echo '</div>';

	$yedekler = srbk_yedekler();
	echo '<h2>' . esc_html__( 'Kayıtlı yedekler', 'scriptraf-backup' ) . '</h2>';
	if ( ! $yedekler ) {
		echo '<p>' . esc_html__( 'Henüz yedek yok.', 'scriptraf-backup' ) . '</p>';
	} else {
		/* translators: %d: saklanan yedek sayısı */
		echo '<p class="description">' . esc_html( sprintf( __( 'Son %d yedek saklanır; yenisi alınınca en eskisi silinir.', 'scriptraf-backup' ), SRBK_SAKLA ) ) . '</p>';
		echo '<table class="widefat striped srbk-liste"><thead><tr><th>' . esc_html__( 'Tarih', 'scriptraf-backup' ) . '</th><th>' . esc_html__( 'Boyut', 'scriptraf-backup' ) . '</th><th><span class="screen-reader-text">' . esc_html__( 'İşlemler', 'scriptraf-backup' ) . '</span></th></tr></thead><tbody>';
		foreach ( $yedekler as $y ) {
			$indir = wp_nonce_url( admin_url( 'admin-post.php?action=srbk_indir&ad=' . rawurlencode( $y['ad'] ) ), 'srbk_indir_' . $y['ad'] );
			$sil   = wp_nonce_url( admin_url( 'admin-post.php?action=srbk_sil&ad=' . rawurlencode( $y['ad'] ) ), 'srbk_sil_' . $y['ad'] );
			echo '<tr><td>' . esc_html( wp_date( get_option( 'date_format' ) . ' H:i', $y['zaman'] ) ) . '</td><td>' . esc_html( size_format( $y['boyut'], 1 ) ) . '</td><td class="srbk-islem">'
				. '<a class="button" href="' . esc_url( $indir ) . '">' . esc_html__( 'İndir', 'scriptraf-backup' ) . '</a> '
				. '<a class="button-link button-link-delete" href="' . esc_url( $sil ) . '" data-srbk-sil>' . esc_html__( 'Sil', 'scriptraf-backup' ) . '</a></td></tr>';
		}
		echo '</tbody></table>';
	}

	echo '<details class="srbk-nasil"><summary>' . esc_html__( 'Yedek nasıl geri yüklenir?', 'scriptraf-backup' ) . '</summary><ol>'
		. '<li>' . esc_html__( 'Hosting dosya yöneticisinde site klasörünü boşaltın (ya da yeni bir klasör açın).', 'scriptraf-backup' ) . '</li>'
		. '<li>' . esc_html__( 'Yedek ZIP\'ini bu klasöre yükleyip açın.', 'scriptraf-backup' ) . '</li>'
		. '<li>' . esc_html__( 'Siteyi tarayıcıda açın. Kurulum ekranı veritabanı bilgilerini ve lisans anahtarınızı sorar; gerisini kendisi yapar.', 'scriptraf-backup' ) . '</li>'
		. '</ol><p>' . esc_html__( 'Aynı yol siteyi başka bir sunucuya ya da alan adına taşımak için de kullanılır: adresler kurulumda kendiliğinden değişir.', 'scriptraf-backup' ) . '</p></details>';
	echo '</div>';
}

add_action(
	'admin_enqueue_scripts',
	function ( $hook ) {
		if ( 'toplevel_page_srbk-yedekler' !== $hook ) {
			return;
		}
		wp_register_style( 'srbk', false, array(), '1.0.0' );
		wp_enqueue_style( 'srbk' );
		wp_add_inline_style(
			'srbk',
			'.srbk [hidden]{display:none!important}.srbk .srbk-lead{max-width:720px;font-size:14px}.srbk-kutu{max-width:720px;margin:20px 0 28px;padding:20px;border:1px solid #e2e4e7;border-radius:12px;background:#fff}'
			. '.srbk-cubuk{height:8px;border-radius:99px;background:#eceef1;overflow:hidden}.srbk-cubuk span{display:block;height:100%;width:0;background:#2271b1;transition:width .4s}'
			. '.srbk-ilerleme p{margin:10px 0 0}.srbk-not{color:#646970}.srbk-hata{color:#b32d2e;font-weight:600}.srbk-liste{max-width:720px}.srbk-islem{text-align:right;white-space:nowrap}'
			. '.srbk-nasil{max-width:720px;margin-top:28px}.srbk-nasil summary{cursor:pointer;font-weight:600}'
		);
		wp_register_script( 'srbk', false, array(), '1.0.0', true );
		wp_enqueue_script( 'srbk' );
		wp_add_inline_script(
			'srbk',
			'window.srbk=' . wp_json_encode(
				array(
					'ajax'  => admin_url( 'admin-ajax.php' ),
					'nonce' => wp_create_nonce( 'srbk' ),
					'sil'   => __( 'Bu yedek kalıcı olarak silinsin mi?', 'scriptraf-backup' ),
					'hata'  => __( 'Bağlantı kesildi. Sayfayı yenileyip "Devam et" deyin.', 'scriptraf-backup' ),
				)
			) . ';' . <<<'JS'
(() => {
	const $ = (s) => document.querySelector(s);
	const bas = $('[data-srbk-basla]'), ilerleme = $('[data-srbk-ilerleme]'), cubuk = $('[data-srbk-cubuk]'), mesaj = $('[data-srbk-mesaj]'), hata = $('[data-srbk-hata]'), yarim = $('[data-srbk-yarim]');
	const istek = (action) => fetch(srbk.ajax, { method: 'POST', credentials: 'same-origin', body: new URLSearchParams({ action, _ajax_nonce: srbk.nonce }) }).then((r) => r.json());
	const goster = (d) => { ilerleme.hidden = false; cubuk.style.width = d.yuzde + '%'; mesaj.textContent = d.mesaj + ' %' + d.yuzde; };
	const dur = (m) => { hata.textContent = m; hata.hidden = false; bas.hidden = false; bas.disabled = false; ilerleme.hidden = true; };
	const surdur = async () => {
		try {
			for (;;) {
				const r = await istek('srbk_adim');
				if (!r.success) return dur(r.data.message);
				goster(r.data);
				if (r.data.bitti) { window.location.reload(); return; }
			}
		} catch (e) { dur(srbk.hata); }
	};
	const basla = async (action) => {
		hata.hidden = true; bas.disabled = true; if (yarim) yarim.hidden = true;
		goster({ yuzde: 0, mesaj: '…' });
		if (action) {
			const r = await istek(action).catch(() => null);
			if (!r || !r.success) return dur(r ? r.data.message : srbk.hata);
		}
		surdur();
	};
	bas && bas.addEventListener('click', () => basla('srbk_baslat'));
	$('[data-srbk-devam]')?.addEventListener('click', () => basla(''));
	$('[data-srbk-iptal]')?.addEventListener('click', () => istek('srbk_iptal').then(() => window.location.reload()));
	document.querySelectorAll('[data-srbk-sil]').forEach((a) => a.addEventListener('click', (e) => { if (!window.confirm(srbk.sil)) e.preventDefault(); }));
	window.addEventListener('beforeunload', (e) => { if (!ilerleme.hidden && bas.disabled) e.preventDefault(); });
})();
JS
		);
	}
);

/**
 * AJAX ve indirme/silme isteklerinde yetki ve demo denetimi.
 *
 * @param string $nonce Nonce eylemi.
 */
function srbk_yetki( $nonce ) {
	if ( ! current_user_can( 'manage_options' ) || srbk_demo() ) {
		wp_die( esc_html__( 'Bu işlem için yetkiniz yok.', 'scriptraf-backup' ), 403 );
	}
	check_admin_referer( $nonce );
}

foreach ( array( 'srbk_baslat', 'srbk_adim', 'srbk_iptal' ) as $srbk_eylem ) {
	add_action(
		'wp_ajax_' . $srbk_eylem,
		function () use ( $srbk_eylem ) {
			if ( ! current_user_can( 'manage_options' ) || srbk_demo() ) {
				wp_send_json_error( array( 'message' => __( 'Bu işlem için yetkiniz yok.', 'scriptraf-backup' ) ), 403 );
			}
			check_ajax_referer( 'srbk' );
			if ( 'srbk_iptal' === $srbk_eylem ) {
				srbk_iptal();
				wp_send_json_success();
			}
			$sonuc = 'srbk_baslat' === $srbk_eylem ? srbk_baslat() : srbk_adim();
			if ( is_wp_error( $sonuc ) ) {
				wp_send_json_error( array( 'message' => $sonuc->get_error_message() ) );
			}
			wp_send_json_success( 'srbk_baslat' === $srbk_eylem ? array( 'yuzde' => 0, 'mesaj' => '', 'bitti' => false ) : $sonuc );
		}
	);
}
unset( $srbk_eylem );

add_action(
	'admin_post_srbk_indir',
	function () {
		$ad = isset( $_GET['ad'] ) ? sanitize_file_name( wp_unslash( $_GET['ad'] ) ) : '';
		srbk_yetki( 'srbk_indir_' . $ad );
		$y = wp_list_filter( srbk_yedekler(), array( 'ad' => $ad ) );
		$y = reset( $y );
		if ( ! $y ) {
			wp_die( esc_html__( 'Yedek bulunamadı.', 'scriptraf-backup' ), 404 );
		}
		while ( ob_get_level() ) {
			ob_end_clean();
		}
		nocache_headers();
		header( 'Content-Type: application/zip' );
		header( 'Content-Length: ' . $y['boyut'] );
		header( 'Content-Disposition: attachment; filename="' . $y['ad'] . '"' );
		header( 'X-Content-Type-Options: nosniff' );
		readfile( $y['yol'] ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		exit;
	}
);

add_action(
	'admin_post_srbk_sil',
	function () {
		$ad = isset( $_GET['ad'] ) ? sanitize_file_name( wp_unslash( $_GET['ad'] ) ) : '';
		srbk_yetki( 'srbk_sil_' . $ad );
		srbk_sil( $ad );
		wp_safe_redirect( admin_url( 'admin.php?page=srbk-yedekler&srbk=silindi' ) );
		exit;
	}
);
