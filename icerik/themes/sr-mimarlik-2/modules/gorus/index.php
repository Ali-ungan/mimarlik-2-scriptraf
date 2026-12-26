<?php
/**
 * İşveren görüşleri: büyük bir alıntı ve yanında yuvarlak fotoğraflı kişi düğmeleri. Düğmeye basınca alıntı değişir
 * (sekme; ok tuşlarıyla da gezilir). JS yoksa bütün alıntılar alt alta görünür.
 *
 * @var array $data   Alanlar.
 * @var array $module Modül kimliği ve adı.
 * @var int   $index  Sayfadaki sırası.
 *
 * @package Mimarl_k_2
 */

$gorusler = array_values( array_filter( $data['gorusler'] ?? array(), fn( $g ) => ! empty( $g['alinti'] ) ) );
if ( ! $gorusler ) {
	return;
}
$kimlik = $module['id'];
$tek    = 1 === count( $gorusler );
?>
<section<?php echo mimar2_bolum( $data, $module ); // phpcs:ignore WordPress.Security.EscapeOutput ?>>
	<div class="sr-container">
		<div class="gorusler<?php echo $tek ? ' gorusler--tek' : ''; ?>" data-gorusler>
			<?php if ( ! empty( $data['baslik'] ) ) : ?>
				<h2 class="gorusler__baslik soluk text-[0.9375rem]"><?php echo esc_html( $data['baslik'] ); ?></h2>
			<?php endif; ?>
			<div class="gorusler__sahne">
				<?php foreach ( $gorusler as $i => $gorus ) : ?>
					<figure class="gorusler__alinti<?php echo 0 === $i ? ' is-etkin' : ''; ?>" id="<?php echo esc_attr( $kimlik . '-' . $i ); ?>"<?php echo $tek ? '' : ' role="tabpanel" aria-labelledby="' . esc_attr( $kimlik . '-k' . $i ) . '"'; ?>>
						<blockquote class="baslik-2 font-extralight"><p>“<?php echo nl2br( esc_html( $gorus['alinti'] ) ); ?>”</p></blockquote>
						<?php if ( ! empty( $gorus['kisi'] ) ) : ?>
							<figcaption class="soluk mt-6 text-[0.9375rem]"><?php echo esc_html( implode( ' · ', array_filter( array( $gorus['kisi'], $gorus['unvan'] ?? '' ) ) ) ); ?></figcaption>
						<?php endif; ?>
					</figure>
				<?php endforeach; ?>
			</div>
			<?php if ( ! $tek ) : ?>
				<div class="gorusler__kisiler" role="tablist" aria-label="<?php esc_attr_e( 'Görüşler', 'sr-mimarlik-2' ); ?>">
					<?php foreach ( $gorusler as $i => $gorus ) : ?>
						<button type="button" class="kisi-hap" role="tab" id="<?php echo esc_attr( $kimlik . '-k' . $i ); ?>" aria-controls="<?php echo esc_attr( $kimlik . '-' . $i ); ?>" aria-selected="<?php echo 0 === $i ? 'true' : 'false'; ?>"<?php echo 0 === $i ? '' : ' tabindex="-1"'; ?>>
							<span class="kisi-hap__goz"><?php echo ! empty( $gorus['gorsel']['id'] ) ? mimar2_img( $gorus['gorsel'], '3rem' ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
							<span class="grid text-left">
								<span><?php echo esc_html( ! empty( $gorus['kisi'] ) ? $gorus['kisi'] : $gorus['unvan'] ?? '' ); ?></span>
								<?php if ( ! empty( $gorus['kisi'] ) && ! empty( $gorus['unvan'] ) ) : ?>
									<span class="soluk text-[0.8125rem]"><?php echo esc_html( $gorus['unvan'] ); ?></span>
								<?php endif; ?>
							</span>
						</button>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</div>
	</div>
</section>
