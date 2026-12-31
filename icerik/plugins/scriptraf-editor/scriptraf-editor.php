<?php
/**
 * Plugin Name:       ScriptRaf Metin Editörü
 * Description:       Yazı alanlarına başlık, renk, yazı boyutu, hizalama ve tablo düğmeleri ekler. Düğmeleri Ayarlar › Metin editörü ekranından seçebilirsiniz.
 * Version:           1.1.0
 * Requires at least: 6.4
 * Requires PHP:      7.4
 * Author:            ScriptRaf
 * Author URI:        https://scriptraf.com
 * License:           GPL-2.0-or-later
 * Text Domain:       scriptraf-editor
 * Update URI:        https://scriptraf.com/scriptraf-editor
 *
 * @package ScriptRaf_Editor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Kullanılabilir düğmeler: TinyMCE adı → [etiket, dashicon ('' ise etiket yazılır)].
 *
 * @return array
 */
function sre_buttons() {
	return array(
		'formatselect'   => array( __( 'Başlık ve paragraf', 'scriptraf-editor' ), '' ),
		'fontsizeselect' => array( __( 'Yazı boyutu', 'scriptraf-editor' ), '' ),
		'bold'           => array( __( 'Kalın', 'scriptraf-editor' ), 'editor-bold' ),
		'italic'         => array( __( 'Eğik', 'scriptraf-editor' ), 'editor-italic' ),
		'underline'      => array( __( 'Altı çizili', 'scriptraf-editor' ), 'editor-underline' ),
		'strikethrough'  => array( __( 'Üstü çizili', 'scriptraf-editor' ), 'editor-strikethrough' ),
		'forecolor'      => array( __( 'Yazı rengi', 'scriptraf-editor' ), 'editor-textcolor' ),
		'backcolor'      => array( __( 'Zemin rengi', 'scriptraf-editor' ), 'art' ),
		'bullist'        => array( __( 'Madde listesi', 'scriptraf-editor' ), 'editor-ul' ),
		'numlist'        => array( __( 'Numaralı liste', 'scriptraf-editor' ), 'editor-ol' ),
		'outdent'        => array( __( 'Girintiyi azalt', 'scriptraf-editor' ), 'editor-outdent' ),
		'indent'         => array( __( 'Girintiyi artır', 'scriptraf-editor' ), 'editor-indent' ),
		'alignleft'      => array( __( 'Sola hizala', 'scriptraf-editor' ), 'editor-alignleft' ),
		'aligncenter'    => array( __( 'Ortala', 'scriptraf-editor' ), 'editor-aligncenter' ),
		'alignright'     => array( __( 'Sağa hizala', 'scriptraf-editor' ), 'editor-alignright' ),
		'alignjustify'   => array( __( 'İki yana yasla', 'scriptraf-editor' ), 'editor-justify' ),
		'link'           => array( __( 'Bağlantı ekle', 'scriptraf-editor' ), 'admin-links' ),
		'unlink'         => array( __( 'Bağlantıyı kaldır', 'scriptraf-editor' ), 'editor-unlink' ),
		'wp_add_media'   => array( __( 'Görsel ekle', 'scriptraf-editor' ), 'admin-media' ),
		'srtable'        => array( __( 'Tablo', 'scriptraf-editor' ), 'editor-table' ),
		'blockquote'     => array( __( 'Alıntı', 'scriptraf-editor' ), 'editor-quote' ),
		'hr'             => array( __( 'Yatay çizgi', 'scriptraf-editor' ), 'minus' ),
		'charmap'        => array( __( 'Özel karakter', 'scriptraf-editor' ), 'editor-customchar' ),
		'superscript'    => array( __( 'Üst simge', 'scriptraf-editor' ), '' ),
		'subscript'      => array( __( 'Alt simge', 'scriptraf-editor' ), '' ),
		'pastetext'      => array( __( 'Düz metin olarak yapıştır', 'scriptraf-editor' ), 'editor-paste-text' ),
		'removeformat'   => array( __( 'Biçimi temizle', 'scriptraf-editor' ), 'editor-removeformatting' ),
		'undo'           => array( __( 'Geri al', 'scriptraf-editor' ), 'undo' ),
		'redo'           => array( __( 'Yinele', 'scriptraf-editor' ), 'redo' ),
		'fullscreen'     => array( __( 'Tam ekran', 'scriptraf-editor' ), 'fullscreen-alt' ),
	);
}

