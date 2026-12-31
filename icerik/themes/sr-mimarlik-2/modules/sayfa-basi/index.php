<?php
/**
 * Sayfa başı: içerik yolu, büyük ince başlık, sağda kısa açıklama; isteğe bağlı geniş fotoğraf, üstü sığ kubbe.
 *
 * @var array $data   Alanlar.
 * @var array $module Modül kimliği ve adı.
 * @var int   $index  Sayfadaki sırası.
 *
 * @package Mimarl_k_2
 */

$baslik = ! empty( $data['baslik'] ) ? $data['baslik'] : get_the_title();
$gorsel = $data['gorsel'] ?? null;
?>
<section class="sayfa-basi" id="<?php echo esc_attr( $module['id'] ); ?>">
	<div class="sr-container">
		<?php mimar2_yol( 'mb-[clamp(1.25rem,2.5vw,2rem)]' ); ?>
		<div class="grid gap-6 lg:grid-cols-12 lg:items-end lg:gap-12">
			<h1 class="baslik-dev lg:col-span-8"><?php echo esc_html( $baslik ); ?></h1>
			<?php if ( ! empty( $data['aciklama'] ) ) : ?>
				<div class="sr-prose giris-metni soluk lg:col-span-4"><?php echo wp_kses_post( $data['aciklama'] ); ?></div>
			<?php endif; ?>
		</div>
	</div>
	<?php if ( ! empty( $gorsel['id'] ) ) : ?>
		<div class="px-[clamp(0.5rem,1.25vw,1.25rem)]">
			<div class="nis kubbe sayfa-basi__gorsel" data-parallax>
				<?php echo mimar2_img( $gorsel, '100vw', '', 0 === (int) $index ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			</div>
		</div>
	<?php endif; ?>
</section>
