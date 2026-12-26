<?php
/**
 * Demo site ayarları (Site Ayarları sayfaları). Telefon, e-posta ve adres uydurmadır.
 * Logolar ScriptRaf logolarıdır (ortam kütüphanesinde dosya adına göre bulunur).
 *
 * @package Mimarl_k_2
 */

$form_id = $form_id ?? 0;
$logo    = function ( $file ) {
	$found = get_posts( array( 'post_type' => 'attachment', 'post_status' => 'inherit', 'numberposts' => 1, 'fields' => 'ids', 'meta_query' => array( array( 'key' => '_wp_attached_file', 'value' => $file, 'compare' => 'LIKE' ) ) ) ); // phpcs:ignore WordPress.DB.SlowDBQuery

	return $found ? (int) $found[0] : 0;
};
$menu = array(
	array( 'baslik' => 'Projeler', 'url' => '/projeler/' ),
	array( 'baslik' => 'Hakkımızda', 'url' => '/hakkimizda/' ),
	array( 'baslik' => 'Hizmetler', 'url' => '/hizmetler/' ),
	array( 'baslik' => 'Blog', 'url' => '/blog/' ),
	array( 'baslik' => 'İletişim', 'url' => '/iletisim/' ),
);

return array(
	'genel'    => array(
		'logo'               => $logo( 'scriptraf-logo.svg' ),
		'logo_acik'          => $logo( 'scriptraf-logo-beyaz.svg' ),
		'header_buton_metni' => 'Görüşme iste',
		'header_buton_url'   => '/iletisim/#gorusme',
		'footer_aciklama'    => "Kuzguncuk'ta, eski bir mahalle hamamında çalışan mimarlık ve iç mimarlık stüdyosu. Evler, küçük oteller ve lokantalar.",
	),
	'iletisim' => array(
		'telefon'       => '+90 216 555 01 48',
		'eposta'        => 'studyo@scriptrafmimarlik.test',
		'gorusme_formu' => $form_id,
		'adres'         => "İcadiye Caddesi 14\nKuzguncuk, Üsküdar, İstanbul",
		'sosyal_medya'  => array(
			array( 'url' => 'https://www.instagram.com/' ),
			array( 'url' => 'https://www.linkedin.com/' ),
			array( 'url' => 'https://www.pinterest.com/' ),
		),
	),
	'seo'      => array(
		// Anasayfa başlığı boş: "Site adı | Slogan" kendiliğinden oluşur, kurulumda yazılan site adı başlığa da geçer.
		'seo_ayrac'             => '|',
		'seo_anasayfa_aciklama' => 'Kuzguncuk\'ta, ev, butik otel ve lokanta projeleri tasarlayan mimarlık ve iç mimarlık stüdyosu. İlk görüşme ücretsiz.',
		'seo_gorsel'            => $media['terracotta-avlu-isik.jpg'] ?? 0,
		'seo_isletme'           => 'LocalBusiness',
	),
	'menu'     => array(
		'ust_menu' => $menu,
		'alt_menu' => $menu,
	),
);
