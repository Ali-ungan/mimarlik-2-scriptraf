<?php
/**
 * Ön yüz: adresler, sorgular, sabit sayfalar, menüler, builder değerleri, hreflang ve dil seçici.
 * Bağlantı süzgeçleri panelde de çalışır (İngilizce sayfanın "Görüntüle" bağlantısı /en/… olmalıdır).
 *
 * @package ScriptRaf_Languages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/*
 * ---------------------------------------------------------------------------
 * Dil ve adres
 * ---------------------------------------------------------------------------
 */

/**
 * @param string|null $locale Yerel kod.
 * @return string|null
 */
function srl_locale( $locale ) {
	$lang = srl_current();

	return '' !== $lang ? srl_languages()[ $lang ]['locale'] ?? $locale : $locale;
}
add_filter( 'locale', 'srl_locale' );
add_filter( 'pre_determine_locale', 'srl_locale' );

// Dil paketi kurulu olmasa da sağdan sola yazılan dillerde <html dir="rtl"> çıkar.
add_action(
	'after_setup_theme',
	function () {
		if ( in_array( srl_current(), array( 'ar', 'fa', 'he', 'ur', 'ckb' ), true ) && isset( $GLOBALS['wp_locale'] ) ) {
			$GLOBALS['wp_locale']->text_direction = 'rtl';
		}
	}
);

// home_url( '/' ) geçerli dilin anasayfasıdır. Çekirdek gelen isteğin yolundan bu öneki kendisi düşer; rewrite kuralı gerekmez.
add_filter(
	'home_url',
	function ( $url, $path ) {
		$lang = srl_current();
		if ( '' === $lang || srl_default() === $lang || ! in_array( (string) $path, array( '', '/' ), true ) ) {
			return $url;
		}
		return untrailingslashit( $url ) . '/' . $lang . $path;
	},
	10,
	2
);

$srl_post_link = function ( $url, $post ) {
	$post = get_post( $post );
	if ( ! srl_multi() || ! $post || ! in_array( $post->post_type, srl_post_types(), true ) ) {
		return $url;
	}
	$lang = srl_lang_of( 'post', $post->ID );
	if ( 'page' === $post->post_type && 'page' === get_option( 'show_on_front' ) && 'publish' === $post->post_status ) {
		$front = srl_raw_option( 'page_on_front' );
		if ( $front && srl_get( 'post', $front, $lang ) === $post->ID ) {
			return srl_home( $lang );
		}
	}
	return srl_url( $url, $lang );
};
add_filter( 'post_link', $srl_post_link, 20, 2 );
add_filter( 'page_link', $srl_post_link, 20, 2 );
add_filter( 'post_type_link', $srl_post_link, 20, 2 );
unset( $srl_post_link );

add_filter(
	'term_link',
	fn( $url, $term, $taxonomy ) => srl_multi() && in_array( $taxonomy, srl_taxonomies(), true ) ? srl_url( $url, srl_lang_of( 'term', $term->term_id ) ) : $url,
	20,
	3
);
foreach ( array( 'post_type_archive_link', 'year_link', 'month_link', 'day_link', 'search_link', 'feed_link' ) as $srl_filter ) {
	add_filter( $srl_filter, fn( $url ) => '' !== srl_current() ? srl_url( $url, srl_current() ) : $url, 20 );
}
unset( $srl_filter );

/**
 * Sabit sayfa ayarının süzülmemiş değeri (ana dildeki sayfa).
 *
 * @param string $name Option.
 * @return int
 */
function srl_raw_option( $name ) {
	$GLOBALS['srl_raw'] = true;
	$value              = (int) get_option( $name );
	$GLOBALS['srl_raw'] = false;

	return $value;
}

