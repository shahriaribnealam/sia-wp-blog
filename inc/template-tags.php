<?php
/**
 * Template helper functions.
 *
 * @package SIA_Blog
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * CSS variables built from Customizer values.
 */
function sia_dynamic_css() {
	$c = array(
		'--primary'       => sia_opt( 'primary_color' ),
		'--primary-hover' => sia_opt( 'primary_hover' ),
		'--accent'        => sia_opt( 'accent_color' ),
		'--bg'            => sia_opt( 'bg_color' ),
		'--bg2'           => sia_opt( 'bg2_color' ),
		'--color'         => sia_opt( 'text_color' ),
		'--meta'          => sia_opt( 'meta_color' ),
		'--border'        => sia_opt( 'border_color' ),
	);
	$d = array(
		'--primary' => sia_opt( 'dark_primary' ),
		'--bg'      => sia_opt( 'dark_bg' ),
		'--bg2'     => sia_opt( 'dark_bg2' ),
		'--color'   => sia_opt( 'dark_text' ),
		'--accent'  => sia_opt( 'dark_accent' ),
	);
	$font = trim( (string) sia_opt( 'body_font' ) );
	$font = $font ? '"' . str_replace( array( '"', ';', '{', '}' ), '', $font ) . '", ' : '';

	$css = ':root{';
	foreach ( $c as $k => $v ) {
		$v = sanitize_hex_color( $v );
		if ( $v ) {
			$css .= $k . ':' . $v . ';';
		}
	}
	$css .= '--font:' . $font . 'arial, sans-serif;';
	$css .= '--fs:' . absint( sia_opt( 'font_size' ) ) . 'px;';
	$css .= '--post-fs:' . absint( sia_opt( 'post_font_size' ) ) . 'px;';
	$css .= '--container:' . absint( sia_opt( 'container_width' ) ) . 'px;';
	$css .= '--radius:' . absint( sia_opt( 'card_radius' ) ) . 'px;';
	$css .= '}';
	// Header menu shows only from the chosen width (desktop) upward.
	$hm = max( 768, absint( sia_opt( 'header_menu_width' ) ) );
	$css .= '@media (max-width:' . ( $hm - 1 ) . 'px){.header-nav{display:none!important}}';
	$css .= 'html.dark{';
	foreach ( $d as $k => $v ) {
		$v = sanitize_hex_color( $v );
		if ( $v ) {
			$css .= $k . ':' . $v . ';';
		}
	}
	$css .= '}';
	return $css;
}

/**
 * Estimated reading time in minutes.
 *
 * @param int|null $post_id Post ID.
 */
function sia_reading_time( $post_id = null ) {
	$content = get_post_field( 'post_content', $post_id );
	$words   = count( preg_split( '/\s+/u', trim( wp_strip_all_tags( strip_shortcodes( $content ) ) ), -1, PREG_SPLIT_NO_EMPTY ) );
	$wpm     = max( 50, absint( sia_opt( 'read_time_wpm' ) ) );
	return max( 1, (int) ceil( $words / $wpm ) );
}

/**
 * Print the first category link.
 */
function sia_first_category() {
	$cats = get_the_category();
	if ( empty( $cats ) ) {
		return;
	}
	printf(
		'<a class="meta-cat" href="%1$s"><i class="fa-regular fa-folder-open" aria-hidden="true"></i> %2$s</a>',
		esc_url( get_category_link( $cats[0]->term_id ) ),
		esc_html( $cats[0]->name )
	);
}

/**
 * Post thumbnail with a fallback (first image in the post content).
 *
 * @param string $size  Image size.
 * @param array  $attr  Attributes.
 * @param int    $post_id Post ID.
 */
