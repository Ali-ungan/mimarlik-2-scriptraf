<?php
/**
 * Gönderim: doğrulama, spam korumaları, kayıt ve mail.
 *
 * @package ScriptRaf_Forms
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const SRF_RATE_WINDOW = 10; // Hız sınırının penceresi (dakika); sınır Formlar › Ayarlar'da.

add_action( 'wp_ajax_srf_submit', 'srf_submit' );
add_action( 'wp_ajax_nopriv_srf_submit', 'srf_submit' );

/**
 * Hata yanıtı ve çıkış.
 *
 * @param string $message Kullanıcıya gösterilecek metin.
 * @param int    $status  HTTP durumu.
 * @param array  $fields  Alan adı → hata.
 */
function srf_fail( $message, $status = 400, $fields = array() ) {
	wp_send_json_error( array( 'message' => $message, 'fields' => (object) $fields ), $status );
}

/**
 * Formdan gelen gönderimi işler.
 */
function srf_submit() {
	// phpcs:disable WordPress.Security.NonceVerification.Missing -- nonce aşağıda, form kimliği belli olunca doğrulanıyor.
	$id   = absint( $_POST['_srf_form'] ?? 0 );
	$form = srf_get_form( $id );
	if ( ! $form ) {
		srf_fail( __( 'Form bulunamadı.', 'scriptraf-forms' ), 404 );
	}

	$expired = __( 'Sayfanın süresi doldu. Sayfayı yenileyip tekrar gönderin.', 'scriptraf-forms' );
	if ( ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['_srf_nonce'] ?? '' ) ), 'srf_submit_' . $id ) ) {
		srf_fail( $expired, 403 );
	}
	// phpcs:enable

	$settings = srf_settings();
	$success  = '' !== $form->success_message ? $form->success_message : __( 'Teşekkürler, mesajınız bize ulaştı.', 'scriptraf-forms' );

	list( $time, $signature ) = array_pad( explode( '.', sanitize_text_field( wp_unslash( $_POST['_srf_t'] ?? '' ) ), 2 ), 2, '' );
	if ( ! hash_equals( srf_sign( $id, (int) $time ), $signature ) || time() - (int) $time > 2 * DAY_IN_SECONDS ) {
		srf_fail( $expired, 403 );
	}
	// Bot: gizli alan dolu ya da insan hızının üstünde. Başarılı görünür, hiçbir şey yapılmaz.
	if ( ! empty( $_POST['srf_website'] ) || time() - (int) $time < (int) $settings['min_seconds'] ) {
		wp_send_json_success( array( 'message' => $success ) );
	}

	list( $rows, $errors, $reply_to ) = srf_collect( srf_fields( $form->form_html ), wp_unslash( $_POST ) );
	if ( $errors ) {
		srf_fail( __( 'Lütfen işaretli alanları kontrol edin.', 'scriptraf-forms' ), 422, $errors );
	}

	// Demo sitesi: doğrulama gösterilir, kayıt ve e-posta yapılmaz (scriptraf-demo sözleşmesi).
	if ( defined( 'SCRIPTRAF_DEMO' ) && SCRIPTRAF_DEMO ) {
		wp_send_json_success( array( 'message' => /* srl:panel — yalnız ScriptRaf demosunda */ __( 'Demo sitesinde formlar kaydedilmez ve e-posta gönderilmez. Gerçek sitenizde bu alanda teşekkür mesajınız görünür.', 'scriptraf-forms' ) ) );
	}

	$limit_key = 'srf_rl_' . md5( srf_ip() . '|' . $id );
	$hits      = (int) get_transient( $limit_key );
	if ( $hits >= (int) $settings['rate_limit'] ) {
		srf_fail( __( 'Kısa sürede çok fazla gönderim yapıldı. Birkaç dakika sonra tekrar deneyin.', 'scriptraf-forms' ), 429 );
	}
	set_transient( $limit_key, $hits + 1, SRF_RATE_WINDOW * MINUTE_IN_SECONDS );

	global $wpdb;
	$date = current_time( 'mysql' );
	$ok   = $wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->prefix . 'sr_form_entries',
		array(
			'form_id'    => $id,
			'data'       => wp_json_encode( $rows, JSON_UNESCAPED_UNICODE ),
			'created_at' => $date,
		)
	);
	if ( ! $ok ) {
		srf_fail( __( 'Kayıt sırasında bir sorun oluştu. Lütfen tekrar deneyin.', 'scriptraf-forms' ), 500 );
	}
	$entry = (int) $wpdb->insert_id;

	srf_mail( $form, $rows, $reply_to, $date );

	/**
	 * Gönderim kaydedildikten sonra (CRM, bülten vb. entegrasyonlar için).
	 *
	 * @param int   $entry Kayıt kimliği.
	 * @param int   $id    Form kimliği.
	 * @param array $rows  Etiket/değer satırları.
	 */
	do_action( 'scriptraf/forms/submitted', $entry, $id, $rows );

	wp_send_json_success( array( 'message' => $success ) );
}

