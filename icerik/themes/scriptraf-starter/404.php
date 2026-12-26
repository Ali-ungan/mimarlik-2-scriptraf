<?php
/**
 * Sayfa bulunamadı.
 *
 * @package ScriptRaf_Starter
 */

get_header();
$metin = sr_option( 'hata_metni' );
?>
<section class="sr-section">
	<div class="sr-container max-w-2xl text-center">
		<p class="text-sm font-semibold text-[var(--sr-color-muted)]">404</p>
		<h1 class="mt-3 text-4xl font-semibold tracking-tight md:text-5xl"><?php esc_html_e( 'Aradığınız sayfa bulunamadı', 'scriptraf-starter' ); ?></h1>
		<p class="mt-4 text-[var(--sr-color-muted)]"><?php echo esc_html( $metin ? $metin : __( 'Sayfa taşınmış ya da kaldırılmış olabilir.', 'scriptraf-starter' ) ); ?></p>
		<a class="sr-btn sr-btn--primary mt-8" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Anasayfaya dön', 'scriptraf-starter' ); ?></a>
	</div>
</section>
<?php
get_footer();