// Anasayfa, yazılar sayfası ve gizlilik sayfası her dilde kendi çevirisidir.
foreach ( array( 'page_on_front', 'page_for_posts', 'wp_page_for_privacy_policy' ) as $srl_option ) {
	add_filter(
		'option_' . $srl_option,
		function ( $id ) {
			if ( ! $id || ! empty( $GLOBALS['srl_raw'] ) || '' === srl_current() ) {
				return $id;
			}
			$found = srl_get( 'post', (int) $id, srl_current(), ! function_exists( 'is_user_logged_in' ) || ! is_user_logged_in() );
			return $found ? $found : $id;
		}
	);
}
unset( $srl_option );

// Aynı kısa ad farklı dillerde kullanılabilir: /blog ve /en/blog.
add_filter(
	'wp_unique_post_slug',
	function ( $slug, $id, $status, $type, $parent, $original ) {
		global $wpdb;
		if ( $slug === $original || ! srl_multi() || ! in_array( $type, srl_post_types(), true ) ) {
			return $slug;
		}
		$lang = ! empty( $GLOBALS['srl_pending'] ) ? $GLOBALS['srl_pending'] : srl_lang_of( 'post', $id );
		$sql  = "SELECT COALESCE(srl.lang, %s) FROM {$wpdb->posts} p" . srl_join( 'post', 'p.ID' ) . ' WHERE p.post_name = %s AND p.post_type = %s AND p.ID <> %d';
		$args = array( srl_base(), $original, $type, $id );
		if ( is_post_type_hierarchical( $type ) ) {
			$sql   .= ' AND p.post_parent = %d';
			$args[] = $parent;
		}
		$langs = $wpdb->get_col( $wpdb->prepare( $sql, $args ) ); // phpcs:ignore WordPress.DB
		return $langs && ! in_array( $lang, $langs, true ) ? $original : $slug;
	},
	10,
	6
);

// Çevrilmiş adres parçası (/en/projects/x) çekirdeğin kalıcı bağlantı kurallarına asıl hâliyle (/en/projeler/x) verilir;
// kural yazmak ve kuralları yenilemek gerekmez. Ayrıştırma bitince istek adresi geri konur. Çevrilmemiş adla gelen
// ziyaretçi (eski bağlantı) çevrilmiş adrese kalıcı yönlenir: aynı sayfanın iki adresi olmaz.
add_filter(
	'do_parse_request',
	function ( $parse ) {
		$lang = srl_current();
		$uri  = isset( $_SERVER['REQUEST_URI'] ) ? (string) $_SERVER['REQUEST_URI'] : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- çekirdek de böyle okur; yalnız yol parçası değişir.
		if ( '' === $lang || '' === $uri ) {
			return $parse;
		}
		$query  = (string) strpbrk( $uri, '?' );
		$head   = substr( $uri, 0, strlen( $uri ) - strlen( $query ) );
		$path   = srl_split_path( $head )[1];
		$asil   = srl_slug_path( $path, $lang, '' ); // '' = çeviri yok: temanın kaydettiği asıl ad.
		$ceviri = srl_slug_path( $path, '', $lang );
		if ( '' === $path || substr( $head, -strlen( $path ) ) !== $path ) {
			return $parse;
		}
		if ( $asil === $path && $ceviri !== $path ) {
			wp_safe_redirect( substr( $head, 0, -strlen( $path ) ) . $ceviri . $query, 301 );
			exit;
		}
		if ( $asil !== $path ) {
			$GLOBALS['srl_request_uri'] = $uri;
			$_SERVER['REQUEST_URI']     = substr( $head, 0, -strlen( $path ) ) . $asil . $query;
		}
		return $parse;
	}
);
add_action(
	'parse_request',
	function () {
		if ( isset( $GLOBALS['srl_request_uri'] ) ) {
			$_SERVER['REQUEST_URI'] = $GLOBALS['srl_request_uri'];
			unset( $GLOBALS['srl_request_uri'] );
		}
	}
);

