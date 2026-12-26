<?php
/**
 * Builder etkin değilken basılan tek sayfa. Tema parçalarına (sr_* fonksiyonları) dokunmaz.
 *
 * @package ScriptRaf_Starter
 */

status_header( 503 );
nocache_headers();
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="robots" content="noindex">
	<title><?php echo esc_html( get_bloginfo( 'name' ) ); ?></title>
	<style>body{margin:0;min-height:100vh;display:grid;place-items:center;font-family:system-ui,sans-serif;background:#f4f5f6;color:#16181d}main{max-width:32rem;padding:2rem;text-align:center}a{color:inherit}</style>
</head>
<body>
	<main>
		<?php if ( has_site_icon() ) : ?>
			<img src="<?php echo esc_url( get_site_icon_url( 192 ) ); ?>" width="72" height="72" alt="" style="border-radius:16px">
		<?php endif; ?>
		<h1><?php echo esc_html( get_bloginfo( 'name' ) ); ?></h1>
		<p><?php esc_html_e( 'Site kurulumu tamamlanmadı.', 'scriptraf-starter' ); ?></p>
		<?php if ( current_user_can( 'activate_plugins' ) ) : ?>
			<p><a href="<?php echo esc_url( admin_url( 'plugins.php' ) ); ?>"><?php esc_html_e( 'ScriptRaf Builder eklentisini etkinleştirin', 'scriptraf-starter' ); ?></a></p>
		<?php endif; ?>
	</main>
</body>
</html>
