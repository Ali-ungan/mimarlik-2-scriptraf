<?php
/**
 * Görüşme çağrısı: fotoğraflı (ya da koyu) yuvarlak büyük panel; büyük cümle, kısa metin, görüşme düğmesi ve telefon.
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
$gorsel  = $data['gorsel'] ?? null;
$url     = ! empty( $data['buton_url'] ) ? $data['buton_url'] : '#gorusme';
$telefon = sr_option( 'telefon' );
?>
<section<?php echo mimar2_bolum( array(), $module ); // phpcs:ignore WordPress.Security.EscapeOutput ?>>
	<div class="sr-container">
		<div class="cagri" data-sr-scheme="dark" data-ortaya>
			<?php if ( ! empty( $gorsel['id'] ) ) : ?>
				<div data-parallax><?php echo mimar2_img( $gorsel, '100vw' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
			<?php endif; ?>
			<div class="cagri__ic">
				<div>
					<h2 class="baslik-1 max-w-[18ch]"><?php echo esc_html( $baslik ); ?></h2>
					<?php if ( ! empty( $data['metin'] ) ) : ?>
						<div class="sr-prose mt-5 max-w-lg text-base text-[rgb(242_237_229/0.82)]"><?php echo wp_kses_post( $data['metin'] ); ?></div>
					<?php endif; ?>
				</div>
				<div class="flex flex-wrap gap-3">
					<a class="sr-btn sr-btn--primary" href="<?php echo esc_url( $url ); ?>"<?php echo mimar2_gorusme_attr( $url ); // phpcs:ignore WordPress.Security.EscapeOutput ?>><?php echo esc_html( ! empty( $data['buton_metni'] ) ? $data['buton_metni'] : __( 'Görüşme iste', 'sr-mimarlik-2' ) ); ?> <?php echo mimar2_ok(); // phpcs:ignore WordPress.Security.EscapeOutput ?></a>
					<?php if ( $telefon ) : ?>
						<a class="sr-btn sr-btn--secondary border-[rgb(242_237_229/0.3)] bg-[rgb(20_18_16/0.6)] backdrop-blur-sm" href="<?php echo esc_url( 'tel:' . preg_replace( '/[^0-9+]/', '', $telefon ) ); ?>"><?php echo esc_html( $telefon ); ?></a>
					<?php endif; ?>
				</div>
			</div>
		</div>
	</div>
</section>
