<?php
/**
 * Temanın SEO katmanı (scriptraf-seo başlık, açıklama, paylaşım ve işletme bilgisini verir; tema şunları ekler):
 * görünür içerik yolu + BreadcrumbList, yazıda BlogPosting, projede CreativeWork yapılandırılmış verisi,
 * arama sonuçlarında noindex, yazar arşivinin kapatılması. Hepsi sunucu HTML'inde (JS'e bağlı değil).
 *
 * @package Mimarl_k_2
 */

/**
 * Geçerli sayfanın içerik yolu: [ [ad, url], … ]; son öğe geçerli sayfadır (url boş olabilir).
 *
 * @return array<int, array{0: string, 1: string}>
 */
function mimar2_yol_ogeleri() {
	if ( is_front_page() ) {
		return array();
	}
	$yol  = array( array( __( 'Ana sayfa', 'sr-mimarlik-2' ), home_url( '/' ) ) );
	$blog = (int) get_option( 'page_for_posts' );
	$ekle = function ( $id ) use ( &$yol ) {
		if ( $id ) {
			$yol[] = array( get_the_title( $id ), get_permalink( $id ) );
		}
	};

	if ( is_singular( 'proje' ) || is_tax( 'proje_turu' ) ) {
		$ekle( mimar2_projeler_sayfasi() );
		if ( is_tax() ) {
			$yol[] = array( single_term_title( '', false ), '' );
		} else {
			$yol[] = array( get_the_title(), '' );
		}
	} elseif ( is_singular( 'post' ) ) {
		$ekle( $blog );
		$kategori = get_the_category();
		if ( $kategori ) {
			$yol[] = array( $kategori[0]->name, get_category_link( $kategori[0] ) );
		}
		$yol[] = array( get_the_title(), '' );
	} elseif ( is_home() ) {
		$yol[] = array( $blog ? get_the_title( $blog ) : __( 'Blog', 'sr-mimarlik-2' ), '' );
	} elseif ( is_category() || is_tag() || is_date() || is_search() ) {
		$ekle( $blog );
		if ( is_search() ) {
			/* translators: %s: aranan kelime */
			$yol[] = array( sprintf( __( '"%s" araması', 'sr-mimarlik-2' ), get_search_query() ), '' );
		} elseif ( is_date() ) {
			$yol[] = array( wp_strip_all_tags( get_the_archive_title() ), '' );
		} else {
			$yol[] = array( single_term_title( '', false ), '' );
		}
	} elseif ( is_page() ) {
		foreach ( array_reverse( get_post_ancestors( get_the_ID() ) ) as $ata ) {
			$ekle( $ata );
		}
		$yol[] = array( get_the_title(), '' );
	} elseif ( is_404() ) {
		$yol[] = array( __( 'Sayfa bulunamadı', 'sr-mimarlik-2' ), '' );
	}

	return $yol;
}

/**
 * Görünür içerik yolu.
 *
 * @param string $class Ek sınıf.
 */
function mimar2_yol( $class = '' ) {
	$yol = mimar2_yol_ogeleri();
	if ( count( $yol ) < 2 ) {
		return;
	}
	echo '<nav aria-label="' . esc_attr__( 'İçerik yolu', 'sr-mimarlik-2' ) . '" class="' . esc_attr( $class ) . '"><ol class="yol etiket">';
	foreach ( $yol as $i => $oge ) {
		$son = count( $yol ) - 1 === $i;
		echo '<li>';
		if ( $son || '' === $oge[1] ) {
			echo '<span' . ( $son ? ' aria-current="page"' : '' ) . '>' . esc_html( $oge[0] ) . '</span>';
		} else {
			echo '<a href="' . esc_url( $oge[1] ) . '">' . esc_html( $oge[0] ) . '</a>';
		}
		echo '</li>';
	}
	echo '</ol></nav>';
}

/**
 * JSON-LD bloğu basar.
 *
 * @param array $veri Yapılandırılmış veri.
 */
function mimar2_json_ld( $veri ) {
	echo '<script type="application/ld+json">' . wp_json_encode( $veri, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG ) . "</script>\n";
}

