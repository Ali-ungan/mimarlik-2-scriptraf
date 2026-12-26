<?php
/**
 * Karşılama alanı: etiket, vurgulu başlık, açıklama, iki buton, isteğe bağlı görsel.
 *
 * @var array $data   Alanlar.
 * @var array $module Modül kimliği ve adı.
 * @var int   $index  Sayfadaki sırası.
 *
 * @package ScriptRaf_Starter
 */

$etiket             = $data['etiket'] ?? '';
$boyut              = $data['boyut'] ?? 'buyuk';
$baslik             = $data['baslik'] ?? '';
$aciklama           = $data['aciklama'] ?? '';
$gorsel             = $data['gorsel'] ?? null;
$buton_metni        = $data['buton_metni'] ?? '';
$buton_url          = $data['buton_url'] ?? '';
$ikinci_buton_metni = $data['ikinci_buton_metni'] ?? '';
$ikinci_buton_url   = $data['ikinci_buton_url'] ?? '';

if ( '' === $baslik ) {
	return;
}
$baslik_etiketi = 0 === $index ? 'h1' : 'h2'; // Sayfanın ilk modülüyse başlık h1 olur.
?>
<section class="hero hero--<?php echo esc_attr( 'kucuk' === $boyut ? 'kucuk' : 'buyuk' ); ?>" id="<?php echo esc_attr( $module['id'] ); ?>">
	<div class="sr-container grid items-center gap-10 <?php echo $gorsel ? 'lg:grid-cols-2' : ''; ?>">
		<div class="<?php echo $gorsel ? '' : 'max-w-3xl'; ?>">
			<?php if ( $etiket ) : ?>
				<p class="sr-badge"><?php echo esc_html( $etiket ); ?></p>
			<?php endif; ?>
			<<?php echo esc_html( $baslik_etiketi ); ?> class="hero__title"><?php echo wp_kses_post( sr_highlight( $baslik, 'text-[var(--sr-color-accent)]' ) ); ?></<?php echo esc_html( $baslik_etiketi ); ?>>
			<?php if ( $aciklama ) : ?>
				<p class="mt-5 max-w-xl text-lg text-[var(--sr-color-muted)]"><?php echo nl2br( esc_html( $aciklama ) ); ?></p>
			<?php endif; ?>
			<?php if ( ( $buton_metni && $buton_url ) || ( $ikinci_buton_metni && $ikinci_buton_url ) ) : ?>
				<div class="mt-8 flex flex-wrap gap-3">
					<?php if ( $buton_metni && $buton_url ) : ?>
						<a class="sr-btn sr-btn--primary" href="<?php echo esc_url( $buton_url ); ?>"><?php echo esc_html( $buton_metni ); ?></a>
					<?php endif; ?>
					<?php if ( $ikinci_buton_metni && $ikinci_buton_url ) : ?>
						<a class="sr-btn sr-btn--secondary" href="<?php echo esc_url( $ikinci_buton_url ); ?>"><?php echo esc_html( $ikinci_buton_metni ); ?></a>
					<?php endif; ?>
				</div>
			<?php endif; ?>
		</div>
		<?php if ( $gorsel ) : ?>
			<?php echo sr_img( $gorsel, 720, 540, 'aspect-[4/3] w-full rounded-[var(--sr-radius-lg)] object-cover', '', '(min-width: 1024px) 50vw, 100vw' ); // phpcs:ignore WordPress.Security.EscapeOutput -- sr_img escape eder. ?>
		<?php endif; ?>
	</div>
</section>
