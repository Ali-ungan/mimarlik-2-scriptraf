<?php
/**
 * Tanımlar: temanın (ve eklentilerin) modules/, settings/, fields/ klasörlerindeki JSON dosyaları.
 *
 * @package ScriptRaf_Builder
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Temanın add_theme_support( 'scriptraf-builder', … ) bildirimi, varsayılanlarıyla.
 *
 * @return array{modules:string,settings:string,fields:string,post_types:array}
 */
function srb_config() {
	$support = get_theme_support( 'scriptraf-builder' );
	$support = is_array( $support ) && isset( $support[0] ) && is_array( $support[0] ) ? $support[0] : array();

	return wp_parse_args(
		$support,
		array(
			'modules'    => get_template_directory() . '/modules',
			'settings'   => get_template_directory() . '/settings',
			'fields'     => get_template_directory() . '/fields',
			'post_types' => array( 'page' ),
		)
	);
}

/**
 * JSON tanım dosyası. Bozuk dosya sessizce atlanmaz: geliştirme ortamında hata kaydına düşer.
 *
 * @param string $file Yol.
 * @return array|null
 */
function srb_read_json( $file ) {
	$def = json_decode( (string) file_get_contents( $file ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	if ( ! is_array( $def ) || empty( $def['name'] ) || ! isset( $def['fields'] ) || ! is_array( $def['fields'] ) ) {
		if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
			error_log( 'scriptraf-builder: geçersiz tanım ' . $file ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
		}
		return null;
	}

	return $def;
}

/**
 * Modül tanımları: ad → tanım (+ dir). Eklentiler scriptraf/builder/module_dirs ile klasör ekler; aynı adda tema kazanır.
 *
 * @return array
 */
function srb_modules_defs() {
	static $defs = null;
	if ( null !== $defs ) {
		return $defs;
	}
	$defs = array();
	$dirs = array_reverse( (array) apply_filters( 'scriptraf/builder/module_dirs', array( srb_config()['modules'] ) ) );
	foreach ( $dirs as $dir ) { // Tema ilk sıradadır; ters sırayla okununca en son yazan tema olur.
		foreach ( (array) glob( trailingslashit( $dir ) . '*/fields.json' ) as $file ) {
			$def = srb_read_json( $file );
			if ( $def ) {
				$def['dir']            = dirname( $file );
				$defs[ $def['name'] ] = $def;
			}
		}
	}
	uasort( $defs, fn( $a, $b ) => strcmp( $a['label'] ?? $a['name'], $b['label'] ?? $b['name'] ) );

	return $defs;
}

/**
 * Ayar sayfaları: ad → tanım, order'a göre.
 *
 * @return array
 */
function srb_settings_defs() {
	static $defs = null;
	// WordPress yüklenmeden okunan liste önbelleğe alınmaz: eklenti grupları init'te kaydolan sınıflandırmalara bakabilir.
	if ( null === $defs || ! did_action( 'wp_loaded' ) ) {
		$defs = array();
		foreach ( (array) glob( trailingslashit( srb_config()['settings'] ) . '*.json' ) as $file ) {
			$def = srb_read_json( $file );
			if ( $def ) {
				$defs[ $def['name'] ] = $def;
			}
		}
		// Eklentiler kendi ayar sayfalarını ekler (SEO, Çerezler …); aynı adda tema kazanır.
		$defs = array_merge( array_filter( (array) apply_filters( 'scriptraf/builder/settings_defs', array() ), 'is_array' ), $defs );
		uasort( $defs, fn( $a, $b ) => ( $a['order'] ?? 50 ) <=> ( $b['order'] ?? 50 ) );
	}

	return $defs;
}

/**
 * Yazı türü / şablon / terim alan grupları.
 *
 * @return array
 */
function srb_field_groups() {
	static $defs = null;
	// WordPress yüklenmeden okunan liste önbelleğe alınmaz: eklenti grupları init'te kaydolan sınıflandırmalara bakabilir.
	if ( null === $defs || ! did_action( 'wp_loaded' ) ) {
		$defs = array();
		foreach ( (array) glob( trailingslashit( srb_config()['fields'] ) . '*.json' ) as $file ) {
			$def = srb_read_json( $file );
			if ( $def ) {
				$defs[ $def['name'] ] = $def;
			}
		}
		// Eklentiler kendi alan gruplarını ekler (ör. SEO kutusu); aynı adda tema kazanır.
		$defs = array_merge( array_filter( (array) apply_filters( 'scriptraf/builder/field_groups', array() ), 'is_array' ), $defs );
	}

	return $defs;
}

/**
 * Bir yazıda geçerli alan grupları (yazı türü ya da sayfa şablonuna göre).
 *
 * @param WP_Post $post Yazı.
 * @return array
 */
function srb_groups_for_post( $post ) {
	$template = get_page_template_slug( $post );

	return array_filter(
		srb_field_groups(),
		function ( $group ) use ( $post, $template ) {
			$loc = $group['location'] ?? array();
			return in_array( $post->post_type, (array) ( $loc['post_type'] ?? array() ), true )
				|| ( '' !== $template && in_array( $template, (array) ( $loc['template'] ?? array() ), true ) );
		}
	);
}

/**
 * Bir terimde geçerli alan grupları.
 *
 * @param string $taxonomy Sınıflandırma.
 * @return array
 */
function srb_groups_for_taxonomy( $taxonomy ) {
	return array_filter( srb_field_groups(), fn( $g ) => in_array( $taxonomy, (array) ( $g['location']['taxonomy'] ?? array() ), true ) );
}

/**
 * Veri tutan alanlar (tab'lar düşer).
 *
 * @param array $fields Alan tanımları.
 * @return array
 */
function srb_data_fields( $fields ) {
	return array_filter( $fields, fn( $f ) => 'tab' !== ( $f['type'] ?? '' ) && ! empty( $f['name'] ) );
}

/**
 * Sayfanın modül düzenleyicisi kilitli mi (tema lisansı etkin değil vb.).
 *
 * @return bool
 */
function srb_locked() {
	return (bool) apply_filters( 'scriptraf/builder/locked', false );
}

// Modüller sayfa düzeltmelerinde (revisions) de saklanır ve geri yüklenir.
add_action(
	'init',
	function () {
		foreach ( (array) srb_config()['post_types'] as $type ) {
			register_post_meta(
				$type,
				'_sr_modules',
				array(
					'type'              => 'string',
					'single'            => true,
					'revisions_enabled' => post_type_supports( $type, 'revisions' ),
					'auth_callback'     => fn( $allowed, $key, $post_id ) => current_user_can( 'edit_post', $post_id ),
				)
			);
		}
	},
	20
);
