<?php
/**
 * Çeviri oluşturma: kaynak içeriğin tamamı hedef dile taslak olarak kopyalanır.
 *
 * @package ScriptRaf_Languages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Çeviriye taşınmayan meta: düzenleme kilidi ve eski adres kayıtları. */
const SRL_SKIP_META = array( '_edit_lock', '_edit_last', '_wp_old_slug', '_wp_old_date', '_wp_trash_meta_status', '_wp_trash_meta_time', '_wp_desired_post_slug' );

/**
 * Yazının/sayfanın hedef dildeki çevirisini oluşturur. Zaten varsa onu döndürür.
 *
 * @param int    $post_id Kaynak.
 * @param string $lang    Hedef dil.
 * @return int|WP_Error
 */
function srl_copy_post( $post_id, $lang ) {
	$post = get_post( $post_id );
	if ( ! $post || ! srl_exists( $lang ) || ! in_array( $post->post_type, srl_post_types(), true ) ) {
		return new WP_Error( 'srl_invalid', __( 'Bu içerik çevrilemez.', 'scriptraf-languages' ) );
	}
	$existing = srl_get( 'post', $post_id, $lang );
	if ( $existing ) {
		return $existing;
	}

	$GLOBALS['srl_pending'] = $lang; // Kayıt kancaları yeni yazının dilini bilsin.
	$copy_id                = wp_insert_post(
		wp_slash(
			array(
				'post_type'      => $post->post_type,
				'post_status'    => 'draft',
				'post_title'     => $post->post_title,
				'post_content'   => $post->post_content,
				'post_excerpt'   => $post->post_excerpt,
				'post_parent'    => $post->post_parent ? srl_get( 'post', $post->post_parent, $lang ) : 0,
				'menu_order'     => $post->menu_order,
				'post_password'  => $post->post_password,
				'comment_status' => $post->comment_status,
				'ping_status'    => $post->ping_status,
				'post_author'    => get_current_user_id() ? get_current_user_id() : $post->post_author,
			)
		),
		true
	);
	$GLOBALS['srl_pending'] = '';
	if ( is_wp_error( $copy_id ) ) {
		return $copy_id;
	}
	srl_link( 'post', $post_id, $copy_id, $lang );

	foreach ( get_post_meta( $post_id ) as $key => $values ) {
		if ( in_array( $key, SRL_SKIP_META, true ) ) {
			continue;
		}
		foreach ( $values as $value ) {
			add_post_meta( $copy_id, $key, wp_slash( srl_map_meta( $key, maybe_unserialize( $value ), $lang ) ) );
		}
	}

	foreach ( get_object_taxonomies( $post->post_type ) as $taxonomy ) {
		$terms = wp_get_object_terms( $post_id, $taxonomy, array( 'fields' => 'ids' ) );
		if ( ! is_wp_error( $terms ) && $terms ) {
			wp_set_object_terms( $copy_id, srl_map_terms( $terms, $taxonomy, $lang ), $taxonomy );
		}
	}

	/**
	 * Çeviri kopyası oluştuktan sonra (eklentiler kendi verilerini taşıyabilir).
	 *
	 * @param int    $copy_id Çeviri.
	 * @param int    $post_id Kaynak.
	 * @param string $lang    Hedef dil.
	 */
	do_action( 'scriptraf/languages/copied', $copy_id, $post_id, $lang );

	return $copy_id;
}

/**
 * Kategorinin/etiketin hedef dildeki karşılığını oluşturur. Zaten varsa onu döndürür. Üst terimler de taşınır.
 *
 * @param int    $term_id Kaynak.
 * @param string $lang    Hedef dil.
 * @return int|WP_Error
 */
function srl_copy_term( $term_id, $lang ) {
	$term = get_term( $term_id );
	if ( ! $term instanceof WP_Term || ! srl_exists( $lang ) || ! in_array( $term->taxonomy, srl_taxonomies(), true ) ) {
		return new WP_Error( 'srl_invalid', __( 'Bu içerik çevrilemez.', 'scriptraf-languages' ) );
	}
	$existing = srl_get( 'term', $term_id, $lang );
	if ( $existing && get_term( $existing ) instanceof WP_Term ) {
		return $existing;
	}

	$parent = $term->parent ? srl_copy_term( $term->parent, $lang ) : 0;
	$slug   = $term->slug . '-' . $lang;
	for ( $n = 2; get_term_by( 'slug', $slug, $term->taxonomy ); $n++ ) {
		$slug = $term->slug . '-' . $lang . '-' . $n;
	}

	$GLOBALS['srl_pending'] = $lang;
	$copy                   = wp_insert_term(
		wp_slash( $term->name ),
		$term->taxonomy,
		array(
			'slug'        => $slug, // Aynı adlı terim ancak açık bir kısa adla eklenebilir.
			'description' => wp_slash( $term->description ),
			'parent'      => is_wp_error( $parent ) ? 0 : $parent,
		)
	);
	$GLOBALS['srl_pending'] = '';
	if ( is_wp_error( $copy ) ) {
		return $copy;
	}
	$copy_id = (int) $copy['term_id'];
	srl_link( 'term', $term_id, $copy_id, $lang );
	foreach ( get_term_meta( $term_id ) as $key => $values ) {
		foreach ( $values as $value ) {
			add_term_meta( $copy_id, $key, wp_slash( srl_map_meta( $key, maybe_unserialize( $value ), $lang ) ) );
		}
	}

	return $copy_id;
}