// Sayfa yolu geçerli dilde aranır.
add_filter(
	'request',
	function ( $vars ) {
		if ( '' === srl_current() || empty( $vars['pagename'] ) ) {
			return $vars;
		}
		$path = $vars['pagename'];
		$id   = srl_find_page( $path, srl_current() );
		if ( $id ) {
			unset( $vars['pagename'] );
			$vars['page_id'] = $id;
		} elseif ( false === strpos( $path, '/' ) && srl_as( srl_current(), fn() => srl_post_slug_exists( $path ) ) ) {
			// Başka dildeki bir sayfayla aynı kısa adı taşıyan yazı.
			unset( $vars['pagename'] );
			$vars['name'] = $path;
		}
		return $vars;
	}
);

/**
 * Geçerli dilde bu kısa adla yayında yazı var mı.
 *
 * @param string $slug Kısa ad.
 * @return bool
 */
function srl_post_slug_exists( $slug ) {
	global $wpdb;

	return (bool) $wpdb->get_var( // phpcs:ignore WordPress.DB
		$wpdb->prepare(
			"SELECT p.ID FROM {$wpdb->posts} p" . srl_join( 'post', 'p.ID' ) . " WHERE p.post_type = 'post' AND p.post_status = 'publish' AND p.post_name = %s AND COALESCE(srl.lang, %s) = %s LIMIT 1", // phpcs:ignore WordPress.DB
			sanitize_title( $slug ),
			srl_base(),
			srl_current()
		)
	);
}

/*
 * ---------------------------------------------------------------------------
 * Sorgular
 * ---------------------------------------------------------------------------
 */

/**
 * Sorgunun süzüleceği dil: 'lang' argümanı ('all' = süzme, 'active' = yayındaki diller) ya da bağlam.
 *
 * @param mixed $asked Sorgudaki 'lang'.
 * @return string|string[] Boşsa süzülmez.
 */
function srl_query_lang( $asked ) {
	if ( ! srl_multi() || 'all' === $asked ) {
		return '';
	}
	if ( 'active' === $asked ) {
		return srl_active();
	}
	if ( srl_exists( $asked ) ) {
		return $asked;
	}

	return '' !== srl_current() ? srl_current() : ( function_exists( 'srl_admin_context' ) ? srl_admin_context() : '' );
}

add_action(
	'pre_get_posts',
	function ( $query ) {
		$lang  = srl_query_lang( $query->get( 'lang' ) );
		$types = (array) $query->get( 'post_type' );
		if ( ! $lang || $query->get( 'p' ) || ( $query->get( 'page_id' ) && ! $query->is_posts_page ) || $query->get( 'post__in' ) ) {
			return;
		}
		if ( array_filter( $types ) && ! in_array( 'any', $types, true ) && ! array_intersect( $types, srl_post_types() ) ) {
			return;
		}
		// Ana sorgu tek yazıysa süzülmez, geçerli dil öne alınır: başka dildeki yazı bulunursa doğru adresine yönlendirilir.
		$query->set( $query->is_main_query() && $query->is_singular() && '' !== srl_current() ? 'srl_prefer' : 'srl_lang', $lang );
		$query->set( 'suppress_filters', false ); // get_posts() varsayılanı süzgeçleri kapatır.
	},
	1
);

add_filter(
	'posts_clauses',
	function ( $clauses, $query ) {
		global $wpdb;
		$only   = $query->get( 'srl_lang' );
		$prefer = $query->get( 'srl_prefer' );
		if ( $only || $prefer ) {
			$clauses['join'] .= srl_join( 'post', "{$wpdb->posts}.ID" );
		}
		if ( $only ) {
			$clauses['where'] .= srl_where( "{$wpdb->posts}.post_type", srl_post_types(), $only );
		} elseif ( $prefer ) {
			$clauses['orderby'] = $wpdb->prepare( '(COALESCE(srl.lang, %s) = %s) DESC', srl_base(), $prefer );
			$clauses['limits']  = 'LIMIT 0, 1';
		}
		return $clauses;
	},
	10,
	2
);

