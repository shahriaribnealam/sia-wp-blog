<?php
/**
 * SIA Blog functions and definitions.
 *
 * @package SIA_Blog
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'SIA_VERSION', '1.2.1' );
define( 'SIA_DIR', get_template_directory() );
define( 'SIA_URI', get_template_directory_uri() );

/**
 * Default values for every Customizer option.
 */
function sia_defaults() {
	return array(
		// Colors.
		'primary_color'        => '#0066cc',
		'primary_hover'        => '#0956ad',
		'accent_color'         => '#f85f35',
		'bg_color'             => '#ffffff',
		'bg2_color'            => '#f0f5f7',
		'text_color'           => '#121212',
		'meta_color'           => '#3e4c6a',
		'border_color'         => '#f0f3fa',
		'dark_primary'         => '#0066cc',
		'dark_bg'              => '#0f1115',
		'dark_bg2'             => '#000000',
		'dark_text'            => '#e1e1e1',
		'dark_accent'          => '#ffa202',
		// Typography.
		'body_font'            => 'Google Sans',
		'load_google_font'     => true,
		'font_size'            => 16,
		'post_font_size'       => 16,
		// Layout.
		'container_width'      => 1080,
		'sidebar_position'     => 'right',
		'card_radius'          => 10,
		'sticky_header'        => true,
		// Header.
		'show_site_title'      => true,
		'show_search'          => true,
		'header_menu_align'    => 'center',
		'header_menu_width'    => 1024,
		'search_placeholder'   => __( 'Search this blog', 'sia-blog' ),
		// Off-canvas menu.
		'menu_title'           => '',
		'show_dark_toggle'     => true,
		'dark_toggle_label'    => __( 'Dark Mode', 'sia-blog' ),
		'default_dark'         => false,
		// Blog list.
		'latest_title'         => __( 'Latest Posts', 'sia-blog' ),
		'excerpt_length'       => 22,
		'list_show_excerpt'    => true,
		'list_show_date'       => true,
		'list_show_category'   => true,
		'list_show_author'     => true,
		'pagination_type'      => 'numbers',
		// Single post.
		'show_breadcrumb'      => true,
		'show_author'          => true,
		'show_date'            => true,
		'show_share'           => true,
		'show_copy'            => true,
		'show_read_time'       => true,
		'read_time_wpm'        => 200,
		'show_featured_image'  => false,
		'show_post_nav'        => true,
		'show_author_box'      => true,
		'author_box_title'     => __( 'About the Author', 'sia-blog' ),
		'author_box_link_text' => __( 'View all posts', 'sia-blog' ),
		'author_box_social'    => true,
		'show_tags'            => true,
		'comment_button_text'  => __( 'Post a Comment', 'sia-blog' ),
		'no_comments_text'     => __( 'No Responses yet', 'sia-blog' ),
		// Footer.
		'footer_copyright'     => '&copy; {year} {site} | All Rights Reserved.',
		'show_back_to_top'     => true,
		// Performance.
		'lazy_load'            => true,
		// SEO.
		'seo_enable'           => true,
		'seo_schema'           => true,
		'seo_og'               => true,
		'twitter_username'     => '',
		'default_og_image'     => '',
		'home_meta_desc'       => '',
	);
}

/**
 * Get a theme option, falling back to its default.
 *
 * @param string $key Option key.
 * @return mixed
 */
function sia_opt( $key ) {
	$defaults = sia_defaults();
	$default  = isset( $defaults[ $key ] ) ? $defaults[ $key ] : '';
	return get_theme_mod( 'sia_' . $key, $default );
}

/**
 * Theme setup.
 */
function sia_setup() {
	load_theme_textdomain( 'sia-blog', SIA_DIR . '/languages' );

	add_theme_support( 'automatic-feed-links' );
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script', 'navigation-widgets' ) );
	add_theme_support( 'customize-selective-refresh-widgets' );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'wp-block-styles' );
	add_theme_support( 'align-wide' );
	add_theme_support( 'editor-styles' );
	add_theme_support(
		'custom-logo',
		array(
			'height'      => 60,
			'width'       => 240,
			'flex-height' => true,
			'flex-width'  => true,
		)
	);

	set_post_thumbnail_size( 720, 405, true );
	add_image_size( 'sia-thumb', 300, 200, true );
	add_image_size( 'sia-small', 200, 134, true );

	register_nav_menus(
		array(
			'header'  => __( 'Header Menu (desktop only)', 'sia-blog' ),
			'sidebar' => __( 'Off-canvas Sidebar Menu', 'sia-blog' ),
			'footer'  => __( 'Footer Menu (below copyright)', 'sia-blog' ),
		)
	);
}
add_action( 'after_setup_theme', 'sia_setup' );

/**
 * Content width.
 */
function sia_content_width() {
	$GLOBALS['content_width'] = 700;
}
add_action( 'after_setup_theme', 'sia_content_width', 0 );

/**
 * Google Fonts URL for the selected body font.
 */
function sia_font_url() {
	$font = trim( (string) sia_opt( 'body_font' ) );
	if ( ! sia_opt( 'load_google_font' ) || '' === $font ) {
		return '';
	}
	return add_query_arg(
		array(
			'family'  => str_replace( ' ', '+', $font ) . ':wght@400;500;700',
			'display' => 'swap',
		),
		'https://fonts.googleapis.com/css2'
	);
}

