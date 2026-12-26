<?php
/**
 * Plugin Name:       ScriptRaf SEO
 * Description:       Sayfalarınızın arama motorlarında ve sosyal medyada nasıl görüneceğini belirlersiniz: başlık, açıklama, odak anahtar kelime ve SEO kontrolü, paylaşım görseli, kanonik adres, kategori SEO'su, doğrulama kodları ve işletme bilgisi.
 * Version:           1.1.1
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Requires Plugins:  scriptraf-builder
 * Author:            ScriptRaf
 * Author URI:        https://scriptraf.com
 * License:           GPL-2.0-or-later
 * Text Domain:       scriptraf-seo
 * Update URI:        https://scriptraf.com/scriptraf-seo
 *
 * Ayarlar Site Ayarları › SEO'da (dile göre ayrı), sayfa bazındaki alanlar düzenleme ekranındaki
 * "Arama motoru ve paylaşım" kutusunda. İkisi de scriptraf-builder alanıdır.
 *
 * @package ScriptRaf_SEO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_filter(
	'scriptraf/builder/settings_defs',
	function ( $defs ) {
		$defs['seo'] = array(
			'name'   => 'seo',
			'label'  => __( 'SEO', 'scriptraf-seo' ),
			'order'  => 50,
			'fields' => array(
				array( 'type' => 'tab', 'label' => __( 'Anasayfa', 'scriptraf-seo' ) ),
				array( 'name' => 'seo_anasayfa_baslik', 'label' => __( 'Anasayfa başlığı', 'scriptraf-seo' ), 'type' => 'text', 'placeholder' => get_bloginfo( 'name' ), 'instructions' => __( 'Google sonuçlarında ve tarayıcı sekmesinde görünür. 60 karaktere kadar. Boşsa site adı kullanılır.', 'scriptraf-seo' ) ),
				array( 'name' => 'seo_anasayfa_aciklama', 'label' => __( 'Anasayfa açıklaması', 'scriptraf-seo' ), 'type' => 'textarea', 'rows' => 3, 'instructions' => __( 'Google sonuçlarında başlığın altındaki metin. 150–160 karakter idealdir.', 'scriptraf-seo' ) ),
				array( 'name' => 'seo_gorsel', 'label' => __( 'Varsayılan paylaşım görseli', 'scriptraf-seo' ), 'type' => 'image', 'mime' => 'jpg,jpeg,png,webp', 'width' => 50, 'instructions' => __( 'Bağlantı WhatsApp, Facebook, LinkedIn gibi yerlerde paylaşılınca görünür. 1200×630 px. Sayfanın kendi görseli yoksa bu kullanılır.', 'scriptraf-seo' ) ),
				array( 'type' => 'tab', 'label' => __( 'Dizin', 'scriptraf-seo' ) ),
				array(
					'name'         => 'seo_ayrac',
					'label'        => __( 'Başlık ayracı', 'scriptraf-seo' ),
					'type'         => 'choice',
					'display'      => 'select',
					'width'        => 34,
					'choices'      => array(
						'|' => '|',
						'–' => '–',
						'·' => '·',
						'—' => '—',
					),
					'default'      => '|',
					'instructions' => __( 'Sayfa adıyla site adı arasında: "Hakkımızda | Site adı".', 'scriptraf-seo' ),
				),
				array( 'name' => 'seo_gizle_etiket', 'label' => __( 'Etiket sayfalarını arama motorlarında gösterme', 'scriptraf-seo' ), 'type' => 'toggle', 'width' => 33, 'instructions' => __( 'Etiketler çok ve az yazılıysa ince içerik sayılabilir.', 'scriptraf-seo' ) ),
				array( 'name' => 'seo_gizle_tarih', 'label' => __( 'Tarih arşivlerini arama motorlarında gösterme', 'scriptraf-seo' ), 'type' => 'toggle', 'width' => 33, 'default' => true, 'instructions' => __( 'Ay/yıl sayfaları genelde kategori sayfalarının kopyasıdır.', 'scriptraf-seo' ) ),
				array( 'type' => 'tab', 'label' => __( 'Doğrulama', 'scriptraf-seo' ) ),
				array( 'name' => 'seo_google', 'label' => __( 'Google Search Console', 'scriptraf-seo' ), 'type' => 'text', 'instructions' => __( 'Search Console\'un verdiği HTML etiketini ya da yalnız içindeki kodu yapıştırın.', 'scriptraf-seo' ) ),
				array( 'name' => 'seo_bing', 'label' => __( 'Bing Webmaster', 'scriptraf-seo' ), 'type' => 'text', 'width' => 50 ),
				array( 'name' => 'seo_yandex', 'label' => __( 'Yandex Webmaster', 'scriptraf-seo' ), 'type' => 'text', 'width' => 50 ),
				array( 'type' => 'tab', 'label' => __( 'İşletme', 'scriptraf-seo' ) ),
				array(
					'name'         => 'seo_isletme',
					'label'        => __( 'İşletme türü', 'scriptraf-seo' ),
					'type'         => 'choice',
					'choices'      => array(
						'Organization'  => __( 'Şirket / kurum', 'scriptraf-seo' ),
						'LocalBusiness' => __( 'Yerel işletme (ziyaret edilen dükkân, ofis, klinik)', 'scriptraf-seo' ),
					),
					'default'      => 'Organization',
					'instructions' => __( 'Arama motorlarına işletme bilgisi olarak ad, logo ve İletişim ayarlarındaki telefon, e-posta, adres ve sosyal medya hesapları gönderilir.', 'scriptraf-seo' ),
				),
			),
		);
		return $defs;
	}
);

add_filter(
	'scriptraf/builder/field_groups',
	function ( $groups ) {
		$groups['seo'] = array(
			'name'     => 'seo',
			'label'    => __( 'Arama motoru ve paylaşım', 'scriptraf-seo' ),
			'priority' => 'low',
			'location' => array( 'post_type' => array_values( array_diff( get_post_types( array( 'public' => true ) ), array( 'attachment' ) ) ) ),
			'fields'   => array(
				array( 'type' => 'tab', 'label' => __( 'Arama sonucu', 'scriptraf-seo' ) ),
				array( 'name' => 'seo_odak', 'label' => __( 'Odak anahtar kelime', 'scriptraf-seo' ), 'type' => 'text', 'placeholder' => __( 'Örnek: bodrum villa projesi', 'scriptraf-seo' ), 'instructions' => __( 'Bu sayfanın Google\'da bulunmasını istediğiniz arama. Kaydettikten sonra "SEO kontrolü" kutusu başlık, açıklama, adres ve içerikte geçip geçmediğini gösterir.', 'scriptraf-seo' ) ),
				array( 'name' => 'seo_baslik', 'label' => __( 'Başlık', 'scriptraf-seo' ), 'type' => 'text', 'instructions' => __( 'Google sonuçlarında ve tarayıcı sekmesinde görünür. 60 karaktere kadar. Boşsa sayfanın adı kullanılır.', 'scriptraf-seo' ) ),
				array( 'name' => 'seo_aciklama', 'label' => __( 'Açıklama', 'scriptraf-seo' ), 'type' => 'textarea', 'rows' => 2, 'instructions' => __( 'Google sonuçlarında başlığın altındaki metin. 150–160 karakter idealdir.', 'scriptraf-seo' ) ),
				array( 'type' => 'tab', 'label' => __( 'Paylaşım', 'scriptraf-seo' ) ),
				array( 'name' => 'seo_sosyal_baslik', 'label' => __( 'Paylaşım başlığı', 'scriptraf-seo' ), 'type' => 'text', 'width' => 50, 'instructions' => __( 'WhatsApp, Facebook, LinkedIn kartındaki başlık. Boşsa arama sonucu başlığı.', 'scriptraf-seo' ) ),
				array( 'name' => 'seo_gorsel', 'label' => __( 'Paylaşım görseli', 'scriptraf-seo' ), 'type' => 'image', 'mime' => 'jpg,jpeg,png,webp', 'width' => 50, 'instructions' => __( '1200×630 px. Boşsa öne çıkan görsel, o da yoksa varsayılan paylaşım görseli kullanılır.', 'scriptraf-seo' ) ),
				array( 'type' => 'tab', 'label' => __( 'Gelişmiş', 'scriptraf-seo' ) ),
				array( 'name' => 'seo_gizle', 'label' => __( 'Arama motorlarında gösterme', 'scriptraf-seo' ), 'type' => 'toggle', 'width' => 50, 'instructions' => __( 'Teşekkür sayfası gibi aranınca çıkması istenmeyen sayfalar için.', 'scriptraf-seo' ) ),
				array( 'name' => 'seo_nofollow', 'label' => __( 'Sayfadaki bağlantıları izletme', 'scriptraf-seo' ), 'type' => 'toggle', 'width' => 50, 'instructions' => __( 'Arama motoru bu sayfadaki bağlantıları takip etmez (nofollow). Genelde kapalı kalmalı.', 'scriptraf-seo' ) ),
				array( 'name' => 'seo_kanonik', 'label' => __( 'Kanonik adres', 'scriptraf-seo' ), 'type' => 'url', 'instructions' => __( 'Aynı içerik başka bir adreste de varsa asıl adresi yazın. Boşsa sayfanın kendi adresi.', 'scriptraf-seo' ) ),
			),
		);
		// Kategori, etiket ve proje türü gibi sınıflandırma sayfaları.
		$groups['seo_terim'] = array(
			'name'     => 'seo_terim',
			'label'    => __( 'Arama motoru', 'scriptraf-seo' ),
			'location' => array( 'taxonomy' => array_values( array_diff( get_taxonomies( array( 'public' => true ) ), array( 'post_format' ) ) ) ),
			'fields'   => array(
				array( 'name' => 'seo_baslik', 'label' => __( 'SEO başlığı', 'scriptraf-seo' ), 'type' => 'text', 'instructions' => __( 'Boşsa adı kullanılır. 60 karaktere kadar.', 'scriptraf-seo' ) ),
				array( 'name' => 'seo_aciklama', 'label' => __( 'SEO açıklaması', 'scriptraf-seo' ), 'type' => 'textarea', 'rows' => 2, 'instructions' => __( 'Boşsa açıklaması kullanılır. 150–160 karakter.', 'scriptraf-seo' ) ),
				array( 'name' => 'seo_gizle', 'label' => __( 'Arama motorlarında gösterme', 'scriptraf-seo' ), 'type' => 'toggle' ),
			),
		);
		return $groups;
	}
);

/**
 * Başka bir SEO eklentisi çalışıyorsa ön yüze hiçbir şey basılmaz (çift etiket olmasın).
 *
 * @return bool
 */