add_filter(
	'the_posts',
	function ( $posts ) {
		if ( srl_multi() && $posts ) {
			srl_prime( 'post', wp_list_pluck( $posts, 'ID' ) );
		}
		return $posts;
	}
);

add_filter(
	'terms_clauses',
	function ( $clauses, $taxonomies, $args ) {
		$lang = srl_query_lang( $args['lang'] ?? '' );
		// Hiyerarşi önbelleği (id=>parent) bütün dilleri içermelidir; kimlik/kısa ad ile arama da süzülmez.
		if ( ! $lang || 'id=>parent' === $args['fields'] || $args['include'] || $args['object_ids'] || $args['slug'] || $args['term_taxonomy_id'] || ! array_intersect( (array) $taxonomies, srl_taxonomies() ) ) {
			return $clauses;
		}
		$clauses['join']  .= srl_join( 'term', 't.term_id' );
		$clauses['where'] .= srl_where( 'tt.taxonomy', srl_taxonomies(), $lang );
		return $clauses;
	},
	10,
	3
);

// Önceki/sonraki yazı ve aylık arşiv kendi SQL'ini yazar.
foreach ( array( 'previous', 'next' ) as $srl_side ) {
	add_filter( "get_{$srl_side}_post_join", fn( $join ) => '' !== srl_current() ? $join . srl_join( 'post', 'p.ID' ) : $join );
	add_filter( "get_{$srl_side}_post_where", fn( $where ) => '' !== srl_current() ? $where . srl_where( 'p.post_type', srl_post_types(), srl_current() ) : $where );
}
unset( $srl_side );
add_filter( 'getarchives_join', fn( $join ) => '' !== srl_current() ? $join . srl_join( 'post', $GLOBALS['wpdb']->posts . '.ID' ) : $join );
add_filter( 'getarchives_where', fn( $where ) => '' !== srl_current() ? $where . srl_where( 'post_type', srl_post_types(), srl_current() ) : $where );

// Site haritası bütün yayındaki dilleri içerir.
add_filter( 'wp_sitemaps_posts_query_args', fn( $args ) => $args + array( 'lang' => 'active' ) );
add_filter( 'wp_sitemaps_taxonomies_query_args', fn( $args ) => $args + array( 'lang' => 'active' ) );

/*
 * ---------------------------------------------------------------------------
 * Yanlış dildeki istek
 * ---------------------------------------------------------------------------
 */

add_action(
	'template_redirect',
	function () {
		global $wp_query;
		$lang = srl_current();
		if ( '' === $lang ) {
			return;
		}
		// Varsayılan dilin önekli adresi (ör. varsayılan değişmeden önceki /en/…) öneksiz hâline gider.
		$uri = isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '/';
		if ( srl_split_path( $uri )[0] === srl_default() ) {
			wp_safe_redirect( srl_url( $uri, srl_default() ), 301, 'ScriptRaf' );
			exit;
		}
		$object = get_queried_object();
		$type   = $object instanceof WP_Post && in_array( $object->post_type, srl_post_types(), true ) ? 'post' : ( $object instanceof WP_Term && in_array( $object->taxonomy, srl_taxonomies(), true ) ? 'term' : '' );
		$id     = 'post' === $type ? $object->ID : ( $type ? $object->term_id : 0 );
		$own    = $type ? srl_lang_of( $type, $id ) : $lang;

		// Yayında olmayan dil ziyaretçiye 404'tür; düzenleyen kullanıcı önizleyebilir.
		if ( ! in_array( $lang, srl_visible(), true ) || ! in_array( $own, srl_visible(), true ) ) {
			$wp_query->set_404();
			status_header( 404 );
			nocache_headers();
			return;
		}
		if ( $own === $lang || is_404() || is_preview() || is_feed() ) {
			return;
		}
		$found = srl_get( $type, $id, $lang, true );
		$url   = 'post' === $type ? get_permalink( $found ? $found : $id ) : get_term_link( $found ? $found : $id );
		if ( ! is_wp_error( $url ) ) {
			wp_safe_redirect( $url, 302, 'ScriptRaf' ); // Kalıcı değil: çeviri sonradan yayınlanabilir.
			exit;
		}
	},
	1
);

