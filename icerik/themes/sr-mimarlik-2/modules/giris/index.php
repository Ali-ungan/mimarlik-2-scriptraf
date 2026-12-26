<?php
/**
 * Stüdyo tanıtımı: solda büyük cümle ve metin, sağda kemerli portre fotoğraf.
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
$gorsel = $data['gorsel'] ?? null;
?>
<section<?php echo mimar2_bolum( $data, $module ); // phpcs:ignore WordPress.Security.EscapeOutput ?>>
	<div class="sr-container grid gap-10 lg:grid-cols-12 lg:items-center lg:gap-12">
		<div class="<?php echo ! empty( $gorsel['id'] ) ? 'lg:col-span-7' : 'lg:col-span-10'; ?>" data-ortaya>
			<h2 class="baslik-1 max-w-[22ch]"><?php echo esc_html( $baslik ); ?></h2>
			<?php if ( ! empty( $data['metin'] ) ) : ?>
				<div class="sr-prose soluk mt-7 max-w-xl text-base"><?php echo wp_kses_post( $data['metin'] ); ?></div>
			<?php endif; ?>
			<?php if ( ! empty( $data['buton_metni'] ) && ! empty( $data['buton_url'] ) ) : ?>
				<a class="ok-link mt-8" href="<?php echo esc_url( $data['buton_url'] ); ?>"<?php echo mimar2_gorusme_attr( $data['buton_url'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?>><?php echo esc_html( $data['buton_metni'] ); ?> <?php echo mimar2_ok(); // phpcs:ignore WordPress.Security.EscapeOutput ?></a>
			<?php endif; ?>
		</div>
		<?php if ( ! empty( $gorsel['id'] ) ) : ?>
			<div class="nis kemer aspect-[4/5] w-full max-w-md justify-self-center lg:col-span-5 lg:justify-self-end" style="--kemer-oran: 1.25" data-parallax data-ortaya>
				<?php echo mimar2_img( $gorsel, '(min-width: 1024px) 28rem, 100vw' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			</div>
		<?php endif; ?>
	</div>
</section>
