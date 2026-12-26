<?php
/**
 * Proje listesi + süzgeç. Tür seçenekleri dizinlenen bağlantılardır (/projeler/konut/); durum ?durum= ile süzer.
 * Projeler sayfasındaki modül ve tür arşivi (taxonomy-proje_turu.php) bunu kullanır.
 *
 * @var WP_Query $query Projeler.
 * @var int      $terim Seçili tür (0: tümü).
 *
 * @package Mimarl_k_2
 */

$terim   = (int) ( $terim ?? 0 );
$sayfa   = mimar2_projeler_sayfasi();
$taban   = $sayfa ? get_permalink( $sayfa ) : home_url( '/' );
$turler  = get_terms( array( 'taxonomy' => 'proje_turu', 'hide_empty' => true ) );
$durum   = mimar2_secili_durum();
$eylem   = $terim ? get_term_link( $terim ) : $taban;
$toplam  = (int) wp_count_posts( 'proje' )->publish;
?>
<div class="filtre">
	<?php if ( $turler && ! is_wp_error( $turler ) ) : ?>
		<nav aria-label="<?php esc_attr_e( 'Proje türü', 'sr-mimarlik-2' ); ?>">
			<ul class="filtre__secenekler">
				<li><a class="filtre__secenek" href="<?php echo esc_url( $taban ); ?>" <?php echo $terim ? '' : 'aria-current="page"'; ?>><?php esc_html_e( 'Tümü', 'sr-mimarlik-2' ); ?><sup><?php echo esc_html( (string) $toplam ); ?></sup></a></li>
				<?php foreach ( $turler as $tur ) : ?>
					<li><a class="filtre__secenek" href="<?php echo esc_url( get_term_link( $tur ) ); ?>" <?php echo $terim === $tur->term_id ? 'aria-current="page"' : ''; ?>><?php echo esc_html( $tur->name ); ?><sup><?php echo esc_html( (string) $tur->count ); ?></sup></a></li>
				<?php endforeach; ?>
			</ul>
		</nav>
	<?php endif; ?>
	<form class="flex items-center gap-4" method="get" action="<?php echo esc_url( is_wp_error( $eylem ) ? $taban : $eylem ); ?>" data-suzgec>
		<label class="screen-reader-text" for="proje-durum"><?php esc_html_e( 'Durum', 'sr-mimarlik-2' ); ?></label>
		<select class="sr-select w-auto min-w-44" id="proje-durum" name="durum">
			<option value=""><?php esc_html_e( 'Tüm durumlar', 'sr-mimarlik-2' ); ?></option>
			<?php foreach ( mimar2_durumlar() as $deger => $ad ) : ?>
				<option value="<?php echo esc_attr( $deger ); ?>" <?php selected( $durum, $deger ); ?>><?php echo esc_html( $ad ); ?></option>
			<?php endforeach; ?>
		</select>
		<button type="submit" class="sr-btn sr-btn--secondary sr-btn--sm" data-suzgec-uygula><?php esc_html_e( 'Uygula', 'sr-mimarlik-2' ); ?></button>
	</form>
</div>

<?php if ( $query->have_posts() ) : ?>
	<p class="screen-reader-text" role="status">
		<?php
		/* translators: %s: proje sayısı */
		echo esc_html( sprintf( _n( '%s proje', '%s proje', $query->found_posts, 'sr-mimarlik-2' ), number_format_i18n( $query->found_posts ) ) );
		?>
	</p>
	<div class="liste-izgara">
		<?php foreach ( $query->posts as $i => $proje ) : ?>
			<div data-ortaya style="--sira: <?php echo (int) ( $i % 3 ); ?>"><?php sr_component( 'kart/proje', array( 'id' => is_object( $proje ) ? $proje->ID : (int) $proje, 'tag' => 'h2', 'sizes' => 0 === $i % 3 ? '100vw' : '(min-width: 768px) 50vw, 100vw' ) ); ?></div>
		<?php endforeach; ?>
	</div>
	<?php sr_component( 'pagination', array( 'query' => $query ) ); ?>
<?php else : ?>
	<div class="sr-card px-6 py-12 text-center sm:px-12">
		<p class="baslik-2"><?php esc_html_e( 'Bu süzgece uyan proje yok.', 'sr-mimarlik-2' ); ?></p>
		<a class="ok-link mt-8" href="<?php echo esc_url( $taban ); ?>"><?php esc_html_e( 'Tüm projeler', 'sr-mimarlik-2' ); ?> <?php echo mimar2_ok(); // phpcs:ignore WordPress.Security.EscapeOutput ?></a>
	</div>
<?php endif; ?>