/**
 * Enqueue styles and scripts.
 */
function sia_scripts() {
	$font_url = sia_font_url();
	if ( $font_url ) {
		wp_enqueue_style( 'sia-fonts', esc_url_raw( $font_url ), array(), null ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion
	}
	wp_enqueue_style( 'font-awesome', SIA_URI . '/assets/fontawesome/css/all.min.css', array(), '7.3.1' );
	wp_enqueue_style( 'sia-style', get_stylesheet_uri(), array(), SIA_VERSION );
	wp_enqueue_style( 'sia-main', SIA_URI . '/assets/css/main.css', array( 'font-awesome' ), SIA_VERSION );
	wp_add_inline_style( 'sia-main', sia_dynamic_css() );

	wp_enqueue_script( 'sia-main', SIA_URI . '/assets/js/main.js', array(), SIA_VERSION, array( 'strategy' => 'defer', 'in_footer' => true ) );
	wp_localize_script(
		'sia-main',
		'siaData',
		array(
			'copied'      => __( 'Link copied!', 'sia-blog' ),
			'defaultDark' => (bool) sia_opt( 'default_dark' ),
		)
	);

	if ( is_singular() && comments_open() && get_option( 'thread_comments' ) ) {
		wp_enqueue_script( 'comment-reply' );
	}
}
add_action( 'wp_enqueue_scripts', 'sia_scripts' );

/**
 * Preconnect to Google Fonts.
 *
 * @param array  $urls          URLs.
 * @param string $relation_type Relation.
 */
function sia_resource_hints( $urls, $relation_type ) {
	if ( 'preconnect' === $relation_type && sia_font_url() ) {
		$urls[] = array(
			'href' => 'https://fonts.gstatic.com',
			'crossorigin',
		);
	}
	return $urls;
}
add_filter( 'wp_resource_hints', 'sia_resource_hints', 10, 2 );

/**
 * Apply saved dark mode before paint to avoid a flash.
 */
function sia_dark_mode_head_script() {
	$default = sia_opt( 'default_dark' ) ? 'true' : 'false';
	echo "<script>(function(){try{var d=localStorage.getItem('siaDark');if(d===null){d=" . $default . "?'1':'0';}if(d==='1'){document.documentElement.classList.add('dark');}}catch(e){}})();</script>\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}
add_action( 'wp_head', 'sia_dark_mode_head_script', 1 );

/**
 * Body classes.
 *
 * @param array $classes Classes.
 */
function sia_body_classes( $classes ) {
	$pos = sia_opt( 'sidebar_position' );
	if ( is_page_template( 'templates/full-width.php' ) ) {
		$pos = 'none';
	}
	$classes[] = 'sidebar-' . sanitize_html_class( $pos );
	if ( has_nav_menu( 'header' ) ) {
		$classes[] = 'has-header-menu';
	}
	if ( sia_opt( 'sticky_header' ) ) {
		$classes[] = 'sticky-header';
	}
	return $classes;
}
add_filter( 'body_class', 'sia_body_classes' );

/**
 * Excerpt length and more text.
 */
add_filter(
	'excerpt_length',
	function () {
		return absint( sia_opt( 'excerpt_length' ) );
	},
	99
);
add_filter(
	'excerpt_more',
	function () {
		return '&hellip;';
	}
);

/**
 * Lazy loading on/off (Customizer > Performance).
 * When off, WordPress core lazy loading is turned off too.
 */
add_filter(
	'wp_lazy_loading_enabled',
	function ( $default ) {
		return sia_opt( 'lazy_load' ) ? $default : false;
	}
);

/**
 * Value for an image's loading attribute: 'lazy' or false (no attribute).
 */
function sia_loading() {
	return sia_opt( 'lazy_load' ) ? 'lazy' : false;
}

/**
 * Loading attribute HTML for hand-written <img> tags.
 */
function sia_loading_attr() {
	return sia_opt( 'lazy_load' ) ? ' loading="lazy"' : '';
}

/**
 * Extra contact fields on the user profile (shown in the author box).
 *
 * @param array $methods Contact methods.
 */
function sia_user_contact_methods( $methods ) {
	$methods['sia_facebook']  = __( 'Facebook URL', 'sia-blog' );
	$methods['sia_x']         = __( 'X (Twitter) URL', 'sia-blog' );
	$methods['sia_linkedin']  = __( 'LinkedIn URL', 'sia-blog' );
	$methods['sia_instagram'] = __( 'Instagram URL', 'sia-blog' );
	$methods['sia_youtube']   = __( 'YouTube URL', 'sia-blog' );
	$methods['sia_github']    = __( 'GitHub URL', 'sia-blog' );
	return $methods;
}
add_filter( 'user_contactmethods', 'sia_user_contact_methods' );

require SIA_DIR . '/inc/template-tags.php';
require SIA_DIR . '/inc/class-sia-menu-walker.php';
require SIA_DIR . '/inc/customizer.php';
require SIA_DIR . '/inc/widgets.php';
require SIA_DIR . '/inc/seo.php';
