<?php
/**
 * Blog yazısı: ortalı dar sütun. Kategori · tarih · okuma süresi hapları, başlık, özet, kubbeli kapak; metin,
 * etiketler, önceki/sonraki yazı ve altta üç diğer yazı (panelden seçilebilir; iç bağlantı).
 *
 * @package Mimarl_k_2
 */

get_header();

while ( have_posts() ) :
	the_post();
	$id          = get_the_ID();
	$kategoriler = get_the_category();
	$etiketler   = get_the_tags();
	$onceki      = get_previous_post();
	$sonraki     = get_next_post();
	// Alttaki liste: panelde seçilen yazılar; seçim yoksa panel sırasına göre üç diğer yazı.
	$secili       = array_values( array_diff( array_map( 'absint', (array) sr_field( 'diger_yazilar', $id, array() ) ), array( $id ) ) );
	$diger        = $secili ? $secili : get_posts(
		array(
			'numberposts'      => 3,
			'fields'           => 'ids',
			'post__not_in'     => array( $id ),
			'orderby'          => array( 'menu_order' => 'ASC', 'date' => 'DESC' ),
			'suppress_filters' => false,
		)
	);
	$diger_baslik = (string) sr_field( 'diger_baslik', $id, '' );
	$blog         = (int) get_option( 'page_for_posts' );
	?>
	<article>
		<header class="sayfa-basi text-center">
			<div class="sr-container">
				<?php mimar2_yol( 'mb-[clamp(1.25rem,2.5vw,2rem)] flex justify-center' ); ?>
				<p class="haplar justify-center">
					<?php foreach ( $kategoriler as $kat ) : ?>
						<a class="hap hap--dolu" href="<?php echo esc_url( get_category_link( $kat ) ); ?>"><?php echo esc_html( $kat->name ); ?></a>
					<?php endforeach; ?>
					<time class="hap" datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>"><?php echo esc_html( get_the_date( 'j F Y' ) ); ?></time>
					<span class="hap">
						<?php
						/* translators: %d: dakika */
						echo esc_html( sprintf( __( '%d dk okuma', 'sr-mimarlik-2' ), mimar2_okuma_suresi( $id ) ) );
						?>
					</span>
				</p>
				<h1 class="baslik-1 mx-auto mt-6 max-w-4xl"><?php the_title(); ?></h1>
				<?php if ( has_excerpt() ) : ?>
					<p class="giris-metni soluk mx-auto mt-6 max-w-2xl"><?php echo esc_html( get_the_excerpt() ); ?></p>
				<?php endif; ?>
			</div>
		</header>

		<?php if ( has_post_thumbnail() ) : ?>
			<div class="sr-container">
				<figure class="nis kubbe yazi-kapak">
					<?php echo mimar2_img( (int) get_post_thumbnail_id(), '(min-width: 1280px) 72rem, 100vw', '', true ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				</figure>
			</div>
		<?php endif; ?>

		<div class="sr-container py-[clamp(2.5rem,5vw,4.5rem)]">
			<div class="mx-auto max-w-[42rem]">
				<div class="sr-prose"><?php the_content(); ?></div>

				<?php if ( $etiketler ) : ?>
					<div class="mt-10 flex flex-wrap items-center gap-3">
						<p class="soluk text-sm"><?php esc_html_e( 'Etiketler', 'sr-mimarlik-2' ); ?></p>
						<div class="etiket-bulutu">
							<?php foreach ( $etiketler as $tag ) : ?>
								<a href="<?php echo esc_url( get_tag_link( $tag ) ); ?>" rel="tag"><?php echo esc_html( $tag->name ); ?></a>
							<?php endforeach; ?>
						</div>
					</div>
				<?php endif; ?>

				<?php do_action( 'scriptraf/slot/single_after' ); ?>

				<?php if ( $onceki || $sonraki ) : ?>
					<nav class="yazi-gecis mt-10" aria-label="<?php esc_attr_e( 'Önceki ve sonraki yazı', 'sr-mimarlik-2' ); ?>">
						<?php if ( $onceki ) : ?>
							<a href="<?php echo esc_url( get_permalink( $onceki ) ); ?>" rel="prev">
								<span class="soluk flex items-center gap-2 text-sm"><?php echo mimar2_ok( 'sol' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php esc_html_e( 'Önceki yazı', 'sr-mimarlik-2' ); ?></span>
								<span class="text-[1.0625rem]"><?php echo esc_html( get_the_title( $onceki ) ); ?></span>
							</a>
						<?php endif; ?>
						<?php if ( $sonraki ) : ?>
							<a class="text-right sm:col-start-2" href="<?php echo esc_url( get_permalink( $sonraki ) ); ?>" rel="next">
								<span class="soluk flex items-center justify-end gap-2 text-sm"><?php esc_html_e( 'Sonraki yazı', 'sr-mimarlik-2' ); ?> <?php echo mimar2_ok(); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
								<span class="text-[1.0625rem]"><?php echo esc_html( get_the_title( $sonraki ) ); ?></span>
							</a>
						<?php endif; ?>
					</nav>
				<?php endif; ?>
			</div>
		</div>
	</article>

	<?php if ( $diger ) : ?>
		<section class="sr-section oda" data-sr-scheme="light" aria-labelledby="diger-baslik">
			<div class="sr-container">
				<?php
				sr_component(
					'bolum-basi',
					array(
						'baslik' => '' !== $diger_baslik ? $diger_baslik : __( 'Diğer yazılar', 'sr-mimarlik-2' ),
						'id'     => 'diger-baslik',
						'url'    => $blog ? get_permalink( $blog ) : '',
						'buton'  => __( 'Tüm yazılar', 'sr-mimarlik-2' ),
					)
				);
				?>
				<div class="yazi-izgara">
					<?php foreach ( array_slice( $diger, 0, 3 ) as $yazi ) : ?>
						<?php sr_component( 'kart/yazi', array( 'id' => $yazi ) ); ?>
					<?php endforeach; ?>
				</div>
			</div>
		</section>
	<?php endif; ?>
	<?php
endwhile;

get_footer();
