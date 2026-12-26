<?php
/**
 * Temaya özel yardımcılar. sr_* fonksiyonları scriptraf-builder'ındır; tema burada mimar2_* tanımlar.
 *
 * @package Mimarl_k_2
 */

/**
 * Site Ayarları › Menü'deki menü (settings/menu.json), tasarıma uygun iç içe dizi olarak.
 * Site içi bağlantı göreli kalır (/hakkimizda); başka siteye giden bağlantı yeni sekmede açılır.
 *
 * @param string $field 'ust_menu' ya da 'alt_menu'.
 * @return array<int, array{baslik: string, url: string, hedef: string, aktif: bool, alt: array}>
 */
function mimar2_menu( $field ) {
	$host    = wp_parse_url( home_url(), PHP_URL_HOST );
	$current = untrailingslashit( (string) wp_parse_url( add_query_arg( array() ), PHP_URL_PATH ) );
	// Proje ve yazı detaylarında, arşivlerde üst sayfa (Projeler, Blog) etkin görünür.
	$ust = 0;
	if ( is_singular( 'proje' ) || is_tax( 'proje_turu' ) ) {
		$ust = mimar2_projeler_sayfasi();
	} elseif ( is_singular( 'post' ) || is_category() || is_tag() || is_date() || is_home() || is_search() ) {
		$ust = (int) get_option( 'page_for_posts' );
	}
	$ust_yol = $ust ? untrailingslashit( (string) wp_parse_url( get_permalink( $ust ), PHP_URL_PATH ) ) : '';
	$build   = function ( $rows ) use ( &$build, $host, $current, $ust_yol ) {
		$out = array();
		foreach ( (array) $rows as $row ) {
			if ( empty( $row['baslik'] ) || empty( $row['url'] ) ) {
				continue;
			}
			$url_host = wp_parse_url( $row['url'], PHP_URL_HOST );
			$external = $url_host && $url_host !== $host;
			$alt      = $build( $row['acilir'] ?? array() );
			$out[]    = array(
				'baslik' => $row['baslik'],
				'url'    => $row['url'],
				'hedef'  => $external ? '_blank' : '',
				'aktif'  => ( ! $external && false === strpos( $row['url'], '#' ) && in_array( untrailingslashit( (string) wp_parse_url( $row['url'], PHP_URL_PATH ) ), array_filter( array( $current, $ust_yol ), 'strlen' ), true ) ) || in_array( true, wp_list_pluck( $alt, 'aktif' ), true ),
				'alt'    => $alt,
			);
		}
		return $out;
	};

	return $build( sr_option( $field, array() ) );
}

/**
 * Menü öğesinin başka siteye gidiyorsa yeni sekme öznitelikleri.
 *
 * @param array $item mimar2_menu öğesi.
 * @return string
 */
function mimar2_target( $item ) {
	return $item['hedef'] ? ' target="' . esc_attr( $item['hedef'] ) . '" rel="noopener"' : '';
}

/**
 * Logo: koyu ve açık sürüm birlikte basılır; CSS zemine göre birini gösterir (şeffaf header, koyu footer).
 * Logo yüklenmemişse site adı yazılır.
 *
 * @param string $tema 'ikili' (header), 'koyu' ya da 'acik' (footer).
 */
function mimar2_logo( $tema = 'ikili' ) {
	$adlar = array(
		'koyu' => sr_option( 'logo' ),
		'acik' => sr_option( 'logo_acik' ),
	);
	$basilacak = 'ikili' === $tema ? array( 'koyu', 'acik' ) : array( $tema );
	$html      = '';
	foreach ( $basilacak as $ad ) {
		$logo = ! empty( $adlar[ $ad ]['url'] ) ? $adlar[ $ad ] : ( ! empty( $adlar['koyu']['url'] ) ? $adlar['koyu'] : null );
		if ( $logo ) {
			$html .= sprintf(
				'<img class="%s" src="%s" alt="%s" height="40"%s>',
				esc_attr( 'ikili' === $tema ? 'logo-' . $ad : '' ),
				esc_url( $logo['url'] ),
				esc_attr( get_bloginfo( 'name' ) ),
				! empty( $logo['width'] ) && ! empty( $logo['height'] ) ? ' width="' . esc_attr( (string) round( 40 * $logo['width'] / $logo['height'] ) ) . '"' : ''
			);
		}
	}
	if ( '' === $html ) {
		$html = '<span>' . esc_html( get_bloginfo( 'name' ) ) . '</span>';
	}
	echo '<a class="sr-logo" href="' . esc_url( home_url( '/' ) ) . '" rel="home">' . $html . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput -- yukarıda escape edildi.
}

