<?php
/**
 * Yazı kartı: liste, ilgili yazılar ve modüllerde aynı kart.
 *
 * @var int $id Yazı kimliği.
 *
 * @package ScriptRaf_Starter
 */

$id = isset( $id ) ? (int) $id : get_the_ID();
?>
<article class="sr-card group relative flex flex-col overflow-hidden">
	<?php if ( has_post_thumbnail( $id ) ) : ?>
		<?php echo get_the_post_thumbnail( $id, 'medium_large', array( 'class' => 'aspect-[3/2] w-full object-cover' ) ); ?>
	<?php endif; ?>
	<div class="flex flex-1 flex-col gap-2 p-6">
		<time class="text-sm text-[var(--sr-color-muted)]" datetime="<?php echo esc_attr( get_the_date( 'c', $id ) ); ?>"><?php echo esc_html( get_the_date( '', $id ) ); ?></time>
		<h2 class="text-lg font-semibold leading-snug">
			<a class="after:absolute after:inset-0" href="<?php echo esc_url( get_permalink( $id ) ); ?>"><?php echo esc_html( get_the_title( $id ) ); ?></a>
		</h2>
		<p class="text-[var(--sr-color-muted)]"><?php echo esc_html( wp_trim_words( get_the_excerpt( $id ), 20 ) ); ?></p>
	</div>
</article>
