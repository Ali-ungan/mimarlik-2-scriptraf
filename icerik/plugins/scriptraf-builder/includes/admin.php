<?php
/**
 * Panel: sayfa modül düzenleyicisi, Site Ayarları sayfaları, yazı türü ve terim alanları; kayıt işlemleri.
 * Her düzenleme ekranı değerleri tek gizli JSON alanıyla gönderir; sunucu tanıma göre temizler.
 *
 * @package ScriptRaf_Builder
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Tema ya da eklenti klasöründeki dosyanın adresi.
 *
 * @param string $path Mutlak yol.
 * @return string
 */
function srb_path_url( $path ) {
	$path = wp_normalize_path( $path );
	$base = wp_normalize_path( WP_CONTENT_DIR );

	return 0 === strpos( $path, $base ) ? content_url( substr( $path, strlen( $base ) ) ) : '';
}

/**
 * Düzenleyici asset'leri.
 */
function srb_enqueue() {
	$ver = (string) max( filemtime( SRB_DIR . 'assets/admin.js' ), filemtime( SRB_DIR . 'assets/admin.css' ) );
	wp_enqueue_media();
	wp_enqueue_editor();
	wp_enqueue_style( 'srb-admin', plugins_url( 'assets/admin.css', SRB_FILE ), array(), $ver );
	wp_enqueue_script( 'srb-admin', plugins_url( 'assets/admin.js', SRB_FILE ), array( 'jquery', 'jquery-ui-sortable', 'wp-util' ), $ver, true );
	/**
	 * Zengin metin alanının TinyMCE ayarları (araç çubuğu, eklentiler). scriptraf-editor doldurur; boşsa sade çubuk kullanılır.
	 *
	 * @param array $settings Ayarlar.
	 */
	wp_localize_script( 'srb-admin', 'srbEditor', (array) apply_filters( 'scriptraf/builder/editor_settings', array() ) );
	wp_localize_script(
		'srb-admin',
		'srbI18n',
		array(
			'confirmRemove' => __( 'Bu modül silinsin mi? Sayfayı güncelleyene kadar sitede kalır; vazgeçerseniz sayfayı kaydetmeden yenileyin.', 'scriptraf-builder' ),
			'confirmRow'    => __( 'Bu satır silinsin mi?', 'scriptraf-builder' ),
			'required'      => __( 'Bu alanı doldurun.', 'scriptraf-builder' ),
			'badUrl'        => __( 'Geçerli bir adres yazın. Örnek: https://site.com ya da listeden bir sayfa seçin.', 'scriptraf-builder' ),
			'badEmail'      => __( 'Geçerli bir e-posta yazın. Örnek: ornek@site.com', 'scriptraf-builder' ),
			'emptyRow'      => __( 'Yeni satır', 'scriptraf-builder' ),
			'editorCss'     => (string) apply_filters( 'mce_css', '' ), // Yazı editörüyle aynı içerik stili.
			'pick'          => __( 'Seç', 'scriptraf-builder' ),
			'remove'        => __( 'Kaldır', 'scriptraf-builder' ),
			'invalidType'   => __( 'Bu alana yalnız şu dosya türleri eklenebilir: %s', 'scriptraf-builder' ),
			'lookupNonce'   => wp_create_nonce( 'srb_lookup' ),
			'loading'       => __( 'Yükleniyor…', 'scriptraf-builder' ),
			'noMatch'       => __( 'Eşleşen bir şey yok. Başka bir kelime deneyin.', 'scriptraf-builder' ),
			'noItems'       => __( 'Henüz seçilecek bir şey yok.', 'scriptraf-builder' ),
			'typedAddress'  => __( 'Yazdığınız adres', 'scriptraf-builder' ),
			'removeItem'    => __( 'Kaldır: %s', 'scriptraf-builder' ),
		)
	);
}

