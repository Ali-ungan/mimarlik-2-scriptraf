<?php
/**
 * Metin ve görsel: solda/sağda görsel, başlık, içerik, maddeler, buton.
 *
 * @var array $data   Alanlar.
 * @var array $module Modül kimliği ve adı.
 *
 * @package ScriptRaf_Starter
 */

$etiket        = $data['etiket'] ?? '';
$gorsel_konumu = $data['gorsel_konumu'] ?? 'sag';
$baslik        = $data['baslik'] ?? '';
$icerik        = $data['icerik'] ?? '';
$maddeler      = $data['maddeler'] ?? array();
$gorsel        = $data['gorsel'] ?? null;
$buton_metni   = $data['buton_metni'] ?? '';
$buton_url     = $data['buton_url'] ?? '';

if ( '' === $baslik && '' === $icerik ) {
	return;
}
?>
<section class="sr-section" id="<?php echo esc_attr( $module['id'] ); ?>">
	<div class="sr-container grid items-center gap-10 <?php echo $gorsel ? 'lg:grid-cols-2 lg:gap-16' : 'max-w-3xl'; ?>">
		<div class="<?php echo ( $gorsel && 'sol' === $gorsel_konumu ) ? 'lg:order-2' : ''; ?>">
			<?php if ( $etiket ) : ?>
				<p class="sr-badge"><?php echo esc_html( $etiket ); ?></p>
			<?php endif; ?>
			<?php if ( $baslik ) : ?>
				<h2 class="mt-4 text-3xl font-semibold tracking-tight md:text-4xl"><?php echo wp_kses_post( sr_highlight( $baslik, 'text-[var(--sr-color-accent)]' ) ); ?></h2>
			<?php endif; ?>
			<?php if ( $icerik ) : ?>
				<div class="sr-prose mt-5"><?php echo wp_kses_post( $icerik ); ?></div>
			<?php endif; ?>
			<?php if ( $maddeler ) : ?>
				<ul class="mt-6 grid gap-3">
					<?php foreach ( $maddeler as $madde ) : ?>
						<?php
						if ( empty( $madde['metin'] ) ) {
							continue;
						}
						?>
						<li class="flex gap-3">
							<svg class="mt-1 shrink-0 text-[var(--sr-color-accent)]" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12.5 4.5 4.5L19 7.5"/></svg>
							<span><?php echo esc_html( $madde['metin'] ); ?></span>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
			<?php if ( $buton_metni && $buton_url ) : ?>
				<a class="sr-btn sr-btn--primary mt-8" href="<?php echo esc_url( $buton_url ); ?>"><?php echo esc_html( $buton_metni ); ?></a>
			<?php endif; ?>
		</div>
		<?php if ( $gorsel ) : ?>
			<?php echo sr_img( $gorsel, 660, 570, 'w-full rounded-[var(--sr-radius-lg)] object-cover', '', '(min-width: 1024px) 50vw, 100vw' ); // phpcs:ignore WordPress.Security.EscapeOutput -- sr_img escape eder. ?>
		<?php endif; ?>
	</div>
</section>