/**
 * Gelen satırları temizler: yalnız bilinen düğmeler, her biri bir kez.
 *
 * @param mixed $rows [ 1 => 'bold,italic' | array, 2 => … ].
 * @return array [ string[], string[] ]
 */
function sre_clean_rows( $rows ) {
	$rows = is_array( $rows ) ? array_values( $rows ) : array();
	$seen = array();
	$out  = array( array(), array() );
	foreach ( array( 0, 1 ) as $i ) {
		$row = $rows[ $i ] ?? array();
		foreach ( is_array( $row ) ? $row : explode( ',', (string) $row ) as $button ) {
			if ( is_string( $button ) && isset( sre_buttons()[ $button ] ) && ! isset( $seen[ $button ] ) ) {
				$seen[ $button ] = true;
				$out[ $i ][]     = $button;
			}
		}
	}

	return $out;
}

/**
 * Araç çubuğunun iki satırı.
 *
 * @return array [ string[], string[] ]
 */
function sre_rows() {
	$rows = sre_clean_rows( get_option( 'sre_toolbar' ) );

	return array_filter( $rows ) ? $rows : array(
		array( 'formatselect', 'bold', 'italic', 'underline', 'forecolor', 'bullist', 'numlist', 'alignleft', 'aligncenter', 'alignright', 'link', 'unlink', 'wp_add_media' ),
		array( 'fontsizeselect', 'strikethrough', 'backcolor', 'srtable', 'blockquote', 'hr', 'outdent', 'indent', 'charmap', 'removeformat', 'undo', 'redo', 'fullscreen' ),
	);
}

/**
 * Editörün ortak ayarları (yazı editörü ve modül alanları).
 *
 * @return array
 */
function sre_settings() {
	return array(
		// Başlık 1 yok: sayfada tek H1 olur, onu tema basar.
		'block_formats'        => __( 'Paragraf', 'scriptraf-editor' ) . '=p;' . __( 'Başlık 2', 'scriptraf-editor' ) . '=h2;' . __( 'Başlık 3', 'scriptraf-editor' ) . '=h3;' . __( 'Başlık 4', 'scriptraf-editor' ) . '=h4',
		'fontsize_formats'     => '14px 16px 18px 20px 24px 32px 40px',
		'wordpress_adv_hidden' => false, // İkinci satır her zaman görünür.
		'srtable_labels'       => array(
			'table'     => __( 'Tablo', 'scriptraf-editor' ),
			/* translators: %d: sütun sayısı */
			'insert'    => __( '%d sütunlu tablo ekle', 'scriptraf-editor' ),
			'heading'   => __( 'Başlık', 'scriptraf-editor' ),
			'rowBefore' => __( 'Üstüne satır ekle', 'scriptraf-editor' ),
			'rowAfter'  => __( 'Altına satır ekle', 'scriptraf-editor' ),
			'colBefore' => __( 'Soluna sütun ekle', 'scriptraf-editor' ),
			'colAfter'  => __( 'Sağına sütun ekle', 'scriptraf-editor' ),
			'rowDelete' => __( 'Satırı sil', 'scriptraf-editor' ),
			'colDelete' => __( 'Sütunu sil', 'scriptraf-editor' ),
			'delete'    => __( 'Tabloyu sil', 'scriptraf-editor' ),
		),
	);
}

