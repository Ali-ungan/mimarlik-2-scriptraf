<?php
/**
 * Panel: alanların düzenleme ekranındaki çizimi. Değerler JS tarafından okunup JSON olarak gönderilir
 * (data-name / data-type / [data-srb-input]); bu yüzden girdilerin name özniteliği yoktur.
 *
 * Şablon içinde (<template>) çizilen alanlara id verilmez; JS kopyalarken atar.
 *
 * @package ScriptRaf_Builder
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Sayfa içinde benzersiz kimlik.
 *
 * @return string
 */
function srb_uid() {
	static $n = 0;

	return 'srb-' . ( ++$n );
}

/**
 * Alan kümesini çizer. Tab alanı varsa sonraki alanlar sekmelere bölünür.
 *
 * @param array $fields   Tanımlar.
 * @param array $values   Saklanan değerler (yeni kayıtta boş).
 * @param bool  $template <template> içinde mi.
 * @param bool  $locked   Salt okunur.
 */
function srb_render_fields( $fields, $values, $template = false, $locked = false ) {
	$groups = array( array( 'tab' => null, 'fields' => array() ) );
	foreach ( $fields as $field ) {
		if ( 'tab' === ( $field['type'] ?? '' ) ) {
			$groups[] = array( 'tab' => $field['label'] ?? '', 'fields' => array() );
		} elseif ( ! empty( $field['name'] ) ) {
			$groups[ count( $groups ) - 1 ]['fields'][] = $field;
		}
	}

	echo '<div class="srb-fields" data-srb-fields>';
	foreach ( $groups[0]['fields'] as $field ) {
		srb_render_field( $field, $values, $template, $locked );
	}
	$tabs = array_slice( $groups, 1 );
	if ( $tabs ) {
		echo '<div class="srb-tabs" role="tablist">';
		foreach ( $tabs as $i => $group ) {
			printf( '<button type="button" class="srb-tab%1$s" role="tab" aria-selected="%2$s" data-srb-tab="%3$d">%4$s</button>', 0 === $i ? ' is-active' : '', 0 === $i ? 'true' : 'false', (int) $i, esc_html( $group['tab'] ) );
		}
		echo '</div>';
		foreach ( $tabs as $i => $group ) {
			echo '<div class="srb-tabpanel" role="tabpanel" data-srb-panel="' . (int) $i . '"' . ( 0 === $i ? '' : ' hidden' ) . '>';
			foreach ( $group['fields'] as $field ) {
				srb_render_field( $field, $values, $template, $locked );
			}
			echo '</div>';
		}
	}
	echo '</div>';
}

/**
 * Tek alan: etiket, girdi, açıklama.
 *
 * @param array $field    Tanım.
 * @param array $values   Kümenin değerleri.
 * @param bool  $template <template> içinde mi.
 * @param bool  $locked   Salt okunur.
 */
