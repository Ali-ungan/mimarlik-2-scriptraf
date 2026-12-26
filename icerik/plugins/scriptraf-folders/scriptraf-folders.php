<?php
/**
 * Plugin Name:       ScriptRaf Ortam Klasörleri
 * Description:       Ortamlar'a klasör ekler; dosyaları tek tek ya da toplu olarak sürükleyip klasörlere bırakabilirsiniz.
 * Version:           1.0.0
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            ScriptRaf
 * Author URI:        https://scriptraf.com
 * License:           GPL-2.0-or-later
 * Text Domain:       scriptraf-folders
 * Update URI:        https://scriptraf.com/scriptraf-folders
 *
 * @package ScriptRaf_Folders
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const SRMF_TAX = 'sr_folder';

/**
 * Klasör = ortam dosyalarına özel hiyerarşik sınıflandırma. Ön yüzde görünmez.
 */
add_action(
	'init',
	function () {
		register_taxonomy(
			SRMF_TAX,
			'attachment',
			array(
				'labels'                => array(
					'name'          => __( 'Klasörler', 'scriptraf-folders' ),
					'singular_name' => __( 'Klasör', 'scriptraf-folders' ),
					'add_new_item'  => __( 'Yeni klasör', 'scriptraf-folders' ),
					'edit_item'     => __( 'Klasörü düzenle', 'scriptraf-folders' ),
					'parent_item'   => __( 'Üst klasör', 'scriptraf-folders' ),
					'search_items'  => __( 'Klasör ara', 'scriptraf-folders' ),
					'not_found'     => __( 'Klasör yok.', 'scriptraf-folders' ),
					'back_to_items' => __( '← Klasörler', 'scriptraf-folders' ),
				),
				'hierarchical'          => true,
				'public'                => false,
				'show_ui'               => true,
				'show_in_menu'          => true,
				'show_admin_column'     => true,
				'query_var'             => false,
				'rewrite'               => false,
				'update_count_callback' => '_update_generic_term_count', // Ekler "inherit" durumundadır; yayın sayacı saymaz.
				'capabilities'          => array(
					'manage_terms' => 'edit_others_posts',
					'edit_terms'   => 'edit_others_posts',
					'delete_terms' => 'edit_others_posts',
					'assign_terms' => 'upload_files',
				),
			)
		);
	}
);

/**
 * Klasör ağacı ve sayaçlar (kenar çubuğu ve süzgeç için).
 *
 * @return array
 */