/**
 * Tablo eklentisinin adresi.
 *
 * @return string
 */
function sre_table_url() {
	return plugins_url( 'assets/table.js', __FILE__ ) . '?ver=' . filemtime( __DIR__ . '/assets/table.js' );
}

// Yazı editörü. Öncelik 5: başka eklentilerin eklediği düğmeler sona gelir, kaybolmaz.
add_filter( 'mce_buttons', fn() => sre_rows()[0], 5 );
add_filter( 'mce_buttons_2', fn() => sre_rows()[1], 5 );
add_filter( 'mce_external_plugins', fn( $plugins ) => array( 'srtable' => sre_table_url() ) + (array) $plugins );
add_filter(
	'tiny_mce_before_init',
	function ( $init ) {
		$settings                   = sre_settings();
		$settings['srtable_labels'] = wp_json_encode( $settings['srtable_labels'] );

		return array_merge( $init, $settings );
	}
);

// Çekirdek son kullanılan sekmeyi hatırlar; "Kod"a bir kez basan kişi sonraki yazıda kodla karşılaşmasın.
add_filter( 'wp_default_editor', fn() => 'tinymce' );

// Modül ve ayar alanlarının editörü (scriptraf-builder).
add_filter(
	'scriptraf/builder/editor_settings',
	fn( $settings ) => array_merge(
		(array) $settings,
		sre_settings(),
		array(
			'toolbar1'         => implode( ',', sre_rows()[0] ),
			'toolbar2'         => implode( ',', sre_rows()[1] ),
			'external_plugins' => array( 'srtable' => sre_table_url() ),
		)
	)
);

/*
 * ---------------------------------------------------------------------------
 * Ayarlar › Metin editörü
 * ---------------------------------------------------------------------------
 */

add_action(
	'admin_init',
	function () {
		register_setting(
			'sre',
			'sre_toolbar',
			array(
				'type'              => 'array',
				// "Varsayılana dön" ve boş çubuk: kayıt boşalır, sre_rows() varsayılanı verir.
				'sanitize_callback' => fn( $rows ) => isset( $_POST['sre_reset'] ) ? array() : sre_clean_rows( $rows ), // phpcs:ignore WordPress.Security.NonceVerification -- options.php doğrular.
			)
		);
	}
);

add_action(
	'admin_menu',
	function () {
		$hook = add_options_page( __( 'Metin editörü', 'scriptraf-editor' ), __( 'Metin editörü', 'scriptraf-editor' ), 'manage_options', 'scriptraf-editor', 'sre_screen' );
		add_action(
			'admin_enqueue_scripts',
			function ( $current ) use ( $hook ) {
				if ( $current !== $hook ) {
					return;
				}
				wp_enqueue_style( 'sre-settings', plugins_url( 'assets/settings.css', __FILE__ ), array(), (string) filemtime( __DIR__ . '/assets/settings.css' ) );
				wp_enqueue_script( 'sre-settings', plugins_url( 'assets/settings.js', __FILE__ ), array( 'jquery-ui-sortable' ), (string) filemtime( __DIR__ . '/assets/settings.js' ), true );
			}
		);
	}
);

/**
 * Ayar ekranı: iki satır ve kullanılmayan düğmeler.
 */