// Aramalı seçicinin önerileri (fields.php: srb_lookup).
add_action(
	'wp_ajax_srb_lookup',
	function () {
		check_ajax_referer( 'srb_lookup' );
		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_send_json_error( null, 403 );
		}
		$query = json_decode( wp_unslash( (string) ( $_GET['query'] ?? '' ) ), true );
		wp_send_json_success(
			srb_lookup(
				sanitize_key( wp_unslash( $_GET['mode'] ?? 'url' ) ),
				sanitize_text_field( wp_unslash( $_GET['q'] ?? '' ) ),
				is_array( $query ) ? $query : array()
			)
		);
	}
);

/*
 * ---------------------------------------------------------------------------
 * Sayfa modülleri
 * ---------------------------------------------------------------------------
 */

add_action(
	'add_meta_boxes',
	function ( $post_type, $post ) {
		if ( ! $post instanceof WP_Post ) {
			return;
		}
		foreach ( srb_groups_for_post( $post ) as $group ) {
			add_meta_box( 'srb-group-' . $group['name'], $group['label'] ?? $group['name'], 'srb_group_box', $post_type, $group['position'] ?? 'normal', $group['priority'] ?? 'high', array( 'group' => $group ) );
		}
		if ( in_array( $post_type, (array) srb_config()['post_types'], true ) && srb_modules_defs() ) {
			add_meta_box( 'srb-modules', __( 'Sayfa modülleri', 'scriptraf-builder' ), 'srb_modules_box', $post_type, 'normal', 'default' );
		}
	},
	10,
	2
);

add_action(
	'admin_enqueue_scripts',
	function ( $hook ) {
		$screen = get_current_screen();
		$post   = in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ? get_post() : null;
		if (
			( $post && ( in_array( $post->post_type, (array) srb_config()['post_types'], true ) || srb_groups_for_post( $post ) ) )
			|| ( isset( $_GET['page'] ) && 0 === strpos( sanitize_key( wp_unslash( $_GET['page'] ) ), 'srb-' ) ) // phpcs:ignore WordPress.Security.NonceVerification
			|| ( $screen && in_array( $screen->base, array( 'edit-tags', 'term' ), true ) && srb_groups_for_taxonomy( $screen->taxonomy ) )
		) {
			srb_enqueue();
		}
	}
);

/**
 * Düz içerik editörü gizlensin mi. Modüllü sayfada editör içeriği sitede görünmez; ekranda durması kafa karıştırır.
 * Modülsüz sayfada yazılmış metin varsa editör açık kalır (sitede o metin görünür).
 *
 * @param WP_Post $post Yazı.
 * @return bool
 */
function srb_hides_editor( $post ) {
	if ( ! in_array( $post->post_type, (array) srb_config()['post_types'], true ) || ! srb_modules_defs() ) {
		return false;
	}

	return srb_stored_modules( $post->ID ) || ( ! srb_locked() && '' === trim( $post->post_content ) );
}

add_filter(
	'admin_body_class',
	function ( $classes ) {
		$post = in_array( $GLOBALS['pagenow'] ?? '', array( 'post.php', 'post-new.php' ), true ) ? get_post() : null;

		return $post && srb_hides_editor( $post ) ? $classes . ' srb-no-editor ' : $classes;
	}
);

add_action(
	'admin_footer',
	function () {
		if ( wp_script_is( 'srb-admin', 'enqueued' ) ) {
			srb_page_suggestions();
		}
	}
);

/**
 * Modül düzenleyicisi kutusu.
 *
 * @param WP_Post $post Yazı.
 */
