<?php
/**
 * Seçili projeler: esnek nişler. İlk proje uzun, yanında iki kısa, dördüncüsü geniş bir şerit (her dört projede tekrar).
 *
 * @var array $data   Alanlar.
 * @var array $module Modül kimliği ve adı.
 * @var int   $index  Sayfadaki sırası.
 *
 * @package Mimarl_k_2
 */

$projeler = mimar2_projeler( $data['projeler'] ?? array(), 4 );
if ( ! $projeler ) {
	return;
}
?>
<section<?php echo mimar2_bolum( array(), $module ); // phpcs:ignore WordPress.Security.EscapeOutput ?>>
	<div class="sr-container">
		<?php
		sr_component(
			'bolum-basi',
			array(
				'baslik' => $data['baslik'] ?? '',
				'url'    => $data['buton_url'] ?? '',
				'buton'  => $data['buton_metni'] ?? '',
			)
		);
		?>
		<div class="secki">
			<?php foreach ( $projeler as $i => $id ) : ?>
				<div data-ortaya style="--sira: <?php echo (int) ( $i % 4 ); ?>">
					<?php sr_component( 'kart/proje', array( 'id' => $id, 'sizes' => 3 === $i % 4 ? '100vw' : '(min-width: 768px) 58vw, 100vw' ) ); ?>
				</div>
			<?php endforeach; ?>
		</div>
	</div>
</section>