/**
 * Form HTML'indeki alanlar, tanımdaki sırayla: ad → etiket, tür, zorunluluk.
 * Yalnız burada tanımlı alanlar kaydedilir; istekle gelen fazladan anahtarlar yok sayılır.
 *
 * @param string $html Form HTML'i.
 * @return array
 */
function srf_fields( $html ) {
	$dom      = new DOMDocument();
	$previous = libxml_use_internal_errors( true );
	$dom->loadHTML( '<?xml encoding="utf-8"?><div>' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD );
	libxml_clear_errors();
	libxml_use_internal_errors( $previous );

	$xpath  = new DOMXPath( $dom );
	$labels = array();
	foreach ( $xpath->query( '//label[@for]' ) as $label ) {
		$labels[ $label->getAttribute( 'for' ) ] = srf_clean_label( $label->textContent );
	}

	$fields = array();
	foreach ( $xpath->query( '//input | //select | //textarea' ) as $el ) {
		$name = $el->getAttribute( 'name' );
		$type = strtolower( $el->getAttribute( 'type' ) );
		$type = 'input' === $el->nodeName ? ( '' !== $type ? $type : 'text' ) : $el->nodeName;
		// ponytail: dosya yükleme yok; gerekirse wp_handle_upload + boyut/tür sınırıyla eklenir.
		if ( '' === $name || in_array( $type, array( 'submit', 'button', 'reset', 'image', 'file', 'hidden' ), true ) ) {
			continue;
		}
		$multiple = '[]' === substr( $name, -2 ) || $el->hasAttribute( 'multiple' );
		$key      = rtrim( $name, '[]' );
		if ( isset( $fields[ $key ] ) ) { // Aynı adlı radyo/onay kutuları tek alandır.
			$fields[ $key ]['required'] = $fields[ $key ]['required'] || $el->hasAttribute( 'required' );
			continue;
		}

		$label = $el->getAttribute( 'data-label' );
		if ( '' === $label && in_array( $type, array( 'radio', 'checkbox' ), true ) && $multiple ) {
			$legend = $xpath->query( 'ancestor::fieldset[1]/legend', $el )->item( 0 );
			$label  = $legend ? srf_clean_label( $legend->textContent ) : '';
		}
		if ( '' === $label && '' !== $el->getAttribute( 'id' ) && isset( $labels[ $el->getAttribute( 'id' ) ] ) ) {
			$label = $labels[ $el->getAttribute( 'id' ) ];
		}
		if ( '' === $label ) {
			$wrap  = $xpath->query( 'ancestor::label[1]', $el )->item( 0 );
			$label = $wrap ? srf_clean_label( $wrap->textContent ) : '';
		}
		if ( '' === $label ) {
			$label = $el->getAttribute( 'placeholder' );
		}

		$fields[ $key ] = array(
			'label'    => '' !== $label ? $label : ucfirst( str_replace( array( '_', '-' ), ' ', $key ) ),
			'type'     => $type,
			'required' => $el->hasAttribute( 'required' ),
			'multiple' => $multiple,
		);
	}

	return $fields;
}

/**
 * @param string $text Etiket metni.
 * @return string Yıldızsız, tek boşluklu.
 */
function srf_clean_label( $text ) {
	return trim( preg_replace( '/\s+/u', ' ', str_replace( '*', '', $text ) ) );
}

/**
 * Gelen değerleri alan tanımına göre temizler ve doğrular.
 *
 * @param array $fields Alan tanımları.
 * @param array $input  Gelen istek (unslash edilmiş).
 * @return array [satırlar, hatalar, yanıt adresi]
 */
function srf_collect( $fields, $input ) {
	$rows     = array();
	$errors   = array();
	$reply_to = '';

	foreach ( $fields as $key => $field ) {
		$raw = $input[ $key ] ?? '';
		if ( is_array( $raw ) ) {
			$value = implode( ', ', array_filter( array_map( 'sanitize_text_field', $raw ) ) );
		} else {
			$value = 'textarea' === $field['type'] ? sanitize_textarea_field( $raw ) : sanitize_text_field( $raw );
		}
		$value = mb_substr( $value, 0, 5000 );
		if ( 'checkbox' === $field['type'] && ! $field['multiple'] && 'on' === $value ) {
			$value = __( 'Evet', 'scriptraf-forms' );
		}

		if ( $field['required'] && '' === trim( $value ) ) {
			$errors[ $key ] = __( 'Bu alan zorunlu.', 'scriptraf-forms' );
		} elseif ( 'email' === $field['type'] && '' !== $value && ! is_email( $value ) ) {
			$errors[ $key ] = __( 'Geçerli bir e-posta adresi yazın.', 'scriptraf-forms' );
		} elseif ( 'email' === $field['type'] && '' === $reply_to && '' !== $value ) {
			$reply_to = $value;
		}

		$rows[] = array(
			'name'  => $key,
			'label' => $field['label'],
			'value' => $value,
		);
	}

	return array( $rows, $errors, $reply_to );
}

/**
 * Ziyaretçinin IP'si. Vekil başlıklarına (X-Forwarded-For) güvenilmez: istemci uydurabilir.
 *
 * @return string
 */
function srf_ip() {
	return isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
}
