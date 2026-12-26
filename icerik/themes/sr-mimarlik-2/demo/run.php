<?php
/**
 * Demo içeriğini kurar: tema, site adı, kalıcı bağlantılar, görseller, proje türleri, projeler, blog yazıları,
 * formlar, sayfalar, ayarlar.
 * Tekrar çalıştırılabilir: kayıtları slug'a, görselleri dosya adına göre bulur ve günceller.
 * Çalıştırma: wp eval-file icerik/themes/sr-mimarlik-2/demo/run.php
 *
 * @package Mimarl_k_2
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once ABSPATH . 'wp-admin/includes/media.php';
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/image.php';

$dir = __DIR__;

if ( 'sr-mimarlik-2' !== get_stylesheet() ) {
	switch_theme( 'sr-mimarlik-2' );
	// Tema bu istekte yeni etkinleşti; init çoktan geçti, yazı türleri elle kaydedilir.
	require_once get_theme_file_path( 'inc/post-types.php' );
	mimar2_register_types();
}
update_option( 'blogname', 'Scriptraf Mimarlık' );
update_option( 'blogdescription', 'Mimarlık ve iç mimarlık stüdyosu' );
// Blog yazıları ve arşivleri /blog/ altında: /blog/yazi/, /blog/kategori/rehber/, /blog/etiket/konut/, /blog/2026/11/.
// Sayfalar (/hakkimizda/), projeler (/proje/…/) ve proje türleri (/projeler/konut/) önekten etkilenmez.
global $wp_rewrite;
$wp_rewrite->set_permalink_structure( '/blog/%postname%/' );
$wp_rewrite->set_category_base( 'blog/kategori' );
$wp_rewrite->set_tag_base( 'blog/etiket' );
update_option( 'posts_per_page', 4 ); // Blog listesi sayfa başına 4 yazı: demoda sayfalama görünür. ("Diğer yazılar" ayrı: en fazla 15.)
update_option( 'default_comment_status', 'closed' );
// Adres çevirileri (scriptraf-languages, Diller › Adres çevirileri): asıl adlar Türkçe, İngilizce karşılıkları hazır.
// Yeni bir dil eklenirse onun karşılıkları panelden yazılır.
update_option(
	'srl_slugs',
	array(
		'en' => array(
			'proje'         => 'project',
			'projeler'      => 'projects',
			'blog/kategori' => 'blog/category',
			'blog/etiket'   => 'blog/tag',
		),
	)
);

/**
 * Fotoğrafın yerine aynı oranda sade yer tutucu üretir: satılan pakette stok fotoğraf yoktur (Unsplash Lisansı
 * yeniden satışa izin vermez). Taş tonunda düz zemin ve iki ince çizgi; ton ve çizgilerin yeri dosya adından gelir,
 * sayfa tekdüze görünmez. En geniş kenar 1600px.
 *
 * @param string $file Dosya adı.
 * @param int    $w    Asıl genişlik.
 * @param int    $h    Asıl yükseklik.
 * @return string Geçici JPEG dosyasının yolu.
 */
function mimar2_demo_yer_tutucu( $file, $w, $h ) {
	$olcek  = min( 1, 1600 / max( 1, $w, $h ) );
	$w      = max( 1, (int) round( $w * $olcek ) );
	$h      = max( 1, (int) round( $h * $olcek ) );
	$tohum  = abs( crc32( $file ) );
	$tonlar = array( array( 236, 234, 229 ), array( 226, 224, 218 ), array( 214, 211, 204 ), array( 200, 197, 189 ) );
	$ton    = $tonlar[ $tohum % 4 ];
	$img    = imagecreatetruecolor( $w, $h );
	imagefill( $img, 0, 0, imagecolorallocate( $img, $ton[0], $ton[1], $ton[2] ) );
	$cizgi  = imagecolorallocate( $img, $ton[0] - 30, $ton[1] - 30, $ton[2] - 30 );
	$ufuk   = (int) ( $h * ( 0.55 + ( ( $tohum >> 3 ) % 20 ) / 100 ) );
	$dikey  = (int) ( $w * ( 0.3 + ( ( $tohum >> 8 ) % 40 ) / 100 ) );
	imagesetthickness( $img, max( 1, (int) round( max( $w, $h ) / 800 ) ) );
	imageline( $img, 0, $ufuk, $w, $ufuk, $cizgi );
	imageline( $img, $dikey, 0, $dikey, $ufuk, $cizgi );
	$tmp = wp_tempnam( $file );
	imagejpeg( $img, $tmp, 85 );
	imagedestroy( $img );

	return $tmp;
}

