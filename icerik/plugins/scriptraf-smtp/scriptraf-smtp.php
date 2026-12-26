<?php
/**
 * Plugin Name:       ScriptRaf SMTP
 * Description:       Sitenin e-postalarını (form bildirimleri, parola sıfırlama) sizin mail hesabınızdan gönderir. SMTP bilgisi girilmezse site mail göndermez.
 * Version:           1.0.0
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            ScriptRaf
 * Author URI:        https://scriptraf.com
 * License:           GPL-2.0-or-later
 * Text Domain:       scriptraf-smtp
 * Update URI:        https://scriptraf.com/scriptraf-smtp
 *
 * Parola wp-config.php'de tanımlanabilir: define( 'SCRIPTRAF_SMTP_PASSWORD', '…' );
 * Tanımlı değilse panelden girilen parola veritabanında şifreli saklanır.
 *
 * @package ScriptRaf_SMTP
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const SRS_OPTION  = 'srs_settings';
const SRS_LOG     = 'srs_log';
const SRS_LOG_MAX = 100;

/**
 * Kayıtlı ayarlar, varsayılanlarla birlikte.
 *
 * @return array
 */
function srs_settings() {
	return wp_parse_args(
		get_option( SRS_OPTION, array() ),
		array(
			'host'       => '',
			'port'       => 587,
			'encryption' => 'tls',
			'username'   => '',
			'password'   => '',
			'from_email' => '',
			'from_name'  => '',
		)
	);
}

/**
 * Şifreleme anahtarı sitenin gizli tuzundan türetilir (wp-config.php değişirse parola yeniden girilir).
 *
 * @return string 32 bayt.
 */
function srs_key() {
	return hash( 'sha256', wp_salt( 'auth' ) . 'scriptraf-smtp', true );
}

/**
 * @param string $plain Açık parola.
 * @return string
 */