function sia_thumbnail( $size = 'sia-thumb', $attr = array(), $post_id = null ) {
	$post_id = $post_id ? $post_id : get_the_ID();
	$attr    = wp_parse_args(
		$attr,
		array(
			'loading' => sia_loading(),
			'alt'     => the_title_attribute( array( 'echo' => false, 'post' => $post_id ) ),
		)
	);
	if ( has_post_thumbnail( $post_id ) ) {
		return get_the_post_thumbnail( $post_id, $size, $attr );
	}
	$content = get_post_field( 'post_content', $post_id );
	if ( preg_match( '/<img[^>]+src=["\']([^"\']+)["\']/i', $content, $m ) ) {
		return sprintf( '<img src="%1$s" alt="%2$s"%3$s decoding="async">', esc_url( $m[1] ), esc_attr( $attr['alt'] ), sia_loading_attr() );
	}
	return '<span class="no-thumb" aria-hidden="true"><i class="fa-regular fa-image"></i></span>';
}

/**
 * Image URL for a post (for SEO tags).
 *
 * @param int $post_id Post ID.
 */
function sia_post_image_url( $post_id ) {
	if ( has_post_thumbnail( $post_id ) ) {
		return get_the_post_thumbnail_url( $post_id, 'full' );
	}
	$content = get_post_field( 'post_content', $post_id );
	if ( preg_match( '/<img[^>]+src=["\']([^"\']+)["\']/i', $content, $m ) ) {
		return $m[1];
	}
	return sia_opt( 'default_og_image' );
}

/**
 * Breadcrumb for single posts and archives.
 */
function sia_breadcrumb() {
	if ( ! sia_opt( 'show_breadcrumb' ) || is_front_page() ) {
		return;
	}
	$items   = array();
	$items[] = array( home_url( '/' ), __( 'Home', 'sia-blog' ) );

	if ( is_single() ) {
		$cats = get_the_category();
		if ( $cats ) {
			$items[] = array( get_category_link( $cats[0]->term_id ), $cats[0]->name );
		}
	} elseif ( is_page() ) {
		$parents = array_reverse( get_post_ancestors( get_the_ID() ) );
		foreach ( $parents as $pid ) {
			$items[] = array( get_permalink( $pid ), get_the_title( $pid ) );
		}
		// Current page as the last (non-link) item: Home › Parent › This Page.
		$items[] = array( '', get_the_title( get_queried_object_id() ) );
	} elseif ( is_category() || is_tag() || is_tax() ) {
		$items[] = array( '', single_term_title( '', false ) );
	} elseif ( is_search() ) {
		$items[] = array( '', __( 'Search', 'sia-blog' ) );
	} elseif ( is_author() ) {
		$items[] = array( '', get_the_author_meta( 'display_name', (int) get_query_var( 'author' ) ) );
	} elseif ( is_archive() ) {
		$items[] = array( '', wp_strip_all_tags( get_the_archive_title() ) );
	}

	echo '<nav class="breadcrumb" aria-label="' . esc_attr__( 'Breadcrumb', 'sia-blog' ) . '"><ol>';
	$last = count( $items ) - 1;
	foreach ( $items as $i => $item ) {
		echo '<li>';
		if ( $item[0] && ( $i < $last || is_single() ) ) {
			echo '<a href="' . esc_url( $item[0] ) . '">' . esc_html( $item[1] ) . '</a>';
		} else {
			echo '<span aria-current="page">' . esc_html( $item[1] ) . '</span>';
		}
		echo '</li>';
	}
	echo '</ol></nav>';
}

/**
 * Single post meta row.
 */
