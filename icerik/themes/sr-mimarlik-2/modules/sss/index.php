<?php
/**
 * Sık sorulanlar: solda başlık, sağda yuvarlak satırlar; cevap yumuşakça açılır (JS yoksa <details> kendisi açar).
 *
 * @var array $data   Alanlar.
 * @var array $module Modül kimliği ve adı.
 * @var int   $index  Sayfadaki sırası.
 *
 * @package Mimarl_k_2
 */

$sorular = array_filter( $data['sorular'] ?? array(), fn( $s ) => ! empty( $s['soru'] ) && ! empty( $s['cevap'] ) );
if ( ! $sorular ) {
	return;
}
?>
<section<?php echo mimar2_bolum( $data, $module, '', 'acik' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>>
	<div class="sr-container grid gap-8 lg:grid-cols-12 lg:gap-12">
		<?php if ( ! empty( $data['baslik'] ) ) : ?>
			<h2 class="baslik-2 lg:col-span-4"><?php echo esc_html( $data['baslik'] ); ?></h2>
		<?php endif; ?>
		<div class="<?php echo ! empty( $data['baslik'] ) ? 'lg:col-span-8' : 'lg:col-span-12'; ?>">
			<?php foreach ( $sorular as $soru ) : ?>
				<details class="soru">
					<summary>
						<?php echo esc_html( $soru['soru'] ); ?>
						<span class="soru__isaret" aria-hidden="true"><svg width="14" height="14" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"><path d="M10 3v14M3 10h14"/></svg></span>
					</summary>
					<div class="soru__cevap"><div class="sr-prose"><?php echo wp_kses_post( $soru['cevap'] ); ?></div></div>
				</details>
			<?php endforeach; ?>
		</div>
	</div>
</section>