function srseo_active() {
	return function_exists( 'sr_option' ) && ! defined( 'WPSEO_VERSION' ) && ! class_exists( 'RankMath' ) && ! defined( 'AIOSEO_VERSION' ) && ! defined( 'SEOPRESS_VERSION' );
}

/**
 * Ayarları sayfa bazında okunan nesne: tekil içerik ya da yazılar sayfası.
 *
 * @return int
 */
function srseo_object() {
	return is_singular() || ( is_home() && ! is_front_page() ) ? (int) get_queried_object_id() : 0;
}

/**
 * Sınıflandırma sayfasında terimin alan anahtarı ('term_<id>'), değilse ''.
 *
 * @return string
 */
function srseo_term() {
	return is_category() || is_tag() || is_tax() ? 'term_' . (int) get_queried_object_id() : '';
}

/**
 * Düz metne çevirip kısaltır.
 *
 * @param string $text Metin.
 * @return string
 */
function srseo_trim( $text ) {
	$text = trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( strip_shortcodes( (string) $text ) ) ) );

	return mb_strlen( $text ) > 160 ? rtrim( mb_substr( $text, 0, 157 ) ) . '…' : $text;
}

/**
 * Sayfanın açıklaması: elle yazılan → özet → içerik; anasayfada ayardaki; kategoride açıklaması.
 *
 * @return string
 */
