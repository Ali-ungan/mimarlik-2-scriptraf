<?php
/**
 * Yazı detayı.
 *
 * @package ScriptRaf_Starter
 */

get_header();

while ( have_posts() ) :
	the_post();
	?>
	<article class="sr-section">
		<div class="sr-container max-w-3xl">
			<p class="text-sm text-[var(--sr-color-muted)]"><time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>"><?php echo esc_html( get_the_date() ); ?></time></p>
			<h1 class="mt-3 text-4xl font-semibold tracking-tight md:text-5xl"><?php the_title(); ?></h1>
			<?php if ( has_post_thumbnail() ) : ?>
				<figure class="mt-8 overflow-hidden rounded-[var(--sr-radius-lg)]">
					<?php the_post_thumbnail( 'large', array( 'class' => 'w-full h-auto' ) ); ?>
				</figure>
			<?php endif; ?>
			<div class="sr-prose mt-8"><?php the_content(); ?></div>
			<?php do_action( 'scriptraf/slot/single_after' ); ?>
		</div>
	</article>
	<?php
endwhile;

get_footer();
