<?php
/**
 * Alt kısım: içerik sonu slotu, koyu footer, görüşme penceresi (popup) ve floating yığını.
 *
 * @package Mimarl_k_2
 */

$footer_menu = mimar2_menu( 'alt_menu' );
$aciklama    = sr_option( 'footer_aciklama' );
$telefon     = sr_option( 'telefon' );
$eposta      = sr_option( 'eposta' );
$adres       = sr_option( 'adres' );
$sosyal      = array_filter( (array) sr_option( 'sosyal_medya', array() ), fn( $h ) => ! empty( $h['url'] ) );
$form        = mimar2_gorusme_formu();
?>
	<?php do_action( 'scriptraf/slot/after_content' ); ?>
</main>

<?php do_action( 'scriptraf/slot/footer_before' ); ?>

<footer class="site-footer" data-sr-scheme="dark">
	<div class="sr-container pt-[clamp(3rem,6vw,5.5rem)]">
		<div class="grid gap-8 lg:grid-cols-12 lg:items-end">
			<div class="lg:col-span-8">
				<?php if ( $eposta ) : ?>
					<p class="footer-baslik"><?php esc_html_e( 'Yeni bir proje için yazın', 'sr-mimarlik-2' ); ?></p>
					<a class="footer-buyuk" href="<?php echo esc_url( 'mailto:' . $eposta ); ?>"><?php echo esc_html( $eposta ); ?></a>
				<?php endif; ?>
			</div>
			<?php if ( $form || $telefon ) : ?>
				<div class="flex flex-wrap gap-3 lg:col-span-4 lg:justify-end">
					<?php if ( $form ) : ?>
						<a class="sr-btn sr-btn--primary" href="#gorusme" data-gorusme><?php esc_html_e( 'Görüşme iste', 'sr-mimarlik-2' ); ?> <?php echo mimar2_ok(); // phpcs:ignore WordPress.Security.EscapeOutput ?></a>
					<?php endif; ?>
					<?php if ( $telefon ) : ?>
						<a class="sr-btn sr-btn--secondary" href="<?php echo esc_url( 'tel:' . preg_replace( '/[^0-9+]/', '', $telefon ) ); ?>"><?php echo esc_html( $telefon ); ?></a>
					<?php endif; ?>
				</div>
			<?php endif; ?>
		</div>

		<div class="mt-[clamp(2.5rem,5vw,4.5rem)] grid gap-10 border-t border-[var(--sr-color-border)] py-[clamp(2.5rem,5vw,4rem)] sm:grid-cols-2 lg:grid-cols-12">
			<div class="sm:col-span-2 lg:col-span-5">
				<?php mimar2_logo( 'acik' ); ?>
				<?php if ( $aciklama ) : ?>
					<div class="sr-prose soluk mt-5 max-w-sm text-[0.9375rem]"><?php echo wp_kses_post( $aciklama ); ?></div>
				<?php endif; ?>
			</div>

			<?php if ( $footer_menu ) : ?>
				<nav class="lg:col-span-2" aria-label="<?php esc_attr_e( 'Footer menüsü', 'sr-mimarlik-2' ); ?>">
					<p class="footer-baslik"><?php esc_html_e( 'Menü', 'sr-mimarlik-2' ); ?></p>
					<ul class="grid gap-2">
						<?php foreach ( $footer_menu as $item ) : ?>
							<li><a class="footer-link" href="<?php echo esc_url( $item['url'] ); ?>"<?php echo mimar2_target( $item ); // phpcs:ignore WordPress.Security.EscapeOutput ?>><?php echo esc_html( $item['baslik'] ); ?></a></li>
						<?php endforeach; ?>
					</ul>
				</nav>
			<?php endif; ?>

			<?php if ( $adres ) : ?>
				<address class="not-italic lg:col-span-3">
					<p class="footer-baslik"><?php esc_html_e( 'Stüdyo', 'sr-mimarlik-2' ); ?></p>
					<p><?php echo nl2br( esc_html( $adres ) ); ?></p>
				</address>
			<?php endif; ?>

			<?php if ( $sosyal ) : ?>
				<div class="lg:col-span-2">
					<p class="footer-baslik"><?php esc_html_e( 'Takip', 'sr-mimarlik-2' ); ?></p>
					<?php mimar2_social_icons( $sosyal ); ?>
				</div>
			<?php endif; ?>
		</div>
	</div>

	<div class="border-t border-[var(--sr-color-border)]" data-alt-cubuk>
		<div class="sr-container flex flex-wrap items-center justify-between gap-4 py-5 text-[0.8125rem] text-[var(--sr-color-muted)]">
			<p>© <?php echo esc_html( wp_date( 'Y' ) . ' ' . get_bloginfo( 'name' ) ); ?></p>
			<div class="flex flex-wrap items-center gap-6">
				<?php do_action( 'scriptraf/slot/footer_bottom' ); ?>
				<a class="imza" href="https://scriptraf.com/" target="_blank" rel="noopener">
					<span><?php esc_html_e( 'Designed by', 'sr-mimarlik-2' ); ?></span>
					<svg viewBox="0 0 494.3 97.7" width="88" height="17" fill="currentColor" role="img" aria-label="ScriptRaf">
						<polygon class="imza__parca" points="56.5 .4 0 48.1 0 97.7 56.5 48.5 56.5 .4"/>
						<polygon class="imza__parca" points="113 .4 56.5 48.5 56.5 97.7 113 48.8 113 .4"/>
						<polygon class="imza__parca" points="169.5 .4 113 48.8 113 97.7 169.5 49.2 169.5 .4"/>
						<g class="imza__yazi">
							<path d="M214.4,70.5q-10.4,0-16.1-4.6t-5.7-12.9h11.5q0,4.7,2.6,6.5,2.7,1.8,8.1,1.8,8.5,0,8.5-5.7,0-2.6-1.9-3.8-1.8-1.2-7.1-2.2l-4-.7q-16.7-2.8-16.7-15.6,0-6.8,5.1-10.8,5.1-4,14.4-4,9.9,0,15.2,4.2,5.2,4.2,5.6,12h-11.2q-.2-3.6-2.5-5.3-2.2-1.7-6.9-1.7-7.6,0-7.6,5.1,0,2.5,1.8,3.8,1.9,1.4,6.6,2.3l4.2.7q9.1,1.6,13.1,5.2,4.1,3.6,4.1,10,0,7.6-5.6,11.7Q224.3,70.5,214.4,70.5Z"/>
							<path d="M255.5,70.2q-8.5,0-13.5-5.1t-5.1-13.7,5.1-13.8,13.5-5.1,12.1,3.9,5.5,10.5h-10.9q-.9-5.5-6.7-5.5-7.5,0-7.5,10,0,9.9,7.5,9.9,6.3,0,6.9-6.1h10.9q-.5,6.9-5.4,11Q263,70.3,255.5,70.2Z"/>
							<path d="M298.3,32.8q.3,0,2.4.1v9.9h-2.8q-9.6,0-9.6,9.8v16.8h-10.9v-36.1h10.7v6.7Q290.6,32.8,298.3,32.8Z"/>
							<path d="M316,69.4h-10.9v-36.1h10.9V69.4Z"/>
							<polygon points="316 14.6 305.1 23.9 305.1 33.3 316 24 316 14.6"/>
							<path d="M342.5,32.5q7.3,0,11.6,5.1t4.2,13.8-4.2,13.8-11.6,5-10.6-5.2v18.1h-10.9v-49.8h10.6v4.9Q335.3,32.5,342.5,32.5ZM339.5,61.5q3.6,0,5.7-2.7,2-2.7,2-7.7,0-9.9-7.7-9.9-7.7,0-7.7,10.2Q331.8,61.5,339.5,61.5Z"/>
							<path d="M382.3,33.3v8h-6.9v16.9q0,1.8.9,2.4t3.2.7h2.8v8.1q-1.9.3-5,.3-6.8,0-9.8-2.4-3-2.4-3-8v-18h-5.4v-8h5.4v-10.7h10.9v10.7S382.3,33.3,382.3,33.3Z"/>
							<path d="M431,57l.3,7q.1,3.4,1.4,5.4h-12.1q-1.2-2.1-1.2-5.4l-.2-5.6q-.2-4.2-1.9-5.7t-5.5-1.6h-9.6v18.3h-11.8V19.6h23.5q8.8,0,13.4,3.9,4.7,3.9,4.7,10.5,0,8.6-8.1,11.8,3.9,1.3,5.4,3.9Q430.8,52.3,431,57ZM402.2,29.1v13.1h10.4q3.4,0,5.3-1.7,1.9-1.7,1.9-4.9,0-6.5-7.4-6.5H402.2Z"/>
							<path d="M470.1,69.4h-10.9q-.9-1.6-.9-4-3.7,4.9-11.6,4.8-5.9,0-9.5-2.9t-3.6-8.1q0-10.1,14.1-11.3l5.7-.4q4.7-.5,4.6-3.6,0-3.6-5.5-3.7-3.3,0-4.7,1.1-1.4,1-1.6,3.7h-10.9q1-12.5,17.3-12.5,16.1,0,16.1,11.1v19.2Q468.7,67.3,470.1,69.4ZM450,62.9q3.7,0,5.9-1.9,2.1-1.9,2.2-5.8v-2.6q-1,1-3.7,1.4l-4.5.5q-5.2.5-5.2,4.3,0,1.9,1.4,3Q447.5,62.9,450,62.9Z"/>
							<path d="M494.3,27.7h-2.9q-4.3,0-4.3,3.9v1.7h7.1v8h-7.1v28.1h-10.9v-28.1h-5.4v-8h5.4v-2.1q0-5.4,3.2-8.6t9.8-3.3q2.4,0,5.1.3V27.7Z"/>
						</g>
					</svg>
				</a>
			</div>
		</div>
	</div>
