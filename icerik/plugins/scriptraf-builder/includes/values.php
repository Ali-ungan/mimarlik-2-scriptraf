<?php
/**
 * Değerler: kayıtta temizleme (sanitize) ve şablona giderken normalleştirme.
 * Görsel, dosya, yazı ve terim kimlik olarak saklanır; şablona dizi/kimlik olarak gider.
 *
 * @package ScriptRaf_Builder
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Alan çoklu değer mi tutar (galeri, tekrarlayıcı, çoklu yazı/terim).
 *
 * @param array $field Tanım.
 * @return bool
 */
function srb_is_list( $field ) {
	return in_array( $field['type'], array( 'gallery', 'repeater' ), true ) || ( in_array( $field['type'], array( 'post', 'term' ), true ) && ! empty( $field['multiple'] ) );
}

/**
 * Tekrarlayıcının satırı tek çizgiye sığar mı: yalnız kısa girdiler, toplam genişlik en fazla 100.
 * Böyle listeler ayrı kartlar yerine tek kutuda alt alta girdi olarak çizilir (madde listesi, sosyal medya).
 *
 * @param array $field Tekrarlayıcı tanımı.
 * @return bool
 */
function srb_is_inline( $field ) {
	$width = 0;
	foreach ( $field['fields'] ?? array() as $sub ) {
		$type = $sub['type'] ?? 'text';
		if ( ! in_array( $type, array( 'text', 'url', 'email', 'number', 'date' ), true ) && ! ( 'choice' === $type && ( 'select' === ( $sub['display'] ?? '' ) || count( (array) ( $sub['choices'] ?? array() ) ) > 3 ) ) ) {
			return false;
		}
		$width += (int) ( $sub['width'] ?? 100 );
	}

	return $width > 0 && $width <= 100;
}

/**
 * Tek çizgilik satır boş mu bırakılmış. Seçim listesinin her zaman değeri olduğu için sayılmaz.
 *
 * @param array $field Tekrarlayıcı tanımı.
 * @param array $row   Satır.
 * @return bool
 */
function srb_is_blank_line( $field, $row ) {
	foreach ( srb_data_fields( $field['fields'] ?? array() ) as $sub ) {
		if ( 'choice' !== $sub['type'] && ! srb_is_empty( $row[ $sub['name'] ] ?? null ) ) {
			return false;
		}
	}

	return true;
}

/**
 * Boş değer (alan doldurulmamış).
 *
 * @param mixed $value Değer.
 * @return bool
 */
function srb_is_empty( $value ) {
	return null === $value || '' === $value || array() === $value;
}

/**
 * İzin verilen dosya uzantıları (image/file alanının mime ayarı).
 *
 * @param array $field Tanım.
 * @return string[]
 */
function srb_mimes( $field ) {
	$default = 'image' === $field['type'] || 'gallery' === $field['type'] ? 'jpg,jpeg,png,webp' : 'pdf';

	return array_filter( array_map( 'trim', explode( ',', strtolower( $field['mime'] ?? $default ) ) ) );
}

/**
 * Ek, alana uygun mu (var ve uzantısı izinli).
 *
 * @param int   $id    Ek kimliği.
 * @param array $field Tanım.
 * @return bool
 */
function srb_attachment_ok( $id, $field ) {
	if ( ! $id || 'attachment' !== get_post_type( $id ) ) {
		return false;
	}
	$ext = strtolower( pathinfo( (string) get_attached_file( $id ), PATHINFO_EXTENSION ) );

	return in_array( $ext, srb_mimes( $field ), true );
}

/**
 * Tek alanın gelen değerini türüne göre temizler.
 *
 * @param array $field Tanım.
 * @param mixed $value Ham değer (JSON'dan çözülmüş).
 * @return mixed
 */
function srb_sanitize( $field, $value ) {
	switch ( $field['type'] ) {
		case 'text':
			$value = sanitize_text_field( (string) $value );
			return isset( $field['maxlength'] ) ? mb_substr( $value, 0, (int) $field['maxlength'] ) : $value;
		case 'textarea':
			return sanitize_textarea_field( (string) $value );
		case 'wysiwyg':
			return wp_kses_post( (string) $value );
		case 'code':
			return current_user_can( 'unfiltered_html' ) ? trim( (string) $value ) : wp_kses_post( (string) $value );
		case 'url':
			$value = trim( (string) $value );
			return srb_is_link_ref( $value ) ? $value : srb_link_ref( esc_url_raw( $value ) );
		case 'email':
			return sanitize_email( (string) $value );
		case 'date':
			return preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $value ) ? (string) $value : '';
		case 'number':
			if ( ! is_numeric( $value ) ) {
				return null;
			}
			$value = $value + 0;
			$value = isset( $field['min'] ) ? max( $field['min'], $value ) : $value;
			return isset( $field['max'] ) ? min( $field['max'], $value ) : $value;
		case 'choice':
			$choices = (array) ( $field['choices'] ?? array() );
			return array_key_exists( (string) $value, $choices ) ? (string) $value : (string) ( $field['default'] ?? '' );
		case 'toggle':
			return (bool) $value;
		case 'image':
		case 'file':
			$id = absint( is_array( $value ) ? ( $value['id'] ?? 0 ) : $value );
			return srb_attachment_ok( $id, $field ) ? $id : 0;
		case 'gallery':
			$ids = array_values( array_filter( array_map( 'absint', (array) $value ), fn( $id ) => srb_attachment_ok( $id, $field ) ) );
			return isset( $field['max'] ) ? array_slice( $ids, 0, (int) $field['max'] ) : $ids;
		case 'post':
		case 'term':
			$ids = array_values( array_filter( array_map( 'absint', (array) $value ) ) );
			return empty( $field['multiple'] ) ? (int) ( $ids[0] ?? 0 ) : $ids;
		case 'repeater':
			$rows = array_values( array_filter( (array) $value, 'is_array' ) );
			$rows = array_map( fn( $row ) => srb_sanitize_set( $field['fields'] ?? array(), $row ), $rows );
			if ( srb_is_inline( $field ) ) {
				$rows = array_values( array_filter( $rows, fn( $row ) => ! srb_is_blank_line( $field, $row ) ) );
			}
			return isset( $field['max'] ) ? array_slice( $rows, 0, (int) $field['max'] ) : $rows;
	}

	return null;
}

