<?php
/**
 * Plugin Name:       ScriptRaf Çerez İzni
 * Description:       KVKK uyumlu çerez bandı: ziyaretçi analiz, pazarlama ve işlevsel çerezleri ayrı ayrı kabul ya da reddeder. Google Analytics, Meta Pixel gibi izleme kodları yalnız izin verilen kategori için çalışır.
 * Version:           1.0.1
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Requires Plugins:  scriptraf-builder
 * Author:            ScriptRaf
 * Author URI:        https://scriptraf.com
 * License:           GPL-2.0-or-later
 * Text Domain:       scriptraf-consent
 * Update URI:        https://scriptraf.com/scriptraf-consent
 *
 * Site Ayarları › İzleme kodları (bütün dillerde ortak): kategori göster/gizle + o kategorinin kodları.
 * Site Ayarları › Çerez bandı (dile göre): bandın metinleri.
 * Kodlar sayfaya <template> içinde gelir; ziyaretçi o kategoriye izin verince consent.js çalıştırır.
 * Önbellekli sayfada da doğru çalışır: karar yalnız tarayıcıda (sr_consent çerezi) verilir.
 *
 * @package ScriptRaf_Consent
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'SRCS_VERSION', '1.0.1' );

/**
 * Kategoriler: ad → etiket, varsayılan açıklama, hazır servisler.
 * Servis: alan → array( etiket, biçim, sayı mı, kod ). Kodda %ID% kimliğin JS değeriyle değişir.
 *
 * @return array
 */
function srcs_categories() {
	$gtag = "window.dataLayer=window.dataLayer||[];window.gtag=window.gtag||function(){dataLayer.push(arguments)};if(!window.srGtag){window.srGtag=1;gtag('js',new Date());var s=document.createElement('script');s.async=1;s.src='https://www.googletagmanager.com/gtag/js?id='+%ID%;document.head.appendChild(s)}gtag('config',%ID%);";

	return array(
		'analitik'  => array(
			'label'    => __( 'Analiz', 'scriptraf-consent' ),
			'text'     => __( 'Ziyaretçi sayısını ve sitenin nasıl kullanıldığını anonim olarak ölçmemize yardım eder.', 'scriptraf-consent' ),
			'services' => array(
				'ga4'     => array( 'Google Analytics 4', '/^G-[A-Z0-9]{4,}$/', false, $gtag, 'G-XXXXXXXXXX' ),
				'gtm'     => array( 'Google Tag Manager', '/^GTM-[A-Z0-9]{4,}$/', false, "(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],j=d.createElement(s);j.async=true;j.src='https://www.googletagmanager.com/gtm.js?id='+i;f.parentNode.insertBefore(j,f)})(window,document,'script','dataLayer',%ID%);", 'GTM-XXXXXXX' ),
				'clarity' => array( 'Microsoft Clarity', '/^[a-z0-9]{6,}$/', false, "(function(c,l,a,r,i,t,y){c[a]=c[a]||function(){(c[a].q=c[a].q||[]).push(arguments)};t=l.createElement(r);t.async=1;t.src='https://www.clarity.ms/tag/'+i;y=l.getElementsByTagName(r)[0];y.parentNode.insertBefore(t,y)})(window,document,'clarity','script',%ID%);", 'abcd1234ef' ),
				'hotjar'  => array( 'Hotjar', '/^\d{5,}$/', true, "(function(h,o,t,j,a,r){h.hj=h.hj||function(){(h.hj.q=h.hj.q||[]).push(arguments)};h._hjSettings={hjid:%ID%,hjsv:6};a=o.getElementsByTagName('head')[0];r=o.createElement('script');r.async=1;r.src=t+h._hjSettings.hjid+j+h._hjSettings.hjsv;a.appendChild(r)})(window,document,'https://static.hotjar.com/c/hotjar-','.js?sv=');", '1234567' ),
				'yandex'  => array( 'Yandex Metrica', '/^\d{5,}$/', true, "(function(m,e,t,r,i,k,a){m[i]=m[i]||function(){(m[i].a=m[i].a||[]).push(arguments)};m[i].l=1*new Date();k=e.createElement(t),a=e.getElementsByTagName(t)[0],k.async=1,k.src=r,a.parentNode.insertBefore(k,a)})(window,document,'script','https://mc.yandex.ru/metrika/tag.js','ym');ym(%ID%,'init',{clickmap:true,trackLinks:true,accurateTrackBounce:true});", '12345678' ),
			),
		),
		'pazarlama' => array(
			'label'    => __( 'Pazarlama', 'scriptraf-consent' ),
			'text'     => __( 'Size ilgi alanınıza göre reklam gösterilmesini ve reklamların başarısının ölçülmesini sağlar.', 'scriptraf-consent' ),
			'services' => array(
				'meta'     => array( 'Meta (Facebook) Pixel', '/^\d{10,20}$/', false, "!function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,'script','https://connect.facebook.net/en_US/fbevents.js');fbq('init',%ID%);fbq('track','PageView');", '123456789012345' ),
				'ads'      => array( 'Google Ads', '/^AW-\d{6,}$/', false, $gtag, 'AW-123456789' ),
				'tiktok'   => array( 'TikTok Pixel', '/^[A-Z0-9]{10,30}$/', false, "!function(w,d,t){w.TiktokAnalyticsObject=t;var ttq=w[t]=w[t]||[];ttq.methods=['page','track','identify','instances','debug','on','off','once','ready','alias','group','enableCookie','disableCookie'];ttq.setAndDefer=function(t,e){t[e]=function(){t.push([e].concat(Array.prototype.slice.call(arguments,0)))}};for(var i=0;i<ttq.methods.length;i++)ttq.setAndDefer(ttq,ttq.methods[i]);ttq.instance=function(t){for(var e=ttq._i[t]||[],n=0;n<ttq.methods.length;n++)ttq.setAndDefer(e,ttq.methods[n]);return e};ttq.load=function(e,n){var i='https://analytics.tiktok.com/i18n/pixel/events.js';ttq._i=ttq._i||{};ttq._i[e]=[];ttq._i[e]._u=i;ttq._t=ttq._t||{};ttq._t[e]=+new Date;ttq._o=ttq._o||{};ttq._o[e]=n||{};var o=d.createElement('script');o.async=!0;o.src=i+'?sdkid='+e+'&lib='+t;var a=d.getElementsByTagName('script')[0];a.parentNode.insertBefore(o,a)};ttq.load(%ID%);ttq.page()}(window,document,'ttq');", 'C1A2B3C4D5E6F7G8H9' ),
				'linkedin' => array( 'LinkedIn Insight', '/^\d{4,12}$/', false, "window._linkedin_data_partner_ids=window._linkedin_data_partner_ids||[];window._linkedin_data_partner_ids.push(%ID%);(function(l){if(!l){window.lintrk=function(a,b){window.lintrk.q.push([a,b])};window.lintrk.q=[]}var s=document.getElementsByTagName('script')[0],b=document.createElement('script');b.async=true;b.src='https://snap.licdn.com/li/lms-analytics/insight.min.js';s.parentNode.insertBefore(b,s)})(window.lintrk);", '1234567' ),
			),
		),
		'islevsel'  => array(
			'label'    => __( 'İşlevsel', 'scriptraf-consent' ),
			'text'     => __( 'Canlı destek, harita, video gibi ek özelliklerin çalışmasını sağlar.', 'scriptraf-consent' ),
			'services' => array(),
		),
	);
}

