<?php
/**
 * Yalnız okuyan hızlı denetim (paket ZIP'ine girmez). Bir sitenin içinden:
 *   php icerik/plugins/scriptraf-builder/tests/self-check.php <alan-adı.test>
 *
 * @package ScriptRaf_Builder
 */

if ( 'cli' !== PHP_SAPI || empty( $argv[1] ) ) {
	exit( "Kullanım: php tests/self-check.php <alan-adı.test>\n" );
}
define( 'DISABLE_WP_CRON', true ); // Denetim veritabanına yazmasın.
$_SERVER['HTTP_HOST']   = $argv[1];
$_SERVER['REQUEST_URI'] = '/';
require dirname( __DIR__, 4 ) . '/wp-load.php';
require_once dirname( __DIR__ ) . '/includes/fields.php'; // Seçici yalnız panelde yüklenir.

$check = function ( $got, $want, $what ) {
	if ( $got !== $want ) {
		fwrite( STDERR, "HATA $what: " . var_export( $got, true ) . "\n" ); // phpcs:ignore
		exit( 1 );
	}
};
$url = array( 'type' => 'url' );

// Bağlantı alanı: site içi adres kimliğe çevrilir, kimlik adrese döner; dış adres dokunulmaz.
$page = get_posts( array( 'post_type' => 'page', 'numberposts' => 1, 'post__not_in' => array( (int) get_option( 'page_on_front' ) ) ) )[0] ?? null;
if ( $page ) {
	$check( srb_sanitize( $url, wp_make_link_relative( get_permalink( $page ) ) ), 'post:' . $page->ID, 'yol → kimlik' );
	$check( srb_sanitize( $url, get_permalink( $page ) ), 'post:' . $page->ID, 'tam adres → kimlik' );
	$check( srb_normalize( $url, 'post:' . $page->ID ), get_permalink( $page ), 'kimlik → adres' );
}
if ( 'page' === get_option( 'show_on_front' ) ) {
	$check( srb_sanitize( $url, '/' ), 'post:' . get_option( 'page_on_front' ), 'anasayfa' );
}
foreach ( array( 'https://example.com/x/', '#gorusme', '/iletisim/?konu=1', 'mailto:ornek@example.com', 'tel:+902165550148', '/yok-boyle-bir-sayfa/' ) as $same ) {
	$check( srb_sanitize( $url, $same ), $same, "aynen kalır: $same" );
}
$check( srb_sanitize( $url, 'javascript:alert(1)' ), '', 'tehlikeli adres' );
$check( srb_sanitize( $url, 'term:5' ), 'term:5', 'terim seçimi' );
$check( srb_normalize( $url, 'post:999999999' ), '', 'silinmiş içerik boş' );
$check( srb_normalize( $url, null ), '', 'boş değer' );

// Seçicinin önerileri: bağlantıda yalnız yayındakiler, gruplar dolu.
$groups = srb_lookup( 'url', '', array() );
$check( '' !== ( $groups[0]['label'] ?? '' ), true, 'öneri grubu' );
foreach ( $groups as $g ) {
	foreach ( $g['items'] as $item ) {
		$check( srb_is_link_ref( $item['value'] ), true, 'öneri değeri ' . $item['title'] );
	}
}

echo "scriptraf-builder: tamam\n";
