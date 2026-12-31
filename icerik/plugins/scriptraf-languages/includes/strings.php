<?php
/**
 * Sabit metinler: tema ve ScriptRaf eklentilerinin ziyaretçiye görünen arayüz metinleri (kaynak dil Türkçe),
 * site adı ve slogan. Her dilde, Türkçe dahil, panelden değiştirilir.
 * Türkçe: panelde yazılan → koddaki metin. Diğer diller: panelde yazılan → hazır sözlük (languages/<dil>.php) →
 * çeviri dosyası → Türkçe. Tek dilli sitede de Türkçe değişiklikler ön yüzde geçerlidir.
 *
 * @package ScriptRaf_Languages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Hazır sözlük: eklentinin ve temanın languages/<dil>.php dosyaları ( 'Türkçe metin' => 'Çeviri' ).
 *
 * @param string $lang Dil.
 * @return array
 */
function srl_dictionary( $lang ) {
	static $cache = array();
	if ( ! isset( $cache[ $lang ] ) ) {
		$cache[ $lang ] = array();
		foreach ( array( SRL_DIR . "languages/$lang.php", get_template_directory() . "/languages/$lang.php", get_stylesheet_directory() . "/languages/$lang.php" ) as $file ) {
			if ( is_file( $file ) ) {
				$cache[ $lang ] = array_merge( $cache[ $lang ], (array) include $file );
			}
		}
	}

	return $cache[ $lang ];
}

/**
 * Metnin geçerli dildeki karşılığı; yoksa null.
 *
 * @param string $text Kaynak metin ya da @blogname / @blogdescription.
 * @return string|null
 */
function srl_string( $text ) {
	static $saved = array();
	$lang = srl_current();
	if ( '' === $lang ) {
		// Tek dilli sitede ön yüz (ve ön yüzden gelen AJAX) ana dildedir; panelde ve arka plan işlerinde metin değişmez.
		if ( srl_multi() || ( is_admin() && ! wp_doing_ajax() ) || wp_doing_cron() ) {
			return null;
		}
		$lang = srl_base();
	}
	// Site adının ve sloganın ana dildeki hâli ayarın kendisidir (Ayarlar › Genel).
	if ( '@' === ( $text[0] ?? '' ) && srl_base() === $lang ) {
		return null;
	}
	if ( ! isset( $saved[ $lang ] ) ) {
		$own = array_filter( (array) get_option( 'srl_strings_' . $lang, array() ), 'strlen' );
		// Kaynak dil Türkçede sözlük yok: boş bırakılan metin koddaki hâliyle çıkar.
		$saved[ $lang ] = 'tr' === $lang ? $own : $own + srl_dictionary( $lang );
	}

	return $saved[ $lang ][ $text ] ?? null;
}

/**
 * @param string $domain Metin alanı.
 * @return bool ScriptRaf ürününün mü.
 */
function srl_own_domain( $domain ) {
	static $theme = null;
	if ( null === $theme && did_action( 'after_setup_theme' ) ) {
		$theme = array( wp_get_theme()->get( 'TextDomain' ), wp_get_theme( get_template() )->get( 'TextDomain' ) );
	}

	return 0 === strpos( $domain, 'scriptraf' ) || in_array( $domain, (array) $theme, true );
}

add_filter( 'gettext', fn( $out, $text, $domain ) => 'default' !== $domain && srl_own_domain( $domain ) ? srl_string( $text ) ?? $out : $out, 20, 3 );
add_filter( 'gettext_with_context', fn( $out, $text, $context, $domain ) => 'default' !== $domain && srl_own_domain( $domain ) ? srl_string( $text ) ?? $out : $out, 20, 4 );
add_filter( 'ngettext', fn( $out, $single, $plural, $number, $domain ) => 'default' !== $domain && srl_own_domain( $domain ) ? srl_string( 1 === (int) $number ? $single : $plural ) ?? $out : $out, 20, 5 );