/*
 * ---------------------------------------------------------------------------
 * Menüler
 * ---------------------------------------------------------------------------
 */

// Her menü konumunun diğer dillerde ayrı karşılığı: "Ana menü — English".
add_action(
	'after_setup_theme',
	function () {
		if ( ! srl_multi() ) {
			return;
		}
		$extra = array();
		foreach ( get_registered_nav_menus() as $location => $label ) {
			foreach ( srl_languages() as $slug => $language ) {
				if ( srl_base() !== $slug ) {
					$extra[ $location . '___' . $slug ] = $label . ' — ' . $language['name'];
				}
			}
		}
		if ( $extra ) { // Boş çağrı bile temaya menü desteği ekler ve Görünüm › Menüler'i açar.
			register_nav_menus( $extra );
		}
	},
	99
);

// Dilin kendi menüsü varsa o, yoksa ana dilin menüsü (öğeleri aşağıda çevrilir).
add_filter(
	'theme_mod_nav_menu_locations',
	function ( $locations ) {
		$lang = srl_current();
		if ( '' === $lang || srl_base() === $lang || ! is_array( $locations ) ) {
			return $locations;
		}
		foreach ( $locations as $location => $menu ) {
			$own = $locations[ $location . '___' . $lang ] ?? 0;
			if ( $own && false === strpos( $location, '___' ) && wp_get_nav_menu_object( $own ) ) {
				$locations[ $location ] = $own;
			}
		}
		return $locations;
	}
);

// Menü öğesi geçerli dildeki karşılığına gider; yayında çevirisi olmayan öğe (ve altındakiler) gösterilmez.
add_filter(
	'wp_get_nav_menu_items',
	function ( $items, $menu ) {
		$lang = srl_current();
		if ( '' === $lang ) {
			return $items;
		}
		$locations = (array) get_theme_mod( 'nav_menu_locations', array() );
		$own_menu  = false;
		foreach ( $locations as $location => $id ) {
			$own_menu = $own_menu || ( (int) $id === (int) $menu->term_id && '___' . $lang === substr( $location, -strlen( '___' . $lang ) ) );
		}
		$hidden = array();
		foreach ( $items as $key => $item ) {
			if ( isset( $hidden[ (int) $item->menu_item_parent ] ) ) {
				$hidden[ $item->ID ] = true;
				unset( $items[ $key ] );
				continue;
			}
			if ( 'custom' === $item->type ) {
				$item->url = srl_map_value( 'url', $item->url, $lang );
				continue;
			}
			$type = 'post_type' === $item->type ? 'post' : ( 'taxonomy' === $item->type ? 'term' : '' );
			if ( ! $type || ! in_array( $item->object, 'post' === $type ? srl_post_types() : srl_taxonomies(), true ) || srl_lang_of( $type, $item->object_id ) === $lang ) {
				continue;
			}
			$found = srl_get( $type, (int) $item->object_id, $lang, true );
			if ( ! $found ) {
				$hidden[ $item->ID ] = true;
				unset( $items[ $key ] );
				continue;
			}
			$item->object_id = $found;
			$item->url       = 'post' === $type ? get_permalink( $found ) : get_term_link( $found );
			if ( ! $own_menu || '' === (string) $item->post_title ) {
				$item->title = 'post' === $type ? get_the_title( $found ) : get_term( $found )->name;
			}
		}
		return array_values( $items );
	},
	20,
	2
);

/*
 * ---------------------------------------------------------------------------
 * Builder: ayarlar ve alan değerleri
 * ---------------------------------------------------------------------------
 */

/**
 * Bütün dillerde tek kayıt tutan ayar sayfası ("global": true — bakım modu, izleme kodları, yönlendirmeler).
 *
 * @param string $page Ayar sayfası.
 * @return bool
 */
