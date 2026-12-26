<?php
/**
 * Sayfalama (ana sorgu ya da verilen sorgu): ?sayfa=2 / ?page=2 (bkz. mimar2_sayfa_param()).
 *
 * @var WP_Query|null $query Özel sorgu; yoksa ana sorgu.
 *
 * @package Mimarl_k_2
 */

$param = mimar2_sayfa_param();
$links = paginate_links(
	array(
		// Adres ?sayfa=2 (İngilizcede ?page=2); 1. sayfa parametresiz. Süzgeç gibi diğer parametreler korunur.
		'base'      => trailingslashit( strtok( get_pagenum_link( 1, false ), '?' ) ) . '%_%',
		'format'    => '?' . $param . '=%#%',
		'total'     => isset( $query ) ? (int) $query->max_num_pages : (int) $GLOBALS['wp_query']->max_num_pages,
		'current'   => mimar2_sayfa(),
		'type'      => 'array',
		'prev_text' => __( 'Önceki', 'sr-mimarlik-2' ),
		'next_text' => __( 'Sonraki', 'sr-mimarlik-2' ),
	)
);
if ( ! $links ) {
	return;
}
?>
<nav class="pagination mt-10" aria-label="<?php esc_attr_e( 'Sayfalar', 'sr-mimarlik-2' ); ?>">
	<?php echo wp_kses_post( implode( '', $links ) ); ?>
</nav>
