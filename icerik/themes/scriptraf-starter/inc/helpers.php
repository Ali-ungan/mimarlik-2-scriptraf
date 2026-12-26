<?php
/**
 * Temaya özel yardımcılar. sr_* fonksiyonları scriptraf-builder'ındır; tema burada starter_* tanımlar.
 *
 * @package ScriptRaf_Starter
 */

/**
 * Site Ayarları › Menü'deki menü (settings/menu.json), tasarıma uygun iç içe dizi olarak.
 * Site içi bağlantı göreli kalır (/hakkimizda); başka siteye giden bağlantı yeni sekmede açılır.
 *
 * @param string $field 'ust_menu' ya da 'alt_menu'.
 * @return array<int, array{baslik: string, url: string, hedef: string, aktif: bool, alt: array}>
 */
function starter_menu( $field ) {
	$host    = wp_parse_url( home_url(), PHP_URL_HOST );
	$current = untrailingslashit( (string) wp_parse_url( add_query_arg( array() ), PHP_URL_PATH ) );
	$build   = function ( $rows ) use ( &$build, $host, $current ) {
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
				'aktif'  => ( ! $external && untrailingslashit( (string) wp_parse_url( $row['url'], PHP_URL_PATH ) ) === $current ) || in_array( true, wp_list_pluck( $alt, 'aktif' ), true ),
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
 * @param array $item starter_menu öğesi.
 * @return string
 */
function starter_target( $item ) {
	return $item['hedef'] ? ' target="' . esc_attr( $item['hedef'] ) . '" rel="noopener"' : '';
}

/**
 * Logo ya da site adı.
 *
 * @param string $class Ek sınıf.
 * @param string $field Ayar alanı: 'logo' ya da koyu zeminde 'logo_acik'.
 */
function starter_logo( $class = '', $field = 'logo' ) {
	$logo = sr_option( $field );
	echo '<a class="' . esc_attr( trim( 'sr-logo ' . $class ) ) . '" href="' . esc_url( home_url( '/' ) ) . '" rel="home">';
	if ( ! empty( $logo['url'] ) ) {
		echo sr_img( $logo, 160, 32, 'h-8 w-auto max-w-full object-contain object-left', get_bloginfo( 'name' ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- sr_img escape eder.
	} else {
		// Uzun site adı dar ekranda header eylemlerini itmesin: tek satır, taşan kısım "…".
		echo '<span class="truncate">' . esc_html( get_bloginfo( 'name' ) ) . '</span>';
	}
	echo '</a>';
}

/**
 * Sosyal medya hesabının platform adı, adresten. Liste yalnız yazımı özel adlar içindir;
 * listede olmayan platform alan adından adlandırılır (ornekplatform.com → Ornekplatform), yani yeni platform kod istemez.
 *
 * @param string $url Hesap adresi.
 * @return string
 */
function starter_social_label( $url ) {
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
