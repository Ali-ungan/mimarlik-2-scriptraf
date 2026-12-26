<?php
/**
 * Hizmet panelleri: yan yana fotoğraflı dikey paneller. Masaüstünde ilk panel açık; üstüne gelinen (ya da klavyeyle
 * odaklanılan) panel genişler, metni ve "Ayrıntılar" bağlantısı görünür. Telefonda alt alta kartlar.
 *
 * @var array $data   Alanlar.
 * @var array $module Modül kimliği ve adı.
 * @var int   $index  Sayfadaki sırası.
 *
 * @package Mimarl_k_2
 */

$hizmetler = array_values( array_filter( $data['hizmetler'] ?? array(), fn( $h ) => ! empty( $h['baslik'] ) ) );
if ( ! $hizmetler ) {
	return;
}
?>
<section<?php echo mimar2_bolum( $data, $module, '', 'acik' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>>
	<div class="sr-container">
		<?php
		sr_component(
			'bolum-basi',
			array(
				'baslik' => $data['baslik'] ?? '',
				'url'    => $data['buton_url'] ?? '',
				'buton'  => $data['buton_metni'] ?? '',
			)
		);
		?>
		<ul class="hizmet-seridi" style="--adet: <?php echo (int) count( $hizmetler ); ?>">
			<?php foreach ( $hizmetler as $i => $hizmet ) : ?>
				<?php
				$url = ! empty( $hizmet['sayfa'] ) ? get_permalink( (int) $hizmet['sayfa'] ) : '';
				$tag = $url ? 'a' : 'div';
				?>
				<li class="hizmet-kart">
					<?php /* Belirme efekti iç kutuda: li'de olsaydı .js [data-ortaya] geçişi genişlik geçişini ezerdi. */ ?>
					<<?php echo esc_html( $tag ); ?> class="hizmet-kart__ic" data-sr-scheme="dark" data-ortaya style="--sira: <?php echo (int) $i; ?>"<?php echo $url ? ' href="' . esc_url( $url ) . '"' : ''; ?>>
						<?php if ( ! empty( $hizmet['gorsel']['id'] ) ) : ?>
							<?php echo mimar2_img( $hizmet['gorsel'], '(min-width: 1024px) 50vw, (min-width: 640px) 50vw, 100vw' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
						<?php endif; ?>
						<span class="hizmet-kart__dikey" aria-hidden="true"><?php echo esc_html( $hizmet['baslik'] ); ?></span>
						<span class="hizmet-kart__metin">
							<h3 class="hizmet-kart__baslik"><?php echo esc_html( $hizmet['baslik'] ); ?></h3>
							<span class="hizmet-kart__ayrinti">
								<?php if ( ! empty( $hizmet['metin'] ) ) : ?>
									<span class="block max-w-sm text-[0.9375rem] text-[rgb(242_237_229/0.85)]"><?php echo esc_html( $hizmet['metin'] ); ?></span>
								<?php endif; ?>
								<?php if ( $url ) : ?>
									<span class="ok-link mt-5"><?php esc_html_e( 'Ayrıntılar', 'sr-mimarlik-2' ); ?> <?php echo mimar2_ok(); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
								<?php endif; ?>
							</span>
						</span>
					</<?php echo esc_html( $tag ); ?>>
				</li>
			<?php endforeach; ?>
		</ul>
	</div>
</section>