/**
 * Demo görselini ortam kütüphanesine bir kez yükler (dosya adına göre bulur). Fotoğraf yoksa (satılan paket) ya da
 * SCRIPTRAF_DEMO_YER_TUTUCU tanımlıysa aynı ölçüde yer tutucu yüklenir; alternatif metin ve kayıt adı değişmez.
 *
 * @param string $file demo/media içindeki dosya adı.
 * @param string $alt  Alternatif metin.
 * @param int    $w    Asıl genişlik (yer tutucunun oranı).
 * @param int    $h    Asıl yükseklik.
 * @return int Ek kimliği.
 */
function mimar2_demo_media( $file, $alt, $w = 1600, $h = 1067 ) {
	$found = get_posts(
		array(
			'post_type'   => 'attachment',
			'post_status' => 'inherit',
			'meta_key'    => '_mimar_demo',
			'meta_value'  => $file,
			'fields'      => 'ids',
			'numberposts' => 1,
		)
	);
	if ( $found ) {
		update_post_meta( $found[0], '_wp_attachment_image_alt', $alt );
		return (int) $found[0];
	}
	$kaynak = __DIR__ . '/media/' . $file;
	$foto   = 'jpg' === pathinfo( $file, PATHINFO_EXTENSION );
	if ( is_readable( $kaynak ) && ! ( $foto && defined( 'SCRIPTRAF_DEMO_YER_TUTUCU' ) && SCRIPTRAF_DEMO_YER_TUTUCU ) ) {
		$tmp = wp_tempnam( $file );
		copy( $kaynak, $tmp );
	} else {
		$tmp = mimar2_demo_yer_tutucu( $file, $w, $h );
	}
	$id = media_handle_sideload( array( 'name' => $file, 'tmp_name' => $tmp ), 0, $alt );
	if ( is_wp_error( $id ) ) {
		throw new RuntimeException( $file . ': ' . $id->get_error_message() ); // phpcs:ignore WordPress.Security.EscapeOutput
	}
	update_post_meta( $id, '_mimar_demo', $file );
	update_post_meta( $id, '_wp_attachment_image_alt', $alt );

	return (int) $id;
}

/**
 * Yazıyı slug'a göre oluşturur ya da günceller.
 *
 * @param array $post wp_insert_post dizisi (post_name zorunlu).
 * @return int
 */
function mimar2_demo_post( $post ) {
	// Alt sayfa (hizmet detayı) tam yolundan bulunur: ebeveyn/slug.
	$yol   = ! empty( $post['post_parent'] ) ? get_page_uri( $post['post_parent'] ) . '/' . $post['post_name'] : $post['post_name'];
	$found = get_page_by_path( $yol, OBJECT, $post['post_type'] );
	if ( $found ) {
		$post['ID'] = $found->ID;
	}
	$post['post_status'] = 'publish';

	return (int) wp_insert_post( wp_slash( $post ) );
}

