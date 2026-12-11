<?php
/**
 * Post item in lists (home, archive, search).
 *
 * @package SIA_Blog
 */

?>
<article id="post-<?php the_ID(); ?>" <?php post_class( 'post-item' ); ?>>
	<a class="post-thumb" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true">
		<?php echo sia_thumbnail( 'sia-thumb' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
	</a>
	<div class="post-info">
		<h3 class="post-title"><a href="<?php the_permalink(); ?>" rel="bookmark"><?php the_title(); ?></a></h3>
		<?php if ( sia_opt( 'list_show_excerpt' ) ) : ?>
			<p class="post-snippet"><?php echo esc_html( wp_strip_all_tags( get_the_excerpt() ) ); ?></p>
		<?php endif; ?>
		<?php if ( sia_opt( 'list_show_date' ) || sia_opt( 'list_show_category' ) || sia_opt( 'list_show_author' ) ) : ?>
			<div class="meta">
				<?php if ( is_sticky() && is_home() ) : ?>
					<span class="sticky-badge"><i class="fa-solid fa-thumbtack" aria-hidden="true"></i><?php esc_html_e( 'Pinned', 'sia-blog' ); ?></span>
				<?php endif; ?>
				<?php
				if ( sia_opt( 'list_show_author' ) ) {
					sia_list_author();
				}
				?>
				<?php if ( sia_opt( 'list_show_date' ) ) : ?>
					<span><i class="fa-regular fa-clock" aria-hidden="true"></i><time datetime="<?php echo esc_attr( get_the_date( DATE_W3C ) ); ?>"><?php echo esc_html( get_the_date() ); ?></time></span>
				<?php endif; ?>
				<?php
				if ( sia_opt( 'list_show_category' ) ) {
					sia_first_category();
				}
				?>
			</div>
		<?php endif; ?>
	</div>
</article>
