<?php
/**
 * Panel: içerik ekranları — dil süzgeci, çeviri düğmeleri, dil kutusu, ayar sekmeleri.
 *
 * @package ScriptRaf_Languages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.Security.NonceVerification.Recommended -- okunan parametreler yalnız görüntüleme bağlamıdır; yazan uçlar nonce doğrular.

/**
 * İstekteki dil parametresi.
 *
 * @param string $key Anahtar.
 * @return string Geçersizse boş.
 */
function srl_param( $key ) {
	$lang = isset( $_REQUEST[ $key ] ) && is_string( $_REQUEST[ $key ] ) ? sanitize_key( $_REQUEST[ $key ] ) : '';

	return srl_exists( $lang ) ? $lang : '';
}

/**
 * Panelde açık olan ekranın dili: içerik ve seçim listeleri bu dile süzülür. '' = bütün diller.
 *
 * @return string
 */
function srl_admin_context() {
	$screen = $GLOBALS['pagenow'] ?? '';
	$args   = $_REQUEST;
	if ( wp_doing_ajax() ) {
		// Düzenleme ekranından açılan istekler (kategori ekle, etiket ara) o ekranın dilini kullanır.
		$from   = (string) wp_get_raw_referer();
		$screen = basename( (string) wp_parse_url( $from, PHP_URL_PATH ) );
		$args   = array();
		wp_parse_str( (string) wp_parse_url( $from, PHP_URL_QUERY ), $args );
	}
	$pick = fn( $key ) => isset( $args[ $key ] ) && srl_exists( $args[ $key ] ) ? $args[ $key ] : '';
	switch ( $screen ) {
		case 'edit.php':
			return $pick( 'srl' );
		case 'edit-tags.php':
			// Terim eklenirken formda seçilen dil: aynı ad başka dilde varsa çakışma sayılmaz.
			return srl_param( 'srl_lang' ) ? srl_param( 'srl_lang' ) : $pick( 'srl' );
		case 'post.php':
			$id = absint( $args['post_ID'] ?? ( is_scalar( $args['post'] ?? 0 ) ? $args['post'] ?? 0 : 0 ) );
			return $id && in_array( get_post_type( $id ), srl_post_types(), true ) ? srl_lang_of( 'post', $id ) : '';
		case 'post-new.php':
			return $pick( 'srl_lang' ) ? $pick( 'srl_lang' ) : srl_base();
		case 'term.php':
			return srl_lang_of( 'term', absint( $args['tag_ID'] ?? 0 ) );
		case 'options-reading.php':
			return srl_base();
		case 'admin.php':
			return 0 === strpos( (string) ( $args['page'] ?? '' ), 'srb-' ) ? srl_settings_lang() : '';
	}

	return '';
}

/*
 * ---------------------------------------------------------------------------
 * Çeviri ekleme
 * ---------------------------------------------------------------------------
 */

/**
 * @param string $type post|term|form.
 * @param int    $id   Kaynak.
 * @return bool Kullanıcı bu içeriği çevirebilir mi.
 */
function srl_can( $type, $id ) {
	if ( 'form' === $type ) {
		return function_exists( 'srf_copy_form' ) && current_user_can( 'manage_options' ) && current_user_can( 'unfiltered_html' );
	}
	if ( 'term' === $type ) {
		$term = get_term( $id );
		return $term instanceof WP_Term && current_user_can( get_taxonomy( $term->taxonomy )->cap->manage_terms );
	}
	$object = get_post_type_object( (string) get_post_type( $id ) );

	return $object && current_user_can( 'edit_post', $id ) && current_user_can( $object->cap->create_posts );
}

/**
 * Düzenleme ekranının adresi.
 *
 * @param string $type Tür.
 * @param int    $id   Kimlik.
 * @return string
 */
function srl_edit_url( $type, $id ) {
	if ( 'form' === $type ) {
		return admin_url( 'admin.php?page=srf-edit&id=' . (int) $id );
	}

	return (string) ( 'term' === $type ? get_edit_term_link( $id ) : get_edit_post_link( $id, 'raw' ) );
}

