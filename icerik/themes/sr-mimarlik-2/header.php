<?php
/**
 * Üst kısım: ortada hap biçimli header (aşağı kaydırınca gizlenir), ana menü, görüşme düğmesi, mobil menü ve <main> başlangıcı.
 *
 * @package Mimarl_k_2
 */

$menu        = mimar2_menu( 'ust_menu' );
$buton_metni = sr_option( 'header_buton_metni' );
$buton_url   = sr_option( 'header_buton_url' );
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="theme-color" content="#141210">
	<script>document.documentElement.classList.add('js');</script>
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="sr-skip" href="#icerik"><?php esc_html_e( 'İçeriğe geç', 'sr-mimarlik-2' ); ?></a>

<header class="site-header" data-header>
	<div class="sr-container">
		<div class="site-header__hap">
			<?php mimar2_logo( 'acik' ); ?>

			<?php if ( $menu ) : ?>
				<nav class="nav-ana" aria-label="<?php esc_attr_e( 'Ana menü', 'sr-mimarlik-2' ); ?>">
					<ul class="flex items-center gap-0.5">
						<?php foreach ( $menu as $item ) : ?>
							<li class="nav-item">
								<a class="nav-link" href="<?php echo esc_url( $item['url'] ); ?>" <?php echo $item['aktif'] ? 'aria-current="page"' : ''; ?><?php echo mimar2_target( $item ); // phpcs:ignore WordPress.Security.EscapeOutput ?>><?php echo esc_html( $item['baslik'] ); ?></a>
								<?php if ( $item['alt'] ) : ?>
									<ul class="nav-sub">
										<?php foreach ( $item['alt'] as $sub ) : ?>
											<li><a class="nav-sub-link" href="<?php echo esc_url( $sub['url'] ); ?>" <?php echo $sub['aktif'] ? 'aria-current="page"' : ''; ?><?php echo mimar2_target( $sub ); // phpcs:ignore WordPress.Security.EscapeOutput ?>><?php echo esc_html( $sub['baslik'] ); ?></a></li>
										<?php endforeach; ?>
									</ul>
								<?php endif; ?>
							</li>
						<?php endforeach; ?>
					</ul>
				</nav>
			<?php endif; ?>

			<div class="site-header__eylem">
				<?php do_action( 'scriptraf/slot/header_actions' ); ?>
				<?php if ( $buton_metni && $buton_url ) : ?>
					<a class="sr-btn sr-btn--primary sr-btn--sm hidden sm:inline-flex" href="<?php echo esc_url( $buton_url ); ?>"<?php echo mimar2_gorusme_attr( $buton_url ); // phpcs:ignore WordPress.Security.EscapeOutput ?>><?php echo esc_html( $buton_metni ); ?></a>
				<?php endif; ?>
				<?php if ( $menu ) : ?>
					<button type="button" class="sr-hdr-action lg:hidden" data-menu-toggle aria-expanded="false" aria-controls="mobil-menu" aria-label="<?php esc_attr_e( 'Menüyü aç', 'sr-mimarlik-2' ); ?>">
						<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" aria-hidden="true"><path d="M4 9h16M4 15h10"/></svg>
					</button>
				<?php endif; ?>
			</div>
		</div>
	</div>
</header>

<?php if ( $menu ) : ?>
	<div class="mobile-menu" id="mobil-menu" data-menu hidden>
		<div class="sr-container">
			<div class="mobile-menu__head">
				<?php mimar2_logo( 'acik' ); ?>
				<button type="button" class="yuvarlak-dugme" data-menu-close aria-label="<?php esc_attr_e( 'Menüyü kapat', 'sr-mimarlik-2' ); ?>">
					<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
				</button>
			</div>
		</div>
		<nav class="sr-container flex-1 py-10" aria-label="<?php esc_attr_e( 'Mobil menü', 'sr-mimarlik-2' ); ?>">
			<ul>
				<?php foreach ( $menu as $i => $item ) : ?>
					<li>
						<a class="mobile-link" style="--sira: <?php echo (int) $i; ?>" href="<?php echo esc_url( $item['url'] ); ?>" <?php echo $item['aktif'] ? 'aria-current="page"' : ''; ?><?php echo mimar2_target( $item ); // phpcs:ignore WordPress.Security.EscapeOutput ?>><?php echo esc_html( $item['baslik'] ); ?></a>
						<?php if ( $item['alt'] ) : ?>
							<ul class="mb-3 pl-1">
								<?php foreach ( $item['alt'] as $sub ) : ?>
									<li><a class="mobile-link mobile-link--sub" href="<?php echo esc_url( $sub['url'] ); ?>" <?php echo $sub['aktif'] ? 'aria-current="page"' : ''; ?><?php echo mimar2_target( $sub ); // phpcs:ignore WordPress.Security.EscapeOutput ?>><?php echo esc_html( $sub['baslik'] ); ?></a></li>
								<?php endforeach; ?>
							</ul>
						<?php endif; ?>
					</li>
				<?php endforeach; ?>
			</ul>
		</nav>
		<div class="sr-container grid gap-4 pb-8">
			<?php if ( $buton_metni && $buton_url ) : ?>
				<a class="sr-btn sr-btn--primary w-full" href="<?php echo esc_url( $buton_url ); ?>"<?php echo mimar2_gorusme_attr( $buton_url ); // phpcs:ignore WordPress.Security.EscapeOutput ?>><?php echo esc_html( $buton_metni ); ?></a>
			<?php endif; ?>
			<?php if ( sr_option( 'telefon' ) ) : ?>
				<a class="sr-btn sr-btn--secondary w-full" href="<?php echo esc_url( 'tel:' . preg_replace( '/[^0-9+]/', '', (string) sr_option( 'telefon' ) ) ); ?>"><?php echo esc_html( sr_option( 'telefon' ) ); ?></a>
			<?php endif; ?>
			<?php do_action( 'scriptraf/slot/mobile_menu_after' ); ?>
		</div>
	</div>
<?php endif; ?>

<main id="icerik" tabindex="-1">
	<?php do_action( 'scriptraf/slot/before_content' ); ?>
