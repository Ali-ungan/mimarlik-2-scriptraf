<?php
/**
 * Yayına hazırlık listesi: site gerçek alan adındayken Başlangıç'ta otomatik kontrol listesi,
 * önemli bir eksik varsa her panel sayfasında uyarı. Demo ve geliştirme sitelerinde hiç görünmez.
 *
 * @package ScriptRaf_Admin
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Site yayında mı: adreste "demo" yok, yerel/geçici alan adı değil, ortam local/development/staging değil, demo modu kapalı.
 * Özel durumda scriptraf/admin/live filtresiyle değiştirilir.
 *
 * @return bool
 */
function sra_live() {
	$dev = in_array( wp_get_environment_type(), array( 'local', 'development', 'staging' ), true )
		|| ( defined( 'SCRIPTRAF_DEMO' ) && SCRIPTRAF_DEMO )
		|| sra_dev_host( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );

	return (bool) apply_filters( 'scriptraf/admin/live', ! $dev );
}

/**
 * Demo / geliştirme / geçici adres mi: "demo" geçen, yerel (.test, localhost), staging./dev./test./preview. ile başlayan ya da IP.
 *
 * @param string $host Host.
 * @return bool
 */
function sra_dev_host( $host ) {
	$host = strtolower( $host );

	return false !== strpos( $host, 'demo' ) || (bool) preg_match( '/(^|\.)(localhost|test|local|invalid|example)$|^(staging|dev|test|preview)\.|^[\d.]+$|^\[/', $host );
}

/**
 * Kontroller. Her biri: label, ok, link, help, required (yayında olmazsa olmaz).
 * Yalnız etkin eklentilerin maddeleri listelenir.
 *
 * @return array
 */
