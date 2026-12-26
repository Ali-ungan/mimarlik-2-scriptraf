<?php
/**
 * Hizmet detay sayfası: Restorasyon. Ebeveyni Hizmetler sayfasıdır (/hizmetler/restorasyon/).
 *
 * @package Mimarl_k_2
 */

return array(
	'slug'     => 'restorasyon',
	'baslik'   => 'Restorasyon',
	'sira'     => 3,
	'ozet'     => 'Tescilli ve eski yapılar için rölöve, koruma kurulu süreci, onarım ve yeni kullanım.',
	'moduller' => array(
		array( 'sayfa-basi', array( 'baslik' => 'Restorasyon', 'aciklama' => 'Eski yapıyı yeniden yaşatmak, onu ilk günkü haline döndürmekten daha zor ve daha güzel.', 'gorsel' => $media['kemerli-avlu.jpg'] ), 'baslik' ),
		array(
			'metin-gorsel',
			array(
				'gorsel_konumu' => 'sol',
				'baslik'        => 'Önce yapıyı dinliyoruz.',
				'icerik'        => '<p>Rölöve, malzeme analizi ve yapının tarihçesiyle başlıyoruz. Restitüsyon ve restorasyon projelerini hazırlıyor, koruma kurulu sürecini baştan sona yürütüyoruz. Uygulamada geleneksel teknikleri bilen ustalarla çalışıyoruz.</p>',
				'maddeler'      => "Rölöve ve belgeleme\nRestitüsyon ve restorasyon projesi\nKoruma kurulu süreci\nYapı ustalarıyla uygulama\nYeni kullanım önerisi",
				'gorsel'        => $media['tonoz-isik.jpg'],
			),
			'kapsam',
		),
		array( 'proje-secki', array( 'baslik' => 'Bu alandaki işlerimiz', 'projeler' => array( $projeler['cunda-avlu-evi'], $projeler['datca-tas-evi'], $projeler['uchisar-kubbe-evi'] ), 'buton_metni' => 'Bütün projeler', 'buton_url' => '/projeler/' ), 'projeler' ),
		array(
			'sss',
			array(
				'baslik'  => 'Merak edilenler',
				'sorular' => array(
					array( 'soru' => 'Kurul süreci ne kadar sürer?', 'cevap' => 'Yapının tescil grubuna ve kurulun yoğunluğuna göre üç ila dokuz ay. Takvimi baştan gerçekçi kuruyoruz.' ),
					array( 'soru' => 'Eski yapıya modern tesisat girer mi?', 'cevap' => 'Girer; ama yapının nefes almasına engel olmadan. Isıtma, nem ve yalıtım kararlarını malzemeye göre veriyoruz.' ),
				),
			),
			'sss',
		),
		array( 'cagri', array( 'baslik' => 'Eski bir yapınız mı var?', 'metin' => 'İlk görüşme ücretsizdir.', 'gorsel' => $media['beton-golge-capraz.jpg'], 'buton_metni' => 'Görüşme iste', 'buton_url' => '#gorusme' ), 'gorusme-cagri' ),
	),
);
