<?php
/**
 * Sayfa (sabit anasayfa dahil): modüller varsa onlar, yoksa başlık + editör içeriği.
 *
 * @package Mimarl_k_2
 */

get_header();

while ( have_posts() ) :
	the_post();
	if ( sr_modules() ) :
		sr_render_modules();
	else :
		?>
		<article class="sayfa-basi pb-[var(--sr-section-y)]">
			<div class="sr-container max-w-4xl">
				<h1 class="baslik-1"><?php the_title(); ?></h1>
				<div class="sr-prose mt-8"><?php the_content(); ?></div>
			</div>
		</article>
		<?php
	endif;
endwhile;

get_footer();
