<?php
/**
 * Şablon API'si (builder.md §7). Temalar yalnız bu fonksiyonları kullanır.
 *
 * @package ScriptRaf_Builder
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Ayar değeri. Şablon ayarın hangi sayfada olduğunu bilmez; boşsa varsayılan döner.
 *
 * @param string $name    Ayar adı.
 * @param mixed  $default Varsayılan.
 * @return mixed
 */
function sr_option( $name, $default = null ) {
	static $cache = array();
	foreach ( srb_settings_defs() as $page => $def ) {
		foreach ( srb_data_fields( $def['fields'] ) as $field ) {
			if ( $field['name'] === $name ) {
				$key = srb_settings_key( $page );
				if ( ! isset( $cache[ $key ] ) ) {
					$cache[ $key ] = srb_normalize_set( $def['fields'], (array) get_option( $key, array() ), array( 'type' => 'option', 'page' => $page ) );
				}
				$value = $cache[ $key ][ $name ];
				return srb_is_empty( $value ) ? $default : $value;
			}
		}
	}

	return $default;
}

/**
 * Yazı ya da terim alanı (fields/<grup>.json). Terim için 'term_<id>'.
 *
 * @param string          $name    Alan adı.
 * @param int|string|null $object  Yazı kimliği, 'term_<id>' ya da null (geçerli yazı).
 * @param mixed           $default Varsayılan.
 * @return mixed
 */
function sr_field( $name, $object = null, $default = null ) {
	$is_term = is_string( $object ) && 0 === strpos( $object, 'term_' );
	$id      = $is_term ? absint( substr( $object, 5 ) ) : ( $object ? absint( $object ) : get_the_ID() );
	if ( ! $id ) {
		return $default;
	}
	$raw = $is_term ? get_term_meta( $id, '_sr_' . $name, true ) : get_post_meta( $id, '_sr_' . $name, true );

	foreach ( srb_field_groups() as $group ) {
		foreach ( srb_data_fields( $group['fields'] ) as $field ) {
			if ( $field['name'] === $name ) {
				$value = apply_filters( 'scriptraf/builder/value', srb_normalize( $field, '' === $raw ? null : $raw ), array( 'type' => 'field', 'object' => $object, 'field' => $name ) );
				return srb_is_empty( $value ) ? $default : $value;
			}
		}
	}

	return srb_is_empty( $raw ) ? $default : $raw;
}

/**
 * Sayfanın gizlenmemiş, tanımı mevcut modülleri: [{id, name, data}] (data normalleşmiş).
 *
 * @param int|null $post_id Yazı.
 * @return array
 */
function sr_modules( $post_id = null ) {
	$post_id = $post_id ? $post_id : get_the_ID();
	$defs    = srb_modules_defs();
	$out     = array();
	foreach ( srb_stored_modules( (int) $post_id ) as $m ) {
		if ( empty( $m['hidden'] ) && isset( $defs[ $m['module'] ] ) ) {
			$out[] = array(
				'id'   => sanitize_html_class( $m['id'] ),
				'name' => $m['module'],
				'data' => srb_normalize_set( $defs[ $m['module'] ]['fields'], (array) ( $m['data'] ?? array() ), array( 'type' => 'module', 'module' => $m['module'], 'post' => $post_id ) ),
			);
		}
	}

	return $out;
}

/**
 * @param int|null $post_id Yazı.
 * @return bool
 */
function sr_has_modules( $post_id = null ) {
	return (bool) sr_modules( $post_id );
}

/**
 * Sayfanın modüllerini sırayla basar.
 *
 * @param int|null $post_id Yazı.
 */
function sr_render_modules( $post_id = null ) {
	foreach ( sr_modules( $post_id ) as $index => $m ) {
		srb_include_module( $m['name'], $m['data'], array( 'id' => $m['id'], 'name' => $m['name'] ), $index );
	}
}

/**
 * Tek modülü şablon içinden basar (aynı tasarımı başka yerde kullanmak için). $data ham ya da normalleşmiş olabilir.
 *
 * @param string $name Modül adı.
 * @param array  $data Alan değerleri.
 */
function sr_render_module( $name, $data = array() ) {
	$defs = srb_modules_defs();
	if ( isset( $defs[ $name ] ) ) {
		static $n = 0;
		srb_include_module( $name, srb_normalize_set( $defs[ $name ]['fields'], (array) $data, array( 'type' => 'module', 'module' => $name ) ), array( 'id' => 'm_' . $name . '_' . ( ++$n ), 'name' => $name ), 0 );
	}
}

