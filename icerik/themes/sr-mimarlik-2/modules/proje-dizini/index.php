<?php
/**
 * Proje dizini: projeler panel sırasıyla sabit sütunlu satırlarda (ad, tür, konum, yıl). Masaüstünde fareyle satırın
 * üstüne gelince imlecin yanında projenin kemerli fotoğrafı görünür; telefonda her satırın solunda küçük fotoğraf.
 *
 * @var array $data   Alanlar.
 * @var array $module Modül kimliği ve adı.
 * @var int   $index  Sayfadaki sırası.
 *
 * @package Mimarl_k_2
 */

$projeler = get_posts(
	array(
		'post_type'   => 'proje',
		'numberposts' => max( 3, min( 30, (int) ( $data['adet'] ?? 8 ) ) ),
		'fields'      => 'ids',
		'orderby'     => array( 'menu_order' => 'ASC', 'date' => 'DESC' ),
	)
);
if ( ! $projeler ) {
	return;
}
?>
<section<?php echo mimar2_bolum( $data, $module ); // phpcs:ignore WordPress.Security.EscapeOutput ?>>
	<div class="sr-container">
		<?php
		sr_component(
			'bolum-basi',
			array(
				'baslik' => ! empty( $data['baslik'] ) ? $data['baslik'] : __( 'Bütün işler', 'sr-mimarlik-2' ),
				'url'    => $data['buton_url'] ?? '',
				'buton'  => $data['buton_metni'] ?? '',
			)
		);
		?>
		<div class="dizin" data-dizin>
			<div class="dizin-baslik" aria-hidden="true">
				<span>
					<?php
					/* translators: %d: proje sayısı */
					echo esc_html( sprintf( __( '%d proje', 'sr-mimarlik-2' ), count( $projeler ) ) );
					?>
				</span>
				<span><?php esc_html_e( 'Tür', 'sr-mimarlik-2' ); ?></span>
				<span><?php esc_html_e( 'Konum', 'sr-mimarlik-2' ); ?></span>
				<span><?php esc_html_e( 'Yıl', 'sr-mimarlik-2' ); ?></span>
			</div>
			<ul>
				<?php foreach ( $projeler as $id ) : ?>
					<?php
					$kunye = mimar2_kunye( $id );
					$kapak = mimar2_kapak( $id );
					?>
					<li>
						<a class="dizin-satir" href="<?php echo esc_url( get_permalink( $id ) ); ?>" data-satir>
							<span class="dizin-satir__kucuk"><?php echo mimar2_img( $kapak, '4.5rem' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
							<span>
								<span class="dizin-satir__ad"><?php echo esc_html( get_the_title( $id ) ); ?></span>
								<span class="dizin-satir__alt"><?php echo esc_html( implode( ' · ', array_filter( array( $kunye['tur'], $kunye['konum'], $kunye['yil'] ) ) ) ); ?></span>
							</span>
							<span class="dizin-satir__sutun"><?php echo esc_html( $kunye['tur'] ); ?></span>
							<span class="dizin-satir__sutun"><?php echo esc_html( $kunye['konum'] ); ?></span>
							<span class="dizin-satir__sutun"><?php echo esc_html( $kunye['yil'] ); ?></span>
							<span class="dizin-satir__ok" aria-hidden="true"><?php echo mimar2_ok(); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
						</a>
					</li>
				<?php endforeach; ?>
			</ul>
			<div class="dizin-onizleme nis kemer hidden lg:block" data-onizleme aria-hidden="true">
				<?php foreach ( $projeler as $id ) : ?>
					<?php echo mimar2_img( mimar2_kapak( $id ), '19rem' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				<?php endforeach; ?>
			</div>
		</div>
	</div>
</section>
