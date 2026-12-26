<?php
/**
 * Başlangıç ekranı: karşılama alanı, site içeriği ve destek kutuları.
 *
 * @package ScriptRaf_Admin
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action(
	'admin_init',
	function () {
		remove_action( 'welcome_panel', 'wp_welcome_panel' );
		add_action( 'welcome_panel', 'sra_welcome' );
	}
);

// Çekirdek karşılama alanını yalnız sitenin kurucusuna açar; burada her yönetici ilk girişte görür, isterse kapatır.
add_action(
	'load-index.php',
	function () {
		if ( ! metadata_exists( 'user', get_current_user_id(), 'show_welcome_panel' ) ) {
			update_user_meta( get_current_user_id(), 'show_welcome_panel', 1 );
		}
	}
);

add_action(
	'wp_dashboard_setup',
	function () {
		remove_meta_box( 'dashboard_primary', 'dashboard', 'side' );      // Haberler.
		remove_meta_box( 'dashboard_quick_press', 'dashboard', 'side' );  // Hızlı taslak.
		remove_meta_box( 'dashboard_right_now', 'dashboard', 'normal' );  // Bir bakışta ("Site içeriği" yerini alır).
		remove_meta_box( 'dashboard_site_health', 'dashboard', 'normal' ); // Teknik; Araçlar › Site sağlığı'nda duruyor.
		remove_meta_box( 'dashboard_activity', 'dashboard', 'normal' );    // Yorum yok, yazı az: çoğu zaman boş kalır.

		wp_add_dashboard_widget( 'scriptraf_content', __( 'Site içeriği', 'scriptraf-admin' ), 'sra_content_widget', null, null, 'normal', 'high' );
		wp_add_dashboard_widget( 'scriptraf_support', __( 'Destek ve hesap', 'scriptraf-admin' ), 'sra_support_widget', null, null, 'side', 'high' );
	}
);

/**
 * Panelde yönetilen, kullanıcının düzenleyebildiği içerik türleri.
 *
 * @return WP_Post_Type[]
 */
function sra_content_types() {
	$types = get_post_types( array( 'show_ui' => true, 'show_in_menu' => true ), 'objects' );
	unset( $types['attachment'] );
	return array_filter(
		$types,
		function ( $type ) {
			return current_user_can( $type->cap->edit_posts );
		}
	);
}

/**
 * Karşılama alanı ("Ekran ayarları"ndan kapatılabilir).
 */
function sra_welcome() {
	$settings = menu_page_url( 'srb-genel', false );
	?>
	<div class="sra-welcome">
		<div class="sra-welcome__text">
			<h2><?php echo esc_html( sprintf( /* translators: %s: kullanıcı adı */ __( 'Merhaba, %s', 'scriptraf-admin' ), wp_get_current_user()->display_name ) ); ?></h2>
			<p><?php echo esc_html( sprintf( /* translators: %s: site adı */ __( '%s sitesini buradan yönetirsiniz.', 'scriptraf-admin' ), get_bloginfo( 'name' ) ) ); ?></p>
			<p class="sra-welcome__actions">
				<a class="button button-hero sra-welcome__main" href="<?php echo esc_url( home_url( '/' ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Siteyi görüntüle', 'scriptraf-admin' ); ?></a>
				<a class="button button-hero" href="<?php echo esc_url( admin_url( 'edit.php?post_type=page' ) ); ?>"><?php esc_html_e( 'Sayfaları düzenle', 'scriptraf-admin' ); ?></a>
				<?php if ( $settings ) : ?>
					<a class="button button-hero" href="<?php echo esc_url( $settings ); ?>"><?php esc_html_e( 'Site ayarları', 'scriptraf-admin' ); ?></a>
				<?php endif; ?>
				<?php if ( sra_kilavuz_konular() ) : ?>
					<a class="button button-hero" href="<?php echo esc_url( menu_page_url( 'sr-kilavuz', false ) ); ?>"><?php esc_html_e( 'Kullanım kılavuzu', 'scriptraf-admin' ); ?></a>
				<?php endif; ?>
			</p>
		</div>
		<?php echo sra_svg( 'simge' ); // phpcs:ignore WordPress.Security.EscapeOutput -- eklentinin kendi SVG'si. ?>
	</div>
	<?php
}

/**
 * İçerik türleri, yayındaki ve taslak sayıları, ekleme bağlantısı.
 */
function sra_content_widget() {
	?>
	<ul class="sra-list">
		<?php foreach ( sra_content_types() as $type ) : ?>
			<?php
			$count = wp_count_posts( $type->name );
			$draft = (int) ( $count->draft ?? 0 );
			$text  = sprintf( /* translators: %s: sayı */ __( '%s yayında', 'scriptraf-admin' ), number_format_i18n( (int) ( $count->publish ?? 0 ) ) );
			if ( $draft ) {
				$text .= ' · ' . sprintf( /* translators: %s: sayı */ __( '%s taslak', 'scriptraf-admin' ), number_format_i18n( $draft ) );
			}
			?>
			<li>
				<a class="sra-list__name" href="<?php echo esc_url( admin_url( 'edit.php?post_type=' . $type->name ) ); ?>"><?php echo esc_html( $type->labels->name ); ?></a>
				<span class="sra-list__meta"><?php echo esc_html( $text ); ?></span>
				<?php if ( current_user_can( $type->cap->create_posts ) ) : ?>
					<a class="button button-small" href="<?php echo esc_url( admin_url( 'post-new.php?post_type=' . $type->name ) ); ?>"><?php echo esc_html( $type->labels->add_new_item ); ?></a>
				<?php endif; ?>
			</li>
		<?php endforeach; ?>
	</ul>
	<?php
}

/**
 * ScriptRaf hesabı ve destek bilgileri.
 */
function sra_support_widget() {
	?>
	<div class="sra-support">
		<?php echo sra_svg( 'logo' ); // phpcs:ignore WordPress.Security.EscapeOutput -- eklentinin kendi SVG'si. ?>
		<p><?php esc_html_e( 'Lisanslarınız, indirmeleriniz ve siparişleriniz ScriptRaf hesabınızdadır. Takıldığınız yerde bize yazın.', 'scriptraf-admin' ); ?></p>
		<p class="sra-support__actions">
			<a class="button button-primary" href="https://scriptraf.com/hesabim" target="_blank" rel="noopener"><?php esc_html_e( 'ScriptRaf hesabım', 'scriptraf-admin' ); ?></a>
			<a class="button" href="mailto:destek@scriptraf.com"><?php esc_html_e( 'Destek iste', 'scriptraf-admin' ); ?></a>
		</p>
		<p class="sra-support__contact"><a href="mailto:destek@scriptraf.com">destek@scriptraf.com</a> · <a href="tel:+905377612314">0537 761 23 14</a></p>
	</div>
	<?php
}
