<?php
/**
 * Kullanım kılavuzu: "Neyi yönetmek istiyorsunuz?" → konu → video ve adımlarla işler.
 *
 * İçeriği tema verir (ekranlar ve videolar temaya özeldir):
 *
 *     add_filter( 'scriptraf/kilavuz', fn( $k ) => $k + require __DIR__ . '/kilavuz/konular.php' );
 *
 * Konu: array( 'baslik', 'aciklama', 'ikon' (dashicons adı), 'gorevler' => array( array(
 *     'baslik', 'adimlar' => string[], 'video' => adres (mp4; yanında aynı adla .jpg kapak), 'not', 'git' => panel yolu ) ) ).
 * Konu yoksa menü görünmez.
 *
 * @package ScriptRaf_Admin
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * @return array<string, array> Konular.
 */
function sra_kilavuz_konular() {
	static $konular = null;
	if ( null === $konular ) {
		$konular = array_filter( (array) apply_filters( 'scriptraf/kilavuz', array() ), fn( $k ) => is_array( $k ) && ! empty( $k['baslik'] ) && ! empty( $k['gorevler'] ) );
	}
	return $konular;
}

add_action(
	'admin_menu',
	function () {
		if ( ! sra_kilavuz_konular() ) {
			return;
		}
		$sayfa = add_menu_page( __( 'Kullanım kılavuzu', 'scriptraf-admin' ), __( 'Kılavuz', 'scriptraf-admin' ), 'edit_posts', 'sr-kilavuz', 'sra_kilavuz_ekran', 'dashicons-editor-help', 2.5 );
		add_action(
			'admin_print_styles-' . $sayfa,
			function () {
				sra_enqueue( 'scriptraf-kilavuz', 'kilavuz.css', array( 'scriptraf-panel' ) );
			}
		);
	}
);

/**
 * Kılavuz ekranı.
 */