function srb_render_field( $field, $values, $template, $locked ) {
	$type     = $field['type'] ?? 'text';
	$has      = array_key_exists( $field['name'], $values );
	$value    = $has ? $values[ $field['name'] ] : ( $field['default'] ?? null );
	$id       = $template ? '' : srb_uid();
	$width    = min( 100, max( 10, (int) ( $field['width'] ?? 100 ) ) ); // Yüzde: 50 + 50 yan yana, 33 + 67, 40 + 60 …
	$label_id = $id ? ' for="' . esc_attr( $id ) . '"' : '';
	$attrs    = array(
		'class'     => 'srb-field srb-field--' . $type,
		'data-name' => $field['name'],
		'data-type' => $type,
		'style'     => '--srb-w:' . $width,
	);
	if ( ! empty( $field['required'] ) ) {
		$attrs['data-required'] = '1';
	}
	if ( ! empty( $field['show_if']['field'] ) ) {
		$attrs['data-show-if'] = wp_json_encode( $field['show_if'] );
	}
	if ( 'repeater' === $type && ! empty( $field['collapsed'] ) ) {
		$attrs['data-collapsed'] = $field['collapsed'];
	}

	echo '<div';
	foreach ( $attrs as $k => $v ) {
		echo ' ' . esc_attr( $k ) . '="' . esc_attr( $v ) . '"';
	}
	echo '>';
	$no_label_for = in_array( $type, array( 'choice', 'image', 'gallery', 'file', 'repeater', 'toggle' ), true ) && ! ( 'choice' === $type && 'select' === ( $field['display'] ?? '' ) );
	printf(
		'<%1$s class="srb-label"%2$s>%3$s%4$s</%1$s>',
		$no_label_for ? 'span' : 'label',
		$no_label_for ? '' : $label_id, // phpcs:ignore WordPress.Security.EscapeOutput -- yukarıda escape edildi.
		esc_html( $field['label'] ?? $field['name'] ),
		! empty( $field['required'] ) ? ' <span class="srb-req" aria-hidden="true">*</span>' : ''
	);

	$disabled = $locked ? ' disabled' : '';
	$id_attr  = $id ? ' id="' . esc_attr( $id ) . '"' : '';

	switch ( $type ) {
		case 'textarea':
			printf( '<textarea class="srb-input" data-srb-input rows="%1$d"%2$s%3$s>%4$s</textarea>', (int) ( $field['rows'] ?? 3 ), $id_attr, $disabled, esc_textarea( (string) $value ) ); // phpcs:ignore WordPress.Security.EscapeOutput
			break;

		case 'code': // İzleme kodu gibi ham HTML. Tam HTML yetkisi olmayan kullanıcıda kayıt wp_kses_post'tan geçer (values.php).
			printf( '<textarea class="srb-input srb-code" data-srb-input rows="%1$d" spellcheck="false"%2$s%3$s>%4$s</textarea>', (int) ( $field['rows'] ?? 5 ), $id_attr, $disabled, esc_textarea( (string) $value ) ); // phpcs:ignore WordPress.Security.EscapeOutput
			break;

		case 'wysiwyg':
			printf( '<textarea class="srb-input" data-srb-input data-srb-wysiwyg="%1$s" rows="8"%2$s%3$s>%4$s</textarea>', esc_attr( $field['toolbar'] ?? 'full' ), $id_attr, $disabled, esc_textarea( (string) $value ) ); // phpcs:ignore WordPress.Security.EscapeOutput
			break;

		case 'number':
			echo '<div class="srb-number">';
			printf( '<input type="number" step="any" class="srb-input" data-srb-input value="%1$s"%2$s%3$s>', esc_attr( (string) $value ), $id_attr, $disabled ); // phpcs:ignore WordPress.Security.EscapeOutput
			if ( ! empty( $field['suffix'] ) ) {
				echo '<span class="srb-suffix">' . esc_html( $field['suffix'] ) . '</span>';
			}
			echo '</div>';
			break;

		case 'date':
			printf( '<input type="date" class="srb-input" data-srb-input value="%1$s"%2$s%3$s>', esc_attr( (string) $value ), $id_attr, $disabled ); // phpcs:ignore WordPress.Security.EscapeOutput
			break;

		case 'choice':
			$choices = (array) ( $field['choices'] ?? array() );
			$current = array_key_exists( (string) $value, $choices ) ? (string) $value : (string) ( $field['default'] ?? array_key_first( $choices ) );
			if ( 'select' === ( $field['display'] ?? '' ) || count( $choices ) > 3 ) {
				printf( '<select class="srb-input" data-srb-input%1$s%2$s>', $id_attr, $disabled ); // phpcs:ignore WordPress.Security.EscapeOutput
				foreach ( $choices as $k => $label ) {
					printf( '<option value="%1$s"%2$s>%3$s</option>', esc_attr( $k ), selected( $current, (string) $k, false ), esc_html( $label ) );
				}
				echo '</select>';
			} else {
				$group = $id ? $id : '__NAME__';
				echo '<div class="srb-segment" role="radiogroup" data-srb-input>';
				foreach ( $choices as $k => $label ) {
					printf( '<label><input type="radio" name="%1$s" value="%2$s"%3$s%4$s><span>%5$s</span></label>', esc_attr( $group ), esc_attr( $k ), checked( $current, (string) $k, false ), $disabled, esc_html( $label ) ); // phpcs:ignore WordPress.Security.EscapeOutput
				}
				echo '</div>';
			}
			break;

		case 'toggle':
			printf( '<label class="srb-toggle"><input type="checkbox" data-srb-input%1$s%2$s><span aria-hidden="true"></span><span class="screen-reader-text">%3$s</span></label>', checked( (bool) $value, true, false ), $disabled, esc_html( $field['label'] ?? '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput
			break;

		case 'image':
		case 'file':
		case 'gallery':
			srb_render_media( $field, $value, $locked );
			break;

		case 'post':
		case 'term':
			srb_render_lookup( $field, $value, $id, $locked );
			break;

		case 'repeater':
			srb_render_repeater( $field, is_array( $value ) ? $value : array(), $template, $locked );
			break;

		case 'url':
			if ( false !== ( $field['search'] ?? true ) ) { // "search": false → yalnız elle adres (sosyal medya gibi).
				srb_render_lookup( $field, $value, $id, $locked );
				break;
			}
			// Aramasız bağlantı düz girdi olarak çizilir.
		default: // text, url, email
			$icons = array(
				'url'   => 'admin-site-alt3',
				'email' => 'email',
			);
			$hint  = $field['placeholder'] ?? ( 'url' === $type ? __( 'Sayfa ya da adres', 'scriptraf-builder' ) : ( 'email' === $type ? 'ornek@site.com' : '' ) );
			if ( isset( $icons[ $type ] ) ) {
				echo '<div class="srb-affix"><span class="dashicons dashicons-' . esc_attr( $icons[ $type ] ) . '" aria-hidden="true"></span>';
			}
			printf(
				'<input type="%1$s" class="srb-input" data-srb-input value="%2$s"%3$s%4$s%5$s%6$s>',
				esc_attr( isset( $icons[ $type ] ) ? $type : 'text' ),
				esc_attr( (string) $value ),
				$id_attr, // phpcs:ignore WordPress.Security.EscapeOutput
				'' !== $hint ? ' placeholder="' . esc_attr( $hint ) . '"' : '', // phpcs:ignore WordPress.Security.EscapeOutput
				isset( $field['maxlength'] ) ? ' maxlength="' . (int) $field['maxlength'] . '"' : '', // phpcs:ignore WordPress.Security.EscapeOutput
				$disabled // phpcs:ignore WordPress.Security.EscapeOutput
			);
			echo isset( $icons[ $type ] ) ? '</div>' : '';
	}

	if ( ! empty( $field['instructions'] ) ) {
		echo '<p class="srb-help">' . esc_html( $field['instructions'] ) . '</p>';
	}
	echo '</div>';
}

/**
 * Aramalı seçici: bağlantı (sayfa, proje, yazı, kategori… ya da elle adres), yazı ya da terim.
 * Seçenekler yazdıkça srb_lookup isteğiyle gelir; seçilenler kart olarak durur, çoklu seçimde sürüklenerek sıralanır.
 *
 * @param array  $field  Tanım.
 * @param mixed  $value  Saklanan değer.
 * @param string $id     Arama kutusunun kimliği ('' ise şablon).
 * @param bool   $locked Salt okunur.
 */
function srb_render_lookup( $field, $value, $id, $locked ) {
	$type  = $field['type'];
	$typed = '';
	if ( 'url' === $type ) {
		$item   = srb_lookup_item( srb_link_ref( trim( (string) $value ) ), true );
		$chosen = $item ? array( $item ) : array();
		$typed  = $item ? '' : (string) $value;
		$query  = array();
		$hint   = __( 'Sayfa, proje, yazı arayın ya da adres yapıştırın', 'scriptraf-builder' );
	} else {
		$ids    = array_filter( array_map( 'absint', (array) $value ) );
		$chosen = array_filter( array_map( fn( $v ) => srb_lookup_item( $type . ':' . $v, false ), $ids ) );
		$query  = 'term' === $type ? array( 'taxonomy' => $field['taxonomy'] ?? 'category' ) : array( 'post_type' => (array) ( $field['post_type'] ?? 'page' ) );
		$hint   = __( 'Arayın ya da listeden seçin', 'scriptraf-builder' );
	}
	printf(
		'<div class="srb-lookup" data-srb-input data-srb-lookup="%1$s" data-query="%2$s"%3$s%4$s><ul class="srb-lookup__chosen">',
		esc_attr( $type ),
		esc_attr( wp_json_encode( (object) $query ) ),
		'url' !== $type && ! empty( $field['multiple'] ) ? ' data-multiple' : '',
		$locked ? ' data-locked' : ''
	);
	foreach ( $chosen as $item ) {
		srb_lookup_chip( $item, $locked );
	}
	echo '</ul><div class="srb-affix"><span class="dashicons dashicons-search" aria-hidden="true"></span>';
	printf(
		'<input type="text" class="srb-input srb-lookup__search" role="combobox" aria-autocomplete="list" aria-expanded="false" autocomplete="off" value="%1$s" placeholder="%2$s"%3$s%4$s>',
		esc_attr( $typed ),
		esc_attr( $hint ),
		$id ? ' id="' . esc_attr( $id ) . '"' : '', // phpcs:ignore WordPress.Security.EscapeOutput
		$locked ? ' disabled' : ''
	);
	echo '</div></div>';
}

/**
 * Seçilmiş öğe kartı. admin.js aynı yapıyı lookupChip ile kurar.
 *
 * @param array $item   srb_lookup_item.
 * @param bool  $locked Salt okunur.
 */
function srb_lookup_chip( $item, $locked ) {
	printf(
		'<li class="srb-lookup__item" data-value="%1$s"><span class="srb-lookup__title">%2$s</span><span class="srb-lookup__kind">%3$s</span>%4$s%5$s</li>',
		esc_attr( $item['value'] ),
		esc_html( $item['title'] ),
		esc_html( $item['kind'] ),
		$item['url'] ? '<a class="srb-lookup__url" href="' . esc_url( $item['url'] ) . '" target="_blank" rel="noopener">' . esc_html( $item['url'] ) . '</a>' : '', // phpcs:ignore WordPress.Security.EscapeOutput
		$locked ? '' : '<button type="button" class="srb-lookup__remove" data-srb-lookup-remove aria-label="' . esc_attr( sprintf( /* translators: %s: öğe adı */ __( 'Kaldır: %s', 'scriptraf-builder' ), $item['title'] ) ) . '"><span class="dashicons dashicons-no-alt" aria-hidden="true"></span></button>' // phpcs:ignore WordPress.Security.EscapeOutput
	);
}

/**
 * Seçimin kartta görünen bilgisi. Silinmiş ya da çöpteki içerik null döner.
 *
 * @param string $ref  "post:12", "term:5", "archive:proje".
 * @param bool   $link Bağlantı alanı mı (değer ref) yoksa yazı/terim alanı mı (değer kimlik).
 * @return array|null {value, title, kind, url}
 */
function srb_lookup_item( $ref, $link ) {
	if ( ! srb_is_link_ref( $ref ) ) {
		return null;
	}
	list( $kind, $key ) = explode( ':', $ref, 2 );
	if ( 'post' === $kind ) {
		$post = get_post( (int) $key );
		$type = $post ? get_post_type_object( $post->post_type ) : null;
		if ( ! $type || 'trash' === $post->post_status ) {
			return null;
		}
		$status = 'publish' === $post->post_status ? '' : ' · ' . get_post_status_object( $post->post_status )->label;
		$title  = html_entity_decode( get_the_title( $post ), ENT_QUOTES, 'UTF-8' ); // Başlık filtresi ’ gibi işaretleri &#8217; yapar.
		$item   = array(
			'title' => '' !== $title ? $title : __( '(adsız)', 'scriptraf-builder' ),
			'kind'  => $type->labels->singular_name . $status,
			'url'   => (string) get_permalink( $post ),
		);
	} elseif ( 'term' === $kind ) {
		$term = get_term( (int) $key );
		$tax  = $term && ! is_wp_error( $term ) ? get_taxonomy( $term->taxonomy ) : null;
		if ( ! $tax ) {
			return null;
		}
		$url  = get_term_link( $term );
		$item = array(
			'title' => html_entity_decode( $term->name, ENT_QUOTES, 'UTF-8' ),
			'kind'  => $tax->labels->singular_name,
			'url'   => is_wp_error( $url ) ? '' : $url,
		);
	} else {
		$type = get_post_type_object( $key );
		if ( ! $type || ! $type->has_archive ) {
			return null;
		}
		$item = array(
			'title' => $type->labels->name,
			'kind'  => __( 'Liste sayfası', 'scriptraf-builder' ),
			'url'   => (string) get_post_type_archive_link( $key ),
		);
	}

	return array( 'value' => $link ? $ref : $key ) + $item;
}

/**
 * Seçicinin önerileri, türe göre gruplu. Arama yalnız başlıkta yapılır.
 *
 * ponytail: grup başına ilk 8 (bağlantı) / 50 (yazı, terim) kayıt; daha fazlası aranarak bulunur, sayfalama yok.
 *
 * @param string $mode  url | post | term.
 * @param string $q     Arama.
 * @param array  $query post_type / taxonomy.
 * @return array [{label, items}]
 */
function srb_lookup( $mode, $q, $query ) {
	$groups = array();
	if ( 'term' === $mode ) {
		$tax      = (string) ( $query['taxonomy'] ?? '' );
		$groups[] = srb_lookup_terms( taxonomy_exists( $tax ) ? $tax : 'category', $q, 50, false );
	} elseif ( 'post' === $mode ) {
		foreach ( array_filter( array_map( 'strval', (array) ( $query['post_type'] ?? 'page' ) ), 'post_type_exists' ) as $type ) {
			$groups[] = srb_lookup_posts( $type, $q, 50, false );
		}
	} else {
		$per = '' === $q ? 8 : 20;
		// Önce sayfalar, sonra sitenin kendi türleri (proje…), en sonda yazılar.
		$types = array_diff( get_post_types( array( 'public' => true ) ), array( 'attachment', 'page', 'post' ) );
		foreach ( array_merge( array( 'page' ), $types, array( 'post' ) ) as $type ) {
			if ( post_type_exists( $type ) ) {
				$groups[] = srb_lookup_posts( $type, $q, $per, true );
			}
		}
		foreach ( get_taxonomies( array( 'public' => true, 'show_ui' => true ) ) as $tax ) {
			if ( 'post_format' !== $tax ) {
				$groups[] = srb_lookup_terms( $tax, $q, $per, true );
			}
		}
	}

	return array_values( array_filter( $groups, fn( $g ) => $g['items'] ) );
}

/**
 * Bir yazı türünün önerileri. Bağlantıda yalnız yayındakiler; liste sayfası (arşiv) varsa başa eklenir.
 *
 * @param string $type Yazı türü.
 * @param string $q    Arama.
 * @param int    $n    En fazla.
 * @param bool   $link Bağlantı alanı için mi.
 * @return array {label, items}
 */
function srb_lookup_posts( $type, $q, $n, $link ) {
	$obj   = get_post_type_object( $type );
	$items = array();
	if ( $link && $obj->has_archive && ( '' === $q || false !== mb_stripos( $obj->labels->name, $q ) ) ) {
		$items[] = srb_lookup_item( 'archive:' . $type, true );
	}
	$posts = get_posts(
		array(
			'post_type'        => $type,
			'post_status'      => $link || ! current_user_can( 'edit_others_posts' ) ? 'publish' : array( 'publish', 'future', 'draft', 'pending', 'private' ),
			'numberposts'      => $n,
			's'                => $q,
			'search_columns'   => array( 'post_title' ),
			'orderby'          => '' !== $q ? 'relevance' : ( $obj->hierarchical ? 'menu_order title' : 'date' ),
			'order'            => $obj->hierarchical && '' === $q ? 'ASC' : 'DESC',
			'suppress_filters' => false, // scriptraf-languages düzenlenen dilin içeriğini getirsin.
		)
	);
	foreach ( $posts as $post ) {
		$items[] = srb_lookup_item( 'post:' . $post->ID, $link );
	}

	return array(
		'label' => $obj->labels->name,
		'items' => array_values( array_filter( $items ) ),
	);
}

/**
 * Bir taksonominin önerileri.
 *
 * @param string $tax  Taksonomi.
 * @param string $q    Arama.
 * @param int    $n    En fazla.
 * @param bool   $link Bağlantı alanı için mi.
 * @return array {label, items}
 */
function srb_lookup_terms( $tax, $q, $n, $link ) {
	$terms = get_terms(
		array(
			'taxonomy'   => $tax,
			'hide_empty' => false,
			'number'     => $n,
			'name__like' => $q,
		)
	);

	return array(
		'label' => get_taxonomy( $tax )->labels->name,
		'items' => is_array( $terms ) ? array_values( array_filter( array_map( fn( $t ) => srb_lookup_item( 'term:' . $t->term_id, $link ), $terms ) ) ) : array(),
	);
}

/**
 * Görsel / galeri / dosya seçici.
 *
 * @param array $field  Tanım.
 * @param mixed $value  Kimlik ya da kimlik listesi.
 * @param bool  $locked Salt okunur.
 */
function srb_render_media( $field, $value, $locked ) {
	$type  = $field['type'];
	$ids   = array_values( array_filter( array_map( 'absint', (array) $value ) ) );
	$mimes = array();
	foreach ( srb_mimes( $field ) as $ext ) {
		$mimes[] = wp_check_filetype( 'a.' . $ext )['type'];
	}
	$item = function ( $id ) use ( $type ) {
		$thumb = wp_attachment_is_image( $id ) || 'image/svg+xml' === get_post_mime_type( $id ) ? wp_get_attachment_image_url( $id, 'thumbnail' ) : '';
		$thumb = $thumb ? $thumb : ( 'image/svg+xml' === get_post_mime_type( $id ) ? wp_get_attachment_url( $id ) : '' );
		return '<li class="srb-media__item" data-id="' . (int) $id . '">'
			. ( $thumb ? '<img src="' . esc_url( $thumb ) . '" alt="">' : '<span class="srb-media__file dashicons dashicons-media-default" aria-hidden="true"></span>' )
			. ( 'image' !== $type || ! $thumb ? '<span class="srb-media__name">' . esc_html( get_the_title( $id ) ) . '</span>' : '' )
			. '<button type="button" class="srb-media__remove" data-srb-media-remove aria-label="' . esc_attr__( 'Kaldır', 'scriptraf-builder' ) . '">×</button></li>';
	};
	printf(
		'<div class="srb-media srb-media--%1$s" data-srb-input data-srb-media="%1$s" data-mimes="%2$s" data-exts="%3$s">',
		esc_attr( $type ),
		esc_attr( implode( ',', array_filter( $mimes ) ) ),
		esc_attr( implode( ', ', srb_mimes( $field ) ) )
	);
	echo '<ul class="srb-media__list">';
	foreach ( $ids as $id ) {
		if ( get_post( $id ) ) {
			echo $item( $id ); // phpcs:ignore WordPress.Security.EscapeOutput -- yukarıda escape edildi.
		}
	}
	echo '</ul>';
	if ( ! $locked ) {
		$labels = array(
			'image'   => __( 'Görsel seç', 'scriptraf-builder' ),
			'gallery' => __( 'Görsel ekle', 'scriptraf-builder' ),
			'file'    => __( 'Dosya seç', 'scriptraf-builder' ),
		);
		echo '<button type="button" class="button" data-srb-media-pick><span class="srb-media__pick">' . esc_html( $labels[ $type ] ) . '</span><span class="srb-media__change">' . esc_html( 'gallery' === $type ? $labels[ $type ] : __( 'Değiştir', 'scriptraf-builder' ) ) . '</span></button>';
	}
	echo '</div>';
}

/**
 * Bağlantı alanlarının önerdiği sayfalar (tarayıcının yerleşik öneri listesi). Ekranda bir kez basılır.
 */
function srb_page_suggestions() {
	echo '<datalist id="srb-pages"><option value="/">' . esc_html__( 'Anasayfa', 'scriptraf-builder' ) . '</option>';
	$pages = get_posts(
		array(
			'post_type'   => array_values( array_diff( get_post_types( array( 'public' => true ) ), array( 'attachment' ) ) ),
			'numberposts' => 300,
			'orderby'     => 'type title',
			'order'       => 'ASC',
		)
	);
	foreach ( $pages as $page ) {
		$path = wp_make_link_relative( get_permalink( $page ) );
		if ( '/' !== $path ) {
			echo '<option value="' . esc_attr( $path ) . '">' . esc_html( get_the_title( $page ) ) . '</option>';
		}
	}
	echo '</datalist>';
}

/**
 * Tekrarlayıcı: satırlar + yeni satır şablonu. Kısa satırlar tek kutuda alt alta girdidir (srb_is_inline).
 *
 * @param array $field    Tanım.
 * @param array $rows     Satır değerleri.
 * @param bool  $template <template> içinde mi.
 * @param bool  $locked   Salt okunur.
 */
function srb_render_repeater( $field, $rows, $template, $locked ) {
	$inline = srb_is_inline( $field );
	$rows   = array_values( $rows );
	printf( '<div class="srb-repeater%1$s" data-srb-input data-min="%2$d" data-max="%3$d">', $inline ? ' srb-row srb-row--lines' . ( 1 === count( $field['fields'] ) ? ' srb-row--single' : '' ) : '', (int) ( $field['min'] ?? 0 ), (int) ( $field['max'] ?? 0 ) );
	echo '<div class="srb-rows" data-srb-rows>';
	foreach ( $rows as $row ) {
		srb_render_row( $field, is_array( $row ) ? $row : array(), $template, $locked, $inline, count( $rows ) > 1 );
	}
	if ( $inline && ! $rows && ! $locked ) {
		srb_render_row( $field, array(), $template, false, true ); // Boş liste yazmaya hazır tek satırla açılır; boş kalan satır kaydedilmez.
	}
	echo '</div>';
	if ( ! $locked ) {
		echo '<template data-srb-row-template>';
		srb_render_row( $field, array(), true, false, $inline );
		echo '</template>';
		echo '<div class="srb-repeater__foot"><button type="button" class="button srb-add-row" data-srb-add-row><span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span>' . esc_html( $field['button'] ?? __( 'Satır ekle', 'scriptraf-builder' ) ) . '</button>';
		if ( ! empty( $field['max'] ) ) {
			/* translators: %d: en çok satır sayısı */
			echo '<span class="srb-help" data-srb-limit hidden>' . esc_html( sprintf( __( 'En fazla %d tane eklenebilir.', 'scriptraf-builder' ), (int) $field['max'] ) ) . '</span>';
		}
		echo '</div>';
	}
	echo '</div>';
}

/**
 * Tekrarlayıcı satırı.
 *
 * @param array $field     Tanım.
 * @param array $row       Değerler.
 * @param bool  $template  <template> içinde mi.
 * @param bool  $locked    Salt okunur.
 * @param bool  $inline    Tek çizgilik satır.
 * @param bool  $collapsed Kapalı başlasın.
 */
function srb_render_row( $field, $row, $template, $locked, $inline = false, $collapsed = false ) {
	$handle = $locked ? '' : '<span class="srb-handle dashicons dashicons-menu" title="' . esc_attr__( 'Sıralamak için sürükleyin', 'scriptraf-builder' ) . '" aria-hidden="true"></span>';
	$remove = $locked ? '' : '<button type="button" class="srb-icon" data-srb-row-remove title="' . esc_attr__( 'Sil', 'scriptraf-builder' ) . '" aria-label="' . esc_attr__( 'Sil', 'scriptraf-builder' ) . '"><span class="dashicons dashicons-' . ( $inline ? 'no-alt' : 'trash' ) . '" aria-hidden="true"></span></button>';
	// phpcs:disable WordPress.Security.EscapeOutput -- yukarıda escape edildi.
	if ( $inline ) {
		echo '<div class="srb-line" data-srb-row>' . $handle;
		srb_render_fields( $field['fields'] ?? array(), $row, $template, $locked );
		echo $remove . '</div>';
		return;
	}
	echo '<div class="srb-row' . ( $collapsed ? ' is-collapsed' : '' ) . '" data-srb-row><div class="srb-row__bar">' . $handle;
	echo '<button type="button" class="srb-row__toggle" data-srb-row-toggle aria-expanded="' . ( $collapsed ? 'false' : 'true' ) . '"><span class="srb-row__summary" data-srb-summary></span><span class="srb-chevron dashicons dashicons-arrow-down-alt2" aria-hidden="true"></span></button>';
	echo $remove . '</div>';
	// phpcs:enable
	srb_render_fields( $field['fields'] ?? array(), $row, $template, $locked );
	echo '</div>';
}

/**
 * Sayfa düzenleyicisindeki modül kartı.
 *
 * @param array $def      Modül tanımı.
 * @param array $entry    Kayıt: id, hidden, data (yeni modülde boş).
 * @param bool  $template <template> içinde mi.
 * @param bool  $locked   Salt okunur.
 */
function srb_render_module_card( $def, $entry, $template = false, $locked = false ) {
	$hidden = ! empty( $entry['hidden'] );
	printf(
		'<div class="srb-module%1$s%2$s" data-srb-module="%3$s" data-id="%4$s"%5$s%6$s>',
		$hidden ? ' is-hidden' : '',
		'',
		esc_attr( $def['name'] ),
		esc_attr( $entry['id'] ?? '' ),
		$hidden ? ' data-hidden="1"' : '',
		// Tanımı temadan kalkmış modülün verisi olduğu gibi korunur.
		! empty( $entry['missing'] ) ? ' data-raw="' . esc_attr( wp_json_encode( $entry['data'] ?? array() ) ) . '"' : ''
	);
	echo '<div class="srb-module__bar">';
	if ( ! $locked ) {
		echo '<span class="srb-handle dashicons dashicons-move" aria-hidden="true"></span>';
	}
	printf(
		'<button type="button" class="srb-module__toggle" data-srb-toggle aria-expanded="false"><span class="srb-module__label">%1$s</span><span class="srb-module__summary" data-srb-summary></span><span class="srb-pill">%2$s</span><span class="srb-module__edit" title="%3$s"><span class="dashicons dashicons-edit" aria-hidden="true"></span></span></button>',
		esc_html( $def['label'] ?? $def['name'] ),
		esc_html__( 'Sitede gizli', 'scriptraf-builder' ),
		esc_attr__( 'Düzenle', 'scriptraf-builder' )
	);
	if ( ! $locked ) {
		// İşlemler simge değil, yazılı menü: anlamı tahmin edilmesin.
		$tools = array(
			'up'        => array( 'arrow-up-alt', __( 'Yukarı taşı', 'scriptraf-builder' ) ),
			'down'      => array( 'arrow-down-alt', __( 'Aşağı taşı', 'scriptraf-builder' ) ),
			'duplicate' => array( 'admin-page', __( 'Kopyasını ekle', 'scriptraf-builder' ) ),
			'hide'      => array( 'hidden', __( 'Sitede gizle', 'scriptraf-builder' ) ),
			'remove'    => array( 'trash', __( 'Sil', 'scriptraf-builder' ) ),
		);
		echo '<details class="srb-menu"><summary class="srb-icon" title="' . esc_attr__( 'İşlemler', 'scriptraf-builder' ) . '" aria-label="' . esc_attr__( 'İşlemler', 'scriptraf-builder' ) . '"><span class="dashicons dashicons-ellipsis" aria-hidden="true"></span></summary><div class="srb-menu__list">';
		foreach ( $tools as $action => list( $icon, $label ) ) {
			printf(
				'<button type="button" data-srb-%1$s><span class="dashicons dashicons-%2$s" aria-hidden="true"></span><span class="srb-menu__text">%3$s</span>%4$s</button>',
				esc_attr( $action ),
				esc_attr( $icon ),
				esc_html( $label ),
				'hide' === $action ? '<span class="srb-menu__alt">' . esc_html__( 'Sitede göster', 'scriptraf-builder' ) . '</span>' : '' // phpcs:ignore WordPress.Security.EscapeOutput
			);
		}
		echo '</div></details>';
	}
	printf( '<button type="button" class="srb-icon srb-module__close" data-srb-close aria-label="%s"><span class="dashicons dashicons-no-alt" aria-hidden="true"></span></button>', esc_attr__( 'Kapat', 'scriptraf-builder' ) );
	echo '</div><div class="srb-module__body">';
	if ( ! empty( $entry['missing'] ) ) {
		echo '<p class="srb-help">' . esc_html__( 'Bu modül temada artık yok, sayfada görünmez. Silmediğiniz sürece verisi korunur.', 'scriptraf-builder' ) . '</p>';
	} else {
		srb_render_fields( $def['fields'], (array) ( $entry['data'] ?? array() ), $template, $locked );
	}
	// Pencere kapanınca yazılanlar kartta kalır; kayıt sayfanın Güncelle düğmesiyle olur.
	printf(
		'</div><div class="srb-module__foot"><span>%1$s</span><button type="button" class="button button-primary" data-srb-close>%2$s</button></div></div>',
		esc_html__( 'Değişiklikler sayfayı güncellediğinizde yayına girer.', 'scriptraf-builder' ),
		esc_html__( 'Tamam', 'scriptraf-builder' )
	);
}
