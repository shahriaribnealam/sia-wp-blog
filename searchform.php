<?php
/**
 * Search form.
 *
 * @package SIA_Blog
 */

$sia_sid = wp_unique_id( 'search-' );
?>
<form role="search" method="get" class="search-form" action="<?php echo esc_url( home_url( '/' ) ); ?>">
	<label for="<?php echo esc_attr( $sia_sid ); ?>" class="screen-reader-text"><?php esc_html_e( 'Search for:', 'sia-blog' ); ?></label>
	<input type="search" id="<?php echo esc_attr( $sia_sid ); ?>" class="search-field" placeholder="<?php echo esc_attr( sia_opt( 'search_placeholder' ) ); ?>" value="<?php echo get_search_query(); ?>" name="s" autocomplete="off">
	<button type="submit" class="search-submit" aria-label="<?php esc_attr_e( 'Search', 'sia-blog' ); ?>"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i></button>
</form>
