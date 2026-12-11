<?php
/**
 * Customizer settings (Appearance > Customize).
 *
 * @package SIA_Blog
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Sanitize a checkbox.
 *
 * @param mixed $v Value.
 */
function sia_sanitize_checkbox( $v ) {
	return ( isset( $v ) && true == $v ) ? true : false; // phpcs:ignore Universal.Operators.StrictComparisons.LooseEqual
}

/**
 * Sanitize a select / radio against its choices.
 *
 * @param string               $v       Value.
 * @param WP_Customize_Setting $setting Setting.
 */
function sia_sanitize_choice( $v, $setting ) {
	$choices = $setting->manager->get_control( $setting->id )->choices;
	return array_key_exists( $v, $choices ) ? $v : $setting->default;
}

/**
 * Register Customizer panels, sections, settings and controls.
 *
 * @param WP_Customize_Manager $wp_customize Manager.
 */
function sia_customize_register( $wp_customize ) {
	$d = sia_defaults();

	$wp_customize->get_setting( 'blogname' )->transport        = 'postMessage';
	$wp_customize->get_setting( 'blogdescription' )->transport = 'postMessage';

	if ( isset( $wp_customize->selective_refresh ) ) {
		$wp_customize->selective_refresh->add_partial(
			'blogname',
			array(
				'selector'        => '.site-title a',
				'render_callback' => function () {
					bloginfo( 'name' );
				},
			)
		);
		$wp_customize->selective_refresh->add_partial(
			'sia_footer_copyright',
			array(
				'selector'        => '.copyright-text',
				'render_callback' => 'sia_copyright',
			)
		);
	}

	$wp_customize->add_panel(
		'sia_panel',
		array(
			'title'    => __( 'SIA Blog Theme Options', 'sia-blog' ),
			'priority' => 30,
		)
	);

	/**
	 * Small helper to add a setting + control.
	 */
	$add = function ( $key, $section, $label, $type = 'text', $extra = array() ) use ( $wp_customize, $d ) {
		$sanitize = 'sanitize_text_field';
		if ( 'checkbox' === $type ) {
			$sanitize = 'sia_sanitize_checkbox';
		} elseif ( 'number' === $type ) {
			$sanitize = 'absint';
		} elseif ( 'select' === $type || 'radio' === $type ) {
			$sanitize = 'sia_sanitize_choice';
		} elseif ( 'textarea' === $type ) {
			$sanitize = 'wp_kses_post';
		} elseif ( 'url' === $type || 'image' === $type ) {
			$sanitize = 'esc_url_raw';
		} elseif ( 'color' === $type ) {
			$sanitize = 'sanitize_hex_color';
		}
		$wp_customize->add_setting(
			'sia_' . $key,
			array(
				'default'           => isset( $d[ $key ] ) ? $d[ $key ] : '',
				'sanitize_callback' => $sanitize,
				'transport'         => isset( $extra['transport'] ) ? $extra['transport'] : 'refresh',
			)
		);
		unset( $extra['transport'] );
		if ( 'color' === $type ) {
			$wp_customize->add_control(
				new WP_Customize_Color_Control(
					$wp_customize,
					'sia_' . $key,
					array_merge(
						array(
							'label'   => $label,
							'section' => $section,
						),
						$extra
					)
				)
			);
			return;
		}
		if ( 'image' === $type ) {
			$wp_customize->add_control(
				new WP_Customize_Image_Control(
					$wp_customize,
					'sia_' . $key,
					array(
						'label'   => $label,
						'section' => $section,
					)
				)
			);
			return;
		}
		$wp_customize->add_control(
			'sia_' . $key,
			array_merge(
				array(
					'label'   => $label,
					'section' => $section,
					'type'    => $type,
				),
				$extra
			)
		);
	};

	// Colors.
	$wp_customize->add_section( 'sia_colors', array( 'title' => __( 'Colors', 'sia-blog' ), 'panel' => 'sia_panel' ) );
	$add( 'primary_color', 'sia_colors', __( 'Primary color', 'sia-blog' ), 'color' );
	$add( 'primary_hover', 'sia_colors', __( 'Primary hover color', 'sia-blog' ), 'color' );
	$add( 'accent_color', 'sia_colors', __( 'Accent color (Read More links)', 'sia-blog' ), 'color' );
	$add( 'bg_color', 'sia_colors', __( 'Card / header background', 'sia-blog' ), 'color' );
	$add( 'bg2_color', 'sia_colors', __( 'Page background', 'sia-blog' ), 'color' );
	$add( 'text_color', 'sia_colors', __( 'Text color', 'sia-blog' ), 'color' );
	$add( 'meta_color', 'sia_colors', __( 'Meta text color', 'sia-blog' ), 'color' );
	$add( 'border_color', 'sia_colors', __( 'Border color', 'sia-blog' ), 'color' );
	$add( 'dark_primary', 'sia_colors', __( 'Dark mode: primary color', 'sia-blog' ), 'color' );
	$add( 'dark_bg', 'sia_colors', __( 'Dark mode: card background', 'sia-blog' ), 'color' );
	$add( 'dark_bg2', 'sia_colors', __( 'Dark mode: page background', 'sia-blog' ), 'color' );
	$add( 'dark_text', 'sia_colors', __( 'Dark mode: text color', 'sia-blog' ), 'color' );
	$add( 'dark_accent', 'sia_colors', __( 'Dark mode: accent color', 'sia-blog' ), 'color' );

	// Typography.
	$wp_customize->add_section( 'sia_typography', array( 'title' => __( 'Typography', 'sia-blog' ), 'panel' => 'sia_panel' ) );
	$add(
		'body_font',
		'sia_typography',
		__( 'Font family (Google Fonts name)', 'sia-blog' ),
		'text',
		array( 'description' => __( 'For example: Google Sans, Inter, Roboto, Hind Siliguri, Noto Sans Bengali.', 'sia-blog' ) )
	);
	$add( 'load_google_font', 'sia_typography', __( 'Load this font from Google Fonts', 'sia-blog' ), 'checkbox' );
	$add( 'font_size', 'sia_typography', __( 'Base font size (px)', 'sia-blog' ), 'number', array( 'input_attrs' => array( 'min' => 12, 'max' => 22 ) ) );
	$add( 'post_font_size', 'sia_typography', __( 'Post content font size (px)', 'sia-blog' ), 'number', array( 'input_attrs' => array( 'min' => 12, 'max' => 24 ) ) );

	// Layout.
	$wp_customize->add_section( 'sia_layout', array( 'title' => __( 'Layout', 'sia-blog' ), 'panel' => 'sia_panel' ) );
	$add( 'container_width', 'sia_layout', __( 'Container width (px)', 'sia-blog' ), 'number', array( 'input_attrs' => array( 'min' => 900, 'max' => 1600, 'step' => 10 ) ) );
	$add(
		'sidebar_position',
		'sia_layout',
		__( 'Sidebar position', 'sia-blog' ),
		'radio',
		array(
			'choices' => array(
				'right' => __( 'Right', 'sia-blog' ),
				'left'  => __( 'Left', 'sia-blog' ),
				'none'  => __( 'No sidebar', 'sia-blog' ),
			),
		)
	);
	$add( 'card_radius', 'sia_layout', __( 'Card corner radius (px)', 'sia-blog' ), 'number', array( 'input_attrs' => array( 'min' => 0, 'max' => 30 ) ) );
	$add( 'sticky_header', 'sia_layout', __( 'Sticky header', 'sia-blog' ), 'checkbox' );

	// Header.
	$wp_customize->add_section( 'sia_header', array( 'title' => __( 'Header', 'sia-blog' ), 'panel' => 'sia_panel', 'description' => __( 'Upload the logo under Site Identity.', 'sia-blog' ) ) );
	$add( 'show_site_title', 'sia_header', __( 'Show site title (when there is no logo)', 'sia-blog' ), 'checkbox' );
	$add( 'show_search', 'sia_header', __( 'Show search box', 'sia-blog' ), 'checkbox' );
	$add( 'search_placeholder', 'sia_header', __( 'Search placeholder', 'sia-blog' ) );
	$add(
		'header_menu_align',
		'sia_header',
		__( 'Header menu position', 'sia-blog' ),
		'radio',
		array(
			'description' => __( 'The desktop header menu sits between the logo and the search box. Choose it in Appearance > Menus (location: Header Menu).', 'sia-blog' ),
			'choices'     => array(
				'left'   => __( 'Left (next to the logo)', 'sia-blog' ),
				'center' => __( 'Center', 'sia-blog' ),
				'right'  => __( 'Right (next to the search box)', 'sia-blog' ),
			),
		)
	);
	$add( 'header_menu_width', 'sia_header', __( 'Show the header menu from this screen width (px)', 'sia-blog' ), 'number', array( 'description' => __( 'Below this width the header menu hides; the off-canvas menu is still there. Default 1024.', 'sia-blog' ), 'input_attrs' => array( 'min' => 768, 'max' => 1600, 'step' => 1 ) ) );

	// Off-canvas menu.
	$wp_customize->add_section( 'sia_offcanvas', array( 'title' => __( 'Sidebar Menu & Dark Mode', 'sia-blog' ), 'panel' => 'sia_panel', 'description' => __( 'Set the menu in Appearance > Menus (location: Off-canvas Sidebar Menu). Add Font Awesome classes such as "fa-solid fa-house" to a menu item\'s CSS Classes to show its icon.', 'sia-blog' ) ) );
	$add( 'menu_title', 'sia_offcanvas', __( 'Menu header title (empty = site title)', 'sia-blog' ) );
	$add( 'show_dark_toggle', 'sia_offcanvas', __( 'Show dark mode switch', 'sia-blog' ), 'checkbox' );
	$add( 'dark_toggle_label', 'sia_offcanvas', __( 'Dark mode label', 'sia-blog' ) );
	$add( 'default_dark', 'sia_offcanvas', __( 'Use dark mode by default', 'sia-blog' ), 'checkbox' );

	// Blog list.
	$wp_customize->add_section( 'sia_blog', array( 'title' => __( 'Blog / Archive', 'sia-blog' ), 'panel' => 'sia_panel' ) );
	$add( 'latest_title', 'sia_blog', __( 'Home post list title', 'sia-blog' ) );
	$add( 'list_show_excerpt', 'sia_blog', __( 'Show excerpt', 'sia-blog' ), 'checkbox' );
	$add( 'excerpt_length', 'sia_blog', __( 'Excerpt length (words)', 'sia-blog' ), 'number', array( 'input_attrs' => array( 'min' => 5, 'max' => 80 ) ) );
	$add( 'list_show_date', 'sia_blog', __( 'Show date', 'sia-blog' ), 'checkbox' );
	$add( 'list_show_category', 'sia_blog', __( 'Show category', 'sia-blog' ), 'checkbox' );
	$add( 'list_show_author', 'sia_blog', __( 'Show author name', 'sia-blog' ), 'checkbox' );
	$add(
		'pagination_type',
		'sia_blog',
		__( 'Pagination', 'sia-blog' ),
		'select',
		array(
			'choices' => array(
				'numbers'     => __( 'Numbers', 'sia-blog' ),
				'older-newer' => __( 'Older / Newer', 'sia-blog' ),
			),
		)
	);

	// Single post.
	$wp_customize->add_section( 'sia_single', array( 'title' => __( 'Single Post', 'sia-blog' ), 'panel' => 'sia_panel' ) );
	$add( 'show_breadcrumb', 'sia_single', __( 'Show breadcrumb', 'sia-blog' ), 'checkbox' );
	$add( 'show_author', 'sia_single', __( 'Show author', 'sia-blog' ), 'checkbox' );
	$add( 'show_date', 'sia_single', __( 'Show date', 'sia-blog' ), 'checkbox' );
	$add( 'show_share', 'sia_single', __( 'Show Share button', 'sia-blog' ), 'checkbox' );
	$add( 'show_copy', 'sia_single', __( 'Show Copy link button', 'sia-blog' ), 'checkbox' );
	$add( 'show_read_time', 'sia_single', __( 'Show reading time', 'sia-blog' ), 'checkbox' );
	$add( 'read_time_wpm', 'sia_single', __( 'Reading speed (words per minute)', 'sia-blog' ), 'number' );
	$add( 'show_featured_image', 'sia_single', __( 'Show featured image above content', 'sia-blog' ), 'checkbox' );
	$add( 'show_tags', 'sia_single', __( 'Show tags', 'sia-blog' ), 'checkbox' );
	$add( 'show_post_nav', 'sia_single', __( 'Show previous / next post', 'sia-blog' ), 'checkbox' );
	$add( 'show_author_box', 'sia_single', __( 'Show author box at the end of the post', 'sia-blog' ), 'checkbox', array( 'description' => __( 'Photo comes from Gravatar (or an avatar plugin); the bio from Users > Profile > Biographical Info.', 'sia-blog' ) ) );
	$add( 'author_box_title', 'sia_single', __( 'Author box title', 'sia-blog' ) );
	$add( 'author_box_link_text', 'sia_single', __( 'Author box button text', 'sia-blog' ) );
	$add( 'author_box_social', 'sia_single', __( 'Show the author\'s social links (from the user profile)', 'sia-blog' ), 'checkbox' );
	$add( 'no_comments_text', 'sia_single', __( 'Comments title when empty', 'sia-blog' ) );
	$add( 'comment_button_text', 'sia_single', __( 'Comment button text', 'sia-blog' ) );

	// Footer.
	$wp_customize->add_section( 'sia_footer', array( 'title' => __( 'Footer', 'sia-blog' ), 'panel' => 'sia_panel', 'description' => __( 'Footer columns are widget areas: Appearance > Widgets > Footer 1, 2, 3.', 'sia-blog' ) ) );
	$add(
		'footer_copyright',
		'sia_footer',
		__( 'Copyright text', 'sia-blog' ),
		'textarea',
		array(
			'description' => __( 'Use {year} for the current year and {site} for the site name link.', 'sia-blog' ),
			'transport'   => 'postMessage',
		)
	);
	$add( 'show_back_to_top', 'sia_footer', __( 'Show back to top button', 'sia-blog' ), 'checkbox' );

	// Performance.
	$wp_customize->add_section( 'sia_performance', array( 'title' => __( 'Performance', 'sia-blog' ), 'panel' => 'sia_panel' ) );
	$add( 'lazy_load', 'sia_performance', __( 'Lazy load images and iframes', 'sia-blog' ), 'checkbox', array( 'description' => __( 'Images load only when they scroll into view. Turn off if a caching or optimisation plugin already does this.', 'sia-blog' ) ) );

	// SEO.
	$wp_customize->add_section( 'sia_seo', array( 'title' => __( 'SEO', 'sia-blog' ), 'panel' => 'sia_panel', 'description' => __( 'Meta and Open Graph tags turn off by themselves when Yoast SEO, Rank Math, AIOSEO or SEOPress is active.', 'sia-blog' ) ) );
	$add( 'seo_enable', 'sia_seo', __( 'Add meta description & canonical', 'sia-blog' ), 'checkbox' );
	$add( 'seo_og', 'sia_seo', __( 'Add Open Graph & Twitter Card tags', 'sia-blog' ), 'checkbox' );
	$add( 'seo_schema', 'sia_seo', __( 'Add Schema.org structured data (JSON-LD)', 'sia-blog' ), 'checkbox' );
	$add( 'home_meta_desc', 'sia_seo', __( 'Home page meta description (empty = tagline)', 'sia-blog' ), 'textarea' );
	$add( 'twitter_username', 'sia_seo', __( 'X / Twitter username (without @)', 'sia-blog' ) );
	$add( 'default_og_image', 'sia_seo', __( 'Default share image', 'sia-blog' ), 'image' );
}
add_action( 'customize_register', 'sia_customize_register' );

/**
 * Live preview script.
 */
function sia_customize_preview_js() {
	wp_enqueue_script( 'sia-customizer', SIA_URI . '/assets/js/customizer.js', array( 'customize-preview' ), SIA_VERSION, true );
}
add_action( 'customize_preview_init', 'sia_customize_preview_js' );
