<?php
/**
 * Footer.
 *
 * @package SIA_Blog
 */

?>
		<?php if ( is_active_sidebar( 'content-bottom' ) ) : ?>
			<div class="widget-area area-content-bottom"><?php dynamic_sidebar( 'content-bottom' ); ?></div>
		<?php endif; ?>
	</main>

	<?php get_sidebar(); ?>
</div>

<footer class="site-footer">
	<div class="container footer-inner">
		<?php if ( is_active_sidebar( 'footer-1' ) || is_active_sidebar( 'footer-2' ) || is_active_sidebar( 'footer-3' ) ) : ?>
			<div class="footer-widgets">
				<?php
				foreach ( array( 'footer-1', 'footer-2', 'footer-3' ) as $sia_area ) {
					echo '<div class="footer-col ' . esc_attr( $sia_area ) . '">';
					dynamic_sidebar( $sia_area );
					echo '</div>';
				}
				?>
			</div>
		<?php endif; ?>

		<div class="footer-bottom">
			<?php
			if ( has_nav_menu( 'footer' ) ) {
				wp_nav_menu(
					array(
						'theme_location' => 'footer',
						'container'      => 'nav',
						'container_class' => 'footer-menu',
						'depth'          => 1,
					)
				);
			}
			?>
			<p class="copyright-text"><?php echo sia_copyright(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></p>
		</div>
	</div>
</footer>

<?php if ( sia_opt( 'show_back_to_top' ) ) : ?>
	<button type="button" class="back-top" aria-label="<?php esc_attr_e( 'Back to top', 'sia-blog' ); ?>"><i class="fa-solid fa-arrow-up" aria-hidden="true"></i></button>
<?php endif; ?>

<?php wp_footer(); ?>
</body>
</html>