/**
 * Terimlerin hedef dildeki karşılıkları; olmayan oluşturulur.
 *
 * @param int[]  $ids      Terimler.
 * @param string $taxonomy Sınıflandırma.
 * @param string $lang     Dil.
 * @return int[]
 */
function srl_map_terms( $ids, $taxonomy, $lang ) {
	if ( ! in_array( $taxonomy, srl_taxonomies(), true ) ) {
		return array_map( 'intval', $ids );
	}
	$out = array();
	foreach ( $ids as $id ) {
		$mapped = srl_lang_of( 'term', $id ) === $lang ? (int) $id : srl_copy_term( $id, $lang );
		$out[]  = is_wp_error( $mapped ) ? (int) $id : $mapped;
	}

	return array_values( array_unique( $out ) );
}

/**
 * Meta değerindeki yazı/terim/bağlantı alanlarını hedef dildeki karşılıklarına çevirir.
 *
 * @param string $key   Meta anahtarı.
 * @param mixed  $value Değer.
 * @param string $lang  Dil.
 * @return mixed
 */
function srl_map_meta( $key, $value, $lang ) {
	if ( 0 !== strpos( $key, '_sr_' ) || ! function_exists( 'srb_modules_defs' ) ) {
		return $value;
	}
	if ( '_sr_modules' === $key ) {
		$list = json_decode( (string) $value, true );
		if ( ! is_array( $list ) ) {
			return $value;
		}
		$defs = srb_modules_defs();
		foreach ( $list as $i => $module ) {
			$fields = $defs[ $module['module'] ?? '' ]['fields'] ?? null;
			if ( $fields && is_array( $module['data'] ?? null ) ) {
				$list[ $i ]['data'] = srl_map_fields( $fields, $module['data'], $lang );
			}
		}
		return wp_json_encode( $list, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
	}
	foreach ( srb_field_groups() as $group ) {
		foreach ( srb_data_fields( $group['fields'] ) as $field ) {
			if ( '_sr_' . $field['name'] === $key ) {
				return srl_map_fields( array( $field ), array( $field['name'] => $value ), $lang )[ $field['name'] ];
			}
		}
	}

	return $value;
}

/**
 * Builder alan kümesinde yazı ve terim alanlarını hedef dile çevirir; diğer alanlar aynen kalır.
 *
 * @param array  $fields Tanımlar.
 * @param array  $data   Değerler.
 * @param string $lang   Dil.
 * @return array
 */
function srl_map_fields( $fields, $data, $lang ) {
	foreach ( srb_data_fields( $fields ) as $field ) {
		$name = $field['name'];
		if ( ! isset( $data[ $name ] ) ) {
			continue;
		}
		if ( 'repeater' === $field['type'] && is_array( $data[ $name ] ) ) {
			$data[ $name ] = array_map( fn( $row ) => is_array( $row ) ? srl_map_fields( $field['fields'] ?? array(), $row, $lang ) : $row, $data[ $name ] );
		} elseif ( 'url' !== $field['type'] ) { // Adresler ön yüzde, çevirisi yayınlandıkça kendiliğinden değişir.
			$data[ $name ] = srl_map_value( $field['type'], $data[ $name ], $lang, false );
		}
	}

	return $data;
}

/**
 * Tek değer: yazı/terim kimliği ya da site içi adres → hedef dildeki karşılığı. Karşılığı yoksa değer aynen kalır.
 *
 * @param string $type      Alan türü.
 * @param mixed  $value     Değer.
 * @param string $lang      Dil.
 * @param bool   $published Yalnız yayındaki çeviriler (ön yüz).
 * @return mixed
 */
function srl_map_value( $type, $value, $lang, $published = true ) {
	if ( 'url' === $type && is_string( $value ) && '' !== $value ) {
		return srl_map_url( $value, $lang );
	}
	if ( 'post' !== $type && 'term' !== $type ) {
		return $value;
	}
	$map = function ( $id ) use ( $type, $lang, $published ) {
		$found = $id ? srl_get( $type, (int) $id, $lang, $published ) : 0;
		return $found ? $found : (int) $id;
	};

	return is_array( $value ) ? array_map( $map, $value ) : $map( $value );
}

/**
 * Site içi sayfa/yazı adresini hedef dildeki çevirisinin adresine çevirir. Dış adres, dosya, tel: vb. aynen kalır.
 *
 * @param string $url  Adres.
 * @param string $lang Dil.
 * @return string
 */
function srl_map_url( $url, $lang ) {
	static $cache = array();
	$key = "$lang|$url";
	if ( isset( $cache[ $key ] ) ) {
		return $cache[ $key ];
	}
	$home  = srl_home_raw();
	$local = 0 === strpos( $url, $home . '/' ) || $url === $home || ( '/' === $url[0] && '/' !== ( $url[1] ?? '' ) );
	if ( ! $local ) {
		return $url;
	}

	list( $prefix, $path ) = srl_split_path( $url );
	$rest = strpbrk( $url, '?#' );
	$rest = false === $rest ? '' : $rest;
	$out  = $url;
	if ( '' === $path ) {
		$out = '?' === ( $rest[0] ?? '' ) ? $url : srl_home( $lang ) . $rest;
	} else {
		$from = '' !== $prefix ? $prefix : srl_default();
		$id   = srl_find_page( $path, $from );
		$id   = $id ? $id : (int) srl_as( $from, fn() => url_to_postid( $url ) );
		$to   = $id && srl_lang_of( 'post', $id ) !== $lang ? srl_get( 'post', $id, $lang, true ) : 0;
		$out  = $to ? get_permalink( $to ) . $rest : $url;
	}
	$cache[ $key ] = $out;

	return $out;
}

/**
 * Sayfa yolunu (ust/alt) verilen dilde arar. get_page_by_path dil bilmez; iki dilde aynı kısa ad (ör. "blog") olabilir.
 *
 * @param string $path Yol.
 * @param string $lang Dil.
 * @return int Yoksa 0.
 */
function srl_find_page( $path, $lang ) {
	global $wpdb;
	$parent = 0;
	foreach ( explode( '/', trim( $path, '/' ) ) as $slug ) {
		// phpcs:ignore WordPress.DB
		$parent = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT p.ID FROM {$wpdb->posts} p" . srl_join( 'post', 'p.ID' ) . " WHERE p.post_type = 'page' AND p.post_status NOT IN ('trash','auto-draft') AND p.post_name = %s AND p.post_parent = %d AND COALESCE(srl.lang, %s) = %s ORDER BY p.post_status = 'publish' DESC LIMIT 1",
				sanitize_title( rawurldecode( $slug ) ),
				$parent,
				srl_base(),
				$lang
			)
		);
		if ( ! $parent ) {
			return 0;
		}
	}

	return $parent;
}

