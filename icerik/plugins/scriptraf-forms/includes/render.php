<?php
/**
 * Ön yüz: [sr_form id="…"] kısa kodu ve asset'leri.
 *
 * @package ScriptRaf_Forms
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Gönderim zamanını imzalar; istemci zamanı değiştirirse imza tutmaz.
 *
 * @param int $form_id Form.
 * @param int $time    Sayfanın üretildiği an.
 * @return string
 */
function srf_sign( $form_id, $time ) {
	return wp_hash( 'srf|' . $form_id . '|' . $time, 'nonce' );
}

/**
 * Formu basar. Tanımdaki HTML aynen kullanılır; yalnız gizli güvenlik alanları ve mesaj kutusu eklenir.
 *
 * ponytail: nonce ~24 saat geçerlidir; sayfa önbelleği bundan uzun tutulursa form "süresi doldu" der.
 * Uzun önbellek gerekirse nonce'u fetch ile tazeleyen bir uç eklenir.
 *
 * @param array $atts Kısa kod öznitelikleri.
 * @return string
 */
function srf_shortcode( $atts ) {
	$id   = (int) apply_filters( 'scriptraf/forms/form_id', absint( $atts['id'] ?? 0 ) ); // Dile göre karşılığı.
	$form = srf_get_form( $id );
	$html = $form ? $form->form_html : '';
	$end  = strripos( $html, '</form>' );

	if ( false === $end ) {
		// Ziyaretçiye boş alan, düzenleyene neden görünmediği gösterilir.
		return current_user_can( 'edit_pages' )
			/* translators: %d: form kimliği */
			? '<p class="sr-notice sr-notice--error">' . esc_html( sprintf( /* srl:panel */ __( 'Form #%d bulunamadı ya da HTML kodunda <form> etiketi yok.', 'scriptraf-forms' ), $id ) ) . '</p>'
			: '';
	}

	srf_enqueue();
	$time   = time();
	$hidden = '<input type="hidden" name="action" value="srf_submit">'
		. '<input type="hidden" name="_srf_form" value="' . esc_attr( $id ) . '">'
		. '<input type="hidden" name="_srf_t" value="' . esc_attr( $time . '.' . srf_sign( $id, $time ) ) . '">'
		. wp_nonce_field( 'srf_submit_' . $id, '_srf_nonce', false, false )
		. '<div class="srf-hp" aria-hidden="true"><label>' . esc_html__( 'Bu alanı boş bırakın', 'scriptraf-forms' ) . '<input type="text" name="srf_website" tabindex="-1" autocomplete="off"></label></div>';
	if ( false === strpos( $html, 'data-srf-message' ) ) {
		$hidden .= '<div class="sr-notice" data-srf-message role="status" aria-live="polite"></div>';
	}

	$html = substr( $html, 0, $end ) . $hidden . substr( $html, $end );

	return preg_replace( '/<form\b/i', '<form data-srf="' . esc_attr( $id ) . '"', $html, 1 );
}
add_shortcode( 'sr_form', 'srf_shortcode' );

/**
 * Asset'ler yalnız formun basıldığı sayfada yüklenir (kısa kod gövdede çalıştığı için footer'a düşer).
 */
function srf_enqueue() {
	$ver = (string) max( filemtime( SRF_DIR . 'assets/form.js' ), filemtime( SRF_DIR . 'assets/form.css' ) );
	wp_enqueue_style( 'scriptraf-forms', plugins_url( 'assets/form.css', SRF_FILE ), array(), $ver );
	wp_enqueue_script( 'scriptraf-forms', plugins_url( 'assets/form.js', SRF_FILE ), array(), $ver, array( 'in_footer' => true, 'strategy' => 'defer' ) );
	wp_add_inline_script(
		'scriptraf-forms',
		'window.srfConfig = ' . wp_json_encode(
			array(
				'url'   => admin_url( 'admin-ajax.php' ),
				'error' => __( 'Gönderilemedi. Bağlantınızı kontrol edip tekrar deneyin.', 'scriptraf-forms' ),
			)
		) . ';',
		'before'
	);
}