function sre_screen() {
	$buttons = sre_buttons();
	$rows    = sre_rows();
	$lists   = array(
		array( __( '1. satır', 'scriptraf-editor' ), $rows[0] ),
		array( __( '2. satır', 'scriptraf-editor' ), $rows[1] ),
		array( __( 'Kullanılmayan düğmeler', 'scriptraf-editor' ), array_values( array_diff( array_keys( $buttons ), $rows[0], $rows[1] ) ) ),
	);
	echo '<div class="wrap sre"><h1>' . esc_html__( 'Metin editörü', 'scriptraf-editor' ) . '</h1>';
	echo '<p>' . esc_html__( 'Yazı yazdığınız alanların üstündeki düğmeleri buradan seçin. Düğmeyi sürükleyerek taşıyın; tıklayınca çubuğa eklenir ya da çubuktan çıkar.', 'scriptraf-editor' ) . '</p>';
	echo '<form method="post" action="' . esc_url( admin_url( 'options.php' ) ) . '">';
	settings_fields( 'sre' );
	foreach ( $lists as $i => list( $title, $ids ) ) {
		echo '<h2 id="sre-t' . (int) $i . '">' . esc_html( $title ) . '</h2><div class="sre-row" role="group" aria-labelledby="sre-t' . (int) $i . '" data-sre-row="' . ( $i < 2 ? (int) $i : 'off' ) . '">';
		foreach ( $ids as $id ) {
			list( $label, $icon ) = $buttons[ $id ];
			printf(
				'<button type="button" class="sre-btn" data-id="%1$s" title="%2$s">%3$s<span class="%4$s">%2$s</span></button>',
				esc_attr( $id ),
				esc_attr( $label ),
				$icon ? '<span class="dashicons dashicons-' . esc_attr( $icon ) . '" aria-hidden="true"></span>' : '',
				$icon ? 'sre-btn__name' : ''
			);
		}
		echo '</div>';
		if ( $i < 2 ) {
			echo '<input type="hidden" name="sre_toolbar[' . (int) $i . ']" value="' . esc_attr( implode( ',', $ids ) ) . '">';
		}
	}
	echo '<p class="submit"><button class="button button-primary">' . esc_html__( 'Kaydet', 'scriptraf-editor' ) . '</button> <button class="button" name="sre_reset" value="1">' . esc_html__( 'Varsayılana dön', 'scriptraf-editor' ) . '</button></p></form></div>';
}

/*
 * Terim açıklaması (kategori, etiket, temanın taksonomileri): düz kutu yerine aynı metin editörü.
 * Açıklama arşiv sayfasında başlığın altında görünür; tema onu .sr-prose ile biçimlendirir.
 * Yalnız düzenleme ekranında; "Yeni ekle" formu hızlı ekleme içindir, düz kalır.
 */
// Çekirdek terim açıklamasını yorum kadar dar süzer (paragraf, liste, tablo silinir). Editörle yazıldığı için
// yazı içeriğinin kuralı uygulanır: biçim kalır, betik ve tehlikeli öznitelik yine silinir. İkisi de eğik çizgili veri alır.
remove_filter( 'pre_term_description', 'wp_filter_kses' );
add_filter( 'pre_term_description', 'wp_filter_post_kses' );

add_action(
	'admin_init',
	function () {
		foreach ( get_taxonomies( array( 'show_ui' => true ) ) as $taxonomy ) {
			add_action( "{$taxonomy}_edit_form_fields", 'sre_term_editor', 1 );
		}
	}
);

/**
 * Çekirdeğin açıklama satırını editörlü satırla değiştirir.
 *
 * @param WP_Term $term Düzenlenen terim.
 */
function sre_term_editor( $term ) {
	$raw = get_term( $term->term_id, $term->taxonomy ); // Ekrana gelen terim kaçışlı ("edit"); editöre ham metin.
	?>
	<tr class="form-field sre-term-description">
		<th scope="row"><label for="sre_term_description"><?php esc_html_e( 'Açıklama', 'scriptraf-editor' ); ?></label></th>
		<td>
			<?php wp_editor( $raw instanceof WP_Term ? $raw->description : '', 'sre_term_description', array( 'textarea_name' => 'description', 'textarea_rows' => 8 ) ); ?>
			<p class="description"><?php esc_html_e( 'Bu sayfanın başlığının altında görünür. Boş bırakılabilir.', 'scriptraf-editor' ); ?></p>
		</td>
	</tr>
	<script>document.querySelector( '.term-description-wrap' )?.remove();</script>
	<?php
}
