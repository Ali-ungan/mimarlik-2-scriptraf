<?php
/**
 * Yalnız okuyan hızlı denetim: php tests/self-check.php (paket ZIP'ine girmez).
 *
 * @package ScriptRaf_Languages
 */

if ( 'cli' !== PHP_SAPI ) {
	exit;
}
$_SERVER['HTTP_HOST']   = 'theme-starter.test';
$_SERVER['REQUEST_URI'] = '/';
require dirname( __DIR__, 4 ) . '/wp-load.php';
require_once dirname( __DIR__ ) . '/includes/screen.php';

// İki dilli site ayarı yalnız bu süreçte.
$lang = fn( $n ) => array( 'locale' => 'xx', 'name' => $n, 'active' => true );
add_filter( 'pre_option_srl_settings', fn() => array( 'base' => 'tr', 'default' => 'tr', 'langs' => array( 'tr' => $lang( 'Türkçe' ), 'en' => $lang( 'English' ) ) ) );
$home  = srl_home_raw();
$check = function ( $got, $want, $what ) {
	if ( $got !== $want ) {
		fwrite( STDERR, "HATA $what: " . var_export( $got, true ) . "\n" ); // phpcs:ignore
		exit( 1 );
	}
};
$check( srl_url( "$home/iletisim/?a=1#b", 'en' ), "$home/en/iletisim/?a=1#b", 'önek ekleme' );
$check( srl_url( "$home/en/contact/", 'tr' ), "$home/contact/", 'önek kaldırma' );
$check( srl_url( 'https://example.com/en/', 'tr' ), 'https://example.com/en/', 'dış adres' );
$check( srl_split_path( '/english/x' ), array( '', 'english/x' ), 'benzer yol önek sayılmaz' );
$check( srl_map_url( 'tel:+90', 'en' ), 'tel:+90', 'telefon bağlantısı' );
$check( srl_as( 'en', fn() => home_url( '/' ) ), "$home/en/", 'anasayfa' );
$check( srl_as( 'en', fn() => home_url( '/ajax' ) ), "$home/ajax", 'AJAX adresi öneksiz' );
$check( srl_placeholders( '%2$s %1$d' ), srl_placeholders( '%1$d - %2$s' ), 'yer tutucular' );
// Adres çevirisi: projeler (Türkçe) ↔ projects (English); içerik adresi her iki yöne doğru çevrilir.
add_filter( 'pre_option_srl_slugs', fn() => array( 'en' => array( 'projeler' => 'projects', 'projeler/kategori' => 'projects/category' ) ) );
$check( srl_slug_path( 'projeler/ev/', 'tr', 'en' ), 'projects/ev/', 'adres parçası çevirisi' );
$check( srl_slug_path( 'projects/ev/', 'en', 'tr' ), 'projeler/ev/', 'adres parçası geri' );
$check( srl_slug_path( 'projeler/kategori/a', 'tr', 'en' ), 'projects/category/a', 'uzun parça önce' );
$check( srl_slug_path( 'projelerim/a', 'tr', 'en' ), 'projelerim/a', 'benzer ad çevrilmez' );
$check( srl_url( "$home/projeler/ev/", 'en' ), "$home/en/projects/ev/", 'kalıcı bağlantı' );
$check( srl_url( "$home/en/projects/ev/", 'tr' ), "$home/projeler/ev/", 'dil değiştirme' );
$check( srl_slug_path( 'projects/ev', 'en', '' ), 'projeler/ev', 'gelen istek asıl ada döner' );
echo "Tamam\n";
