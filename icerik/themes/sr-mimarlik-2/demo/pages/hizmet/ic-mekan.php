<?php
/**
 * Hizmet detay sayfası: İç mekân. Ebeveyni Hizmetler sayfasıdır (/hizmetler/ic-mekan/).
 *
 * @package Mimarl_k_2
 */

return array(
	'slug'     => 'ic-mekan',
	'baslik'   => 'İç mekân',
	'sira'     => 2,
	'ozet'     => 'Daire, ofis ve dükkân için plan, malzeme, aydınlatma ve özel mobilya.',
	'moduller' => array(
		array( 'sayfa-basi', array( 'baslik' => 'İç mekân', 'aciklama' => 'Duvarlar, ışık ve mobilya tek bir bütün; hepsini birlikte tasarlıyoruz.', 'gorsel' => $media['pembe-kemer-salon.jpg'] ), 'baslik' ),
		array(
			'metin-gorsel',
			array(
				'gorsel_konumu' => 'sol',
				'baslik'        => 'Mekânı kullanan kişinin gününden başlıyoruz.',
				'icerik'        => '<p>Sabah nerede kahve içtiğinizi, akşam hangi köşede oturduğunuzu sorarak başlıyoruz. Plan, malzeme ve ışık kararlarını bu gündelik ritme göre veriyor; mobilyaların çoğunu kendimiz çiziyoruz.</p>',
				'maddeler'      => "Yerleşim planı\nMalzeme ve renk paleti\nAydınlatma senaryosu\nÖzel mobilya ve üretim takibi\nTadilat yönetimi",
				'gorsel'        => $media['kemerli-kapi-salon.jpg'],
			),
			'kapsam',
		),
		array( 'proje-secki', array( 'baslik' => 'Bu alandaki işlerimiz', 'projeler' => array( $projeler['cihangir-dairesi'], $projeler['bomonti-yayinevi'], $projeler['kuzguncuk-bahce-lokantasi'] ), 'buton_metni' => 'Bütün projeler', 'buton_url' => '/projeler/' ), 'projeler' ),
		array(
			'sss',
			array(
				'baslik'  => 'Merak edilenler',
				'sorular' => array(
					array( 'soru' => 'Yalnız mobilya seçimi yapıyor musunuz?', 'cevap' => 'Hayır; iç mekânı plan, ışık ve malzemeyle birlikte ele alıyoruz. Küçük işlerde danışmanlık saati de verebiliyoruz.' ),
					array( 'soru' => 'Kiracıyım, tadilat yapabilir miyim?', 'cevap' => 'Sökülebilir mobilya, aydınlatma ve kaplamalarla çok şey değişebilir. Sahibiyle yapılacak yazışmada da yardımcı oluyoruz.' ),
				),
			),
			'sss',
		),
		array( 'cagri', array( 'baslik' => 'Mekânınızı birlikte düşünelim.', 'metin' => 'İlk görüşme ücretsizdir.', 'gorsel' => $media['beton-golge-capraz.jpg'], 'buton_metni' => 'Görüşme iste', 'buton_url' => '#gorusme' ), 'gorusme-cagri' ),
	),
);
