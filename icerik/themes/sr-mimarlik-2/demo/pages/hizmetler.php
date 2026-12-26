<?php
/**
 * Hizmetler sayfası: dört hizmet paneli (her biri kendi detay sayfasına gider), süreç, sorular.
 *
 * @package Mimarl_k_2
 */

return array(
	'slug'     => 'hizmetler',
	'baslik'   => 'Hizmetler',
	'sira'     => 3,
	'ozet'     => 'Yeni yapı, iç mekân, restorasyon, otel ve lokanta: dört alanda baştan sona aynı ekip.',
	'moduller' => array(
		array( 'sayfa-basi', array( 'baslik' => 'Hizmetler', 'aciklama' => 'Dört alanda çalışıyoruz. Hangisinin size uyduğundan emin değilseniz ilk görüşmede birlikte karar verelim.' ), 'baslik' ),
		array( 'hizmetler', array( 'hizmetler' => require __DIR__ . '/_hizmetler.php', 'zemin' => 'koyu' ), 'hizmetler' ),
		array( 'surec', array( 'baslik' => 'Hangi hizmet olursa olsun, aynı dört durak.', 'adimlar' => require __DIR__ . '/_surec.php' ), 'surec' ),
		array(
			'sss',
			array(
				'baslik'  => 'Sık sorulanlar',
				'sorular' => array(
					array( 'soru' => 'İlk görüşme ücretli mi?', 'cevap' => 'Hayır. İlk görüşme ücretsiz ve yaklaşık bir saat; stüdyoda, arsada ya da çevrimiçi yapabiliriz.' ),
					array( 'soru' => 'Ücreti nasıl belirliyorsunuz?', 'cevap' => 'Projenin ölçeğine ve hizmetin kapsamına göre. İlk görüşmeden sonra aşama aşama ayrılmış yazılı bir teklif gönderiyoruz.' ),
					array( 'soru' => 'İstanbul dışında çalışıyor musunuz?', 'cevap' => 'Projelerimizin yarısı Ege ve Akdeniz kıyısında. Şantiye ziyaretlerini takvime göre planlıyor, aradaki haftalarda yerel bir şefle çalışıyoruz.' ),
					array( 'soru' => 'Hizmetleri ayrı ayrı alabilir miyim?', 'cevap' => 'Evet. Yalnız iç mekân ya da yalnız restorasyon danışmanlığı da veriyoruz.' ),
				),
			),
			'sss',
		),
		array( 'cagri', array( 'baslik' => 'Hangi hizmet size uygun, birlikte bakalım.', 'metin' => 'Anlatın, ilk görüşmede yol haritasını çıkaralım.', 'gorsel' => $media['sicak-isik-doku.jpg'], 'buton_metni' => 'Görüşme iste', 'buton_url' => '#gorusme' ), 'gorusme-cagri' ),
	),
);