/**
 * Bir alan kümesinin (modül, ayar sayfası, satır) değerlerini temizler. Tanımda olmayan anahtarlar atılır.
 *
 * @param array $fields Tanımlar.
 * @param array $values Ham değerler.
 * @return array
 */
function srb_sanitize_set( $fields, $values ) {
	$out = array();
	foreach ( srb_data_fields( $fields ) as $field ) {
		$out[ $field['name'] ] = srb_sanitize( $field, $values[ $field['name'] ] ?? null );
	}

	return $out;
}

/**
 * Görsel kimliği → şablon dizisi.
 *
 * @param int $id Ek kimliği.
 * @return array|null
 */
function srb_image( $id ) {
	$url = $id ? wp_get_attachment_url( $id ) : '';
	if ( ! $url ) {
		return null;
	}
	$meta = wp_get_attachment_metadata( $id );

	return array(
		'id'     => (int) $id,
		'url'    => $url,
		'alt'    => (string) get_post_meta( $id, '_wp_attachment_image_alt', true ),
		'width'  => (int) ( $meta['width'] ?? 0 ),
		'height' => (int) ( $meta['height'] ?? 0 ),
		'mime'   => (string) get_post_mime_type( $id ), // Görsel alanına video (mp4/webm) da seçilebilir.
	);
}

/**
 * Saklanan değeri şablonun beklediği biçime çevirir. Tanımlı her anahtar döner; eksikler türün boş değeridir.
 * Zaten normalleşmiş değer (ör. sr_render_module'e verilen görsel dizisi) bozulmadan geçer.
 *
 * @param array $field Tanım.
 * @param mixed $value Saklanan değer.
 * @return mixed
 */
function srb_normalize( $field, $value ) {
	$id = fn( $v ) => absint( is_array( $v ) ? ( $v['id'] ?? 0 ) : $v );

	switch ( $field['type'] ) {
		case 'number':
			return is_numeric( $value ) ? $value + 0 : ( $field['default'] ?? null );
		case 'toggle':
			return null === $value ? (bool) ( $field['default'] ?? false ) : (bool) $value;
		case 'choice':
			$choices = (array) ( $field['choices'] ?? array() );
			return array_key_exists( (string) $value, $choices ) ? (string) $value : (string) ( $field['default'] ?? '' );
		case 'wysiwyg': // Editör paragrafları boş satır olarak kaydeder.
			return trim( wpautop( (string) ( $value ?? $field['default'] ?? '' ) ) );
		case 'image':
			return srb_image( $id( $value ) );
		case 'gallery':
			return array_values( array_filter( array_map( fn( $v ) => srb_image( $id( $v ) ), (array) $value ) ) );
		case 'file':
			$file_id = $id( $value );
			$url     = $file_id ? wp_get_attachment_url( $file_id ) : '';
			if ( ! $url ) {
				return null;
			}
			$path = get_attached_file( $file_id );
			return array(
				'id'   => $file_id,
				'url'  => $url,
				'name' => get_the_title( $file_id ),
				'size' => $path && file_exists( $path ) ? (int) filesize( $path ) : 0,
				'mime' => (string) get_post_mime_type( $file_id ),
			);
		case 'url':
			return srb_link_url( null === $value ? (string) ( $field['default'] ?? '' ) : (string) $value );
		case 'post':
		case 'term':
			$ids = array_values( array_filter( array_map( 'absint', (array) $value ) ) );
			return empty( $field['multiple'] ) ? (int) ( $ids[0] ?? 0 ) : $ids;
		case 'repeater':
			return array_map( fn( $row ) => srb_normalize_set( $field['fields'] ?? array(), (array) $row, array( 'type' => 'row' ) ), array_values( array_filter( (array) $value, 'is_array' ) ) );
	}

	return null === $value ? (string) ( $field['default'] ?? '' ) : (string) $value;
}

