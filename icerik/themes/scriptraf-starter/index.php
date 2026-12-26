<?php
/**
 * Liste görünümleri için yedek şablon: blog, kategori, etiket, arşiv ve arama sonuçları.
 *
 * @package ScriptRaf_Starter
 */

get_header();

if ( is_search() ) {
	/* translators: %s: aranan kelime */
	$starter_title = sprintf( __( '"%s" için sonuçlar', 'scriptraf-starter' ), get_search_query() );
} elseif ( is_archive() ) {
	$starter_title = get_the_archive_title();
} else {
	$starter_title = get_the_title( (int) get_option( 'page_for_posts' ) );
}
?>
<section class="sr-section">
	<div class="sr-container">
		<h1 class="text-4xl font-semibold tracking-tight md:text-5xl"><?php echo esc_html( wp_strip_all_tags( $starter_title ) ); ?></h1>

		<?php if ( have_posts() ) : ?>
			<div class="mt-10 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
				<?php
				while ( have_posts() ) :
					the_post();
					sr_component( 'kart/yazi', array( 'id' => get_the_ID() ) );
				endwhile;
				?>
			</div>
			<?php sr_component( 'pagination' ); ?>
		<?php else : ?>
			<p class="mt-6 text-[var(--sr-color-muted)]"><?php esc_html_e( 'Burada henüz içerik yok.', 'scriptraf-starter' ); ?></p>
			<?php if ( is_search() ) : ?>
				<div class="mt-6 max-w-md"><?php get_search_form(); ?></div>
			<?php endif; ?>
		<?php endif; ?>
	</div>
</section>
<?php
get_footer();
