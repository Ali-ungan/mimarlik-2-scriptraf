<?php
/**
 * Blogdan seçki: son üç yazı (isteğe bağlı tek kategoriden), yuvarlak nişli kartlar.
 *
 * @var array $data   Alanlar.
 * @var array $module Modül kimliği ve adı.
 * @var int   $index  Sayfadaki sırası.
 *
 * @package Mimarl_k_2
 */

$kategori = absint( $data['kategori'] ?? 0 );
$yazilar  = get_posts(
	array(
		'numberposts'      => 3,
		'fields'           => 'ids',
		'cat'              => $kategori,
		'suppress_filters' => false,
	)
);
if ( ! $yazilar ) {
	return;
}
$blog = (int) get_option( 'page_for_posts' );
$url  = $kategori ? get_category_link( $kategori ) : ( $blog ? get_permalink( $blog ) : '' );
?>
<section<?php echo mimar2_bolum( $data, $module, '', 'acik' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>>
	<div class="sr-container">
		<?php
		sr_component(
			'bolum-basi',
			array(
				'baslik' => $data['baslik'] ?? '',
				'url'    => $url,
				'buton'  => ! empty( $data['buton_metni'] ) ? $data['buton_metni'] : __( 'Tüm yazılar', 'sr-mimarlik-2' ),
			)
		);
		?>
		<div class="yazi-izgara">
			<?php foreach ( $yazilar as $i => $id ) : ?>
				<div data-ortaya style="--sira: <?php echo (int) $i; ?>"><?php sr_component( 'kart/yazi', array( 'id' => $id ) ); ?></div>
			<?php endforeach; ?>
		</div>
	</div>
</section>
