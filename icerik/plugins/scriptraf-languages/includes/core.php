<?php
/**
 * Çekirdek: diller, isteğin dili, çeviri kayıtları ve adres önekleri.
 *
 * @package ScriptRaf_Languages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/*
 * ---------------------------------------------------------------------------
 * Diller
 * ---------------------------------------------------------------------------
 */

/**
 * Eklenebilecek diller.
 *
 * @return array kod → [yerel kod, kendi adı, Türkçe adı]
 */
function srl_registry() {
	return (array) apply_filters( 'scriptraf/languages/registry', require SRL_DIR . 'includes/registry.php' );
}

/**
 * Kayıtlı ayar. İkinci dil eklenene kadar option yoktur; tek dil site dilinden türetilir.
 *
 * @return array{base:string,default:string,langs:array}
 */
function srl_settings() {
	$saved = get_option( 'srl_settings' );
	if ( is_array( $saved ) && ! empty( $saved['langs'][ $saved['base'] ?? '' ] ) ) {
		return $saved;
	}

	static $single = null;
	if ( null === $single ) {
		$locale = (string) get_option( 'WPLANG' );
		$locale = '' !== $locale ? $locale : 'en_US';
		$slug   = strtolower( strtok( $locale, '_' ) );
		$name   = strtoupper( $slug );
		foreach ( srl_registry() as $code => $row ) {
			if ( $row[0] === $locale ) {
				$slug = $code;
				$name = $row[1];
				break;
			}
		}
		$single = array(
			'base'    => $slug,
			'default' => $slug,
			'langs'   => array(
				$slug => array(
					'locale' => $locale,
					'name'   => $name,
					'active' => true,
				),
			),
		);
	}

	return $single;
}

/**
 * @return array kod → {locale, name, active}
 */
function srl_languages() {
	return srl_settings()['langs'];
}

/** @return string Ana dil (dil kaydı olmayan içeriğin dili). */
function srl_base() {
	return srl_settings()['base'];
}

/** @return string Adresinde önek olmayan dil. */
function srl_default() {
	return srl_settings()['default'];
}

/**
 * @param string $slug Dil kodu.
 * @return bool
 */
function srl_exists( $slug ) {
	return is_string( $slug ) && isset( srl_languages()[ $slug ] );
}

/**
 * @param string $slug Dil kodu.
 * @return string
 */
function srl_name( $slug ) {
	return srl_languages()[ $slug ]['name'] ?? strtoupper( $slug );
}

/**
 * Birden fazla dil var mı. Tek dilde eklentinin hiçbir kancası davranış değiştirmez.
 * Polylang ya da WPML kuruluysa çakışmamak için devreye girmez.
 *
 * @return bool
 */
function srl_multi() {
	return count( srl_languages() ) > 1 && ! defined( 'POLYLANG_VERSION' ) && ! defined( 'ICL_SITEPRESS_VERSION' );
}

/**
 * Ziyaretçiye açık diller; içerik düzenleyebilen kullanıcı hazırlanan dilleri de görür.
 *
 * @return string[]
 */
function srl_visible() {
	$all = function_exists( 'wp_get_current_user' ) && current_user_can( 'edit_posts' );

	return array_keys( array_filter( srl_languages(), fn( $l ) => $all || ! empty( $l['active'] ) ) );
}

/** @return string[] Yayındaki diller. */
function srl_active() {
	return array_keys( array_filter( srl_languages(), fn( $l ) => ! empty( $l['active'] ) ) );
}

/**
 * Çevrilebilir yazı türleri. Ortam dosyaları bütün dillerde ortaktır.
 *
 * ponytail: WooCommerce ürünleri dışarıda (her dile kopyalanan ürünün stoğu ve siparişi ayrışır); mağazalı temada
 * ürün metinlerini aynı ürün üzerinde çeviren bir katman gerekir.
 *
 * @return string[]
 */
function srl_post_types() {
	$types = array_diff( get_post_types( array( 'public' => true, 'show_ui' => true ) ), array( 'attachment', 'product' ) );

	return array_values( (array) apply_filters( 'scriptraf/languages/post_types', $types ) );
}

/**
 * Çevrilebilir sınıflandırmalar.
 *
 * @return string[]
 */
