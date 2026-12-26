<?php
/**
 * Plugin Name:       ScriptRaf Yönlendirmeler
 * Description:       Adresi değişen ya da kaldırılan sayfaların eski bağlantılarını yeni adreslere yönlendirir; eski sitenizden gelen ziyaretçiler ve Google bağlantıları kaybolmaz. Ziyaretçilerin hata sayfasına düştüğü adresleri listeler, tek tıkla yönlendirirsiniz.
 * Version:           1.0.0
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Requires Plugins:  scriptraf-builder
 * Author:            ScriptRaf
 * Author URI:        https://scriptraf.com
 * License:           GPL-2.0-or-later
 * Text Domain:       scriptraf-redirects
 * Update URI:        https://scriptraf.com/scriptraf-redirects
 *
 * Liste Site Ayarları › Yönlendirmeler'de (bütün dillerde ortak). Altında "Bulunamayan sayfalar": ziyaretçilerin 404'e
 * düştüğü adresler (srrd_404 option'ı; giriş yapmamış ziyaretçi, tarayıcı/bot taramaları ve dosya istekleri hariç, en fazla 200).
 *
 * @package ScriptRaf_Redirects
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_filter(
	'scriptraf/builder/settings_defs',
	function ( $defs ) {
		$defs['yonlendirme'] = array(
			'name'   => 'yonlendirme',
			'label'  => __( 'Yönlendirmeler', 'scriptraf-redirects' ),
			'order'  => 80,
			'global' => true,
			'fields' => array(
				array(
					'name'         => 'yonlendirmeler',
					'label'        => __( 'Yönlendirmeler', 'scriptraf-redirects' ),
					'type'         => 'repeater',
					'button'       => __( 'Yönlendirme ekle', 'scriptraf-redirects' ),
					'instructions' => __( 'Eski adres: sitenizdeki yol (/eski-sayfa/) ya da tam adres. Bu adrese gelen ziyaretçi yeni adrese gönderilir.', 'scriptraf-redirects' ),
					'fields'       => array(
						array( 'name' => 'eski', 'label' => __( 'Eski adres', 'scriptraf-redirects' ), 'type' => 'text', 'width' => 50, 'placeholder' => '/eski-sayfa/' ),
						array( 'name' => 'yeni', 'label' => __( 'Yeni adres', 'scriptraf-redirects' ), 'type' => 'url', 'width' => 50 ),
					),
				),
			),
		);
		return $defs;
	}
);

/**
 * Karşılaştırma için yol: site köküne göre, baştaki/sondaki / olmadan, küçük harf, kodlaması çözülmüş.
 *
 * @param string $url Yol ya da tam adres.
 * @return string
 */
function srrd_path( $url ) {
	$path = (string) wp_parse_url( trim( (string) $url ), PHP_URL_PATH );
	$base = trim( (string) wp_parse_url( home_url(), PHP_URL_PATH ), '/' );
	$path = trim( rawurldecode( $path ), '/' );
	if ( '' !== $base && ( $path === $base || 0 === strpos( $path, $base . '/' ) ) ) {
		$path = ltrim( substr( $path, strlen( $base ) ), '/' );
	}

	return mb_strtolower( $path );
}

