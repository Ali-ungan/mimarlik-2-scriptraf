<?php
/**
 * Blog listesi (blog sayfası, kategori, etiket, tarih ve arama): başlık, kategori şeridi ve arama; ilk sayfada en yeni
 * yazı kubbe görselle büyük, kalanlar üç sütunlu ızgarada. Yan sütun yok.
 *
 * @var string $baslik   Ana başlık (h1).
 * @var string $aciklama Giriş metni (HTML olabilir).
 * @var string $etiket   Başlığın altındaki küçük bilgi (ör. "Kategori").
 *
 * @package Mimarl_k_2
 */

$baslik      = $baslik ?? '';
$aciklama    = $aciklama ?? '';
$blog        = (int) get_option( 'page_for_posts' );
$kategoriler = get_categories( array( 'hide_empty' => true, 'orderby' => 'count', 'order' => 'DESC' ) );
$etkin_kat   = is_category() ? get_queried_object_id() : 0;
$one_cikan   = ! is_paged() && ! is_search();
?>
<section class="sayfa-basi">
	<div class="sr-container">
		<?php mimar2_yol( 'mb-[clamp(1.5rem,3vw,2.5rem)]' ); ?>
		<div class="grid gap-6 lg:grid-cols-12 lg:items-end">
			<div class="lg:col-span-7">
				<h1 class="baslik-dev"><?php echo esc_html( $baslik ); ?></h1>
				<?php if ( ! empty( $etiket ) ) : ?>
					<p class="hap mt-5"><?php echo esc_html( $etiket ); ?></p>
				<?php endif; ?>
			</div>
			<?php if ( $aciklama ) : ?>
				<div class="sr-prose giris-metni soluk lg:col-span-5"><?php echo wp_kses_post( wpautop( $aciklama ) ); ?></div>
			<?php endif; ?>
		</div>
		<div class="blog-arac">
			<?php if ( $kategoriler ) : ?>
				<nav class="kategori-seridi" aria-label="<?php esc_attr_e( 'Kategoriler', 'sr-mimarlik-2' ); ?>">
					<?php if ( $blog ) : ?>
						<a class="hap" href="<?php echo esc_url( get_permalink( $blog ) ); ?>"<?php echo is_home() ? ' aria-current="page"' : ''; ?>><?php esc_html_e( 'Tümü', 'sr-mimarlik-2' ); ?></a>
					<?php endif; ?>
					<?php foreach ( $kategoriler as $kat ) : ?>
						<a class="hap" href="<?php echo esc_url( get_category_link( $kat ) ); ?>"<?php echo $etkin_kat === $kat->term_id ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $kat->name ); ?></a>
					<?php endforeach; ?>
				</nav>
			<?php endif; ?>
			<div class="blog-arama"><?php get_search_form(); ?></div>
		</div>
	</div>
</section>

<div class="sr-container pb-[var(--sr-section-y)]">
	<?php if ( have_posts() ) : ?>
		<?php
		if ( $one_cikan ) {
			the_post();
			sr_component( 'kart/yazi', array( 'id' => get_the_ID(), 'duzen' => 'one', 'tag' => 'h2' ) );
		}
		?>
		<?php if ( have_posts() ) : ?>
			<div class="yazi-izgara">
				<?php
				while ( have_posts() ) :
					the_post();
					sr_component( 'kart/yazi', array( 'id' => get_the_ID(), 'tag' => 'h2' ) );
				endwhile;
				?>
			</div>
		<?php endif; ?>
		<?php sr_component( 'pagination' ); ?>
	<?php else : ?>
		<div class="sr-card px-6 py-12 sm:px-10">
			<p class="baslik-2"><?php esc_html_e( 'Burada henüz yazı yok.', 'sr-mimarlik-2' ); ?></p>
			<p class="soluk mt-4"><?php esc_html_e( 'Başka bir kelimeyle aramayı ya da kategorilere göz atmayı deneyin.', 'sr-mimarlik-2' ); ?></p>
		</div>
	<?php endif; ?>
</div>