/**
 * Menüleri hedef dile kopyalar ve o dilin menü konumlarına atar. Dolu konuma dokunmaz.
 *
 * @param string $lang Dil.
 * @return int Kopyalanan menü sayısı.
 */
function srl_copy_menus( $lang ) {
	$locations = (array) get_theme_mod( 'nav_menu_locations', array() );
	$copied    = array(); // Aynı menü iki konumdaysa bir kez kopyalanır.
	foreach ( $locations as $location => $menu_id ) {
		$target = $location . '___' . $lang;
		$menu   = $menu_id && false === strpos( $location, '___' ) ? wp_get_nav_menu_object( $menu_id ) : false;
		if ( ! $menu || ( ! empty( $locations[ $target ] ) && wp_get_nav_menu_object( $locations[ $target ] ) ) ) {
			continue;
		}
		if ( ! isset( $copied[ $menu_id ] ) ) {
			$name = $menu->name . ' (' . srl_name( $lang ) . ')';
			for ( $n = 2; wp_get_nav_menu_object( $name ); $n++ ) {
				$name = $menu->name . ' (' . srl_name( $lang ) . ' ' . $n . ')';
			}
			$new = wp_create_nav_menu( wp_slash( $name ) );
			if ( is_wp_error( $new ) ) {
				continue;
			}
			$ids = array();
			foreach ( (array) wp_get_nav_menu_items( $menu_id, array( 'post_status' => 'publish' ) ) as $item ) {
				$type   = 'post_type' === $item->type ? 'post' : ( 'taxonomy' === $item->type ? 'term' : '' );
				$mapped = $type ? srl_get( $type, (int) $item->object_id, $lang ) : 0;
				$new_id = wp_update_nav_menu_item(
					$new,
					0,
					array(
						'menu-item-object-id'   => $mapped ? $mapped : $item->object_id,
						'menu-item-object'      => $item->object,
						'menu-item-parent-id'   => $ids[ $item->menu_item_parent ] ?? 0,
						'menu-item-position'    => $item->menu_order,
						'menu-item-type'        => $item->type,
						'menu-item-title'       => wp_slash( 'custom' === $item->type ? $item->title : $item->post_title ),
						'menu-item-url'         => 'custom' === $item->type ? $item->url : '',
						'menu-item-description' => wp_slash( $item->description ),
						'menu-item-attr-title'  => wp_slash( $item->attr_title ),
						'menu-item-target'      => $item->target,
						'menu-item-classes'     => implode( ' ', (array) $item->classes ),
						'menu-item-xfn'         => $item->xfn,
						'menu-item-status'      => 'publish',
					)
				);
				if ( ! is_wp_error( $new_id ) ) {
					$ids[ $item->ID ] = $new_id;
				}
			}
			$copied[ $menu_id ] = $new;
		}
		$locations[ $target ] = $copied[ $menu_id ];
	}
	if ( $copied ) {
		set_theme_mod( 'nav_menu_locations', $locations );
	}

	return count( $copied );
}