function srl_taxonomies() {
	$types      = srl_post_types();
	$taxonomies = array();
	foreach ( get_taxonomies( array( 'public' => true, 'show_ui' => true ), 'objects' ) as $taxonomy ) {
		if ( array_intersect( $taxonomy->object_type, $types ) ) {
			$taxonomies[] = $taxonomy->name;
		}
	}

	return array_values( (array) apply_filters( 'scriptraf/languages/taxonomies', $taxonomies ) );
}

/*
 * ---------------------------------------------------------------------------
 * Adresler
 * ---------------------------------------------------------------------------
 */

/**
 * Site adresinin süzülmemiş hâli (home_url ön yüzde geçerli dilin öneki eklenmiş döner).
 *
 * @return string Sonda / yok.
 */
function srl_home_raw() {
	return untrailingslashit( set_url_scheme( (string) get_option( 'home' ) ) );
}

/**
 * Adresin site köküne göre yolu ve varsa dil öneki.
 *
 * @param string $url Mutlak ya da kökten başlayan adres.
 * @return array{0:string,1:string} [dil ('' = öneksiz), önekten sonraki yol, baştaki / olmadan]
 */
function srl_split_path( $url ) {
	$path = (string) wp_parse_url( $url, PHP_URL_PATH );
	$base = (string) wp_parse_url( srl_home_raw(), PHP_URL_PATH );
	if ( '' !== $base && 0 === strpos( $path . '/', $base . '/' ) ) {
		$path = substr( $path, strlen( $base ) );
	}
	$path  = ltrim( $path, '/' );
	$first = strtok( $path, '/' );

	return false !== $first && srl_exists( $first ) ? array( $first, ltrim( substr( $path, strlen( $first ) ), '/' ) ) : array( '', $path );
}

/**
 * Site içi adresi verilen dilin önekiyle yeniden kurar. Dış adres olduğu gibi döner.
 *
 * @param string $url  Adres.
 * @param string $lang Dil.
 * @return string
 */
function srl_url( $url, $lang ) {
	$home = srl_home_raw();
	$host = wp_parse_url( $url, PHP_URL_HOST );
	if ( ! srl_multi() || ( $host && $host !== wp_parse_url( $home, PHP_URL_HOST ) ) ) {
		return $url;
	}
	list( $prefix, $path ) = srl_split_path( $url );
	$path                  = srl_slug_path( $path, '' !== $prefix ? $prefix : srl_default(), $lang );
	$out                   = $home . '/' . ( srl_default() === $lang ? '' : $lang . '/' ) . $path;
	$rest = strpbrk( $url, '?#' );

	return $out . ( false === $rest ? '' : $rest );
}

/**
 * Dile göre çevrilebilen adres parçaları: içerik türlerinin ve kategorilerin adres önekleri (projeler/…, proje-kategori/…).
 *
 * @return array asıl parça → ekranda görünen ad
 */
function srl_slug_bases() {
	$out = array();
	foreach ( srl_post_types() as $type ) {
		$object = get_post_type_object( $type );
		if ( ! empty( $object->rewrite['slug'] ) ) {
			$out[ $object->rewrite['slug'] ] = $object->labels->name;
		}
		if ( is_string( $object->has_archive ?? null ) && '' !== $object->has_archive && ! isset( $out[ $object->has_archive ] ) ) {
			/* translators: %s: içerik türü */
			$out[ $object->has_archive ] = sprintf( __( '%s arşivi', 'scriptraf-languages' ), $object->labels->name );
		}
	}
	foreach ( srl_taxonomies() as $taxonomy ) {
		$object = get_taxonomy( $taxonomy );
		if ( ! empty( $object->rewrite['slug'] ) && ! isset( $out[ $object->rewrite['slug'] ] ) ) {
			$out[ $object->rewrite['slug'] ] = $object->labels->name;
		}
	}

	return $out;
}

/**
 * Yolun başındaki adres parçasını bir dilin çevirisinden ötekine taşır: projeler/x (Türkçe) ↔ projects/x (English).
 * Çeviriler srl_slugs option'ında: dil → asıl parça → çeviri.
 *
 * @param string $path Dil önekinden sonraki yol, baştaki / olmadan.
 * @param string $from Yolun yazıldığı dil.
 * @param string $to   Hedef dil; '' temanın kaydettiği asıl ad.
 * @return string
 */