/**
 * Sosyal medya hesaplarını yuvarlak simgeler olarak basar (footer, İletişim modülü). Simge platform adından seçilir;
 * simgesi olmayan platform küre simgesiyle görünür. Ad, ekran okuyucu için aria-label'dadır.
 *
 * @param array $hesaplar Ayarlardaki sosyal_medya listesi (her biri array( 'url' => … )).
 */
function mimar2_social_icons( $hesaplar ) {
	$fill  = array(
		'LinkedIn'  => 'M4.98 3.5a2.5 2.5 0 1 1 0 5 2.5 2.5 0 0 1 0-5zM3 9h4v12H3zm6 0h3.8v1.7h.05c.53-1 1.83-2.05 3.77-2.05 4.03 0 4.78 2.65 4.78 6.1V21h-4v-5.5c0-1.3-.02-3-1.83-3-1.83 0-2.12 1.43-2.12 2.9V21H9z',
		'Pinterest' => 'M12 2a10 10 0 0 0-3.64 19.31c-.09-.79-.17-2 .03-2.86l1.17-4.96s-.3-.6-.3-1.48c0-1.39.81-2.43 1.81-2.43.86 0 1.27.64 1.27 1.41 0 .86-.55 2.15-.83 3.34-.24 1 .5 1.81 1.48 1.81 1.78 0 3.14-1.87 3.14-4.57 0-2.39-1.72-4.06-4.17-4.06-2.84 0-4.51 2.13-4.51 4.34 0 .86.33 1.78.74 2.28a.3.3 0 0 1 .07.29l-.28 1.13c-.04.18-.15.22-.34.13-1.25-.58-2.03-2.41-2.03-3.88 0-3.16 2.29-6.06 6.62-6.06 3.47 0 6.17 2.48 6.17 5.79 0 3.45-2.18 6.23-5.2 6.23-1.02 0-1.97-.53-2.3-1.15l-.62 2.38c-.23.87-.84 1.96-1.25 2.62A10 10 0 1 0 12 2z',
		'Facebook'  => 'M13.5 21v-7.5H16l.4-3h-2.9V8.6c0-.86.25-1.45 1.48-1.45h1.62V4.47a21 21 0 0 0-2.27-.12c-2.25 0-3.83 1.37-3.83 3.9v2.25H8v3h2.5V21z',
		'X'         => 'M17.75 3h3.07l-6.7 7.66L22 21h-6.17l-4.83-6.32L5.47 21H2.4l7.17-8.2L2 3h6.33l4.37 5.77zm-1.08 16.2h1.7L7.4 4.7H5.57z',
		'YouTube'   => 'M21.6 7.2a2.5 2.5 0 0 0-1.76-1.77C18.27 5 12 5 12 5s-6.27 0-7.84.43A2.5 2.5 0 0 0 2.4 7.2 26 26 0 0 0 2 12a26 26 0 0 0 .4 4.8 2.5 2.5 0 0 0 1.76 1.77C5.73 19 12 19 12 19s6.27 0 7.84-.43a2.5 2.5 0 0 0 1.76-1.77A26 26 0 0 0 22 12a26 26 0 0 0-.4-4.8zM10 15V9l5.2 3z',
		'Behance'   => 'M8.2 11.4c.9-.4 1.4-1.1 1.4-2.1 0-2-1.5-2.8-3.6-2.8H1.5v11h4.7c2.2 0 4-1 4-3.3 0-1.4-.7-2.4-2-2.8zM3.8 8.4h1.9c.8 0 1.5.2 1.5 1.1 0 .8-.6 1.1-1.4 1.1h-2zm2.1 7.2H3.8v-2.9h2.1c.9 0 1.6.4 1.6 1.4 0 1.1-.7 1.5-1.6 1.5zM15 5h5v1.4h-5zm2.5 2.1c-2.7 0-4.4 1.9-4.4 4.4 0 2.6 1.6 4.4 4.4 4.4 2.1 0 3.5-1 4.1-3h-2.1c-.2.7-1.1 1.1-1.9 1.1-1.3 0-2-.8-2-2.1h6.2c.1-2.7-1.4-4.8-4.3-4.8zm-1.9 3.5c.1-1.1.8-1.8 1.9-1.8s1.7.7 1.8 1.8z',
	);
	$cizgi = array(
		'Instagram' => '<rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r="0.6" fill="currentColor"/>',
		''          => '<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18"/>',
	);
	echo '<ul class="sosyal-ikonlar">';
	foreach ( $hesaplar as $hesap ) {
		if ( empty( $hesap['url'] ) ) {
			continue;
		}
		$ad  = mimar2_social_label( $hesap['url'] );
		$svg = isset( $fill[ $ad ] )
			? '<svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="' . $fill[ $ad ] . '"/></svg>'
			: '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">' . ( $cizgi[ $ad ] ?? $cizgi[''] ) . '</svg>';
		printf( '<li><a class="sosyal-ikon" href="%1$s" target="_blank" rel="noopener" aria-label="%2$s" title="%2$s">%3$s</a></li>', esc_url( $hesap['url'] ), esc_attr( $ad ), $svg ); // phpcs:ignore WordPress.Security.EscapeOutput -- $svg sabit.
	}
	echo '</ul>';
}

