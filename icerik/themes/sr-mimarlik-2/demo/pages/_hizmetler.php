<?php
/**
 * Ortak demo verisi: hizmet panelleri (anasayfa ve hizmetler). Detay sayfaları (pages/hizmet/) run.php'de
 * önce kurulur; kimlikleri $hizmet_sayfalari'ndadır.
 *
 * @package Mimarl_k_2
 */

$hizmet_sayfasi = fn( $slug ) => $hizmet_sayfalari[ $slug ] ?? 0;

return array(
	array( 'baslik' => 'Yeni yapı', 'metin' => 'Konut, yazlık ve küçük ölçekli otel: arsa analizinden anahtar teslimine bütün mimari süreç.', 'gorsel' => $media['havuzlu-tas-ev.jpg'], 'sayfa' => $hizmet_sayfasi( 'yeni-yapi' ) ),
	array( 'baslik' => 'İç mekân', 'metin' => 'Daire, ofis ve dükkân: plan, malzeme, aydınlatma ve özel mobilya.', 'gorsel' => $media['pembe-kemer-salon.jpg'], 'sayfa' => $hizmet_sayfasi( 'ic-mekan' ) ),
	array( 'baslik' => 'Restorasyon', 'metin' => 'Tescilli ve eski yapılar: rölöve, koruma kurulu süreci, onarım ve yeni kullanım.', 'gorsel' => $media['kemerli-avlu.jpg'], 'sayfa' => $hizmet_sayfasi( 'restorasyon' ) ),
	array( 'baslik' => 'Otel ve lokanta', 'metin' => 'Butik otel, lokanta ve kafe: işletmeyle birlikte, misafirin gününe göre kurulan mekânlar.', 'gorsel' => $media['yesil-lokanta.jpg'], 'sayfa' => $hizmet_sayfasi( 'otel-ve-lokanta' ) ),
);
