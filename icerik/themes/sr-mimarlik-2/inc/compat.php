<?php
/**
 * Uyum sayfası: /?sr_uyum=1 — ortak bileşenler, slotlar, koyu bölüm ve kurulu eklentilerin örnek çıktıları.
 * Yalnız WP_DEBUG açıkken ve yöneticiye görünür (sözleşme §6).
 *
 * @package Mimarl_k_2
 */

add_action(
	'template_redirect',
	function () {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- yalnız okuma, yetki aşağıda.
		if ( ! isset( $_GET['sr_uyum'] ) || ! defined( 'WP_DEBUG' ) || ! WP_DEBUG || ! current_user_can( 'manage_options' ) || ! mimar2_builder_ready() ) {
			return;
		}
		mimar2_compat_markers();
		status_header( 200 );
		get_header();
		mimar2_compat_page();
		get_footer();
		exit;
	}
);

/**
 * Her slotu kesik çizgiyle işaretler; floating ve header'a gerçekçi yük koyar.
 */
function mimar2_compat_markers() {
	$slots = get_theme_support( 'scriptraf' )[0]['slots'];
	foreach ( $slots as $slot ) {
		if ( in_array( $slot, array( 'header_actions', 'floating' ), true ) ) {
			continue;
		}
		add_action(
			'scriptraf/slot/' . $slot,
			function () use ( $slot ) {
				echo '<div class="compat-slot">slot: ' . esc_html( $slot ) . '</div>';
			}
		);
	}

	// Header'da 3 eylem (arama, sepet sayaçlı, dil): 375px'te taşmamalı.
	add_action(
		'scriptraf/slot/header_actions',
		function () {
			$icon = '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="8"/></svg>';
			echo '<a class="sr-hdr-action" href="#" aria-label="Ara">' . $icon . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput
			echo '<a class="sr-hdr-action" href="#" aria-label="Sepet">' . $icon . '<span class="sr-badge">3</span></a>'; // phpcs:ignore WordPress.Security.EscapeOutput
			echo '<a class="sr-hdr-action" href="#" aria-label="Dil">TR</a>';
		}
	);

	// Floating yığınında yukarı çık düğmesine ek iki öğe (WhatsApp, sohbet gibi).
	add_action(
		'scriptraf/slot/floating',
		function () {
			echo '<a class="sr-floating__btn" href="#" aria-label="WhatsApp" style="background:#25d366;color:#fff">W</a>';
			echo '<a class="sr-floating__btn" href="#" aria-label="Sohbet">S</a>';
		}
	);
}

/**
 * Uyum sayfasının içeriği.
 */
function mimar2_compat_page() {
	?>
	<section class="sr-section">
		<div class="sr-container">
			<h1 class="text-4xl font-semibold tracking-tight"><?php esc_html_e( 'Uyum sayfası', 'sr-mimarlik-2' ); ?></h1>
			<p class="mt-2 text-[var(--sr-color-muted)]">Contract 1 · <?php echo esc_html( wp_get_theme()->get( 'Name' ) . ' ' . wp_get_theme()->get( 'Version' ) ); ?></p>
		</div>
	</section>

	<?php foreach ( array( 'light', 'dark' ) as $scheme ) : ?>
		<section class="sr-section<?php echo 'dark' === $scheme ? '' : ' oda'; ?>" data-sr-scheme="<?php echo 'dark' === $scheme ? 'dark' : 'light'; ?>">
			<div class="sr-container grid gap-10">
				<h2 class="text-2xl font-semibold"><?php echo 'dark' === $scheme ? esc_html__( 'Koyu bölüm', 'sr-mimarlik-2' ) : esc_html__( 'Açık bölüm', 'sr-mimarlik-2' ); ?></h2>

				<div class="flex flex-wrap items-center gap-3">
					<a class="sr-btn sr-btn--primary" href="#">Birincil düğme</a>
					<a class="sr-btn sr-btn--secondary" href="#">İkincil düğme</a>
					<a class="sr-btn sr-btn--ghost" href="#">Sade düğme</a>
					<button class="sr-btn sr-btn--primary sr-btn--sm" type="button">Küçük</button>
					<button class="sr-btn sr-btn--primary" type="button" aria-busy="true" disabled>Gönderiliyor</button>
					<span class="sr-badge">Etiket</span>
				</div>

				<div class="grid gap-6 md:grid-cols-2">
					<form class="sr-card grid gap-4 p-6" onsubmit="return false">
						<div>
							<label class="sr-label" for="u-ad-<?php echo esc_attr( $scheme ); ?>">Ad soyad</label>
							<input class="sr-input" id="u-ad-<?php echo esc_attr( $scheme ); ?>" placeholder="Ayşe Yılmaz">
							<p class="sr-help">Yardım metni</p>
						</div>
						<div>
							<label class="sr-label" for="u-eposta-<?php echo esc_attr( $scheme ); ?>">E-posta</label>
							<input class="sr-input" id="u-eposta-<?php echo esc_attr( $scheme ); ?>" type="email" aria-invalid="true" value="hatali@">
							<p class="sr-error">Geçerli bir e-posta adresi yazın.</p>
						</div>
						<div>
							<label class="sr-label" for="u-konu-<?php echo esc_attr( $scheme ); ?>">Konu</label>
							<select class="sr-select" id="u-konu-<?php echo esc_attr( $scheme ); ?>"><option>Teklif</option><option>Destek</option></select>
						</div>
						<div>
							<label class="sr-label" for="u-mesaj-<?php echo esc_attr( $scheme ); ?>">Mesaj</label>
							<textarea class="sr-textarea" id="u-mesaj-<?php echo esc_attr( $scheme ); ?>" rows="3">Çok uzun Türkçe metin: İSTANBUL'DAKİ ŞİRKETİMİZİN ÇALIŞMA SAATLERİ VE İLETİŞİM BİLGİLERİ</textarea>
						</div>
						<label class="sr-check"><input type="checkbox" checked> KVKK aydınlatma metnini okudum</label>
					</form>

					<div class="grid content-start gap-4">
						<div class="sr-notice">Bilgi bildirimi</div>
						<div class="sr-notice sr-notice--success">Teşekkürler, mesajınız bize ulaştı.</div>
						<div class="sr-notice sr-notice--error">Lütfen işaretli alanları kontrol edin.</div>
						<div class="sr-card p-6">
							<div class="sr-prose">
								<h3>Prose başlığı</h3>
								<p>Editör içeriği: <a href="#">bağlantı</a>, <strong>kalın</strong> ve <em>italik</em>.</p>
								<ul><li>Madde bir</li><li>Madde iki</li></ul>
							</div>
						</div>
					</div>
				</div>
			</div>
		</section>
	<?php endforeach; ?>

	<section class="sr-section">
		<div class="sr-container">
			<h2 class="text-2xl font-semibold"><?php esc_html_e( 'Eklentilerin örnek çıktıları', 'sr-mimarlik-2' ); ?></h2>
			<div class="mt-6 grid gap-6">
				<?php
				if ( has_action( 'scriptraf/compat_demo' ) ) {
					do_action( 'scriptraf/compat_demo' );
				} else {
					echo '<p class="text-[var(--sr-color-muted)]">' . esc_html__( 'scriptraf/compat_demo kancasına çıktı veren eklenti yok.', 'sr-mimarlik-2' ) . '</p>';
				}
				?>
			</div>
		</div>
	</section>
	<?php
}
