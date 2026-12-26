<?php
/**
 * Yedek motoru: veritabanını ve dosyaları parça parça tek ZIP'e yazar. Her çağrı (srbk_adim) en fazla birkaç saniye
 * çalışır ve kaldığı yeri srbk_is option'ına yazar; sekme kapanırsa yedek panelde "Devam et" ile sürer.
 *
 * ZIP biçimi (kurulum sihirbazı okur):
 *   <WordPress dosyaları>           gerçek wp-config.php hariç
 *   wp-config.php                   sihirbaza yönlendiren geçici dosya
 *   kurulum/index.php               sihirbaz (bu eklentinin kurulum/ klasöründen)
 *   kurulum/veritabani.sql.php      ilk satır "<?php exit; ?>", sonra satır başına bir SQL cümlesi
 *   kurulum/paket.php               ilk satır "<?php exit; ?>", sonra JSON: tür, kaynak adres, tablo öneki, lisans bilgisi
 *   kurulum/anahtarlar.php          yalnız yedekte: wp-config gizli anahtarları (şifreli ayarlar çözülebilsin diye)
 *
 * @package ScriptRaf_Backup
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Yedeklerin durduğu klasör. Önce site kökünün bir üstü (web'den erişilemez), olmazsa içerik klasörü. Ad noktayla
 * başlar (alan adı olamaz, çoğu sunucu nokta klasörü sunmaz) ve siteye özel bir parça taşır; içerik klasöründeyse
 * dışarıdan okunamadığı denenir.
 *
 * @param bool $dene İçerik klasöründeyse web'den erişimi dene.
 * @return string|WP_Error Sonunda / olan yol.
 */
