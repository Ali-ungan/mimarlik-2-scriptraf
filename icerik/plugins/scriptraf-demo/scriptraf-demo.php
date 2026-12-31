<?php
/**
 * Plugin Name:       ScriptRaf Demo Modu
 * Description:       Siteyi gezilebilir ama değiştirilemez bir tanıtım sitesine çevirir. Yalnız ScriptRaf demo sitelerinde açılır; sizin sitenizde bir şey yapmaz.
 * Version:           1.4.0
 * Requires at least: 6.4
 * Requires PHP:      7.4
 * Author:            ScriptRaf
 * Author URI:        https://scriptraf.com
 * License:           GPL-2.0-or-later
 * Text Domain:       scriptraf-demo
 * Update URI:        https://scriptraf.com/scriptraf-demo
 *
 * Sözleşme: yazma ucu olan her ScriptRaf eklentisi ya hiçbir şey yapmaz (burası genel olarak engeller) ya da ucunu
 * 'scriptraf/demo/safe_actions' filtresine ekleyip demo davranışını kendisi uygular (ör. forms: doğrular, kaydetmez).
 *
 * @package ScriptRaf_Demo
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! defined( 'SCRIPTRAF_DEMO' ) || ! SCRIPTRAF_DEMO ) {
	return;
}

// Eklenti, tema, çekirdek kurulumu/güncellemesi/silinmesi ve dosya düzenleyici kapanır.
if ( ! defined( 'DISALLOW_FILE_MODS' ) ) {
	define( 'DISALLOW_FILE_MODS', true );
}

/**
 * Engelleme mesajı.
 *
 * @return string
 */
function srdm_message() {
	return __( 'Bu bir demo sitesidir: değişiklikler kaydedilmez ve e-posta gönderilmez.', 'scriptraf-demo' );
}

/**
 * İsteği durdurur: AJAX'ta JSON, diğerlerinde sade bir sayfa (403).
 */
function srdm_deny() {
	if ( wp_doing_ajax() || ( isset( $_SERVER['HTTP_ACCEPT'] ) && false !== strpos( sanitize_text_field( wp_unslash( $_SERVER['HTTP_ACCEPT'] ) ), 'application/json' ) ) ) {
		wp_send_json_error( array( 'message' => srdm_message() ), 403 );
	}
	// Panelde kullanıcı geldiği ekrana döner, üstte uyarı görür; dönülecek yer yoksa sade sayfa.
	$back = is_admin() ? wp_get_referer() : false;
	// Yönlendirme formdaki _wp_http_referer'dan gelir ve göreli olabilir: yalnız panel yolu aranır.
	if ( $back && false !== strpos( $back, (string) wp_parse_url( admin_url(), PHP_URL_PATH ) ) ) {
		wp_safe_redirect( add_query_arg( 'srdm', 'engellendi', $back ) );
		exit;
	}
	wp_die( esc_html( srdm_message() ), esc_html__( 'Demo modu', 'scriptraf-demo' ), array( 'response' => 403, 'back_link' => true ) );
}

/**
 * Salt okunur sayılan işlemler (AJAX ve admin-post eylem adları). Eklentiler kendi okuma uçlarını ekler.
 *
 * @return string[]
 */
function srdm_safe_actions() {
	return (array) apply_filters(
		'scriptraf/demo/safe_actions',
		array(
			'heartbeat',
			'query-attachments',
			'get-attachment',
			'wp-link-ajax',
			'menu-quick-search',
			'menu-get-metabox',
			'ajax-tag-search',
			'find_posts',
			'parse-embed',
			'parse-media-shortcode',
			'get-revision-diffs',
			'get-tagcloud',
			'fetch-list',
			'logged-in',
		)
	);
}

/**
 * İstekteki eylem adı (bulk formlarda action2 de bakılır; -1 "eylem yok" demektir).
 *
 * @return string
 */
function srdm_action() {
	// phpcs:disable WordPress.Security.NonceVerification -- yalnız okunuyor, işlem engelleniyor.
	foreach ( array( 'action', 'action2' ) as $key ) {
		$value = isset( $_REQUEST[ $key ] ) ? sanitize_text_field( wp_unslash( $_REQUEST[ $key ] ) ) : '';
		if ( '' !== $value && '-1' !== $value ) {
			return $value;
		}
	}
	// phpcs:enable

	return '';
}

/**
 * İstek yöntemi.
 *
 * @return string
 */
function srdm_method() {
	return isset( $_SERVER['REQUEST_METHOD'] ) ? strtoupper( sanitize_key( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) ) : 'GET';
}

