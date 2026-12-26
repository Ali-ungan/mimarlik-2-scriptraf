<?php
/**
 * İletişim: solda stüdyo bilgileri (Site Ayarları › İletişim), sağda form.
 *
 * @var array $data   Alanlar.
 * @var array $module Modül kimliği ve adı.
 *
 * @package Mimarl_k_2
 */

$telefon = sr_option( 'telefon' );
$eposta  = sr_option( 'eposta' );
$adres   = sr_option( 'adres' );
$sosyal  = array_filter( (array) sr_option( 'sosyal_medya', array() ), fn( $h ) => ! empty( $h['url'] ) );
$form_id = absint( $data['form'] ?? 0 );
$form    = $form_id && shortcode_exists( 'sr_form' ) ? do_shortcode( '[sr_form id="' . $form_id . '"]' ) : '';
$bloklar = array_filter(
	array(
		__( 'Adres', 'sr-mimarlik-2' )            => $adres ? nl2br( esc_html( $adres ) ) . ( ! empty( $data['harita_url'] ) ? '<br><a class="ok-link mt-3" href="' . esc_url( $data['harita_url'] ) . '" target="_blank" rel="noopener">' . esc_html__( 'Haritada aç', 'sr-mimarlik-2' ) . '</a>' : '' ) : '',
		__( 'Telefon', 'sr-mimarlik-2' )          => $telefon ? '<a class="footer-link" href="' . esc_url( 'tel:' . preg_replace( '/[^0-9+]/', '', $telefon ) ) . '">' . esc_html( $telefon ) . '</a>' : '',
		__( 'E-posta', 'sr-mimarlik-2' )          => $eposta ? '<a class="footer-link" href="' . esc_url( 'mailto:' . $eposta ) . '">' . esc_html( $eposta ) . '</a>' : '',
		__( 'Çalışma saatleri', 'sr-mimarlik-2' ) => ! empty( $data['calisma_saatleri'] ) ? nl2br( esc_html( $data['calisma_saatleri'] ) ) : '',
	)
);
if ( ! $bloklar && ! $form ) {
	return;
}
?>
<section class="pb-[var(--sr-section-y)]" id="<?php echo esc_attr( $module['id'] ); ?>">
	<div class="sr-container grid gap-4 lg:grid-cols-12">
		<address class="sr-card grid content-start gap-7 p-6 not-italic sm:grid-cols-2 sm:p-8 lg:col-span-4 lg:grid-cols-1">
			<?php foreach ( $bloklar as $ad => $html ) : ?>
				<div>
					<p class="soluk mb-1.5 text-sm"><?php echo esc_html( $ad ); ?></p>
					<p class="text-[1.0625rem]"><?php echo wp_kses_post( $html ); ?></p>
				</div>
			<?php endforeach; ?>
			<?php if ( $sosyal ) : ?>
				<div>
					<p class="soluk mb-2 text-sm"><?php esc_html_e( 'Takip', 'sr-mimarlik-2' ); ?></p>
					<?php mimar2_social_icons( $sosyal ); ?>
				</div>
			<?php endif; ?>
		</address>
		<?php if ( $form ) : ?>
			<div class="sr-card p-6 sm:p-10 lg:col-span-8">
				<?php if ( ! empty( $data['baslik'] ) ) : ?>
					<h2 class="baslik-2 mb-8"><?php echo esc_html( $data['baslik'] ); ?></h2>
				<?php endif; ?>
				<?php echo $form; // phpcs:ignore WordPress.Security.EscapeOutput -- scriptraf-forms çıktısı. ?>
			</div>
		<?php endif; ?>
	</div>
</section>