function sia_single_meta() {
	echo '<div class="post-meta-row">';
	if ( sia_opt( 'show_author' ) ) {
		$author_id = (int) get_post_field( 'post_author', get_the_ID() );
		printf(
			'<span class="pm-item pm-author"><i class="fa-regular fa-user" aria-hidden="true"></i><a href="%1$s" rel="author">%2$s</a></span>',
			esc_url( get_author_posts_url( $author_id ) ),
			esc_html( sia_author_name( $author_id ) )
		);
	}
	if ( sia_opt( 'show_date' ) ) {
		printf(
			'<span class="pm-item"><i class="fa-regular fa-clock" aria-hidden="true"></i><time datetime="%1$s">%2$s</time></span>',
			esc_attr( get_the_date( DATE_W3C ) ),
			esc_html( get_the_date() )
		);
	}
	if ( sia_opt( 'show_share' ) ) {
		printf(
			'<button type="button" class="pm-item pm-btn js-share" data-title="%1$s" data-url="%2$s"><i class="fa-solid fa-share-nodes" aria-hidden="true"></i>%3$s</button>',
			esc_attr( get_the_title() ),
			esc_url( get_permalink() ),
			esc_html__( 'Share', 'sia-blog' )
		);
	}
	if ( sia_opt( 'show_copy' ) ) {
		printf(
			'<button type="button" class="pm-item pm-btn js-copy" data-url="%1$s"><i class="fa-solid fa-link" aria-hidden="true"></i><span>%2$s</span></button>',
			esc_url( wp_get_shortlink() ? wp_get_shortlink() : get_permalink() ),
			esc_html__( 'Copy', 'sia-blog' )
		);
	}
	if ( sia_opt( 'show_read_time' ) ) {
		printf(
			'<span class="pm-item"><i class="fa-regular fa-hourglass-half" aria-hidden="true"></i>%s</span>',
			/* translators: %d: minutes */
			esc_html( sprintf( _n( '%d min. to read', '%d min. to read', sia_reading_time(), 'sia-blog' ), sia_reading_time() ) )
		);
	}
	echo '</div>';
}

/**
 * Share popup (used when the browser has no native share).
 */
function sia_share_links() {
	$url   = rawurlencode( get_permalink() );
	$title = rawurlencode( get_the_title() );
	$nets  = array(
		'facebook' => array( 'fa-brands fa-facebook-f', 'https://www.facebook.com/sharer/sharer.php?u=' . $url ),
		'x'        => array( 'fa-brands fa-x-twitter', 'https://twitter.com/intent/tweet?url=' . $url . '&text=' . $title ),
		'linkedin' => array( 'fa-brands fa-linkedin-in', 'https://www.linkedin.com/sharing/share-offsite/?url=' . $url ),
		'whatsapp' => array( 'fa-brands fa-whatsapp', 'https://api.whatsapp.com/send?text=' . $title . '%20' . $url ),
		'telegram' => array( 'fa-brands fa-telegram', 'https://t.me/share/url?url=' . $url . '&text=' . $title ),
		'pinterest' => array( 'fa-brands fa-pinterest-p', 'https://pinterest.com/pin/create/button/?url=' . $url . '&description=' . $title ),
	);
	echo '<div class="share-pop" hidden><div class="share-box"><div class="share-head"><span>' . esc_html__( 'Share this post', 'sia-blog' ) . '</span><button type="button" class="share-close" aria-label="' . esc_attr__( 'Close', 'sia-blog' ) . '"><i class="fa-solid fa-xmark"></i></button></div><div class="share-list">';
	foreach ( $nets as $name => $n ) {
		printf(
			'<a class="share-%1$s" href="%2$s" target="_blank" rel="noopener nofollow" aria-label="%3$s"><i class="%4$s" aria-hidden="true"></i></a>',
			esc_attr( $name ),
			esc_url( $n[1] ),
			esc_attr( ucfirst( $name ) ),
			esc_attr( $n[0] )
		);
	}
	echo '</div></div></div>';
}

/**
 * Previous / next post navigation with thumbnails.
 */
