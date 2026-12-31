<?php
/**
 * Projeler: tekil adres /proje/<ad>/, türü (mimari, iç mimari…) ayrı sınıflandırma.
 *
 * @package Mimarl_k_2
 */

add_action( 'init', 'mimar2_register_types' );

/**
 * Proje yazı türü ve proje türü sınıflandırması.
 */
function mimar2_register_types() {
	register_post_type(
		'proje',
		array(
			'labels'       => array(
				'name'          => __( 'Projeler', 'sr-mimarlik-2' ),
				'singular_name' => __( 'Proje', 'sr-mimarlik-2' ),
				'add_new'       => /* srl:panel */ __( 'Proje ekle', 'sr-mimarlik-2' ),
				'add_new_item'  => /* srl:panel */ __( 'Proje ekle', 'sr-mimarlik-2' ),
				'edit_item'     => /* srl:panel */ __( 'Projeyi düzenle', 'sr-mimarlik-2' ),
				'new_item'      => /* srl:panel */ __( 'Yeni proje', 'sr-mimarlik-2' ),
				'view_item'     => /* srl:panel */ __( 'Projeyi görüntüle', 'sr-mimarlik-2' ),
				'search_items'  => /* srl:panel */ __( 'Projelerde ara', 'sr-mimarlik-2' ),
				'not_found'     => /* srl:panel */ __( 'Proje yok', 'sr-mimarlik-2' ),
				'all_items'     => /* srl:panel */ __( 'Tüm projeler', 'sr-mimarlik-2' ),
			),
			'public'       => true,
			'show_in_rest' => true,
			'has_archive'  => false,
			'menu_icon'    => 'dashicons-building',
			'menu_position' => 5,
			'rewrite'      => array( 'slug' => 'proje', 'with_front' => false ),
			'supports'     => array( 'title', 'editor', 'excerpt', 'thumbnail', 'page-attributes' ),
		)
	);

	register_taxonomy(
		'proje_turu',
		'proje',
		array(
			'labels'            => array(
				'name'          => __( 'Proje türleri', 'sr-mimarlik-2' ),
				'singular_name' => __( 'Proje türü', 'sr-mimarlik-2' ),
				'add_new_item'  => /* srl:panel */ __( 'Proje türü ekle', 'sr-mimarlik-2' ),
				'edit_item'     => /* srl:panel */ __( 'Proje türünü düzenle', 'sr-mimarlik-2' ),
				'search_items'  => /* srl:panel */ __( 'Türlerde ara', 'sr-mimarlik-2' ),
				'not_found'     => /* srl:panel */ __( 'Tür yok', 'sr-mimarlik-2' ),
			),
			'hierarchical'      => true,
			'show_in_rest'      => true,
			'show_admin_column' => true,
			// Türler dizinlenebilir arşivdir: /projeler/konut/ (süzgeç bağlantıları buraya gider).
			'rewrite'           => array( 'slug' => 'projeler', 'with_front' => false ),
		)
	);
}

add_action( 'after_switch_theme', 'flush_rewrite_rules' );

/**
 * Projenin künye satırı için türü (ilk terim adı).
 *
 * @param int $id Proje.
 * @return string
 */
function mimar2_proje_turu( $id ) {
	$terms = get_the_terms( $id, 'proje_turu' );

	return $terms && ! is_wp_error( $terms ) ? $terms[0]->name : '';
}

/**
 * Projeler: seçilenler sırasıyla, seçim yoksa en yeni $limit proje.
 *
 * @param int[]|int $secilen Builder post alanı.
 * @param int       $limit   Seçim yoksa kaç proje.
 * @return int[]
 */
