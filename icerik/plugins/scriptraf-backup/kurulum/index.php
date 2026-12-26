<?php
/**
 * ScriptRaf kurulum sihirbazı. Kurulum paketinde ve yedekte kurulum/index.php olarak durur; paketteki geçici
 * wp-config.php siteyi buraya yönlendirir. WordPress yüklenmeden çalışır.
 *
 * Akış: sunucu kontrolü → form (lisans, veritabanı, site, yönetici) → sahiplik (lisans etkinleştirme; ScriptRaf'a
 * ulaşılamazsa kurulum klasörüne dosya oluşturma) → veritabanı aktarımı (parça parça) → tablo öneki → adres değişimi
 * (serileştirilmiş veri bozulmadan) → yönetici, lisans, wp-config.php → kurulum klasörü silinir.
 *
 * Güvenlik:
 * - Site kuruluysa (gerçek wp-config.php varsa) hiçbir şey yapmaz, kendini silmeye çalışır.
 * - Sahipliği kanıtlanmadan (lisans ya da dosya) veritabanına dokunulmaz: paket açılıp kurulmadan bırakılmış siteyi
 *   başkası kendi veritabanına bağlayıp ele geçiremez.
 * - Kurulumu başlatan tarayıcıya çerezle bağlıdır; adımları başkası sürdüremez.
 * - Veritabanı parolası yalnız kurulum/.durum.php'de durur (PHP dosyası, web'den okunamaz), kurulum bitince silinir.
 *   Yönetici parolası hiç saklanmaz, karması saklanır. Hiçbir şey log'a yazılmaz.
 *
 * @package ScriptRaf_Backup
 */

// phpcs:disable WordPress -- WordPress yüklenmeden çalışan bağımsız dosya.

error_reporting( E_ALL );
ini_set( 'display_errors', '0' );

define( 'SRK_KOK', dirname( __DIR__ ) . '/' );
define( 'SRK_DIR', __DIR__ . '/' );
define( 'SRK_DURUM', SRK_DIR . '.durum.php' );
define( 'SRK_SQL', SRK_DIR . 'veritabani.sql.php' );
define( 'SRK_BASLIK', "<?php exit; ?>\n" );

header( 'Cache-Control: no-store' );
header( 'X-Frame-Options: DENY' );
header( 'X-Content-Type-Options: nosniff' );
header( 'X-Robots-Tag: noindex, nofollow' );
header( 'Referrer-Policy: no-referrer' );

/* ---------------------------------------------------------------------------
 * Yardımcılar
 * ------------------------------------------------------------------------- */

function srk_e( $s ) {
	return htmlspecialchars( (string) $s, ENT_QUOTES, 'UTF-8' );
}

function srk_kurulu() {
	$c = SRK_KOK . 'wp-config.php';

	return is_file( $c ) && false === strpos( (string) file_get_contents( $c ), 'SCRIPTRAF_KURULUM_BEKLIYOR' );
}

function srk_sil_klasor( $dir ) {
	foreach ( (array) scandir( $dir ) as $f ) {
		if ( '.' === $f || '..' === $f ) {
			continue;
		}
		is_dir( "$dir/$f" ) && ! is_link( "$dir/$f" ) ? srk_sil_klasor( "$dir/$f" ) : @unlink( "$dir/$f" );
	}

	return @rmdir( $dir );
}

function srk_paket() {
	static $p = null;
	if ( null === $p ) {
		$p = is_file( SRK_DIR . 'paket.php' ) ? json_decode( substr( (string) file_get_contents( SRK_DIR . 'paket.php' ), strlen( SRK_BASLIK ) ), true ) : null;
	}

	return is_array( $p ) ? $p : null;
}

function srk_https() {
	return ( ! empty( $_SERVER['HTTPS'] ) && 'off' !== strtolower( $_SERVER['HTTPS'] ) ) || 'https' === strtolower( $_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '' );
}

/** Siteyi açan adres (alt klasör kurulumu dahil). */
function srk_adres() {
	$host = strtolower( $_SERVER['HTTP_HOST'] ?? '' );
	if ( ! preg_match( '/^[a-z0-9.-]+(:\d+)?$/', $host ) ) {
		$host = 'localhost';
	}
	$betik = str_replace( '\\', '/', (string) realpath( $_SERVER['SCRIPT_FILENAME'] ?? '' ) );
	$kok   = rtrim( str_replace( '\\', '/', (string) realpath( SRK_KOK ) ), '/' );
	$rel   = $betik && 0 === strpos( $betik, $kok . '/' ) ? substr( $betik, strlen( $kok ) ) : '/index.php';
	$ad    = (string) ( $_SERVER['SCRIPT_NAME'] ?? '/index.php' );
	$yol   = substr( $ad, -strlen( $rel ) ) === $rel ? substr( $ad, 0, -strlen( $rel ) ) : '';

	return ( srk_https() ? 'https://' : 'http://' ) . $host . rtrim( $yol, '/' );
}

/** Lisans sunucusuyla aynı kural: küçük harf, www ve port yok. */
function srk_host( $url ) {
	$h = strtolower( rtrim( (string) parse_url( $url, PHP_URL_HOST ), '.' ) );

	return preg_replace( '/^www\./', '', $h );
}

function srk_durum() {
	if ( ! is_file( SRK_DURUM ) ) {
		return array();
	}
	$d = json_decode( substr( (string) file_get_contents( SRK_DURUM ), strlen( SRK_BASLIK ) ), true );

	return is_array( $d ) ? $d : array();
}

function srk_durum_yaz( array $d ) {
	file_put_contents( SRK_DURUM, SRK_BASLIK . json_encode( $d, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ), LOCK_EX );
	@chmod( SRK_DURUM, 0600 );
}