/**
 * Çeviri ekleme düğmesinin adresi.
 *
 * @param string $type Tür.
 * @param int    $id   Kaynak.
 * @param string $lang Hedef dil.
 * @return string
 */
function srl_add_url( $type, $id, $lang ) {
	return wp_nonce_url( admin_url( "admin-post.php?action=srl_add&type=$type&id=" . (int) $id . "&lang=$lang" ), "srl_add_{$type}_{$id}_{$lang}" );
}

add_action(
	'admin_post_srl_add',
	function () {
		$type = isset( $_GET['type'] ) ? sanitize_key( $_GET['type'] ) : '';
		$id   = absint( $_GET['id'] ?? 0 );
		$lang = srl_param( 'lang' );
		check_admin_referer( "srl_add_{$type}_{$id}_{$lang}" );
		if ( '' === $lang || ! in_array( $type, array( 'post', 'term', 'form' ), true ) || ! srl_can( $type, $id ) ) {
			wp_die( esc_html__( 'Bu işlem için yetkiniz yok.', 'scriptraf-languages' ), 403 );
		}
		if ( 'form' === $type ) {
			$copy = srl_get( 'form', $id, $lang );
			if ( ! $copy ) {
				$copy = srf_copy_form( $id );
				if ( $copy ) {
					srl_link( 'form', $id, $copy, $lang );
				}
			}
			$copy = $copy ? $copy : new WP_Error( 'srl_form', __( 'Form kopyalanamadı.', 'scriptraf-languages' ) );
		} else {
			$copy = 'term' === $type ? srl_copy_term( $id, $lang ) : srl_copy_post( $id, $lang );
		}
		if ( is_wp_error( $copy ) ) {
			wp_die( esc_html( $copy->get_error_message() ), '', array( 'back_link' => true ) );
		}
		wp_safe_redirect( add_query_arg( 'srl_msg', 'copied', srl_edit_url( $type, $copy ) ) );
		exit;
	}
);

add_action(
	'admin_notices',
	function () {
		$msg = isset( $_GET['srl_msg'] ) ? sanitize_key( $_GET['srl_msg'] ) : '';
		if ( 'copied' === $msg ) {
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Kaynak içeriğin tamamı kopyalandı. Metinleri bu dile çevirip kaydedin; sayfa ve yazılar siz yayınlayana kadar taslaktır.', 'scriptraf-languages' ) . '</p></div>';
		} elseif ( 'bulk' === $msg ) {
			/* translators: %d: içerik sayısı */
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( sprintf( __( '%d içeriğin çevirisi taslak olarak hazır. Zaten çevirisi olanlara dokunulmadı.', 'scriptraf-languages' ), absint( $_GET['srl_n'] ?? 0 ) ) ) . '</p></div>';
		}
	}
);
add_filter( 'removable_query_args', fn( $args ) => array_merge( $args, array( 'srl_msg', 'srl_n' ) ) );

/**
 * Dil düğmeleri: içeriğin dili, var olan çeviriler (düzenle) ve eksikler (+).
 *
 * @param string $type Tür.
 * @param int    $id   Kimlik.
 * @return string Güvenli HTML.
 */