function srseo_description() {
	$id = srseo_object();
	if ( $id && sr_field( 'seo_aciklama', $id ) ) {
		return srseo_trim( sr_field( 'seo_aciklama', $id ) );
	}
	if ( is_front_page() ) {
		return srseo_trim( sr_option( 'seo_anasayfa_aciklama', get_bloginfo( 'description' ) ) );
	}
	if ( $id ) {
		$post = get_post( $id );
		return srseo_trim( has_excerpt( $post ) ? $post->post_excerpt : $post->post_content );
	}
	if ( srseo_term() ) {
		return srseo_trim( sr_field( 'seo_aciklama', srseo_term(), term_description() ) );
	}

	return '';
}

/**
 * Paylaşım görseli: sayfanın → öne çıkan → varsayılan.
 *
 * @return array|null {url,width,height,alt}
 */
function srseo_image() {
	$id    = srseo_object();
	$image = $id ? sr_field( 'seo_gorsel', $id ) : null;
	if ( ! $image && $id && has_post_thumbnail( $id ) ) {
		$src   = wp_get_attachment_image_src( get_post_thumbnail_id( $id ), 'large' );
		$image = $src ? array( 'url' => $src[0], 'width' => $src[1], 'height' => $src[2], 'alt' => get_post_meta( get_post_thumbnail_id( $id ), '_wp_attachment_image_alt', true ) ) : null;
	}

	return $image ? $image : sr_option( 'seo_gorsel' );
}

