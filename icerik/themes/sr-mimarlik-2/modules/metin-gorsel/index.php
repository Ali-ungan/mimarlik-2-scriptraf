<?php
/**
 * Metin ve görsel: kemerli portre fotoğraf bir yanda, başlık, metin, madde hapları ve bağlantı öbür yanda.
 *
 * @var array $data   Alanlar.
 * @var array $module Modül kimliği ve adı.
 * @var int   $index  Sayfadaki sırası.
 *
 * @package Mimarl_k_2
 */

$baslik = $data['baslik'] ?? '';
if ( ! $baslik ) {
	return;
}
$gorsel   = $data['gorsel'] ?? null;
$sagda    = 'sag' === ( $data['gorsel_konumu'] ?? 'sol' );
$maddeler = array_filter( array_map( 'trim', explode( "\n", (string) ( $data['maddeler'] ?? '' ) ) ) );
?>
<section<?php echo mimar2_bolum( $data, $module ); // phpcs:ignore WordPress.Security.EscapeOutput ?>>
	<div class="sr-container grid gap-10 lg:grid-cols-12 lg:items-center lg:gap-12">
		<?php if ( ! empty( $gorsel['id'] ) ) : ?>
			<div class="nis kemer aspect-[4/5] w-full max-w-lg lg:max-w-none lg:col-span-5 <?php echo $sagda ? 'lg:order-2 lg:col-start-8' : ''; ?>" style="--kemer-oran: 1.25" data-parallax data-ortaya>
				<?php echo mimar2_img( $gorsel, '(min-width: 1024px) 38vw, 100vw' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			</div>
		<?php endif; ?>
		<div class="lg:col-span-6 <?php echo $sagda ? 'lg:order-1 lg:col-start-1' : 'lg:col-start-7'; ?>" data-ortaya style="--sira: 1">
			<h2 class="baslik-2"><?php echo esc_html( $baslik ); ?></h2>
			<?php if ( ! empty( $data['icerik'] ) ) : ?>
				<div class="sr-prose soluk mt-6 text-base"><?php echo wp_kses_post( $data['icerik'] ); ?></div>
			<?php endif; ?>
			<?php if ( $maddeler ) : ?>
				<ul class="haplar mt-7">
					<?php foreach ( $maddeler as $madde ) : ?>
						<li class="hap hap--dolu"><?php echo esc_html( $madde ); ?></li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
			<?php if ( ! empty( $data['buton_metni'] ) && ! empty( $data['buton_url'] ) ) : ?>
				<a class="ok-link mt-8" href="<?php echo esc_url( $data['buton_url'] ); ?>"<?php echo mimar2_gorusme_attr( $data['buton_url'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?>><?php echo esc_html( $data['buton_metni'] ); ?> <?php echo mimar2_ok(); // phpcs:ignore WordPress.Security.EscapeOutput ?></a>
			<?php endif; ?>
		</div>
	</div>
</section>