// Görseller.
$media = array();
foreach ( require $dir . '/media.php' as $file => $bilgi ) {
	$media[ $file ] = mimar2_demo_media( $file, $bilgi[0], $bilgi[1], $bilgi[2] );
}
// Marka görselleri (ScriptRaf logoları, site simgesi): pakete girer. Kütüphanede varsa (geliştirme sitesi) dokunulmaz.
foreach ( array( 'scriptraf-logo.svg', 'scriptraf-logo-beyaz.svg', 'scriptraf-simge.png' ) as $file ) {
	$var            = get_posts( array( 'post_type' => 'attachment', 'post_status' => 'inherit', 'numberposts' => 1, 'fields' => 'ids', 'meta_query' => array( array( 'key' => '_wp_attached_file', 'value' => $file, 'compare' => 'LIKE' ) ) ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
	$media[ $file ] = $var ? (int) $var[0] : mimar2_demo_media( $file, 'ScriptRaf' );
}
if ( ! get_option( 'site_icon' ) ) {
	update_option( 'site_icon', $media['scriptraf-simge.png'] );
}

// Proje türleri ve projeler.
$turler = array();
$tur_tanimlari = array(
	'konut'     => array( 'Konut', 'Kıyıda yazlıklar, köyde taş evler, şehirde daireler: ışığa ve iklime göre çizilen evlerimiz.' ),
	'ticari'    => array( 'Ticari', 'Butik oteller, lokantalar ve ofisler: misafirin ve çalışanın gününe göre kurulan mekânlar.' ),
	'ic-mimari' => array( 'İç mimari', 'Plan, malzeme, aydınlatma ve özel mobilyayla baştan kurduğumuz iç mekânlar.' ),
);
foreach ( $tur_tanimlari as $slug => $tanim ) {
	$term = term_exists( $slug, 'proje_turu' );
	$term = $term ? $term : wp_insert_term( $tanim[0], 'proje_turu', array( 'slug' => $slug ) );
	wp_update_term( (int) $term['term_id'], 'proje_turu', array( 'name' => $tanim[0], 'description' => $tanim[1] ) );
	$turler[ $slug ] = (int) $term['term_id'];
}
// Önceki demo sürümünün türü.
$eski = get_term_by( 'slug', 'mimari', 'proje_turu' );
if ( $eski ) {
	wp_delete_term( $eski->term_id, 'proje_turu' );
}

$projeler = array();
foreach ( require $dir . '/posts/projeler.php' as $order => $proje ) {
	$id = mimar2_demo_post(
		array(
			'post_type'    => 'proje',
			'post_name'    => $proje['slug'],
			'post_title'   => $proje['baslik'],
			'post_excerpt' => $proje['ozet'],
			'post_content' => $proje['icerik'],
			'menu_order'   => $order,
		)
	);
	set_post_thumbnail( $id, $media[ $proje['kapak'] ] );
	wp_set_object_terms( $id, array_map( fn( $t ) => $turler[ $t ], $proje['tur'] ), 'proje_turu' );
	update_post_meta( $id, '_sr_isveren', $proje['isveren'] );
	update_post_meta( $id, '_sr_kapsam', $proje['kapsam'] );
	update_post_meta( $id, '_sr_konum', $proje['konum'] );
	update_post_meta( $id, '_sr_yil', $proje['yil'] );
	update_post_meta( $id, '_sr_alan', $proje['alan'] );
	update_post_meta( $id, '_sr_durum', $proje['durum'] );
	update_post_meta( $id, '_sr_galeri', array_map( fn( $f ) => $media[ $f ], $proje['galeri'] ) );
	$projeler[ $proje['slug'] ] = $id;
}

// Blog yazıları: kategoriler, etiketler, kapak ve tarih.
$yazilar = array();
foreach ( require $dir . '/posts/yazilar.php' as $yazi ) {
	$kategoriler = array();
	foreach ( $yazi['kategori'] as $slug => $name ) {
		$term          = term_exists( $slug, 'category' );
		$term          = $term ? $term : wp_insert_term( $name, 'category', array( 'slug' => $slug ) );
		$kategoriler[] = (int) $term['term_id'];
	}
	$id = mimar2_demo_post(
		array(
			'post_type'     => 'post',
			'post_name'     => $yazi['slug'],
			'post_title'    => $yazi['baslik'],
			'post_excerpt'  => $yazi['ozet'],
			'post_content'  => $yazi['icerik'],
			'post_date'     => $yazi['tarih'] . ' 10:00:00',
			'post_category' => $kategoriler,
			'tags_input'    => $yazi['etiketler'],
		)
	);
	set_post_thumbnail( $id, $media[ $yazi['kapak'] ] );
	$yazilar[] = $id;
}
// Kurulumdaki örnek yazı ve boş kalan "Genel" kategorisi demoda görünmez.
$ornek = get_page_by_path( 'hello-world', OBJECT, 'post' ) ?: get_page_by_path( 'merhaba-dunya', OBJECT, 'post' );
if ( $ornek ) {
	wp_trash_post( $ornek->ID );
}
$genel = get_category( (int) get_option( 'default_category' ) );
if ( $genel && ! is_wp_error( $genel ) ) {
	$rehber = get_category_by_slug( 'rehber' );
	if ( $rehber ) {
		update_option( 'default_category', $rehber->term_id );
		wp_delete_term( $genel->term_id, 'category' );
	}
}

// Formlar (scriptraf-forms): görüşme penceresi ve İletişim sayfası.
global $wpdb;
$table = $wpdb->prefix . 'sr_forms';

/**
 * Formu başlığına göre oluşturur ya da günceller.
 *
 * @param array $form Satır.
 * @return int
 */
$mimar2_demo_form = function ( $form ) use ( $wpdb, $table ) {
	$form['updated_at'] = current_time( 'mysql' );
	$id                 = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$table} WHERE title = %s", $form['title'] ) ); // phpcs:ignore WordPress.DB
	if ( $id ) {
		$wpdb->update( $table, $form, array( 'id' => $id ) ); // phpcs:ignore WordPress.DB
		return $id;
	}
	$wpdb->insert( $table, $form + array( 'created_at' => current_time( 'mysql' ), 'send_autoreply' => 0 ) ); // phpcs:ignore WordPress.DB
	return (int) $wpdb->insert_id;
};
$form_id          = $mimar2_demo_form(
	array(
		'title'           => 'Görüşme formu',
		'form_html'       => file_get_contents( $dir . '/gorusme-formu.html' ),
		'success_message' => 'Teşekkürler. Bir iş günü içinde sizi arayıp görüşme için gün belirleyeceğiz.',
	)
);
$iletisim_form_id = $mimar2_demo_form(
	array(
		'title'           => 'İletişim formu',
		'form_html'       => file_get_contents( $dir . '/iletisim-formu.html' ),
		'success_message' => 'Mesajınız bize ulaştı. Bir iş günü içinde dönüyoruz.',
	)
);

// Sayfalar. Önce Hizmetler'in alt sayfaları (pages/hizmet/): ana sayfa ve Hizmetler panelleri onlara bağlanır.
$sayfalar          = array();
$hizmet_sayfalari  = array();
$hizmetler_sayfasi = mimar2_demo_post( array( 'post_type' => 'page', 'post_name' => 'hizmetler', 'post_title' => 'Hizmetler' ) );
$dosyalar          = array_merge( glob( $dir . '/pages/hizmet/*.php' ), glob( $dir . '/pages/*.php' ) );
foreach ( $dosyalar as $file ) {
	if ( '_' === basename( $file )[0] ) {
		continue; // Ortak veri dosyası (_surec.php), sayfa değil.
	}
	$alt   = 'hizmet' === basename( dirname( $file ) );
	$sayfa = require $file;
	$id    = mimar2_demo_post(
		array(
			'post_type'    => 'page',
			'post_name'    => $sayfa['slug'],
			'post_title'   => $sayfa['baslik'],
			'post_content' => $sayfa['icerik'] ?? '',
			'post_excerpt' => $sayfa['ozet'] ?? '',
			'menu_order'   => $sayfa['sira'] ?? 0,
			'post_parent'  => $alt ? $hizmetler_sayfasi : 0,
		)
	);
	if ( $alt ) {
		$hizmet_sayfalari[ $sayfa['slug'] ] = $id;
	}
	$moduller = array();
	foreach ( $sayfa['moduller'] ?? array() as $i => $modul ) {
		$moduller[] = array(
			'id'     => $modul[2] ?? 'm_' . substr( md5( $sayfa['slug'] . $i . $modul[0] ), 0, 6 ),
			'module' => $modul[0],
			'hidden' => false,
			'data'   => $modul[1],
		);
	}
	update_post_meta( $id, '_sr_modules', wp_slash( wp_json_encode( $moduller, JSON_UNESCAPED_UNICODE ) ) );
	if ( ! $alt ) {
		$sayfalar[ $sayfa['slug'] ] = $id;
	}
}
update_option( 'show_on_front', 'page' );
update_option( 'page_on_front', $sayfalar['anasayfa'] );
update_option( 'page_for_posts', $sayfalar['blog'] );

// Ayarlar.
foreach ( require $dir . '/settings.php' as $sayfa => $degerler ) {
	update_option( 'sr_settings_' . $sayfa, $degerler, 'genel' === $sayfa );
}

flush_rewrite_rules();
echo 'Demo kuruldu: ' . count( $media ) . ' görsel, ' . count( $projeler ) . ' proje, ' . count( $yazilar ) . ' yazı, ' . count( $sayfalar ) . ' sayfa, ' . count( $hizmet_sayfalari ) . " hizmet sayfası, formlar #{$form_id} #{$iletisim_form_id}.\n";
