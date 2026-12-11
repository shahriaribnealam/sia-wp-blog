<?php
/**
 * Header.
 *
 * @package SIA_Blog
 */

?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="<?php echo esc_attr( sia_opt( 'bg_color' ) ); ?>">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip-link screen-reader-text" href="#content"><?php esc_html_e( 'Skip to content', 'sia-blog' ); ?></a>

<header class="site-header">
	<div class="container header-inner">
		<div class="site-branding">
			<?php
			if ( has_custom_logo() ) {
				the_custom_logo();
			}
			if ( ! has_custom_logo() && sia_opt( 'show_site_title' ) ) {
				$tag = ( is_front_page() && is_home() ) ? 'h1' : 'p';
				printf( '<%1$s class="site-title"><a href="%2$s" rel="home">%3$s</a></%1$s>', tag_escape( $tag ), esc_url( home_url( '/' ) ), esc_html( get_bloginfo( 'name' ) ) );
			}
			?>
		</div>

		<?php if ( has_nav_menu( 'header' ) ) : ?>
			<nav class="header-nav align-<?php echo esc_attr( sia_opt( 'header_menu_align' ) ); ?>" aria-label="<?php esc_attr_e( 'Header menu', 'sia-blog' ); ?>">
				<?php
				wp_nav_menu(
					array(
						'theme_location' => 'header',
						'container'      => false,
						'menu_class'     => 'header-menu',
						'walker'         => new SIA_Menu_Walker(),
						'sia_header'     => true,
						'depth'          => 3,
						'fallback_cb'    => false,
					)
				);
				?>
			</nav>
		<?php endif; ?>

		<div class="header-icons">
			<?php if ( sia_opt( 'show_search' ) ) : ?>
				<div class="header-search">
					<?php get_search_form(); ?>
				</div>
				<button type="button" class="icon-btn search-toggle" aria-label="<?php esc_attr_e( 'Open search', 'sia-blog' ); ?>" aria-expanded="false"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i></button>
			<?php endif; ?>
			<button type="button" class="icon-btn menu-toggle" aria-label="<?php esc_attr_e( 'Open menu', 'sia-blog' ); ?>" aria-controls="offcanvas" aria-expanded="false"><i class="fa-solid fa-bars" aria-hidden="true"></i></button>
		</div>
	</div>
</header>

<div class="offcanvas-overlay" hidden></div>
<aside id="offcanvas" class="offcanvas" aria-label="<?php esc_attr_e( 'Site menu', 'sia-blog' ); ?>" aria-hidden="true">
	<div class="offcanvas-head">
		<div class="oc-brand">
			<?php
			$icon = get_site_icon_url( 64 );
			if ( $icon ) {
				printf( '<img class="oc-favicon" src="%s" alt="" width="35" height="35">', esc_url( $icon ) );
			}
			$menu_title = sia_opt( 'menu_title' ) ? sia_opt( 'menu_title' ) : get_bloginfo( 'name' );
			?>
			<span class="oc-title"><?php echo esc_html( $menu_title ); ?></span>
		</div>
		<button type="button" class="oc-close" aria-label="<?php esc_attr_e( 'Close menu', 'sia-blog' ); ?>"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
	</div>

	<div class="offcanvas-body">
		<nav class="oc-nav" aria-label="<?php esc_attr_e( 'Main menu', 'sia-blog' ); ?>">
			<?php
			if ( has_nav_menu( 'sidebar' ) ) {
				wp_nav_menu(
					array(
						'theme_location' => 'sidebar',
						'container'      => false,
						'menu_class'     => 'oc-menu',
						'walker'         => new SIA_Menu_Walker(),
						'depth'          => 3,
					)
				);
			} else {
				// Fallback: Home + categories, like the original design.
				echo '<ul class="oc-menu">';
				echo '<li><div class="menu-row"><a href="' . esc_url( home_url( '/' ) ) . '"><i class="fa-solid fa-house" aria-hidden="true"></i><span>' . esc_html__( 'Home', 'sia-blog' ) . '</span></a></div></li>';
				$cats = get_categories( array( 'hide_empty' => true ) );
				if ( $cats ) {
					echo '<li class="menu-item-has-children open"><div class="menu-row"><a href="#"><i class="fa-regular fa-folder" aria-hidden="true"></i><span>' . esc_html__( 'Categories', 'sia-blog' ) . '</span></a><button type="button" class="sub-toggle" aria-expanded="true" aria-label="' . esc_attr__( 'Open sub menu', 'sia-blog' ) . '"><i class="fa-solid fa-angle-down" aria-hidden="true"></i></button></div><ul class="sub-menu">';
					foreach ( $cats as $cat ) {
						echo '<li><div class="menu-row"><a href="' . esc_url( get_category_link( $cat->term_id ) ) . '"><i class="fa-regular fa-folder" aria-hidden="true"></i><span>' . esc_html( $cat->name ) . '</span></a></div></li>';
					}
					echo '</ul></li>';
				}
				echo '</ul>';
			}
			?>
		</nav>
		<?php if ( is_active_sidebar( 'offcanvas' ) ) : ?>
			<div class="oc-widgets"><?php dynamic_sidebar( 'offcanvas' ); ?></div>
		<?php endif; ?>
	</div>

	<?php if ( sia_opt( 'show_dark_toggle' ) ) : ?>
		<div class="dark-toggle">
			<span class="toggle-name"><i class="fa-regular fa-sun" aria-hidden="true"></i><span><?php echo esc_html( sia_opt( 'dark_toggle_label' ) ); ?></span></span>
			<button type="button" class="switch js-dark" role="switch" aria-checked="false" aria-label="<?php echo esc_attr( sia_opt( 'dark_toggle_label' ) ); ?>"><span></span></button>
		</div>
	<?php endif; ?>
</aside>

<div class="container site-main" id="content">
	<main class="main-block" id="main">