/**
 * Doğrulama alanına etiketin tamamı yapıştırılmışsa yalnız content değeri alınır.
 *
 * @param string $value Girilen.
 * @return string
 */
function srseo_verification( $value ) {
	return preg_match( '/content=["\']([^"\']+)["\']/', (string) $value, $m ) ? $m[1] : trim( (string) $value );
}

add_filter(
	'pre_get_document_title',
	function ( $title ) {
		if ( ! srseo_active() ) {
			return $title;
		}
		$id     = srseo_object();
		$custom = $id ? sr_field( 'seo_baslik', $id ) : null;
		if ( ! $custom && srseo_term() ) {
			$custom = sr_field( 'seo_baslik', srseo_term() );
		}
		if ( ! $custom && is_front_page() ) {
			$custom = sr_option( 'seo_anasayfa_baslik' );
		}
		return $custom ? wp_strip_all_tags( $custom ) : $title;
	},
	20
);

add_filter( 'document_title_separator', fn( $sep ) => srseo_active() ? (string) sr_option( 'seo_ayrac', $sep ) : $sep );

// Kanonik adres: elle yazılan; WordPress'in rel=canonical etiketi bunu basar.
add_filter(
	'get_canonical_url',
	function ( $url, $post ) {
		$custom = srseo_active() ? sr_field( 'seo_kanonik', $post->ID ) : '';
		return $custom ? $custom : $url;
	},
	10,
	2
);

add_filter(
	'wp_robots',
	function ( $robots ) {
		if ( ! srseo_active() ) {
			return $robots;
		}
		$id = srseo_object();
		if ( ( $id && sr_field( 'seo_gizle', $id ) ) || ( srseo_term() && sr_field( 'seo_gizle', srseo_term() ) ) || ( is_tag() && sr_option( 'seo_gizle_etiket' ) ) || ( is_date() && sr_option( 'seo_gizle_tarih', true ) ) ) {
			$robots['noindex'] = true; // Bağlantıları izlenmeye devam eder (follow varsayılandır).
		}
		if ( $id && sr_field( 'seo_nofollow', $id ) ) {
			$robots['nofollow'] = true;
		}
		return $robots;
	}
);