function srl_chips( $type, $id ) {
	$own  = srl_lang_of( $type, $id );
	$out  = '';
	$can  = srl_can( $type, $id );
	$list = array_keys( srl_languages() );
	if ( ! in_array( $own, $list, true ) ) {
		$out .= '<span class="srl-chip is-off" title="' . esc_attr__( 'Bu dil sitede kurulu değil', 'scriptraf-languages' ) . '">' . esc_html( strtoupper( $own ) ) . '</span>';
	}
	foreach ( $list as $lang ) {
		$code  = esc_html( strtoupper( $lang ) );
		$name  = srl_name( $lang );
		$found = srl_get( $type, $id, $lang );
		if ( $lang === $own ) {
			$out .= '<span class="srl-chip is-own" title="' . esc_attr( sprintf( /* translators: %s: dil */ __( 'Bu içeriğin dili: %s', 'scriptraf-languages' ), $name ) ) . '">' . $code . '</span>';
		} elseif ( $found ) {
			$draft = 'post' === $type && 'publish' !== get_post_status( $found );
			/* translators: %s: dil */
			$label = sprintf( $draft ? __( '%s çevirisini düzenle (yayında değil)', 'scriptraf-languages' ) : __( '%s çevirisini düzenle', 'scriptraf-languages' ), $name );
			$out  .= '<a class="srl-chip is-done' . ( $draft ? ' is-draft' : '' ) . '" href="' . esc_url( srl_edit_url( $type, $found ) ) . '" title="' . esc_attr( $label ) . '" aria-label="' . esc_attr( $label ) . '">' . $code . '</a>';
		} elseif ( $can ) {
			/* translators: %s: dil */
			$label = sprintf( __( '%s ekle: içeriği kopyalar', 'scriptraf-languages' ), $name );
			$out  .= '<a class="srl-chip is-add" href="' . esc_url( srl_add_url( $type, $id, $lang ) ) . '" title="' . esc_attr( $label ) . '" aria-label="' . esc_attr( $label ) . '">+ ' . $code . '</a>';
		}
	}

	return '<span class="srl-chips">' . $out . '</span>';
}

/*
 * ---------------------------------------------------------------------------
 * Listeler
 * ---------------------------------------------------------------------------
 */