function srs_encrypt( $plain ) {
	$nonce = random_bytes( SODIUM_CRYPTO_SECRETBOX_NONCEBYTES );

	return base64_encode( $nonce . sodium_crypto_secretbox( $plain, $nonce, srs_key() ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions
}

/**
 * Kullanılacak parola: önce wp-config sabiti, sonra şifreli kayıt.
 *
 * @return string
 */
function srs_password() {
	if ( defined( 'SCRIPTRAF_SMTP_PASSWORD' ) ) {
		return (string) SCRIPTRAF_SMTP_PASSWORD;
	}
	$raw = base64_decode( (string) srs_settings()['password'], true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions
	if ( ! $raw || strlen( $raw ) <= SODIUM_CRYPTO_SECRETBOX_NONCEBYTES ) {
		return '';
	}
	$plain = sodium_crypto_secretbox_open( substr( $raw, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES ), substr( $raw, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES ), srs_key() );

	return false === $plain ? '' : $plain;
}

/**
 * SMTP girilmemişse mail gönderilmez: sunucunun kendi gönderimi (PHP mail) kullanılmaz.
 * Deneme sonucu ve günlük "gönderilemedi" der; böylece müşteri neden mail gelmediğini panelde görür.
 */
add_filter(
	'pre_wp_mail',
	function ( $return, $atts ) {
		if ( null !== $return || '' !== srs_settings()['host'] ) {
			return $return;
		}
		do_action( 'wp_mail_failed', new WP_Error( 'wp_mail_failed', __( 'SMTP ayarlanmadığı için gönderilmedi.', 'scriptraf-smtp' ), $atts ) );
		return false;
	},
	10,
	2
);

/**
 * PHPMailer'ı SMTP'ye çevirir.
 *
 * @param PHPMailer\PHPMailer\PHPMailer $mailer Gönderici.
 */
function srs_configure( $mailer ) {
	$s = srs_settings();
	$mailer->isSMTP();
	$mailer->Host        = $s['host'];
	$mailer->Port        = (int) $s['port'];
	$mailer->SMTPSecure  = 'none' === $s['encryption'] ? '' : $s['encryption'];
	$mailer->SMTPAutoTLS = 'none' !== $s['encryption'];
	$mailer->SMTPAuth    = '' !== $s['username'];
	$mailer->Username    = $s['username'];
	$mailer->Password    = srs_password();
	$mailer->Timeout     = 15;
	if ( '' !== $s['from_email'] ) {
		$mailer->Sender = $s['from_email']; // Dönüş adresi gönderenle aynı olsun (spam puanı).
	}
}
add_action( 'phpmailer_init', 'srs_configure' );

add_filter(
	'wp_mail_from',
	function ( $from ) {
		$email = srs_settings()['from_email'];
		return '' !== $email ? $email : $from;
	}
);
add_filter(
	'wp_mail_from_name',
	function ( $name ) {
		$from_name = srs_settings()['from_name'];
		return '' !== $from_name ? $from_name : $name;
	}
);

/**
 * Alıcı adresini günlükte maskeler: ali@ornek.com → a**@ornek.com.
 *
 * @param string|array $to Alıcılar.
 * @return string
 */
function srs_mask( $to ) {
	$list = is_array( $to ) ? $to : explode( ',', (string) $to );

	return implode(
		', ',
		array_map(
			function ( $address ) {
				$address = trim( $address );
				$at      = strpos( $address, '@' );
				return false === $at ? '***' : substr( $address, 0, 1 ) . str_repeat( '*', max( 2, $at - 1 ) ) . substr( $address, $at );
			},
			$list
		)
	);
}

/**
 * Gönderim günlüğüne satır ekler (son SRS_LOG_MAX kayıt tutulur).
 *
 * @param array  $mail  wp_mail verisi (to, subject).
 * @param string $error Hata metni; başarılıysa boş.
 */
function srs_log( $mail, $error = '' ) {
	$log = get_option( SRS_LOG, array() );
	array_unshift(
		$log,
		array(
			'time'    => time(),
			'to'      => srs_mask( $mail['to'] ?? '' ),
			'subject' => wp_strip_all_tags( (string) ( $mail['subject'] ?? '' ) ),
			'error'   => $error,
		)
	);
	update_option( SRS_LOG, array_slice( $log, 0, SRS_LOG_MAX ), false );
}
add_action( 'wp_mail_succeeded', 'srs_log' );
add_action(
	'wp_mail_failed',
	function ( $error ) {
		$GLOBALS['srs_last_error'] = $error->get_error_message();
		srs_log( (array) $error->get_error_data(), $error->get_error_message() );
	}
);

/* -------------------------------------------------------------------------
 * Ayar ekranı: Ayarlar › E-posta (SMTP)
 * ---------------------------------------------------------------------- */

add_action(
	'admin_menu',
	function () {
		add_options_page( __( 'E-posta (SMTP)', 'scriptraf-smtp' ), __( 'E-posta (SMTP)', 'scriptraf-smtp' ), 'manage_options', 'scriptraf-smtp', 'srs_page' );
	}
);

add_action(
	'admin_init',
	function () {
		register_setting( 'srs', SRS_OPTION, array( 'sanitize_callback' => 'srs_sanitize' ) );
	}
);

/**
 * Formdan gelen ayarları temizler. Parola boş bırakılırsa eskisi korunur.
 *
 * @param array $input Gelen değerler.
 * @return array
 */
function srs_sanitize( $input ) {
	$old = srs_settings();
	$new = array(
		'host'       => sanitize_text_field( $input['host'] ?? '' ),
		'port'       => min( 65535, max( 1, absint( $input['port'] ?? 587 ) ) ),
		'encryption' => in_array( $input['encryption'] ?? '', array( 'tls', 'ssl', 'none' ), true ) ? $input['encryption'] : 'tls',
		'username'   => sanitize_text_field( $input['username'] ?? '' ),
		'password'   => $old['password'],
		'from_email' => sanitize_email( $input['from_email'] ?? '' ),
		'from_name'  => sanitize_text_field( $input['from_name'] ?? '' ),
	);
	if ( ! empty( $input['password'] ) ) {
		$new['password'] = srs_encrypt( (string) $input['password'] );
	}

	return $new;
}

/**
 * Deneme maili gönderir ve sonucu ayar ekranına taşır.
 */
function srs_send_test() {
	check_admin_referer( 'srs_test' );
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( '', 403 );
	}
	$to = isset( $_POST['to'] ) ? sanitize_email( wp_unslash( $_POST['to'] ) ) : '';
	$ok = is_email( $to ) && wp_mail(
		$to,
		__( 'ScriptRaf SMTP deneme maili', 'scriptraf-smtp' ),
		__( 'Bu mail geldiyse sitenizin e-posta ayarları doğru çalışıyor.', 'scriptraf-smtp' )
	);

	set_transient(
		'srs_test_' . get_current_user_id(),
		$ok ? array( 'success', __( 'Deneme maili gönderildi.', 'scriptraf-smtp' ) ) : array( 'error', __( 'Gönderilemedi: ', 'scriptraf-smtp' ) . ( $GLOBALS['srs_last_error'] ?? __( 'geçersiz adres', 'scriptraf-smtp' ) ) ),
		60
	);
	wp_safe_redirect( admin_url( 'options-general.php?page=scriptraf-smtp' ) );
	exit;
}
add_action( 'admin_post_srs_test', 'srs_send_test' );

/**
 * Ayar ekranı.
 */
function srs_page() {
	$s      = srs_settings();
	$result = get_transient( 'srs_test_' . get_current_user_id() );
	delete_transient( 'srs_test_' . get_current_user_id() );
	$field = function ( $key ) {
		return esc_attr( SRS_OPTION . '[' . $key . ']' );
	};
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'E-posta (SMTP)', 'scriptraf-smtp' ); ?></h1>
		<?php if ( '' === $s['host'] ) : ?>
			<div class="notice notice-warning"><p><?php esc_html_e( 'SMTP bilgileri girilmedi: site şu an mail göndermiyor. Form kayıtları panelde birikir, ancak bildirim maili gelmez.', 'scriptraf-smtp' ); ?></p></div>
		<?php endif; ?>
		<?php if ( $result ) : ?>
			<div class="notice notice-<?php echo esc_attr( $result[0] ); ?>"><p><?php echo esc_html( $result[1] ); ?></p></div>
		<?php endif; ?>

		<form method="post" action="options.php">
			<?php settings_fields( 'srs' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th><label for="srs-host"><?php esc_html_e( 'SMTP sunucusu', 'scriptraf-smtp' ); ?></label></th>
					<td><input id="srs-host" class="regular-text" name="<?php echo $field( 'host' ); // phpcs:ignore ?>" value="<?php echo esc_attr( $s['host'] ); ?>" placeholder="smtp.gmail.com">
						<p class="description"><?php esc_html_e( 'Site mailleri (form bildirimleri, parola sıfırlama) yalnız buradaki hesapla gönderilir. Boş bırakılırsa site mail göndermez.', 'scriptraf-smtp' ); ?></p></td>
				</tr>
				<tr>
					<th><label for="srs-port"><?php esc_html_e( 'Port ve şifreleme', 'scriptraf-smtp' ); ?></label></th>
					<td>
						<input id="srs-port" class="small-text" type="number" name="<?php echo $field( 'port' ); // phpcs:ignore ?>" value="<?php echo esc_attr( $s['port'] ); ?>">
						<select name="<?php echo $field( 'encryption' ); // phpcs:ignore ?>" aria-label="<?php esc_attr_e( 'Şifreleme', 'scriptraf-smtp' ); ?>">
							<option value="tls" <?php selected( $s['encryption'], 'tls' ); ?>>TLS (587)</option>
							<option value="ssl" <?php selected( $s['encryption'], 'ssl' ); ?>>SSL (465)</option>
							<option value="none" <?php selected( $s['encryption'], 'none' ); ?>><?php esc_html_e( 'Yok', 'scriptraf-smtp' ); ?></option>
						</select>
					</td>
				</tr>
				<tr>
					<th><label for="srs-user"><?php esc_html_e( 'Kullanıcı adı', 'scriptraf-smtp' ); ?></label></th>
					<td><input id="srs-user" class="regular-text" name="<?php echo $field( 'username' ); // phpcs:ignore ?>" value="<?php echo esc_attr( $s['username'] ); ?>" autocomplete="off"></td>
				</tr>
				<tr>
					<th><label for="srs-pass"><?php esc_html_e( 'Parola', 'scriptraf-smtp' ); ?></label></th>
					<td>
						<?php if ( defined( 'SCRIPTRAF_SMTP_PASSWORD' ) ) : ?>
							<p><?php esc_html_e( 'Parola wp-config.php dosyasından (SCRIPTRAF_SMTP_PASSWORD) okunuyor.', 'scriptraf-smtp' ); ?></p>
						<?php else : ?>
							<input id="srs-pass" class="regular-text" type="password" name="<?php echo $field( 'password' ); // phpcs:ignore ?>" autocomplete="new-password" placeholder="<?php echo $s['password'] ? esc_attr__( 'Kayıtlı — değiştirmek için yazın', 'scriptraf-smtp' ) : ''; ?>">
							<p class="description"><?php esc_html_e( 'Şifreli saklanır. Gmail için hesap parolası değil, uygulama şifresi kullanın.', 'scriptraf-smtp' ); ?></p>
						<?php endif; ?>
					</td>
				</tr>
				<tr>
					<th><label for="srs-from"><?php esc_html_e( 'Gönderen', 'scriptraf-smtp' ); ?></label></th>
					<td>
						<input id="srs-from" class="regular-text" type="email" name="<?php echo $field( 'from_email' ); // phpcs:ignore ?>" value="<?php echo esc_attr( $s['from_email'] ); ?>" placeholder="info@alanadiniz.com">
						<input class="regular-text" name="<?php echo $field( 'from_name' ); // phpcs:ignore ?>" value="<?php echo esc_attr( $s['from_name'] ); ?>" placeholder="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>" aria-label="<?php esc_attr_e( 'Gönderen adı', 'scriptraf-smtp' ); ?>">
					</td>
				</tr>
			</table>
			<?php submit_button(); ?>
		</form>

		<h2><?php esc_html_e( 'Deneme maili', 'scriptraf-smtp' ); ?></h2>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="srs_test">
			<?php wp_nonce_field( 'srs_test' ); ?>
			<input class="regular-text" type="email" name="to" required value="<?php echo esc_attr( wp_get_current_user()->user_email ); ?>">
			<?php submit_button( __( 'Gönder', 'scriptraf-smtp' ), 'secondary', 'submit', false ); ?>
		</form>

		<h2><?php esc_html_e( 'Son gönderimler', 'scriptraf-smtp' ); ?></h2>
		<table class="widefat striped">
			<thead><tr><th><?php esc_html_e( 'Tarih', 'scriptraf-smtp' ); ?></th><th><?php esc_html_e( 'Alıcı', 'scriptraf-smtp' ); ?></th><th><?php esc_html_e( 'Konu', 'scriptraf-smtp' ); ?></th><th><?php esc_html_e( 'Durum', 'scriptraf-smtp' ); ?></th></tr></thead>
			<tbody>
			<?php foreach ( get_option( SRS_LOG, array() ) as $row ) : ?>
				<tr>
					<td><?php echo esc_html( wp_date( 'j F Y H:i', $row['time'] ) ); ?></td>
					<td><?php echo esc_html( $row['to'] ); ?></td>
					<td><?php echo esc_html( $row['subject'] ); ?></td>
					<td><?php echo $row['error'] ? esc_html( $row['error'] ) : esc_html__( 'Gönderildi', 'scriptraf-smtp' ); ?></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	</div>
	<?php
}
