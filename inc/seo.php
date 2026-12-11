<?php
/**
 * Built-in SEO: meta description, canonical, Open Graph, Twitter Card and JSON-LD.
 * Steps aside automatically when a dedicated SEO plugin is active.
 *
 * @package SIA_Blog
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Is an SEO plugin active?
 */
function sia_seo_plugin_active() {
	return defined( 'WPSEO_VERSION' ) || class_exists( 'RankMath' ) || defined( 'AIOSEO_VERSION' ) || defined( 'SEOPRESS_VERSION' ) || defined( 'THE_SEO_FRAMEWORK_VERSION' );
}

/**
 * Meta description for the current page.
 */
function sia_meta_description() {
	if ( is_singular() ) {
		$post = get_queried_object();
		$desc = has_excerpt( $post ) ? $post->post_excerpt : $post->post_content;
	} elseif ( is_front_page() || is_home() ) {
		$desc = sia_opt( 'home_meta_desc' ) ? sia_opt( 'home_meta_desc' ) : get_bloginfo( 'description' );
	} elseif ( is_category() || is_tag() || is_tax() ) {
		$desc = term_description();
		if ( ! $desc ) {
			/* translators: %s: term name */
			$desc = sprintf( __( 'Posts about %s', 'sia-blog' ), single_term_title( '', false ) );
		}
	} elseif ( is_author() ) {
		$desc = get_the_author_meta( 'description', (int) get_query_var( 'author' ) );
	} else {
		$desc = get_bloginfo( 'description' );
	}
	$desc = wp_strip_all_tags( strip_shortcodes( (string) $desc ), true );
	return wp_trim_words( $desc, 30, '…' );
}

/**
 * Canonical URL for non-singular pages (WordPress handles singular ones).
 */
function sia_canonical() {
	if ( is_singular() ) {
		return '';
	}
	$paged = max( 1, (int) get_query_var( 'paged' ) );
	if ( is_front_page() || is_home() ) {
		$url = is_home() && ! is_front_page() ? get_permalink( get_option( 'page_for_posts' ) ) : home_url( '/' );
	} elseif ( is_category() || is_tag() || is_tax() ) {
		$url = get_term_link( get_queried_object() );
	} elseif ( is_author() ) {
		$url = get_author_posts_url( (int) get_query_var( 'author' ) );
	} else {
		return '';
	}
	if ( is_wp_error( $url ) ) {
		return '';
	}
	if ( $paged > 1 ) {
		$url = trailingslashit( $url ) . user_trailingslashit( 'page/' . $paged, 'paged' );
	}
	return $url;
}

/**
 * Print meta tags in <head>.
 */
function sia_seo_head() {
	if ( sia_seo_plugin_active() ) {
		return;
	}

	if ( is_search() || is_404() ) {
		echo '<meta name="robots" content="noindex, follow">' . "\n";
	}

	$desc = sia_meta_description();
	if ( sia_opt( 'seo_enable' ) ) {
		if ( $desc ) {
			echo '<meta name="description" content="' . esc_attr( $desc ) . '">' . "\n";
		}
		$canonical = sia_canonical();
		if ( $canonical ) {
			echo '<link rel="canonical" href="' . esc_url( $canonical ) . '">' . "\n";
		}
	}

	if ( sia_opt( 'seo_og' ) ) {
		$is_post = is_singular();
		$title   = $is_post ? single_post_title( '', false ) : wp_get_document_title();
		$url     = $is_post ? get_permalink() : ( sia_canonical() ? sia_canonical() : home_url( add_query_arg( array() ) ) );
		$image   = $is_post ? sia_post_image_url( get_queried_object_id() ) : sia_opt( 'default_og_image' );
		if ( ! $image && has_custom_logo() ) {
			$image = wp_get_attachment_image_url( get_theme_mod( 'custom_logo' ), 'full' );
		}
		$tags = array(
			'og:locale'      => get_locale(),
			'og:type'        => is_single() ? 'article' : 'website',
			'og:site_name'   => get_bloginfo( 'name' ),
			'og:title'       => $title,
			'og:description' => $desc,
			'og:url'         => $url,
			'og:image'       => $image,
		);
		foreach ( $tags as $p => $c ) {
			if ( $c ) {
				echo '<meta property="' . esc_attr( $p ) . '" content="' . esc_attr( $c ) . '">' . "\n";
			}
		}
		if ( is_single() ) {
			echo '<meta property="article:published_time" content="' . esc_attr( get_the_date( DATE_W3C ) ) . '">' . "\n";
			echo '<meta property="article:modified_time" content="' . esc_attr( get_the_modified_date( DATE_W3C ) ) . '">' . "\n";
		}
		echo '<meta name="twitter:card" content="' . ( $image ? 'summary_large_image' : 'summary' ) . '">' . "\n";
		$tw = ltrim( (string) sia_opt( 'twitter_username' ), '@' );
		if ( $tw ) {
			echo '<meta name="twitter:site" content="@' . esc_attr( $tw ) . '">' . "\n";
		}
	}
}
add_action( 'wp_head', 'sia_seo_head', 2 );