/**
 * Sosyal medya hesabının platform adı, adresten. Liste yalnız yazımı özel adlar içindir;
 * listede olmayan platform alan adından adlandırılır (ornekplatform.com → Ornekplatform), yani yeni platform kod istemez.
 *
 * @param string $url Hesap adresi.
 * @return string
 */
function mimar2_social_label( $url ) {
	$host  = preg_replace( '/^(www|m|mobile)\./', '', strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) ) );
	$names = array(
		'x.com'             => 'X',
		'twitter.com'       => 'X',
		'linkedin.com'      => 'LinkedIn',
		'youtube.com'       => 'YouTube',
		'youtu.be'          => 'YouTube',
		'tiktok.com'        => 'TikTok',
		'wa.me'             => 'WhatsApp',
		'whatsapp.com'      => 'WhatsApp',
		't.me'              => 'Telegram',
		'threads.net'       => 'Threads',
		'threads.com'       => 'Threads',
		'bsky.app'          => 'Bluesky',
		'fb.com'            => 'Facebook',
		'github.com'        => 'GitHub',
		'soundcloud.com'    => 'SoundCloud',
		'tripadvisor.com'   => 'Tripadvisor',
		'tripadvisor.com.tr' => 'Tripadvisor',
		'g.page'            => 'Google',
		'maps.app.goo.gl'   => 'Google Haritalar',
		'goo.gl'            => 'Google Haritalar',
		'vk.com'            => 'VK',
	);
	if ( isset( $names[ $host ] ) ) {
		return $names[ $host ];
	}
	if ( preg_match( '/^(maps\.)?google\.[a-z.]+$/', $host ) && ( 0 === strpos( $host, 'maps.' ) || 0 === strpos( (string) wp_parse_url( $url, PHP_URL_PATH ), '/maps' ) ) ) {
		return 'Google Haritalar';
	}
	// pinterest.com.tr, tr.pinterest.com → Pinterest: alan adının ülke kodundan önceki asıl kısmı.
	$parts = explode( '.', $host );
	$name  = count( $parts ) > 2 && strlen( $parts[ count( $parts ) - 2 ] ) <= 3 ? $parts[ count( $parts ) - 3 ] : ( $parts[ count( $parts ) - 2 ] ?? $host );

	return ucfirst( $name );
}

/**
 * Yazının öne çıkan görseli, sr_img()'nin beklediği biçimde.
 *
 * @param int $post_id Yazı.
 * @return array|null
 */
function mimar2_kapak( $post_id ) {
	$id  = (int) get_post_thumbnail_id( $post_id );
	$src = $id ? wp_get_attachment_image_src( $id, 'full' ) : false;
	if ( ! $src ) {
		return null;
	}

	return array(
		'id'     => $id,
		'url'    => $src[0],
		'alt'    => (string) get_post_meta( $id, '_wp_attachment_image_alt', true ),
		'width'  => (int) $src[1],
		'height' => (int) $src[2],
	);
}

/**
 * Projenin künye bilgileri: konum, yıl, tür, alan (boş olanlar düşer).
 *
 * @param int $id Proje.
 * @return array{konum: string, yil: string, tur: string, alan: string}
 */
function mimar2_kunye( $id ) {
	$alan = sr_field( 'alan', $id );

	return array(
		'konum' => (string) sr_field( 'konum', $id ),
		'yil'   => (string) sr_field( 'yil', $id ),
		'tur'   => mimar2_proje_turu( $id ),
		/* translators: %s: metrekare */
		'alan'  => $alan ? sprintf( __( '%s m²', 'sr-mimarlik-2' ), number_format_i18n( (float) $alan ) ) : '',
	);
}

/**
 * Site Ayarları › İletişim'de seçilen görüşme formu (scriptraf-forms). Form ya da eklenti yoksa boş.
 *
 * @return string
 */
function mimar2_gorusme_formu() {
	$id = absint( sr_option( 'gorusme_formu' ) );

	return $id && shortcode_exists( 'sr_form' ) ? do_shortcode( '[sr_form id="' . $id . '"]' ) : '';
}

