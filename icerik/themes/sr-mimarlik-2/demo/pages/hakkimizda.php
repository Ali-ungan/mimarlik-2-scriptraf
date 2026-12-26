<?php
/**
 * Hakkımızda sayfası.
 *
 * @package Mimarl_k_2
 */

return array(
	'slug'     => 'hakkimizda',
	'baslik'   => 'Hakkımızda',
	'sira'     => 2,
	'ozet'     => 'Kuzguncuk\'ta, eski bir hamam binasında çalışan mimarlık ve iç mimarlık stüdyosu.',
	'moduller' => array(
		array( 'sayfa-basi', array( 'baslik' => 'Bir hamamın kubbesi altında çalışıyoruz.', 'aciklama' => '2016\'da kurulduk. 2019\'dan beri Kuzguncuk\'ta, onardığımız eski bir mahalle hamamının soğukluğundayız.', 'gorsel' => $media['yuvarlak-isiklik.jpg'] ), 'baslik' ),
		array(
			'giris',
			array(
				'baslik' => 'Yapıyı ışık, gölge ve malzeme üzerinden düşünüyoruz; biçim bunların sonucu.',
				'gorsel' => $media['maket-ahsap.jpg'],
				'metin'  => '<p>Hamamı onarırken öğrendik: kalın bir duvar, küçük bir delik ve doğru bir eğim, bir mekânı herhangi bir dekorasyondan daha çok değiştiriyor. O yüzden ilk eskizden önce güneşin yolunu, rüzgârı ve yerin malzemesini çalışıyoruz.</p><p>Stüdyoda beş mimar, iki iç mimar ve bir maket ustası var. Aynı anda en fazla yedi proje alıyoruz.</p>',
			),
			'yaklasim',
		),
		array(
			'metin-gorsel',
			array(
				'gorsel_konumu' => 'sag',
				'baslik'        => 'Ustalarla aynı masada.',
				'icerik'        => '<p>Taş ustaları, kireç ustaları, marangozlar ve demirciler. Çizimlerimizin çoğu onlarla konuşarak son halini alıyor; birçoğuyla on yıla yakın zamandır birlikte çalışıyoruz.</p>',
				'maddeler'      => "Mimarlar Odası kayıtlı\n70'ten fazla tamamlanmış proje\nEge, Akdeniz ve İstanbul'da şantiyeler\nKoruma kurulu deneyimi",
				'gorsel'        => $media['cizim-masa.jpg'],
				'buton_metni'   => 'Projelerimiz',
				'buton_url'     => '/projeler/',
				'zemin'         => 'acik',
			),
			'ekip',
		),
		array( 'surec', array( 'baslik' => 'Nasıl çalışıyoruz?', 'adimlar' => require __DIR__ . '/_surec.php', 'zemin' => 'koyu' ), 'surec' ),
		array( 'gorus', array( 'baslik' => 'İşverenlerimiz anlatıyor', 'gorusler' => require __DIR__ . '/_gorusler.php', 'zemin' => 'acik' ), 'gorusler' ),
		array( 'cagri', array( 'baslik' => 'Stüdyoya kahveye gelin.', 'metin' => 'Hamamın kubbesi altında, maket masasının başında tanışalım.', 'gorsel' => $media['tonoz-isik.jpg'], 'buton_metni' => 'Görüşme iste', 'buton_url' => '#gorusme' ), 'gorusme-cagri' ),
	),
);