/**
 * Ayar sayfasının saklandığı option adı. scriptraf-languages her dil için ayrı ad döndürür.
 *
 * @param string $page    Ayar sayfası.
 * @param bool   $editing Panelde düzenleniyor mu.
 * @return string
 */
function srb_settings_key( $page, $editing = false ) {
	return (string) apply_filters( 'scriptraf/builder/settings_key', 'sr_settings_' . $page, $page, $editing );
}

/**
 * Alan kümesini normalleştirir; her değer scriptraf/builder/value filtresinden geçer (scriptraf-languages vb.).
 *
 * @param array $fields  Tanımlar.
 * @param array $values  Saklanan değerler.
 * @param array $context Filtreye giden bağlam.
 * @return array
 */
function srb_normalize_set( $fields, $values, $context = array() ) {
	$out = array();
	foreach ( srb_data_fields( $fields ) as $field ) {
		$value                 = srb_normalize( $field, $values[ $field['name'] ] ?? null );
		$out[ $field['name'] ] = apply_filters( 'scriptraf/builder/value', $value, $context + array( 'field' => $field['name'], 'field_type' => $field['type'] ) );
	}

	return $out;
}

/**
 * "Değişiklikleri ön izle" ile gelen kaydedilmemiş modüller; yalnız önizleyen kullanıcıya, geçerli önizleme bağlantısında.
 * Çekirdek, başlık ve metin değişmediyse otomatik kaydı silip bağlantıya preview_nonce koymaz; bu yüzden ayrı tutulur.
 *
 * @param int $post_id Yazı.
 * @return array|null
 */
function srb_preview_modules( $post_id ) {
	if ( is_admin() || ! isset( $_GET['srb_preview'] ) || ! is_user_logged_in() || ! wp_verify_nonce( sanitize_key( wp_unslash( $_GET['srb_preview'] ) ), 'srb_preview_' . $post_id ) ) {
		return null;
	}
	$list = get_transient( 'srb_preview_' . $post_id . '_' . get_current_user_id() );

	return is_array( $list ) ? $list : null;
}

/**
 * Sayfadaki modüllerin ham listesi: [{id, module, hidden, data}].
 *
 * @param int $post_id Yazı.
 * @return array
 */
function srb_stored_modules( $post_id ) {
	$list = srb_preview_modules( $post_id );
	if ( null === $list ) {
		$list = json_decode( (string) get_post_meta( $post_id, '_sr_modules', true ), true );
	}

	return array_values(
		array_filter(
			is_array( $list ) ? $list : array(),
			fn( $m ) => is_array( $m ) && ! empty( $m['module'] ) && ! empty( $m['id'] )
		)
	);
}

/**
 * Bağlantı alanında site içi seçim mi: "post:12", "term:5", "archive:proje".
 * Seçim kimlikle saklanır; sayfanın adı, dili ya da sitenin alan adı değişse de bağlantı kırılmaz.
 *
 * @param string $value Değer.
 * @return bool
 */
function srb_is_link_ref( $value ) {
	return (bool) preg_match( '/^(post|term):\d+$|^archive:[a-z0-9_-]+$/', (string) $value );
}

/**
 * Site içi sayfa adresini (/hakkimizda/ ya da tam adres) seçime çevirir. Dış adres, #çapa, ?sorgu aynen kalır.
 *
 * @param string $url Adres.
 * @return string
 */
function srb_link_ref( $url ) {
	$url  = (string) $url;
	$home = home_url();
	if ( '' === $url || srb_is_link_ref( $url ) || strpbrk( $url, '?#' ) ) {
		return $url;
	}
	$path = '/' === $url[0] && '/' !== ( $url[1] ?? '' );
	if ( ! $path && 0 !== strpos( $url, $home . '/' ) && $url !== $home ) {
		return $url;
	}
	$id = url_to_postid( $path ? home_url( $url ) : $url );
	if ( ! $id ) { // Yazı adresleri /blog/%postname%/ ise /blog/ sayfası url_to_postid'de yazı sanılır.
		$page = get_page_by_path( trim( (string) wp_parse_url( $url, PHP_URL_PATH ), '/' ) );
		$id   = $page ? $page->ID : 0;
	}

	return $id ? 'post:' . $id : $url;
}

/**
 * Bağlantı alanının değeri sitedeki adresine çevrilir. Yayında olmayan ya da silinen içerik boş döner (öğe gizlenir).
 *
 * @param string $value Saklanan değer.
 * @return string
 */
function srb_link_url( $value ) {
	if ( ! srb_is_link_ref( $value ) ) {
		return $value;
	}
	list( $kind, $key ) = explode( ':', $value, 2 );
	if ( 'post' === $kind ) {
		return 'publish' === get_post_status( (int) $key ) ? (string) get_permalink( (int) $key ) : '';
	}
	if ( 'term' === $kind ) {
		$url = get_term_link( (int) $key );
		return is_wp_error( $url ) ? '' : $url;
	}

	return (string) get_post_type_archive_link( $key );
}