function sra_launch_checks() {
	$checks = array();
	$https  = 0 === strpos( home_url(), 'https://' ) && 0 === strpos( site_url(), 'https://' );

	$checks['ssl'] = array(
		'label'    => __( 'SSL (https) etkin', 'scriptraf-admin' ),
		'ok'       => $https,
		'link'     => admin_url( 'options-general.php' ),
		'help'     => __( 'Hostinginizden SSL sertifikası kurun, sonra Ayarlar › Genel\'deki iki adresi https:// ile başlatın.', 'scriptraf-admin' ),
		'required' => true,
	);
	$checks['index'] = array(
		'label'    => __( 'Arama motorları siteyi görebiliyor', 'scriptraf-admin' ),
		'ok'       => '1' === (string) get_option( 'blog_public' ),
		'link'     => admin_url( 'options-reading.php' ),
		'help'     => __( 'Ayarlar › Okuma\'daki "Arama motorlarının bu siteyi dizine eklemesini engelle" işaretini kaldırın; yoksa site Google\'da hiç çıkmaz.', 'scriptraf-admin' ),
		'required' => true,
	);
	if ( function_exists( 'srmt_on' ) ) {
		$checks['bakim'] = array(
			'label'    => __( 'Bakım modu kapalı', 'scriptraf-admin' ),
			'ok'       => ! srmt_on(),
			'link'     => admin_url( 'admin.php?page=srb-bakim' ),
			'help'     => __( 'Bakım modu açıkken ziyaretçiler siteyi göremez.', 'scriptraf-admin' ),
			'required' => true,
		);
	}
	if ( function_exists( 'srs_settings' ) ) {
		$checks['smtp'] = array(
			'label'    => __( 'E-posta (SMTP) ayarlandı', 'scriptraf-admin' ),
			'ok'       => '' !== trim( (string) srs_settings()['host'] ),
			'link'     => admin_url( 'options-general.php?page=scriptraf-smtp' ),
			'help'     => __( 'SMTP girilmeden site e-posta göndermez: form bildirimleri ve parola sıfırlama gelmez.', 'scriptraf-admin' ),
			'required' => true,
		);
	}
	if ( function_exists( 'srf_settings' ) ) {
		$checks['form'] = array(
			'label'    => __( 'Form bildirimleri size geliyor', 'scriptraf-admin' ),
			'ok'       => false === stripos( (string) srf_settings()['recipients'], '@scriptraf.com' ),
			'link'     => admin_url( 'admin.php?page=srf-settings' ),
			'help'     => __( 'Form bildirim adresi hâlâ ScriptRaf\'ın adresi. Formlar › Ayarlar\'dan kendi adresinizi yazın.', 'scriptraf-admin' ),
			'required' => true,
		);
	}

	if ( function_exists( 'srseo_active' ) ) {
		$checks['search_console'] = array(
			'label' => __( 'Google Search Console bağlandı', 'scriptraf-admin' ),
			'ok'    => '' !== trim( (string) sr_option( 'seo_google', '' ) ),
			'link'  => admin_url( 'admin.php?page=srb-seo' ),
			'help'  => __( 'Search Console\'a sitenizi ekleyip verdiği doğrulama kodunu SEO › Doğrulama\'ya yapıştırın; sonra site haritasını (/wp-sitemap.xml) gönderin.', 'scriptraf-admin' ),
		);
	}
	if ( function_exists( 'srcs_categories' ) ) {
		$checks['analytics'] = array(
			'label' => __( 'Ziyaretçi istatistiği (Analytics) bağlandı', 'scriptraf-admin' ),
			'ok'    => (bool) ( sr_option( 'izleme_analitik' ) && ( sr_option( 'izleme_ga4' ) || sr_option( 'izleme_gtm' ) || sr_option( 'izleme_analitik_kod' ) ) ),
			'link'  => admin_url( 'admin.php?page=srb-izleme' ),
			'help'  => __( 'İzleme kodları › Analiz\'i açıp Google Analytics kimliğinizi (G-…) yazın.', 'scriptraf-admin' ),
		);
		$checks['kvkk'] = array(
			'label' => __( 'Çerez / KVKK aydınlatma sayfası seçildi', 'scriptraf-admin' ),
			'ok'    => (bool) sr_option( 'cerez_sayfa' ),
			'link'  => admin_url( 'admin.php?page=srb-cerez' ),
			'help'  => __( 'Aydınlatma metni sayfanızı oluşturup Çerez bandı ayarlarında seçin; bantta bağlantısı görünür.', 'scriptraf-admin' ),
		);
	}
	if ( function_exists( 'sr_option' ) ) {
		$checks['iletisim'] = array(
			'label' => __( 'İletişim bilgileri girildi', 'scriptraf-admin' ),
			'ok'    => (bool) ( sr_option( 'telefon' ) || sr_option( 'eposta' ) ),
			'link'  => admin_url( 'admin.php?page=srb-iletisim' ),
			'help'  => __( 'Telefon ve e-posta sitede ve Google\'a gönderilen işletme bilgisinde kullanılır.', 'scriptraf-admin' ),
		);
	}
	$checks['favicon'] = array(
		'label' => __( 'Site simgesi (favicon) yüklendi', 'scriptraf-admin' ),
		'ok'    => has_site_icon(),
		'link'  => admin_url( 'options-general.php' ),
		'help'  => __( 'Tarayıcı sekmesinde ve Google sonuçlarında görünen küçük simge. Ayarlar › Genel\'den yükleyin (en az 512×512).', 'scriptraf-admin' ),
	);
	if ( is_file( WP_PLUGIN_DIR . '/scriptraf-cache/scriptraf-cache.php' ) ) {
		$checks['cache'] = array(
			'label' => __( 'Önbellek açık', 'scriptraf-admin' ),
			'ok'    => function_exists( 'srch_status' ) && '' === srch_status(),
			'link'  => admin_url( 'plugins.php' ),
			'help'  => __( 'ScriptRaf Önbellek eklentisini etkinleştirin; site çok daha hızlı açılır.', 'scriptraf-admin' ),
		);
	}

	return array_map( fn( $c ) => array( 'ok' => (bool) $c['ok'] ) + $c, (array) apply_filters( 'scriptraf/admin/launch_checks', $checks ) );
}