/*
 * Panel (admin.php, admin-ajax.php, admin-post.php, async-upload.php hepsi admin_init'ten geçer):
 * - GET/HEAD dışındaki her istek durur; yalnız salt okunur AJAX eylemleri geçer.
 * - GET'te nonce'lu bir eylem (çöpe at, eklenti etkinleştir, tema değiştir, onayla…) durur.
 */
add_action(
	'admin_init',
	function () {
		$action = srdm_action();
		$safe   = '' !== $action && in_array( $action, srdm_safe_actions(), true );
		$write  = ! in_array( srdm_method(), array( 'GET', 'HEAD' ), true );
		$nonced = isset( $_REQUEST['_wpnonce'] ) || isset( $_REQUEST['_ajax_nonce'] ); // phpcs:ignore WordPress.Security.NonceVerification

		if ( ! $safe && ( $write || ( $nonced && '' !== $action ) ) ) {
			srdm_deny();
		}
	},
	0
);

// Gönderi ekranındaki otomatik kayıt da yazma sayılır.
add_action(
	'init',
	function () {
		remove_filter( 'heartbeat_received', 'heartbeat_autosave', 500 );
	}
);

/*
 * Ön yüz: GET/HEAD dışındaki istekler (yorum, eklentilerin ön yüz formları…) durur. Giriş/çıkış ve
 * Özelleştirici önizlemesi geçer; panel ve REST kendi kurallarıyla yukarıda/aşağıda ele alınır.
 * wp_loaded 2: scriptraf-guard 1'de /scpanel ve /ajax'ı devralır, onlar buraya hiç gelmez.
 */
add_action(
	'wp_loaded',
	function () {
		global $pagenow;
		if ( is_admin() || in_array( srdm_method(), array( 'GET', 'HEAD', 'OPTIONS' ), true ) || 'wp-login.php' === $pagenow ) {
			return;
		}
		// phpcs:disable WordPress.Security.NonceVerification
		if ( isset( $_REQUEST['customize_changeset_uuid'] ) || isset( $_REQUEST['rest_route'] ) ) {
			return;
		}
		// phpcs:enable
		$path = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_parse_url( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ), PHP_URL_PATH ) : '';
		$rest = wp_parse_url( home_url( '/' . rest_get_url_prefix() . '/' ), PHP_URL_PATH );
		if ( 0 === strpos( trailingslashit( $path ), $rest ) ) {
			return;
		}
		srdm_deny();
	},
	2
);

// Girişte yalnız oturum aç/kapat: parola sıfırlama, kayıt ve yeni parola belirleme kapalı.
foreach ( array( 'lostpassword', 'retrievepassword', 'resetpass', 'rp', 'register' ) as $srdm_login_action ) {
	add_action( 'login_form_' . $srdm_login_action, 'srdm_deny' );
}
unset( $srdm_login_action );

// REST: okuma serbest; yazma yalnız ScriptRaf lisans altyapısında (sunucu ping'i).
add_filter(
	'rest_pre_dispatch',
	function ( $result, $server, $request ) {
		if ( in_array( $request->get_method(), array( 'GET', 'HEAD', 'OPTIONS' ), true ) || 0 === strpos( ltrim( $request->get_route(), '/' ), 'scriptraf/v1/' ) ) {
			return $result;
		}

		return new WP_Error( 'scriptraf_demo', srdm_message(), array( 'status' => 403 ) );
	},
	10,
	3
);

// E-posta: hiçbir yoldan gönderilmez (formlar, parola, bildirimler, SMTP denemesi). Gönderilmiş sayılır ki akışlar hata vermesin.
add_filter(
	'pre_wp_mail',
	function () {
		if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
			error_log( 'scriptraf-demo: e-posta gönderilmedi (demo modu).' ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
		}
		return true;
	}
);

// Dosya yükleme: ön yüz eklentileri dahil her yükleme durur.
add_filter(
	'wp_handle_upload_prefilter',
	function ( $file ) {
		$file['error'] = srdm_message();
		return $file;
	}
);

