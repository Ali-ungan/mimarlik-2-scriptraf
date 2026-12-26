<?php
/**
 * Plugin Name:       ScriptRaf Kopyala
 * Description:       Sayfa ve yazıların yanına "Kopyala" bağlantısı ekler; kopya, bütün içeriğiyle taslak olarak açılır.
 * Version:           1.0.0
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            ScriptRaf
 * Author URI:        https://scriptraf.com
 * License:           GPL-2.0-or-later
 * Text Domain:       scriptraf-duplicate
 * Update URI:        https://scriptraf.com/scriptraf-duplicate
 *
 * @package ScriptRaf_Duplicate
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Kopyalanmayacak meta anahtarları: düzenleme kilidi ve eski adres kayıtları kopyaya taşınmaz.
 */
const SRD_SKIP_META = array( '_edit_lock', '_edit_last', '_wp_old_slug', '_wp_old_date' );

/**
 * Kullanıcının bu yazıyı kopyalayıp kopyalayamayacağı.
 *
 * @param WP_Post $post Yazı.
 * @return bool
 */
function srd_can_copy( $post ) {
	$type = get_post_type_object( $post->post_type );

	return $type && $type->show_ui && 'attachment' !== $post->post_type
		&& current_user_can( 'edit_post', $post->ID )
		&& current_user_can( $type->cap->create_posts );
}

/**
 * Liste ekranında satır eylemlerine "Kopyala" ekler.
 *
 * @param array   $actions Satır eylemleri.
 * @param WP_Post $post    Yazı.
 * @return array
 */
function srd_row_action( $actions, $post ) {
	if ( srd_can_copy( $post ) ) {
		$url = wp_nonce_url( admin_url( 'admin-post.php?action=srd_copy&post=' . $post->ID ), 'srd_copy_' . $post->ID );

		$actions['srd_copy'] = '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Kopyala', 'scriptraf-duplicate' ) . '</a>';
	}

	return $actions;
}
add_filter( 'post_row_actions', 'srd_row_action', 10, 2 );
add_filter( 'page_row_actions', 'srd_row_action', 10, 2 );

/**
 * Düzenleme ekranının yayın kutusuna "Kopyala" bağlantısı ekler.
 *
 * @param WP_Post $post Yazı.
 */
function srd_submitbox_link( $post ) {
	if ( 'auto-draft' === $post->post_status || ! srd_can_copy( $post ) ) {
		return;
	}
	$url = wp_nonce_url( admin_url( 'admin-post.php?action=srd_copy&post=' . $post->ID ), 'srd_copy_' . $post->ID );
	echo '<div class="misc-pub-section"><a href="' . esc_url( $url ) . '">' . esc_html__( 'Bunu kopyala', 'scriptraf-duplicate' ) . '</a></div>';
}
add_action( 'post_submitbox_misc_actions', 'srd_submitbox_link' );

/**
 * Yazının taslak kopyasını oluşturur ve kopyanın düzenleme ekranına yönlendirir.
 */
function srd_handle_copy() {
	$id   = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0;
	$post = get_post( $id );

	check_admin_referer( 'srd_copy_' . $id );
	if ( ! $post || ! srd_can_copy( $post ) ) {
		wp_die( esc_html__( 'Bu içeriği kopyalama yetkiniz yok.', 'scriptraf-duplicate' ), 403 );
	}

	$copy_id = srd_copy( $post );
	if ( is_wp_error( $copy_id ) ) {
		wp_die( esc_html( $copy_id->get_error_message() ) );
	}

	wp_safe_redirect( admin_url( 'post.php?action=edit&post=' . $copy_id ) );
	exit;
}
add_action( 'admin_post_srd_copy', 'srd_handle_copy' );

/**
 * Kopyalama işinin kendisi: içerik, meta ve terimler.
 *
 * @param WP_Post $post Kaynak yazı.
 * @return int|WP_Error Kopyanın kimliği.
 */
function srd_copy( $post ) {
	$copy_id = wp_insert_post(
		wp_slash(
			array(
				'post_type'      => $post->post_type,
				'post_status'    => 'draft',
				/* translators: %s: kaynak başlık */
				'post_title'     => sprintf( __( '%s (kopya)', 'scriptraf-duplicate' ), $post->post_title ),
				'post_content'   => $post->post_content,
				'post_excerpt'   => $post->post_excerpt,
				'post_parent'    => $post->post_parent,
				'menu_order'     => $post->menu_order,
				'post_password'  => $post->post_password,
				'comment_status' => $post->comment_status,
				'ping_status'    => $post->ping_status,
				'post_author'    => get_current_user_id(),
			)
		),
		true
	);
	if ( is_wp_error( $copy_id ) ) {
		return $copy_id;
	}

	foreach ( get_post_meta( $post->ID ) as $key => $values ) {
		if ( in_array( $key, SRD_SKIP_META, true ) ) {
			continue;
		}
		foreach ( $values as $value ) {
			// get_post_meta ham (serileştirilmiş) değer döndürür; yeniden serileştirmemek için açılır.
			add_post_meta( $copy_id, $key, wp_slash( maybe_unserialize( $value ) ) );
		}
	}

	foreach ( get_object_taxonomies( $post->post_type ) as $taxonomy ) {
		$terms = wp_get_object_terms( $post->ID, $taxonomy, array( 'fields' => 'ids' ) );
		if ( ! is_wp_error( $terms ) && $terms ) {
			wp_set_object_terms( $copy_id, $terms, $taxonomy );
		}
	}

	/**
	 * Kopya oluşturulduktan sonra (eklentiler kendi verilerini taşıyabilir).
	 *
	 * @param int     $copy_id Kopyanın kimliği.
	 * @param WP_Post $post    Kaynak yazı.
	 */
	do_action( 'scriptraf/duplicate/copied', $copy_id, $post );

	return $copy_id;
}