function srmf_tree() {
	$terms = get_terms(
		array(
			'taxonomy'   => SRMF_TAX,
			'hide_empty' => false,
			'orderby'    => 'name',
		)
	);
	$none  = new WP_Query(
		array(
			'post_type'      => 'attachment',
			'post_status'    => 'inherit',
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'tax_query'      => array( array( 'taxonomy' => SRMF_TAX, 'operator' => 'NOT EXISTS' ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
		)
	);

	$counts = (array) wp_count_attachments();

	return array(
		'all'     => (int) array_sum( $counts ) - (int) ( $counts['trash'] ?? 0 ),
		'none'    => (int) $none->found_posts,
		'folders' => array_map(
			fn( $t ) => array(
				'id'     => $t->term_id,
				'name'   => $t->name,
				'parent' => $t->parent,
				'count'  => $t->count,
			),
			is_array( $terms ) ? $terms : array()
		),
	);
}

/**
 * Süzgeç değeri: "none" (klasörsüz), klasör kimliği ya da boş (hepsi).
 *
 * @param mixed $value Ham değer.
 * @return string|int
 */
function srmf_parse( $value ) {
	if ( 'none' === $value ) {
		return 'none';
	}
	$id = absint( $value );

	return $id && term_exists( $id, SRMF_TAX ) ? $id : '';
}

/**
 * Sorguya klasör koşulu ekler. Alt klasörlerin dosyaları üst klasörde görünmez (gerçek klasör gibi).
 *
 * @param array      $query  WP_Query argümanları.
 * @param string|int $folder srmf_parse() çıktısı.
 * @return array
 */
function srmf_apply( $query, $folder ) {
	if ( 'none' === $folder ) {
		$query['tax_query'][] = array( 'taxonomy' => SRMF_TAX, 'operator' => 'NOT EXISTS' );
	} elseif ( $folder ) {
		$query['tax_query'][] = array( 'taxonomy' => SRMF_TAX, 'terms' => $folder, 'include_children' => false );
	}

	return $query;
}

// Izgara görünümü ve seçme pencereleri (WordPress bilinmeyen sorgu anahtarını atar; ham istekten okunur).
add_filter(
	'ajax_query_attachments_args',
	function ( $query ) {
		return srmf_apply( $query, srmf_parse( wp_unslash( $_REQUEST['query']['sr_folder'] ?? '' ) ) ); // phpcs:ignore WordPress.Security
	}
);

// Liste görünümü.
add_action(
	'pre_get_posts',
	function ( $q ) {
		global $pagenow;
		if ( is_admin() && 'upload.php' === $pagenow && $q->is_main_query() && isset( $_GET['sr_folder'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$args = srmf_apply( array( 'tax_query' => (array) $q->get( 'tax_query' ) ), srmf_parse( sanitize_key( $_GET['sr_folder'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$q->set( 'tax_query', $args['tax_query'] );
		}
	}
);

// Açık klasöre yüklenen dosya o klasöre girer.
add_action(
	'add_attachment',
	function ( $id ) {
		$folder = srmf_parse( wp_unslash( $_POST['sr_folder'] ?? '' ) ); // phpcs:ignore WordPress.Security -- yükleme isteğinin nonce'u çekirdekte doğrulandı.
		if ( $folder && 'none' !== $folder && current_user_can( 'upload_files' ) ) {
			wp_set_object_terms( $id, array( (int) $folder ), SRMF_TAX );
		}
	}
);

// Ekin ayrıntısında "Klasör" seçimi (düzenleme ekranı ve seçme penceresi).
add_filter(
	'attachment_fields_to_edit',
	function ( $fields, $post ) {
		$current = wp_get_object_terms( $post->ID, SRMF_TAX, array( 'fields' => 'ids' ) );
		$fields['sr_folder'] = array(
			'label' => __( 'Klasör', 'scriptraf-folders' ),
			'input' => 'html',
			'html'  => wp_dropdown_categories(
				array(
					'taxonomy'          => SRMF_TAX,
					'hide_empty'        => false,
					'hierarchical'      => true,
					'name'              => 'attachments[' . $post->ID . '][sr_folder]',
					'id'                => 'attachments-' . $post->ID . '-sr_folder',
					'selected'          => $current ? (int) $current[0] : 0,
					'show_option_none'  => __( 'Klasörsüz', 'scriptraf-folders' ),
					'option_none_value' => 0,
					'echo'              => false,
				)
			),
		);

		return $fields;
	},
	10,
	2
);

add_filter(
	'attachment_fields_to_save',
	function ( $post, $data ) {
		if ( isset( $data['sr_folder'] ) && current_user_can( 'edit_post', $post['ID'] ) ) {
			$folder = srmf_parse( $data['sr_folder'] );
			wp_set_object_terms( $post['ID'], $folder && 'none' !== $folder ? array( (int) $folder ) : array(), SRMF_TAX );
		}

		return $post;
	},
	10,
	2
);

// Klasör işlemleri: taşı, oluştur, yeniden adlandır, sil. Hepsi güncel ağacı döner.
add_action(
	'wp_ajax_srmf',
	function () {
		check_ajax_referer( 'srmf' );
		$tax = get_taxonomy( SRMF_TAX );
		$do  = sanitize_key( $_POST['do'] ?? '' );
		$id  = absint( $_POST['folder'] ?? 0 );

		if ( 'move' === $do ) {
			$folder = srmf_parse( $id ? $id : 'none' );
			if ( ! current_user_can( $tax->cap->assign_terms ) || '' === $folder ) {
				wp_send_json_error( null, 403 );
			}
			foreach ( array_map( 'absint', (array) ( $_POST['ids'] ?? array() ) ) as $post_id ) {
				if ( 'attachment' === get_post_type( $post_id ) && current_user_can( 'edit_post', $post_id ) ) {
					wp_set_object_terms( $post_id, 'none' === $folder ? array() : array( $folder ), SRMF_TAX );
				}
			}
		} else {
			if ( ! current_user_can( $tax->cap->edit_terms ) ) {
				wp_send_json_error( array( 'message' => __( 'Klasörleri düzenleme yetkiniz yok.', 'scriptraf-folders' ) ), 403 );
			}
			$name = sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) );
			if ( 'create' === $do ) {
				$result = wp_insert_term( $name, SRMF_TAX, array( 'parent' => (int) srmf_parse( $id ) ) );
			} elseif ( 'rename' === $do ) {
				$result = wp_update_term( $id, SRMF_TAX, array( 'name' => $name ) );
			} elseif ( 'delete' === $do ) {
				$result = wp_delete_term( $id, SRMF_TAX ); // Dosyalar silinmez, klasörsüz kalır; alt klasörler bir üste çıkar.
			}
			if ( empty( $result ) || is_wp_error( $result ) ) {
				$message = __( 'İşlem yapılamadı.', 'scriptraf-folders' );
				if ( is_wp_error( $result ?? null ) ) {
					// Çekirdeğin "terim" dili yerine kullanıcının anlayacağı metin.
					$message = 'term_exists' === $result->get_error_code() ? __( 'Bu adla bir klasör zaten var.', 'scriptraf-folders' ) : $result->get_error_message();
				}
				wp_send_json_error( array( 'message' => $message ), 400 );
			}
		}

		wp_send_json_success( srmf_tree() );
	}
);

// Seçme pencerelerinin açıldığı her ekranda klasör süzgeci; kütüphane sayfasında ayrıca ağaç.
add_action(
	'wp_enqueue_media',
	function () {
		$ver = (string) max( filemtime( __DIR__ . '/assets/folders.js' ), filemtime( __DIR__ . '/assets/folders.css' ) );
		wp_enqueue_style( 'srmf', plugins_url( 'assets/folders.css', __FILE__ ), array(), $ver );
		wp_enqueue_script( 'srmf', plugins_url( 'assets/folders.js', __FILE__ ), array( 'media-views' ), $ver, true );
		$tax = get_taxonomy( SRMF_TAX );
		wp_localize_script(
			'srmf',
			'srmfData',
			array(
				'ajax'    => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'srmf' ),
				'tree'    => srmf_tree(),
				'canEdit' => current_user_can( $tax->cap->edit_terms ),
				'manage'  => admin_url( 'edit-tags.php?taxonomy=' . SRMF_TAX . '&post_type=attachment' ),
				'i18n'    => array(
					'folders'  => __( 'Klasörler', 'scriptraf-folders' ),
					'all'      => __( 'Tüm dosyalar', 'scriptraf-folders' ),
					'allShort' => __( 'Tüm klasörler', 'scriptraf-folders' ),
					'none'     => __( 'Klasörsüz', 'scriptraf-folders' ),
					'add'      => __( 'Yeni klasör', 'scriptraf-folders' ),
					'name'     => __( 'Klasör adı', 'scriptraf-folders' ),
					'rename'   => __( 'Yeniden adlandır', 'scriptraf-folders' ),
					'remove'   => __( 'Sil', 'scriptraf-folders' ),
					'confirm'  => __( '"%s" klasörü silinsin mi? İçindeki dosyalar silinmez, klasörsüz kalır.', 'scriptraf-folders' ),
					'drag'     => __( 'Dosyaları klasöre sürükleyip bırakın. Birden çok dosya için önce seçin (ızgarada Toplu seçim, listede kutular), sonra birini sürükleyin ya da Klasöre taşı listesini kullanın.', 'scriptraf-folders' ),
					'move'     => __( 'Klasöre taşı…', 'scriptraf-folders' ),
					/* translators: %d: dosya sayısı */
					'moved'    => __( '%d dosya taşındı.', 'scriptraf-folders' ),
					/* translators: %d: dosya sayısı */
					'files'    => __( '%d dosya', 'scriptraf-folders' ),
					'pick'     => __( 'Önce taşınacak dosyaları seçin.', 'scriptraf-folders' ),
					'filter'   => __( 'Klasöre göre süz', 'scriptraf-folders' ),
					'failed'   => __( 'İşlem yapılamadı. Sayfayı yenileyip tekrar deneyin.', 'scriptraf-folders' ),
				),
			)
		);
	}
);

// Liste görünümünde wp_enqueue_media çağrılmaz; ağaç için yüklenir.
add_action(
	'admin_enqueue_scripts',
	function ( $hook ) {
		if ( 'upload.php' === $hook ) {
			wp_enqueue_media();
		}
	}
);
