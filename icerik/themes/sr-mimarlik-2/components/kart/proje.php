<?php
/**
 * Proje kartı: yuvarlak nişte fotoğraf; ad, tür · konum · yıl fotoğrafın üstünde. Kartın yüksekliğini kapsayıcı verir
 * (seçki ızgarası, liste ızgarası, önceki/sonraki proje).
 *
 * @var int    $id    Proje.
 * @var string $sizes Görsel sizes özniteliği.
 * @var string $tag   Başlık etiketi.
 * @var string $ust   Başlığın üstündeki küçük yazı (ör. "Sonraki proje").
 *
 * @package Mimarl_k_2
 */

$id    = isset( $id ) ? (int) $id : get_the_ID();
$sizes = $sizes ?? '(min-width: 768px) 50vw, 100vw';
$tag   = in_array( $tag ?? '', array( 'h2', 'h3', 'p' ), true ) ? $tag : 'h3';
$kunye = mimar2_kunye( $id );
$meta  = array_filter( array( $kunye['tur'], $kunye['konum'], $kunye['yil'] ) );
?>
<a class="proje-kart" href="<?php echo esc_url( get_permalink( $id ) ); ?>">
	<div class="nis">
		<?php echo mimar2_img( mimar2_kapak( $id ), $sizes ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
	</div>
	<div class="proje-kart__alt">
		<div>
			<?php if ( ! empty( $ust ) ) : ?>
				<p class="proje-kart__meta mb-1"><?php echo esc_html( $ust ); ?></p>
			<?php endif; ?>
			<<?php echo esc_html( $tag ); ?> class="proje-kart__baslik"><?php echo esc_html( get_the_title( $id ) ); ?></<?php echo esc_html( $tag ); ?>>
			<?php if ( $meta ) : ?>
				<p class="proje-kart__meta"><?php echo esc_html( implode( ' · ', $meta ) ); ?></p>
			<?php endif; ?>
		</div>
		<span class="proje-kart__ok" aria-hidden="true"><?php echo mimar2_ok(); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
	</div>
</a>