function srl_slug_path( $path, $from, $to ) {
	$slugs = (array) get_option( 'srl_slugs', array() );
	if ( ! $slugs || $from === $to && ! isset( $slugs[ $to ] ) ) {
		return $path;
	}
	$swap = function ( $path, $map ) {
		// Uzun parça önce: urunler/kategori, urunler'den önce denenir.
		uksort( $map, fn( $a, $b ) => strlen( $b ) - strlen( $a ) );
		foreach ( $map as $find => $put ) {
			if ( '' !== (string) $find && ( (string) $find === $path || 0 === strpos( $path, $find . '/' ) ) ) {
				return $put . substr( $path, strlen( $find ) );
			}
		}
		return $path;
	};

	return $swap( $swap( $path, array_flip( (array) ( $slugs[ $from ] ?? array() ) ) ), (array) ( $slugs[ $to ] ?? array() ) );
}

/**
 * Dilin anasayfası.
 *
 * @param string $lang Dil.
 * @return string
 */
function srl_home( $lang ) {
	return srl_url( srl_home_raw() . '/', $lang );
}

/*
 * ---------------------------------------------------------------------------
 * İsteğin dili
 * ---------------------------------------------------------------------------
 */

/**
 * Ziyaretçinin gördüğü dil. Panelde ve arka plan işlerinde '' döner: orada hiçbir şey dile göre süzülmez.
 *
 * @return string
 */
function srl_current() {
	if ( ! isset( $GLOBALS['srl_current'] ) ) {
		$GLOBALS['srl_current'] = srl_detect();
	}

	return $GLOBALS['srl_current'];
}

/**
 * @return string
 */