/**
 * Modül görünümünü yalıtılmış kapsamda çalıştırır: $data, $module, $index.
 *
 * @param string $name   Modül.
 * @param array  $data   Normalleşmiş alanlar.
 * @param array  $module id, name.
 * @param int    $index  Sayfadaki sıra.
 */
function srb_include_module( $name, $data, $module, $index ) {
	$file = srb_modules_defs()[ $name ]['dir'] . '/index.php';
	if ( is_file( $file ) ) {
		( static function () use ( $file, $data, $module, $index ) {
			include $file;
		} )();
	}
}

/**
 * <img> + width/height + WordPress ara boyutlarından srcset; ek videoysa sessiz döngülü <video>. Görsel yoksa boş metin.
 *
 * @param array|null $image  srb_image() dizisi.
 * @param int        $width  Gösterim genişliği.
 * @param int        $height Gösterim yüksekliği.
 * @param string     $class  Sınıf.
 * @param string     $alt    Alternatif metin (boşsa görselin kendi alt metni).
 * @param string     $sizes  sizes özniteliği (boşsa genişliğe göre).
 * @return string
 */
function sr_img( $image, $width, $height, $class = '', $alt = '', $sizes = '' ) {
	if ( empty( $image['id'] ) ) {
		return '';
	}
	if ( 0 === strpos( (string) get_post_mime_type( $image['id'] ), 'video/' ) ) {
		return sprintf(
			'<video class="%1$s" src="%2$s" width="%3$d" height="%4$d" autoplay muted loop playsinline preload="metadata" aria-hidden="true"></video>',
			esc_attr( $class ),
			esc_url( wp_get_attachment_url( $image['id'] ) ),
			(int) $width,
			(int) $height
		);
	}

	return wp_get_attachment_image(
		$image['id'],
		'full',
		false,
		array(
			'class'  => $class,
			'alt'    => '' !== $alt ? $alt : (string) ( $image['alt'] ?? '' ),
			'width'  => $width,
			'height' => $height,
			'sizes'  => '' !== $sizes ? $sizes : "(min-width: {$width}px) {$width}px, 100vw",
		)
	);
}

/**
 * {kelime} → <span class>. Metinde yalnız <br> serbesttir.
 *
 * @param string $text  Metin.
 * @param string $class Vurgu sınıfı.
 * @return string
 */
function sr_highlight( $text, $class ) {
	return preg_replace( '/\{([^{}]+)\}/', '<span class="' . esc_attr( $class ) . '">$1</span>', wp_kses( (string) $text, array( 'br' => array() ) ) );
}

/**
 * components/<yol>.php ya da components/<yol>/index.php'yi $args ile basar (önce tema, sonra eklentilerin klasörleri).
 *
 * @param string $path Bileşen yolu (ör. kart/yazi).
 * @param array  $args Değişkenler.
 */
function sr_component( $path, $args = array() ) {
	$path = trim( str_replace( '..', '', $path ), '/' );
	$dirs = array_merge( array( get_stylesheet_directory() . '/components', get_template_directory() . '/components' ), (array) apply_filters( 'scriptraf/builder/component_dirs', array() ) );
	foreach ( array_unique( $dirs ) as $dir ) {
		foreach ( array( "$dir/$path.php", "$dir/$path/index.php" ) as $file ) {
			if ( is_file( $file ) ) {
				( static function () use ( $file, $args ) {
					extract( $args, EXTR_SKIP ); // phpcs:ignore WordPress.PHP.DontExtract -- bileşen sözleşmesi: $args anahtarları değişken olur.
					include $file;
				} )();
				return;
			}
		}
	}
}

/**
 * Bu şablonu kullanan ilk yayındaki sayfanın adresi; yoksa ''.
 *
 * @param string $template Şablon dosyası (templates/page-iletisim.php).
 * @return string
 */
function sr_template_url( $template ) {
	$ids = get_posts(
		array(
			'post_type'   => 'page',
			'post_status' => 'publish',
			'meta_key'    => '_wp_page_template', // phpcs:ignore WordPress.DB.SlowDBQuery
			'meta_value'  => $template, // phpcs:ignore WordPress.DB.SlowDBQuery
			'numberposts' => 1,
			'fields'      => 'ids',
		)
	);

	return $ids ? get_permalink( $ids[0] ) : '';
}
