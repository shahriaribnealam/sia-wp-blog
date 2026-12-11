<?php
/**
 * Main template: home, archives and search.
 *
 * @package SIA_Blog
 */

get_header();

$sia_is_home = is_home() && ! is_paged();

if ( $sia_is_home && is_active_sidebar( 'home-top' ) ) {
	echo '<div class="widget-area area-home-top">';
	dynamic_sidebar( 'home-top' );
	echo '</div>';
}
if ( $sia_is_home && is_active_sidebar( 'home-content' ) ) {
	echo '<div class="widget-area area-home-content">';
	dynamic_sidebar( 'home-content' );
	echo '</div>';
}

// Author page: breadcrumb + author box (photo, name as H1, bio) above the post list.
$sia_author_id = is_author() ? (int) get_query_var( 'author' ) : 0;
if ( $sia_author_id ) {
	echo '<div class="card author-crumb">';
	sia_breadcrumb();
	echo '</div>';
	sia_author_box( $sia_author_id, true );
}
?>

<section class="card post-list-card">
	<?php
	if ( $sia_author_id ) {
		/* translators: %s: author name */
		sia_section_title( sprintf( __( 'Posts by %s', 'sia-blog' ), sia_author_name( $sia_author_id ) ), 'h2' );
	} elseif ( is_home() ) {
		if ( is_front_page() ) {
			echo '<h1 class="screen-reader-text">' . esc_html( get_bloginfo( 'name' ) ) . '</h1>';
		}
		$sia_title = is_front_page() ? sia_opt( 'latest_title' ) : single_post_title( '', false );
		sia_section_title( $sia_title, 'h2' );
	} else {
		echo '<header class="archive-header">';
		sia_breadcrumb();
		if ( is_search() ) {
			/* translators: %s: search query */
			echo '<h1 class="archive-title">' . esc_html( sprintf( __( 'Search results for: %s', 'sia-blog' ), get_search_query() ) ) . '</h1>';
		} else {
			the_archive_title( '<h1 class="archive-title">', '</h1>' );
			the_archive_description( '<div class="archive-desc">', '</div>' );
		}
		echo '</header>';
	}
	?>

	<?php if ( have_posts() ) : ?>
		<div class="post-list">
			<?php
			while ( have_posts() ) {
				the_post();
				get_template_part( 'template-parts/content' );
			}
			?>
		</div>
		<?php sia_pagination(); ?>
	<?php else : ?>
		<div class="no-results">
			<p><?php is_search() ? esc_html_e( 'Nothing matched your search. Try other words.', 'sia-blog' ) : esc_html_e( 'No posts found.', 'sia-blog' ); ?></p>
			<?php get_search_form(); ?>
		</div>
	<?php endif; ?>
</section>

<?php
get_footer();