function srl_global_page( $page ) {
	return function_exists( 'srb_settings_defs' ) && ! empty( srb_settings_defs()[ $page ]['global'] );
}

// Site Ayarları her dilde ayrı saklanır. Dilin ayarı henüz kaydedilmemişse ana dilinki geçerlidir.
add_filter(
	'scriptraf/builder/settings_key',
	function ( $key, $page, $editing ) {
		$lang = $editing && function_exists( 'srl_settings_lang' ) ? srl_settings_lang() : srl_current();
		if ( ! srl_multi() || '' === $lang || srl_base() === $lang || srl_global_page( $page ) ) {
			return $key;
		}
		$own = $key . '__' . $lang;
		return $editing || false !== get_option( $own ) ? $own : $key;
	},
	10,
	3
);

// Form kısa kodu geçerli dildeki formu basar; gönderim de o dilde yanıtlanır.
add_filter( 'scriptraf/forms/form_id', fn( $id ) => '' !== srl_current() ? ( srl_get( 'form', $id, srl_current() ) ?: $id ) : $id );
add_filter( 'do_shortcode_tag', fn( $html, $tag ) => 'sr_form' === $tag && '' !== srl_current() ? preg_replace( '#</form>#i', '<input type="hidden" name="lang" value="' . esc_attr( srl_current() ) . '"></form>', $html, 1 ) : $html, 10, 2 );
add_action( 'scriptraf/forms/deleted', fn( $id ) => srl_forget( 'form', $id ) );

// Modül ve ayarlardaki sayfa/yazı seçimleri ile site içi bağlantılar geçerli dile uyar.
add_filter(
	'scriptraf/builder/value',
	fn( $value, $context ) => '' !== srl_current() ? srl_map_value( $context['field_type'] ?? '', $value, srl_current() ) : $value,
	10,
	2
);

/*
 * ---------------------------------------------------------------------------
 * Dil seçici ve hreflang
 * ---------------------------------------------------------------------------
 */

/**
 * Bulunulan sayfanın dillerdeki adresleri. Tema kendi dil seçicisini yazacaksa bunu kullanır.
 *
 * @return array[] dil → {slug, locale (hreflang), name, url, current, translated}; tek dilde boş.
 */
function sr_languages() {
	$langs = srl_multi() && '' !== srl_current() ? srl_visible() : array();
	if ( count( $langs ) < 2 ) {
		return array();
	}
	$object = get_queried_object();
	$out    = array();
	foreach ( $langs as $lang ) {
		$url = '';
		if ( is_404() ) {
			$url = '';
		} elseif ( is_front_page() ) {
			$front = 'page' === get_option( 'show_on_front' ) ? srl_raw_option( 'page_on_front' ) : 0;
			$url   = ! $front || srl_get( 'post', $front, $lang, true ) ? srl_home( $lang ) : '';
		} elseif ( $object instanceof WP_Post ) {
			$id  = in_array( $object->post_type, srl_post_types(), true ) ? srl_get( 'post', $object->ID, $lang, $lang !== srl_current() ) : 0;
			$url = $id ? get_permalink( $id ) : '';
		} elseif ( $object instanceof WP_Term ) {
			$id  = in_array( $object->taxonomy, srl_taxonomies(), true ) ? srl_get( 'term', $object->term_id, $lang ) : 0;
			$url = $id ? get_term_link( $id ) : '';
			$url = is_wp_error( $url ) ? '' : $url;
		} elseif ( $object instanceof WP_Post_Type ) {
			$url = srl_url( (string) get_post_type_archive_link( $object->name ), $lang );
		} elseif ( is_search() ) {
			$url = add_query_arg( 's', rawurlencode( get_search_query( false ) ), srl_home( $lang ) );
		} elseif ( is_home() ) {
			$url = srl_home( $lang );
		}
		$out[ $lang ] = array(
			'slug'       => $lang,
			'locale'     => $lang, // hreflang: ülke kısıtı olmadan (en), bölgesel kodlarda pt-br.
			'name'       => srl_name( $lang ),
			'url'        => '' !== $url ? $url : srl_home( $lang ), // Çevirisi yoksa o dilin anasayfası.
			'current'    => srl_current() === $lang,
			'translated' => '' !== $url,
		);
	}

	return $out;
}

