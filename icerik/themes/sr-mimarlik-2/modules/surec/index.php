<?php
/**
 * Süreç: solda başlık (masaüstünde yapışık), sağda adım kartları. Kaydırdıkça her kart bir öncekinin üstüne
 * biner; kartta büyük ince numara, süre hapı, metin ve isteğe bağlı kemerli fotoğraf. Telefonda düz liste.
 *
 * @var array $data   Alanlar.
 * @var array $module Modül kimliği ve adı.
 * @var int   $index  Sayfadaki sırası.
 *
 * @package Mimarl_k_2
 */

$adimlar = array_values( array_filter( $data['adimlar'] ?? array(), fn( $a ) => ! empty( $a['baslik'] ) ) );
if ( ! $adimlar ) {
	return;
}
$toplam = count( $adimlar );
?>
<section<?php echo mimar2_bolum( $data, $module, '', 'acik' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>>
	<div class="sr-container grid gap-10 lg:grid-cols-12 lg:gap-12">
		<div class="lg:col-span-4">
			<div class="grid gap-5 lg:sticky lg:top-[calc(var(--ust-bosluk)+var(--sr-header-h)+2rem)]">
				<?php if ( ! empty( $data['baslik'] ) ) : ?>
					<h2 class="baslik-2"><?php echo esc_html( $data['baslik'] ); ?></h2>
				<?php endif; ?>
				<?php if ( ! empty( $data['aciklama'] ) ) : ?>
					<div class="sr-prose soluk max-w-sm text-base"><?php echo wp_kses_post( $data['aciklama'] ); ?></div>
				<?php endif; ?>
			</div>
		</div>
		<ol class="surec-yigin lg:col-span-8">
			<?php foreach ( $adimlar as $i => $adim ) : ?>
				<li class="surec-kart<?php echo empty( $adim['gorsel']['id'] ) ? ' surec-kart--yalin' : ''; ?>" style="--sira: <?php echo (int) $i; ?>">
					<div class="surec-kart__metin">
						<p class="surec-kart__no" aria-hidden="true"><?php echo esc_html( str_pad( (string) ( $i + 1 ), 2, '0', STR_PAD_LEFT ) ); ?></p>
						<div>
							<p class="haplar">
								<span class="screen-reader-text">
									<?php
									/* translators: 1: adım numarası, 2: toplam adım */
									echo esc_html( sprintf( __( '%1$d. adım, toplam %2$d', 'sr-mimarlik-2' ), $i + 1, $toplam ) );
									?>
								</span>
								<?php if ( ! empty( $adim['sure'] ) ) : ?>
									<span class="hap"><?php echo esc_html( $adim['sure'] ); ?></span>
								<?php endif; ?>
							</p>
							<h3 class="mt-4 text-[clamp(1.5rem,2.4vw,2.125rem)] font-light leading-tight tracking-tight"><?php echo esc_html( $adim['baslik'] ); ?></h3>
							<?php if ( ! empty( $adim['metin'] ) ) : ?>
								<div class="sr-prose soluk mt-3 max-w-md text-base"><?php echo wp_kses_post( $adim['metin'] ); ?></div>
							<?php endif; ?>
						</div>
					</div>
					<?php if ( ! empty( $adim['gorsel']['id'] ) ) : ?>
						<div class="surec-kart__gorsel nis kemer" style="--kemer-oran: 1"><?php echo mimar2_img( $adim['gorsel'], '(min-width: 1024px) 22vw, (min-width: 640px) 40vw, 100vw' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
					<?php endif; ?>
				</li>
			<?php endforeach; ?>
		</ol>
	</div>
</section>