// Panelde demo olduğu her ekranda görünsün.
add_action(
	'admin_notices',
	function () {
		if ( isset( $_GET['srdm'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			echo '<div class="notice notice-warning is-dismissible"><p><strong>' . esc_html__( 'İşlem yapılmadı.', 'scriptraf-demo' ) . '</strong> ' . esc_html( srdm_message() ) . '</p></div>';
			return;
		}
		echo '<div class="notice notice-info"><p><strong>' . esc_html__( 'Demo modu açık.', 'scriptraf-demo' ) . '</strong> '
			. esc_html__( 'Paneli serbestçe gezebilirsiniz; kaydetme, silme, yükleme ve e-posta gönderimi bu sitede çalışmaz.', 'scriptraf-demo' ) . '</p></div>';
	}
);

add_filter( 'removable_query_args', fn( $args ) => array_merge( $args, array( 'srdm' ) ) );

/*
 * Ziyaretçi paneli: ScriptRaf ürün sayfasındaki "Paneli gör" düğmesi <demo>/?demo-panel adresine gelir; ziyaretçi
 * parolasız "demo" hesabıyla panele girer. Hesap yönetici gibi her ekranı görür (müşterinin paneli böyle görünür),
 * kaydetme yukarıdaki genel engelle zaten durur; ayrıca kullanıcılar, dışa aktarma ve site sağlığı (sunucu bilgisi) kapalı.
 */
define( 'SRDM_VISITOR', 'demo' );

/**
 * Ziyaretçi hesabı; yoksa açılır (parolası rastgele, kimse bilmez).
 *
 * @return int Kullanıcı kimliği (0: açılamadı).
 */
function srdm_visitor_id() {
	$user = get_user_by( 'login', SRDM_VISITOR );
	if ( ! $user ) {
		$id = wp_insert_user(
			array(
				'user_login'   => SRDM_VISITOR,
				'user_pass'    => wp_generate_password( 64, true, true ),
				'user_email'   => 'demo@example.com',
				'display_name' => __( 'Demo ziyaretçisi', 'scriptraf-demo' ),
				'role'         => 'administrator',
			)
		);
		$user = is_wp_error( $id ) ? get_user_by( 'login', SRDM_VISITOR ) : get_user_by( 'id', $id ); // Aynı anda iki ilk istek.
	}

	return $user ? (int) $user->ID : 0;
}

/**
 * Oturumdaki kullanıcı demo ziyaretçisi mi?
 *
 * @param int $user_id Kullanıcı (0: oturumdaki).
 * @return bool
 */
function srdm_is_visitor( $user_id = 0 ) {
	$user = $user_id ? get_user_by( 'id', $user_id ) : wp_get_current_user();

	return $user && SRDM_VISITOR === $user->user_login;
}

add_action(
	'init',
	function () {
		if ( ! isset( $_GET['demo-panel'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification -- herkese açık giriş bağlantısı.
			return;
		}
		if ( ! is_user_logged_in() ) {
			$id = srdm_visitor_id();
			if ( ! $id ) {
				srdm_deny();
			}
			// ponytail: tüm ziyaretçiler tek hesabı paylaşır; oturum listesi büyümesin diye 300'ü geçince sıfırlanır.
			$sessions = WP_Session_Tokens::get_instance( $id );
			if ( count( $sessions->get_all() ) > 300 ) {
				$sessions->destroy_all();
			}
			wp_set_auth_cookie( $id, false );
		}
		wp_safe_redirect( admin_url() );
		exit;
	},
	1
);

// Ziyaretçi oturumu 2 saat sürer (tarayıcı kapanınca da biter).
add_filter( 'auth_cookie_expiration', fn( $length, $user_id ) => srdm_is_visitor( $user_id ) ? 2 * HOUR_IN_SECONDS : $length, 10, 2 );

// Ziyaretçiden kapatılan yetkiler: başka hesapların bilgisi, içeriğin toplu dışa aktarımı ve sunucu ayrıntıları.
add_filter(
	'user_has_cap',
	function ( $allcaps, $caps, $args, $user ) {
		if ( $user instanceof WP_User && SRDM_VISITOR === $user->user_login ) {
			foreach ( array( 'list_users', 'create_users', 'edit_users', 'delete_users', 'promote_users', 'remove_users', 'export', 'import', 'export_others_personal_data', 'erase_others_personal_data', 'manage_privacy_options', 'view_site_health_checks' ) as $cap ) {
				$allcaps[ $cap ] = false;
			}
		}
		return $allcaps;
	},
	10,
	4
);

add_action(
	'admin_bar_menu',
	function ( $bar ) {
		$bar->add_node(
			array(
				'id'    => 'scriptraf-demo',
				'title' => esc_html__( 'Demo modu', 'scriptraf-demo' ),
				'meta'  => array( 'title' => srdm_message() ),
			)
		);
	},
	100
);

/*
 * Ön yüz: demo ScriptRaf ürün sayfasında iframe içinde gösterilir. iframe içindeyse ana sayfaya bildirilir:
 * - "hazır": ürün sayfası önizlemeyi ancak bununla canlıya çevirir (demo açılmazsa ekran görüntüsü kalır);
 * - "kaydırıldı": "kaydırabilirsiniz" ipucu kalkar;
 * - renk: sayfanın en üstünün rengi ve koyu olup olmadığı; telefon çerçevesinin durum çubuğu buna boyanır (Safari gibi).
 *   Önce theme-color, yoksa en üstteki düz zemin; üstte fotoğraf varsa onun üst şeridinin rengi; o da okunamazsa
 *   (CSS arka plan görseli, başka sunucudaki görsel) üstteki yazının rengine bakılır: açık yazı koyu zemin demektir.
 *   Kaydırınca başlık gizlenip açıldığı için yeniden ölçülür.
 * Mesajlarda yalnız bunlar vardır; ziyaretçi verisi yoktur.
 */
add_action(
	'wp_enqueue_scripts',
	function () {
		wp_register_script( 'srdm-onizleme', false, array(), '1.4.0', false );
		wp_enqueue_script( 'srdm-onizleme' );
		wp_add_inline_script(
			'srdm-onizleme',
			<<<'JS'
(function (w, d) {
	if (w.parent === w) return;
	var gonder = function (veri) { w.parent.postMessage(veri, '*'); };
	var kanallar = function (renk) { return (renk.match(/[\d.]+/g) || []).map(Number); };
	var acik = function (renk) { var c = kanallar(renk); return (0.2126 * c[0] + 0.7152 * c[1] + 0.0722 * c[2]) / 255 > 0.6; };
	var dolu = function (renk) { var c = kanallar(renk); return c.length === 3 || (c.length === 4 && c[3] >= 0.9); };
	// Görselin en üstteki şeridinin ortalama rengi (Safari de çubuğu böyle boyar). Görsel başka sunucudansa okunamaz: ''.
	// ponytail: object-fit kırpması hesaba katılmaz, şeridin oranı yaklaşık; çubuk rengi için yeterli.
	var ornek = function (el, x) {
		try {
			var r = el.getBoundingClientRect(), nw = el.naturalWidth || el.videoWidth, nh = el.naturalHeight || el.videoHeight;
			if (!nw || !nh) return '';
			var c = d.createElement('canvas');
			c.width = c.height = 1;
			var g = c.getContext('2d', { willReadFrequently: true });
			var sx = Math.max(0, ((x - r.left) / r.width) * nw - nw * 0.05), sy = Math.max(0, ((2 - r.top) / r.height) * nh);
			g.drawImage(el, sx, sy, nw * 0.1, Math.max(1, nh * 0.02), 0, 0, 1, 1);
			var p = g.getImageData(0, 0, 1, 1).data;
			return p[3] ? 'rgb(' + p[0] + ', ' + p[1] + ', ' + p[2] + ')' : '';
		} catch (e) {
			return '';
		}
	};
	var ust = function () {
		var meta = d.querySelector('meta[name="theme-color"]');
		if (meta && meta.content) {
			var p = d.createElement('i');
			p.style.color = meta.content;
			d.body.appendChild(p);
			var renk = getComputedStyle(p).color;
			p.remove();
			return renk;
		}
		var x = w.innerWidth / 2, yigin = d.elementsFromPoint(x, 2);
		for (var i = 0; i < yigin.length; i++) {
			var el = yigin[i], cs = getComputedStyle(el);
			if (/^(IMG|VIDEO)$/.test(el.tagName)) {
				var o = ornek(el, x);
				if (o) return o;
			}
			if (/^(IMG|VIDEO|PICTURE|CANVAS)$/.test(el.tagName) || cs.backgroundImage !== 'none') {
				return acik(getComputedStyle(yigin[0]).color) ? 'rgb(0, 0, 0)' : 'rgb(255, 255, 255)';
			}
			if (dolu(cs.backgroundColor)) return cs.backgroundColor;
		}
		return 'rgb(255, 255, 255)';
	};
	var son = '';
	var olc = function () {
		var renk = ust();
		if (renk === son) return;
		son = renk;
		gonder({ scriptrafDemo: 'renk', renk: renk, koyu: !acik(renk) });
	};
	var bekliyor = false;
	w.addEventListener('scroll', function () {
		if (bekliyor) return;
		bekliyor = true;
		setTimeout(function () { bekliyor = false; olc(); }, 250); // başlığın gizlenip açılma geçişi bitsin
	}, { passive: true });
	w.addEventListener('load', function () { gonder('scriptraf-demo:hazir'); olc(); setInterval(olc, 2000); }); // kayan görseller değişince de
	var bildir = function () { gonder('scriptraf-demo:kaydirildi'); w.removeEventListener('scroll', bildir); };
	w.addEventListener('scroll', bildir, { passive: true });
})(window, document);
JS
		);
	}
);