add_action(
	'wp_head',
	function () {
		if ( ! srseo_active() || is_404() ) {
			return;
		}
		$tags = array();
		foreach ( array( 'google-site-verification' => 'seo_google', 'msvalidate.01' => 'seo_bing', 'yandex-verification' => 'seo_yandex' ) as $meta => $option ) {
			$code = is_front_page() ? srseo_verification( sr_option( $option, '' ) ) : '';
			if ( '' !== $code ) {
				$tags[] = array( 'name', $meta, $code );
			}
		}

		$description = srseo_description();
		$title       = wp_get_document_title();
		$id          = srseo_object();
		$url         = is_front_page() ? home_url( '/' ) : ( $id ? wp_get_canonical_url( $id ) : ( srseo_term() ? get_term_link( get_queried_object() ) : '' ) );
		$image       = srseo_image();

		if ( '' !== $description ) {
			$tags[] = array( 'name', 'description', $description );
		}
		$tags[] = array( 'property', 'og:type', $id && 'post' === get_post_type( $id ) ? 'article' : 'website' );
		$tags[] = array( 'property', 'og:site_name', get_bloginfo( 'name' ) );
		$tags[] = array( 'property', 'og:locale', get_locale() );
		$tags[] = array( 'property', 'og:title', $id && sr_field( 'seo_sosyal_baslik', $id ) ? wp_strip_all_tags( sr_field( 'seo_sosyal_baslik', $id ) ) : $title );
		if ( '' !== $description ) {
			$tags[] = array( 'property', 'og:description', $description );
		}
		if ( $url && ! is_wp_error( $url ) ) {
			$tags[] = array( 'property', 'og:url', $url );
		}
		if ( ! empty( $image['url'] ) ) {
			$tags[] = array( 'property', 'og:image', $image['url'] );
			if ( ! empty( $image['width'] ) ) {
				$tags[] = array( 'property', 'og:image:width', $image['width'] );
				$tags[] = array( 'property', 'og:image:height', $image['height'] );
			}
			if ( ! empty( $image['alt'] ) ) {
				$tags[] = array( 'property', 'og:image:alt', $image['alt'] );
			}
		}
		$tags[] = array( 'name', 'twitter:card', empty( $image['url'] ) ? 'summary' : 'summary_large_image' );

		foreach ( $tags as $tag ) {
			printf( '<meta %s="%s" content="%s">' . "\n", esc_attr( $tag[0] ), esc_attr( $tag[1] ), esc_attr( (string) $tag[2] ) );
		}

		// İşletme bilgisi (yapılandırılmış veri): yalnız anasayfada, İletişim ayarlarından.
		if ( is_front_page() ) {
			$logo   = sr_option( 'logo' );
			$social = array_values( array_filter( wp_list_pluck( (array) sr_option( 'sosyal_medya', array() ), 'url' ) ) );
			$data   = array_filter(
				array(
					'@context'  => 'https://schema.org',
					'@type'     => sr_option( 'seo_isletme', 'Organization' ),
					'name'      => get_bloginfo( 'name' ),
					'url'       => home_url( '/' ),
					'logo'      => $logo['url'] ?? '',
					'image'     => $logo['url'] ?? '',
					'telephone' => (string) sr_option( 'telefon', '' ),
					'email'     => (string) sr_option( 'eposta', '' ),
					'address'   => sr_option( 'adres' ) ? array( '@type' => 'PostalAddress', 'streetAddress' => trim( preg_replace( '/\s+/', ' ', (string) sr_option( 'adres' ) ) ) ) : '',
					'sameAs'    => $social,
				)
			);
			$data = (array) apply_filters( 'scriptraf/seo/schema', $data );
			echo '<script type="application/ld+json">' . wp_json_encode( $data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG ) . "</script>\n";
		}
	},
	2
);

// Site haritası (/wp-sitemap.xml) wp_robots ile aynı kuralı izler: noindex olan hiçbir adres haritaya girmez.
// Gizlenen yazılar ve terimler çıkar, etiketler ayardan kapatıldıysa etiket haritası hiç yoktur; kullanıcı listesi
// (giriş adları) yayımlanmaz. Kapalı "gizle" anahtarı meta'yı siler, bu yüzden "meta yok" = görünür.
add_filter(
	'wp_sitemaps_posts_query_args',
	function ( $args ) {
		$args['meta_query'][] = array( 'key' => '_sr_seo_gizle', 'compare' => 'NOT EXISTS' ); // phpcs:ignore WordPress.DB.SlowDBQuery
		return $args;
	}
);
add_filter(
	'wp_sitemaps_taxonomies_query_args',
	function ( $args ) {
		$args['meta_query'][] = array( 'key' => '_sr_seo_gizle', 'compare' => 'NOT EXISTS' ); // phpcs:ignore WordPress.DB.SlowDBQuery
		return $args;
	}
);
add_filter(
	'wp_sitemaps_taxonomies',
	function ( $taxonomies ) {
		if ( srseo_active() && sr_option( 'seo_gizle_etiket' ) ) {
			unset( $taxonomies['post_tag'] );
		}
		return $taxonomies;
	}
);
add_filter( 'wp_sitemaps_add_provider', fn( $provider, $name ) => 'users' === $name ? false : $provider, 10, 2 );

require_once __DIR__ . '/includes/kontrol.php';