function srb_modules_box( $post ) {
	$defs    = srb_modules_defs();
	$locked  = srb_locked();
	$entries = srb_stored_modules( $post->ID );

	wp_nonce_field( 'srb_modules_' . $post->ID, 'srb_modules_nonce' );
	if ( $locked ) {
		echo '<div class="notice notice-warning inline srb-locked"><p><strong>' . esc_html__( 'Tema lisansı etkin değil.', 'scriptraf-builder' ) . '</strong> '
			. esc_html__( 'Sayfa sitede görünmeye devam eder; modüller lisans etkinleştirilene kadar düzenlenemez.', 'scriptraf-builder' ) . '</p></div>';
	} else {
		echo '<input type="hidden" name="srb_modules" value="" data-srb-modules-input>';
	}

	echo '<div class="srb-builder' . ( $locked ? ' is-locked' : '' ) . '" data-srb-builder>';
	$empty = $locked ? __( 'Bu sayfada modül yok.', 'scriptraf-builder' ) : __( 'Bu sayfa henüz boş. Hazır modüllerden ekleyerek sayfanızı oluşturun.', 'scriptraf-builder' );
	echo '<div class="srb-empty" data-srb-empty' . ( $entries ? ' hidden' : '' ) . '><span class="dashicons dashicons-layout" aria-hidden="true"></span><p class="srb-plain">' . esc_html( $empty ) . '</p>'
		. '<p class="srb-has-text">' . esc_html__( 'Bu sayfada yukarıdaki yazı görünür. Modül eklerseniz sitede yazının yerini modüller alır.', 'scriptraf-builder' ) . '</p>'
		. ( $locked ? '' : '<p class="srb-plain">' . esc_html__( 'Yalnız yazıdan oluşan bir sayfa mı (ör. gizlilik politikası)?', 'scriptraf-builder' ) . ' <button type="button" class="button-link" data-srb-plain>' . esc_html__( 'Düz metin yaz', 'scriptraf-builder' ) . '</button></p>' ) . '</div>';
	echo '<div class="srb-modules" data-srb-modules>';
	foreach ( $entries as $entry ) {
		if ( isset( $defs[ $entry['module'] ] ) ) {
			srb_render_module_card( $defs[ $entry['module'] ], $entry, false, $locked );
		} else {
			srb_render_module_card(
				array(
					'name'   => $entry['module'],
					'label'  => $entry['module'],
					'fields' => array(),
				),
				$entry + array( 'missing' => true ),
				false,
				$locked
			);
		}
	}
	echo '</div>';

	if ( ! $locked ) {
		echo '<button type="button" class="button button-primary button-large srb-add" data-srb-open-picker><span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span> ' . esc_html__( 'Modül ekle', 'scriptraf-builder' ) . '</button>';
		srb_module_picker( $defs );
		foreach ( $defs as $def ) {
			echo '<template data-srb-module-template="' . esc_attr( $def['name'] ) . '">';
			srb_render_module_card( $def, array(), true );
			echo '</template>';
		}
	}
	echo '</div>';
}

/**
 * Modül seçim penceresi: küçük resimli büyük kartlar, kategori sekmeleri ve arama.
 * Sekme sırası scriptraf/builder/module_categories filtresiyle verilir (verilmeyen kategoriler sona). Düzenlenen sayfanın
 * kısa adına (anasayfada "Anasayfa") uyan sekme pencere açılınca seçili gelir.
 *
 * @param array $defs Modül tanımları.
 */