</footer>

<?php if ( $form ) : ?>
	<dialog class="pencere" id="gorusme" aria-labelledby="gorusme-baslik" data-pencere>
		<div class="relative p-6 sm:p-10">
			<button type="button" class="pencere__kapat yuvarlak-dugme" data-pencere-kapat aria-label="<?php esc_attr_e( 'Kapat', 'sr-mimarlik-2' ); ?>">
				<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
			</button>
			<h2 class="baslik-2 max-w-md pr-12" id="gorusme-baslik"><?php esc_html_e( 'Projenizi anlatın, size dönelim.', 'sr-mimarlik-2' ); ?></h2>
			<p class="soluk mt-4 max-w-md text-[0.9375rem]"><?php esc_html_e( 'İlk görüşme ücretsizdir. Arsa, mekân ya da yalnızca bir fikir; hangi aşamada olursanız olun yazın.', 'sr-mimarlik-2' ); ?></p>
			<div class="mt-8"><?php echo $form; // phpcs:ignore WordPress.Security.EscapeOutput -- scriptraf-forms çıktısı. ?></div>
		</div>
	</dialog>
<?php endif; ?>

<div class="sr-floating"><?php do_action( 'scriptraf/slot/floating' ); ?></div>
<?php wp_footer(); ?>
</body>
</html>
