<?php
/**
 * Proje listesi (Projeler sayfası): süzgeç + iki sütun proje kartı + sayfalama.
 *
 * @var array $data   Alanlar.
 * @var array $module Modül kimliği ve adı.
 *
 * @package Mimarl_k_2
 */

$durum = mimar2_secili_durum();
$query = new WP_Query(
	array(
		'post_type'      => 'proje',
		'post_status'    => 'publish',
		'posts_per_page' => max( 2, (int) ( $data['adet'] ?? 12 ) ),
		'paged'          => mimar2_sayfa(),
		'orderby'        => array( 'menu_order' => 'ASC', 'date' => 'DESC' ),
		'meta_query'     => $durum ? array( array( 'key' => '_sr_durum', 'value' => $durum ) ) : array(), // phpcs:ignore WordPress.DB.SlowDBQuery
	)
);
?>
<section class="pb-[var(--sr-section-y)]" id="<?php echo esc_attr( $module['id'] ); ?>">
	<div class="sr-container">
		<?php sr_component( 'proje-listesi', array( 'query' => $query, 'terim' => 0 ) ); ?>
	</div>
</section>
<?php
wp_reset_postdata();
