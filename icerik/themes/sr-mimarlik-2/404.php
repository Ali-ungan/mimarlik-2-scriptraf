<?php
/**
 * Sayfa bulunamadı: büyük 404, kısa açıklama, Projeler ve anasayfa bağlantıları.
 *
 * @package Mimarl_k_2
 */

get_header();
$metin  = sr_option( 'hata_metni' );
$sayfa  = mimar2_projeler_sayfasi();
?>
<section class="sayfa-basi pb-[var(--sr-section-y)]">
	<div class="sr-container grid gap-10 lg:grid-cols-12 lg:items-end">
		<div class="lg:col-span-8">
			<p class="hap">404</p>
			<h1 class="baslik-dev mt-6"><?php esc_html_e( 'Aradığınız sayfa burada değil.', 'sr-mimarlik-2' ); ?></h1>
		</div>
		<div class="lg:col-span-4">
			<p class="soluk"><?php echo esc_html( $metin ? $metin : __( 'Sayfa taşınmış ya da kaldırılmış olabilir.', 'sr-mimarlik-2' ) ); ?></p>
			<div class="mt-8 flex flex-wrap gap-x-8 gap-y-4">
				<?php if ( $sayfa ) : ?>
					<a class="ok-link" href="<?php echo esc_url( get_permalink( $sayfa ) ); ?>"><?php esc_html_e( 'Projeler', 'sr-mimarlik-2' ); ?> <?php echo mimar2_ok(); // phpcs:ignore WordPress.Security.EscapeOutput ?></a>
				<?php endif; ?>
				<a class="ok-link" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Anasayfa', 'sr-mimarlik-2' ); ?> <?php echo mimar2_ok(); // phpcs:ignore WordPress.Security.EscapeOutput ?></a>
			</div>
		</div>
	</div>
</section>
<?php
get_footer();
