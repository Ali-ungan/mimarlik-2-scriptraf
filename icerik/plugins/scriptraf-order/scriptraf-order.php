<?php
/**
 * Plugin Name:       ScriptRaf Sıralama
 * Description:       Listelerdeki öğeleri sürükleyip bırakarak sıralamanızı sağlar.
 * Version:           1.0.0
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            ScriptRaf
 * Author URI:        https://scriptraf.com
 * License:           GPL-2.0-or-later
 * Text Domain:       scriptraf-order
 * Update URI:        https://scriptraf.com/scriptraf-order
 *
 * @package ScriptRaf_Order
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Sıralanabilir içerik türü mü: arayüzü var ve page-attributes destekliyor.
 * Hiyerarşik türler (sayfalar) dışarıda: düz listede sürüklemek üst/alt ilişkisini bozar.
 *
 * @param string $post_type İçerik türü.
 * @return bool
 */
function sro_is_sortable( $post_type ) {
	$type     = get_post_type_object( $post_type );
	$sortable = $type && $type->show_ui && ! $type->hierarchical && post_type_supports( $post_type, 'page-attributes' );

	/**
	 * Bir türün sıralanabilirliğini değiştirmek için.
	 *
	 * @param bool   $sortable  Varsayılan karar.
	 * @param string $post_type İçerik türü.
	 */
	return (bool) apply_filters( 'scriptraf/order/sortable', $sortable, $post_type );
}

/**
 * Liste ekranında, başka bir sıralama seçilmemişse varsayılan sıra menu_order olur.
 *
 * @param WP_Query $query Sorgu.
 */
function sro_admin_order( $query ) {
	if ( ! is_admin() || ! $query->is_main_query() || ! function_exists( 'get_current_screen' ) || 'edit' !== ( get_current_screen()->base ?? '' ) ) {
		return;
	}
	if ( sro_is_sortable( $query->get( 'post_type' ) ) && ! $query->get( 'orderby' ) ) {
		$query->set( 'orderby', array( 'menu_order' => 'ASC', 'date' => 'DESC' ) );
	}
}
add_action( 'pre_get_posts', 'sro_admin_order' );

/**
 * Sürükle-bırak betiğini yalnız sıralanabilir türün liste ekranında, kendi sırasıyla gösterilirken yükler.
 *
 * @param string $hook Ekran.
 */
function sro_assets( $hook ) {
	$screen = get_current_screen();
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- yalnız okunuyor.
	$orderby = isset( $_GET['orderby'] ) ? sanitize_key( $_GET['orderby'] ) : '';
	if ( 'edit.php' !== $hook || ! $screen || ! sro_is_sortable( $screen->post_type ) || ( $orderby && 'menu_order' !== $orderby ) ) {
		return;
	}

	$file = plugin_dir_path( __FILE__ ) . 'assets/order.js';
	wp_enqueue_script( 'sro-order', plugins_url( 'assets/order.js', __FILE__ ), array( 'jquery-ui-sortable' ), (string) filemtime( $file ), true );
	wp_add_inline_script(
		'sro-order',
		'window.sroOrder = ' . wp_json_encode(
			array(
				'url'   => admin_url( 'admin-ajax.php' ),
				'nonce' => wp_create_nonce( 'sro_order' ),
				'saved' => __( 'Sıralama kaydedildi.', 'scriptraf-order' ),
				'error' => __( 'Sıralama kaydedilemedi. Sayfayı yenileyip tekrar deneyin.', 'scriptraf-order' ),
			)
		) . ';',
		'before'
	);
	wp_add_inline_style( 'list-tables', '#the-list.sro-sortable tr { cursor: move; } #the-list .sro-placeholder { height: 3rem; background: #f0f6fc; }' );
}
add_action( 'admin_enqueue_scripts', 'sro_assets' );

/**
 * Yeni sırayı kaydeder. Gelen liste o sayfadaki satırlardır; sayfa başlangıcı (offset) ile toplanır.
 */
function sro_save() {
	check_ajax_referer( 'sro_order' );

	$ids    = isset( $_POST['ids'] ) ? array_map( 'absint', (array) wp_unslash( $_POST['ids'] ) ) : array();
	$offset = isset( $_POST['offset'] ) ? absint( $_POST['offset'] ) : 0;

	foreach ( $ids as $i => $id ) {
		$post = get_post( $id );
		if ( ! $post || ! sro_is_sortable( $post->post_type ) || ! current_user_can( 'edit_post', $id ) ) {
			wp_send_json_error( null, 403 );
		}
	}

	global $wpdb;
	foreach ( $ids as $i => $id ) {
		// wp_update_post her satırda kancaları ve düzeltme kaydını çalıştırır; sıra için doğrudan güncelleme yeterli.
		$wpdb->update( $wpdb->posts, array( 'menu_order' => $offset + $i ), array( 'ID' => $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		clean_post_cache( $id );
	}

	wp_send_json_success();
}
add_action( 'wp_ajax_sro_order', 'sro_save' );