add_filter(
	'scriptraf/builder/settings_defs',
	function ( $defs ) {
		$fields = array();
		foreach ( srcs_categories() as $cat => $def ) {
			$fields[] = array( 'type' => 'tab', 'label' => $def['label'] );
			$fields[] = array(
				'name'         => 'izleme_' . $cat,
				'label'        => /* srl:panel */ __( 'Bu kategoriyi çerez bandında göster', 'scriptraf-consent' ),
				'type'         => 'toggle',
				'instructions' => $def['text'] . ' ' . /* srl:panel */ __( 'Kapalıyken bu kategori bantta görünmez ve kodları hiç çalışmaz.', 'scriptraf-consent' ),
			);
			$show = array( 'field' => 'izleme_' . $cat, 'value' => true );
			foreach ( $def['services'] as $key => $service ) {
				$fields[] = array( 'name' => 'izleme_' . $key, 'label' => $service[0], 'type' => 'text', 'width' => 50, 'placeholder' => $service[4], 'show_if' => $show );
			}
			$fields[] = array(
				'name'         => 'izleme_' . $cat . '_kod',
				'label'        => /* srl:panel */ __( 'Özel kod', 'scriptraf-consent' ),
				'type'         => 'code',
				'rows'         => 6,
				'show_if'      => $show,
				'instructions' => /* srl:panel */ __( 'Servisin verdiği <script> kodunu olduğu gibi yapıştırın; ziyaretçi bu kategoriye izin verince çalışır. Listede olan servisler için yalnız kimliği yukarıya yazmanız yeterli.', 'scriptraf-consent' ),
			);
		}
		$defs['izleme'] = array(
			'name'   => 'izleme',
			'label'  => /* srl:panel */ __( 'İzleme kodları', 'scriptraf-consent' ),
			'order'  => 60,
			'global' => true,
			'fields' => $fields,
		);

		$texts = array(
			array( 'name' => 'cerez_baslik', 'label' => /* srl:panel */ __( 'Başlık', 'scriptraf-consent' ), 'type' => 'text', 'default' => __( 'Çerez tercihleriniz', 'scriptraf-consent' ) ),
			array( 'name' => 'cerez_metin', 'label' => /* srl:panel */ __( 'Metin', 'scriptraf-consent' ), 'type' => 'textarea', 'rows' => 3, 'default' => __( 'Sitenin çalışması için gerekli çerezleri kullanıyoruz. İzin verirseniz deneyiminizi iyileştirmek için ek çerezler de kullanırız. Tercihinizi istediğiniz zaman değiştirebilirsiniz.', 'scriptraf-consent' ) ),
			array( 'name' => 'cerez_sayfa', 'label' => /* srl:panel */ __( 'Çerez / KVKK aydınlatma sayfası', 'scriptraf-consent' ), 'type' => 'post', 'post_type' => 'page', 'instructions' => /* srl:panel */ __( 'Bantta "Ayrıntılı bilgi" bağlantısı olarak görünür.', 'scriptraf-consent' ) ),
			array( 'name' => 'cerez_zorunlu', 'label' => /* srl:panel */ __( 'Zorunlu çerezlerin açıklaması', 'scriptraf-consent' ), 'type' => 'text', 'default' => __( 'Sitenin güvenli ve doğru çalışması için gereklidir; kapatılamaz.', 'scriptraf-consent' ) ),
		);
		foreach ( srcs_categories() as $cat => $def ) {
			/* translators: %s: kategori adı */
			$texts[] = array( 'name' => 'cerez_' . $cat, 'label' => sprintf( /* srl:panel */ __( '%s çerezlerinin açıklaması', 'scriptraf-consent' ), $def['label'] ), 'type' => 'text', 'default' => $def['text'] );
		}
		$defs['cerez'] = array(
			'name'   => 'cerez',
			'label'  => /* srl:panel */ __( 'Çerez bandı', 'scriptraf-consent' ),
			'order'  => 61,
			'fields' => $texts,
		);
		return $defs;
	}
);

