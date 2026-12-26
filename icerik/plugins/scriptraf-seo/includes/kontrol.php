<?php
/**
 * SEO kontrolü kutusu: Google önizlemesi ve odak anahtar kelimeye göre kayıtlı içeriğin denetimi.
 * Hesap kaydedilmiş değerlerle yapılır (kaydettikten sonra güncellenir); dışarıya hiçbir veri gönderilmez.
 *
 * @package ScriptRaf_SEO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Türkçe küçük harf (I → ı, İ → i).
 *
 * @param string $text Metin.
 * @return string
 */
function srseo_kucuk( $text ) {
	return mb_strtolower( strtr( (string) $text, array( 'I' => 'ı', 'İ' => 'i' ) ), 'UTF-8' );
}

/**
 * Metinde anahtar kelime geçiyor mu (büyük/küçük harf duyarsız).
 *
 * @param string $text Metin.
 * @param string $kw   Anahtar kelime.
 * @return bool
 */
function srseo_gecer( $text, $kw ) {
	return '' !== $kw && false !== mb_strpos( srseo_kucuk( $text ), srseo_kucuk( $kw ) );
}

/**
 * Yazının okunan metni: içerik ve modüllerdeki yazılar (HTML'siz).
 *
 * @param WP_Post $post Yazı.
 * @return string
 */
function srseo_metin( $post ) {
	$parcalar = array( $post->post_content );
	$moduller = json_decode( (string) get_post_meta( $post->ID, '_sr_modules', true ), true );
	if ( is_array( $moduller ) ) {
		array_walk_recursive(
			$moduller,
			function ( $value, $key ) use ( &$parcalar ) {
				// Kimlik, modül adı ve bağlantı gibi teknik değerler metin sayılmaz.
				if ( is_string( $value ) && ! in_array( $key, array( 'id', 'module', 'url', 'buton_url', 'gorsel_konumu' ), true ) && ! preg_match( '#^(https?:)?/#', $value ) ) {
					$parcalar[] = $value;
				}
			}
		);
	}

	return trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( strip_shortcodes( implode( ' ', $parcalar ) ) ) ) );
}

/**
 * Kontroller: [durum (iyi|orta|kotu), metin].
 *
 * @param WP_Post $post Yazı.
 * @return array
 */
