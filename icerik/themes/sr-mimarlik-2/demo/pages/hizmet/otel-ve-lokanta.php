<?php
/**
 * Hizmet detay sayfası: Otel ve lokanta. Ebeveyni Hizmetler sayfasıdır (/hizmetler/otel-ve-lokanta/).
 *
 * @package Mimarl_k_2
 */

return array(
	'slug'     => 'otel-ve-lokanta',
	'baslik'   => 'Otel ve lokanta',
	'sira'     => 4,
	'ozet'     => 'Butik otel, lokanta ve kafe için işletmeyle birlikte kurulan mekânlar.',
	'moduller' => array(
		array( 'sayfa-basi', array( 'baslik' => 'Otel ve lokanta', 'aciklama' => 'Misafirin gününü saat saat yazıyor, mekânı o güne göre kuruyoruz.', 'gorsel' => $media['yesil-lokanta.jpg'] ), 'baslik' ),
		array(
			'metin-gorsel',
			array(
				'gorsel_konumu' => 'sol',
				'baslik'        => 'İşletmenin mutfağından misafirin masasına.',
				'icerik'        => '<p>Bir otelin ya da lokantanın tasarımı, işletmenin akışını bilmeden yapılamaz. Mutfak, servis, temizlik ve depo ekipleriyle ilk haftadan konuşuyor; aydınlatmayı gün ve gece için ayrı senaryolarla kuruyoruz.</p>',
				'maddeler'      => "İşletme akışı ve konsept\nMimari ve iç mimari proje\nAydınlatma senaryoları\nMobilya ve tedarik\nAçılışa kadar uygulama yönetimi",
				'gorsel'        => $media['koyu-lokanta.jpg'],
			),
			'kapsam',
		),
		array( 'proje-secki', array( 'baslik' => 'Bu alandaki işlerimiz', 'projeler' => array( $projeler['kas-kubbe-otel'], $projeler['kuzguncuk-bahce-lokantasi'], $projeler['bomonti-yayinevi'] ), 'buton_metni' => 'Bütün projeler', 'buton_url' => '/projeler/' ), 'projeler' ),
		array(
			'sss',
			array(
				'baslik'  => 'Merak edilenler',
				'sorular' => array(
					array( 'soru' => 'Ruhsat ve işletme belgesi süreçlerinde destek veriyor musunuz?', 'cevap' => 'Evet. Projeleri bu belgelerin gereklerine göre hazırlıyor, başvuru dosyasını birlikte tamamlıyoruz.' ),
					array( 'soru' => 'Mevcut lokantamızı kapatmadan yenileyebilir miyiz?', 'cevap' => 'Çoğu zaman evet; işi bölümlere ayırıp sezon dışına ya da gece saatlerine yayıyoruz.' ),
				),
			),
			'sss',
		),
		array( 'cagri', array( 'baslik' => 'Mekânınızın açılışına birlikte gidelim.', 'metin' => 'İlk görüşme ücretsizdir.', 'gorsel' => $media['beton-golge-capraz.jpg'], 'buton_metni' => 'Görüşme iste', 'buton_url' => '#gorusme' ), 'gorusme-cagri' ),
	),
);
