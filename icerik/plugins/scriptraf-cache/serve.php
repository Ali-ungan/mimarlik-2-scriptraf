<?php
/**
 * WordPress yüklenmeden çalışır (advanced-cache.php buradan geçer): kayıtlı sayfa varsa onu verir ve biter.
 * Yoksa WordPress normal açılır; eklenti sayfayı üretirken kaydeder.
 *
 * @package ScriptRaf_Cache
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/key.php';
define( 'SRCH_SERVE', true );

$srch_method = $_SERVER['REQUEST_METHOD'] ?? '';
if ( ( 'GET' === $srch_method || 'HEAD' === $srch_method ) && ! srch_personal() ) {
	$srch_file = srch_cache_file( $_SERVER['HTTP_HOST'] ?? '', $_SERVER['REQUEST_URI'] ?? '' );
	if ( '' !== $srch_file && is_file( $srch_file ) && filemtime( $srch_file ) > time() - SRCH_TTL ) {
		header( 'Content-Type: text/html; charset=UTF-8' );
		header( 'X-Cache: HIT' );
		if ( 'HEAD' !== $srch_method ) {
			readfile( $srch_file );
		}
		exit;
	}
}
unset( $srch_method, $srch_file );
