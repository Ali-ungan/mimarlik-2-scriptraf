<?php
/**
 * Ana sayfa. Modül: array( modül adı, alanlar, sayfa içi kimlik ). Görseller ve projeler $media / $projeler'den.
 *
 * @package Mimarl_k_2
 */

return array(
	'slug'     => 'anasayfa',
	'baslik'   => 'Ana sayfa',
	'sira'     => 0,
	'moduller' => array(
		array(
			'hero',
			array(
				'gorsel'      => $media['terracotta-avlu-isik.jpg'],
				'baslik'      => 'Işığı içeri davet eden yapılar.',
				'metin'       => 'Kuzguncuk\'ta, eski bir hamamın soğukluğunda çalışıyoruz. Ege\'den İstanbul\'a evler, küçük oteller ve lokantalar tasarlıyoruz.',
				'buton_metni' => 'Projelere bakın',
				'buton_url'   => '/projeler/',
				'soru'        => 'Ne yaptırmak istiyorsunuz?',
				'secenekler'  => array(
					array( 'metin' => 'Konut mimarisi' ),
					array( 'metin' => 'İç mimari, daire ya da ev' ),
					array( 'metin' => 'Ofis ya da mağaza' ),
					array( 'metin' => 'Restoran, kafe, otel' ),
					array( 'metin' => 'Henüz emin değilim' ),
				),
			),
			'kapak',
		),
		array(
			'giris',
			array(
				'baslik'      => 'Bir yapıya önce ışığın nereden gireceğine karar vererek başlıyoruz.',
				'gorsel'      => $media['maket-cephe.jpg'],
				'metin'       => '<p>Stüdyomuz, 1870\'lerden kalma bir mahalle hamamının kubbeli soğukluğunda. Gün boyu tavandaki fil gözlerinden süzülen ışığı izlerken öğrendiğimiz şey, çizdiğimiz her yapıya taşıdığımız tek kural: kalın duvar, derin gölge, doğru yerden gelen az ama etkili ışık.</p>',
				'buton_metni' => 'Stüdyomuz',
				'buton_url'   => '/hakkimizda/',
			),
			'studyo',
		),
		array(
			'proje-secki',
			array(
				'baslik'   => 'Kıyıdan şehre, son işlerimiz.',
				'projeler' => array( $projeler['kalkan-kemer-evi'], $projeler['cihangir-dairesi'], $projeler['kas-kubbe-otel'], $projeler['uchisar-kubbe-evi'] ),
			),
			'secki',
		),
		array(
			'proje-dizini',
			array(
				'baslik'      => 'Bütün projeler',
				'adet'        => 9,
				'buton_metni' => 'Projeler sayfası',
				'buton_url'   => '/projeler/',
			),
			'dizin',
		),
		array(
			'hizmetler',
			array(
				'baslik'      => 'Dört alanda çalışıyoruz.',
				'hizmetler'   => require __DIR__ . '/_hizmetler.php',
				'buton_metni' => 'Hizmetler',
				'buton_url'   => '/hizmetler/',
			),
			'hizmetler',
		),
		array( 'surec', array( 'baslik' => 'Bir projenin dört durağı.', 'aciklama' => 'Her durağın sonunda birlikte karar veriyoruz; onayınız olmadan bir sonrakine geçmiyoruz.', 'adimlar' => require __DIR__ . '/_surec.php', 'zemin' => 'koyu' ), 'surec' ),
		array( 'gorus', array( 'baslik' => 'İşverenlerimiz anlatıyor', 'gorusler' => require __DIR__ . '/_gorusler.php' ), 'gorusler' ),
		array(
			'blog-secki',
			array(
				'baslik'      => 'Işık, taş ve kireç üzerine notlar.',
				'buton_metni' => 'Bütün yazılar',
			),
			'blog',
		),
		array(
			'cagri',
			array(
				'baslik'      => 'Bir projeniz mi var? Konuşalım.',
				'metin'       => 'İlk görüşme ücretsizdir ve yaklaşık bir saat sürer. Arsa, mekân ya da yalnızca bir fikir; hangi aşamada olursanız olun.',
				'gorsel'      => $media['beton-golge-capraz.jpg'],
				'buton_metni' => 'Görüşme iste',
				'buton_url'   => '#gorusme',
			),
			'gorusme-cagri',
		),
	),
);