function srbk_klasor( $dene = false ) {
	$ad   = '.scriptraf-yedekler-' . substr( wp_hash( 'scriptraf-backup' ), 0, 16 );
	$disi = dirname( untrailingslashit( ABSPATH ) ) . '/' . $ad;
	$ici  = WP_CONTENT_DIR . '/' . $ad;
	foreach ( array( $disi, $ici ) as $dir ) {
		// open_basedir dışındaki yol uyarı verir: @.
		if ( ! @is_dir( $dir ) && ( ! @is_writable( dirname( $dir ) ) || ! @mkdir( $dir, 0750 ) ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors, WordPress.WP.AlternativeFunctions
			continue;
		}
		if ( ! wp_is_writable( $dir ) ) {
			continue;
		}
		$koruma = array(
			'index.php'  => "<?php\n// Sessiz.\n",
			'.htaccess'  => "<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\nDeny from all\n</IfModule>\n",
			'web.config' => '<?xml version="1.0"?><configuration><system.webServer><authorization><deny users="*" /></authorization></system.webServer></configuration>',
		);
		foreach ( $koruma as $dosya => $icerik ) {
			if ( ! is_file( "$dir/$dosya" ) ) {
				file_put_contents( "$dir/$dosya", $icerik ); // phpcs:ignore WordPress.WP.AlternativeFunctions
			}
		}
		if ( $dir === $ici && $dene ) {
			$jeton = wp_generate_password( 32, false );
			file_put_contents( "$dir/erisim-testi.txt", $jeton ); // phpcs:ignore WordPress.WP.AlternativeFunctions
			$yanit = wp_remote_get( content_url( "/$ad/erisim-testi.txt" ), array( 'timeout' => 5, 'sslverify' => false, 'redirection' => 0 ) );
			wp_delete_file( "$dir/erisim-testi.txt" );
			if ( trim( wp_remote_retrieve_body( $yanit ) ) === $jeton ) {
				return new WP_Error( 'srbk_acik', __( 'Yedek klasörüne internetten erişilebiliyor, bu yüzden yedek alınmadı. Sunucunuz .htaccess kurallarını uygulamıyor olabilir; hosting firmanızdan site klasörünün bir üstüne yazma izni isteyin.', 'scriptraf-backup' ) );
			}
		}

		return trailingslashit( $dir );
	}

	return new WP_Error( 'srbk_klasor', __( 'Yedek klasörü oluşturulamadı: sunucu dosya yazmaya izin vermiyor.', 'scriptraf-backup' ) );
}

/**
 * Kayıtlı yedekler, yeniden eskiye.
 *
 * @return array[] ad, yol, boyut, zaman.
 */
function srbk_yedekler() {
	$dir = srbk_klasor();
	if ( is_wp_error( $dir ) ) {
		return array();
	}
	$liste = array();
	foreach ( (array) glob( $dir . '*.zip' ) as $yol ) {
		$liste[] = array(
			'ad'    => basename( $yol ),
			'yol'   => $yol,
			'boyut' => (int) filesize( $yol ),
			'zaman' => (int) filemtime( $yol ),
		);
	}
	usort( $liste, fn( $a, $b ) => $b['zaman'] <=> $a['zaman'] );

	return $liste;
}

/**
 * Yedeği siler. Ad yalnız bizim ürettiğimiz biçimde olabilir (klasör dışına çıkılamaz).
 *
 * @param string $ad Dosya adı.
 * @return bool
 */
function srbk_sil( $ad ) {
	$dir = srbk_klasor();
	if ( is_wp_error( $dir ) || ! preg_match( '/^[a-z0-9.-]+-\d{8}-\d{4}-[a-f0-9]{16}\.zip$/', (string) $ad ) || ! is_file( $dir . $ad ) ) {
		return false;
	}
	wp_delete_file( $dir . $ad );

	return true;
}

/**
 * Süren iş.
 *
 * @return array|null
 */
function srbk_is() {
	$is = get_option( 'srbk_is' );
	// Geçici klasörü olmayan iş (ör. başka sunucudan taşınmış kayıt) sürdürülemez.
	if ( is_array( $is ) && ! is_dir( srbk_is_dir( $is ) ) ) {
		delete_option( 'srbk_is' );
		$is = null;
	}

	return is_array( $is ) ? $is : null;
}

/**
 * Yeni yedek başlatır (süren iş varsa onu siler).
 *
 * @param string $tur yedek | kurulum (satılan ürünün kurulum paketi: kullanıcılar sihirbazda yeniden açılır, lisans durumu ve gizli anahtarlar girmez).
 * @return array|WP_Error İş.
 */
function srbk_baslat( $tur = 'yedek' ) {
	global $wpdb;
	if ( ! class_exists( 'ZipArchive' ) ) {
		return new WP_Error( 'srbk_zip', __( 'Sunucuda ZIP desteği (PHP zip eklentisi) yok. Hosting firmanızdan açmasını isteyin.', 'scriptraf-backup' ) );
	}
	if ( 0 !== strpos( wp_normalize_path( WP_CONTENT_DIR ), wp_normalize_path( ABSPATH ) ) ) {
		return new WP_Error( 'srbk_yapi', __( 'İçerik klasörü site klasörünün dışında; bu yapı desteklenmiyor.', 'scriptraf-backup' ) );
	}
	$dir = srbk_klasor( true );
	if ( is_wp_error( $dir ) ) {
		return $dir;
	}
	srbk_iptal();
	$id = bin2hex( random_bytes( 8 ) );
	wp_mkdir_p( $dir . 'is-' . $id );
	$tablolar = $wpdb->get_col( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $wpdb->prefix ) . '%' ) );
	$is       = array(
		'id'       => $id,
		'tur'      => 'kurulum' === $tur ? 'kurulum' : 'yedek',
		'adim'     => 'veritabani',
		'tablolar' => $tablolar,
		't'        => 0,
		'satir'    => 0,
		'z'        => 0,
		'dosya'    => 0,
		'bayt'     => 0,
		'toplam'   => 0,
		'basladi'  => time(),
	);
	file_put_contents( srbk_is_dir( $is ) . 'veritabani.sql.php', "<?php exit; ?>\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	update_option( 'srbk_is', $is, false );

	return $is;
}

/**
 * Süren işi ve geçici dosyalarını siler.
 */
function srbk_iptal() {
	$is = srbk_is();
	if ( $is ) {
		$dir = srbk_is_dir( $is );
		foreach ( (array) glob( $dir . '*' ) as $dosya ) {
			wp_delete_file( $dosya );
		}
		@rmdir( $dir ); // phpcs:ignore WordPress.PHP.NoSilencedErrors, WordPress.WP.AlternativeFunctions
	}
	delete_option( 'srbk_is' );
}

/**
 * İşin geçici klasörü.
 *
 * @param array $is İş.
 * @return string
 */
function srbk_is_dir( $is ) {
	$dir = srbk_klasor();

	return is_wp_error( $dir ) ? '' : $dir . 'is-' . $is['id'] . '/';
}

/**
 * İşi birkaç saniye ilerletir.
 *
 * @return array|WP_Error yuzde, mesaj, bitti, ad (bitince).
 */