function srb_module_picker( $defs ) {
	$found      = array_values( array_unique( array_filter( array_map( fn( $d ) => $d['category'] ?? '', $defs ) ) ) );
	$order      = array_values( array_intersect( (array) apply_filters( 'scriptraf/builder/module_categories', array() ), $found ) );
	$categories = array_merge( $order, array_diff( $found, $order ) );
	$post       = get_post();
	$current    = '';
	if ( $post ) {
		$slug = (int) get_option( 'page_on_front' ) === $post->ID ? 'anasayfa' : $post->post_name;
		foreach ( $categories as $cat ) {
			if ( '' !== $slug && sanitize_title( $cat ) === $slug ) {
				$current = $cat;
			}
		}
	}
	echo '<dialog class="srb-picker" data-srb-picker data-srb-default-cat="' . esc_attr( $current ) . '" aria-labelledby="srb-picker-title"><div class="srb-picker__head">';
	echo '<h2 id="srb-picker-title">' . esc_html__( 'Modül ekle', 'scriptraf-builder' ) . '</h2>';
	echo '<input type="search" class="srb-input" data-srb-picker-search placeholder="' . esc_attr__( 'Modül ara…', 'scriptraf-builder' ) . '" aria-label="' . esc_attr__( 'Modül ara', 'scriptraf-builder' ) . '">';
	echo '<button type="button" class="srb-icon" data-srb-close-picker aria-label="' . esc_attr__( 'Kapat', 'scriptraf-builder' ) . '"><span class="dashicons dashicons-no-alt" aria-hidden="true"></span></button>';
	if ( count( $categories ) > 1 ) {
		echo '<div class="srb-tabs"><button type="button" class="srb-tab is-active" data-srb-cat="">' . esc_html__( 'Tümü', 'scriptraf-builder' ) . '</button>';
		foreach ( $categories as $cat ) {
			echo '<button type="button" class="srb-tab" data-srb-cat="' . esc_attr( $cat ) . '">' . esc_html( $cat ) . '</button>';
		}
		echo '</div>';
	}
	echo '</div><div class="srb-picker__grid">';
	foreach ( $defs as $def ) {
		$file  = $def['dir'] . '/image.png';
		$image = is_file( $file ) ? srb_path_url( $file ) . '?ver=' . filemtime( $file ) : '';
		printf(
			'<button type="button" class="srb-picker__item" data-srb-pick="%1$s" data-cat="%2$s" data-search="%3$s"><span class="srb-picker__thumb">%4$s</span><span class="srb-picker__label">%5$s</span>%6$s</button>',
			esc_attr( $def['name'] ),
			esc_attr( $def['category'] ?? '' ),
			esc_attr( mb_strtolower( ( $def['label'] ?? '' ) . ' ' . $def['name'] . ' ' . ( $def['description'] ?? '' ) ) ),
			$image ? '<img src="' . esc_url( $image ) . '" alt="" loading="lazy">' : '<span class="dashicons dashicons-layout" aria-hidden="true"></span>', // phpcs:ignore WordPress.Security.EscapeOutput -- escape edildi.
			esc_html( $def['label'] ?? $def['name'] ),
			! empty( $def['description'] ) ? '<span class="srb-picker__desc">' . esc_html( $def['description'] ) . '</span>' : '' // phpcs:ignore WordPress.Security.EscapeOutput -- escape edildi.
		);
	}
	echo '</div></dialog>';
}

/**
 * Gelen JSON'u çözer (slash'li POST verisi).
 *
 * @param string $key POST anahtarı.
 * @return array|null
 */
function srb_posted_json( $key ) {
	if ( ! isset( $_POST[ $key ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification -- çağıran doğrular.
		return null;
	}
	$data = json_decode( wp_unslash( $_POST[ $key ] ), true ); // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput -- tanıma göre aşağıda temizlenir.

	return is_array( $data ) ? $data : null;
}

/**
 * Modül listesini tanıma göre temizler. Tanımı kalkmış modül verisi olduğu gibi tutulur (görünmez, silinmez).
 *
 * @param array $list    Gelen liste.
 * @param int   $post_id Yazı (tanımsız modülün eski verisi buradan alınır).
 * @return array
 */
function srb_sanitize_modules( $list, $post_id ) {
	$defs = srb_modules_defs();
	$old  = array();
	foreach ( srb_stored_modules( $post_id ) as $m ) {
		$old[ $m['id'] ] = $m;
	}
	$out  = array();
	$seen = array();
	foreach ( $list as $m ) {
		$id   = isset( $m['id'] ) ? sanitize_key( $m['id'] ) : '';
		$name = isset( $m['module'] ) ? sanitize_key( $m['module'] ) : '';
		if ( '' === $id || isset( $seen[ $id ] ) ) {
			$id = 'm_' . strtolower( wp_generate_password( 6, false ) );
		}
		$seen[ $id ] = true;
		if ( isset( $defs[ $name ] ) ) {
			$data = srb_sanitize_set( $defs[ $name ]['fields'], (array) ( $m['data'] ?? array() ) );
		} elseif ( isset( $old[ $id ] ) && $old[ $id ]['module'] === $name ) {
			$data = (array) ( $old[ $id ]['data'] ?? array() );
		} else {
			continue;
		}
		$out[] = array(
			'id'     => $id,
			'module' => $name,
			'hidden' => ! empty( $m['hidden'] ),
			'data'   => $data,
		);
	}

	return $out;
}

/**
 * Formdan gelen modülleri doğrulayıp temizler.
 *
 * @param int    $post_id   Yazı.
 * @param string $post_type Yazı türü.
 * @return array|null Kaydedilmeyecekse null (form yok, geçersiz nonce, kilitli).
 */
function srb_posted_modules( $post_id, $post_type ) {
	// Kilitliyken gizli alan basılmaz, kayıt değişmez.
	$list = srb_posted_json( 'srb_modules' );
	if (
		null === $list
		|| ! isset( $_POST['srb_modules_nonce'] )
		|| ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['srb_modules_nonce'] ) ), 'srb_modules_' . $post_id )
		|| ! in_array( $post_type, (array) srb_config()['post_types'], true )
		|| srb_locked()
		|| ! current_user_can( 'edit_post', $post_id )
	) {
		return null;
	}

	return srb_sanitize_modules( $list, $post_id );
}

