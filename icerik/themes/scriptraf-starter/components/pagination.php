<?php
/**
 * Sayfalama (ana sorgu ya da verilen sorgu).
 *
 * @var WP_Query|null $query Özel sorgu; yoksa ana sorgu.
 *
 * @package ScriptRaf_Starter
 */

$links = paginate_links(
	array(
		'total'     => isset( $query ) ? (int) $query->max_num_pages : (int) $GLOBALS['wp_query']->max_num_pages,
		'current'   => max( 1, (int) get_query_var( 'paged' ), (int) get_query_var( 'page' ) ),
		'type'      => 'array',
		'prev_text' => __( 'Önceki', 'scriptraf-starter' ),
		'next_text' => __( 'Sonraki', 'scriptraf-starter' ),
	)
);
if ( ! $links ) {
	return;
}
?>
<nav class="pagination mt-12" aria-label="<?php esc_attr_e( 'Sayfalar', 'scriptraf-starter' ); ?>">
	<?php echo wp_kses_post( implode( '', $links ) ); ?>
</nav>