/**
 * Ek görseli: genişlik/yükseklik ve srcset ile. İlk ekrandaki (LCP) görsel öncelikli ve tembel olmadan yüklenir.
 * Ek bir videoysa (mp4/webm) sessiz, döngülü, satır içi oynayan <video> basılır; hareket azaltılmışsa JS durdurur.
 *
 * @param array|int $gorsel  Builder görsel dizisi ya da ek kimliği.
 * @param string    $sizes   sizes özniteliği.
 * @param string    $class   Sınıf.
 * @param bool      $oncelik İlk ekran görseli mi.
 * @return string
 */
function mimar2_img( $gorsel, $sizes = '100vw', $class = '', $oncelik = false ) {
	$id = is_array( $gorsel ) ? (int) ( $gorsel['id'] ?? 0 ) : (int) $gorsel;
	if ( ! $id ) {
		return '';
	}
	if ( 0 === strpos( (string) get_post_mime_type( $id ), 'video/' ) ) {
		$meta   = wp_get_attachment_metadata( $id );
		$poster = get_the_post_thumbnail_url( $id, 'full' );
		return sprintf(
			'<video class="%1$s" src="%2$s"%3$s%4$s autoplay muted loop playsinline preload="%5$s" aria-hidden="true" data-video></video>',
			esc_attr( $class ),
			esc_url( wp_get_attachment_url( $id ) ),
			! empty( $meta['width'] ) ? ' width="' . (int) $meta['width'] . '" height="' . (int) $meta['height'] . '"' : '',
			$poster ? ' poster="' . esc_url( $poster ) . '"' : '',
			$oncelik ? 'auto' : 'metadata'
		);
	}
	$attr = array(
		'class'    => $class,
		'sizes'    => $sizes,
		'decoding' => 'async',
		'loading'  => $oncelik ? 'eager' : 'lazy',
	);
	if ( $oncelik ) {
		$attr['fetchpriority'] = 'high';
	}

	return wp_get_attachment_image( $id, 'full', false, $attr );
}

/**
 * Ok simgesi (bağlantı ve düğmelerde).
 *
 * @param string $yon 'sag', 'sol' ya da 'asagi'.
 * @return string
 */
function mimar2_ok( $yon = 'sag' ) {
	$yollar = array(
		'sag'   => 'M3 10h14m-5-5 5 5-5 5',
		'sol'   => 'M17 10H3m5-5-5 5 5 5',
		'asagi' => 'M10 3v14m-5-5 5 5 5-5',
	);

	return '<svg width="18" height="18" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.25" aria-hidden="true"><path d="' . $yollar[ $yon ] . '"/></svg>';
}

/**
 * Yazının tahmini okuma süresi (dakika).
 *
 * @param int $id Yazı.
 * @return int
 */
function mimar2_okuma_suresi( $id ) {
	$kelime = count( preg_split( '/\s+/u', trim( wp_strip_all_tags( (string) get_post_field( 'post_content', $id ) ) ), -1, PREG_SPLIT_NO_EMPTY ) );

	return max( 1, (int) ceil( $kelime / 200 ) );
}

/**
 * Bağlantı görüşme penceresini mi açıyor: "#gorusme" ile biten adresler.
 *
 * @param string $url Bağlantı.
 * @return string data-gorusme özniteliği ya da boş.
 */
function mimar2_gorusme_attr( $url ) {
	return '#gorusme' === substr( (string) $url, -8 ) ? ' data-gorusme' : '';
}

/**
 * Modül bölümünün açılış öznitelikleri: sınıf, kimlik ve zemin. "Açık mermer" zeminli bölüm yuvarlak köşeli açık bir
 * odadır (data-sr-scheme="light"); art arda açık bölümler tek oda olur (CSS).
 *
 * @param array  $data       Modül alanları (zemin).
 * @param array  $module     Modül kimliği.
 * @param string $sinif      Ek sınıflar.
 * @param string $varsayilan Zemin alanı boşsa: 'koyu' ya da 'acik'.
 * @return string
 */
function mimar2_bolum( $data, $module, $sinif = '', $varsayilan = 'koyu' ) {
	$acik = 'acik' === ( ! empty( $data['zemin'] ) ? $data['zemin'] : $varsayilan );

	return sprintf(
		' class="%s" id="%s"%s',
		esc_attr( trim( 'sr-section ' . ( $acik ? 'oda ' : '' ) . $sinif ) ),
		esc_attr( $module['id'] ),
		$acik ? ' data-sr-scheme="light"' : ''
	);
}
