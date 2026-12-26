<?php
/**
 * Temanın ScriptRaf lisans ayarı.
 *
 * @package Mimarl_k_2
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'product'      => 'sr-mimarlik-2',      // ScriptRaf'taki ürün adresi (products.slug).
	'name'         => 'Mimarlık 2',
	'version'      => '0.1.1',                  // style.css ile aynı.
	// Yerel geliştirmede wp-config.php'de define( 'SCRIPTRAF_API_URL', 'http://scriptraf.test' ); ile ezilir.
	'api'          => 'https://scriptraf.com/api/v1/licenses',
	// ScriptRaf yanıtlarını doğrulayan açık anahtar (php artisan license:keys). Gizli değildir.
	'public_key'   => '0wrHlZ+wF549udN6P2z1V9KkbM5/19/uNUW86pILp+Y=',
	'settings_url' => admin_url( 'themes.php?page=sr-mimarlik-2-lisans' ),
	'capability'   => 'manage_options',
	'notice'       => 'tema lisansı etkin değil: site yayında kalır ama sayfa modülleri düzenlenemez.',
);