add_action(
	'wp_head',
	function () {
		if ( is_404() ) {
			return;
		}

		$yol = mimar2_yol_ogeleri();
		if ( count( $yol ) > 1 ) {
			$ogeler = array();
			foreach ( $yol as $i => $oge ) {
				$ogeler[] = array_filter(
					array(
						'@type'    => 'ListItem',
						'position' => $i + 1,
						'name'     => $oge[0],
						'item'     => '' !== $oge[1] ? $oge[1] : ( count( $yol ) - 1 === $i ? mimar2_gecerli_url() : '' ),
					)
				);
			}
			mimar2_json_ld(
				array(
					'@context'        => 'https://schema.org',
					'@type'           => 'BreadcrumbList',
					'itemListElement' => $ogeler,
				)
			);
		}

		$yayinci = array(
			'@type' => 'Organization',
			'name'  => get_bloginfo( 'name' ),
			'url'   => home_url( '/' ),
		);
		$logo    = sr_option( 'logo' );
		if ( ! empty( $logo['url'] ) ) {
			$yayinci['logo'] = $logo['url'];
		}

		if ( is_singular( 'post' ) ) {
			$gorsel = get_the_post_thumbnail_url( null, 'full' );
			mimar2_json_ld(
				array_filter(
					array(
						'@context'         => 'https://schema.org',
						'@type'            => 'BlogPosting',
						'headline'         => get_the_title(),
						'description'      => wp_strip_all_tags( get_the_excerpt() ),
						'image'            => $gorsel ? $gorsel : '',
						'datePublished'    => get_the_date( 'c' ),
						'dateModified'     => get_the_modified_date( 'c' ),
						'mainEntityOfPage' => get_permalink(),
						'articleSection'   => wp_list_pluck( get_the_category(), 'name' ),
						'keywords'         => implode( ', ', wp_list_pluck( (array) get_the_tags(), 'name' ) ),
						'author'           => $yayinci,
						'publisher'        => $yayinci,
					)
				)
			);
		} elseif ( is_singular( 'proje' ) ) {
			$id     = get_the_ID();
			$gorsel = array_filter( array_merge( array( get_the_post_thumbnail_url( $id, 'full' ) ), wp_list_pluck( (array) sr_field( 'galeri', $id, array() ), 'url' ) ) );
			mimar2_json_ld(
				array_filter(
					array(
						'@context'        => 'https://schema.org',
						'@type'           => 'CreativeWork',
						'name'            => get_the_title(),
						'description'     => wp_strip_all_tags( get_the_excerpt() ),
						'url'             => get_permalink(),
						'image'           => array_values( $gorsel ),
						'dateCreated'     => (string) sr_field( 'yil', $id ),
						'genre'           => mimar2_proje_turu( $id ),
						'locationCreated' => sr_field( 'konum', $id ) ? array( '@type' => 'Place', 'name' => (string) sr_field( 'konum', $id ) ) : '',
						'creator'         => $yayinci,
					)
				)
			);
		}
	},
	5
);

/**
 * Geçerli sayfanın temiz adresi (sorgu parametresiz).
 *
 * @return string
 */
function mimar2_gecerli_url() {
	if ( is_singular() ) {
		return (string) get_permalink();
	}
	if ( is_category() || is_tag() || is_tax() ) {
		$link = get_term_link( get_queried_object() );
		return is_wp_error( $link ) ? '' : $link;
	}
	if ( is_home() ) {
		$blog = (int) get_option( 'page_for_posts' );
		return $blog ? (string) get_permalink( $blog ) : home_url( '/' );
	}

	return home_url( (string) wp_parse_url( add_query_arg( array() ), PHP_URL_PATH ) );
}

// Arama sonuçları dizine girmez (bağlantılar izlenir).
add_filter(
	'wp_robots',
	function ( $robots ) {
		if ( is_search() ) {
			$robots['noindex'] = true;
		}
		return $robots;
	}
);

// Yazar arşivi kapalı: tek yazarlı sitede bloğun kopyası olur, giriş adını da gösterir.
add_action(
	'template_redirect',
	function () {
		if ( is_author() ) {
			$blog = (int) get_option( 'page_for_posts' );
			wp_safe_redirect( $blog ? get_permalink( $blog ) : home_url( '/' ), 301 );
			exit;
		}
	}
);

// Arşiv başlığından "Kategori:" gibi önekleri kaldır; tür şablonda etiket olarak yazılır.
add_filter( 'get_the_archive_title_prefix', '__return_empty_string' );

// Özet uzunluğu ve "…".
add_filter( 'excerpt_length', fn() => 28 );
add_filter( 'excerpt_more', fn() => '…' );

// Blog araması yalnız yazılarda arar (arama kutusu blog listesinin sayfa başındadır).
add_action(
	'pre_get_posts',
	function ( $query ) {
		if ( ! is_admin() && $query->is_main_query() && $query->is_search() ) {
			$query->set( 'post_type', 'post' );
		}
	}
);

// Liste sayfalarında kendine işaret eden canonical (çekirdek yalnız tekil sayfada basar). Süzgeçli liste noindex'tir, canonical basılmaz.
add_action(
	'wp_head',
	function () {
		if ( ! ( is_home() || is_category() || is_tag() || is_tax() || is_date() ) || mimar2_secili_durum() ) {
			return;
		}
		$paged = mimar2_sayfa();
		$url   = $paged > 1 ? add_query_arg( mimar2_sayfa_param(), $paged, mimar2_gecerli_url() ) : mimar2_gecerli_url();
		if ( $url ) {
			echo '<link rel="canonical" href="' . esc_url( $url ) . '">' . "\n";
		}
	},
	3
);

