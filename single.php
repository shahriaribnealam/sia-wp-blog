<?php
/**
 * Single post.
 *
 * @package SIA_Blog
 */

get_header();

while ( have_posts() ) :
	the_post();
	?>
	<article id="post-<?php the_ID(); ?>" <?php post_class( 'single-post' ); ?>>
		<header class="card post-header">
			<?php sia_breadcrumb(); ?>
			<h1 class="entry-title"><?php the_title(); ?></h1>
			<?php sia_single_meta(); ?>
		</header>

		<div class="card post-body entry-content">
			<?php if ( sia_opt( 'show_featured_image' ) && has_post_thumbnail() ) : ?>
				<figure class="post-featured"><?php the_post_thumbnail( 'large', array( 'fetchpriority' => 'high' ) ); ?></figure>
			<?php endif; ?>

			<?php
			the_content();
			wp_link_pages(
				array(
					'before' => '<nav class="page-links">' . esc_html__( 'Pages:', 'sia-blog' ),
					'after'  => '</nav>',
				)
			);
			?>

			<?php if ( sia_opt( 'show_tags' ) && has_tag() ) : ?>
				<div class="post-tags"><i class="fa-solid fa-tags" aria-hidden="true"></i><?php the_tags( '', '' ); ?></div>
			<?php endif; ?>
		</div>
	</article>

	<?php
	if ( sia_opt( 'show_author_box' ) ) {
		sia_author_box();
	}

	sia_post_navigation();

	if ( comments_open() || get_comments_number() ) {
		comments_template();
	}

	if ( is_active_sidebar( 'after-post' ) ) {
		echo '<div class="widget-area area-after-post">';
		dynamic_sidebar( 'after-post' );
		echo '</div>';
	}

	if ( sia_opt( 'show_share' ) ) {
		sia_share_links();
	}
endwhile;

get_footer();