function sra_kilavuz_ekran() {
	$konular = sra_kilavuz_konular();
	$secili  = isset( $_GET['konu'] ) ? sanitize_key( wp_unslash( $_GET['konu'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- yalnız okuma.
	$adres   = menu_page_url( 'sr-kilavuz', false );

	echo '<div class="wrap srk">';
	if ( isset( $konular[ $secili ] ) ) {
		sra_kilavuz_konu( $secili, $konular[ $secili ], $konular, $adres );
	} else {
		sra_kilavuz_giris( $konular, $adres );
	}
	echo '</div>';
}

/**
 * Giriş: soru, arama ve konu listesi.
 */
function sra_kilavuz_giris( $konular, $adres ) {
	?>
	<h1 class="srk-baslik"><?php esc_html_e( 'Neyi yönetmek istiyorsunuz?', 'scriptraf-admin' ); ?></h1>
	<p class="srk-giris"><?php esc_html_e( 'Bir konu seçin; her iş kısa bir video ve adımlarla anlatılır.', 'scriptraf-admin' ); ?></p>
	<label class="srk-ara">
		<span class="screen-reader-text"><?php esc_html_e( 'Kılavuzda ara', 'scriptraf-admin' ); ?></span>
		<span class="dashicons dashicons-search" aria-hidden="true"></span>
		<input type="search" data-srk-ara placeholder="<?php esc_attr_e( 'Ne yapmak istiyorsunuz? Örnek: logo, parola, fotoğraf', 'scriptraf-admin' ); ?>">
	</label>
	<ul class="srk-konular" data-srk-liste>
		<?php
		foreach ( $konular as $slug => $k ) :
			$isler = wp_list_pluck( $k['gorevler'], 'baslik' );
			$ara   = mb_strtolower( str_replace( array( 'İ', 'I' ), array( 'i', 'ı' ), $k['baslik'] . ' ' . ( $k['aciklama'] ?? '' ) . ' ' . implode( ' ', $isler ) . ' ' . ( $k['anahtar'] ?? '' ) ) ); // Türkçe küçük harf: JS toLocaleLowerCase( 'tr' ) ile aynı.
			?>
			<li data-srk-ara-metin="<?php echo esc_attr( $ara ); ?>">
				<a class="srk-konu" href="<?php echo esc_url( add_query_arg( 'konu', $slug, $adres ) ); ?>">
					<span class="srk-konu__ikon dashicons <?php echo esc_attr( $k['ikon'] ?? 'dashicons-admin-generic' ); ?>" aria-hidden="true"></span>
					<span class="srk-konu__metin">
						<strong><?php echo esc_html( $k['baslik'] ); ?></strong>
						<?php if ( ! empty( $k['aciklama'] ) ) : ?>
							<span><?php echo esc_html( $k['aciklama'] ); ?></span>
						<?php endif; ?>
					</span>
					<span class="srk-konu__sayi"><?php echo esc_html( sprintf( /* translators: %d: iş sayısı */ _n( '%d iş', '%d iş', count( $isler ), 'scriptraf-admin' ), count( $isler ) ) ); ?></span>
				</a>
			</li>
		<?php endforeach; ?>
	</ul>
	<p class="srk-bos" data-srk-bos hidden><?php esc_html_e( 'Bu aramayla eşleşen konu yok. Başka bir kelime deneyin ya da bize yazın: destek@scriptraf.com', 'scriptraf-admin' ); ?></p>
	<script>
	( function () {
		var girdi = document.querySelector( '[data-srk-ara]' );
		var satirlar = document.querySelectorAll( '[data-srk-ara-metin]' );
		var bos = document.querySelector( '[data-srk-bos]' );
		girdi.addEventListener( 'input', function () {
			var q = girdi.value.toLocaleLowerCase( 'tr' ).trim(), gorunen = 0;
			satirlar.forEach( function ( s ) {
				var var_ = ! q || s.getAttribute( 'data-srk-ara-metin' ).indexOf( q ) !== -1;
				s.hidden = ! var_;
				gorunen += var_ ? 1 : 0;
			} );
			bos.hidden = gorunen > 0;
		} );
	} )();
	</script>
	<?php
}

/**
 * Konu: işlerin listesi ve her işin videosu, adımları.
 */
function sra_kilavuz_konu( $slug, $k, $konular, $adres ) {
	$kimlik = fn( $i ) => 'is-' . ( $i + 1 );
	?>
	<p class="srk-geri"><a href="<?php echo esc_url( $adres ); ?>"><span class="dashicons dashicons-arrow-left-alt2" aria-hidden="true"></span><?php esc_html_e( 'Bütün konular', 'scriptraf-admin' ); ?></a></p>
	<h1 class="srk-baslik"><?php echo esc_html( $k['baslik'] ); ?></h1>
	<?php if ( ! empty( $k['aciklama'] ) ) : ?>
		<p class="srk-giris"><?php echo esc_html( $k['aciklama'] ); ?></p>
	<?php endif; ?>

	<div class="srk-duzen">
		<nav class="srk-icindekiler" aria-label="<?php esc_attr_e( 'Bu konudaki işler', 'scriptraf-admin' ); ?>">
			<ol>
				<?php foreach ( $k['gorevler'] as $i => $g ) : ?>
					<li><a href="#<?php echo esc_attr( $kimlik( $i ) ); ?>"><?php echo esc_html( $g['baslik'] ); ?></a></li>
				<?php endforeach; ?>
			</ol>
		</nav>

		<div class="srk-isler">
			<?php foreach ( $k['gorevler'] as $i => $g ) : ?>
				<section class="srk-is" id="<?php echo esc_attr( $kimlik( $i ) ); ?>">
					<h2><?php echo esc_html( $g['baslik'] ); ?></h2>
					<div class="srk-is__govde<?php echo empty( $g['video'] ) ? ' srk-is__govde--metin' : ''; ?>">
						<?php if ( ! empty( $g['video'] ) ) : ?>
							<video class="srk-video" controls preload="none" playsinline muted loop width="1280" height="800" poster="<?php echo esc_url( preg_replace( '/\.mp4$/', '.jpg', $g['video'] ) ); ?>">
								<source src="<?php echo esc_url( $g['video'] ); ?>" type="video/mp4">
							</video>
						<?php endif; ?>
						<div class="srk-adimlar">
							<?php if ( ! empty( $g['adimlar'] ) ) : ?>
								<ol>
									<?php foreach ( $g['adimlar'] as $adim ) : ?>
										<li><?php echo wp_kses( $adim, array( 'strong' => array(), 'em' => array() ) ); ?></li>
									<?php endforeach; ?>
								</ol>
							<?php endif; ?>
							<?php if ( ! empty( $g['not'] ) ) : ?>
								<p class="srk-not"><?php echo wp_kses( $g['not'], array( 'strong' => array(), 'em' => array() ) ); ?></p>
							<?php endif; ?>
							<?php if ( ! empty( $g['git'] ) ) : ?>
								<p><a class="button" href="<?php echo esc_url( admin_url( $g['git'] ) ); ?>"><?php esc_html_e( 'Bu ekrana git', 'scriptraf-admin' ); ?></a></p>
							<?php endif; ?>
						</div>
					</div>
				</section>
			<?php endforeach; ?>

			<footer class="srk-diger">
				<h2><?php esc_html_e( 'Diğer konular', 'scriptraf-admin' ); ?></h2>
				<ul>
					<?php foreach ( $konular as $s => $diger ) : ?>
						<?php if ( $s !== $slug ) : ?>
							<li><a href="<?php echo esc_url( add_query_arg( 'konu', $s, $adres ) ); ?>"><?php echo esc_html( $diger['baslik'] ); ?></a></li>
						<?php endif; ?>
					<?php endforeach; ?>
				</ul>
				<p><?php esc_html_e( 'Aradığınızı bulamadınız mı? Bize yazın: destek@scriptraf.com', 'scriptraf-admin' ); ?></p>
			</footer>
		</div>
	</div>
	<script>
	( function () {
		var videolar = document.querySelectorAll( '.srk-video' );
		// Aynı anda tek video oynar.
		document.addEventListener( 'play', function ( e ) {
			videolar.forEach( function ( v ) { if ( v !== e.target ) { v.pause(); } } );
		}, true );
		// Ekrana giren video kendiliğinden (sessiz, döngüde) oynar, çıkınca durur. Hareketi azalt ayarında oynamaz.
		if ( ! window.IntersectionObserver || window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches ) {
			return;
		}
		var gozcu = new IntersectionObserver( function ( girdiler ) {
			girdiler.forEach( function ( g ) {
				if ( g.isIntersecting ) {
					g.target.play().catch( function () {} );
				} else {
					g.target.pause();
				}
			} );
		}, { threshold: 0.6 } );
		videolar.forEach( function ( v ) { gozcu.observe( v ); } );
	} )();
	</script>
	<?php
}