// Yayındaki sayfanın önizlemesi: kaydedilmemiş modüller bir saat saklanır (srb_preview_modules okur).
add_filter(
	'preview_post_link',
	function ( $link, $post ) {
		if ( isset( $_POST['wp-preview'] ) && 'dopreview' === $_POST['wp-preview'] ) { // phpcs:ignore WordPress.Security.NonceVerification -- srb_posted_modules doğrular.
			$list = srb_posted_modules( $post->ID, $post->post_type );
			if ( null !== $list ) {
				set_transient( 'srb_preview_' . $post->ID . '_' . get_current_user_id(), $list, HOUR_IN_SECONDS );
				$link = add_query_arg( 'srb_preview', wp_create_nonce( 'srb_preview_' . $post->ID ), $link );
			}
		}

		return $link;
	},
	10,
	2
);

add_action(
	'save_post',
	function ( $post_id, $post ) {
		if ( wp_is_post_revision( $post_id ) || ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$list = srb_posted_modules( $post_id, $post->post_type );
		if ( null !== $list ) {
			if ( $list ) {
				update_post_meta( $post_id, '_sr_modules', wp_slash( wp_json_encode( $list, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) ) );
			} else {
				delete_post_meta( $post_id, '_sr_modules' );
			}
		}

		// Alan grupları: her üst düzey alan kendi meta'sında.
		if ( isset( $_POST['srb_group_nonce'] ) && wp_verify_nonce( sanitize_key( wp_unslash( $_POST['srb_group_nonce'] ) ), 'srb_group_' . $post_id ) ) {
			foreach ( srb_groups_for_post( $post ) as $group ) {
				$values = srb_posted_json( 'srb_group_' . $group['name'] );
				if ( null !== $values ) {
					srb_save_object_fields( $group['fields'], $values, 'post', $post_id );
				}
			}
		}
	},
	10,
	2
);

/**
 * Alan grubu değerlerini yazı / terim meta'sına yazar; boş değer meta'yı siler.
 *
 * @param array  $fields Tanımlar.
 * @param array  $values Gelen değerler.
 * @param string $type   post|term.
 * @param int    $id     Nesne kimliği.
 */
function srb_save_object_fields( $fields, $values, $type, $id ) {
	foreach ( srb_sanitize_set( $fields, $values ) as $name => $value ) {
		if ( srb_is_empty( $value ) || false === $value ) {
			delete_metadata( $type, $id, '_sr_' . $name );
		} else {
			update_metadata( $type, $id, '_sr_' . $name, wp_slash( $value ) );
		}
	}
}

/**
 * Yazı alan grubu kutusu.
 *
 * @param WP_Post $post Yazı.
 * @param array   $box  add_meta_box argümanları.
 */
function srb_group_box( $post, $box ) {
	static $nonce = false;
	if ( ! $nonce ) {
		wp_nonce_field( 'srb_group_' . $post->ID, 'srb_group_nonce' );
		$nonce = true;
	}
	$group = $box['args']['group'];
	srb_render_object_group( $group, fn( $name ) => get_post_meta( $post->ID, '_sr_' . $name ) );
}

/**
 * Yazı/terim alan grubu: değerleri meta'dan okuyup çizer.
 *
 * @param array    $group Grup tanımı.
 * @param callable $read  Alan adı → get_*_meta( …, false ) sonucu.
 */
function srb_render_object_group( $group, $read ) {
	$values = array();
	foreach ( srb_data_fields( $group['fields'] ) as $field ) {
		$stored = $read( $field['name'] );
		if ( $stored ) {
			$values[ $field['name'] ] = $stored[0];
		}
	}
	echo '<div class="srb-group" data-srb-group="' . esc_attr( $group['name'] ) . '">';
	echo '<input type="hidden" name="srb_group_' . esc_attr( $group['name'] ) . '" value="" data-srb-group-input>';
	srb_render_fields( $group['fields'], $values );
	echo '</div>';
}

/*
 * ---------------------------------------------------------------------------
 * Terim alanları
 * ---------------------------------------------------------------------------
 */

add_action(
	'admin_init',
	function () {
		$taxonomies = array();
		foreach ( srb_field_groups() as $group ) {
			$taxonomies = array_merge( $taxonomies, (array) ( $group['location']['taxonomy'] ?? array() ) );
		}
		foreach ( array_unique( $taxonomies ) as $taxonomy ) {
			$render = function ( $term = null ) use ( $taxonomy ) {
				$term_id = $term instanceof WP_Term ? $term->term_id : 0;
				wp_nonce_field( 'srb_term_' . $taxonomy, 'srb_term_nonce' );
				foreach ( srb_groups_for_taxonomy( $taxonomy ) as $group ) {
					echo $term_id ? '<tr class="form-field"><td colspan="2">' : '<div class="form-field">';
					echo '<h2>' . esc_html( $group['label'] ?? $group['name'] ) . '</h2>';
					srb_render_object_group( $group, fn( $name ) => $term_id ? get_term_meta( $term_id, '_sr_' . $name ) : array() );
					echo $term_id ? '</td></tr>' : '</div>';
				}
			};
			add_action( $taxonomy . '_add_form_fields', $render );
			add_action( $taxonomy . '_edit_form_fields', $render );

			$save = function ( $term_id ) use ( $taxonomy ) {
				if ( ! isset( $_POST['srb_term_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['srb_term_nonce'] ) ), 'srb_term_' . $taxonomy ) || ! current_user_can( 'edit_term', $term_id ) ) {
					return;
				}
				foreach ( srb_groups_for_taxonomy( $taxonomy ) as $group ) {
					$values = srb_posted_json( 'srb_group_' . $group['name'] );
					if ( null !== $values ) {
						srb_save_object_fields( $group['fields'], $values, 'term', $term_id );
					}
				}
			};
			add_action( 'created_' . $taxonomy, $save );
			add_action( 'edited_' . $taxonomy, $save );
		}
	}
);

/*
 * ---------------------------------------------------------------------------
 * Site Ayarları
 * ---------------------------------------------------------------------------
 */

add_action(
	'admin_menu',
	function () {
		$pages = srb_settings_defs();
		if ( ! $pages ) {
			return;
		}
		$first = array_key_first( $pages );
		$hook  = add_menu_page( __( 'Site Ayarları', 'scriptraf-builder' ), __( 'Site Ayarları', 'scriptraf-builder' ), 'manage_options', 'srb-' . $first, 'srb_settings_page', 'none', 59 );
		// ScriptRaf simgesi. Maske olarak çizilir: rengi menünün rengidir (data-URI SVG'yi çekirdek yeniden boyar).
		add_action(
			'admin_head',
			function () use ( $hook ) {
				$svg = "url(\"data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 169.5 97.7'%3E%3Cpath d='M56.5.4 0 48.1v49.6l56.5-49.2zM169.5.4 113 48.8v48.9l56.5-48.5zM113 .4 56.5 48.5v49.2L113 48.8z'/%3E%3C/svg%3E\")";
				echo '<style>#' . esc_attr( $hook ) . ' .wp-menu-image::before{content:"";display:inline-block;width:20px;height:20px;background:currentColor;-webkit-mask:' . $svg . ' center/contain no-repeat;mask:' . $svg . ' center/contain no-repeat}</style>'; // phpcs:ignore WordPress.Security.EscapeOutput -- sabit.
			}
		);
		foreach ( $pages as $name => $def ) {
			add_submenu_page( 'srb-' . $first, $def['label'] ?? $name, $def['label'] ?? $name, 'manage_options', 'srb-' . $name, 'srb_settings_page' );
		}
	}
);

/**
 * Ayar sayfası.
 */
function srb_settings_page() {
	$page  = isset( $_GET['page'] ) ? substr( sanitize_key( wp_unslash( $_GET['page'] ) ), 4 ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	$pages = srb_settings_defs();
	if ( ! isset( $pages[ $page ] ) || ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$def = $pages[ $page ];

	echo '<div class="wrap srb-settings"><h1>' . esc_html( $def['label'] ?? $page ) . '</h1>';
	if ( isset( $_GET['srb_saved'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Ayarlar kaydedildi.', 'scriptraf-builder' ) . '</p></div>';
	}
	foreach ( srb_duplicate_setting_names() as $name ) {
		/* translators: %s: ayar adı */
		echo '<div class="notice notice-error"><p>' . esc_html( sprintf( __( '"%s" ayarı birden fazla ayar sayfasında tanımlı; sr_option() yalnız ilkini okur. Tema geliştiricisine bildirin.', 'scriptraf-builder' ), $name ) ) . '</p></div>';
	}
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="srb-group" data-srb-group="' . esc_attr( $page ) . '">';
	wp_nonce_field( 'srb_settings_' . $page );
	echo '<input type="hidden" name="action" value="srb_save_settings"><input type="hidden" name="srb_page" value="' . esc_attr( $page ) . '">';
	echo '<input type="hidden" name="srb_group_' . esc_attr( $page ) . '" value="" data-srb-group-input>';
	/**
	 * Ayar formunun başı (dil sekmeleri).
	 *
	 * @param string $page Ayar sayfası.
	 */
	do_action( 'scriptraf/builder/settings_head', $page );
	$values = get_option( srb_settings_key( $page, true ) );
	if ( false === $values ) {
		$values = apply_filters( 'scriptraf/builder/settings_initial', (array) get_option( 'sr_settings_' . $page, array() ), $def['fields'] );
	}
	echo '<div class="srb-card">';
	srb_render_fields( $def['fields'], (array) $values );
	echo '</div>';
	submit_button( __( 'Kaydet', 'scriptraf-builder' ) );
	echo '</form>';
	/**
	 * Ayar formunun altı: eklentinin kendi formlu bölümleri (iç içe form olmasın diye formun dışında).
	 *
	 * @param string $page Ayar sayfası.
	 */
	do_action( 'scriptraf/builder/settings_after', $page );
	echo '</div>';
}

/**
 * Birden fazla ayar sayfasında geçen ayar adları.
 *
 * @return string[]
 */
function srb_duplicate_setting_names() {
	$names = array();
	foreach ( srb_settings_defs() as $def ) {
		foreach ( srb_data_fields( $def['fields'] ) as $field ) {
			$names[] = $field['name'];
		}
	}

	return array_keys( array_filter( array_count_values( $names ), fn( $n ) => $n > 1 ) );
}

add_action(
	'admin_post_srb_save_settings',
	function () {
		$page  = isset( $_POST['srb_page'] ) ? sanitize_key( wp_unslash( $_POST['srb_page'] ) ) : '';
		$pages = srb_settings_defs();
		if ( ! isset( $pages[ $page ] ) || ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Bu işlem için yetkiniz yok.', 'scriptraf-builder' ), 403 );
		}
		check_admin_referer( 'srb_settings_' . $page );

		$values = srb_posted_json( 'srb_group_' . $page );
		if ( null !== $values ) {
			update_option( srb_settings_key( $page, true ), srb_sanitize_set( $pages[ $page ]['fields'], $values ), 'genel' === $page );
		}
		wp_safe_redirect( apply_filters( 'scriptraf/builder/settings_url', add_query_arg( 'srb_saved', 1, admin_url( 'admin.php?page=srb-' . $page ) ) ) );
		exit;
	}
);
