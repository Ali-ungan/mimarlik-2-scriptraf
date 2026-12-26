<?php
/**
 * Projeler sayfası: sayfa başı ve süzgeçli proje listesi.
 *
 * @package Mimarl_k_2
 */

return array(
	'slug'     => 'projeler',
	'baslik'   => 'Projeler',
	'sira'     => 1,
	'ozet'     => 'Evler, oteller, lokantalar ve restorasyonlar. Türe ve duruma göre süzebilirsiniz.',
	'moduller' => array(
		array( 'sayfa-basi', array( 'baslik' => 'Projeler', 'aciklama' => 'Kıyıdaki evlerden şehirdeki dairelere, kubbeli otellerden bahçe lokantalarına.' ), 'baslik' ),
		array( 'proje-listesi', array( 'adet' => 6 ), 'liste' ),
	),
);
