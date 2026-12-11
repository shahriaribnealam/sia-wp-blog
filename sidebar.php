<?php
/**
 * Sidebar.
 *
 * @package SIA_Blog
 */

if ( 'none' === sia_opt( 'sidebar_position' ) || is_page_template( 'templates/full-width.php' ) ) {
	return;
}
if ( ! is_active_sidebar( 'sidebar-top' ) && ! is_active_sidebar( 'sidebar-1' ) && ! is_active_sidebar( 'sidebar-bottom' ) ) {
	return;
}
?>
<aside class="sidebar" aria-label="<?php esc_attr_e( 'Sidebar', 'sia-blog' ); ?>">
	<?php if ( is_active_sidebar( 'sidebar-top' ) ) : ?>
		<div class="widget-area"><?php dynamic_sidebar( 'sidebar-top' ); ?></div>
	<?php endif; ?>
	<?php if ( is_active_sidebar( 'sidebar-1' ) ) : ?>
		<div class="widget-area"><?php dynamic_sidebar( 'sidebar-1' ); ?></div>
	<?php endif; ?>
	<?php if ( is_active_sidebar( 'sidebar-bottom' ) ) : ?>
		<div class="widget-area sidebar-sticky"><?php dynamic_sidebar( 'sidebar-bottom' ); ?></div>
	<?php endif; ?>
</aside>
