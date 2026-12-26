<?php
/**
 * Hizmet detay sayfası: Yeni yapı. Ebeveyni Hizmetler sayfasıdır (/hizmetler/yeni-yapi/).
 *
 * @package Mimarl_k_2
 */

return array(
	'slug'     => 'yeni-yapi',
	'baslik'   => 'Yeni yapı',
	'sira'     => 1,
	'ozet'     => 'Konut, yazlık ve küçük otel için arsa analizinden anahtar teslimine mimari proje.',
	'moduller' => array(
		array( 'sayfa-basi', array( 'baslik' => 'Yeni yapı', 'aciklama' => 'Arsayı birlikte gezmekle başlıyor, anahtarı birlikte teslim alarak bitiriyoruz.', 'gorsel' => $media['havuzlu-tas-ev.jpg'] ), 'baslik' ),
		array(
			'metin-gorsel',
			array(
				'gorsel_konumu' => 'sol',
				'baslik'        => 'Arsadan anahtara, tek bir ekip.',
				'icerik'        => '<p>Konsept, avan proje, ruhsat, uygulama ve detay projelerinin hepsini stüdyoda hazırlıyoruz. Statik, mekanik ve elektrik ekipleriyle ilk günden birlikte çalışıyoruz; şantiyede sürpriz az oluyor.</p>',
				'maddeler'      => "Arsa ve imar analizi\nKonsept ve maket\nRuhsat projeleri\nUygulama ve detay projeleri\nŞantiye denetimi",
				'gorsel'        => $media['bej-siva-kutleler.jpg'],
			),
			'kapsam',
		),
		array( 'proje-secki', array( 'baslik' => 'Bu alandaki işlerimiz', 'projeler' => array( $projeler['kalkan-kemer-evi'], $projeler['datca-tas-evi'], $projeler['bozcaada-bag-evi'], $projeler['uchisar-kubbe-evi'] ), 'buton_metni' => 'Bütün projeler', 'buton_url' => '/projeler/' ), 'projeler' ),
		array(
			'sss',
			array(
				'baslik'  => 'Merak edilenler',
				'sorular' => array(
					array( 'soru' => 'Bir ev ne kadar sürede çizilir?', 'cevap' => 'Konsept ve ruhsat projesi genellikle üç ila beş ay sürer. Yapım süresi yapının büyüklüğüne ve yükleniciye bağlıdır.' ),
					array( 'soru' => 'Yükleniciyi siz mi buluyorsunuz?', 'cevap' => 'Birlikte çalıştığımız yüklenicileri öneriyor, tekliflerini karşılaştırmanıza yardım ediyoruz. Seçim sizin.' ),
					array( 'soru' => 'Arsayı almadan önce bakabilir misiniz?', 'cevap' => 'Evet. Satın almadan önce arsaya ne yapılabileceğini, imar durumu ve yaklaşık maliyetle birlikte değerlendiriyoruz.' ),
				),
			),
			'sss',
		),
		array( 'cagri', array( 'baslik' => 'Arsanızı birlikte gezelim.', 'metin' => 'İlk görüşme ücretsizdir.', 'gorsel' => $media['beton-golge-capraz.jpg'], 'buton_metni' => 'Görüşme iste', 'buton_url' => '#gorusme' ), 'gorusme-cagri' ),
	),
);
