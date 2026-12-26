<?php
/**
 * Üst kısım: header, ana menü, header eylem slotu, mobil menü ve <main> başlangıcı.
 *
 * @package ScriptRaf_Starter
 */

$menu = starter_menu( 'ust_menu' );
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="sr-skip" href="#icerik"><?php esc_html_e( 'İçeriğe geç', 'scriptraf-starter' ); ?></a>

<header class="site-header" data-header>
	<div class="sr-container flex h-full items-center gap-3 lg:gap-6">
		<?php starter_logo( 'min-w-0 text-xl font-bold tracking-tight' ); ?>

		<?php if ( $menu ) : ?>
			<nav class="ml-auto hidden lg:block" aria-label="<?php esc_attr_e( 'Ana menü', 'scriptraf-starter' ); ?>">
				<ul class="flex items-center gap-1">
					<?php foreach ( $menu as $item ) : ?>
						<li class="nav-item">
							<a class="nav-link" href="<?php echo esc_url( $item['url'] ); ?>" <?php echo $item['aktif'] ? 'aria-current="page"' : ''; ?><?php echo starter_target( $item ); // phpcs:ignore WordPress.Security.EscapeOutput ?>><?php echo esc_html( $item['baslik'] ); ?></a>
							<?php if ( $item['alt'] ) : ?>
								<ul class="nav-sub">
									<?php foreach ( $item['alt'] as $sub ) : ?>
										<li><a class="nav-sub-link" href="<?php echo esc_url( $sub['url'] ); ?>" <?php echo $sub['aktif'] ? 'aria-current="page"' : ''; ?><?php echo starter_target( $sub ); // phpcs:ignore WordPress.Security.EscapeOutput ?>><?php echo esc_html( $sub['baslik'] ); ?></a></li>
									<?php endforeach; ?>
								</ul>
							<?php endif; ?>
						</li>
					<?php endforeach; ?>
				</ul>
			</nav>
		<?php endif; ?>

		<div class="site-header__actions ml-auto <?php echo $menu ? 'lg:ml-0' : ''; ?>">
			<?php do_action( 'scriptraf/slot/header_actions' ); ?>
			<?php if ( $menu ) : ?>
				<button type="button" class="sr-hdr-action lg:hidden" data-menu-toggle aria-expanded="false" aria-controls="mobil-menu" aria-label="<?php esc_attr_e( 'Menüyü aç', 'scriptraf-starter' ); ?>">
					<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
				</button>
			<?php endif; ?>
		</div>
	</div>
</header>

<?php if ( $menu ) : ?>
	<div class="mobile-menu" id="mobil-menu" data-menu hidden>
		<div class="sr-container flex items-center justify-between" style="height: var(--sr-header-h)">
			<?php starter_logo( 'text-xl font-bold tracking-tight' ); ?>
			<button type="button" class="sr-hdr-action" data-menu-close aria-label="<?php esc_attr_e( 'Menüyü kapat', 'scriptraf-starter' ); ?>">
				<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
			</button>
		</div>
		<nav class="sr-container" aria-label="<?php esc_attr_e( 'Mobil menü', 'scriptraf-starter' ); ?>">
			<ul class="grid gap-1 py-4">
				<?php foreach ( $menu as $item ) : ?>
					<li>
						<a class="mobile-link" href="<?php echo esc_url( $item['url'] ); ?>" <?php echo $item['aktif'] ? 'aria-current="page"' : ''; ?><?php echo starter_target( $item ); // phpcs:ignore WordPress.Security.EscapeOutput ?>><?php echo esc_html( $item['baslik'] ); ?></a>
						<?php if ( $item['alt'] ) : ?>
							<ul class="mb-2 grid gap-1 pl-4">
								<?php foreach ( $item['alt'] as $sub ) : ?>
									<li><a class="mobile-link mobile-link--sub" href="<?php echo esc_url( $sub['url'] ); ?>" <?php echo $sub['aktif'] ? 'aria-current="page"' : ''; ?><?php echo starter_target( $sub ); // phpcs:ignore WordPress.Security.EscapeOutput ?>><?php echo esc_html( $sub['baslik'] ); ?></a></li>
								<?php endforeach; ?>
							</ul>
						<?php endif; ?>
					</li>
				<?php endforeach; ?>
			</ul>
			<?php do_action( 'scriptraf/slot/mobile_menu_after' ); ?>
		</nav>
	</div>
<?php endif; ?>

<main id="icerik" tabindex="-1">
	<?php do_action( 'scriptraf/slot/before_content' ); ?>