function srl_detect() {
	if ( ! srl_multi() || wp_doing_cron() || ( defined( 'WP_CLI' ) && WP_CLI ) || 'cli' === PHP_SAPI ) {
		return '';
	}
	$uri = isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '/';

	// Ön yüzden gelen AJAX (form gönderimi vb.) sayfanın dilini taşır. admin-ajax, is_admin() sayılır.
	$ajax = wp_doing_ajax() || ( defined( 'SCRIPTRAF_AJAX_SLUG' ) && SCRIPTRAF_AJAX_SLUG === trim( srl_split_path( $uri )[1], '/' ) );
	if ( $ajax ) {
		$lang = isset( $_REQUEST['lang'] ) ? sanitize_key( $_REQUEST['lang'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification -- yalnız görüntüleme dili.
		$from = isset( $_SERVER['HTTP_REFERER'] ) ? esc_url_raw( wp_unslash( $_SERVER['HTTP_REFERER'] ) ) : '';
		if ( false !== strpos( $from, '/wp-admin/' ) ) {
			return '';
		}
		if ( srl_exists( $lang ) ) {
			return $lang;
		}
		$prefix = '' !== $from ? srl_split_path( $from )[0] : '';
		return '' !== $prefix ? $prefix : srl_default();
	}
	$first = strtok( srl_split_path( $uri )[1], '/' );
	$rest  = rest_get_url_prefix() === $first || isset( $_GET['rest_route'] ); // phpcs:ignore WordPress.Security.NonceVerification
	if ( is_admin() || 'wp-login.php' === $first || ( defined( 'SCRIPTRAF_PANEL_SLUG' ) && SCRIPTRAF_PANEL_SLUG === $first ) ) {
		return '';
	}
	if ( $rest ) {
		$lang = isset( $_GET['lang'] ) ? sanitize_key( $_GET['lang'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		return srl_exists( $lang ) ? $lang : '';
	}

	// Varsayılan dilin öneki yoktur; /tr/… gibi bir adres sıradan bir yol sayılır (404).
	$prefix = srl_split_path( $uri )[0];

	return '' !== $prefix ? $prefix : srl_default();
}

/**
 * İşi geçici olarak başka dilde yapar (ör. İngilizce sayfadan gelen formun yöneticiye giden Türkçe maili).
 *
 * @param string   $lang Dil.
 * @param callable $run  İş.
 * @return mixed
 */
function srl_as( $lang, $run ) {
	$old                    = srl_current();
	$GLOBALS['srl_current'] = $lang;
	try {
		return $run();
	} finally {
		$GLOBALS['srl_current'] = $old;
	}
}

/*
 * ---------------------------------------------------------------------------
 * Çeviri kayıtları. $type: 'post', 'term' ya da 'form' (scriptraf-forms).
 * ---------------------------------------------------------------------------
 */

/**
 * Nesnelerin kayıtlarını tek sorguda önbelleğe alır.
 *
 * @param string $type Tür.
 * @param int[]  $ids  Kimlikler.
 */
function srl_prime( $type, $ids ) {
	global $wpdb;
	$ids = array_filter( array_unique( array_map( 'intval', $ids ) ), fn( $id ) => $id > 0 && false === wp_cache_get( "$type:$id", 'srl' ) );
	if ( ! $ids ) {
		return;
	}
	$found = array_fill_keys( $ids, array() );
	$in    = implode( ',', $ids );
	// phpcs:ignore WordPress.DB -- tamsayı listesi.
	foreach ( $wpdb->get_results( $wpdb->prepare( "SELECT object_id, lang, grp FROM {$wpdb->prefix}sr_translations WHERE object_type = %s AND object_id IN ($in)", $type ), ARRAY_A ) as $row ) {
		$found[ (int) $row['object_id'] ] = $row;
	}
	foreach ( $found as $id => $row ) {
		wp_cache_set( "$type:$id", $row, 'srl' );
	}
}

/**
 * @param string $type Tür.
 * @param int    $id   Kimlik.
 * @return array{lang?:string,grp?:string} Kayıt yoksa boş.
 */
function srl_row( $type, $id ) {
	srl_prime( $type, array( $id ) );
	$row = wp_cache_get( "$type:" . (int) $id, 'srl' );

	return is_array( $row ) ? $row : array();
}

/**
 * @param string $type Tür.
 * @param int    $id   Kimlik.
 * @return string Dil.
 */
function srl_lang_of( $type, $id ) {
	return srl_row( $type, $id )['lang'] ?? srl_base();
}

/**
 * Nesnenin bütün dillerdeki karşılıkları, kendisi dahil.
 *
 * @param string $type Tür.
 * @param int    $id   Kimlik.
 * @return array dil → kimlik
 */
function srl_translations( $type, $id ) {
	global $wpdb;
	$row = srl_row( $type, $id );
	if ( ! $row ) {
		return array( srl_base() => (int) $id );
	}
	$key   = "$type:g:" . $row['grp'];
	$group = wp_cache_get( $key, 'srl' );
	if ( ! is_array( $group ) ) {
		$group = array();
		// phpcs:ignore WordPress.DB
		foreach ( $wpdb->get_results( $wpdb->prepare( "SELECT object_id, lang, grp FROM {$wpdb->prefix}sr_translations WHERE object_type = %s AND grp = %s", $type, $row['grp'] ), ARRAY_A ) as $r ) {
			$group[ $r['lang'] ] = (int) $r['object_id'];
			wp_cache_set( "$type:" . (int) $r['object_id'], $r, 'srl' );
		}
		wp_cache_set( $key, $group, 'srl' );
	}

	return $group;
}

/**
 * Nesnenin verilen dildeki karşılığı.
 *
 * @param string $type      Tür.
 * @param int    $id        Kimlik.
 * @param string $lang      Dil.
 * @param bool   $published Yalnız yayındaki yazı.
 * @return int Yoksa 0.
 */
function srl_get( $type, $id, $lang, $published = false ) {
	$found = (int) ( srl_translations( $type, $id )[ $lang ] ?? 0 );
	if ( $found && 'post' === $type ) {
		$status = get_post_status( $found );
		if ( ! $status || 'trash' === $status || ( $published && 'publish' !== $status ) ) {
			return 0;
		}
	}

	return $found;
}

/**
 * Önbelleği tazeler (dil değişince sorgu sonuçları da değişir).
 *
 * @param string $type   Tür.
 * @param int[]  $ids    Kimlikler.
 * @param array  $groups Gruplar.
 */
function srl_flush( $type, $ids, $groups = array() ) {
	foreach ( $ids as $id ) {
		wp_cache_delete( "$type:" . (int) $id, 'srl' );
	}
	foreach ( $groups as $grp ) {
		wp_cache_delete( "$type:g:$grp", 'srl' );
	}
	wp_cache_set_last_changed( 'post' === $type ? 'posts' : 'terms' );
}

/**
 * Nesnenin dilini ve grubunu yazar. Grupta aynı dilden başka nesne varsa o gruptan ayrılır (kendi dili korunur).
 *
 * @param string $type Tür.
 * @param int    $id   Kimlik.
 * @param string $lang Dil.
 * @param string $grp  Grup; boşsa yeni grup.
 * @return string Grup.
 */
function srl_save( $type, $id, $lang, $grp = '' ) {
	global $wpdb;
	$table = $wpdb->prefix . 'sr_translations';
	$old   = srl_row( $type, $id );
	$grp   = '' !== $grp ? $grp : uniqid();
	// phpcs:disable WordPress.DB
	$other = (int) $wpdb->get_var( $wpdb->prepare( "SELECT object_id FROM $table WHERE object_type = %s AND grp = %s AND lang = %s AND object_id <> %d", $type, $grp, $lang, $id ) );
	if ( $other ) {
		$wpdb->update( $table, array( 'grp' => uniqid( 'x' ) ), array( 'object_type' => $type, 'object_id' => $other ) );
	}
	$wpdb->replace( $table, array( 'object_type' => $type, 'object_id' => $id, 'lang' => $lang, 'grp' => $grp ) );
	// phpcs:enable
	srl_flush( $type, array( $id, $other ), array( $grp, $old['grp'] ?? '' ) );

	return $grp;
}

/**
 * İki nesneyi birbirinin çevirisi yapar: $id, $source'un grubuna girer.
 *
 * @param string $type   Tür.
 * @param int    $source Kaynak.
 * @param int    $id     Çeviri.
 * @param string $lang   Çevirinin dili.
 */
function srl_link( $type, $source, $id, $lang ) {
	$row = srl_row( $type, $source );
	$grp = $row ? $row['grp'] : srl_save( $type, $source, srl_base() );
	srl_save( $type, $id, $lang, $grp );
}

/**
 * Nesneyi çeviri grubundan çıkarır; dili değişmez.
 *
 * @param string $type Tür.
 * @param int    $id   Kimlik.
 */
function srl_unlink( $type, $id ) {
	srl_save( $type, $id, srl_lang_of( $type, $id ) );
}

/**
 * Silinen nesnenin kaydını kaldırır.
 *
 * @param string $type Tür.
 * @param int    $id   Kimlik.
 */
function srl_forget( $type, $id ) {
	global $wpdb;
	$row = srl_row( $type, $id );
	if ( $row ) {
		$wpdb->delete( $wpdb->prefix . 'sr_translations', array( 'object_type' => $type, 'object_id' => $id ) ); // phpcs:ignore WordPress.DB
		srl_flush( $type, array( $id ), array( $row['grp'] ) );
	}
}
add_action( 'deleted_post', fn( $id ) => srl_forget( 'post', $id ) );
add_action( 'delete_term', fn( $id ) => srl_forget( 'term', $id ) );

/*
 * ---------------------------------------------------------------------------
 * Dile göre süzme (SQL). Kayıtsız içerik ana dildedir: LEFT JOIN + COALESCE.
 * ---------------------------------------------------------------------------
 */

/**
 * @param string $type  post|term.
 * @param string $id    Kimlik sütunu (ör. wp_posts.ID).
 * @param string $alias Tablo takma adı.
 * @return string
 */
function srl_join( $type, $id, $alias = 'srl' ) {
	global $wpdb;

	return " LEFT JOIN {$wpdb->prefix}sr_translations AS $alias ON $alias.object_type = '$type' AND $alias.object_id = $id";
}

/**
 * @param string          $kind   Tür sütunu (post_type / taxonomy).
 * @param string[]        $kinds  Çevrilebilir türler; başka türler süzülmez.
 * @param string|string[] $langs  Dil(ler).
 * @param string          $alias  Tablo takma adı.
 * @return string
 */
function srl_where( $kind, $kinds, $langs, $alias = 'srl' ) {
	$list = fn( $values ) => "'" . implode( "','", array_map( 'esc_sql', (array) $values ) ) . "'";

	return " AND ( $kind NOT IN (" . $list( $kinds ? $kinds : array( '' ) ) . ") OR COALESCE($alias.lang, '" . esc_sql( srl_base() ) . "') IN (" . $list( $langs ) . ') )';
}