function srbk_adim() {
	$is = srbk_is();
	if ( ! $is ) {
		return new WP_Error( 'srbk_yok', __( 'Süren bir yedek yok.', 'scriptraf-backup' ) );
	}
	if ( get_transient( 'srbk_kilit' ) ) {
		return array( 'yuzde' => srbk_yuzde( $is ), 'mesaj' => __( 'Yedek alınıyor…', 'scriptraf-backup' ), 'bitti' => false );
	}
	set_transient( 'srbk_kilit', 1, 120 );
	$max   = (int) ini_get( 'max_execution_time' );
	$bitis = microtime( true ) + ( $max > 0 ? min( 8, $max / 3 ) : 8 );
	if ( function_exists( 'set_time_limit' ) ) {
		@set_time_limit( 120 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
	}

	$sonuc = null;
	while ( ! $sonuc && microtime( true ) < $bitis ) {
		switch ( $is['adim'] ) {
			case 'veritabani':
				$sonuc = srbk_veritabani( $is, $bitis );
				break;
			case 'liste':
				$sonuc = srbk_liste( $is );
				break;
			case 'zip':
				$sonuc = srbk_zip( $is, $bitis );
				break;
			case 'son':
				$sonuc = srbk_son( $is );
				break;
		}
		update_option( 'srbk_is', $is, false );
	}
	delete_transient( 'srbk_kilit' );

	if ( is_wp_error( $sonuc ) ) {
		srbk_iptal();

		return $sonuc;
	}
	if ( is_string( $sonuc ) ) {
		delete_option( 'srbk_is' );

		return array( 'yuzde' => 100, 'mesaj' => __( 'Yedek hazır.', 'scriptraf-backup' ), 'bitti' => true, 'ad' => $sonuc );
	}
	$mesajlar = array(
		'veritabani' => __( 'Veritabanı yedekleniyor…', 'scriptraf-backup' ),
		'liste'      => __( 'Dosyalar sayılıyor…', 'scriptraf-backup' ),
		'zip'        => __( 'Dosyalar paketleniyor…', 'scriptraf-backup' ),
		'son'        => __( 'Yedek tamamlanıyor…', 'scriptraf-backup' ),
	);

	return array( 'yuzde' => srbk_yuzde( $is ), 'mesaj' => $mesajlar[ $is['adim'] ], 'bitti' => false );
}

/**
 * İlerleme yüzdesi: veritabanı %0–15, dosyalar %15–98.
 *
 * @param array $is İş.
 * @return int
 */
function srbk_yuzde( $is ) {
	if ( 'veritabani' === $is['adim'] ) {
		return (int) floor( 15 * $is['t'] / max( 1, count( $is['tablolar'] ) ) );
	}
	if ( 'zip' === $is['adim'] ) {
		return 15 + (int) floor( 83 * $is['bayt'] / max( 1, $is['toplam'] ) );
	}

	return 'son' === $is['adim'] ? 98 : 15;
}

/**
 * Veritabanı: tablo tablo, 500'er satırlık INSERT cümleleri; her cümle tek satırda.
 *
 * @param array $is    İş (değişir).
 * @param float $bitis Süre sınırı.
 * @return true|WP_Error|null Adım bitince null döner, sonraki adıma geçilir.
 */
function srbk_veritabani( &$is, $bitis ) {
	global $wpdb;
	$dosya = fopen( srbk_is_dir( $is ) . 'veritabani.sql.php', 'ab' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	if ( ! $dosya ) {
		return new WP_Error( 'srbk_yaz', __( 'Yedek dosyası yazılamadı.', 'scriptraf-backup' ) );
	}
	$deger = function ( $v ) use ( $wpdb ) {
		return null === $v ? 'NULL' : "'" . $wpdb->remove_placeholder_escape( $wpdb->_real_escape( $v ) ) . "'";
	};
	while ( $is['t'] < count( $is['tablolar'] ) && microtime( true ) < $bitis ) {
		$tablo = $is['tablolar'][ $is['t'] ];
		if ( 0 === $is['satir'] ) {
			$create = $wpdb->get_row( "SHOW CREATE TABLE `$tablo`", ARRAY_N ); // phpcs:ignore WordPress.DB.PreparedSQL
			if ( ! $create ) {
				fclose( $dosya ); // phpcs:ignore WordPress.WP.AlternativeFunctions

				return new WP_Error( 'srbk_db', __( 'Veritabanı tablosu okunamadı.', 'scriptraf-backup' ) );
			}
			fwrite( $dosya, "DROP TABLE IF EXISTS `$tablo`;\n" . str_replace( array( "\r\n", "\n", "\r" ), ' ', $create[1] ) . ";\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		}
		// Geçici önbellek kayıtları ve süren yedek işinin kendisi yedeğe girmez; kurulum paketine sitenin lisans durumu da girmez.
		$where = '';
		if ( $tablo === $wpdb->options ) {
			$where = " WHERE option_name NOT LIKE '\\_transient\\_%' AND option_name NOT LIKE '\\_site\\_transient\\_%' AND option_name <> 'srbk_is'"
				. ( 'kurulum' === $is['tur'] ? " AND option_name NOT LIKE 'scriptraf\\_license\\_%'" : '' );
		}
		// ponytail: LIMIT/OFFSET büyük tabloda yavaşlar; milyonlarca satırlı sitede birincil anahtarla sayfalamaya geç.
		$satirlar = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM `$tablo`$where LIMIT %d, 500", $is['satir'] ), ARRAY_N ); // phpcs:ignore WordPress.DB.PreparedSQL
		if ( ! $satirlar ) {
			++$is['t'];
			$is['satir'] = 0;
			continue;
		}
		$parca = array();
		$boyut = 0;
		foreach ( $satirlar as $satir ) {
			$deger_listesi = '(' . implode( ',', array_map( $deger, $satir ) ) . ')';
			$parca[]       = $deger_listesi;
			$boyut        += strlen( $deger_listesi );
			// Tek cümle 1 MB'ı geçmez (max_allowed_packet).
			if ( $boyut > 1048576 ) {
				fwrite( $dosya, "INSERT INTO `$tablo` VALUES " . implode( ',', $parca ) . ";\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions
				$parca = array();
				$boyut = 0;
			}
		}
		if ( $parca ) {
			fwrite( $dosya, "INSERT INTO `$tablo` VALUES " . implode( ',', $parca ) . ";\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		}
		$is['satir'] += count( $satirlar );
	}
	fclose( $dosya ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	if ( $is['t'] >= count( $is['tablolar'] ) ) {
		$is['adim'] = 'liste';
	}

	return null;
}

/**
 * Yedeğe girmeyen yollar (site köküne göre).
 *
 * @return string[] Klasörler / ile biter.
 */
function srbk_haric() {
	$icerik = trim( substr( wp_normalize_path( WP_CONTENT_DIR ), strlen( wp_normalize_path( ABSPATH ) ) ), '/' );
	$haric  = array( 'wp-config.php', 'kurulum/', $icerik . '/cache/', $icerik . '/upgrade/', $icerik . '/advanced-cache.php' );

	/**
	 * Yedeğe girmeyecek yollar (site köküne göre; klasörler / ile biter).
	 *
	 * @param string[] $haric Yollar.
	 */
	return (array) apply_filters( 'scriptraf/backup/haric', $haric );
}

/**
 * Dosya listesi: bir seferde çıkar.
 *
 * @param array $is İş (değişir).
 * @return WP_Error|null
 */
function srbk_liste( &$is ) {
	$kok   = wp_normalize_path( ABSPATH );
	$haric = srbk_haric();
	$adlar = array( '.git', '.svn', 'node_modules', '.DS_Store', '.idea', '.vscode' );
	$dosya = fopen( srbk_is_dir( $is ) . 'liste.txt', 'wb' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	$agac  = new RecursiveIteratorIterator(
		new RecursiveCallbackFilterIterator(
			new RecursiveDirectoryIterator( ABSPATH, FilesystemIterator::SKIP_DOTS ),
			function ( $f ) use ( $kok, $haric, $adlar ) {
				$yol = substr( wp_normalize_path( $f->getPathname() ), strlen( $kok ) ) . ( $f->isDir() ? '/' : '' );
				if ( $f->isLink() || in_array( $f->getFilename(), $adlar, true ) || 0 === strpos( $f->getFilename(), '.scriptraf-yedekler-' ) || '.log' === substr( $yol, -4 ) ) {
					return false;
				}
				foreach ( $haric as $h ) {
					if ( $yol === $h || ( '/' === substr( $h, -1 ) && 0 === strpos( $yol, $h ) ) ) {
						return false;
					}
				}

				return true;
			}
		)
	);
	$toplam = 0;
	$sayi   = 0;
	foreach ( $agac as $f ) {
		if ( $f->isFile() && $f->isReadable() ) {
			fwrite( $dosya, substr( wp_normalize_path( $f->getPathname() ), strlen( $kok ) ) . "\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions
			$toplam += $f->getSize();
			++$sayi;
		}
	}
	fclose( $dosya ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	$bos = @disk_free_space( srbk_is_dir( $is ) ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
	if ( false !== $bos && $bos < $toplam * 1.1 ) {
		return new WP_Error( 'srbk_disk', sprintf( /* translators: %s: gereken boyut */ __( 'Diskte yer yok: yedek için yaklaşık %s boş alan gerekiyor. Eski yedekleri silin ya da hosting firmanızla görüşün.', 'scriptraf-backup' ), size_format( $toplam ) ) );
	}
	$is['toplam'] = max( 1, $toplam );
	$is['dosya']  = $sayi;
	$is['adim']   = 'zip';

	return null;
}

/**
 * Dosyaları ZIP'e ekler; her turda en çok 400 dosya / 64 MB (sıkıştırma close() sırasında yapılır).
 *
 * @param array $is    İş (değişir).
 * @param float $bitis Süre sınırı.
 * @return WP_Error|null
 */
function srbk_zip( &$is, $bitis ) {
	$zip = new ZipArchive();
	if ( true !== $zip->open( srbk_is_dir( $is ) . 'yedek.zip', ZipArchive::CREATE ) ) {
		return new WP_Error( 'srbk_zip', __( 'ZIP dosyası oluşturulamadı.', 'scriptraf-backup' ) );
	}
	$liste = new SplFileObject( srbk_is_dir( $is ) . 'liste.txt' );
	$liste->seek( $is['z'] );
	$tur   = 0;
	$bayt  = 0;
	$sikik = array( 'jpg', 'jpeg', 'png', 'gif', 'webp', 'avif', 'zip', 'gz', 'mp4', 'webm', 'mp3', 'woff', 'woff2', 'pdf' );
	while ( ! $liste->eof() && $tur < 400 && $bayt < 67108864 && microtime( true ) < $bitis ) {
		$yol = rtrim( (string) $liste->current(), "\n" );
		$liste->next();
		++$is['z'];
		if ( '' === $yol || ! is_file( ABSPATH . $yol ) ) {
			continue;
		}
		$boyut = (int) filesize( ABSPATH . $yol );
		$zip->addFile( ABSPATH . $yol, $yol );
		if ( in_array( strtolower( pathinfo( $yol, PATHINFO_EXTENSION ) ), $sikik, true ) ) {
			$zip->setCompressionName( $yol, ZipArchive::CM_STORE ); // Zaten sıkıştırılmış: yeniden sıkıştırmak yalnız zaman kaybı.
		}
		$bayt       += $boyut;
		$is['bayt'] += $boyut;
		++$tur;
	}
	if ( ! $zip->close() ) {
		return new WP_Error( 'srbk_zip', __( 'Dosyalar ZIP\'e yazılamadı (disk dolmuş olabilir).', 'scriptraf-backup' ) );
	}
	if ( $liste->eof() ) {
		$is['adim'] = 'son';
	}

	return null;
}

/**
 * Satılan ürünün lisans bilgisi (temanın lisans ayarından): sihirbaz kurulumda lisansı bununla etkinleştirir.
 *
 * @return array|null
 */
function srbk_lisans() {
	$dosya = get_template_directory() . '/inc/license/scriptraf-license-config.php';
	$c     = is_file( $dosya ) ? (array) require $dosya : array();

	/**
	 * Kurulum paketinin lisans ayarı (lisans istemcisinin ayar dizisi: product, name, version, api, public_key).
	 *
	 * @param array $c Ayar.
	 */
	$c = (array) apply_filters( 'scriptraf/backup/lisans', $c );
	if ( empty( $c['product'] ) || empty( $c['public_key'] ) ) {
		return null;
	}

	return array(
		'urun'         => (string) $c['product'],
		'ad'           => (string) ( $c['name'] ?? '' ),
		'surum'        => (string) ( $c['version'] ?? '' ),
		'acik_anahtar' => (string) $c['public_key'],
		'api'          => defined( 'SCRIPTRAF_API_URL' ) ? rtrim( SCRIPTRAF_API_URL, '/' ) . '/api/v1/licenses' : (string) $c['api'],
	);
}

/**
 * Sihirbazı, veritabanını ve paket bilgisini ekler; ZIP'i adlandırır, eski yedekleri temizler.
 *
 * @param array $is İş (değişir).
 * @return string|WP_Error Yedeğin dosya adı.
 */
function srbk_son( &$is ) {
	global $wpdb;
	$dir = srbk_is_dir( $is );
	$zip = new ZipArchive();
	if ( true !== $zip->open( $dir . 'yedek.zip', ZipArchive::CREATE ) ) {
		return new WP_Error( 'srbk_zip', __( 'ZIP dosyası açılamadı.', 'scriptraf-backup' ) );
	}
	$paket = array(
		'bicim'           => 1,
		'tur'             => $is['tur'],
		'olusturma'       => gmdate( 'c' ),
		'site_adresi'     => untrailingslashit( home_url() ),
		'site_adi'        => get_option( 'blogname' ),
		'onek'            => $wpdb->prefix,
		'icerik_klasoru'  => trim( substr( wp_normalize_path( WP_CONTENT_DIR ), strlen( wp_normalize_path( ABSPATH ) ) ), '/' ),
		'wp_surumu'       => get_bloginfo( 'version' ),
		'php_en_az'       => '7.4',
		'panel'           => defined( 'SCRIPTRAF_PANEL_SLUG' ) ? SCRIPTRAF_PANEL_SLUG : 'wp-admin',
		'tema'            => get_stylesheet(),
		'tema_surumu'     => wp_get_theme()->get( 'Version' ),
		'lisans'          => srbk_lisans(),
		'dosya_sayisi'    => $is['dosya'],
		// Yedekte eski sunucudaki tam yol da değiştirilir (dosya yolu saklayan ayarlar için); kurulum paketinde paylaşılmaz.
		'kok'             => 'yedek' === $is['tur'] ? wp_normalize_path( ABSPATH ) : '',
	);
	// PHP dosyası: web'den istenirse çalışır ve hiçbir şey göstermez (sunucudan bağımsız koruma).
	$zip->addFromString( 'kurulum/paket.php', "<?php exit; ?>\n" . wp_json_encode( $paket, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) );
	$zip->addFile( $dir . 'veritabani.sql.php', 'kurulum/veritabani.sql.php' );
	$zip->addFile( SRBK_DIR . 'kurulum/index.php', 'kurulum/index.php' );
	$zip->addFromString( 'kurulum/.htaccess', "Options -Indexes\n" );
	if ( 'yedek' === $is['tur'] ) {
		$anahtarlar = array();
		foreach ( array( 'AUTH_KEY', 'SECURE_AUTH_KEY', 'LOGGED_IN_KEY', 'NONCE_KEY', 'AUTH_SALT', 'SECURE_AUTH_SALT', 'LOGGED_IN_SALT', 'NONCE_SALT' ) as $sabit ) {
			$anahtarlar[ $sabit ] = defined( $sabit ) ? constant( $sabit ) : '';
		}
		$zip->addFromString( 'kurulum/anahtarlar.php', "<?php\n// Eski sitenin gizli anahtarları: şifreli kaydedilmiş ayarlar geri yüklemeden sonra da çözülebilsin.\nreturn " . var_export( $anahtarlar, true ) . ";\n" ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
	}
	$zip->addFromString( 'wp-config.php', "<?php\n/**\n * SCRIPTRAF_KURULUM_BEKLIYOR: site henüz kurulmadı. Site açıldığında ScriptRaf kurulum sihirbazı çalışır;\n * kurulum bitince sihirbaz bu dosyanın yerine gerçek ayarları yazar.\n */\nrequire __DIR__ . '/kurulum/index.php';\nexit;\n" );
	if ( ! $zip->close() ) {
		return new WP_Error( 'srbk_zip', __( 'Yedek tamamlanamadı (disk dolmuş olabilir).', 'scriptraf-backup' ) );
	}

	$host = preg_replace( '/[^a-z0-9.-]/', '-', strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) ) );
	$ad   = $host . '-' . wp_date( 'Ymd-Hi' ) . '-' . $is['id'] . '.zip';
	$klasor = srbk_klasor();
	rename( $dir . 'yedek.zip', $klasor . $ad ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	srbk_iptal();
	foreach ( array_slice( srbk_yedekler(), SRBK_SAKLA ) as $eski ) {
		wp_delete_file( $eski['yol'] );
	}

	return $ad;
}
