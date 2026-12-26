<?php
/**
 * Panel: "Diller" ekranı (dil ekle, yayınla, kaldır) ve "Sabit metinler".
 *
 * @package ScriptRaf_Languages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action(
	'admin_menu',
	function () {
		add_menu_page( __( 'Diller', 'scriptraf-languages' ), __( 'Diller', 'scriptraf-languages' ), 'manage_options', 'srl-languages', 'srl_screen_languages', 'dashicons-translation', 59.5 );
		add_submenu_page( 'srl-languages', __( 'Diller', 'scriptraf-languages' ), __( 'Diller', 'scriptraf-languages' ), 'manage_options', 'srl-languages', 'srl_screen_languages' );
		// Tek dilli sitede de açık: Türkçe metinler değiştirilebilir.
		add_submenu_page( 'srl-languages', __( 'Sabit metinler', 'scriptraf-languages' ), __( 'Sabit metinler', 'scriptraf-languages' ), 'manage_options', 'srl-strings', 'srl_screen_strings' );
	}
);

/**
 * Ekran bildirimi.
 */
function srl_screen_notice() {
	$messages = array(
		'added'     => array( 'success', __( 'Dil eklendi. Siz yayınlayana kadar yalnız yöneticiler görür; önce sayfaları, ayarları ve sabit metinleri çevirin.', 'scriptraf-languages' ) ),
		'nopack'    => array( 'warning', __( 'Dil eklendi, ancak sistemin dil paketi indirilemedi. Tarih ve sistem metinleri bu dilde görünmeyebilir; sitenin kendi metinleri etkilenmez.', 'scriptraf-languages' ) ),
		'saved'     => array( 'success', __( 'Değişiklikler kaydedildi.', 'scriptraf-languages' ) ),
		'published' => array( 'success', __( 'Dil yayında. Ziyaretçiler dil seçicide görür.', 'scriptraf-languages' ) ),
		'hidden'    => array( 'success', __( 'Dil yayından alındı. İçerikleri duruyor, ziyaretçiler görmez.', 'scriptraf-languages' ) ),
		'removed'   => array( 'success', __( 'Dil kaldırıldı. İçerikleri taslak olarak duruyor; dili yeniden eklerseniz çeviri bağları geri gelir.', 'scriptraf-languages' ) ),
		'menus'     => array( 'success', __( 'Menüler kopyalandı. Görünüm › Menüler ekranında öğe adlarını çevirebilirsiniz.', 'scriptraf-languages' ) ),
		'nomenus'   => array( 'info', __( 'Kopyalanacak menü yok: bu dilin menüleri zaten var ya da ana dilde atanmış menü bulunmuyor.', 'scriptraf-languages' ) ),
		'slugclash' => array( 'warning', __( 'Adresler kaydedildi, ancak bazıları atlandı: başka bir içerik türünün adıyla, bir dil koduyla ya da aynı dilde ikinci kez kullanılmış.', 'scriptraf-languages' ) ),
		'invalid'   => array( 'error', __( 'Dil eklenemedi. Adres kodu 2-12 küçük harf/rakam/tire olmalı, başka bir dilde ya da sayfada kullanılmamalı.', 'scriptraf-languages' ) ),
	);
	$key      = isset( $_GET['srl_done'] ) ? sanitize_key( $_GET['srl_done'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( isset( $messages[ $key ] ) ) {
		printf( '<div class="notice notice-%s is-dismissible"><p>%s</p></div>', esc_attr( $messages[ $key ][0] ), esc_html( $messages[ $key ][1] ) );
	}
}
add_filter( 'removable_query_args', fn( $args ) => array_merge( $args, array( 'srl_done' ) ) );

/**
 * Tek düğmelik işlem formu.
 *
 * @param string $do      İşlem.
 * @param string $lang    Dil.
 * @param string $label   Düğme.
 * @param string $class   Düğme sınıfı.
 * @param string $confirm Onay sorusu.
 */
function srl_button( $do, $lang, $label, $class = 'button', $confirm = '' ) {
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"' . ( '' !== $confirm ? ' onsubmit="return confirm(this.dataset.confirm)" data-confirm="' . esc_attr( $confirm ) . '"' : '' ) . '>';
	wp_nonce_field( 'srl_settings', '_wpnonce', false );
	echo '<input type="hidden" name="action" value="srl_settings"><input type="hidden" name="do" value="' . esc_attr( $do ) . '"><input type="hidden" name="slug" value="' . esc_attr( $lang ) . '"><button class="' . esc_attr( $class ) . '">' . esc_html( $label ) . '</button></form>';
}

/**
 * Dildeki içerik sayısı (çöp ve otomatik taslak hariç).
 *
 * @param string $lang Dil.
 * @return int
 */
function srl_count( $lang ) {
	$query = new WP_Query( array( 'post_type' => srl_post_types(), 'post_status' => array( 'publish', 'draft', 'private', 'pending', 'future' ), 'posts_per_page' => 1, 'fields' => 'ids', 'lang' => $lang ) );

	return (int) $query->found_posts;
}

/**
 * Diller ekranı.
 */
function srl_screen_languages() {
	$settings = srl_settings();
	$langs    = $settings['langs'];
	$multi    = srl_multi();
	echo '<div class="wrap srl-wrap"><h1>' . esc_html__( 'Diller', 'scriptraf-languages' ) . '</h1>';
	srl_screen_notice();
	if ( defined( 'POLYLANG_VERSION' ) || defined( 'ICL_SITEPRESS_VERSION' ) ) {
		echo '<div class="notice notice-warning"><p>' . esc_html__( 'Sitede başka bir çoklu dil eklentisi etkin. Çakışmamak için ScriptRaf Diller devre dışı duruyor.', 'scriptraf-languages' ) . '</p></div>';
	}
	if ( ! $multi ) {
		/* translators: %s: dil */
		echo '<p class="srl-lead">' . esc_html( sprintf( __( 'Siteniz şu an yalnız %s. Yeni bir dil eklediğinizde mevcut içerikleriniz olduğu gibi kalır; her sayfanın yanında o dile kopyalama düğmesi çıkar.', 'scriptraf-languages' ), srl_name( srl_base() ) ) ) . '</p>';
	}

	echo '<table class="widefat striped srl-table"><thead><tr><th>' . esc_html__( 'Dil', 'scriptraf-languages' ) . '</th><th>' . esc_html__( 'Adres', 'scriptraf-languages' ) . '</th><th>' . esc_html__( 'Durum', 'scriptraf-languages' ) . '</th><th>' . esc_html__( 'İçerik', 'scriptraf-languages' ) . '</th><th>' . esc_html__( 'İşlemler', 'scriptraf-languages' ) . '</th></tr></thead><tbody>';
	$total = $multi ? srl_count( srl_base() ) : (int) array_sum( array_map( fn( $t ) => (int) wp_count_posts( $t )->publish + (int) wp_count_posts( $t )->draft, srl_post_types() ) );
	$first = array_key_first( $langs );
	foreach ( $langs as $slug => $language ) {
		$count = srl_base() === $slug ? $total : srl_count( $slug );
		echo '<tr><td data-label="' . esc_attr__( 'Dil', 'scriptraf-languages' ) . '"><strong>' . esc_html( $language['name'] ) . '</strong> <code>' . esc_html( $slug ) . '</code>';
		echo srl_base() === $slug ? ' <span class="srl-tag">' . esc_html__( 'Ana dil', 'scriptraf-languages' ) . '</span>' : '';
		echo '</td><td data-label="' . esc_attr__( 'Adres', 'scriptraf-languages' ) . '"><a href="' . esc_url( srl_home( $slug ) ) . '" target="_blank" rel="noopener">' . esc_html( (string) preg_replace( '#^https?://#', '', srl_home( $slug ) ) ) . '</a></td>';
		echo '<td data-label="' . esc_attr__( 'Durum', 'scriptraf-languages' ) . '">' . ( empty( $language['active'] ) ? '<span class="srl-tag is-wait">' . esc_html__( 'Hazırlanıyor', 'scriptraf-languages' ) . '</span>' : '<span class="srl-tag is-live">' . esc_html__( 'Yayında', 'scriptraf-languages' ) . '</span>' ) . '</td>';
		echo '<td data-label="' . esc_attr__( 'İçerik', 'scriptraf-languages' ) . '">' . esc_html( srl_base() === $slug ? number_format_i18n( $count ) : number_format_i18n( $count ) . ' / ' . number_format_i18n( $total ) ) . '</td>';
		echo '<td class="srl-actions">';
		if ( $multi ) {
			if ( srl_base() !== $slug ) {
				if ( empty( $language['active'] ) ) {
					srl_button( 'publish', $slug, __( 'Yayınla', 'scriptraf-languages' ), 'button button-primary' );
				} elseif ( srl_default() !== $slug ) {
					srl_button( 'hide', $slug, __( 'Yayından al', 'scriptraf-languages' ) );
				}
				if ( get_registered_nav_menus() ) { // ScriptRaf temalarının menüsü Site Ayarları'ndadır; bu düğme sistem menüsü kullanan tema içindir.
					srl_button( 'menus', $slug, __( 'Menüleri kopyala', 'scriptraf-languages' ) );
				}
			}
			if ( srl_default() !== $slug && ! empty( $language['active'] ) ) {
				/* translators: %s: dil */
				srl_button( 'default', $slug, __( 'Varsayılan yap', 'scriptraf-languages' ), 'button', sprintf( __( 'Site adresi doğrudan %s açılacak, bugünkü varsayılan dilin adresleri değişecek. Arama motorlarındaki bağlantılar etkilenir. Devam edilsin mi?', 'scriptraf-languages' ), $language['name'] ) );
			}
			if ( $first !== $slug ) {
				srl_button( 'up', $slug, __( 'Yukarı', 'scriptraf-languages' ) );
			}
			if ( srl_base() !== $slug ) {
				/* translators: 1: dil, 2: içerik sayısı */
				srl_button( 'remove', $slug, __( 'Kaldır', 'scriptraf-languages' ), 'button srl-danger', sprintf( __( '%1$s siteden kaldırılacak. Bu dildeki %2$d içerik silinmez, taslağa alınır. Devam edilsin mi?', 'scriptraf-languages' ), $language['name'], $count ) );
			}
		}
		echo '</td></tr>';
	}
	echo '</tbody></table>';

	srl_screen_slugs();

	echo '<div class="srl-panel"><h2>' . esc_html__( 'Dil ekle', 'scriptraf-languages' ) . '</h2><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
	wp_nonce_field( 'srl_settings', '_wpnonce', false );
	echo '<input type="hidden" name="action" value="srl_settings"><input type="hidden" name="do" value="add"><p class="srl-add"><label class="screen-reader-text" for="srl-new">' . esc_html__( 'Eklenecek dil', 'scriptraf-languages' ) . '</label><select id="srl-new" name="slug">';
	$options = array_diff_key( srl_registry(), $langs );
	uasort( $options, fn( $a, $b ) => strcoll( $a[2], $b[2] ) );
	if ( isset( $options['en'] ) ) {
		$options = array( 'en' => $options['en'] ) + $options;
	}
	foreach ( $options as $slug => $row ) {
		echo '<option value="' . esc_attr( $slug ) . '">' . esc_html( $row[2] . ( $row[1] !== $row[2] ? ' — ' . $row[1] : '' ) ) . '</option>';
	}
	echo '</select> <button class="button button-primary">' . esc_html__( 'Dili ekle', 'scriptraf-languages' ) . '</button></p></form>';
	echo '<details><summary>' . esc_html__( 'Listede olmayan bir dil', 'scriptraf-languages' ) . '</summary><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="srl-custom">';
	wp_nonce_field( 'srl_settings', '_wpnonce', false );
	echo '<input type="hidden" name="action" value="srl_settings"><input type="hidden" name="do" value="add">';
	echo '<label>' . esc_html__( 'Dilin adı', 'scriptraf-languages' ) . '<input type="text" name="name" required maxlength="40" placeholder="Català"></label>';
	echo '<label>' . esc_html__( 'Adres kodu', 'scriptraf-languages' ) . '<input type="text" name="slug" required pattern="[a-z][a-z0-9\-]{1,11}" placeholder="ca"></label>';
	echo '<label>' . esc_html__( 'Yerel kod', 'scriptraf-languages' ) . '<input type="text" name="locale" required pattern="[A-Za-z_]{2,12}" placeholder="ca"></label>';
	echo '<button class="button">' . esc_html__( 'Ekle', 'scriptraf-languages' ) . '</button></form></details></div>';

	if ( $multi ) {
		echo '<div class="srl-panel"><h2>' . esc_html__( 'Çeviri nasıl yapılır', 'scriptraf-languages' ) . '</h2><ol>';
		foreach (
			array(
				__( 'Sayfa, yazı ve kategori listelerindeki "+ EN" düğmesine basın. İçeriğin tamamı kopyalanır; metinleri çevirip yayınlayın. Listede birden çok içerik seçip toplu da kopyalayabilirsiniz.', 'scriptraf-languages' ),
				__( 'Site Ayarları sayfalarında üstteki dil sekmesinden o dilin değerlerini girin.', 'scriptraf-languages' ),
				get_registered_nav_menus() ? __( 'Menü, çevirisi yayında olan sayfaları kendiliğinden gösterir. Farklı adlar ya da sıra istiyorsanız "Menüleri kopyala" düğmesini kullanın.', 'scriptraf-languages' ) : __( 'Menüleri Site Ayarları › Menü ekranında, üstteki dil sekmesinden her dil için ayrı düzenleyin.', 'scriptraf-languages' ),
				__( 'İçerik türü ve kategori adreslerini (ör. /projeler/) aşağıdaki Adres çevirileri bölümünde her dile çevirin.', 'scriptraf-languages' ),
				__( 'Düğme, form mesajı, site adı gibi metinleri Sabit metinler ekranında çevirin; formları form listesinden kopyalayın.', 'scriptraf-languages' ),
				__( 'Hazır olunca dili yayınlayın.', 'scriptraf-languages' ),
			) as $step
		) {
			echo '<li>' . esc_html( $step ) . '</li>';
		}
		echo '</ol></div>';
	}
	echo '</div>';
}

/**
 * Adres çevirileri: içerik türü ve kategori adreslerinin dillerdeki karşılığı (/projeler/ → /en/projects/).
 */
function srl_screen_slugs() {
	$bases = srl_slug_bases();
	$langs = array_keys( srl_languages() );
	if ( ! srl_multi() || ! $bases ) {
		return;
	}
	$saved = (array) get_option( 'srl_slugs', array() );
	echo '<div class="srl-panel srl-slugs"><h2>' . esc_html__( 'Adres çevirileri', 'scriptraf-languages' ) . '</h2>';
	echo '<p>' . esc_html__( 'İçerik türlerinin ve kategorilerin adresteki adı. Boş bırakılan dilde gri görünen ad kullanılır. Yayındaki bir dilde değiştirirseniz o dilin eski adresleri çalışmaz; arama motorları yeni adresleri yeniden tarar.', 'scriptraf-languages' ) . '</p>';
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
	wp_nonce_field( 'srl_slugs' );
	echo '<input type="hidden" name="action" value="srl_slugs"><table class="widefat srl-table"><thead><tr><th></th>';
	foreach ( $langs as $lang ) {
		echo '<th>' . esc_html( srl_name( $lang ) ) . '</th>';
	}
	echo '</tr></thead><tbody>';
	foreach ( $bases as $slug => $label ) {
		echo '<tr><td><strong>' . esc_html( $label ) . '</strong></td>';
		foreach ( $langs as $lang ) {
			printf(
				'<td data-label="%1$s"><input type="text" class="widefat" name="slugs[%2$s][%3$s]" value="%4$s" placeholder="%3$s" aria-label="%5$s" lang="%2$s"></td>',
				esc_attr( srl_name( $lang ) ),
				esc_attr( $lang ),
				esc_attr( $slug ),
				esc_attr( $saved[ $lang ][ $slug ] ?? '' ),
				/* translators: 1: içerik türü, 2: dil */
				esc_attr( sprintf( __( '%1$s — %2$s adresi', 'scriptraf-languages' ), $label, srl_name( $lang ) ) )
			);
		}
		echo '</tr>';
	}
	echo '</tbody></table>';
	submit_button( __( 'Adresleri kaydet', 'scriptraf-languages' ), 'primary', 'submit', false );
	echo '</form></div>';
}

/**
 * Sabit metinler ekranı: her dil ayrı sekme, ana dil (Türkçe) ilk sırada. Türkçede boş alan koddaki varsayılanla çıkar;
 * diğer dillerde her metin yazılmalı, çevrilmeyenler sayılıp işaretlenir.
 *
 * ponytail: bütün metinler tek formda; metin sayısı PHP'nin max_input_vars sınırına (1000) yaklaşırsa sayfalama gerekir.
 */
function srl_screen_strings() {
	$langs  = array_values( array_unique( array_merge( array( srl_base() ), array_keys( srl_languages() ) ) ) );
	$lang   = in_array( srl_param( 'srl' ), $langs, true ) ? srl_param( 'srl' ) : $langs[0];
	$kaynak = 'tr' === $lang;
	$saved  = (array) get_option( 'srl_strings_' . $lang, array() );
	$dict   = $kaynak ? array() : srl_dictionary( $lang );
	$rows   = srl_base() === $lang ? array() : array(
		'@blogname'        => get_option( 'blogname' ),
		'@blogdescription' => get_option( 'blogdescription' ),
	);
	foreach ( srl_strings() as $text ) {
		$rows[ $text ] = $text;
	}
	$eksik  = $kaynak ? 0 : count( array_filter( array_keys( $rows ), fn( $key ) => '' === ( $saved[ $key ] ?? '' ) && ! isset( $dict[ $key ] ) ) );

	echo '<div class="wrap srl-wrap"><h1>' . esc_html__( 'Sabit metinler', 'scriptraf-languages' ) . '</h1>';
	srl_screen_notice();
	echo '<p class="srl-lead">' . ( $kaynak
		? esc_html__( 'Sayfa içeriği dışında kalan metinler: düğmeler, form mesajları, 404 sayfası. Değiştirmek istediğiniz metni yazın; boş bıraktığınız metin gri görünen varsayılan hâliyle çıkar. %s ve %d işaretlerini bırakın.', 'scriptraf-languages' )
		: esc_html__( 'Bu dildeki her metni yazın. Boş kalan metin, hazır çevirisi varsa gri görünen hâliyle, yoksa Türkçe çıkar. %s ve %d işaretlerini çeviride de bırakın. Site adı ve sloganın Türkçesi Ayarlar › Genel\'dedir.', 'scriptraf-languages' ) ) . '</p>';
	if ( $eksik ) {
		/* translators: %d: çevrilmemiş metin sayısı */
		echo '<div class="notice notice-warning inline"><p>' . esc_html( sprintf( __( '%d metin bu dilde henüz yazılmadı; ziyaretçi bunları Türkçe görür. Sarı kenarlı olanlar.', 'scriptraf-languages' ), $eksik ) ) . '</p></div>';
	}
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
	wp_nonce_field( 'srl_strings' );
	echo '<input type="hidden" name="action" value="srl_strings"><input type="hidden" name="srl" value="' . esc_attr( $lang ) . '">';
	// Dil seçimi ve Kaydet, liste uzun olduğu için kaydırırken üstte kalır.
	echo '<div class="srl-bar"><span class="srl-bar__label">' . esc_html__( 'Dil', 'scriptraf-languages' ) . '</span><nav class="srl-switch" aria-label="' . esc_attr__( 'Dil', 'scriptraf-languages' ) . '">';
	foreach ( $langs as $slug ) {
		echo $slug === $lang
			? '<span class="is-current" aria-current="page">' . esc_html( srl_name( $slug ) ) . '</span>'
			: '<a href="' . esc_url( add_query_arg( 'srl', $slug, admin_url( 'admin.php?page=srl-strings' ) ) ) . '">' . esc_html( srl_name( $slug ) ) . '</a>';
	}
	echo '</nav>';
	submit_button( __( 'Kaydet', 'scriptraf-languages' ), 'primary', 'submit', false );
	echo '</div><div class="srl-strings">';
	$hints = array(
		'@blogname'        => __( 'Site adı', 'scriptraf-languages' ),
		'@blogdescription' => __( 'Slogan', 'scriptraf-languages' ),
	);
	foreach ( $rows as $key => $source ) {
		$key   = (string) $key;
		$id    = md5( $key );
		$bos   = ! $kaynak && '' === ( $saved[ $key ] ?? '' ) && ! isset( $dict[ $key ] );
		$label = $kaynak ? '' : esc_html( $source );
		echo '<div class="srl-string' . ( $bos ? ' is-eksik' : '' ) . '"><label for="s-' . esc_attr( $id ) . '">' . ( isset( $hints[ $key ] ) ? '<span class="srl-tag">' . esc_html( $hints[ $key ] ) . '</span> ' : '' ) . ( $kaynak ? '<span class="srl-varsayilan">' . esc_html__( 'Varsayılan:', 'scriptraf-languages' ) . '</span> ' . esc_html( $source ) : $label ) . '</label>'
			. '<input type="text" class="widefat" id="s-' . esc_attr( $id ) . '" name="s[' . esc_attr( $id ) . ']" value="' . esc_attr( $saved[ $key ] ?? '' ) . '" placeholder="' . esc_attr( $dict[ $key ] ?? $source ) . '" lang="' . esc_attr( $lang ) . '"></div>';
	}
	echo '</div></form></div>';
}

add_action(
	'admin_post_srl_strings',
	function () {
		check_admin_referer( 'srl_strings' );
		$lang = srl_param( 'srl' );
		if ( ! current_user_can( 'manage_options' ) || '' === $lang ) {
			wp_die( esc_html__( 'Bu işlem için yetkiniz yok.', 'scriptraf-languages' ), 403 );
		}
		$posted = isset( $_POST['s'] ) ? (array) wp_unslash( $_POST['s'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- aşağıda.
		$saved  = (array) get_option( 'srl_strings_' . $lang, array() ); // Artık kullanılmayan metnin çevirisi de durur.
		// Ana dilde site adı ve slogan Ayarlar › Genel'dedir, burada yazılmaz.
		foreach ( array_merge( srl_base() === $lang ? array() : array( '@blogname', '@blogdescription' ), srl_strings() ) as $text ) {
			$value = $posted[ md5( $text ) ] ?? null;
			if ( ! is_string( $value ) ) {
				continue;
			}
			$value = trim( wp_kses_post( $value ) );
			if ( '' === $value ) {
				unset( $saved[ $text ] );
				continue;
			}
			// Yer tutucu sayısı farklı çeviri sprintf'te ölümcül hata verir.
			if ( '@' !== $text[0] && srl_placeholders( $text ) !== srl_placeholders( $value ) ) {
				continue;
			}
			$saved[ $text ] = $value;
		}
		update_option( 'srl_strings_' . $lang, $saved, false );
		wp_safe_redirect( admin_url( 'admin.php?page=srl-strings&srl=' . $lang . '&srl_done=saved' ) );
		exit;
	}
);

/**
 * Metindeki sprintf yer tutucuları (sırasız).
 *
 * @param string $text Metin.
 * @return string[]
 */
function srl_placeholders( $text ) {
	preg_match_all( '/%(?:\d+\$)?[sdf]/', $text, $found );
	sort( $found[0] );

	return $found[0];
}

add_action(
	'admin_post_srl_slugs',
	function () {
		check_admin_referer( 'srl_slugs' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Bu işlem için yetkiniz yok.', 'scriptraf-languages' ), 403 );
		}
		$posted = isset( $_POST['slugs'] ) ? (array) wp_unslash( $_POST['slugs'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- aşağıda.
		$bases  = srl_slug_bases();
		$out    = array();
		$done   = 'saved';
		foreach ( array_keys( srl_languages() ) as $lang ) {
			foreach ( $bases as $slug => $label ) {
				$value = (string) ( $posted[ $lang ][ $slug ] ?? '' );
				$value = implode( '/', array_filter( array_map( 'sanitize_title', explode( '/', $value ) ), 'strlen' ) );
				if ( '' === $value || $slug === $value ) {
					continue;
				}
				// Başka bir türün asıl adı, dil kodu ya da aynı dilde ikinci kez kullanılan ad adresleri karıştırır.
				if ( isset( $bases[ $value ] ) || srl_exists( strtok( $value, '/' ) ) || in_array( $value, $out[ $lang ] ?? array(), true ) ) {
					$done = 'slugclash';
					continue;
				}
				$out[ $lang ][ $slug ] = $value;
			}
		}
		$out ? update_option( 'srl_slugs', $out ) : delete_option( 'srl_slugs' );
		wp_safe_redirect( admin_url( 'admin.php?page=srl-languages&srl_done=' . $done ) );
		exit;
	}
);

add_action(
	'admin_post_srl_settings',
	function () {
		check_admin_referer( 'srl_settings' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Bu işlem için yetkiniz yok.', 'scriptraf-languages' ), 403 );
		}
		$do       = isset( $_POST['do'] ) ? sanitize_key( $_POST['do'] ) : '';
		$slug     = isset( $_POST['slug'] ) ? sanitize_key( $_POST['slug'] ) : '';
		$settings = srl_settings();
		$done     = 'saved';
		$known    = isset( $settings['langs'][ $slug ] );

		if ( 'add' === $do ) {
			$row    = srl_registry()[ $slug ] ?? array( '', '' );
			$locale = '' !== $row[0] ? $row[0] : preg_replace( '/[^A-Za-z_]/', '', sanitize_text_field( wp_unslash( $_POST['locale'] ?? '' ) ) );
			$name   = '' !== $row[1] ? $row[1] : sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) );
			$done   = srl_add_language( $slug, $locale, $name );
		} elseif ( ! $known ) {
			$done = 'invalid';
		} elseif ( 'menus' === $do ) {
			$done = srl_copy_menus( $slug ) ? 'menus' : 'nomenus';
		} elseif ( 'remove' === $do && $settings['base'] !== $slug ) {
			srl_remove_language( $slug );
			$done = 'removed';
		} else {
			if ( 'publish' === $do ) {
				$settings['langs'][ $slug ]['active'] = true;
				$done                                 = 'published';
			} elseif ( 'hide' === $do && $settings['base'] !== $slug && $settings['default'] !== $slug ) {
				$settings['langs'][ $slug ]['active'] = false;
				$done                                 = 'hidden';
			} elseif ( 'default' === $do && ! empty( $settings['langs'][ $slug ]['active'] ) ) {
				$settings['default'] = $slug;
			} elseif ( 'up' === $do ) {
				$keys = array_keys( $settings['langs'] );
				$at   = array_search( $slug, $keys, true );
				if ( $at > 0 ) {
					$keys[ $at ]       = $keys[ $at - 1 ];
					$keys[ $at - 1 ]   = $slug;
					$settings['langs'] = array_replace( array_flip( $keys ), $settings['langs'] );
				}
			}
			update_option( 'srl_settings', $settings, true );
		}
		wp_safe_redirect( admin_url( 'admin.php?page=srl-languages&srl_done=' . $done ) );
		exit;
	}
);

/**
 * Dil ekler; sistemin dil paketini indirir.
 *
 * @param string $slug   Adres kodu.
 * @param string $locale Yerel kod.
 * @param string $name   Dilin adı.
 * @return string Bildirim anahtarı: added | nopack | invalid.
 */
function srl_add_language( $slug, $locale, $name ) {
	$settings = srl_settings();
	$taken    = array( 'api', 'ajax', 'feed', 'page', 'scpanel', 'wp-admin', 'wp-json', 'wp-login', 'wp-content', 'wp-includes' );
	if ( ! preg_match( '/^[a-z][a-z0-9-]{1,11}$/', $slug ) || '' === $locale || '' === $name || isset( $settings['langs'][ $slug ] ) || in_array( $slug, $taken, true ) || get_page_by_path( $slug ) ) {
		return 'invalid';
	}
	$settings['langs'][ $slug ] = array(
		'locale' => $locale,
		'name'   => $name,
		'active' => false,
	);
	update_option( 'srl_settings', $settings, true );

	require_once ABSPATH . 'wp-admin/includes/translation-install.php';
	if ( 'en_US' === $locale || in_array( $locale, get_available_languages(), true ) ) {
		return 'added';
	}

	return wp_can_install_language_pack() && wp_download_language_pack( $locale ) ? 'added' : 'nopack';
}

/**
 * Dili kaldırır. Yayındaki içerikleri taslağa alınır; dil kayıtları, ayarlar ve metinler durur (yeniden eklenirse geri gelir).
 *
 * @param string $slug Dil.
 */
function srl_remove_language( $slug ) {
	$ids = get_posts( array( 'post_type' => srl_post_types(), 'post_status' => array( 'publish', 'private', 'future' ), 'numberposts' => -1, 'fields' => 'ids', 'lang' => $slug ) );
	foreach ( $ids as $id ) {
		wp_update_post( array( 'ID' => $id, 'post_status' => 'draft' ) );
	}
	$settings = srl_settings();
	unset( $settings['langs'][ $slug ] );
	if ( $settings['default'] === $slug ) {
		$settings['default'] = $settings['base'];
	}
	update_option( 'srl_settings', $settings, true );
}
