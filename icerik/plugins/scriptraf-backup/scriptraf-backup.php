<?php
/**
 * Plugin Name:       ScriptRaf Yedek
 * Description:       Sitenizin bütün dosyalarını ve veritabanını tek bir ZIP dosyası olarak yedekler. Yedeği bilgisayarınıza indirirsiniz; geri yüklemek ya da siteyi başka bir sunucuya taşımak için ZIP'i açıp siteyi ziyaret etmeniz yeterli, kurulum ekranı sizi yönlendirir.
 * Version:           1.0.0
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            ScriptRaf
 * Author URI:        https://scriptraf.com
 * License:           GPL-2.0-or-later
 * Text Domain:       scriptraf-backup
 * Update URI:        https://scriptraf.com/scriptraf-backup
 *
 * Yedek, ScriptRaf kurulum paketiyle aynı biçimdedir: WordPress dosyaları + kurulum/ (sihirbaz, veritabanı, paket.php)
 * + sihirbaza yönlendiren geçici wp-config.php. Gerçek wp-config.php (veritabanı parolası) yedeğe girmez.
 * Satılan ürünün kurulum paketi de bu motorla üretilir (tür "kurulum", skill: assets/tools/paket-uret.php).
 *
 * @package ScriptRaf_Backup
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'SRBK_DIR', __DIR__ . '/' );
define( 'SRBK_SAKLA', 3 ); // Panelde tutulan yedek sayısı; yenisi alınınca en eskisi silinir.

require_once SRBK_DIR . 'includes/motor.php';

if ( is_admin() ) {
	require_once SRBK_DIR . 'includes/ekran.php';
}
