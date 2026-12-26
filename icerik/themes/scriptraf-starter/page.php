<?php
/**
 * Sayfa (sabit anasayfa dahil): modüller varsa onlar, yoksa başlık + editör içeriği.
 *
 * @package ScriptRaf_Starter
 */

get_header();

while ( have_posts() ) :
	the_post();
	if ( sr_modules() ) :
		sr_render_modules();
	else :
		?>
		<article class="sr-section">
			<div class="sr-container max-w-3xl">
				<h1 class="text-4xl font-semibold tracking-tight md:text-5xl"><?php the_title(); ?></h1>
				<div class="sr-prose mt-8"><?php the_content(); ?></div>
			</div>
		</article>
		<?php
	endif;
endwhile;

get_footer();