function srk_json( $veri ) {
	header( 'Content-Type: application/json; charset=utf-8' );
	echo json_encode( $veri, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
	exit;
}

function srk_hata( $mesaj, array $ek = array() ) {
	srk_json( array( 'ok' => false, 'hata' => $mesaj ) + $ek );
}

/** Kurulumu başlatan tarayıcı mı? */
function srk_kilit_tamam( array $d ) {
	return ! empty( $d['kilit'] ) && isset( $_COOKIE['srk_kilit'] ) && hash_equals( $d['kilit'], hash( 'sha256', (string) $_COOKIE['srk_kilit'] ) );
}

/**
 * @return mysqli|string Bağlantı ya da Türkçe hata.
 */
function srk_baglan( array $db ) {
	mysqli_report( MYSQLI_REPORT_OFF );
	$host   = $db['sunucu'];
	$port   = null;
	$soket  = null;
	if ( preg_match( '/^(.*):(\d+)$/', $host, $m ) ) {
		$host = $m[1];
		$port = (int) $m[2];
	} elseif ( preg_match( '/^(.*):(\/.+)$/', $host, $m ) ) {
		$host  = $m[1];
		$soket = $m[2];
	}
	try {
		$c = @new mysqli( $host, $db['kullanici'], $db['parola'], $db['ad'], $port, $soket );
	} catch ( Throwable $e ) {
		return 'Veritabanına bağlanılamadı.';
	}
	if ( $c->connect_errno ) {
		$kod = $c->connect_errno;
		if ( 1045 === $kod ) {
			return 'Veritabanı kullanıcı adı ya da parolası yanlış.';
		}
		if ( 1044 === $kod || 1049 === $kod ) {
			return 'Veritabanı bulunamadı ya da bu kullanıcının o veritabanına erişim izni yok.';
		}
		if ( 2002 === $kod || 2005 === $kod ) {
			return 'Veritabanı sunucusuna ulaşılamadı. Sunucu adını kontrol edin (çoğu hostingde localhost).';
		}
		return 'Veritabanına bağlanılamadı (hata kodu ' . $kod . ').';
	}
	$c->set_charset( 'utf8mb4' );
	// WordPress tabloları sıfır tarih varsayılanı kullanır; katı kip CREATE TABLE'ı reddeder.
	$c->query( "SET SESSION sql_mode = ''" );
	$c->query( 'SET SESSION foreign_key_checks = 0' );

	return $c;
}

function srk_like( $s ) {
	return addcslashes( $s, '_%\\' );
}

/* ---------------------------------------------------------------------------
 * Lisans: ScriptRaf API'si (WordPress lisans istemcisiyle aynı istek ve imza doğrulaması)
 * ------------------------------------------------------------------------- */

/**
 * @return array|null [http kodu, gövde] ya da ulaşılamadıysa null.
 */
function srk_post( $url, array $govde ) {
	$ca = SRK_KOK . 'wp-includes/certificates/ca-bundle.crt';
	if ( function_exists( 'curl_init' ) ) {
		$ch = curl_init( $url );
		curl_setopt_array(
			$ch,
			array(
				CURLOPT_POST           => true,
				CURLOPT_POSTFIELDS     => http_build_query( $govde ),
				CURLOPT_RETURNTRANSFER => true,
				CURLOPT_TIMEOUT        => 15,
				CURLOPT_FOLLOWLOCATION => false,
				CURLOPT_HTTPHEADER     => array( 'Accept: application/json' ),
				CURLOPT_USERAGENT      => 'ScriptRaf-Kurulum/1',
			) + ( is_file( $ca ) ? array( CURLOPT_CAINFO => $ca ) : array() )
		);
		$yanit = curl_exec( $ch );
		$kod   = (int) curl_getinfo( $ch, CURLINFO_RESPONSE_CODE );
		curl_close( $ch );

		return false === $yanit || 0 === $kod ? null : array( $kod, (string) $yanit );
	}
	$ctx   = stream_context_create(
		array(
			'http' => array( 'method' => 'POST', 'header' => "Content-Type: application/x-www-form-urlencoded\r\nAccept: application/json\r\n", 'content' => http_build_query( $govde ), 'timeout' => 15, 'follow_location' => 0, 'ignore_errors' => true ),
			'ssl'  => is_file( $ca ) ? array( 'cafile' => $ca ) : array(),
		)
	);
	$yanit = @file_get_contents( $url, false, $ctx );
	if ( false === $yanit || empty( $http_response_header[0] ) || ! preg_match( '/\s(\d{3})\s/', $http_response_header[0], $m ) ) {
		return null;
	}

	return array( (int) $m[1], $yanit );
}

/**
 * @return array durum: etkin (veri) | gecersiz (mesaj) | hata (mesaj) | ulasilamadi.
 */
function srk_lisans_etkinlestir( array $l, $anahtar, $adres, $instance ) {
	$api  = rtrim( (string) $l['api'], '/' );
	$host = (string) parse_url( $api, PHP_URL_HOST );
	if ( 0 !== strpos( $api, 'https://' ) && ! ( 'localhost' === $host || preg_match( '/\.(test|local|localhost)$/', $host ) ) ) {
		return array( 'durum' => 'ulasilamadi' );
	}
	$nonce = bin2hex( random_bytes( 16 ) );
	$govde = array(
		'key'            => $anahtar,
		'product'        => $l['urun'],
		'domain'         => srk_host( $adres ),
		'site_url'       => $adres . '/',
		'instance'       => $instance,
		'nonce'          => $nonce,
		'plugin_version' => (string) ( $l['surum'] ?? '' ),
		'wp_version'     => (string) ( srk_paket()['wp_surumu'] ?? '' ),
		'php_version'    => PHP_VERSION,
	);
	$yanit = srk_post( $api . '/activate', $govde );
	if ( null === $yanit ) {
		return array( 'durum' => 'ulasilamadi' );
	}
	list( $kod, $metin ) = $yanit;
	if ( 429 === $kod ) {
		return array( 'durum' => 'hata', 'mesaj' => 'Çok fazla deneme yapıldı. Birkaç dakika sonra tekrar deneyin.' );
	}
	if ( 422 === $kod ) {
		return array( 'durum' => 'hata', 'mesaj' => 'Lisans anahtarı ya da site adresi geçerli biçimde değil.' );
	}
	if ( 200 !== $kod ) {
		return array( 'durum' => 'ulasilamadi' );
	}
	$json = json_decode( $metin, true );
	if ( ! is_array( $json ) || ! isset( $json['data'], $json['signature'] ) || ! srk_imza( (string) $json['data'], (string) $json['signature'], (string) $l['acik_anahtar'] ) ) {
		return array( 'durum' => 'ulasilamadi' );
	}
	$veri = json_decode( $json['data'], true );
	if ( ! is_array( $veri ) || ( $veri['nonce'] ?? '' ) !== $nonce || ( $veri['product'] ?? '' ) !== $l['urun'] || ( $veri['instance'] ?? '' ) !== $instance || ( $veri['domain'] ?? '' ) !== $govde['domain'] ) {
		return array( 'durum' => 'ulasilamadi' );
	}
	if ( 'active' === ( $veri['status'] ?? '' ) ) {
		return array( 'durum' => 'etkin', 'veri' => $veri );
	}

	return array( 'durum' => 'gecersiz', 'mesaj' => strip_tags( (string) ( $veri['message'] ?? '' ) ) ?: 'Lisans anahtarı geçersiz.' );
}

function srk_imza( $veri, $imza, $acik ) {
	if ( ! function_exists( 'sodium_crypto_sign_verify_detached' ) && is_file( SRK_KOK . 'wp-includes/sodium_compat/autoload.php' ) ) {
		require_once SRK_KOK . 'wp-includes/sodium_compat/autoload.php';
	}
	$sig = base64_decode( $imza, true );
	$pk  = base64_decode( $acik, true );
	if ( false === $sig || false === $pk || 64 !== strlen( $sig ) || 32 !== strlen( $pk ) ) {
		return false;
	}
	try {
		return sodium_crypto_sign_verify_detached( $sig, $veri, $pk );
	} catch ( Throwable $e ) {
		return false;
	}
}

function srk_uuid() {
	$b    = random_bytes( 16 );
	$b[6] = chr( ord( $b[6] ) & 0x0f | 0x40 );
	$b[8] = chr( ord( $b[8] ) & 0x3f | 0x80 );

	return vsprintf( '%s%s-%s-%s-%s-%s%s%s', str_split( bin2hex( $b ), 4 ) );
}

/* ---------------------------------------------------------------------------
 * Adres değişimi: serileştirilmiş veri açılıp değiştirilir, uzunluklar bozulmaz
 * ------------------------------------------------------------------------- */

function srk_serilesmis( $v ) {
	$v = trim( $v );
	if ( 'N;' === $v ) {
		return true;
	}
	if ( strlen( $v ) < 4 || ':' !== $v[1] ) {
		return false;
	}
	$son = substr( $v, -1 );

	return ( ';' === $son || '}' === $son ) && false !== strpos( 'sabOid', $v[0] );
}

function srk_degistir( $v, array $ciftler ) {
	if ( is_string( $v ) ) {
		if ( srk_serilesmis( $v ) ) {
			$u = @unserialize( $v, array( 'allowed_classes' => false ) );
			if ( false !== $u || 'b:0;' === trim( $v ) ) {
				return serialize( srk_degistir( $u, $ciftler ) );
			}
		}

		return strtr( $v, $ciftler );
	}
	if ( is_array( $v ) ) {
		foreach ( $v as $k => $x ) {
			$v[ $k ] = srk_degistir( $x, $ciftler );
		}
	}

	// Sayı, mantıksal değer ve nesneler olduğu gibi kalır (nesne sınıfı bilinmeden açılmaz).
	return $v;
}

/* ---------------------------------------------------------------------------
 * Adımlar
 * ------------------------------------------------------------------------- */

function srk_baslat( array $paket ) {
	$al = function ( $k, $v = '' ) {
		return isset( $_POST[ $k ] ) && is_string( $_POST[ $k ] ) ? trim( $_POST[ $k ] ) : $v;
	};
	$kurulum = 'kurulum' === $paket['tur'];
	$db      = array(
		'sunucu'    => $al( 'db_sunucu', 'localhost' ),
		'ad'        => $al( 'db_ad' ),
		'kullanici' => $al( 'db_kullanici' ),
		'parola'    => isset( $_POST['db_parola'] ) && is_string( $_POST['db_parola'] ) ? $_POST['db_parola'] : '',
	);
	$onek  = $al( 'onek', $paket['onek'] );
	$adres = rtrim( $al( 'site_adresi' ), '/' );
	$ad    = $al( 'site_adi', $paket['site_adi'] );

	if ( '' === $db['ad'] || '' === $db['kullanici'] ) {
		srk_hata( 'Veritabanı adını ve kullanıcı adını yazın.', array( 'alan' => '' === $db['ad'] ? 'db_ad' : 'db_kullanici' ) );
	}
	if ( ! preg_match( '/^[A-Za-z0-9_]{1,20}$/', $onek ) ) {
		srk_hata( 'Tablo öneki yalnız harf, rakam ve alt çizgi içerebilir.', array( 'alan' => 'onek' ) );
	}
	if ( ! filter_var( $adres, FILTER_VALIDATE_URL ) || ! preg_match( '#^https?://[^/?\#]+(/[^?\#]*)?$#i', $adres ) ) {
		srk_hata( 'Site adresini https://alanadiniz.com biçiminde yazın.', array( 'alan' => 'site_adresi' ) );
	}
	if ( '' === $ad ) {
		srk_hata( 'Site adını yazın.', array( 'alan' => 'site_adi' ) );
	}
	$yonetici = null;
	if ( $kurulum ) {
		$yonetici = array( 'kullanici' => $al( 'yonetici_kullanici' ), 'eposta' => $al( 'yonetici_eposta' ) );
		$parola   = isset( $_POST['yonetici_parola'] ) && is_string( $_POST['yonetici_parola'] ) ? $_POST['yonetici_parola'] : '';
		if ( ! preg_match( '/^[A-Za-z0-9._@-]{3,60}$/', $yonetici['kullanici'] ) ) {
			srk_hata( 'Kullanıcı adı en az 3 karakter olmalı; harf, rakam, nokta, tire ve alt çizgi kullanın.', array( 'alan' => 'yonetici_kullanici' ) );
		}
		if ( ! filter_var( $yonetici['eposta'], FILTER_VALIDATE_EMAIL ) ) {
			srk_hata( 'Geçerli bir e-posta adresi yazın.', array( 'alan' => 'yonetici_eposta' ) );
		}
		if ( strlen( $parola ) < 10 ) {
			srk_hata( 'Parola en az 10 karakter olmalı.', array( 'alan' => 'yonetici_parola' ) );
		}
		$yonetici['karma'] = password_hash( $parola, PASSWORD_DEFAULT );
	}

	// Veritabanı bilgileri sahiplik doğrulanmadan önce denenir: kullanıcı hatayı hemen görür; veriye dokunulmaz.
	$c = srk_baglan( $db );
	if ( is_string( $c ) ) {
		srk_hata( $c, array( 'alan' => 'db_ad' ) );
	}
	$var = $c->query( "SHOW TABLES LIKE '" . $c->real_escape_string( srk_like( $onek ) ) . "%'" );
	$var = $var ? $var->num_rows : 0;
	$c->close();
	if ( $var && empty( $_POST['uzerine_yaz'] ) ) {
		srk_hata( 'Bu veritabanında "' . $onek . '" önekli ' . $var . ' tablo var. Boş bir veritabanı seçin, başka bir önek yazın ya da üzerine yazmayı onaylayın.', array( 'uzerine_yaz' => true ) );
	}

	// Sahiplik: lisans etkinleştirme ya da kurulum klasörüne dosya.
	$onceki = srk_durum();
	$lisans = null;
	$l      = $paket['lisans'] ?? null;
	$sonuc  = array( 'durum' => 'ulasilamadi' );
	if ( $l ) {
		$anahtar = strtoupper( preg_replace( '/\s+/', '', $al( 'lisans' ) ) );
		if ( '' === $anahtar ) {
			srk_hata( 'Lisans anahtarınızı yazın. ScriptRaf hesabınızda, Lisanslar sayfasında bulunur.', array( 'alan' => 'lisans' ) );
		}
		$instance = srk_uuid();
		$sonuc    = srk_lisans_etkinlestir( $l, $anahtar, $adres, $instance );
		if ( 'gecersiz' === $sonuc['durum'] || 'hata' === $sonuc['durum'] ) {
			srk_hata( $sonuc['mesaj'], array( 'alan' => 'lisans' ) );
		}
		if ( 'etkin' === $sonuc['durum'] ) {
			$lisans = array( 'anahtar' => $anahtar, 'instance' => $instance, 'veri' => $sonuc['veri'] );
		}
	}
	if ( 'etkin' !== $sonuc['durum'] ) {
		$kanit = $onceki['kanit'] ?? '';
		if ( ! $kanit || ! is_file( SRK_DIR . $kanit ) ) {
			$kanit = $kanit ? $kanit : 'scriptraf-' . bin2hex( random_bytes( 6 ) ) . '.txt';
			srk_durum_yaz( array( 'kanit' => $kanit ) + $onceki ); // Süren kurulumun bilgileri silinmez.
			srk_hata(
				( $l ? 'ScriptRaf lisans sunucusuna şu an ulaşılamıyor. ' : '' ) . 'Kurulumun size ait olduğunu doğrulamak için hosting dosya yöneticisinden "kurulum" klasörüne aşağıdaki adla boş bir dosya oluşturun, sonra tekrar deneyin.',
				array( 'kanit' => $kanit )
			);
		}
	}

	$jeton = bin2hex( random_bytes( 32 ) );
	srk_durum_yaz(
		array(
			'kilit'    => hash( 'sha256', $jeton ),
			'db'       => $db,
			'onek'     => $onek,
			'adres'    => $adres,
			'ad'       => $ad,
			'yonetici' => $yonetici,
			'lisans'   => $lisans,
			'adim'     => 'iceri',
			'ofset'    => strlen( SRK_BASLIK ),
		)
	);
	setcookie( 'srk_kilit', $jeton, array( 'path' => '/', 'httponly' => true, 'samesite' => 'Strict', 'secure' => srk_https() ) );
	srk_json( array( 'ok' => true, 'lisans' => (bool) $lisans ) );
}

function srk_adim( array $paket ) {
	$d = srk_durum();
	if ( ! srk_kilit_tamam( $d ) ) {
		srk_hata( 'Kurulum başka bir tarayıcıda başlatılmış ya da oturum süresi dolmuş. Sayfayı yenileyip bilgileri yeniden girin.' );
	}
	$c = srk_baglan( $d['db'] );
	if ( is_string( $c ) ) {
		srk_hata( $c );
	}
	@set_time_limit( 120 );
	$max   = (int) ini_get( 'max_execution_time' );
	$bitis = microtime( true ) + ( $max > 0 ? min( 8, $max / 3 ) : 8 );
	$eski  = (string) $paket['onek'];
	$t     = $d['onek'];

	while ( microtime( true ) < $bitis ) {
		if ( 'iceri' === $d['adim'] ) {
			$f = fopen( SRK_SQL, 'rb' );
			fseek( $f, $d['ofset'] );
			while ( microtime( true ) < $bitis && false !== ( $satir = fgets( $f ) ) ) {
				$sql = rtrim( $satir, "\r\n" );
				if ( '' !== $sql ) {
					if ( $eski !== $t ) {
						$sql = preg_replace( '/^(DROP TABLE IF EXISTS|CREATE TABLE|INSERT INTO) `' . preg_quote( $eski, '/' ) . '/', '$1 `' . $t, $sql, 1 );
					}
					$tamam = $c->query( $sql );
					// MySQL 8 karşılaştırma kuralı MariaDB'de yok: yakın karşılığıyla yeniden dene.
					if ( ! $tamam && 1273 === $c->errno ) {
						$tamam = $c->query( preg_replace( '/utf8mb4_0900_[a-z_]+/', 'utf8mb4_unicode_ci', $sql ) );
					}
					if ( ! $tamam ) {
						fclose( $f );
						srk_durum_yaz( $d );
						srk_hata( 'Veritabanı aktarımı durdu: ' . $c->error . ' Sorunu giderip "Tekrar dene" deyin; aktarım kaldığı yerden sürer.', array( 'tekrar' => true ) );
					}
				}
				$d['ofset'] = ftell( $f );
			}
			$bitti = feof( $f );
			fclose( $f );
			if ( $bitti ) {
				$d['adim'] = 'onek';
			}
		} elseif ( 'onek' === $d['adim'] ) {
			if ( $eski !== $t ) {
				$c->query( "UPDATE `{$t}options` SET option_name = '{$t}user_roles' WHERE option_name = '" . $c->real_escape_string( $eski . 'user_roles' ) . "'" );
				$c->query( "UPDATE `{$t}usermeta` SET meta_key = CONCAT('{$t}', SUBSTRING(meta_key, " . ( strlen( $eski ) + 1 ) . ")) WHERE meta_key LIKE '" . $c->real_escape_string( srk_like( $eski ) ) . "%'" );
			}
			$tablolar = array();
			$r        = $c->query( "SHOW TABLES LIKE '" . $c->real_escape_string( srk_like( $t ) ) . "%'" );
			while ( $r && ( $row = $r->fetch_row() ) ) {
				$tablolar[] = $row[0];
			}
			$d['tablolar'] = $tablolar;
			$d['tablo']    = 0;
			$d['son']      = null;
			$d['adim']     = 'adres';
		} elseif ( 'adres' === $d['adim'] ) {
			if ( ! srk_adres_degistir( $c, $d, $paket, $bitis ) ) {
				continue;
			}
			$d['adim'] = 'son';
		} elseif ( 'son' === $d['adim'] ) {
			$sonuc = srk_bitir( $c, $d, $paket );
			srk_json( array( 'ok' => true, 'bitti' => true ) + $sonuc );
		}
	}
	srk_durum_yaz( $d );
	$yuzde = 'iceri' === $d['adim'] ? (int) floor( 85 * $d['ofset'] / max( 1, filesize( SRK_SQL ) ) ) : ( 'adres' === $d['adim'] ? 85 + (int) floor( 10 * $d['tablo'] / max( 1, count( $d['tablolar'] ) ) ) : 95 );
	$mesaj = array( 'iceri' => 'Veritabanı aktarılıyor…', 'onek' => 'Tablolar hazırlanıyor…', 'adres' => 'Site adresi güncelleniyor…', 'son' => 'Kurulum tamamlanıyor…' );
	srk_json( array( 'ok' => true, 'bitti' => false, 'yuzde' => $yuzde, 'mesaj' => $mesaj[ $d['adim'] ] ) );
}

/**
 * Eski adresi yenisiyle değiştirir: her tabloda birincil anahtara göre 200'er satır.
 *
 * @return bool Bitti mi.
 */
function srk_adres_degistir( mysqli $c, array &$d, array $paket, $bitis ) {
	$eski    = rtrim( (string) $paket['site_adresi'], '/' );
	$yeni    = $d['adres'];
	$ciftler = array();
	if ( $eski && $eski !== $yeni ) {
		$diger = 0 === strpos( $eski, 'https://' ) ? 'http://' . substr( $eski, 8 ) : 'https://' . substr( $eski, 7 );
		foreach ( array( $eski, $diger ) as $e ) {
			$ciftler[ $e ]                          = $yeni;
			$ciftler[ str_replace( '/', '\/', $e ) ] = str_replace( '/', '\/', $yeni ); // JSON içindeki adresler.
		}
	}
	$kok = rtrim( str_replace( '\\', '/', (string) realpath( SRK_KOK ) ), '/' ) . '/';
	if ( ! empty( $paket['kok'] ) && $paket['kok'] !== $kok ) {
		$ciftler[ $paket['kok'] ] = $kok;
	}
	$igneler = array_unique( array_filter( array( srk_host( $eski ), $paket['kok'] ?? '' ) ) );
	if ( ! $ciftler || ! $igneler ) {
		return true;
	}

	while ( $d['tablo'] < count( $d['tablolar'] ) ) {
		if ( microtime( true ) >= $bitis ) {
			return false;
		}
		$tablo = $d['tablolar'][ $d['tablo'] ];
		$pk    = array();
		$metin = array();
		$r     = $c->query( "SHOW COLUMNS FROM `$tablo`" );
		while ( $r && ( $s = $r->fetch_assoc() ) ) {
			if ( 'PRI' === $s['Key'] ) {
				$pk[] = $s['Field'];
			}
			if ( preg_match( '/char|text/i', $s['Type'] ) ) {
				$metin[] = $s['Field'];
			}
		}
		$metin = array_diff( $metin, $pk );
		if ( 1 !== count( $pk ) || ! $metin ) {
			++$d['tablo'];
			$d['son'] = null;
			continue;
		}
		$pk    = $pk[0];
		$kosul = array();
		foreach ( $metin as $s ) {
			foreach ( $igneler as $i ) {
				$kosul[] = "`$s` LIKE '%" . $c->real_escape_string( srk_like( $i ) ) . "%'";
			}
		}
		$sql = "SELECT `$pk`, `" . implode( '`, `', $metin ) . "` FROM `$tablo` WHERE (" . implode( ' OR ', $kosul ) . ')'
			. ( null !== $d['son'] ? " AND `$pk` > '" . $c->real_escape_string( (string) $d['son'] ) . "'" : '' ) . " ORDER BY `$pk` LIMIT 200";
		$r   = $c->query( $sql );
		$say = 0;
		while ( $r && ( $satir = $r->fetch_assoc() ) ) {
			++$say;
			$d['son'] = $satir[ $pk ];
			foreach ( $metin as $s ) {
				if ( null === $satir[ $s ] ) {
					continue;
				}
				$yeni_deger = srk_degistir( $satir[ $s ], $ciftler );
				if ( $yeni_deger !== $satir[ $s ] ) {
					$g = $c->prepare( "UPDATE `$tablo` SET `$s` = ? WHERE `$pk` = ?" );
					$g->bind_param( 'ss', $yeni_deger, $d['son'] );
					$g->execute();
					$g->close();
				}
			}
		}
		if ( $say < 200 ) {
			++$d['tablo'];
			$d['son'] = null;
		}
	}

	return true;
}

/**
 * Son ayarlar, yönetici, lisans, wp-config.php; kurulum klasörünü siler.
 *
 * @return array Kullanıcıya gösterilecek bağlantılar.
 */
function srk_bitir( mysqli $c, array $d, array $paket ) {
	$t = $d['onek'];
	$q = function ( $sql, ...$degerler ) use ( $c ) {
		$g = $c->prepare( $sql );
		if ( $degerler ) {
			$g->bind_param( str_repeat( 's', count( $degerler ) ), ...$degerler );
		}
		$g->execute();
		$id = $g->insert_id;
		$g->close();

		return $id;
	};
	$secenek = function ( $ad, $deger ) use ( $q, $t ) {
		$q( "INSERT INTO `{$t}options` (option_name, option_value, autoload) VALUES (?, ?, 'off') ON DUPLICATE KEY UPDATE option_value = VALUES(option_value)", $ad, $deger );
	};

	$q( "UPDATE `{$t}options` SET option_value = ? WHERE option_name IN ('siteurl', 'home')", $d['adres'] );
	$q( "UPDATE `{$t}options` SET option_value = ? WHERE option_name = 'blogname'", $d['ad'] );
	// Kalıcı bağlantı kuralları ve geçici kayıtlar yeni adresle yeniden üretilir.
	$c->query( "DELETE FROM `{$t}options` WHERE option_name = 'rewrite_rules' OR option_name LIKE '\\_transient\\_%' OR option_name LIKE '\\_site\\_transient\\_%'" );

	if ( 'kurulum' === $paket['tur'] && $d['yonetici'] ) {
		$y = $d['yonetici'];
		$c->query( "DELETE FROM `{$t}users`" );
		$c->query( "DELETE FROM `{$t}usermeta`" );
		$id = $q(
			"INSERT INTO `{$t}users` (user_login, user_pass, user_nicename, user_email, user_url, user_registered, user_activation_key, user_status, display_name) VALUES (?, ?, ?, ?, '', ?, '', 0, ?)",
			$y['kullanici'],
			$y['karma'],
			trim( preg_replace( '/[^a-z0-9-]+/', '-', strtolower( $y['kullanici'] ) ), '-' ),
			$y['eposta'],
			gmdate( 'Y-m-d H:i:s' ),
			$y['kullanici']
		);
		$meta = array(
			$t . 'capabilities'    => serialize( array( 'administrator' => true ) ),
			$t . 'user_level'      => '10',
			'nickname'             => $y['kullanici'],
			'rich_editing'         => 'true',
			'syntax_highlighting'  => 'true',
			'comment_shortcuts'    => 'false',
			'admin_color'          => 'fresh',
			'use_ssl'              => '0',
			'show_admin_bar_front' => 'true',
			'locale'               => '',
		);
		foreach ( $meta as $k => $v ) {
			$q( "INSERT INTO `{$t}usermeta` (user_id, meta_key, meta_value) VALUES (?, ?, ?)", (string) $id, $k, $v );
		}
		$q( "UPDATE `{$t}posts` SET post_author = ?", (string) $id );
		$q( "UPDATE `{$t}options` SET option_value = ? WHERE option_name = 'admin_email'", $y['eposta'] );
		$c->query( "DELETE FROM `{$t}options` WHERE option_name IN ('new_admin_email', 'adminhash')" );
	}

	$l = $paket['lisans'] ?? null;
	if ( $l && $d['lisans'] ) {
		$v = $d['lisans']['veri'];
		$secenek(
			'scriptraf_license_' . str_replace( '-', '_', $l['urun'] ),
			serialize(
				array(
					'key'         => $d['lisans']['anahtar'],
					'instance'    => $d['lisans']['instance'],
					'instance_of' => srk_host( $d['adres'] ),
					'status'      => 'active',
					'code'        => (string) ( $v['code'] ?? '' ),
					'message'     => strip_tags( (string) ( $v['message'] ?? '' ) ),
					'domain'      => (string) $v['domain'],
					'environment' => (string) ( $v['environment'] ?? '' ),
					'term'        => (string) ( $v['term'] ?? '' ),
					'expires_at'  => (string) ( $v['expires_at'] ?? '' ),
					'checked_at'  => time(),
					'error'       => '',
					'error_at'    => 0,
				)
			)
		);
	}
	$c->close();

	srk_config_yaz( $d, $paket );
	$silindi = srk_sil_klasor( rtrim( SRK_DIR, '/' ) );
	$panel   = trim( (string) ( $paket['panel'] ?? 'wp-admin' ), '/' );

	return array(
		'site'    => $d['adres'] . '/',
		'panel'   => $d['adres'] . '/' . $panel . '/',
		'lisans'  => (bool) $d['lisans'],
		'urun'    => (bool) $l,
		'uyari'   => $silindi ? '' : 'Kurulum klasörü silinemedi. Hosting dosya yöneticisinden "kurulum" klasörünü silin.',
	);
}

function srk_config_yaz( array $d, array $paket ) {
	$sabitler = array( 'AUTH_KEY', 'SECURE_AUTH_KEY', 'LOGGED_IN_KEY', 'NONCE_KEY', 'AUTH_SALT', 'SECURE_AUTH_SALT', 'LOGGED_IN_SALT', 'NONCE_SALT' );
	// Yedekte eski anahtarlar korunur (şifreli kaydedilmiş ayarlar çözülebilsin); yeni kurulumda her site kendi anahtarını alır.
	$eski = 'yedek' === $paket['tur'] && is_file( SRK_DIR . 'anahtarlar.php' ) ? (array) include SRK_DIR . 'anahtarlar.php' : array();
	$x    = function ( $v ) {
		return var_export( (string) $v, true );
	};
	$icerik = trim( (string) ( $paket['icerik_klasoru'] ?? 'wp-content' ), '/' );
	$api    = isset( $paket['lisans']['api'] ) ? preg_replace( '#/api/v1/licenses/?$#', '', (string) $paket['lisans']['api'] ) : '';

	$php  = "<?php\n/**\n * WordPress ayarları. ScriptRaf kurulum sihirbazı " . gmdate( 'Y-m-d H:i' ) . " UTC'de yazdı.\n */\n\n";
	$php .= 'define( \'DB_NAME\', ' . $x( $d['db']['ad'] ) . " );\n";
	$php .= 'define( \'DB_USER\', ' . $x( $d['db']['kullanici'] ) . " );\n";
	$php .= 'define( \'DB_PASSWORD\', ' . $x( $d['db']['parola'] ) . " );\n";
	$php .= 'define( \'DB_HOST\', ' . $x( $d['db']['sunucu'] ) . " );\n";
	$php .= "define( 'DB_CHARSET', 'utf8mb4' );\ndefine( 'DB_COLLATE', '' );\n\n";
	foreach ( $sabitler as $s ) {
		$deger = ! empty( $eski[ $s ] ) ? $eski[ $s ] : substr( strtr( base64_encode( random_bytes( 48 ) ), '+/', '-_' ), 0, 64 );
		$php  .= "define( '$s', " . $x( $deger ) . " );\n";
	}
	$php .= "\n\$table_prefix = " . $x( $d['onek'] ) . ";\n\n";
	$php .= "define( 'WP_CONTENT_DIR', __DIR__ . '/" . $icerik . "' );\n";
	$php .= 'define( \'WP_CONTENT_URL\', ' . $x( $d['adres'] . '/' . $icerik ) . " );\n";
	if ( $api && 'https://scriptraf.com' !== $api ) {
		$php .= 'define( \'SCRIPTRAF_API_URL\', ' . $x( $api ) . " );\n";
	}
	$php .= "define( 'WP_DEBUG', false );\n\n";
	$php .= "if ( ! defined( 'ABSPATH' ) ) {\n\tdefine( 'ABSPATH', __DIR__ . '/' );\n}\n\nrequire_once ABSPATH . 'wp-settings.php';\n";

	$gecici = SRK_KOK . 'wp-config.php.yeni';
	if ( false === file_put_contents( $gecici, $php, LOCK_EX ) || ! rename( $gecici, SRK_KOK . 'wp-config.php' ) ) {
		@unlink( $gecici );
		srk_hata( 'wp-config.php yazılamadı: site klasörüne yazma izni verin ve "Tekrar dene" deyin.', array( 'tekrar' => true ) );
	}
	if ( function_exists( 'opcache_invalidate' ) ) {
		@opcache_invalidate( SRK_KOK . 'wp-config.php', true );
	}
}

/* ---------------------------------------------------------------------------
 * İstek
 * ------------------------------------------------------------------------- */

if ( srk_kurulu() ) {
	srk_sil_klasor( rtrim( SRK_DIR, '/' ) );
	http_response_code( 404 );
	exit( 'Kurulum tamamlanmış.' );
}

$paket = srk_paket();
$islem = 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? '' ) && isset( $_POST['islem'] ) ? (string) $_POST['islem'] : '';
if ( 'baslat' === $islem && $paket ) {
	srk_baslat( $paket );
}
if ( 'adim' === $islem && $paket ) {
	srk_adim( $paket );
}