add_action(
	'admin_init',
	function () {
		if ( ! srl_multi() ) {
			return;
		}
		$column = function ( $columns ) {
			$out = array();
			foreach ( $columns as $key => $label ) {
				$out[ $key ] = $label;
				if ( 'title' === $key || 'name' === $key ) {
					$out['srl'] = __( 'Diller', 'scriptraf-languages' );
				}
			}
			return $out;
		};
		foreach ( srl_post_types() as $type ) {
			add_filter( "manage_{$type}_posts_columns", $column );
			add_action(
				"manage_{$type}_posts_custom_column",
				function ( $name, $id ) {
					echo 'srl' === $name ? srl_chips( 'post', $id ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput -- srl_chips escape eder.
				},
				10,
				2
			);
			add_filter( "views_edit-$type", 'srl_views' );
			add_filter(
				"bulk_actions-edit-$type",
				function ( $actions ) {
					foreach ( srl_languages() as $slug => $language ) {
						/* translators: %s: dil */
						$actions[ 'srl_copy_' . $slug ] = sprintf( __( '%s diline kopyala', 'scriptraf-languages' ), $language['name'] );
					}
					return $actions;
				}
			);
			add_filter(
				"handle_bulk_actions-edit-$type",
				function ( $url, $action, $ids ) {
					$lang = 0 === strpos( $action, 'srl_copy_' ) ? substr( $action, 9 ) : '';
					if ( ! srl_exists( $lang ) ) {
						return $url;
					}
					$n = 0;
					// Üst sayfalar önce: alt sayfanın çevirisi doğru üst sayfaya bağlansın.
					usort( $ids, fn( $a, $b ) => count( get_post_ancestors( $a ) ) <=> count( get_post_ancestors( $b ) ) );
					foreach ( $ids as $id ) {
						if ( srl_lang_of( 'post', $id ) !== $lang && ! srl_get( 'post', $id, $lang ) && srl_can( 'post', $id ) ) {
							$n += is_wp_error( srl_copy_post( $id, $lang ) ) ? 0 : 1;
						}
					}
					return add_query_arg( array( 'srl_msg' => 'bulk', 'srl_n' => $n ), $url );
				},
				10,
				3
			);
		}
		foreach ( srl_taxonomies() as $taxonomy ) {
			add_filter( "manage_edit-{$taxonomy}_columns", $column );
			add_filter( "manage_{$taxonomy}_custom_column", fn( $out, $name, $id ) => 'srl' === $name ? srl_chips( 'term', $id ) : $out, 10, 3 );
			add_filter( "views_edit-$taxonomy", 'srl_views' );
			add_action( "{$taxonomy}_add_form_fields", 'srl_term_new_field' );
			add_action( "{$taxonomy}_edit_form_fields", 'srl_term_box' );
		}
	}
);

/**
 * Listelerin üstündeki dil süzgeci: durum görünümlerinden ayrı bir satır.
 *
 * @param array $views Görünümler.
 * @return array
 */
function srl_views( $views ) {
	$active = srl_param( 'srl' );
	echo '<ul class="subsubsub srl-filter" aria-label="' . esc_attr__( 'Dile göre süz', 'scriptraf-languages' ) . '">';
	foreach ( array( '' => __( 'Bütün diller', 'scriptraf-languages' ) ) + wp_list_pluck( srl_languages(), 'name' ) as $slug => $name ) {
		$url = remove_query_arg( array( 'paged', 'srl', 'srl_msg', 'srl_n' ) );
		$url = '' === $slug ? $url : add_query_arg( 'srl', $slug, $url );
		echo '<li><a href="' . esc_url( $url ) . '"' . ( $active === $slug ? ' class="current" aria-current="page"' : '' ) . '>' . esc_html( $name ) . '</a></li>';
	}
	echo '</ul>';

	return $views;
}

// Arama ve süzme formu seçili dili korusun; "Yeni ekle" o dilde açılsın.
add_action(
	'restrict_manage_posts',
	function () {
		if ( srl_multi() && srl_param( 'srl' ) ) {
			echo '<input type="hidden" name="srl" value="' . esc_attr( srl_param( 'srl' ) ) . '">';
		}
	}
);
add_filter(
	'admin_url',
	fn( $url, $path ) => srl_multi() && 0 === strpos( (string) $path, 'post-new.php' ) && 'edit.php' === ( $GLOBALS['pagenow'] ?? '' ) && srl_param( 'srl' ) ? add_query_arg( 'srl_lang', srl_param( 'srl' ), $url ) : $url,
	10,
	2
);

add_filter(
	'display_post_states',
	function ( $states, $post ) {
		if ( ! srl_multi() || 'page' !== $post->post_type || 'page' !== get_option( 'show_on_front' ) || srl_lang_of( 'post', $post->ID ) === srl_base() ) {
			return $states;
		}
		$source = srl_get( 'post', $post->ID, srl_base() );
		if ( $source && srl_raw_option( 'page_on_front' ) === $source ) {
			$states['srl_front'] = __( 'Anasayfa', 'scriptraf-languages' );
		} elseif ( $source && srl_raw_option( 'page_for_posts' ) === $source ) {
			$states['srl_blog'] = __( 'Yazılar sayfası', 'scriptraf-languages' );
		}
		return $states;
	},
	10,
	2
);

/*
 * ---------------------------------------------------------------------------
 * Düzenleme ekranı: dil kutusu
 * ---------------------------------------------------------------------------
 */

/**
 * Dil seçimi, çeviriler ve var olan içeriği çeviri olarak bağlama.
 *
 * @param string $type Tür (post|term).
 * @param int    $id   Kimlik.
 * @param string $kind Yazı türü ya da sınıflandırma.
 * @param bool   $new  Henüz kaydedilmemiş.
 */
function srl_box( $type, $id, $kind, $new = false ) {
	$own = srl_lang_of( $type, $id );
	wp_nonce_field( "srl_box_{$type}_$id", 'srl_box' );
	echo '<p class="srl-own"><label for="srl-lang">' . esc_html__( 'Bu içeriğin dili', 'scriptraf-languages' ) . '</label>';
	srl_select( $own );
	echo '</p>';
	if ( $new ) {
		echo '<p class="description">' . esc_html__( 'Kaydettikten sonra diğer dillere tek tıkla kopyalayabilirsiniz.', 'scriptraf-languages' ) . '</p>';
		return;
	}
	echo '<ul class="srl-list">';
	foreach ( srl_languages() as $lang => $language ) {
		if ( $lang === $own ) {
			continue;
		}
		$found = srl_get( $type, $id, $lang );
		echo '<li><span class="srl-lang-name">' . esc_html( $language['name'] ) . '</span>';
		if ( $found ) {
			$title = 'term' === $type ? get_term( $found )->name : get_the_title( $found );
			$draft = 'post' === $type && 'publish' !== get_post_status( $found );
			echo '<a href="' . esc_url( srl_edit_url( $type, $found ) ) . '">' . esc_html( '' !== $title ? $title : __( '(başlıksız)', 'scriptraf-languages' ) ) . '</a>' . ( $draft ? ' <em>' . esc_html__( 'taslak', 'scriptraf-languages' ) . '</em>' : '' );
			echo '<label class="srl-unlink"><input type="checkbox" name="srl_unlink[]" value="' . esc_attr( $lang ) . '"> ' . esc_html__( 'Bağlantıyı kaldır', 'scriptraf-languages' ) . '</label>';
		} elseif ( srl_can( $type, $id ) ) {
			/* translators: %s: dil */
			echo '<a class="button" href="' . esc_url( srl_add_url( $type, $id, $lang ) ) . '">' . esc_html( sprintf( __( '%s ekle', 'scriptraf-languages' ), $language['name'] ) ) . '</a>';
			$free = srl_unlinked( $type, $kind, $lang );
			if ( $free ) {
				echo '<details><summary>' . esc_html__( 'Var olan içeriği bağla', 'scriptraf-languages' ) . '</summary><select name="srl_link[' . esc_attr( $lang ) . ']"><option value="">' . esc_html__( '— Seçin —', 'scriptraf-languages' ) . '</option>';
				foreach ( $free as $free_id => $title ) {
					echo '<option value="' . esc_attr( $free_id ) . '">' . esc_html( $title ) . '</option>';
				}
				echo '</select></details>';
			}
		}
		echo '</li>';
	}
	echo '</ul><p class="description">' . esc_html__( '"Ekle" bu içeriğin kayıtlı hâlinin tamamını (metinler, modüller, alanlar, görseller) o dile kopyalar. Kaydedilmemiş değişiklikleriniz varsa önce kaydedin.', 'scriptraf-languages' ) . '</p>';
}

/**
 * Dil açılır listesi.
 *
 * @param string $selected Seçili.
 */
function srl_select( $selected ) {
	echo '<select name="srl_lang" id="srl-lang">';
	foreach ( srl_languages() as $slug => $language ) {
		echo '<option value="' . esc_attr( $slug ) . '"' . selected( $selected, $slug, false ) . '>' . esc_html( $language['name'] ) . '</option>';
	}
	echo '</select>';
}

/**
 * Verilen dilde olup kaynak dilde karşılığı bulunmayan içerikler.
 *
 * ponytail: ilk 200 kayıt; daha büyük sitede aramalı seçici gerekir.
 *
 * @param string $type Tür.
 * @param string $kind Yazı türü ya da sınıflandırma.
 * @param string $lang Dil.
 * @return array kimlik → başlık
 */
function srl_unlinked( $type, $kind, $lang ) {
	if ( 'term' === $type ) {
		$terms = get_terms( array( 'taxonomy' => $kind, 'hide_empty' => false, 'number' => 200, 'lang' => $lang ) );
		$items = is_array( $terms ) ? wp_list_pluck( $terms, 'name', 'term_id' ) : array();
	} else {
		$items = wp_list_pluck( get_posts( array( 'post_type' => $kind, 'post_status' => array( 'publish', 'draft', 'private', 'pending', 'future' ), 'numberposts' => 200, 'orderby' => 'title', 'order' => 'ASC', 'lang' => $lang ) ), 'post_title', 'ID' );
	}

	return array_filter( $items, fn( $id ) => count( srl_translations( $type, $id ) ) < 2, ARRAY_FILTER_USE_KEY );
}

/**
 * Dil kutusunu kaydeder.
 *
 * @param string $type Tür.
 * @param int    $id   Kimlik.
 */
function srl_box_save( $type, $id ) {
	$nonce = isset( $_POST['srl_box'] ) ? sanitize_key( $_POST['srl_box'] ) : '';
	if ( ! wp_verify_nonce( $nonce, "srl_box_{$type}_$id" ) ) {
		return;
	}
	$lang = srl_param( 'srl_lang' );
	if ( '' !== $lang && srl_lang_of( $type, $id ) !== $lang ) {
		// O dilde çevirisi zaten varsa bu içerik gruptan ayrılır, var olan çeviri yerinde kalır.
		srl_save( $type, $id, $lang, srl_get( $type, $id, $lang ) ? '' : srl_row( $type, $id )['grp'] ?? '' );
	}
	foreach ( array_map( 'sanitize_key', (array) ( $_POST['srl_unlink'] ?? array() ) ) as $slug ) {
		$found = srl_get( $type, $id, $slug );
		if ( $found && $found !== $id ) {
			srl_unlink( $type, $found );
		}
	}
	foreach ( (array) ( $_POST['srl_link'] ?? array() ) as $slug => $other ) {
		$other = absint( $other );
		$slug  = sanitize_key( $slug );
		$same  = 'term' === $type ? ( $other && get_term( $other ) instanceof WP_Term && get_term( $other )->taxonomy === get_term( $id )->taxonomy ) : ( $other && get_post_type( $other ) === get_post_type( $id ) );
		if ( $same && $other !== $id && srl_exists( $slug ) && srl_lang_of( $type, $other ) === $slug && srl_lang_of( $type, $id ) !== $slug && srl_can( $type, $other ) ) {
			srl_link( $type, $id, $other, $slug );
		}
	}
}

add_action(
	'add_meta_boxes',
	function ( $post_type, $post ) {
		if ( srl_multi() && $post instanceof WP_Post && in_array( $post_type, srl_post_types(), true ) ) {
			if ( 'auto-draft' !== $post->post_status ) {
				add_meta_box( 'srl-switch', __( 'Dil geçişi', 'scriptraf-languages' ), 'srl_switch_box', $post_type, 'side', 'high' );
			}
			add_meta_box( 'srl-box', __( 'Diller', 'scriptraf-languages' ), fn( $post ) => srl_box( 'post', $post->ID, $post->post_type, 'auto-draft' === $post->post_status ), $post_type, 'side', 'core' );
		}
	},
	10,
	2
);

/**
 * "Dil geçişi" kutusu: aynı içeriğin öteki dildeki düzenleme ekranına tek tıkla geçiş; çevirisi yoksa kopyalayıp açar.
 *
 * @param WP_Post $post Yazı.
 */
function srl_switch_box( $post ) {
	$own = srl_lang_of( 'post', $post->ID );
	echo '<div class="srl-switch">';
	foreach ( srl_languages() as $lang => $language ) {
		$found = $lang === $own ? $post->ID : srl_get( 'post', $post->ID, $lang );
		$name  = esc_html( $language['name'] );
		if ( $lang === $own ) {
			echo '<span class="is-current" aria-current="true"><span class="dashicons dashicons-yes" aria-hidden="true"></span>' . $name . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput -- yukarıda escape edildi.
		} elseif ( $found && current_user_can( 'edit_post', $found ) ) {
			echo '<a href="' . esc_url( srl_edit_url( 'post', $found ) ) . '">' . $name . ( 'publish' !== get_post_status( $found ) ? ' <em>' . esc_html__( 'taslak', 'scriptraf-languages' ) . '</em>' : '' ) . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput
		} elseif ( ! $found && srl_can( 'post', $post->ID ) ) {
			/* translators: %s: dil */
			echo '<a class="is-add" href="' . esc_url( srl_add_url( 'post', $post->ID, $lang ) ) . '" title="' . esc_attr( sprintf( __( 'Bu içeriği kopyalayıp %s çevirisini açar', 'scriptraf-languages' ), $language['name'] ) ) . '"><span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span>' . $name . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput
		}
	}
	echo '</div>';
}

/**
 * Yeni terim formunda dil seçimi.
 */
function srl_term_new_field() {
	echo '<div class="form-field"><label for="srl-lang">' . esc_html__( 'Dil', 'scriptraf-languages' ) . '</label>';
	srl_select( srl_param( 'srl' ) ? srl_param( 'srl' ) : srl_base() );
	echo '</div>';
}

/**
 * Terim düzenleme ekranında dil kutusu.
 *
 * @param WP_Term $term Terim.
 */
function srl_term_box( $term ) {
	echo '<tr class="form-field"><th scope="row">' . esc_html__( 'Diller', 'scriptraf-languages' ) . '</th><td><div class="srl-term">';
	srl_box( 'term', $term->term_id, $term->taxonomy );
	echo '</div></td></tr>';
}

/*
 * ---------------------------------------------------------------------------
 * Kayıt
 * ---------------------------------------------------------------------------
 */

add_action(
	'save_post',
	function ( $id, $post, $update ) {
		if ( ! srl_multi() || wp_is_post_revision( $id ) || wp_is_post_autosave( $id ) || ! in_array( $post->post_type, srl_post_types(), true ) ) {
			return;
		}
		if ( ! $update && ! srl_row( 'post', $id ) ) {
			$lang = ! empty( $GLOBALS['srl_pending'] ) ? $GLOBALS['srl_pending'] : srl_param( 'srl_lang' );
			if ( '' !== $lang && srl_base() !== $lang ) {
				srl_save( 'post', $id, $lang );
			}
		}
		if ( current_user_can( 'edit_post', $id ) ) {
			srl_box_save( 'post', $id );
		}
	},
	5,
	3
);

// Yazı, kendi dilindeki kategorilere bağlı kalır: başka dildeki kategori karşılığıyla değiştirilir (yoksa oluşturulur).
add_action(
	'save_post',
	function ( $id, $post ) {
		if ( ! srl_multi() || ! empty( $GLOBALS['srl_pending'] ) || 'auto-draft' === $post->post_status || wp_is_post_revision( $id ) || ! in_array( $post->post_type, srl_post_types(), true ) ) {
			return;
		}
		$lang = srl_lang_of( 'post', $id );
		foreach ( srl_exists( $lang ) ? array_intersect( get_object_taxonomies( $post->post_type ), srl_taxonomies() ) : array() as $taxonomy ) {
			$terms = wp_get_object_terms( $id, $taxonomy, array( 'fields' => 'ids' ) );
			$terms = is_wp_error( $terms ) ? array() : array_map( 'intval', $terms );
			$right = srl_map_terms( $terms, $taxonomy, $lang );
			if ( array_diff( $terms, $right ) ) {
				wp_set_object_terms( $id, $right, $taxonomy );
			}
		}
	},
	50,
	2
);

add_action(
	'created_term',
	function ( $id, $tt_id, $taxonomy ) {
		if ( ! srl_multi() || ! empty( $GLOBALS['srl_pending'] ) || ! in_array( $taxonomy, srl_taxonomies(), true ) ) {
			return;
		}
		$lang = srl_param( 'srl_lang' ) ? srl_param( 'srl_lang' ) : srl_admin_context();
		if ( '' !== $lang && srl_base() !== $lang ) {
			srl_save( 'term', $id, $lang );
		}
	},
	10,
	3
);
add_action(
	'edited_term',
	function ( $id, $tt_id, $taxonomy ) {
		if ( srl_multi() && in_array( $taxonomy, srl_taxonomies(), true ) && current_user_can( 'edit_term', $id ) ) {
			srl_box_save( 'term', $id );
		}
	},
	10,
	3
);

// "Kopyala" (scriptraf-duplicate): kopya aynı dilde kalır, kaynağın çevirilerine bağlanmaz.
add_action(
	'scriptraf/duplicate/copied',
	function ( $copy_id, $post ) {
		if ( srl_lang_of( 'post', $post->ID ) !== srl_base() ) {
			srl_save( 'post', $copy_id, srl_lang_of( 'post', $post->ID ) );
		}
	},
	10,
	2
);

/*
 * ---------------------------------------------------------------------------
 * Site Ayarları ve formlar
 * ---------------------------------------------------------------------------
 */

/**
 * Düzenlenen ayar sayfasının dili.
 *
 * @return string
 */
function srl_settings_lang() {
	return srl_param( 'srl' ) ? srl_param( 'srl' ) : srl_base();
}

/**
 * Dil sekmeleri.
 *
 * @param string   $active Açık dil.
 * @param string[] $langs  Diller.
 * @param string   $url    Sekme adresi (srl eklenir).
 */
function srl_tabs( $active, $langs, $url ) {
	echo '<nav class="nav-tab-wrapper srl-tabs" aria-label="' . esc_attr__( 'Dil', 'scriptraf-languages' ) . '">';
	foreach ( $langs as $slug ) {
		echo '<a class="nav-tab' . ( $slug === $active ? ' nav-tab-active' : '' ) . '" href="' . esc_url( add_query_arg( 'srl', $slug, $url ) ) . '"' . ( $slug === $active ? ' aria-current="page"' : '' ) . '>' . esc_html( srl_name( $slug ) ) . '</a>';
	}
	echo '</nav>';
}

add_action(
	'scriptraf/builder/settings_head',
	function ( $page ) {
		if ( ! srl_multi() ) {
			return;
		}
		if ( srl_global_page( $page ) ) {
			echo '<p class="description">' . esc_html__( 'Bu ayarlar bütün dillerde ortaktır.', 'scriptraf-languages' ) . '</p>';
			return;
		}
		$lang = srl_settings_lang();
		srl_tabs( $lang, array_keys( srl_languages() ), admin_url( 'admin.php?page=srb-' . $page ) );
		echo '<input type="hidden" name="srl" value="' . esc_attr( $lang ) . '">';
		if ( srl_base() !== $lang && false === get_option( srb_settings_key( $page, true ) ) ) {
			/* translators: 1: düzenlenen dil, 2: ana dil */
			echo '<div class="notice notice-info inline"><p>' . esc_html( sprintf( __( '%1$s ayarları henüz kaydedilmedi. Aşağıda %2$s değerlerinin kopyası var; çevirip kaydettiğinizde %1$s kendi ayarlarını kullanır.', 'scriptraf-languages' ), srl_name( $lang ), srl_name( srl_base() ) ) ) . '</p></div>';
		}
	}
);
add_filter( 'scriptraf/builder/settings_url', fn( $url ) => srl_multi() ? add_query_arg( 'srl', srl_settings_lang(), $url ) : $url );
add_filter( 'scriptraf/builder/settings_initial', fn( $values, $fields ) => srl_multi() ? srl_map_fields( $fields, $values, srl_settings_lang() ) : $values, 10, 2 );

add_action(
	'scriptraf/forms/row',
	function ( $form ) {
		echo srl_multi() ? srl_chips( 'form', $form->id ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput
	}
);
add_action(
	'scriptraf/forms/edit_side',
	function ( $form ) {
		if ( srl_multi() ) {
			echo '<div class="srf-card"><h2 class="srf-card-title">' . esc_html__( 'Diller', 'scriptraf-languages' ) . '</h2>' . srl_chips( 'form', $form->id ) // phpcs:ignore WordPress.Security.EscapeOutput
				. '<p class="srf-hint">' . esc_html__( 'Kısa kod aynı kalır; her dilde o dilin formu görünür.', 'scriptraf-languages' ) . '</p></div>';
		}
	}
);

add_action(
	'admin_enqueue_scripts',
	fn() => wp_enqueue_style( 'scriptraf-languages-admin', plugins_url( 'assets/admin.css', SRL_FILE ), array(), (string) filemtime( SRL_DIR . 'assets/admin.css' ) )
);
