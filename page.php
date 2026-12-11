<?php
/**
 * Page.
 *
 * @package SIA_Blog
 */

get_header();

while ( have_posts() ) :
	the_post();
	?>
	<article id="post-<?php the_ID(); ?>" <?php post_class( 'single-page' ); ?>>
		<header class="card post-header">
			<?php sia_breadcrumb(); ?>
			<h1 class="entry-title"><?php the_title(); ?></h1>
		</header>
		<div class="card post-body entry-content">
			<?php
			if ( has_post_thumbnail() ) {
				echo '<figure class="post-featured">';
				the_post_thumbnail( 'large', array( 'fetchpriority' => 'high' ) );
				echo '</figure>';
			}
			the_content();
			wp_link_pages(
				array(
					'before' => '<nav class="page-links">' . esc_html__( 'Pages:', 'sia-blog' ),
					'after'  => '</nav>',
				)
			);
			?>
		</div>
	</article>
	<?php
	if ( comments_open() || get_comments_number() ) {
		comments_template();
	}
endwhile;

get_footer();