add_action(
	'template_redirect',
	function () {
		if ( ! function_exists( 'sr_option' ) ) {
			return;
		}
		$rules = (array) sr_option( 'yonlendirmeler', array() );
		if ( ! $rules ) {
			return;
		}
		$here = srrd_path( wp_unslash( $_SERVER['REQUEST_URI'] ?? '' ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		foreach ( $rules as $rule ) {
			$from = srrd_path( $rule['eski'] ?? '' );
			$to   = trim( (string) ( $rule['yeni'] ?? '' ) );
			if ( '' === $from || '' === $to || $from !== $here ) {
				continue;
			}
			$target = preg_match( '#^https?://#i', $to ) ? $to : home_url( '/' . ltrim( $to, '/' ) );
			$same   = wp_parse_url( $target, PHP_URL_HOST ) === wp_parse_url( home_url(), PHP_URL_HOST );
			if ( $same && srrd_path( $target ) === $here ) {
				continue; // Kendine yönlenen kural döngü yapar: atlanır.
			}
			// Hep kalıcı (301): Google eski adresin değerini yeni adrese taşır.
			wp_redirect( $target, 301, 'ScriptRaf' ); // phpcs:ignore WordPress.Security.SafeRedirect -- Hedefi yönetici yazdı; dış adres bilerek serbest.
			exit;
		}
	},
	1
);

/*
 * ---------------------------------------------------------------------------
 * Bulunamayan sayfalar (404 kaydı)
 * ---------------------------------------------------------------------------
 */

define( 'SRRD_404_MAX', 200 );

/**
 * Kayda değmeyen 404: dosya istekleri (görsel, ikon, harita) ve açık arayan taramalar (wp-login, .env, phpmyadmin …).
 *
 * @param string $path Yol (srrd_path biçiminde).
 * @return bool
 */
function srrd_404_noise( $path ) {
	return '' === $path || strlen( $path ) > 200
		|| preg_match( '#\.(js|css|map|png|jpe?g|gif|webp|avif|svg|ico|woff2?|ttf|txt|xml|json|env|ini|sql|bak|log|ya?ml|zip|gz|tar)$#i', $path )
		|| preg_match( '#(^|/)(wp-|xmlrpc|\.|phpmyadmin|pma|cgi-bin|vendor|admin|administrator|setup|install|config|shell|backup|old/wp|scpanel)#i', $path );
}

add_action(
	'template_redirect',
	function () {
		if ( ! is_404() || is_user_logged_in() || 'GET' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) {
			return;
		}
		$path = srrd_path( wp_unslash( $_SERVER['REQUEST_URI'] ?? '' ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		if ( srrd_404_noise( $path ) ) {
			return;
		}
		$log = (array) get_option( 'srrd_404', array() );
		if ( isset( $log[ $path ] ) && false === $log[ $path ] ) {
			return; // Yönetici yoksay dedi.
		}
		$log[ $path ] = array( (int) ( $log[ $path ][0] ?? 0 ) + 1, time() );
		if ( count( $log ) > SRRD_404_MAX ) {
			// ponytail: dolunca en az istenen (eşitse en eski) adres düşer; büyük sitede ayrı tablo gerekir.
			$rank = array_filter( $log, 'is_array' );
			uasort( $rank, fn( $a, $b ) => array( $a[0], $a[1] ) <=> array( $b[0], $b[1] ) );
			unset( $log[ array_key_first( $rank ) ] );
		}
		update_option( 'srrd_404', $log, false );
	},
	20
);

/**
 * Yönlendirme kuralı olan yollar.
 *
 * @return string[]
 */
function srrd_rule_paths() {
	return array_map( fn( $rule ) => srrd_path( $rule['eski'] ?? '' ), (array) sr_option( 'yonlendirmeler', array() ) );
}

add_action(
	'scriptraf/builder/settings_after',
	function ( $page ) {
		if ( 'yonlendirme' !== $page ) {
			return;
		}
		$ruled = srrd_rule_paths();
		$log   = array_filter( (array) get_option( 'srrd_404', array() ), fn( $row, $path ) => is_array( $row ) && ! in_array( $path, $ruled, true ), ARRAY_FILTER_USE_BOTH );
		uasort( $log, fn( $a, $b ) => $b[0] <=> $a[0] ?: $b[1] <=> $a[1] );
		$action = admin_url( 'admin-post.php' );
		$hidden = '<input type="hidden" name="action" value="srrd_404">' . wp_nonce_field( 'srrd_404', '_wpnonce', false, false );
		?>
		<div class="srb-card srrd-404" id="srrd-404">
			<h2><?php esc_html_e( 'Bulunamayan sayfalar', 'scriptraf-redirects' ); ?></h2>
			<?php if ( ! $log ) : ?>
				<p class="description"><?php esc_html_e( 'Şimdilik yok. Ziyaretçiler sitenizde olmayan bir adrese (eski bir bağlantı, yanlış yazılmış adres) gelirse burada listelenir; yeni adresi yazıp yönlendirebilirsiniz.', 'scriptraf-redirects' ); ?></p>
			<?php else : ?>
				<p class="description"><?php esc_html_e( 'Ziyaretçiler bu adreslere gelip "sayfa bulunamadı" gördü. Doğru sayfanın adresini yazıp Yönlendir\'e basın; gerekmeyenleri yoksayın.', 'scriptraf-redirects' ); ?></p>
				<table class="widefat striped">
					<thead><tr><th><?php esc_html_e( 'Adres', 'scriptraf-redirects' ); ?></th><th><?php esc_html_e( 'Kaç kez', 'scriptraf-redirects' ); ?></th><th><?php esc_html_e( 'Son', 'scriptraf-redirects' ); ?></th><th><?php esc_html_e( 'Yönlendir', 'scriptraf-redirects' ); ?></th></tr></thead>
					<tbody>
					<?php foreach ( $log as $path => $row ) : ?>
						<tr>
							<td><code>/<?php echo esc_html( $path ); ?></code></td>
							<td data-label="<?php esc_attr_e( 'Kaç kez', 'scriptraf-redirects' ); ?>"><?php echo (int) $row[0]; ?></td>
							<td><?php echo esc_html( wp_date( get_option( 'date_format' ) . ' H:i', $row[1] ) ); ?></td>
							<td>
								<form method="post" action="<?php echo esc_url( $action ); ?>" class="srrd-404__form">
									<?php echo $hidden; // phpcs:ignore WordPress.Security.EscapeOutput ?>
									<input type="hidden" name="path" value="<?php echo esc_attr( $path ); ?>">
									<input type="text" name="yeni" class="srb-input" list="srb-pages" placeholder="<?php esc_attr_e( 'Sayfa ya da adres', 'scriptraf-redirects' ); ?>" aria-label="<?php esc_attr_e( 'Yeni adres', 'scriptraf-redirects' ); ?>">
									<button type="submit" name="do" value="add" class="button button-primary"><?php esc_html_e( 'Yönlendir', 'scriptraf-redirects' ); ?></button>
									<button type="submit" name="do" value="ignore" class="button-link"><?php esc_html_e( 'Yoksay', 'scriptraf-redirects' ); ?></button>
								</form>
							</td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
				<form method="post" action="<?php echo esc_url( $action ); ?>" class="srrd-404__clear">
					<?php echo $hidden; // phpcs:ignore WordPress.Security.EscapeOutput ?>
					<button type="submit" name="do" value="clear" class="button-link"><?php esc_html_e( 'Listeyi temizle', 'scriptraf-redirects' ); ?></button>
				</form>
			<?php endif; ?>
		</div>
		<style>
			.srrd-404 h2 { margin: 0 0 4px; }
			.srrd-404 table { margin-top: 16px; }
			.srrd-404 td { vertical-align: middle; }
			.srrd-404 code { word-break: break-all; }
			.srrd-404__form { display: flex; gap: 8px; align-items: center; }
			.srrd-404__form .srb-input { flex: 1; min-width: 140px; }
			.srrd-404__clear { margin-top: 12px; }
			@media (max-width: 782px) {
				.srrd-404 thead, .srrd-404 td:nth-child(3) { display: none; }
				.srrd-404 tr, .srrd-404 td { display: block; }
				.srrd-404 td:nth-child(2)::before { content: attr(data-label) ": "; }
				.srrd-404__form { flex-wrap: wrap; }
			}
		</style>
		<?php
	}
);

add_action(
	'admin_post_srrd_404',
	function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Bu işlem için yetkiniz yok.', 'scriptraf-redirects' ), 403 );
		}
		check_admin_referer( 'srrd_404' );
		$do   = sanitize_key( wp_unslash( $_POST['do'] ?? '' ) );
		$path = srrd_path( sanitize_text_field( wp_unslash( $_POST['path'] ?? '' ) ) );
		$log  = (array) get_option( 'srrd_404', array() );
		$msg  = '';

		if ( 'clear' === $do ) {
			$log = array_filter( $log, fn( $row ) => false === $row ); // Yoksayılanlar yoksayılmaya devam eder.
		} elseif ( 'ignore' === $do && '' !== $path ) {
			$log[ $path ] = false;
		} elseif ( 'add' === $do && '' !== $path ) {
			$to = esc_url_raw( trim( sanitize_text_field( wp_unslash( $_POST['yeni'] ?? '' ) ) ) );
			if ( '' === $to ) {
				$msg = 'bos';
			} else {
				$key      = srb_settings_key( 'yonlendirme', true );
				$settings = (array) get_option( $key, array() );
				$settings['yonlendirmeler'][] = array( 'eski' => '/' . $path, 'yeni' => $to );
				update_option( $key, $settings, false );
				unset( $log[ $path ] );
				$msg = 'eklendi';
			}
		}
		update_option( 'srrd_404', $log, false );
		wp_safe_redirect( add_query_arg( 'srrd_msg', $msg, admin_url( 'admin.php?page=srb-yonlendirme' ) ) . '#srrd-404' );
		exit;
	}
);

add_action(
	'scriptraf/builder/settings_head',
	function ( $page ) {
		$msg = sanitize_key( $_GET['srrd_msg'] ?? '' ); // phpcs:ignore WordPress.Security.NonceVerification
		if ( 'yonlendirme' !== $page || '' === $msg ) {
			return;
		}
		if ( 'eklendi' === $msg ) {
			echo '<div class="notice notice-success inline"><p>' . esc_html__( 'Yönlendirme eklendi; listenin en altında.', 'scriptraf-redirects' ) . '</p></div>';
		} elseif ( 'bos' === $msg ) {
			echo '<div class="notice notice-error inline"><p>' . esc_html__( 'Yönlendirmek için yeni adresi yazın.', 'scriptraf-redirects' ) . '</p></div>';
		}
	}
);