/**
 * JSON-LD structured data.
 */
function sia_schema() {
	if ( ! sia_opt( 'seo_schema' ) || sia_seo_plugin_active() ) {
		return;
	}
	$graph = array();
	$logo  = has_custom_logo() ? wp_get_attachment_image_url( get_theme_mod( 'custom_logo' ), 'full' ) : '';

	if ( is_front_page() || is_home() ) {
		$graph[] = array(
			'@type'           => 'WebSite',
			'@id'             => home_url( '/#website' ),
			'url'             => home_url( '/' ),
			'name'            => get_bloginfo( 'name' ),
			'description'     => get_bloginfo( 'description' ),
			'inLanguage'      => get_bloginfo( 'language' ),
			'potentialAction' => array(
				'@type'       => 'SearchAction',
				'target'      => array(
					'@type'       => 'EntryPoint',
					'urlTemplate' => home_url( '/?s={search_term_string}' ),
				),
				'query-input' => 'required name=search_term_string',
			),
		);
	}

	if ( is_single() ) {
		$post    = get_queried_object();
		$image   = sia_post_image_url( $post->ID );
		$article = array(
			'@type'            => 'BlogPosting',
			'@id'              => get_permalink( $post ) . '#article',
			'mainEntityOfPage' => get_permalink( $post ),
			'headline'         => wp_strip_all_tags( get_the_title( $post ) ),
			'description'      => sia_meta_description(),
			'datePublished'    => get_the_date( DATE_W3C, $post ),
			'dateModified'     => get_the_modified_date( DATE_W3C, $post ),
			'author'           => array(
				'@type' => 'Person',
				'name'  => get_the_author_meta( 'display_name', $post->post_author ),
				'url'   => get_author_posts_url( $post->post_author ),
			),
			'publisher'        => array(
				'@type' => 'Organization',
				'name'  => get_bloginfo( 'name' ),
				'url'   => home_url( '/' ),
			),
			'inLanguage'       => get_bloginfo( 'language' ),
			'wordCount'        => str_word_count( wp_strip_all_tags( $post->post_content ) ),
		);
		if ( $image ) {
			$article['image'] = $image;
		}
		if ( $logo ) {
			$article['publisher']['logo'] = array(
				'@type' => 'ImageObject',
				'url'   => $logo,
			);
		}
		$graph[] = $article;
	}

	if ( ( is_single() || is_page() ) && sia_opt( 'show_breadcrumb' ) ) {
		$items = array(
			array(
				'@type'    => 'ListItem',
				'position' => 1,
				'name'     => __( 'Home', 'sia-blog' ),
				'item'     => home_url( '/' ),
			),
		);
		if ( is_single() ) {
			$cats = get_the_category();
			if ( $cats ) {
				$items[] = array(
					'@type'    => 'ListItem',
					'position' => 2,
					'name'     => $cats[0]->name,
					'item'     => get_category_link( $cats[0]->term_id ),
				);
			}
		}
		$items[] = array(
			'@type'    => 'ListItem',
			'position' => count( $items ) + 1,
			'name'     => wp_strip_all_tags( get_the_title() ),
			'item'     => get_permalink(),
		);
		$graph[] = array(
			'@type'           => 'BreadcrumbList',
			'itemListElement' => $items,
		);
	}

	if ( empty( $graph ) ) {
		return;
	}
	echo '<script type="application/ld+json">' . wp_json_encode(
		array(
			'@context' => 'https://schema.org',
			'@graph'   => $graph,
		),
		JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG
	) . "</script>\n";
}
add_action( 'wp_head', 'sia_schema', 20 );