function sia_post_navigation() {
	if ( ! sia_opt( 'show_post_nav' ) ) {
		return;
	}
	$prev = get_previous_post();
	$next = get_next_post();
	if ( ! $prev && ! $next ) {
		return;
	}
	echo '<nav class="post-nav card" aria-label="' . esc_attr__( 'Post navigation', 'sia-blog' ) . '">';
	if ( $prev ) {
		printf(
			'<a class="pn-item pn-prev" href="%1$s" rel="prev"><span class="pn-thumb">%2$s</span><span class="pn-text"><small>%3$s</small><span class="pn-title">%4$s</span></span></a>',
			esc_url( get_permalink( $prev ) ),
			sia_thumbnail( 'sia-small', array(), $prev->ID ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			esc_html__( 'Previous', 'sia-blog' ),
			esc_html( get_the_title( $prev ) )
		);
	} else {
		echo '<span class="pn-item"></span>';
	}
	if ( $next ) {
		printf(
			'<a class="pn-item pn-next" href="%1$s" rel="next"><span class="pn-text"><small>%3$s</small><span class="pn-title">%4$s</span></span><span class="pn-thumb">%2$s</span></a>',
			esc_url( get_permalink( $next ) ),
			sia_thumbnail( 'sia-small', array(), $next->ID ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			esc_html__( 'Next', 'sia-blog' ),
			esc_html( get_the_title( $next ) )
		);
	}
	echo '</nav>';
}

/**
 * Numbered pagination.
 */
function sia_pagination() {
	if ( 'older-newer' === sia_opt( 'pagination_type' ) ) {
		$links = get_the_posts_navigation(
			array(
				'prev_text' => '<i class="fa-solid fa-arrow-left"></i> ' . __( 'Older Posts', 'sia-blog' ),
				'next_text' => __( 'Newer Posts', 'sia-blog' ) . ' <i class="fa-solid fa-arrow-right"></i>',
			)
		);
	} else {
		$links = get_the_posts_pagination(
			array(
				'mid_size'  => 1,
				'prev_text' => '<i class="fa-solid fa-angle-left" aria-hidden="true"></i><span class="screen-reader-text">' . __( 'Previous', 'sia-blog' ) . '</span>',
				'next_text' => '<span class="screen-reader-text">' . __( 'Next', 'sia-blog' ) . '</span><i class="fa-solid fa-angle-right" aria-hidden="true"></i>',
			)
		);
	}
	echo $links; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}

/**
 * Count post views (used by the Popular Posts widget).
 */
function sia_count_views() {
	if ( ! is_singular( 'post' ) || is_preview() || is_user_logged_in() ) {
		return;
	}
	$ua = isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';
	if ( preg_match( '/bot|crawl|spider|slurp|preview/i', $ua ) ) {
		return;
	}
	$id    = get_queried_object_id();
	$views = (int) get_post_meta( $id, 'sia_views', true );
	update_post_meta( $id, 'sia_views', $views + 1 );
}
add_action( 'wp', 'sia_count_views' );

/**
 * Replace {year} and {site} in the copyright text.
 */
function sia_copyright() {
	$text = (string) sia_opt( 'footer_copyright' );
	$text = str_replace(
		array( '{year}', '{site}' ),
		array( wp_date( 'Y' ), '<a href="' . esc_url( home_url( '/' ) ) . '">' . esc_html( get_bloginfo( 'name' ) ) . '</a>' ),
		$text
	);
	return wp_kses_post( $text );
}

/**
 * Widget-style section title.
 *
 * @param string $title Title.
 * @param string $tag   HTML tag.
 */
function sia_section_title( $title, $tag = 'h2' ) {
	if ( '' === trim( (string) $title ) ) {
		return;
	}
	$tag = tag_escape( $tag );
	echo '<div class="title-wrap"><' . $tag . ' class="title">' . esc_html( $title ) . '</' . $tag . '></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}

/**
 * Author display name with fallbacks (display name > nickname > login).
 *
 * @param int $user_id User ID.
 */
function sia_author_name( $user_id ) {
	$user = get_userdata( $user_id );
	if ( ! $user ) {
		return get_bloginfo( 'name' );
	}
	foreach ( array( 'display_name', 'nickname', 'user_login' ) as $field ) {
		if ( ! empty( $user->$field ) ) {
			return $user->$field;
		}
	}
	return get_bloginfo( 'name' );
}

/**
 * Author link for post lists.
 */
function sia_list_author() {
	$author_id = (int) get_post_field( 'post_author', get_the_ID() );
	printf(
		'<a class="meta-author" href="%1$s" rel="author"><i class="fa-regular fa-user" aria-hidden="true"></i> %2$s</a>',
		esc_url( get_author_posts_url( $author_id ) ),
		esc_html( sia_author_name( $author_id ) )
	);
}

/**
 * Social links from the author's profile.
 *
 * @param int $user_id User ID.
 */
function sia_author_social( $user_id ) {
	$nets = array(
		'user_url'      => array( 'fa-solid fa-globe', __( 'Website', 'sia-blog' ) ),
		'sia_facebook'  => array( 'fa-brands fa-facebook-f', 'Facebook' ),
		'sia_x'         => array( 'fa-brands fa-x-twitter', 'X' ),
		'sia_linkedin'  => array( 'fa-brands fa-linkedin-in', 'LinkedIn' ),
		'sia_instagram' => array( 'fa-brands fa-instagram', 'Instagram' ),
		'sia_youtube'   => array( 'fa-brands fa-youtube', 'YouTube' ),
		'sia_github'    => array( 'fa-brands fa-github', 'GitHub' ),
	);
	$out = '';
	foreach ( $nets as $key => $n ) {
		$url = get_the_author_meta( $key, $user_id );
		if ( $url ) {
			$out .= sprintf(
				'<a href="%1$s" target="_blank" rel="noopener nofollow" aria-label="%2$s"><i class="%3$s" aria-hidden="true"></i></a>',
				esc_url( $url ),
				esc_attr( $n[1] ),
				esc_attr( $n[0] )
			);
		}
	}
	return $out ? '<div class="author-social">' . $out . '</div>' : '';
}

/**
 * Author box: photo, name, bio, link to all of the author's posts.
 *
 * @param int  $user_id    User ID.
 * @param bool $is_archive True on the author archive page (no "view all" link, name as H1).
 */
function sia_author_box( $user_id = 0, $is_archive = false ) {
	$user_id = $user_id ? (int) $user_id : (int) get_post_field( 'post_author', get_the_ID() );
	if ( ! $user_id || ! get_userdata( $user_id ) ) {
		return;
	}
	$name  = sia_author_name( $user_id );
	$url   = get_author_posts_url( $user_id );
	$bio   = get_the_author_meta( 'description', $user_id );
	$count = count_user_posts( $user_id, 'post', true );
	$img   = get_avatar(
		$user_id,
		96,
		'',
		$name,
		array(
			'class'   => 'author-avatar',
			'loading' => sia_loading(),
		)
	);

	echo '<section class="card author-box" aria-label="' . esc_attr__( 'About the author', 'sia-blog' ) . '">';
	if ( ! $is_archive ) {
		sia_section_title( sia_opt( 'author_box_title' ), 'h2' );
	}
	echo '<div class="author-inner">';
	if ( $is_archive ) {
		echo '<div class="author-photo">' . $img . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	} else {
		echo '<a class="author-photo" href="' . esc_url( $url ) . '" tabindex="-1" aria-hidden="true">' . $img . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
	echo '<div class="author-info">';
	if ( $is_archive ) {
		echo '<h1 class="author-name">' . esc_html( $name ) . '</h1>';
	} else {
		echo '<h3 class="author-name"><a href="' . esc_url( $url ) . '" rel="author">' . esc_html( $name ) . '</a></h3>';
	}
	printf(
		'<p class="author-count"><i class="fa-regular fa-file-lines" aria-hidden="true"></i> %s</p>',
		/* translators: %s: number of posts */
		esc_html( sprintf( _n( '%s Post', '%s Posts', $count, 'sia-blog' ), number_format_i18n( $count ) ) )
	);
	if ( $bio ) {
		echo '<p class="author-bio">' . wp_kses_post( nl2br( $bio ) ) . '</p>';
	}
	echo '<div class="author-actions">';
	if ( ! $is_archive ) {
		echo '<a class="btn btn-sm" href="' . esc_url( $url ) . '">' . esc_html( sia_opt( 'author_box_link_text' ) ) . ' <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>';
	}
	if ( sia_opt( 'author_box_social' ) ) {
		echo sia_author_social( $user_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
	echo '</div></div></div></section>';
}