function mimar2_projeler( $secilen, $limit = 6 ) {
	$secilen = array_filter( array_map( 'absint', (array) $secilen ) );
	$query   = new WP_Query(
		array(
			'post_type'      => 'proje',
			'post_status'    => 'publish',
			'post__in'       => $secilen ? $secilen : array(),
			'orderby'        => $secilen ? 'post__in' : array( 'menu_order' => 'ASC', 'date' => 'DESC' ),
			'posts_per_page' => $secilen ? count( $secilen ) : $limit,
			'fields'         => 'ids',
			'no_found_rows'  => true,
		)
	);

	return $query->posts;
}

/**
 * Projeler sayfası: "Proje listesi" modülünü kullanan ilk yayımlanmış sayfa (süzgeç ve içerik yolu bunu kullanır).
 *
 * @return int Sayfa kimliği ya da 0.
 */
function mimar2_projeler_sayfasi() {
	static $id = null;
	if ( null === $id ) {
		$found = get_posts(
			array(
				'post_type'   => 'page',
				'post_status' => 'publish',
				'numberposts' => 1,
				'fields'      => 'ids',
				'meta_query'  => array( // phpcs:ignore WordPress.DB.SlowDBQuery -- tek, önbelleğe alınan sorgu.
					array(
						'key'     => '_sr_modules',
						'value'   => '"module":"proje-listesi"',
						'compare' => 'LIKE',
					),
				),
			)
		);
		$id = $found ? (int) $found[0] : 0;
	}

	return $id;
}

/**
 * Projeler sayfasındaki "Proje listesi" modülünün sayfa başına proje sayısı (tür arşivleri de bunu kullanır).
 *
 * @return int
 */
function mimar2_projeler_adet() {
	$sayfa    = mimar2_projeler_sayfasi();
	$moduller = $sayfa ? json_decode( (string) get_post_meta( $sayfa, '_sr_modules', true ), true ) : array();
	foreach ( (array) $moduller as $modul ) {
		if ( 'proje-listesi' === ( $modul['module'] ?? '' ) ) {
			return max( 2, (int) ( $modul['data']['adet'] ?? 12 ) );
		}
	}

	return 12;
}

// Tür arşivleri (/projeler/konut/): Projeler sayfasıyla aynı sıra ve sayfa başına aynı sayı.
add_action(
	'pre_get_posts',
	function ( $query ) {
		if ( ! is_admin() && $query->is_main_query() && $query->is_tax( 'proje_turu' ) ) {
			$query->set( 'orderby', array( 'menu_order' => 'ASC', 'date' => 'DESC' ) );
			$query->set( 'posts_per_page', mimar2_projeler_adet() );
		}
	}
);

/**
 * Proje durumları (fields/proje.json ile aynı).
 *
 * @return array<string, string>
 */
function mimar2_durumlar() {
	return array(
		'tamamlandi' => __( 'Tamamlandı', 'sr-mimarlik-2' ),
		'suruyor'    => __( 'Sürüyor', 'sr-mimarlik-2' ),
		'konsept'    => __( 'Konsept', 'sr-mimarlik-2' ),
	);
}

/**
 * Süzgeçte seçilen durum (?durum=), geçersizse boş.
 *
 * @return string
 */
function mimar2_secili_durum() {
	$durum = isset( $_GET['durum'] ) ? sanitize_key( wp_unslash( $_GET['durum'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification -- salt okunan süzgeç.

	return isset( mimar2_durumlar()[ $durum ] ) ? $durum : '';
}

// Tür arşivinde durum süzgeci.
add_action(
	'pre_get_posts',
	function ( $query ) {
		if ( ! is_admin() && $query->is_main_query() && $query->is_tax( 'proje_turu' ) && mimar2_secili_durum() ) {
			$query->set( 'meta_query', array( array( 'key' => '_sr_durum', 'value' => mimar2_secili_durum() ) ) );
		}
	}
);

// Süzgeçli liste (?durum=) dizine girmez; asıl liste ve tür arşivleri girer.
add_filter(
	'wp_robots',
	function ( $robots ) {
		if ( mimar2_secili_durum() ) {
			$robots['noindex'] = true;
		}
		return $robots;
	}
);
