<?php
/**
 * İletişim sayfası.
 *
 * @package Mimarl_k_2
 */

return array(
	'slug'     => 'iletisim',
	'baslik'   => 'İletişim',
	'sira'     => 5,
	'ozet'     => 'Kuzguncuk\'taki stüdyomuzun adresi, telefonu ve iletişim formu.',
	'moduller' => array(
		array( 'sayfa-basi', array( 'baslik' => 'İletişim', 'aciklama' => 'Hamamın kapısı hafta içi açık. Uğrayın, arayın ya da yazın; bir iş günü içinde dönüyoruz.' ), 'baslik' ),
		array( 'iletisim', array( 'baslik' => 'Bize yazın', 'form' => $iletisim_form_id ?? 0, 'calisma_saatleri' => "Pazartesi–Cuma, 09.00–18.00\nCumartesi, randevuyla", 'harita_url' => 'https://maps.google.com/?q=Kuzguncuk+%C3%9Csk%C3%BCdar' ), 'iletisim' ),
	),
);