add_action(
	'wp_head',
	function () {
		if ( is_404() || is_search() || is_paged() ) {
			return;
		}
		$links = array_filter( sr_languages(), fn( $l ) => $l['translated'] && in_array( $l['slug'], srl_active(), true ) );
		if ( count( $links ) < 2 ) {
			return;
		}
		foreach ( $links as $link ) {
			printf( '<link rel="alternate" hreflang="%s" href="%s">' . "\n", esc_attr( $link['locale'] ), esc_url( $link['url'] ) );
		}
		if ( isset( $links[ srl_default() ] ) ) {
			printf( '<link rel="alternate" hreflang="x-default" href="%s">' . "\n", esc_url( $links[ srl_default() ]['url'] ) );
		}
	},
	5
);

add_action(
	'wp_enqueue_scripts',
	function () {
		if ( sr_languages() ) {
			wp_enqueue_style( 'scriptraf-languages', plugins_url( 'assets/front.css', SRL_FILE ), array(), (string) filemtime( SRL_DIR . 'assets/front.css' ) );
		}
	}
);

/**
 * Tek dil bağlantısı.
 *
 * @param array  $link  sr_languages() öğesi.
 * @param string $text  Görünen metin.
 * @param string $class Sınıf.
 * @return string
 */
function srl_anchor( $link, $text, $class ) {
	return sprintf(
		'<a class="%s" href="%s" hreflang="%s" lang="%s"%s%s>%s</a>',
		esc_attr( $class ),
		esc_url( $link['url'] ),
		esc_attr( $link['locale'] ),
		esc_attr( $link['locale'] ),
		$text !== $link['name'] ? ' aria-label="' . esc_attr( $link['name'] ) . '"' : '',
		$link['current'] ? ' aria-current="true"' : '',
		esc_html( $text )
	);
}

// Header: iki dilde diğer dile tek bağlantı, üç ve fazlasında açılır liste.
add_action(
	'scriptraf/slot/header_actions',
	function () {
		$links = sr_languages();
		if ( ! $links ) {
			return;
		}
		$others = array_filter( $links, fn( $l ) => ! $l['current'] );
		if ( 1 === count( $others ) ) {
			$link = reset( $others );
			echo srl_anchor( $link, strtoupper( $link['slug'] ), 'sr-hdr-action srl-code' ); // phpcs:ignore WordPress.Security.EscapeOutput -- srl_anchor escape eder.
			return;
		}
		echo '<details class="srl-switch" name="srl"><summary class="sr-hdr-action srl-code" aria-label="' . esc_attr__( 'Dil seçin', 'scriptraf-languages' ) . '">' . esc_html( strtoupper( srl_current() ) )
			. '<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg></summary><ul class="srl-list">';
		foreach ( $links as $link ) {
			echo '<li>' . srl_anchor( $link, $link['name'], 'srl-link' ) . '</li>'; // phpcs:ignore WordPress.Security.EscapeOutput
		}
		echo '</ul></details>';
	},
	50
);

// Mobil menünün altında dillerin tam adları.
add_action(
	'scriptraf/slot/mobile_menu_after',
	function () {
		$links = sr_languages();
		if ( $links ) {
			echo '<ul class="srl-row" aria-label="' . esc_attr__( 'Dil seçin', 'scriptraf-languages' ) . '">';
			foreach ( $links as $link ) {
				echo '<li>' . srl_anchor( $link, $link['name'], 'srl-link' ) . '</li>'; // phpcs:ignore WordPress.Security.EscapeOutput
			}
			echo '</ul>';
		}
	}
);
