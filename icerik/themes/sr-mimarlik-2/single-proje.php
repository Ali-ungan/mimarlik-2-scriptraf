<?php
/**
 * Proje detayı: başlık ve haplar, altında kubbe kapak; solda anlatı, sağda yapışık künye; yatay kaydırılan galeri
 * (ışık kutulu), altta "Diğer projeler" (sıradaki üç proje) ve Tümünü gör bağlantısı.
 *
 * @package Mimarl_k_2
 */

get_header();

while ( have_posts() ) :
	the_post();
	$id     = get_the_ID();
	$kunye  = mimar2_kunye( $id );
	$turler = get_the_terms( $id, 'proje_turu' );
	$durum  = (string) sr_field( 'durum', $id );
	$galeri = array_filter( (array) sr_field( 'galeri', $id, array() ), fn( $g ) => ! empty( $g['id'] ) );
	$satir  = array_filter(
		array(
			__( 'Tür', 'sr-mimarlik-2' )     => $turler && ! is_wp_error( $turler ) ? implode( ', ', array_map( fn( $t ) => '<a class="kunye-link" href="' . esc_url( get_term_link( $t ) ) . '">' . esc_html( $t->name ) . '</a>', $turler ) ) : '',
			__( 'Konum', 'sr-mimarlik-2' )   => esc_html( $kunye['konum'] ),
			__( 'Yıl', 'sr-mimarlik-2' )     => esc_html( $kunye['yil'] ),
			__( 'Alan', 'sr-mimarlik-2' )    => esc_html( $kunye['alan'] ),
			__( 'Durum', 'sr-mimarlik-2' )   => esc_html( mimar2_durumlar()[ $durum ] ?? '' ),
			__( 'İşveren', 'sr-mimarlik-2' ) => esc_html( (string) sr_field( 'isveren', $id ) ),
			__( 'Kapsam', 'sr-mimarlik-2' )  => esc_html( (string) sr_field( 'kapsam', $id ) ),
		)
	);

	// Diğer projeler: listedeki sırayla bu projeden sonraki üç proje (sona gelince baştan).
	$sira  = get_posts( array( 'post_type' => 'proje', 'numberposts' => -1, 'fields' => 'ids', 'orderby' => array( 'menu_order' => 'ASC', 'date' => 'DESC' ) ) );
	$konum = (int) array_search( $id, $sira, true );
	$diger = array_slice( array_merge( array_slice( $sira, $konum + 1 ), array_slice( $sira, 0, $konum ) ), 0, 3 );
	$liste = mimar2_projeler_sayfasi();
	?>
	<article>
		<header class="sayfa-basi">
			<div class="sr-container">
				<?php mimar2_yol( 'mb-[clamp(1.5rem,3vw,2.5rem)]' ); ?>
				<div class="grid gap-6 lg:grid-cols-12 lg:items-end">
					<h1 class="baslik-dev lg:col-span-8"><?php the_title(); ?></h1>
					<?php if ( $kunye['tur'] || $kunye['konum'] || $kunye['yil'] ) : ?>
						<p class="haplar lg:col-span-4 lg:justify-end">
							<?php foreach ( array_filter( array( $kunye['tur'], $kunye['konum'], $kunye['yil'] ) ) as $bilgi ) : ?>
								<span class="hap hap--dolu"><?php echo esc_html( $bilgi ); ?></span>
							<?php endforeach; ?>
						</p>
					<?php endif; ?>
				</div>
			</div>
		</header>

		<?php if ( has_post_thumbnail() ) : ?>
			<div class="sr-container">
				<figure class="nis kubbe proje-kapak">
					<?php echo mimar2_img( (int) get_post_thumbnail_id(), '(min-width: 1440px) 88rem, 100vw', '', true ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				</figure>
			</div>
		<?php endif; ?>

		<div class="sr-section" id="proje-bilgi">
			<div class="sr-container">
				<div class="grid gap-10 lg:grid-cols-12 lg:gap-12">
					<div class="<?php echo $satir ? 'lg:col-span-7' : 'lg:col-span-12'; ?>">
						<?php if ( has_excerpt() ) : ?>
							<p class="baslik-2 max-w-[24ch] font-extralight"><?php echo esc_html( get_the_excerpt() ); ?></p>
						<?php endif; ?>
						<div class="sr-prose soluk mt-10 max-w-[40rem]"><?php the_content(); ?></div>
						<?php if ( mimar2_gorusme_formu() ) : ?>
							<a class="sr-btn sr-btn--primary mt-10" href="#gorusme" data-gorusme><?php esc_html_e( 'Benzer bir proje için görüşelim', 'sr-mimarlik-2' ); ?> <?php echo mimar2_ok(); // phpcs:ignore WordPress.Security.EscapeOutput ?></a>
						<?php endif; ?>
					</div>
					<?php if ( $satir ) : ?>
						<aside class="self-start lg:sticky lg:top-[calc(var(--ust-bosluk)+var(--sr-header-h)+1.5rem)] lg:col-span-4 lg:col-start-9" aria-label="<?php esc_attr_e( 'Proje künyesi', 'sr-mimarlik-2' ); ?>">
							<p class="soluk mb-3 px-6 text-[0.9375rem]"><?php esc_html_e( 'Künye', 'sr-mimarlik-2' ); ?></p>
							<dl class="kunye">
								<?php foreach ( $satir as $ad => $deger ) : ?>
									<div><dt><?php echo esc_html( $ad ); ?></dt><dd><?php echo wp_kses_post( $deger ); ?></dd></div>
								<?php endforeach; ?>
							</dl>
						</aside>
					<?php endif; ?>
				</div>
			</div>
		</div>

		<?php if ( $galeri ) : ?>
			<section class="pb-[var(--sr-section-y)]" aria-labelledby="galeri-baslik" data-kaydir>
				<div class="sr-container">
					<div class="bolum-basi">
						<h2 class="baslik-2" id="galeri-baslik"><?php esc_html_e( 'Fotoğraflar', 'sr-mimarlik-2' ); ?></h2>
						<div class="flex items-center gap-4">
							<p class="hap">
								<?php
								/* translators: %d: fotoğraf sayısı */
								echo esc_html( sprintf( __( '%d fotoğraf', 'sr-mimarlik-2' ), count( $galeri ) ) );
								?>
							</p>
							<div class="hidden gap-2 sm:flex">
								<button type="button" class="yuvarlak-dugme" data-kaydir-onceki aria-label="<?php esc_attr_e( 'Önceki fotoğraflar', 'sr-mimarlik-2' ); ?>"><?php echo mimar2_ok( 'sol' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
								<button type="button" class="yuvarlak-dugme" data-kaydir-sonraki aria-label="<?php esc_attr_e( 'Sonraki fotoğraflar', 'sr-mimarlik-2' ); ?>"><?php echo mimar2_ok(); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
							</div>
						</div>
					</div>
					<div class="galeri-serit" data-kaydir-liste>
						<?php foreach ( array_values( $galeri ) as $i => $gorsel ) : ?>
							<?php $boyut = wp_get_attachment_image_src( (int) $gorsel['id'], 'full' ); ?>
							<button type="button" class="galeri__oge nis" style="--oran: <?php echo $boyut && $boyut[2] ? esc_attr( $boyut[1] . ' / ' . $boyut[2] ) : '4 / 3'; ?>" data-galeri-oge data-buyuk="<?php echo esc_url( $gorsel['url'] ); ?>" aria-label="<?php echo esc_attr( sprintf( /* translators: %d: fotoğraf numarası */ __( '%d. fotoğrafı büyüt', 'sr-mimarlik-2' ), $i + 1 ) ); ?>">
								<?php echo mimar2_img( $gorsel, '(min-width: 1024px) 50vw, 85vw' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
							</button>
						<?php endforeach; ?>
					</div>
				</div>
			</section>
			<dialog class="isik-kutusu" data-isik-kutusu aria-label="<?php esc_attr_e( 'Fotoğraf', 'sr-mimarlik-2' ); ?>">
				<div class="flex items-center justify-between px-[var(--sr-gutter)] py-3">
					<p class="hap" data-kutu-sayac></p>
					<div class="flex gap-2">
						<button type="button" class="yuvarlak-dugme" data-kutu-onceki aria-label="<?php esc_attr_e( 'Önceki fotoğraf', 'sr-mimarlik-2' ); ?>"><?php echo mimar2_ok( 'sol' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
						<button type="button" class="yuvarlak-dugme" data-kutu-sonraki aria-label="<?php esc_attr_e( 'Sonraki fotoğraf', 'sr-mimarlik-2' ); ?>"><?php echo mimar2_ok(); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
						<button type="button" class="yuvarlak-dugme" data-kutu-kapat aria-label="<?php esc_attr_e( 'Kapat', 'sr-mimarlik-2' ); ?>"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg></button>
					</div>
				</div>
				<img src="data:image/gif;base64,R0lGODlhAQABAAAAACH5BAEKAAEALAAAAAABAAEAAAICTAEAOw==" alt="">
			</dialog>
		<?php endif; ?>

		<?php do_action( 'scriptraf/slot/single_after' ); ?>
	</article>

	<?php if ( $diger ) : ?>
		<section class="sr-section oda" data-sr-scheme="light" aria-labelledby="diger-projeler">
			<div class="sr-container">
				<?php
				sr_component(
					'bolum-basi',
					array(
						'baslik' => __( 'Diğer projelerimiz', 'sr-mimarlik-2' ),
						'id'     => 'diger-projeler',
						'url'    => $liste ? get_permalink( $liste ) : get_post_type_archive_link( 'proje' ),
						'buton'  => __( 'Tümünü gör', 'sr-mimarlik-2' ),
					)
				);
				?>
				<div class="proje-uclu">
					<?php foreach ( $diger as $komsu ) : ?>
						<?php sr_component( 'kart/proje', array( 'id' => $komsu, 'sizes' => '(min-width: 768px) 33vw, 100vw' ) ); ?>
					<?php endforeach; ?>
				</div>
			</div>
		</section>
	<?php endif; ?>
	<?php
endwhile;

get_footer();