// Biçime uymayan kimlik sitede çalışmaz: sessiz kalmasın, ayar sayfasında söylensin.
add_action(
	'scriptraf/builder/settings_head',
	function ( $page ) {
		if ( 'izleme' !== $page ) {
			return;
		}
		$bad = array();
		foreach ( srcs_categories() as $def ) {
			foreach ( $def['services'] as $key => $service ) {
				$id = trim( (string) sr_option( 'izleme_' . $key, '' ) );
				if ( '' !== $id && ! preg_match( $service[1], $id ) ) {
					/* translators: 1: servis, 2: örnek kimlik */
					$bad[] = sprintf( /* srl:panel */ __( '%1$s (örnek: %2$s)', 'scriptraf-consent' ), $service[0], $service[4] );
				}
			}
		}
		if ( $bad ) {
			echo '<div class="notice notice-error inline"><p>' . /* srl:panel */ esc_html__( 'Şu kimlikler beklenen biçimde değil ve sitede çalışmıyor:', 'scriptraf-consent' ) . ' ' . esc_html( implode( ', ', $bad ) ) . '</p></div>';
		}
	}
);

// Bandın düğme metinleri Sabit metinler'de çevrilir.
add_filter( 'scriptraf/languages/string_files', fn( $files ) => array_merge( (array) $files, array( __FILE__ ) ) );

/**
 * Açık kategoriler ve çalışacak kodları.
 *
 * @return array kategori → array( label, text, code )
 */
function srcs_active() {
	static $out = null;
	if ( null !== $out || ! function_exists( 'sr_option' ) ) {
		return (array) $out;
	}
	$out = array();
	foreach ( srcs_categories() as $cat => $def ) {
		if ( ! sr_option( 'izleme_' . $cat ) ) {
			continue;
		}
		$code = '';
		foreach ( $def['services'] as $key => $service ) {
			$id = trim( (string) sr_option( 'izleme_' . $key, '' ) );
			if ( '' !== $id && preg_match( $service[1], $id ) ) { // Biçime uymayan kimlik hiç basılmaz.
				$code .= '<script>' . str_replace( '%ID%', wp_json_encode( $service[2] ? (int) $id : $id ), $service[3] ) . "</script>\n";
			}
		}
		$code .= (string) sr_option( 'izleme_' . $cat . '_kod', '' );
		$out[ $cat ] = array(
			'label' => $def['label'],
			'text'  => (string) sr_option( 'cerez_' . $cat, $def['text'] ),
			'code'  => $code,
		);
	}
	return $out;
}

/**
 * Bant bu istekte basılır mı: ön yüz, açık kategori var, sayfa düzenleyici önizlemesi değil.
 *
 * @return bool
 */
