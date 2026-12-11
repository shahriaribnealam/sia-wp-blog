<?php
/**
 * 404 page.
 *
 * @package SIA_Blog
 */

get_header();
?>
<section class="card error-404">
	<p class="e404-code">404</p>
	<h1 class="entry-title"><?php esc_html_e( 'Page not found', 'sia-blog' ); ?></h1>
	<p><?php esc_html_e( 'The page you are looking for may have moved or no longer exists. Try a search:', 'sia-blog' ); ?></p>
	<?php get_search_form(); ?>
	<p><a class="btn" href="<?php echo esc_url( home_url( '/' ) ); ?>"><i class="fa-solid fa-house" aria-hidden="true"></i> <?php esc_html_e( 'Back to Home', 'sia-blog' ); ?></a></p>
</section>
<?php
get_footer();
