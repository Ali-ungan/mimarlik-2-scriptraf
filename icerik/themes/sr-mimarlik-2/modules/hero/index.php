<?php
/**
 * Kubbe (giriş): üstü tek yay çizen büyük fotoğraf ya da video; kubbede sırayla yanan ışık delikleri.
 * Altta ana cümle ve proje türü seçimi: her seçenek görüşme formunu o türle açar (formun ilk adımı).
 * Masaüstünde seçim görselin içinde sağ altta, mobilde görselin altında. Görsel öncelikli yüklenir (LCP).
 *
 * @var array $data   Alanlar.
 * @var array $module Modül kimliği ve adı.
 * @var int   $index  Sayfadaki sırası.
 *
 * @package Mimarl_k_2
 */

$gorsel = $data['gorsel'] ?? null;
$baslik = $data['baslik'] ?? '';
if ( empty( $gorsel['id'] ) || ! $baslik ) {
	return;
}
$ilk        = 0 === (int) $index;
$secenekler = array_values( array_filter( wp_list_pluck( (array) ( $data['secenekler'] ?? array() ), 'metin' ) ) );
$form       = $secenekler && mimar2_gorusme_formu();
$soru       = ! empty( $data['soru'] ) ? $data['soru'] : __( 'Ne yaptırmak istiyorsunuz?', 'sr-mimarlik-2' );
ob_start();
if ( $form ) :
	?>
	<div class="secim">
		<p class="secim__soru"><?php echo esc_html( $soru ); ?></p>
		<ul class="haplar">
			<?php foreach ( $secenekler as $secenek ) : ?>
				<li><a class="secim-hap" href="#gorusme" data-gorusme data-tur="<?php echo esc_attr( $secenek ); ?>"><?php echo esc_html( $secenek ); ?></a></li>
			<?php endforeach; ?>
		</ul>
	</div>
	<?php
endif;
$secim = ob_get_clean();
?>
<section class="hero" id="<?php echo esc_attr( $module['id'] ); ?>">
	<div class="hero__kubbe kubbe">
		<?php echo mimar2_img( $gorsel, '100vw', '', $ilk ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		<?php for ( $i = 0; $i < 7; $i++ ) : ?>
			<span class="hero__goz" style="--i: <?php echo (int) $i; ?>; --a: <?php echo esc_attr( (string) ( 22.5 * ( $i + 1 ) ) ); ?>deg" aria-hidden="true"></span>
		<?php endfor; ?>
		<div class="hero__metin">
			<div>
				<<?php echo $ilk ? 'h1' : 'h2'; ?> class="hero__baslik"><?php echo nl2br( esc_html( $baslik ) ); ?></<?php echo $ilk ? 'h1' : 'h2'; ?>>
				<?php if ( ! empty( $data['metin'] ) ) : ?>
					<p class="hero__aciklama"><?php echo nl2br( esc_html( $data['metin'] ) ); ?></p>
				<?php endif; ?>
				<?php if ( ! empty( $data['buton_metni'] ) && ! empty( $data['buton_url'] ) ) : ?>
					<a class="sr-btn sr-btn--primary mt-7" href="<?php echo esc_url( $data['buton_url'] ); ?>"<?php echo mimar2_gorusme_attr( $data['buton_url'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?>><?php echo esc_html( $data['buton_metni'] ); ?> <?php echo mimar2_ok(); // phpcs:ignore WordPress.Security.EscapeOutput ?></a>
				<?php endif; ?>
			</div>
			<?php echo $secim; // phpcs:ignore WordPress.Security.EscapeOutput -- yukarıda escape edildi. ?>
		</div>
	</div>
	<?php if ( $secim ) : ?>
		<div class="hero__alt"><?php echo $secim; // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
	<?php endif; ?>
</section>