$kurulum   = $paket && 'kurulum' === $paket['tur'];
$icerik    = $paket ? trim( (string) ( $paket['icerik_klasoru'] ?? 'wp-content' ), '/' ) : 'wp-content';
$yuklemeler = SRK_KOK . $icerik . '/uploads';
$kontroller = array(
	array( 'Kurulum dosyaları', $paket && is_file( SRK_SQL ), 'Paket eksik açılmış. ZIP\'i yeniden yükleyip açın.' ),
	array( 'PHP ' . PHP_VERSION, version_compare( PHP_VERSION, (string) ( $paket['php_en_az'] ?? '7.4' ), '>=' ), 'PHP ' . ( $paket['php_en_az'] ?? '7.4' ) . ' ya da üstü gerekiyor. Hosting panelinizden PHP sürümünü yükseltin.' ),
	array( 'MySQL desteği', extension_loaded( 'mysqli' ), 'PHP mysqli eklentisi gerekiyor. Hosting firmanızdan açmasını isteyin.' ),
	array( 'Site klasörüne yazma izni', is_writable( SRK_KOK ), 'Ayar dosyası (wp-config.php) yazılamıyor. Site klasörüne yazma izni verin.' ),
	array( 'Kurulum klasörüne yazma izni', is_writable( SRK_DIR ), '"kurulum" klasörüne yazma izni verin.' ),
	array( 'Yüklemeler klasörüne yazma izni', is_dir( $yuklemeler ) ? is_writable( $yuklemeler ) : is_writable( SRK_KOK . $icerik ), 'Görsel yüklemek için "' . $icerik . '/uploads" klasörüne yazma izni verin.' ),
);
$hazir    = ! in_array( false, array_column( $kontroller, 1 ), true );
$urun     = $paket['lisans']['ad'] ?? ( $paket['site_adi'] ?? '' );
$durum    = srk_durum();
$yarim    = srk_kilit_tamam( $durum ) && ! empty( $durum['adim'] );
$eylem    = srk_adres() . '/kurulum/index.php';
?><!doctype html>
<html lang="tr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?php echo $kurulum ? 'Kurulum' : 'Yedekten geri yükleme'; ?> · ScriptRaf</title>
<style>
*{box-sizing:border-box}body{margin:0;background:#f4f4f2;color:#1d1d1f;font:15px/1.55 system-ui,-apple-system,"Segoe UI",Roboto,sans-serif}
.k{max-width:640px;margin:0 auto;padding:40px 20px 64px}.ust{display:flex;align-items:center;justify-content:space-between;gap:16px;margin-bottom:28px}
.ust svg{height:22px;width:auto}.ust span{color:#6e6e73;font-size:13px}h1{font-size:26px;line-height:1.2;margin:0 0 6px;letter-spacing:-.01em}.alt{color:#6e6e73;margin:0 0 24px}
.kart{background:#fff;border:1px solid #e3e3e0;border-radius:14px;padding:22px;margin-bottom:16px}.kart h2{font-size:15px;margin:0 0 4px}.kart p.not{color:#6e6e73;font-size:13px;margin:0 0 14px}
.kontrol{list-style:none;margin:0;padding:0;display:grid;gap:6px}.kontrol li{display:flex;gap:10px;align-items:baseline}.kontrol b{flex:none;width:18px;text-align:center}.ok b{color:#1a7f37}.yok b{color:#b42318}.yok small{display:block;color:#b42318}
label{display:block;font-weight:600;font-size:13px;margin:12px 0 6px}input[type=text],input[type=password],input[type=email],input[type=url]{width:100%;font:inherit;padding:10px 12px;border:1px solid #c9c9c5;border-radius:9px;background:#fff}
input:focus{outline:2px solid #1d1d1f;outline-offset:1px}.cift{display:grid;grid-template-columns:1fr 1fr;gap:0 12px}@media(max-width:560px){.cift{grid-template-columns:1fr}}
.ipucu{color:#6e6e73;font-size:12.5px;margin:6px 0 0}.hata-alan input{border-color:#b42318}
.dugme{display:inline-flex;align-items:center;justify-content:center;gap:8px;font:inherit;font-weight:600;padding:12px 22px;border-radius:10px;border:0;background:#1d1d1f;color:#fff;cursor:pointer;text-decoration:none}
.dugme[disabled]{opacity:.6;cursor:progress}.dugme.ikincil{background:#fff;color:#1d1d1f;border:1px solid #c9c9c5}
.mesaj{border-radius:10px;padding:12px 14px;margin:0 0 16px}.mesaj.hata{background:#fdecea;color:#8a1c12}.mesaj.bilgi{background:#eef4ff;color:#173b7a}.mesaj code{font-size:14px;background:#fff;padding:2px 6px;border-radius:5px;user-select:all}
.cubuk{height:8px;border-radius:99px;background:#ececea;overflow:hidden;margin:14px 0 10px}.cubuk span{display:block;height:100%;width:0;background:#1d1d1f;transition:width .4s}
.onay{display:flex;gap:8px;align-items:flex-start;font-weight:400;margin-top:12px}[hidden]{display:none!important}
</style>
</head>
<body>
<div class="k">
	<div class="ust">
		<svg viewBox="0 0 494.3 97.7" role="img" aria-label="ScriptRaf" fill="#1d1d1f"><polygon points="56.5 .4 0 48.1 0 97.7 56.5 48.5 56.5 .4"/><polygon points="113 .4 56.5 48.5 56.5 97.7 113 48.8 113 .4"/><polygon points="169.5 .4 113 48.8 113 97.7 169.5 49.2 169.5 .4"/><path d="M214.4,70.5q-10.4,0-16.1-4.6t-5.7-12.9h11.5q0,4.7,2.6,6.5,2.7,1.8,8.1,1.8,8.5,0,8.5-5.7,0-2.6-1.9-3.8-1.8-1.2-7.1-2.2l-4-.7q-16.7-2.8-16.7-15.6,0-6.8,5.1-10.8,5.1-4,14.4-4,9.9,0,15.2,4.2,5.2,4.2,5.6,12h-11.2q-.2-3.6-2.5-5.3-2.2-1.7-6.9-1.7-7.6,0-7.6,5.1,0,2.5,1.8,3.8,1.9,1.4,6.6,2.3l4.2.7q9.1,1.6,13.1,5.2,4.1,3.6,4.1,10,0,7.6-5.6,11.7Q224.3,70.5,214.4,70.5Z"/><path d="M255.5,70.2q-8.5,0-13.5-5.1t-5.1-13.7,5.1-13.8,13.5-5.1,12.1,3.9,5.5,10.5h-10.9q-.9-5.5-6.7-5.5-7.5,0-7.5,10,0,9.9,7.5,9.9,6.3,0,6.9-6.1h10.9q-.5,6.9-5.4,11Q263,70.3,255.5,70.2Z"/><path d="M298.3,32.8q.3,0,2.4.1v9.9h-2.8q-9.6,0-9.6,9.8v16.8h-10.9v-36.1h10.7v6.7Q290.6,32.8,298.3,32.8Z"/><path d="M316,69.4h-10.9v-36.1h10.9V69.4Z"/><polygon points="316 14.6 305.1 23.9 305.1 33.3 316 24 316 14.6"/><path d="M342.5,32.5q7.3,0,11.6,5.1t4.2,13.8-4.2,13.8-11.6,5-10.6-5.2v18.1h-10.9v-49.8h10.6v4.9Q335.3,32.5,342.5,32.5ZM339.5,61.5q3.6,0,5.7-2.7,2-2.7,2-7.7,0-9.9-7.7-9.9-7.7,0-7.7,10.2Q331.8,61.5,339.5,61.5Z"/><path d="M382.3,33.3v8h-6.9v16.9q0,1.8.9,2.4t3.2.7h2.8v8.1q-1.9.3-5,.3-6.8,0-9.8-2.4-3-2.4-3-8v-18h-5.4v-8h5.4v-10.7h10.9v10.7S382.3,33.3,382.3,33.3Z"/><path d="M431,57l.3,7q.1,3.4,1.4,5.4h-12.1q-1.2-2.1-1.2-5.4l-.2-5.6q-.2-4.2-1.9-5.7t-5.5-1.6h-9.6v18.3h-11.8V19.6h23.5q8.8,0,13.4,3.9,4.7,3.9,4.7,10.5,0,8.6-8.1,11.8,3.9,1.3,5.4,3.9Q430.8,52.3,431,57ZM402.2,29.1v13.1h10.4q3.4,0,5.3-1.7,1.9-1.7,1.9-4.9,0-6.5-7.4-6.5H402.2Z"/><path d="M470.1,69.4h-10.9q-.9-1.6-.9-4-3.7,4.9-11.6,4.8-5.9,0-9.5-2.9t-3.6-8.1q0-10.1,14.1-11.3l5.7-.4q4.7-.5,4.6-3.6,0-3.6-5.5-3.7-3.3,0-4.7,1.1-1.4,1-1.6,3.7h-10.9q1-12.5,17.3-12.5,16.1,0,16.1,11.1v19.2Q468.7,67.3,470.1,69.4ZM450,62.9q3.7,0,5.9-1.9,2.1-1.9,2.2-5.8v-2.6q-1,1-3.7,1.4l-4.5.5q-5.2.5-5.2,4.3,0,1.9,1.4,3Q447.5,62.9,450,62.9Z"/><path d="M494.3,27.7h-2.9q-4.3,0-4.3,3.9v1.7h7.1v8h-7.1v28.1h-10.9v-28.1h-5.4v-8h5.4v-2.1q0-5.4,3.2-8.6t9.8-3.3q2.4,0,5.1.3V27.7Z"/></svg>
		<span><?php echo srk_e( $urun ); ?></span>
	</div>

	<?php if ( ! $paket ) : ?>
		<h1>Kurulum dosyaları bulunamadı</h1>
		<p class="alt">Paket eksik açılmış görünüyor. ZIP dosyasını yeniden yükleyip açın.</p>
	<?php else : ?>
	<section data-ekran="form"<?php echo $yarim ? ' hidden' : ''; ?>>
		<h1><?php echo $kurulum ? 'Sitenizi kuralım' : 'Yedeği geri yükleyelim'; ?></h1>
		<p class="alt"><?php echo $kurulum ? 'Birkaç bilgiyle siteniz demodaki içerikleriyle birlikte hazır olacak. Kurulum birkaç dakika sürer.' : 'Yedekteki dosyalar yerinde. Veritabanı bilgilerini girin; site, yedeğin alındığı anki hâline döner.'; ?></p>

		<div class="kart">
			<h2>Sunucu kontrolü</h2>
			<ul class="kontrol">
				<?php foreach ( $kontroller as $k ) : ?>
					<li class="<?php echo $k[1] ? 'ok' : 'yok'; ?>"><b aria-hidden="true"><?php echo $k[1] ? '✓' : '✕'; ?></b><span><?php echo srk_e( $k[0] ); ?><?php echo $k[1] ? '' : '<small>' . srk_e( $k[2] ) . '</small>'; ?></span></li>
				<?php endforeach; ?>
			</ul>
		</div>

		<?php if ( $hazir ) : ?>
		<form method="post" action="<?php echo srk_e( $eylem ); ?>" data-form novalidate>
			<input type="hidden" name="islem" value="baslat">
			<div class="mesaj hata" data-hata role="alert" hidden></div>

			<?php if ( ! empty( $paket['lisans'] ) ) : ?>
			<div class="kart">
				<h2>Lisans</h2>
				<p class="not">ScriptRaf hesabınızda, Lisanslar sayfasında bulunur. Lisans bu sitenin adresi için etkinleşir.</p>
				<label for="lisans">Lisans anahtarı</label>
				<input type="text" id="lisans" name="lisans" autocomplete="off" spellcheck="false" required>
			</div>
			<?php endif; ?>

			<div class="kart">
				<h2>Veritabanı</h2>
				<p class="not">Hosting panelinizde (ör. cPanel › MySQL Veritabanları) oluşturduğunuz boş veritabanının bilgileri.</p>
				<div class="cift">
					<div><label for="db_ad">Veritabanı adı</label><input type="text" id="db_ad" name="db_ad" required autocomplete="off"></div>
					<div><label for="db_kullanici">Kullanıcı adı</label><input type="text" id="db_kullanici" name="db_kullanici" required autocomplete="off"></div>
					<div><label for="db_parola">Parola</label><input type="password" id="db_parola" name="db_parola" autocomplete="off"></div>
					<div><label for="db_sunucu">Sunucu</label><input type="text" id="db_sunucu" name="db_sunucu" value="localhost" required></div>
				</div>
				<details><summary class="ipucu" style="cursor:pointer">Gelişmiş</summary>
					<label for="onek">Tablo öneki</label><input type="text" id="onek" name="onek" value="<?php echo srk_e( $paket['onek'] ); ?>">
					<p class="ipucu">Aynı veritabanında birden fazla site varsa her birine farklı önek verin.</p>
				</details>
				<label class="onay" data-uzerine hidden><input type="checkbox" name="uzerine_yaz" value="1"> <span>Bu tabloların üzerine yazılsın (içlerindeki veriler silinir).</span></label>
			</div>

			<div class="kart">
				<h2>Site</h2>
				<label for="site_adresi">Site adresi</label>
				<input type="url" id="site_adresi" name="site_adresi" value="<?php echo srk_e( srk_adres() ); ?>" required>
				<p class="ipucu">Sitenin açılacağı adres. SSL sertifikanız varsa https ile başlamalı.</p>
				<label for="site_adi">Site adı</label>
				<input type="text" id="site_adi" name="site_adi" value="<?php echo srk_e( $paket['site_adi'] ?? '' ); ?>" required>
			</div>

			<?php if ( $kurulum ) : ?>
			<div class="kart">
				<h2>Yönetici hesabı</h2>
				<p class="not">Yönetim paneline bu bilgilerle gireceksiniz.</p>
				<div class="cift">
					<div><label for="yonetici_kullanici">Kullanıcı adı</label><input type="text" id="yonetici_kullanici" name="yonetici_kullanici" autocomplete="username" required></div>
					<div><label for="yonetici_eposta">E-posta</label><input type="email" id="yonetici_eposta" name="yonetici_eposta" autocomplete="email" required></div>
				</div>
				<label for="yonetici_parola">Parola</label>
				<input type="password" id="yonetici_parola" name="yonetici_parola" autocomplete="new-password" minlength="10" required>
				<p class="ipucu">En az 10 karakter. Bir yere not edin.</p>
			</div>
			<?php endif; ?>

			<button type="submit" class="dugme" data-gonder><?php echo $kurulum ? 'Kur' : 'Geri yükle'; ?></button>
		</form>
		<?php else : ?>
			<div class="mesaj hata">Kuruluma geçmeden önce kırmızı işaretli sorunları giderin, sonra sayfayı yenileyin.</div>
		<?php endif; ?>
	</section>

	<section data-ekran="ilerleme"<?php echo $yarim ? '' : ' hidden'; ?>>
		<h1><?php echo $kurulum ? 'Kuruluyor' : 'Geri yükleniyor'; ?></h1>
		<p class="alt">Bu sayfayı kapatmayın.</p>
		<div class="kart">
			<div class="cubuk"><span data-cubuk></span></div>
			<p data-mesaj role="status" aria-live="polite"><?php echo $yarim ? 'Kurulum yarıda kalmış. Devam edebilirsiniz.' : 'Başlıyor…'; ?></p>
			<div class="mesaj hata" data-adim-hata role="alert" hidden></div>
			<p data-tekrar<?php echo $yarim ? '' : ' hidden'; ?>><button type="button" class="dugme" data-devam><?php echo $yarim ? 'Devam et' : 'Tekrar dene'; ?></button> <button type="button" class="dugme ikincil" data-bastan>Baştan başla</button></p>
		</div>
	</section>

	<section data-ekran="bitti" hidden>
		<h1>Siteniz hazır</h1>
		<p class="alt" data-bitti-not></p>
		<div class="mesaj bilgi" data-lisans-not hidden>Lisans etkinleştirilemedi (ScriptRaf'a ulaşılamadı). Panelde Görünüm › Tema lisansı sayfasından etkinleştirin; o zamana kadar site açık kalır, modül düzenleme kilitlidir.</div>
		<div class="mesaj hata" data-uyari hidden></div>
		<p><a class="dugme" data-panel href="#">Yönetim paneline git</a> <a class="dugme ikincil" data-site href="#">Siteyi aç</a></p>
	</section>
	<?php endif; ?>
</div>
<script>
(() => {
	const $ = (s) => document.querySelector(s);
	const form = $('[data-form]');
	const ekran = (ad) => document.querySelectorAll('[data-ekran]').forEach((e) => { e.hidden = e.dataset.ekran !== ad; });
	const eylem = <?php echo json_encode( $eylem ); ?>;
	const gonder = (veri) => fetch(eylem, { method: 'POST', body: veri, credentials: 'same-origin' }).then((r) => r.json());
	const hataGoster = (kutu, m) => { kutu.innerHTML = ''; kutu.append(m); kutu.hidden = false; kutu.scrollIntoView({ block: 'center', behavior: 'smooth' }); };

	const ilerle = async () => {
		$('[data-tekrar]').hidden = true; $('[data-adim-hata]').hidden = true;
		try {
			for (;;) {
				const v = new FormData(); v.append('islem', 'adim');
				const r = await gonder(v);
				if (!r.ok) { hataGoster($('[data-adim-hata]'), r.hata); $('[data-devam]').textContent = 'Tekrar dene'; $('[data-tekrar]').hidden = false; return; }
				if (r.bitti) {
					$('[data-panel]').href = r.panel; $('[data-site]').href = r.site;
					$('[data-bitti-not]').textContent = 'Panel adresiniz: ' + r.panel + ' — bu adresi kaydedin.';
					$('[data-lisans-not]').hidden = !r.urun || r.lisans;
					if (r.uyari) hataGoster($('[data-uyari]'), r.uyari);
					ekran('bitti'); return;
				}
				$('[data-cubuk]').style.width = r.yuzde + '%';
				$('[data-mesaj]').textContent = r.mesaj + ' %' + r.yuzde;
			}
		} catch (e) {
			hataGoster($('[data-adim-hata]'), 'Bağlantı kesildi. "Tekrar dene" deyin; kurulum kaldığı yerden sürer.');
			$('[data-tekrar]').hidden = false;
		}
	};

	$('[data-devam]')?.addEventListener('click', ilerle);
	$('[data-bastan]')?.addEventListener('click', () => ekran('form'));

	form?.addEventListener('submit', async (e) => {
		e.preventDefault();
		const btn = $('[data-gonder]'), kutu = $('[data-hata]');
		form.querySelectorAll('.hata-alan').forEach((a) => a.classList.remove('hata-alan'));
		btn.disabled = true; btn.textContent = 'Kontrol ediliyor…'; kutu.hidden = true;
		let r;
		try { r = await gonder(new FormData(form)); } catch (err) { r = { ok: false, hata: 'Sunucuya ulaşılamadı. Tekrar deneyin.' }; }
		btn.disabled = false; btn.textContent = <?php echo json_encode( $kurulum ? 'Kur' : 'Geri yükle' ); ?>;
		if (!r.ok) {
			const m = document.createElement('div'); m.textContent = r.hata;
			if (r.kanit) { const p = document.createElement('p'); p.innerHTML = 'Dosya adı: <code></code>'; p.querySelector('code').textContent = r.kanit; m.append(p); }
			if (r.uzerine_yaz) $('[data-uzerine]').hidden = false;
			if (r.alan) { const a = form.querySelector('[name="' + r.alan + '"]'); a?.parentElement.classList.add('hata-alan'); a?.focus(); }
			hataGoster(kutu, m);
			return;
		}
		ekran('ilerleme');
		ilerle();
	});
})();
</script>
</body>
</html>