function srcs_enabled() {
	return ! is_admin() && ! is_customize_preview() && ! wp_doing_ajax() && (bool) srcs_active();
}

add_action(
	'wp_enqueue_scripts',
	function () {
		if ( ! srcs_enabled() ) {
			return;
		}
		wp_enqueue_style( 'srcs', plugins_url( 'assets/consent.css', __FILE__ ), array(), SRCS_VERSION );
		wp_enqueue_script( 'srcs', plugins_url( 'assets/consent.js', __FILE__ ), array(), SRCS_VERSION, array( 'in_footer' => true, 'strategy' => 'defer' ) );
	}
);

add_action(
	'wp_footer',
	function () {
		if ( ! srcs_enabled() ) {
			return;
		}
		$cats = srcs_active();
		$page = (int) sr_option( 'cerez_sayfa', 0 );
		$link = $page && 'publish' === get_post_status( $page ) ? get_permalink( $page ) : '';
		?>
		<div class="srcs" data-srcs data-srcs-cats="<?php echo esc_attr( implode( ',', array_keys( $cats ) ) ); ?>" role="region" aria-labelledby="srcs-title" hidden>
			<div class="srcs__box">
				<p class="srcs__title" id="srcs-title" tabindex="-1"><?php echo esc_html( sr_option( 'cerez_baslik', __( 'Çerez tercihleriniz', 'scriptraf-consent' ) ) ); ?></p>
				<p class="srcs__text">
					<?php echo esc_html( sr_option( 'cerez_metin', '' ) ); ?>
					<?php if ( $link ) : ?>
						<a href="<?php echo esc_url( $link ); ?>"><?php esc_html_e( 'Ayrıntılı bilgi', 'scriptraf-consent' ); ?></a>
					<?php endif; ?>
				</p>
				<div class="srcs__prefs" data-srcs-prefs hidden>
					<label class="srcs__cat">
						<input type="checkbox" checked disabled>
						<span><strong><?php esc_html_e( 'Zorunlu', 'scriptraf-consent' ); ?></strong> <?php echo esc_html( sr_option( 'cerez_zorunlu', '' ) ); ?></span>
					</label>
					<?php foreach ( $cats as $cat => $def ) : ?>
						<label class="srcs__cat">
							<input type="checkbox" value="<?php echo esc_attr( $cat ); ?>" data-srcs-cat>
							<span><strong><?php echo esc_html( $def['label'] ); ?></strong> <?php echo esc_html( $def['text'] ); ?></span>
						</label>
					<?php endforeach; ?>
				</div>
				<div class="srcs__actions">
					<button type="button" class="sr-btn sr-btn--secondary sr-btn--sm" data-srcs-do="reject"><?php esc_html_e( 'Reddet', 'scriptraf-consent' ); ?></button>
					<button type="button" class="sr-btn sr-btn--ghost sr-btn--sm" data-srcs-do="prefs" aria-expanded="false"><?php esc_html_e( 'Tercihler', 'scriptraf-consent' ); ?></button>
					<button type="button" class="sr-btn sr-btn--secondary sr-btn--sm" data-srcs-do="save" hidden><?php esc_html_e( 'Seçimi kaydet', 'scriptraf-consent' ); ?></button>
					<button type="button" class="sr-btn sr-btn--primary sr-btn--sm" data-srcs-do="accept"><?php esc_html_e( 'Tümünü kabul et', 'scriptraf-consent' ); ?></button>
				</div>
			</div>
		</div>
		<?php
		foreach ( $cats as $cat => $def ) {
			if ( '' !== trim( $def['code'] ) ) {
				// Yönetici kodu (tam HTML yetkisiyle kaydedildi); izin gelene kadar <template> içinde çalışmaz.
				echo '<template data-srcs-code="' . esc_attr( $cat ) . '">' . $def['code'] . "</template>\n"; // phpcs:ignore WordPress.Security.EscapeOutput
			}
		}
	},
	20
);

// Footer'da "Çerez tercihleri" bağlantısı (ScriptRaf teması); her temada #cerez-tercihleri bağlantısı ya da [sr_cerez_tercihleri] da açar.
add_action(
	'scriptraf/slot/footer_bottom',
	function () {
		if ( srcs_enabled() ) {
			echo '<a href="#cerez-tercihleri" data-srcs-open>' . esc_html__( 'Çerez tercihleri', 'scriptraf-consent' ) . '</a>';
		}
	}
);
add_shortcode( 'sr_cerez_tercihleri', fn() => srcs_enabled() ? '<a href="#cerez-tercihleri" data-srcs-open>' . esc_html__( 'Çerez tercihleri', 'scriptraf-consent' ) . '</a>' : '' );
