<?php
/**
 * Bölüm başlığı: solda başlık, sağda kısa açıklama ya da bağlantı.
 *
 * @var string $baslik   Başlık (h2).
 * @var string $aciklama Sağdaki kısa metin.
 * @var string $url      Bağlantı adresi.
 * @var string $buton    Bağlantı metni.
 * @var string $id       Başlığın kimliği (aria-labelledby için).
 *
 * @package Mimarl_k_2
 */

$baslik   = (string) ( $baslik ?? '' );
$aciklama = (string) ( $aciklama ?? '' );
$url      = (string) ( $url ?? '' );
$buton    = (string) ( $buton ?? '' );
if ( '' === $baslik ) {
	return;
}
?>
<div class="bolum-basi">
	<h2 class="baslik-2 max-w-[22ch]"<?php echo ! empty( $id ) ? ' id="' . esc_attr( $id ) . '"' : ''; ?>><?php echo esc_html( $baslik ); ?></h2>
	<?php if ( '' !== $aciklama ) : ?>
		<div class="sr-prose soluk max-w-sm text-base"><?php echo wp_kses_post( $aciklama ); ?></div>
	<?php endif; ?>
	<?php if ( '' !== $url && '' !== $buton ) : ?>
		<a class="ok-link" href="<?php echo esc_url( $url ); ?>"<?php echo mimar2_gorusme_attr( $url ); // phpcs:ignore WordPress.Security.EscapeOutput ?>><?php echo esc_html( $buton ); ?> <?php echo mimar2_ok(); // phpcs:ignore WordPress.Security.EscapeOutput ?></a>
	<?php endif; ?>
</div>