foreach ( array( 'blogname', 'blogdescription' ) as $srl_option ) {
	add_filter( 'option_' . $srl_option, fn( $value ) => srl_string( '@' . $srl_option ) ?? $value );
}
unset( $srl_option );

/**
 * Çevrilecek metinlerin geçtiği dosyalar: temanın şablonları + eklentilerin bildirdiği ön yüz dosyaları.
 * Panel kılavuzu (kilavuz/) ziyaretçiye görünmez; listeye girmez.
 *
 * @return string[]
 */
function srl_string_files() {
	$files = array();
	foreach ( array_unique( array( get_template_directory(), get_stylesheet_directory() ) ) as $dir ) {
		$tree = new RecursiveIteratorIterator(
			new RecursiveCallbackFilterIterator(
				new RecursiveDirectoryIterator( $dir, FilesystemIterator::SKIP_DOTS ),
				fn( $f ) => ! in_array( $f->getFilename(), array( 'node_modules', 'vendor', 'languages', 'license', 'license.php', 'compat.php', 'setup-incomplete.php', 'kilavuz' ), true )
			)
		);
		foreach ( $tree as $file ) {
			if ( 'php' === $file->getExtension() ) {
				$files[] = $file->getPathname();
			}
		}
	}

	/**
	 * Ön yüzde metin basan eklentiler dosyalarını ekler.
	 *
	 * @param string[] $files Mutlak yollar.
	 */
	return array_unique( (array) apply_filters( 'scriptraf/languages/string_files', array_merge( $files, array( SRL_DIR . 'includes/front.php' ) ) ) );
}

/**
 * Dosyalardaki çeviri çağrılarının ilk metinleri. Hemen önünde srl:panel yorumu olan çağrı ziyaretçinin görmediği
 * (panel, yöneticiye giden e-posta) metindir; listede çıkmaz: __( 'Metin' ) yerine /* srl:panel *\/ __( 'Metin' ).
 *
 * @return string[]
 */
function srl_strings() {
	$calls = array( '__', '_e', '_x', '_ex', '_n', '_nx', 'esc_html__', 'esc_html_e', 'esc_html_x', 'esc_attr__', 'esc_attr_e', 'esc_attr_x' );
	$out   = array();
	foreach ( srl_string_files() as $file ) {
		if ( ! is_readable( $file ) ) {
			continue;
		}
		// Boşluk ve yorumlar atılır; her belirtecin önündeki yorum ayrıca tutulur (srl:panel işareti).
		$tokens = array();
		$notes  = array();
		$note   = '';
		foreach ( token_get_all( (string) file_get_contents( $file ) ) as $t ) { // phpcs:ignore WordPress.WP.AlternativeFunctions
			if ( is_array( $t ) && in_array( $t[0], array( T_COMMENT, T_DOC_COMMENT ), true ) ) {
				$note .= $t[1];
			} elseif ( ! is_array( $t ) || T_WHITESPACE !== $t[0] ) {
				$tokens[] = $t;
				$notes[]  = $note;
				$note     = '';
			}
		}
		foreach ( $tokens as $i => $token ) {
			if ( ! is_array( $token ) || T_STRING !== $token[0] || ! in_array( $token[1], $calls, true ) || '(' !== ( $tokens[ $i + 1 ] ?? '' ) || false !== strpos( $notes[ $i ], 'srl:panel' ) ) {
				continue;
			}
			// _n( tekil, çoğul, … ): iki metin de çevrilir.
			foreach ( 0 === strpos( $token[1], '_n' ) ? array( 2, 4 ) : array( 2 ) as $offset ) {
				$arg = $tokens[ $i + $offset ] ?? null;
				if ( is_array( $arg ) && T_CONSTANT_ENCAPSED_STRING === $arg[0] ) {
					$out[ stripslashes( substr( $arg[1], 1, -1 ) ) ] = true;
				}
			}
		}
	}

	return array_map( 'strval', array_keys( $out ) );
}
