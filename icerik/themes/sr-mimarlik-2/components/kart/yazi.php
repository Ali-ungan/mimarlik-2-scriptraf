<?php
/**
 * Yazı kartı. dikey: ızgaralar ve diğer yazılar; one: blog listesinin başındaki büyük yazı (kubbe görsel).
 *
 * @var int    $id    Yazı.
 * @var string $duzen 'dikey' ya da 'one'.
 * @var string $tag   Başlık etiketi.
 *
 * @package Mimarl_k_2
 */

$id       = isset( $id ) ? (int) $id : get_the_ID();
$one      = 'one' === ( $duzen ?? 'dikey' );
$tag      = in_array( $tag ?? '', array( 'h2', 'h3' ), true ) ? $tag : 'h3';
$kategori = get_the_category( $id );
?>
<article class="yazi-kart<?php echo $one ? ' yazi-kart--one' : ''; ?>">
	<?php if ( has_post_thumbnail( $id ) ) : ?>
		<div class="nis<?php echo $one ? ' kubbe' : ''; ?>">
			<?php echo mimar2_img( (int) get_post_thumbnail_id( $id ), $one ? '(min-width: 1024px) 58vw, 100vw' : '(min-width: 768px) 33vw, 100vw', '', $one ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		</div>
	<?php endif; ?>
	<div>
		<p class="haplar">
			<?php if ( $kategori ) : ?>
				<span class="hap hap--dolu"><?php echo esc_html( $kategori[0]->name ); ?></span>
			<?php endif; ?>
			<time class="hap" datetime="<?php echo esc_attr( get_the_date( 'c', $id ) ); ?>"><?php echo esc_html( get_the_date( 'j F Y', $id ) ); ?></time>
		</p>
		<<?php echo esc_html( $tag ); ?> class="<?php echo $one ? 'baslik-1 text-[clamp(1.875rem,3.6vw,3.25rem)]' : 'baslik-3 text-[1.3125rem]'; ?> mt-4"><a class="kart-link" href="<?php echo esc_url( get_permalink( $id ) ); ?>"><?php echo esc_html( get_the_title( $id ) ); ?></a></<?php echo esc_html( $tag ); ?>>
		<p class="soluk mt-3 <?php echo $one ? 'giris-metni max-w-md' : 'text-[0.9375rem]'; ?>"><?php echo esc_html( wp_strip_all_tags( get_the_excerpt( $id ) ) ); ?></p>
		<?php if ( $one ) : ?>
			<p class="ok-link mt-6" aria-hidden="true"><?php esc_html_e( 'Yazıyı okuyun', 'sr-mimarlik-2' ); ?> <?php echo mimar2_ok(); // phpcs:ignore WordPress.Security.EscapeOutput ?></p>
		<?php endif; ?>
	</div>
</article>