// Hiçbir kurala uymayan adres 404'tür. Bazı sunucularda (ör. Herd/Valet) PHP_SELF istek adresine eşit geldiği için
// WordPress hatayı siler ve boş sorgu anasayfaya düşer; redirect_canonical da 301 ile anasayfaya yollar (soft 404).
add_filter(
	'request',
	function ( $vars ) {
		global $wp;
		if ( ! $vars && empty( $wp->matched_rule ) && '' !== (string) $wp->request ) {
			$vars['error'] = '404';
		}
		return $vars;
	}
);

/**
 * Sayfalama adres parametresi: Türkçede ?sayfa=2, İngilizcede ?page=2. Dil ScriptRaf Çoklu dil eklentisinden, o yoksa
 * sitenin dilinden okunur. Yeni dilin karşılığı 'mimar2_sayfa_parametreleri' süzgeciyle eklenir; bilinmeyen dil ?page= kullanır.
 *
 * @return string
 */
function mimar2_sayfa_param() {
	$dil = function_exists( 'srl_current' ) ? srl_current() : '';
	if ( '' === $dil ) {
		$dil = strtok( determine_locale(), '_' );
	}
	$harita = (array) apply_filters( 'mimar2_sayfa_parametreleri', array( 'tr' => 'sayfa', 'en' => 'page' ) );

	return isset( $harita[ $dil ] ) ? sanitize_key( $harita[ $dil ] ) : 'page';
}

/**
 * Geçerli liste sayfası (blog, arşivler, arama ve Projeler sayfasındaki liste).
 *
 * @return int
 */
function mimar2_sayfa() {
	return max( 1, (int) get_query_var( 'paged' ) );
}

// ?sayfa=2 sorgunun sayfa numarasıdır (paged). İngilizcedeki ?page= çekirdeğin çok sayfalı yazı değişkeniyle aynı adı
// taşır; liste sayfası sayılsın diye ondan çıkarılır.
add_filter(
	'request',
	function ( $vars ) {
		$param = mimar2_sayfa_param();
		$sayfa = isset( $_GET[ $param ] ) ? absint( $_GET[ $param ] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification -- salt okunan sayfa numarası.
		if ( $sayfa ) {
			$vars['paged'] = $sayfa;
			unset( $vars['page'] );
		}
		return $vars;
	}
);

// Çekirdeğin /page/2/ adresleri tek adrese (?sayfa=2) kalıcı yönlenir; aynı liste iki adreste dizine girmez.
// redirect_canonical (öncelik 10) ?sayfa= adresini /page/2/'ye çevirmeye kalkmasın diye o adreste devre dışıdır.
add_action(
	'template_redirect',
	function () {
		global $wp_rewrite;
		$sayfa = mimar2_sayfa();
		$uri   = remove_query_arg( 'paged' );
		$desen = '#/' . preg_quote( $wp_rewrite->pagination_base, '#' ) . '/\d+/?(?=\?|$)#';
		if ( $sayfa > 1 && preg_match( $desen, $uri ) ) {
			wp_safe_redirect( add_query_arg( mimar2_sayfa_param(), $sayfa, preg_replace( $desen, '/', $uri ) ), 301 );
			exit;
		}
	},
	9
);
add_filter( 'redirect_canonical', fn( $url ) => isset( $_GET[ mimar2_sayfa_param() ] ) ? false : $url ); // phpcs:ignore WordPress.Security.NonceVerification

// Projeler sayfasında listenin sonundan sonraki sayfa (ör. ?sayfa=99) 404'tür; boş liste 200 dönmesin (soft 404).
// Liste modülde kurulduğu için ana sorgu bunu bilmez; aynı süzgeçle yalnız sayı sorulur.
add_action(
	'template_redirect',
	function () {
		$sayfa = mimar2_projeler_sayfasi();
		if ( mimar2_sayfa() < 2 || ! $sayfa || ! is_page( $sayfa ) ) {
			return;
		}
		$durum = mimar2_secili_durum();
		$sayi  = new WP_Query(
			array(
				'post_type'      => 'proje',
				'post_status'    => 'publish',
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'meta_query'     => $durum ? array( array( 'key' => '_sr_durum', 'value' => $durum ) ) : array(), // phpcs:ignore WordPress.DB.SlowDBQuery
			)
		);
		if ( mimar2_sayfa() > (int) ceil( $sayi->found_posts / mimar2_projeler_adet() ) ) {
			global $wp_query;
			$wp_query->set_404();
			status_header( 404 );
			nocache_headers();
		}
	},
	8
);

// Listeyi modülle gösteren Projeler sayfasında 2. sayfanın canonical'ı kendisidir. Listesiz sayfada ?sayfa= yok sayılır
// (canonical temiz adres).
add_filter(
	'get_canonical_url',
	function ( $url, $post ) {
		$liste = mimar2_sayfa() > 1 && is_singular() && get_queried_object_id() === $post->ID && mimar2_projeler_sayfasi() === $post->ID;

		return $liste ? add_query_arg( mimar2_sayfa_param(), mimar2_sayfa(), $url ) : $url;
	},
	20,
	2
);
