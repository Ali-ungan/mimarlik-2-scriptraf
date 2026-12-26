<?php
/**
 * Önbellek anahtarı ve atlama kuralı. Hem WordPress'ten önce (serve.php) hem eklentide kullanılır;
 * bu yüzden yalnız düz PHP (WordPress fonksiyonu yok).
 *
 * @package ScriptRaf_Cache
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'SRCH_DIR', WP_CONTENT_DIR . '/cache/scriptraf/' );
define( 'SRCH_TTL', 10 * 3600 ); // Formların güvenlik anahtarı ziyaretçide 12–24 saat geçerli: önbellek bundan kısa kalmalı.

/**
 * İstek için önbellek dosyası; önbelleğe uygun değilse ''.
 * Sorgu parametreli adres (arama, utm, önizleme…) hiç önbelleğe girmez.
 *
 * @param string $host Host.
 * @param string $uri  REQUEST_URI.
 * @return string
 */
function srch_cache_file( $host, $uri ) {
	$host = strtolower( (string) $host );
	$uri  = (string) $uri;
	if ( '' === $uri || '/' !== $uri[0] || false !== strpos( $uri, '?' ) || ! preg_match( '/^[a-z0-9.-]+(:\d+)?$/', $host ) ) {
		return '';
	}

	return SRCH_DIR . md5( $host . $uri ) . '.html';
}

/**
 * Ziyaretçiye özel içerik gösteren çerezlerden biri var mı (oturum, şifreli yazı, yorum adı, WooCommerce sepeti).
 *
 * @return bool
 */
function srch_personal() {
	foreach ( array_keys( $_COOKIE ) as $name ) {
		if ( preg_match( '/^(wordpress_logged_in_|wp-postpass_|comment_author_|woocommerce_items_in_cart|wp_woocommerce_session_)/', (string) $name ) ) {
			return true;
		}
	}

	return false;
}
