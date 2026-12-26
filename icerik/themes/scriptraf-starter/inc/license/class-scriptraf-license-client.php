<?php
/**
 * ScriptRaf lisans istemcisi.
 *
 * Her ScriptRaf eklentisi bu dosyayı kendi içinde taşır ve kendi ayarıyla bir örnek oluşturur.
 * Aynı sitede birden çok ScriptRaf eklentisi olabilir: sınıf adı sürümlüdür, ayarlar ürün kimliğine göre ayrılır.
 *
 * Kurallar:
 * - Sunucuya ulaşılamazsa (ağ, zaman aşımı, 200 dışı yanıt, imzasız yanıt) son bilinen durum korunur.
 * - Yalnızca ScriptRaf imzalı bir yanıtla "lisans geçersiz" derse eklenti durur.
 * - Yıllık lisansın bitiş tarihi imzalı yanıttan gelir; sunucuya ulaşılamasa da bu tarihte durur.
 * - Lisans site adresine bağlıdır; site başka bir adrese kopyalanırsa anahtar yeniden etkinleştirilmelidir.
 *
 * @package ScriptRaf
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'ScriptRaf_License_Client_1' ) ) :

	class ScriptRaf_License_Client_1 {

		const CHECK_EVERY   = DAY_IN_SECONDS;      // WP-Cron kontrol aralığı.
		const STALE_AFTER   = 3 * DAY_IN_SECONDS;  // WP-Cron çalışmıyorsa yönetim panelinde açılışta kontrol.
		const WARN_OFFLINE  = 7 * DAY_IN_SECONDS;  // Bu kadar süredir ulaşılamıyorsa yöneticiye not göster.

		/** @var array */
		private $c;

		/**
		 * @param array $config product, name, version, api, public_key, settings_url, capability, notice (isteğe bağlı).
		 */
		public function __construct( array $config ) {
			$this->c = wp_parse_args(
				$config,
				array(
					'capability' => 'manage_options',
					// Lisans etkin değilken yöneticiye gösterilen cümle (tema ön yüzde çalışmaya devam eder, eklenti durur).
					'notice'     => 'lisans anahtarı etkinleştirilene kadar çalışmaz.',
				)
			);
			if ( defined( 'SCRIPTRAF_API_URL' ) ) {
				// Yalnızca geliştirme/staging için wp-config.php'den değiştirilebilir; yanıtlar yine gömülü açık anahtarla doğrulanır.
				$this->c['api'] = rtrim( SCRIPTRAF_API_URL, '/' ) . '/api/v1/licenses';
			}
			$id = $this->id();

			add_action( 'admin_post_' . $id, array( $this, 'handle_form' ) );
			add_action( $id . '_check', array( $this, 'check' ) );
			add_action( 'init', array( $this, 'schedule' ) );
			add_action( 'admin_init', array( $this, 'check_if_stale' ) );
			add_action( 'admin_notices', array( $this, 'admin_notice' ) );
			add_action( 'rest_api_init', array( $this, 'register_ping' ) );
		}

		/* -----------------------------------------------------------------
		 * Durum
		 * --------------------------------------------------------------- */

		/** Eklentinin lisanslı işlevleri yalnızca bu true iken çalışır. */
		public function is_active() {
			$s = $this->state();
			if ( empty( $s['key'] ) || 'active' !== $s['status'] || $s['domain'] !== self::host( home_url() ) ) {
				return false;
			}
			return empty( $s['expires_at'] ) || strtotime( $s['expires_at'] ) > time();
		}

		/** Kullanıcıya gösterilecek kısa açıklama. */
		public function status_text() {
			$s = $this->state();
			if ( empty( $s['key'] ) ) {
				return 'Lisans anahtarı girilmedi.';
			}
			if ( 'active' === $s['status'] && $s['domain'] !== self::host( home_url() ) ) {
				return sprintf( 'Lisans %s adresi için etkinleştirilmiş. Site adresi değiştiği için anahtarı yeniden etkinleştirin.', $s['domain'] );
			}
			if ( 'active' === $s['status'] && ! empty( $s['expires_at'] ) && strtotime( $s['expires_at'] ) <= time() ) {
				return 'Lisans süresi doldu. Yenilemek için ScriptRaf hesabınıza bakın.';
			}
			return $s['message'] ? $s['message'] : 'Lisans etkin değil.';
		}

		private function state() {
			$saved = get_option( $this->id(), array() );
			return wp_parse_args( is_array( $saved ) ? $saved : array(), array(
				'key'         => '',
				'instance'    => '',
				'instance_of' => '',  // instance kimliğinin üretildiği site adresi
				'status'      => 'inactive',
				'code'        => '',
				'message'     => '',
				'domain'      => '',
				'environment' => '',
				'term'        => '',
				'expires_at'  => '',
				'checked_at'  => 0,   // son başarılı (imzalı) yanıt
				'error'       => '',  // son geçici hata
				'error_at'    => 0,
			) );
		}

		private function save( array $changes ) {
			update_option( $this->id(), array_merge( $this->state(), $changes ), false );
		}

		/* -----------------------------------------------------------------
		 * Sunucu istekleri
		 * --------------------------------------------------------------- */

		public function activate( $key ) {
			$s    = $this->state();
			$host = self::host( home_url() );
			// Kopyalanan sitede aynı instance kullanılmasın: adres değiştiyse yeni kimlik
			if ( ! $s['instance'] || $s['instance_of'] !== $host ) {
				$this->save( array( 'instance' => wp_generate_uuid4(), 'instance_of' => $host ) );
			}
			$this->save( array( 'key' => strtoupper( preg_replace( '/\s+/', '', $key ) ) ) );

			return $this->apply( $this->request( 'activate' ) );
		}

		/** WP-Cron, webhook ve "Şimdi kontrol et" buraya gelir. */
		public function check() {
			if ( ! $this->state()['key'] ) {
				return null;
			}
			return $this->apply( $this->request( 'check' ) );
		}

		/** Lisansı bu siteden kaldırır. Sunucuya ulaşılamasa da yerelde silinir; yer müşteri panelinden boşaltılabilir. */
		public function deactivate() {
			$result = $this->state()['key'] ? $this->request( 'deactivate' ) : null;
			$keep   = array_intersect_key( $this->state(), array_flip( array( 'instance', 'instance_of' ) ) );
			delete_option( $this->id() );
			$this->save( $keep );
			wp_clear_scheduled_hook( $this->id() . '_check' );
			return $result;
		}

		/**
		 * @return array|WP_Error İmzası doğrulanmış yanıt verisi ya da geçici hata.
		 */
		private function request( $action ) {
			$s     = $this->state();
			$nonce = wp_generate_password( 32, false );
			$body  = array(
				'key'            => $s['key'],
				'product'        => $this->c['product'],
				'domain'         => self::host( home_url() ),
				'site_url'       => home_url( '/' ),
				'instance'       => $s['instance'],
				'nonce'          => $nonce,
				'plugin_version' => $this->c['version'],
				'wp_version'     => get_bloginfo( 'version' ),
				'php_version'    => PHP_VERSION,
			);

			$api = $this->c['api'];
			if ( 0 !== strpos( $api, 'https://' ) && ! self::is_dev_host( (string) wp_parse_url( $api, PHP_URL_HOST ) ) ) {
				return new WP_Error( 'scriptraf_insecure', 'Lisans sunucusu adresi güvenli (https) değil.' );
			}

			$response = wp_remote_post( $api . '/' . $action, array(
				'timeout'     => 15,
				'redirection' => 0,
				'headers'     => array( 'Accept' => 'application/json' ),
				'user-agent'  => 'ScriptRaf-License/1; ' . $this->c['product'] . '/' . $this->c['version'],
				'body'        => $body,
			) );
			if ( is_wp_error( $response ) ) {
				return new WP_Error( 'scriptraf_offline', 'ScriptRaf sunucusuna ulaşılamadı.' );
			}
			if ( 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
				$code = (int) wp_remote_retrieve_response_code( $response );
				return new WP_Error( 'scriptraf_http', 429 === $code ? 'Çok fazla deneme yapıldı. Birkaç dakika sonra tekrar deneyin.' : sprintf( 'ScriptRaf sunucusu beklenmeyen bir yanıt verdi (%d).', $code ) );
			}

			$json = json_decode( wp_remote_retrieve_body( $response ), true );
			if ( ! is_array( $json ) || ! isset( $json['data'], $json['signature'] ) || ! $this->verify( $json['data'], $json['signature'] ) ) {
				return new WP_Error( 'scriptraf_unsigned', 'ScriptRaf sunucusunun yanıtı doğrulanamadı.' );
			}
			$data = json_decode( $json['data'], true );
			if ( ! is_array( $data ) || ( $data['nonce'] ?? '' ) !== $nonce || ( $data['product'] ?? '' ) !== $this->c['product']
				|| ( $data['instance'] ?? '' ) !== $s['instance'] || ( $data['domain'] ?? '' ) !== $body['domain'] ) {
				return new WP_Error( 'scriptraf_mismatch', 'ScriptRaf sunucusunun yanıtı bu siteye ait değil.' );
			}
			return $data;
		}

		private function verify( $data, $signature ) {
			if ( ! function_exists( 'sodium_crypto_sign_verify_detached' ) && file_exists( ABSPATH . WPINC . '/sodium_compat/autoload.php' ) ) {
				require_once ABSPATH . WPINC . '/sodium_compat/autoload.php';
			}
			$sig = base64_decode( (string) $signature, true );
			$pk  = base64_decode( $this->c['public_key'], true );
			if ( false === $sig || false === $pk || 64 !== strlen( $sig ) || 32 !== strlen( $pk ) ) {
				return false;
			}
			try {
				return sodium_crypto_sign_verify_detached( $sig, (string) $data, $pk );
			} catch ( \Throwable $e ) {
				return false;
			}
		}

		/** Geçici hata durumu korur; imzalı yanıt durumu günceller. */
		private function apply( $result ) {
			if ( is_wp_error( $result ) ) {
				$this->save( array( 'error' => $result->get_error_message(), 'error_at' => time() ) );
				return $result;
			}
			$this->save( array(
				'status'      => 'active' === $result['status'] ? 'active' : 'inactive',
				'code'        => (string) $result['code'],
				'message'     => sanitize_text_field( (string) $result['message'] ),
				'domain'      => 'active' === $result['status'] ? (string) $result['domain'] : $this->state()['domain'],
				'environment' => (string) ( $result['environment'] ?? '' ),
				'term'        => (string) ( $result['term'] ?? '' ),
				'expires_at'  => (string) ( $result['expires_at'] ?? '' ),
				'checked_at'  => time(),
				'error'       => '',
				'error_at'    => 0,
			) );
			return $result;
		}

		/* -----------------------------------------------------------------
		 * Zamanlama ve webhook
		 * --------------------------------------------------------------- */

		public function schedule() {
			$hook = $this->id() . '_check';
			if ( $this->state()['key'] && ! wp_next_scheduled( $hook ) ) {
				wp_schedule_event( time() + wp_rand( 600, 6 * HOUR_IN_SECONDS ), 'daily', $hook );
			}
		}

		public function unschedule() {
			wp_clear_scheduled_hook( $this->id() . '_check' );
		}

		/** WP-Cron ziyaretçi gelmeyince çalışmaz; yönetici panele girince eski kalan kontrolü yap. */
		public function check_if_stale() {
			$s = $this->state();
			// Müşterinin AJAX isteği (ör. sepet butonu) lisans kontrolü yüzünden beklemesin
			if ( wp_doing_ajax() ) {
				return;
			}
			if ( $s['key'] && time() - max( (int) $s['checked_at'], (int) $s['error_at'] ) > self::STALE_AFTER && ! get_transient( $this->id() . '_lock' ) ) {
				set_transient( $this->id() . '_lock', 1, HOUR_IN_SECONDS );
				$this->check();
			}
		}

		/** ScriptRaf lisans değiştiğinde (iptal, taşıma, süre) bu adrese "kontrol et" der. Gövdeye güvenilmez. */
		public function register_ping() {
			register_rest_route( 'scriptraf/v1', '/ping/' . $this->c['product'], array(
				'methods'             => 'POST',
				'permission_callback' => '__return_true',
				'callback'            => function () {
					if ( $this->state()['key'] && ! get_transient( $this->id() . '_ping' ) ) {
						set_transient( $this->id() . '_ping', 1, 30 ); // kötüye kullanıma karşı 30 saniyede bir
						$this->check();
					}
					return array( 'ok' => true );
				},
			) );
		}

		/* -----------------------------------------------------------------
		 * Yönetim paneli
		 * --------------------------------------------------------------- */

		public function handle_form() {
			if ( ! current_user_can( $this->c['capability'] ) ) {
				wp_die( esc_html__( 'Bu işlem için yetkiniz yok.' ), 403 );
			}
			check_admin_referer( $this->id() );
			$do = sanitize_key( $_POST['do'] ?? '' );

			if ( 'activate' === $do ) {
				$key = sanitize_text_field( wp_unslash( $_POST['license_key'] ?? '' ) );
				if ( ! preg_match( '/^SR(-[A-Z0-9]{5}){4}$/', strtoupper( trim( $key ) ) ) ) {
					$this->flash( 'error', 'Lisans anahtarı SR-XXXXX-XXXXX-XXXXX-XXXXX biçiminde olmalı.' );
				} else {
					$result = $this->activate( $key );
					if ( is_wp_error( $result ) ) {
						$this->flash( 'error', $result->get_error_message() . ' Bağlantı düzelince tekrar deneyin.' );
					} else {
						$this->flash( 'active' === $result['status'] ? 'success' : 'error', $result['message'] );
						if ( 'active' === $result['status'] ) {
							$this->schedule();
						}
					}
				}
			} elseif ( 'check' === $do ) {
				$result = $this->check();
				$this->flash( is_wp_error( $result ) ? 'warning' : ( 'active' === $result['status'] ? 'success' : 'error' ), is_wp_error( $result ) ? $result->get_error_message() . ' Eklenti son bilinen lisans durumuyla çalışmaya devam ediyor.' : $result['message'] );
			} elseif ( 'deactivate' === $do ) {
				$result = $this->deactivate();
				$this->flash( is_wp_error( $result ) ? 'warning' : 'success', is_wp_error( $result )
					? 'Lisans bu siteden kaldırıldı, ancak ScriptRaf sunucusuna ulaşılamadı. Anahtarı başka bir sitede kullanmadan önce ScriptRaf hesabınızdaki Lisanslar bölümünden bu siteyi kaldırın.'
					: 'Lisans bu siteden kaldırıldı. Anahtarı başka bir sitede etkinleştirebilirsiniz.' );
			}

			wp_safe_redirect( $this->c['settings_url'] );
			exit;
		}

		private function flash( $type, $message ) {
			set_transient( $this->id() . '_flash_' . get_current_user_id(), array( $type, $message ), 60 );
		}

		/** Lisansı etkin olmayan eklenti için diğer yönetim sayfalarında uyarı. */
		public function admin_notice() {
			if ( ! current_user_can( $this->c['capability'] ) || $this->is_active() || $this->on_settings_page() ) {
				return;
			}
			printf(
				'<div class="notice notice-warning"><p><strong>%s</strong> %s %s <a href="%s">Lisansı etkinleştir</a></p></div>',
				esc_html( $this->c['name'] ),
				esc_html( $this->c['notice'] ),
				esc_html( $this->state()['key'] ? $this->status_text() : '' ),
				esc_url( $this->c['settings_url'] )
			);
		}

		private function on_settings_page() {
			$current = wp_parse_url( $this->c['settings_url'], PHP_URL_QUERY );
			parse_str( (string) $current, $q );
			return isset( $q['page'], $_GET['page'] ) && $q['page'] === $_GET['page']; // phpcs:ignore WordPress.Security.NonceVerification
		}

		/** Eklentinin ayar sayfasında gösterilen lisans kutusu. */
		public function render_box() {
			$s     = $this->state();
			$flash = get_transient( $this->id() . '_flash_' . get_current_user_id() );
			delete_transient( $this->id() . '_flash_' . get_current_user_id() );
			$active = $this->is_active();
			?>
			<div class="scriptraf-license" style="max-width:760px;margin:16px 0 24px;padding:20px 24px;background:#fff;border:1px solid #e2e4e7;border-radius:14px;">
				<?php $this->logo(); ?>
				<h2 style="margin:18px 0 6px;font-size:16px;">Lisans</h2>
				<?php if ( $flash ) : ?>
					<div class="notice notice-<?php echo esc_attr( $flash[0] ); ?> inline" style="margin:12px 0;"><p><?php echo esc_html( $flash[1] ); ?></p></div>
				<?php endif; ?>

				<?php if ( $active ) : ?>
					<p style="margin:8px 0 14px;font-size:14px;">
						<strong style="display:inline-block;margin-right:4px;padding:3px 10px;border-radius:99px;background:#dcf1e8;color:#0b6f52;font-size:13px;">Etkin</strong>
						<?php echo esc_html( $s['domain'] ); ?>
						<?php echo 'development' === $s['environment'] ? ' (test sitesi)' : ''; ?> ·
						<?php echo $s['expires_at'] ? esc_html( sprintf( '%s tarihine kadar', date_i18n( get_option( 'date_format' ), strtotime( $s['expires_at'] ) ) ) ) : 'Süresiz lisans'; ?>
					</p>
					<p style="margin:0 0 14px;color:#646970;">
						Anahtar: <code><?php echo esc_html( 'SR-•••••-•••••-•••••-•' . substr( $s['key'], -4 ) ); ?></code>
						<?php if ( $s['checked_at'] ) : ?>
							· Son doğrulama: <?php echo esc_html( sprintf( '%s önce', human_time_diff( (int) $s['checked_at'] ) ) ); ?>
						<?php endif; ?>
					</p>
					<?php if ( $s['error'] && time() - (int) $s['checked_at'] > self::WARN_OFFLINE ) : ?>
						<p style="color:#996800;">ScriptRaf sunucusuna bir süredir ulaşılamıyor. Eklenti son bilinen lisans durumuyla çalışmaya devam ediyor.</p>
					<?php endif; ?>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:flex;gap:8px;flex-wrap:wrap;">
						<?php wp_nonce_field( $this->id() ); ?>
						<input type="hidden" name="action" value="<?php echo esc_attr( $this->id() ); ?>" />
						<button class="button" name="do" value="check">Şimdi kontrol et</button>
						<button class="button button-link-delete" name="do" value="deactivate" onclick="return confirm('Lisans bu siteden kaldırılsın mı? Eklenti, anahtarı yeniden girene kadar çalışmaz.');">Bu siteden kaldır</button>
					</form>
				<?php else : ?>
					<p style="margin:8px 0 14px;font-size:14px;"><?php echo esc_html( $this->status_text() ); ?> Anahtarınızı <a href="https://scriptraf.com/hesabim/lisanslar" target="_blank" rel="noopener">ScriptRaf hesabınızdaki Lisanslar</a> bölümünde bulabilirsiniz.</p>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
						<?php wp_nonce_field( $this->id() ); ?>
						<input type="hidden" name="action" value="<?php echo esc_attr( $this->id() ); ?>" />
						<label class="screen-reader-text" for="<?php echo esc_attr( $this->id() ); ?>_key">Lisans anahtarı</label>
						<input type="text" id="<?php echo esc_attr( $this->id() ); ?>_key" name="license_key" class="regular-text code" placeholder="SR-XXXXX-XXXXX-XXXXX-XXXXX" autocomplete="off" spellcheck="false" value="<?php echo esc_attr( $s['key'] ); ?>" required />
						<button class="button button-primary" name="do" value="activate">Etkinleştir</button>
						<?php if ( $s['key'] ) : ?>
							<button class="button button-link" name="do" value="deactivate">Anahtarı sil</button>
						<?php endif; ?>
					</form>
				<?php endif; ?>
			</div>
			<?php
		}

		/** ScriptRaf logosu (satır içi: istemci tek dosyadır). */
		private function logo() {
			echo '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 494.3 97.7" fill="currentColor" width="152" height="30" role="img" aria-label="ScriptRaf" style="display:block;color:#16181d"><polygon points="56.5 .4 0 48.1 0 97.7 56.5 48.5 56.5 .4"/><polygon points="169.5 .4 113 48.8 113 97.7 169.5 49.2 169.5 .4"/><polygon points="113 .4 56.5 48.5 56.5 97.7 113 48.8 113 .4"/><path d="M121.3,9.9c-2.7,0-4.9-2.2-4.9-5s2.2-4.9,4.9-4.9,4.9,2.2,4.9,4.9S124,9.9,121.3,9.9ZM121.3.9c-2.2,0-4.1,1.8-4.1,4s1.9,4.1,4.1,4.1,4.1-1.8,4.1-4.1S123.5.9,121.3.9Z"/><path d="M122.6,7.1l-.9-1.3h-.9v1.3h-1.1V2.6h2c1.2,0,1.9.6,1.9,1.6s-.3,1.2-.9,1.4l1,1.5H122.6ZM121.6,3.4h-.8v1.6h.8c.6,0,1-.3,1-.8S122.2,3.4,121.6,3.4Z"/><path d="M214.4,70.5q-10.4,0-16.1-4.6t-5.7-12.9h11.5q0,4.7,2.6,6.5,2.7,1.8,8.1,1.8,8.5,0,8.5-5.7,0-2.6-1.9-3.8-1.8-1.2-7.1-2.2l-4-.7q-16.7-2.8-16.7-15.6,0-6.8,5.1-10.8,5.1-4,14.4-4,9.9,0,15.2,4.2,5.2,4.2,5.6,12h-11.2q-.2-3.6-2.5-5.3-2.2-1.7-6.9-1.7-7.6,0-7.6,5.1,0,2.5,1.8,3.8,1.9,1.4,6.6,2.3l4.2.7q9.1,1.6,13.1,5.2,4.1,3.6,4.1,10,0,7.6-5.6,11.7Q224.3,70.5,214.4,70.5Z"/><path d="M255.5,70.2q-8.5,0-13.5-5.1t-5.1-13.7,5.1-13.8,13.5-5.1,12.1,3.9,5.5,10.5h-10.9q-.9-5.5-6.7-5.5-7.5,0-7.5,10,0,9.9,7.5,9.9,6.3,0,6.9-6.1h10.9q-.5,6.9-5.4,11Q263,70.3,255.5,70.2Z"/><path d="M298.3,32.8q.3,0,2.4.1v9.9h-2.8q-9.6,0-9.6,9.8v16.8h-10.9v-36.1h10.7v6.7Q290.6,32.8,298.3,32.8Z"/><path d="M316,69.4h-10.9v-36.1h10.9V69.4Z"/><path d="M342.5,32.5q7.3,0,11.6,5.1t4.2,13.8-4.2,13.8-11.6,5-10.6-5.2v18.1h-10.9v-49.8h10.6v4.9Q335.3,32.5,342.5,32.5ZM339.5,61.5q3.6,0,5.7-2.7,2-2.7,2-7.7,0-9.9-7.7-9.9-7.7,0-7.7,10.2Q331.8,61.5,339.5,61.5Z"/><path d="M382.3,33.3v8h-6.9v16.9q0,1.8.9,2.4t3.2.7h2.8v8.1q-1.9.3-5,.3-6.8,0-9.8-2.4-3-2.4-3-8v-18h-5.4v-8h5.4v-10.7h10.9v10.7S382.3,33.3,382.3,33.3Z"/><path d="M431,57l.3,7q.1,3.4,1.4,5.4h-12.1q-1.2-2.1-1.2-5.4l-.2-5.6q-.2-4.2-1.9-5.7t-5.5-1.6h-9.6v18.3h-11.8V19.6h23.5q8.8,0,13.4,3.9,4.7,3.9,4.7,10.5,0,8.6-8.1,11.8,3.9,1.3,5.4,3.9Q430.8,52.3,431,57ZM402.2,29.1v13.1h10.4q3.4,0,5.3-1.7,1.9-1.7,1.9-4.9,0-6.5-7.4-6.5H402.2Z"/><path d="M470.1,69.4h-10.9q-.9-1.6-.9-4-3.7,4.9-11.6,4.8-5.9,0-9.5-2.9t-3.6-8.1q0-10.1,14.1-11.3l5.7-.4q4.7-.5,4.6-3.6,0-3.6-5.5-3.7-3.3,0-4.7,1.1-1.4,1-1.6,3.7h-10.9q1-12.5,17.3-12.5,16.1,0,16.1,11.1v19.2Q468.7,67.3,470.1,69.4ZM450,62.9q3.7,0,5.9-1.9,2.1-1.9,2.2-5.8v-2.6q-1,1-3.7,1.4l-4.5.5q-5.2.5-5.2,4.3,0,1.9,1.4,3Q447.5,62.9,450,62.9Z"/><path d="M494.3,27.7h-2.9q-4.3,0-4.3,3.9v1.7h7.1v8h-7.1v28.1h-10.9v-28.1h-5.4v-8h5.4v-2.1q0-5.4,3.2-8.6t9.8-3.3q2.4,0,5.1.3V27.7Z"/><polygon points="316 14.6 305.1 23.9 305.1 33.3 316 24 316 14.6"/></svg>'; // phpcs:ignore WordPress.Security.EscapeOutput -- sabit SVG.
		}

		/* -----------------------------------------------------------------
		 * Yardımcılar
		 * --------------------------------------------------------------- */

		/** Eklenti silinirken (uninstall.php) lisansı sunucuda da boşaltır. */
		public static function uninstall( array $config ) {
			$client = new self( $config );
			$client->deactivate();
			delete_option( $client->id() );
		}

		private function id() {
			return 'scriptraf_license_' . str_replace( '-', '_', $this->c['product'] );
		}

		/** ScriptRaf sunucusuyla aynı kural: küçük harf, www ve port yok. */
		public static function host( $url ) {
			$host = strtolower( rtrim( (string) wp_parse_url( $url, PHP_URL_HOST ), '.' ) );
			return preg_replace( '/^www\./', '', $host );
		}

		private static function is_dev_host( $host ) {
			return 'localhost' === $host || '127.0.0.1' === $host || (bool) preg_match( '/\.(test|local|localhost)$/', $host );
		}
	}

endif;