function srseo_kontroller( $post ) {
	$kw       = trim( (string) sr_field( 'seo_odak', $post->ID, '' ) );
	$on       = (int) get_option( 'page_on_front' ) === $post->ID; // Ana sayfanın başlığı ve açıklaması SEO ayarlarından da gelebilir.
	$baslik   = (string) sr_field( 'seo_baslik', $post->ID, $on && sr_option( 'seo_anasayfa_baslik' ) ? sr_option( 'seo_anasayfa_baslik' ) : get_the_title( $post ) );
	$aciklama = (string) sr_field( 'seo_aciklama', $post->ID, $on ? (string) sr_option( 'seo_anasayfa_aciklama', '' ) : '' );
	$metin    = srseo_metin( $post );
	$kelime   = count( preg_split( '/\s+/u', $metin, -1, PREG_SPLIT_NO_EMPTY ) );
	$giris    = implode( ' ', array_slice( preg_split( '/\s+/u', $metin, -1, PREG_SPLIT_NO_EMPTY ), 0, 120 ) );
	$bl       = mb_strlen( $baslik );
	$al       = mb_strlen( $aciklama );
	$out      = array();

	if ( '' === $kw ) {
		$out[] = array( 'orta', __( 'Odak anahtar kelime yazılmamış; kontrol yalnız uzunlukları değerlendiriyor.', 'scriptraf-seo' ) );
	} else {
		$out[] = srseo_gecer( $baslik, $kw ) ? array( 'iyi', __( 'Anahtar kelime başlıkta geçiyor.', 'scriptraf-seo' ) ) : array( 'kotu', __( 'Anahtar kelime başlıkta geçmiyor.', 'scriptraf-seo' ) );
		$out[] = srseo_gecer( $aciklama, $kw ) ? array( 'iyi', __( 'Anahtar kelime açıklamada geçiyor.', 'scriptraf-seo' ) ) : array( 'kotu', __( 'Anahtar kelime açıklamada geçmiyor.', 'scriptraf-seo' ) );
		$out[] = false !== strpos( $post->post_name, sanitize_title( $kw ) ) ? array( 'iyi', __( 'Anahtar kelime adreste geçiyor.', 'scriptraf-seo' ) ) : array( 'orta', __( 'Anahtar kelime adreste (kısa ad) geçmiyor.', 'scriptraf-seo' ) );
		$out[] = srseo_gecer( $giris, $kw ) ? array( 'iyi', __( 'Anahtar kelime içeriğin girişinde geçiyor.', 'scriptraf-seo' ) ) : array( 'orta', __( 'Anahtar kelime içeriğin ilk paragraflarında geçmiyor.', 'scriptraf-seo' ) );
		$tekrar = '' !== $metin ? substr_count( srseo_kucuk( $metin ), srseo_kucuk( $kw ) ) : 0;
		/* translators: %d: tekrar sayısı */
		$out[] = $tekrar >= 2 ? array( 'iyi', sprintf( __( 'Anahtar kelime içerikte %d kez geçiyor.', 'scriptraf-seo' ), $tekrar ) ) : array( 'orta', sprintf( __( 'Anahtar kelime içerikte %d kez geçiyor; en az 2 önerilir.', 'scriptraf-seo' ), $tekrar ) );
		$diger = get_posts(
			array(
				'post_type'    => 'any',
				'numberposts'  => 1,
				'fields'       => 'ids',
				'post__not_in' => array( $post->ID ),
				'meta_key'     => '_sr_seo_odak', // phpcs:ignore WordPress.DB.SlowDBQuery
				'meta_value'   => $kw, // phpcs:ignore WordPress.DB.SlowDBQuery
			)
		);
		if ( $diger ) {
			/* translators: %s: sayfa adı */
			$out[] = array( 'kotu', sprintf( __( 'Aynı anahtar kelime "%s" sayfasında da kullanılmış; iki sayfa birbiriyle yarışır.', 'scriptraf-seo' ), get_the_title( $diger[0] ) ) );
		}
	}

	/* translators: %d: karakter sayısı */
	$out[] = $bl >= 30 && $bl <= 60 ? array( 'iyi', sprintf( __( 'Başlık uzunluğu iyi (%d karakter).', 'scriptraf-seo' ), $bl ) ) : array( 'orta', sprintf( __( 'Başlık %d karakter; 30–60 arası önerilir.', 'scriptraf-seo' ), $bl ) );
	if ( 0 === $al ) {
		$out[] = array( 'kotu', __( 'Açıklama yazılmamış; Google sayfadan rastgele bir parça gösterir.', 'scriptraf-seo' ) );
	} else {
		/* translators: %d: karakter sayısı */
		$out[] = $al >= 120 && $al <= 160 ? array( 'iyi', sprintf( __( 'Açıklama uzunluğu iyi (%d karakter).', 'scriptraf-seo' ), $al ) ) : array( 'orta', sprintf( __( 'Açıklama %d karakter; 120–160 arası önerilir.', 'scriptraf-seo' ), $al ) );
	}
	if ( 'post' === $post->post_type ) {
		/* translators: %d: kelime sayısı */
		$out[] = $kelime >= 300 ? array( 'iyi', sprintf( __( 'İçerik %d kelime.', 'scriptraf-seo' ), $kelime ) ) : array( 'orta', sprintf( __( 'İçerik %d kelime; yazılarda en az 300 önerilir.', 'scriptraf-seo' ), $kelime ) );
	}
	$out[] = has_post_thumbnail( $post ) || sr_field( 'seo_gorsel', $post->ID ) ? array( 'iyi', __( 'Paylaşım görseli var.', 'scriptraf-seo' ) ) : array( 'orta', __( 'Öne çıkan ya da paylaşım görseli yok; varsayılan görsel kullanılır.', 'scriptraf-seo' ) );
	if ( sr_field( 'seo_gizle', $post->ID ) ) {
		$out[] = array( 'kotu', __( 'Bu sayfa arama motorlarından gizli (Gelişmiş sekmesi).', 'scriptraf-seo' ) );
	}

	return $out;
}

