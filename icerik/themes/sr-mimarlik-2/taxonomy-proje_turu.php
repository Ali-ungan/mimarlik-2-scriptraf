<?php
/**
 * Proje türü arşivi (/projeler/konut/): Projeler sayfasının başlığı, türün açıklaması ve aynı süzgeçli liste.
 * Her tür ayrı, dizinlenen bir sayfadır.
 *
 * @package Mimarl_k_2
 */

get_header();
$terim = get_queried_object();
?>
<section class="sayfa-basi">
	<div class="sr-container">
		<?php mimar2_yol( 'mb-[clamp(1.25rem,2.5vw,2rem)]' ); ?>
		<div class="grid gap-6 lg:grid-cols-12 lg:items-end lg:gap-12">
			<h1 class="baslik-dev lg:col-span-8"><?php single_term_title(); ?></h1>
			<?php if ( term_description() ) : ?>
				<div class="sr-prose giris-metni soluk lg:col-span-4"><?php echo wp_kses_post( term_description() ); ?></div>
			<?php endif; ?>
		</div>
	</div>
</section>
<section class="pb-[var(--sr-section-y)]">
	<div class="sr-container">
		<?php sr_component( 'proje-listesi', array( 'query' => $GLOBALS['wp_query'], 'terim' => (int) $terim->term_id ) ); ?>
	</div>
</section>
<?php
get_footer();