add_action(
	'wp_dashboard_setup',
	function () {
		if ( sra_live() && current_user_can( 'manage_options' ) ) {
			wp_add_dashboard_widget( 'scriptraf_launch', __( 'Yayına hazırlık', 'scriptraf-admin' ), 'sra_launch_widget', null, null, 'normal', 'high' );
		}
	},
	5 // Site içeriği'nden önce kaydolsun: en üstte dursun.
);

/**
 * Başlangıç'taki liste: önce eksikler (zorunlular üstte), sonra tamamlananlar.
 */
function sra_launch_widget() {
	$checks = sra_launch_checks();
	$done   = count( array_filter( wp_list_pluck( $checks, 'ok' ) ) );
	uasort( $checks, fn( $a, $b ) => array( $a['ok'], empty( $a['required'] ) ) <=> array( $b['ok'], empty( $b['required'] ) ) );
	?>
	<p class="sra-launch__head">
		<?php if ( count( $checks ) === $done ) : ?>
			<strong><?php esc_html_e( 'Site yayına hazır.', 'scriptraf-admin' ); ?></strong>
		<?php else : ?>
			<?php /* translators: 1: tamamlanan, 2: toplam */ echo esc_html( sprintf( __( '%1$d / %2$d tamam. Eksikleri tamamlayınca bu liste kendiliğinden güncellenir.', 'scriptraf-admin' ), $done, count( $checks ) ) ); ?>
		<?php endif; ?>
	</p>
	<ul class="sra-launch">
		<?php foreach ( $checks as $check ) : ?>
			<li class="sra-launch__item<?php echo $check['ok'] ? ' is-ok' : ( empty( $check['required'] ) ? '' : ' is-required' ); ?>">
				<span class="sra-launch__icon dashicons dashicons-<?php echo $check['ok'] ? 'yes-alt' : ( empty( $check['required'] ) ? 'marker' : 'warning' ); ?>" aria-hidden="true"></span>
				<span class="sra-launch__text">
					<strong><?php echo esc_html( $check['label'] ); ?></strong>
					<?php if ( ! $check['ok'] && ! empty( $check['required'] ) ) : ?>
						<em><?php esc_html_e( 'Önemli', 'scriptraf-admin' ); ?></em>
					<?php endif; ?>
					<?php if ( ! $check['ok'] ) : ?>
						<span><?php echo esc_html( $check['help'] ); ?></span>
					<?php endif; ?>
				</span>
				<?php if ( ! $check['ok'] ) : ?>
					<a class="button button-small" href="<?php echo esc_url( $check['link'] ); ?>"><?php esc_html_e( 'Düzelt', 'scriptraf-admin' ); ?></a>
				<?php endif; ?>
			</li>
		<?php endforeach; ?>
	</ul>
	<?php
}

// Önemli eksik varken diğer panel sayfalarında da uyarı (Başlangıç'ta liste zaten görünür).
add_action(
	'admin_notices',
	function () {
		$screen = get_current_screen();
		if ( ! current_user_can( 'manage_options' ) || ( $screen && 'dashboard' === $screen->id ) || ! sra_live() ) {
			return;
		}
		$missing = array_filter( sra_launch_checks(), fn( $c ) => ! empty( $c['required'] ) && ! $c['ok'] );
		if ( $missing ) {
			printf(
				'<div class="notice notice-warning"><p><strong>%1$s</strong> %2$s <a href="%3$s">%4$s</a></p></div>',
				esc_html__( 'Site yayında ama önemli eksikler var:', 'scriptraf-admin' ),
				esc_html( implode( ', ', wp_list_pluck( $missing, 'label' ) ) . '.' ),
				esc_url( admin_url( 'index.php#scriptraf_launch' ) ),
				esc_html__( 'Yayına hazırlık listesi', 'scriptraf-admin' )
			);
		}
	}
);