add_action(
	'add_meta_boxes',
	function ( $post_type ) {
		if ( ! in_array( $post_type, array_diff( get_post_types( array( 'public' => true ) ), array( 'attachment' ) ), true ) ) {
			return;
		}
		add_meta_box(
			'srseo-kontrol',
			__( 'SEO kontrolü', 'scriptraf-seo' ),
			function ( $post ) {
				if ( 'auto-draft' === $post->post_status ) {
					echo '<p>' . esc_html__( 'Kaydettikten sonra burada Google önizlemesi ve kontrol listesi görünür.', 'scriptraf-seo' ) . '</p>';
					return;
				}
				$sep      = (string) sr_option( 'seo_ayrac', '|' );
				$on       = (int) get_option( 'page_on_front' ) === $post->ID;
				$aciklama = (string) sr_field( 'seo_aciklama', $post->ID, $on ? (string) sr_option( 'seo_anasayfa_aciklama', '' ) : '' );
				$aciklama = '' !== $aciklama ? $aciklama : srseo_trim( has_excerpt( $post ) ? $post->post_excerpt : srseo_metin( $post ) );
				$kontrol  = srseo_kontroller( $post );
				$iyi      = count( array_filter( $kontrol, fn( $k ) => 'iyi' === $k[0] ) );

				echo '<div class="srseo-onizleme"><span class="srseo-onizleme__url">' . esc_html( preg_replace( '#^https?://#', '', (string) get_permalink( $post ) ) ) . '</span>';
				echo '<span class="srseo-onizleme__baslik">' . esc_html( mb_strimwidth( wp_strip_all_tags( (string) sr_field( 'seo_baslik', $post->ID, $on ? (string) sr_option( 'seo_anasayfa_baslik', get_bloginfo( 'name' ) . ' ' . $sep . ' ' . get_bloginfo( 'description' ) ) : get_the_title( $post ) . ' ' . $sep . ' ' . get_bloginfo( 'name' ) ) ), 0, 64, '…' ) ) . '</span>';
				echo '<span class="srseo-onizleme__aciklama">' . esc_html( mb_strimwidth( $aciklama, 0, 160, '…' ) ) . '</span></div>';
				/* translators: 1: geçen, 2: toplam */
				echo '<p class="srseo-ozet">' . esc_html( sprintf( __( '%1$d / %2$d kontrol iyi', 'scriptraf-seo' ), $iyi, count( $kontrol ) ) ) . '</p><ul class="srseo-liste">';
				foreach ( $kontrol as $k ) {
					echo '<li class="srseo-' . esc_attr( $k[0] ) . '">' . esc_html( $k[1] ) . '</li>';
				}
				echo '</ul>';
			},
			$post_type,
			'side',
			'default'
		);
	}
);

add_action(
	'admin_head',
	function () {
		$screen = get_current_screen();
		if ( ! $screen || 'post' !== $screen->base ) {
			return;
		}
		echo '<style>
.srseo-onizleme{display:grid;gap:2px;padding:10px 12px;border:1px solid #e3e6ea;border-radius:8px;background:#fff;font-family:Arial,sans-serif}
.srseo-onizleme__url{color:#4d5156;font-size:12px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.srseo-onizleme__baslik{color:#1a0dab;font-size:16px;line-height:1.3}
.srseo-onizleme__aciklama{color:#4d5156;font-size:12.5px;line-height:1.45}
.srseo-ozet{margin:12px 0 6px;font-weight:600}
.srseo-liste{margin:0}
.srseo-liste li{position:relative;margin:0;padding:5px 0 5px 18px;border-top:1px solid #f0f0f1;font-size:12.5px;line-height:1.45}
.srseo-liste li::before{content:"";position:absolute;left:2px;top:10px;width:8px;height:8px;border-radius:50%}
.srseo-iyi::before{background:#2f9e6a}.srseo-orta::before{background:#dba617}.srseo-kotu::before{background:#d63638}
</style>';
	}
);
