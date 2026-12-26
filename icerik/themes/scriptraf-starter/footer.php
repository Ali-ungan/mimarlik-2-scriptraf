<?php
/**
 * Alt kısım: içerik sonu slotu, footer, alt satır ve floating yığını.
 *
 * @package ScriptRaf_Starter
 */

$footer_menu = starter_menu( 'alt_menu' );
$aciklama    = sr_option( 'footer_aciklama' );
$telefon     = sr_option( 'telefon' );
$eposta      = sr_option( 'eposta' );
$adres       = sr_option( 'adres' );
$sosyal      = sr_option( 'sosyal_medya', array() );
?>
	<?php do_action( 'scriptraf/slot/after_content' ); ?>
</main>

<?php do_action( 'scriptraf/slot/footer_before' ); ?>

<footer class="site-footer" data-sr-scheme="dark">
	<div class="sr-container grid gap-10 py-16 md:grid-cols-[1.4fr_1fr_1fr]">
		<div>
			<?php starter_logo( 'text-2xl font-bold tracking-tight', 'logo_acik' ); ?>
			<?php if ( $aciklama ) : ?>
				<p class="mt-4 max-w-sm text-[var(--sr-color-muted)]"><?php echo nl2br( esc_html( $aciklama ) ); ?></p>
			<?php endif; ?>
		</div>

		<?php if ( $footer_menu ) : ?>
			<nav aria-label="<?php esc_attr_e( 'Footer menüsü', 'scriptraf-starter' ); ?>">
				<ul class="grid gap-2">
					<?php foreach ( $footer_menu as $item ) : ?>
						<li><a class="footer-link" href="<?php echo esc_url( $item['url'] ); ?>"<?php echo starter_target( $item ); // phpcs:ignore WordPress.Security.EscapeOutput ?>><?php echo esc_html( $item['baslik'] ); ?></a></li>
					<?php endforeach; ?>
				</ul>
			</nav>
		<?php endif; ?>

		<?php if ( $telefon || $eposta || $adres || $sosyal ) : ?>
			<address class="grid content-start gap-2 not-italic">
				<?php if ( $telefon ) : ?>
					<a class="footer-link" href="<?php echo esc_url( 'tel:' . preg_replace( '/[^0-9+]/', '', $telefon ) ); ?>"><?php echo esc_html( $telefon ); ?></a>
				<?php endif; ?>
				<?php if ( $eposta ) : ?>
					<a class="footer-link" href="<?php echo esc_url( 'mailto:' . $eposta ); ?>"><?php echo esc_html( $eposta ); ?></a>
				<?php endif; ?>
				<?php if ( $adres ) : ?>
					<span class="text-[var(--sr-color-muted)]"><?php echo nl2br( esc_html( $adres ) ); ?></span>
				<?php endif; ?>
				<?php if ( $sosyal ) : ?>
					<ul class="mt-2 flex flex-wrap gap-3">
						<?php foreach ( $sosyal as $hesap ) : ?>
							<?php
							if ( empty( $hesap['url'] ) ) {
								continue;
							}
							?>
							<li><a class="footer-link" href="<?php echo esc_url( $hesap['url'] ); ?>" target="_blank" rel="noopener"><?php echo esc_html( starter_social_label( $hesap['url'] ) ); ?></a></li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
			</address>
		<?php endif; ?>
	</div>

	<div class="border-t border-[var(--sr-color-border)]">
		<div class="sr-container flex flex-wrap items-center justify-between gap-4 py-6 text-sm text-[var(--sr-color-muted)]">
			<p>© <?php echo esc_html( wp_date( 'Y' ) . ' ' . get_bloginfo( 'name' ) ); ?></p>
			<div class="flex flex-wrap items-center gap-4"><?php do_action( 'scriptraf/slot/footer_bottom' ); ?></div>
		</div>
	</div>
</footer>

<div class="sr-floating"><?php do_action( 'scriptraf/slot/floating' ); ?></div>
<?php wp_footer(); ?>
</body>
</html>
