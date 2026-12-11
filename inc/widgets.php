<?php
/**
 * Widget areas and custom widgets (Appearance > Widgets).
 *
 * @package SIA_Blog
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Register widget areas.
 */
function sia_widgets_init() {
	$card = array(
		'before_widget' => '<section id="%1$s" class="widget card %2$s">',
		'after_widget'  => '</section>',
		'before_title'  => '<div class="title-wrap"><h2 class="title">',
		'after_title'   => '</h2></div>',
	);
	$plain = array(
		'before_widget' => '<section id="%1$s" class="widget %2$s">',
		'after_widget'  => '</section>',
		'before_title'  => '<div class="title-wrap"><h2 class="title">',
		'after_title'   => '</h2></div>',
	);

	$areas = array(
		'home-top'       => array( __( 'Home: Top (Featured Posts)', 'sia-blog' ), __( 'Shown above the post list on the home page. Put the "SIA: Posts Slider" widget here.', 'sia-blog' ), $card ),
		'home-content'   => array( __( 'Home: Before Post List', 'sia-blog' ), __( 'Shown between the featured posts and the latest posts on the home page (banner, ads).', 'sia-blog' ), $card ),
		'content-bottom' => array( __( 'Content Bottom', 'sia-blog' ), __( 'Shown below the main content on every page (ads, banners).', 'sia-blog' ), $card ),
		'after-post'     => array( __( 'Single Post: After Content', 'sia-blog' ), __( 'Shown below the comments on single posts.', 'sia-blog' ), $card ),
		'sidebar-top'    => array( __( 'Sidebar: Top', 'sia-blog' ), __( 'Top of the sidebar (profile banner, image).', 'sia-blog' ), $card ),
		'sidebar-1'      => array( __( 'Sidebar: Main', 'sia-blog' ), __( 'Main sidebar (Popular Posts, Categories, ads).', 'sia-blog' ), $card ),
		'sidebar-bottom' => array( __( 'Sidebar: Bottom (sticky)', 'sia-blog' ), __( 'Bottom of the sidebar. Stays visible while scrolling on desktop.', 'sia-blog' ), $card ),
		'offcanvas'      => array( __( 'Off-canvas Menu: Below Menu', 'sia-blog' ), __( 'Shown in the slide-out menu, below the navigation menu.', 'sia-blog' ), $plain ),
		'footer-1'       => array( __( 'Footer 1', 'sia-blog' ), __( 'First footer column (About Me).', 'sia-blog' ), $plain ),
		'footer-2'       => array( __( 'Footer 2', 'sia-blog' ), __( 'Second footer column (Follow Me).', 'sia-blog' ), $plain ),
		'footer-3'       => array( __( 'Footer 3', 'sia-blog' ), __( 'Third footer column (Pages). Menus here get numbers.', 'sia-blog' ), $plain ),
	);

	foreach ( $areas as $id => $a ) {
		register_sidebar(
			array_merge(
				$a[2],
				array(
					'id'          => $id,
					'name'        => $a[0],
					'description' => $a[1],
				)
			)
		);
	}

	register_widget( 'SIA_Posts_Slider_Widget' );
	register_widget( 'SIA_Popular_Posts_Widget' );
	register_widget( 'SIA_Categories_Widget' );
	register_widget( 'SIA_Social_Widget' );
	register_widget( 'SIA_About_Widget' );
	register_widget( 'SIA_Banner_Widget' );
}
add_action( 'widgets_init', 'sia_widgets_init' );

/**
 * Admin scripts for the media picker in widgets.
 *
 * @param string $hook Page hook.
 */
function sia_widget_admin_scripts( $hook ) {
	if ( in_array( $hook, array( 'widgets.php', 'customize.php' ), true ) ) {
		wp_enqueue_media();
		wp_enqueue_script( 'sia-widget-admin', SIA_URI . '/assets/js/widget-admin.js', array( 'jquery' ), SIA_VERSION, true );
	}
}
add_action( 'admin_enqueue_scripts', 'sia_widget_admin_scripts' );

/**
 * Shared post query for the post widgets.
 *
 * @param array $i Instance.
 */
function sia_widget_query( $i ) {
	$args = array(
		'post_type'           => 'post',
		'posts_per_page'      => max( 1, absint( $i['count'] ) ),
		'ignore_sticky_posts' => true,
		'no_found_rows'       => true,
		'post_status'         => 'publish',
	);
	if ( ! empty( $i['category'] ) ) {
		$args['cat'] = absint( $i['category'] );
	}
	switch ( $i['orderby'] ) {
		case 'views':
			// Posts with no views yet still show up after the viewed ones.
			$args['meta_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
				'relation' => 'OR',
				'views'    => array(
					'key'  => 'sia_views',
					'type' => 'NUMERIC',
				),
				array(
					'key'     => 'sia_views',
					'compare' => 'NOT EXISTS',
				),
			);
			$args['orderby']    = array(
				'views' => 'DESC',
				'date'  => 'DESC',
			);
			break;
		case 'comments':
			$args['orderby'] = 'comment_count';
			break;
		case 'random':
			$args['orderby'] = 'rand';
			break;
		case 'sticky':
			$sticky           = get_option( 'sticky_posts' );
			$args['post__in'] = $sticky ? $sticky : array( 0 );
			break;
		default:
			$args['orderby'] = 'date';
	}
	if ( ! empty( $i['period'] ) && 'all' !== $i['period'] ) {
		$map                = array(
			'week'  => '1 week ago',
			'month' => '1 month ago',
			'year'  => '1 year ago',
		);
		$args['date_query'] = array( array( 'after' => $map[ $i['period'] ] ) );
	}
	$q = new WP_Query( $args );
	// Fall back to all time if the chosen period has no posts.
	if ( ! $q->have_posts() && isset( $args['date_query'] ) ) {
		unset( $args['date_query'] );
		$q = new WP_Query( $args );
	}
	return $q;
}

/**
 * Base class with small form helpers.
 */
abstract class SIA_Widget_Base extends WP_Widget {

	/**
	 * Default values.
	 *
	 * @var array
	 */
	protected $defaults = array();

	/**
	 * Merge defaults.
	 *
	 * @param array $instance Instance.
	 */
	protected function args( $instance ) {
		return wp_parse_args( (array) $instance, $this->defaults );
	}

	/**
	 * Text field.
	 *
	 * @param array  $i     Instance.
	 * @param string $key   Key.
	 * @param string $label Label.
	 * @param string $type  Input type.
	 */
	protected function field( $i, $key, $label, $type = 'text' ) {
		printf(
			'<p><label for="%1$s">%2$s</label><input class="widefat" id="%1$s" name="%3$s" type="%4$s" value="%5$s"></p>',
			esc_attr( $this->get_field_id( $key ) ),
			esc_html( $label ),
			esc_attr( $this->get_field_name( $key ) ),
			esc_attr( $type ),
			esc_attr( $i[ $key ] )
		);
	}

	/**
	 * Checkbox.
	 *
	 * @param array  $i     Instance.
	 * @param string $key   Key.
	 * @param string $label Label.
	 */
	protected function check( $i, $key, $label ) {
		printf(
			'<p><input class="checkbox" type="checkbox" id="%1$s" name="%2$s" value="1" %3$s> <label for="%1$s">%4$s</label></p>',
			esc_attr( $this->get_field_id( $key ) ),
			esc_attr( $this->get_field_name( $key ) ),
			checked( ! empty( $i[ $key ] ), true, false ),
			esc_html( $label )
		);
	}

	/**
	 * Select.
	 *
	 * @param array  $i       Instance.
	 * @param string $key     Key.
	 * @param string $label   Label.
	 * @param array  $choices Choices.
	 */
	protected function select( $i, $key, $label, $choices ) {
		printf( '<p><label for="%1$s">%2$s</label><select class="widefat" id="%1$s" name="%3$s">', esc_attr( $this->get_field_id( $key ) ), esc_html( $label ), esc_attr( $this->get_field_name( $key ) ) );
		foreach ( $choices as $v => $l ) {
			printf( '<option value="%1$s" %2$s>%3$s</option>', esc_attr( $v ), selected( (string) $i[ $key ], (string) $v, false ), esc_html( $l ) );
		}
		echo '</select></p>';
	}

	/**
	 * Category dropdown.
	 *
	 * @param array $i Instance.
	 */
	protected function category( $i ) {
		$choices = array( 0 => __( 'All categories', 'sia-blog' ) );
		foreach ( get_categories( array( 'hide_empty' => false ) ) as $cat ) {
			$choices[ $cat->term_id ] = $cat->name;
		}
		$this->select( $i, 'category', __( 'Category', 'sia-blog' ), $choices );
	}

	/**
	 * Order choices.
	 */
	protected function order_choices() {
		return array(
			'date'     => __( 'Latest', 'sia-blog' ),
			'views'    => __( 'Most viewed', 'sia-blog' ),
			'comments' => __( 'Most commented', 'sia-blog' ),
			'random'   => __( 'Random', 'sia-blog' ),
			'sticky'   => __( 'Sticky posts only', 'sia-blog' ),
		);
	}

	/**
	 * Period choices.
	 */
	protected function period_choices() {
		return array(
			'all'   => __( 'All time', 'sia-blog' ),
			'week'  => __( 'Last 7 days', 'sia-blog' ),
			'month' => __( 'Last 30 days', 'sia-blog' ),
			'year'  => __( 'Last 12 months', 'sia-blog' ),
		);
	}

	/**
	 * Sanitize a whole instance by default types.
	 *
	 * @param array $new New.
	 * @param array $old Old.
	 */
	public function update( $new, $old ) {
		$out = array();
		foreach ( $this->defaults as $k => $def ) {
			if ( is_bool( $def ) ) {
				$out[ $k ] = ! empty( $new[ $k ] );
			} elseif ( is_int( $def ) ) {
				$out[ $k ] = isset( $new[ $k ] ) ? absint( $new[ $k ] ) : $def;
			} elseif ( false !== strpos( $k, 'url' ) || false !== strpos( $k, 'image' ) ) {
				$out[ $k ] = isset( $new[ $k ] ) ? esc_url_raw( $new[ $k ] ) : '';
			} elseif ( 'text' === $k ) {
				$out[ $k ] = isset( $new[ $k ] ) ? wp_kses_post( $new[ $k ] ) : '';
			} else {
				$out[ $k ] = isset( $new[ $k ] ) ? sanitize_text_field( $new[ $k ] ) : '';
			}
		}
		return $out;
	}

	/**
	 * Print title.
	 *
	 * @param array $args Sidebar args.
	 * @param array $i    Instance.
	 */
	protected function title( $args, $i ) {
		$title = apply_filters( 'widget_title', $i['title'], $i, $this->id_base );
		if ( $title ) {
			echo $args['before_title'] . esc_html( $title ) . $args['after_title']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
	}
}

/**
 * Featured posts slider.
 */
class SIA_Posts_Slider_Widget extends SIA_Widget_Base {

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->defaults = array(
			'title'    => __( 'Featured Posts', 'sia-blog' ),
			'count'    => 8,
			'orderby'  => 'views',
			'period'   => 'all',
			'category' => 0,
			'per_view' => 4,
			'autoplay' => true,
		);
		parent::__construct( 'sia_posts_slider', __( 'SIA: Posts Slider', 'sia-blog' ), array( 'description' => __( 'Featured posts carousel with thumbnails and dots.', 'sia-blog' ), 'customize_selective_refresh' => true ) );
	}

	/**
	 * Output.
	 *
	 * @param array $args     Args.
	 * @param array $instance Instance.
	 */
	public function widget( $args, $instance ) {
		$i = $this->args( $instance );
		$q = sia_widget_query( $i );
		if ( ! $q->have_posts() ) {
			return;
		}
		echo $args['before_widget']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		$this->title( $args, $i );
		printf( '<div class="sia-slider" data-autoplay="%1$s" style="--per-view:%2$d"><div class="slider-track">', $i['autoplay'] ? '1' : '0', max( 1, min( 6, absint( $i['per_view'] ) ) ) );
		while ( $q->have_posts() ) {
			$q->the_post();
			printf(
				'<article class="slide"><a class="slide-thumb" href="%1$s" tabindex="-1" aria-hidden="true">%2$s</a><h3 class="slide-title"><a href="%1$s">%3$s</a></h3></article>',
				esc_url( get_permalink() ),
				sia_thumbnail( 'sia-thumb' ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				esc_html( get_the_title() )
			);
		}
		wp_reset_postdata();
		echo '</div><div class="slider-dots" role="tablist"></div></div>';
		echo $args['after_widget']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/**
	 * Form.
	 *
	 * @param array $instance Instance.
	 */
	public function form( $instance ) {
		$i = $this->args( $instance );
		$this->field( $i, 'title', __( 'Title', 'sia-blog' ) );
		$this->field( $i, 'count', __( 'Number of posts', 'sia-blog' ), 'number' );
		$this->select( $i, 'orderby', __( 'Show', 'sia-blog' ), $this->order_choices() );
		$this->select( $i, 'period', __( 'Time range', 'sia-blog' ), $this->period_choices() );
		$this->category( $i );
		$this->field( $i, 'per_view', __( 'Posts visible at once (desktop)', 'sia-blog' ), 'number' );
		$this->check( $i, 'autoplay', __( 'Autoplay', 'sia-blog' ) );
	}
}

/**
 * Popular / recent posts list with thumbnails.
 */
class SIA_Popular_Posts_Widget extends SIA_Widget_Base {

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->defaults = array(
			'title'         => __( 'Popular Posts', 'sia-blog' ),
			'count'         => 4,
			'orderby'       => 'views',
			'period'        => 'all',
			'category'      => 0,
			'show_thumb'    => true,
			'show_date'     => true,
			'show_comments' => true,
			'show_excerpt'  => false,
		);
		parent::__construct( 'sia_popular_posts', __( 'SIA: Popular / Recent Posts', 'sia-blog' ), array( 'description' => __( 'Post list with thumbnails, date and comment count.', 'sia-blog' ), 'customize_selective_refresh' => true ) );
	}

	/**
	 * Output.
	 *
	 * @param array $args     Args.
	 * @param array $instance Instance.
	 */
	public function widget( $args, $instance ) {
		$i = $this->args( $instance );
		$q = sia_widget_query( $i );
		if ( ! $q->have_posts() ) {
			return;
		}
		echo $args['before_widget']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		$this->title( $args, $i );
		echo '<ul class="pp-list">';
		while ( $q->have_posts() ) {
			$q->the_post();
			echo '<li class="pp-item">';
			if ( $i['show_thumb'] ) {
				printf( '<a class="pp-thumb" href="%1$s" tabindex="-1" aria-hidden="true">%2$s</a>', esc_url( get_permalink() ), sia_thumbnail( 'sia-small' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			}
			echo '<div class="pp-body">';
			printf( '<h3 class="pp-title"><a href="%1$s">%2$s</a></h3>', esc_url( get_permalink() ), esc_html( get_the_title() ) );
			if ( $i['show_excerpt'] ) {
				echo '<p class="pp-excerpt">' . esc_html( wp_trim_words( get_the_excerpt(), 12 ) ) . '</p>';
			}
			if ( $i['show_date'] || $i['show_comments'] ) {
				echo '<div class="meta">';
				if ( $i['show_date'] ) {
					printf( '<span><i class="fa-regular fa-clock" aria-hidden="true"></i><time datetime="%1$s">%2$s</time></span>', esc_attr( get_the_date( DATE_W3C ) ), esc_html( get_the_date() ) );
				}
				if ( $i['show_comments'] ) {
					printf( '<span><i class="fa-regular fa-comment-dots" aria-hidden="true"></i>%s</span>', esc_html( number_format_i18n( get_comments_number() ) ) );
				}
				echo '</div>';
			}
			echo '</div></li>';
		}
		wp_reset_postdata();
		echo '</ul>';
		echo $args['after_widget']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/**
	 * Form.
	 *
	 * @param array $instance Instance.
	 */
	public function form( $instance ) {
		$i = $this->args( $instance );
		$this->field( $i, 'title', __( 'Title', 'sia-blog' ) );
		$this->field( $i, 'count', __( 'Number of posts', 'sia-blog' ), 'number' );
		$this->select( $i, 'orderby', __( 'Show', 'sia-blog' ), $this->order_choices() );
		$this->select( $i, 'period', __( 'Time range', 'sia-blog' ), $this->period_choices() );
		$this->category( $i );
		$this->check( $i, 'show_thumb', __( 'Show thumbnail', 'sia-blog' ) );
		$this->check( $i, 'show_date', __( 'Show date', 'sia-blog' ) );
		$this->check( $i, 'show_comments', __( 'Show comment count', 'sia-blog' ) );
		$this->check( $i, 'show_excerpt', __( 'Show short excerpt', 'sia-blog' ) );
	}
}

/**
 * Categories with folder icons and counts.
 */
class SIA_Categories_Widget extends SIA_Widget_Base {

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->defaults = array(
			'title'      => __( 'Categories', 'sia-blog' ),
			'show_count' => true,
			'orderby'    => 'name',
			'number'     => 0,
		);
		parent::__construct( 'sia_categories', __( 'SIA: Categories', 'sia-blog' ), array( 'description' => __( 'Category list with folder icons and post counts.', 'sia-blog' ), 'customize_selective_refresh' => true ) );
	}

	/**
	 * Output.
	 *
	 * @param array $args     Args.
	 * @param array $instance Instance.
	 */
	public function widget( $args, $instance ) {
		$i    = $this->args( $instance );
		$cats = get_categories(
			array(
				'orderby'    => in_array( $i['orderby'], array( 'name', 'count' ), true ) ? $i['orderby'] : 'name',
				'order'      => 'count' === $i['orderby'] ? 'DESC' : 'ASC',
				'hide_empty' => true,
				'number'     => absint( $i['number'] ),
			)
		);
		if ( empty( $cats ) ) {
			return;
		}
		echo $args['before_widget']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		$this->title( $args, $i );
		echo '<ul class="cat-list">';
		foreach ( $cats as $cat ) {
			printf(
				'<li><a href="%1$s"><i class="fa-regular fa-folder-open" aria-hidden="true"></i><span class="cat-name">%2$s</span>%3$s</a></li>',
				esc_url( get_category_link( $cat->term_id ) ),
				esc_html( $cat->name ),
				$i['show_count'] ? '<span class="cat-count">' . esc_html( number_format_i18n( $cat->count ) ) . '</span>' : ''
			);
		}
		echo '</ul>';
		echo $args['after_widget']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/**
	 * Form.
	 *
	 * @param array $instance Instance.
	 */
	public function form( $instance ) {
		$i = $this->args( $instance );
		$this->field( $i, 'title', __( 'Title', 'sia-blog' ) );
		$this->select(
			$i,
			'orderby',
			__( 'Order by', 'sia-blog' ),
			array(
				'name'  => __( 'Name', 'sia-blog' ),
				'count' => __( 'Post count', 'sia-blog' ),
			)
		);
		$this->field( $i, 'number', __( 'Maximum categories (0 = all)', 'sia-blog' ), 'number' );
		$this->check( $i, 'show_count', __( 'Show post count', 'sia-blog' ) );
	}
}

/**
 * Social links ("Follow Me").
 */
class SIA_Social_Widget extends SIA_Widget_Base {

	/**
	 * Networks: key => [label, Font Awesome class].
	 *
	 * @var array
	 */
	public static $networks = array(
		'facebook'  => array( 'Facebook', 'fa-brands fa-facebook' ),
		'github'    => array( 'GitHub', 'fa-brands fa-github' ),
		'instagram' => array( 'Instagram', 'fa-brands fa-instagram' ),
		'pinterest' => array( 'Pinterest', 'fa-brands fa-pinterest' ),
		'whatsapp'  => array( 'WhatsApp', 'fa-brands fa-whatsapp' ),
		'tiktok'    => array( 'TikTok', 'fa-brands fa-tiktok' ),
		'x'         => array( 'X', 'fa-brands fa-x-twitter' ),
		'youtube'   => array( 'YouTube', 'fa-brands fa-youtube' ),
		'linkedin'  => array( 'LinkedIn', 'fa-brands fa-linkedin' ),
		'telegram'  => array( 'Telegram', 'fa-brands fa-telegram' ),
		'threads'   => array( 'Threads', 'fa-brands fa-threads' ),
		'behance'   => array( 'Behance', 'fa-brands fa-behance' ),
		'dribbble'  => array( 'Dribbble', 'fa-brands fa-dribbble' ),
		'medium'    => array( 'Medium', 'fa-brands fa-medium' ),
		'website'   => array( 'Website', 'fa-solid fa-globe' ),
		'email'     => array( 'Email', 'fa-regular fa-envelope' ),
	);

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->defaults = array(
			'title'   => __( 'Follow Me', 'sia-blog' ),
			'columns' => 2,
		);
		foreach ( self::$networks as $k => $n ) {
			$this->defaults[ $k . '_url' ] = '';
		}
		parent::__construct( 'sia_social', __( 'SIA: Social Links', 'sia-blog' ), array( 'description' => __( 'Social profile links with Font Awesome icons.', 'sia-blog' ), 'customize_selective_refresh' => true ) );
	}

	/**
	 * Output.
	 *
	 * @param array $args     Args.
	 * @param array $instance Instance.
	 */
	public function widget( $args, $instance ) {
		$i = $this->args( $instance );
		echo $args['before_widget']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		$this->title( $args, $i );
		printf( '<ul class="social-list" style="--cols:%d">', max( 1, min( 4, absint( $i['columns'] ) ) ) );
		foreach ( self::$networks as $k => $n ) {
			$url = $i[ $k . '_url' ];
			if ( ! $url ) {
				continue;
			}
			if ( 'email' === $k && is_email( str_replace( 'mailto:', '', $url ) ) ) {
				$url = 'mailto:' . str_replace( 'mailto:', '', $url );
			}
			printf(
				'<li><a class="social-%1$s" href="%2$s" target="_blank" rel="noopener me"><i class="%3$s" aria-hidden="true"></i><span>%4$s</span></a></li>',
				esc_attr( $k ),
				esc_url( $url, array( 'http', 'https', 'mailto' ) ),
				esc_attr( $n[1] ),
				esc_html( $n[0] )
			);
		}
		echo '</ul>';
		echo $args['after_widget']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/**
	 * Sanitize (allow mailto for email).
	 *
	 * @param array $new New.
	 * @param array $old Old.
	 */
	public function update( $new, $old ) {
		$out = parent::update( $new, $old );
		if ( ! empty( $new['email_url'] ) ) {
			$email            = sanitize_email( str_replace( 'mailto:', '', $new['email_url'] ) );
			$out['email_url'] = $email ? 'mailto:' . $email : '';
		}
		return $out;
	}

	/**
	 * Form.
	 *
	 * @param array $instance Instance.
	 */
	public function form( $instance ) {
		$i = $this->args( $instance );
		$this->field( $i, 'title', __( 'Title', 'sia-blog' ) );
		$this->field( $i, 'columns', __( 'Columns', 'sia-blog' ), 'number' );
		echo '<p><em>' . esc_html__( 'Leave a field empty to hide that network.', 'sia-blog' ) . '</em></p>';
		foreach ( self::$networks as $k => $n ) {
			$this->field( $i, $k . '_url', $n[0] . ( 'email' === $k ? ' (' . __( 'email address', 'sia-blog' ) . ')' : ' URL' ), 'email' === $k ? 'text' : 'url' );
		}
	}
}

/**
 * About Me text with a "Read More" link.
 */
class SIA_About_Widget extends SIA_Widget_Base {

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->defaults = array(
			'title'      => __( 'About Me', 'sia-blog' ),
			'image'      => '',
			'text'       => '',
			'more_text'  => __( '[Read More]', 'sia-blog' ),
			'more_url'   => '',
		);
		parent::__construct( 'sia_about', __( 'SIA: About Me', 'sia-blog' ), array( 'description' => __( 'Short bio with an optional photo and Read More link.', 'sia-blog' ), 'customize_selective_refresh' => true ) );
	}

	/**
	 * Output.
	 *
	 * @param array $args     Args.
	 * @param array $instance Instance.
	 */
	public function widget( $args, $instance ) {
		$i = $this->args( $instance );
		echo $args['before_widget']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		$this->title( $args, $i );
		echo '<div class="about-box">';
		if ( $i['image'] ) {
			printf( '<img class="about-img" src="%1$s" alt="%2$s"%3$s width="80" height="80">', esc_url( $i['image'] ), esc_attr( $i['title'] ), sia_loading_attr() );
		}
		echo '<p class="about-text">' . wp_kses_post( $i['text'] );
		if ( $i['more_url'] ) {
			printf( '<a class="read-more" href="%1$s">%2$s</a>', esc_url( $i['more_url'] ), esc_html( $i['more_text'] ) );
		}
		echo '</p></div>';
		echo $args['after_widget']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/**
	 * Form.
	 *
	 * @param array $instance Instance.
	 */
	public function form( $instance ) {
		$i = $this->args( $instance );
		$this->field( $i, 'title', __( 'Title', 'sia-blog' ) );
		$this->media_field( $i, 'image', __( 'Photo (optional)', 'sia-blog' ) );
		printf(
			'<p><label for="%1$s">%2$s</label><textarea class="widefat" rows="6" id="%1$s" name="%3$s">%4$s</textarea></p>',
			esc_attr( $this->get_field_id( 'text' ) ),
			esc_html__( 'Text', 'sia-blog' ),
			esc_attr( $this->get_field_name( 'text' ) ),
			esc_textarea( $i['text'] )
		);
		$this->field( $i, 'more_text', __( 'Read More text', 'sia-blog' ) );
		$this->field( $i, 'more_url', __( 'Read More URL', 'sia-blog' ), 'url' );
	}

	/**
	 * Media picker field.
	 *
	 * @param array  $i     Instance.
	 * @param string $key   Key.
	 * @param string $label Label.
	 */
	protected function media_field( $i, $key, $label ) {
		printf(
			'<p class="sia-media"><label for="%1$s">%2$s</label><input class="widefat sia-media-url" id="%1$s" name="%3$s" type="url" value="%4$s"><button type="button" class="button sia-media-btn" style="margin-top:6px">%5$s</button></p>',
			esc_attr( $this->get_field_id( $key ) ),
			esc_html( $label ),
			esc_attr( $this->get_field_name( $key ) ),
			esc_attr( $i[ $key ] ),
			esc_html__( 'Choose image', 'sia-blog' )
		);
	}
}

/**
 * Image banner with link (profile banner, "Let's Connect", ads).
 */
class SIA_Banner_Widget extends SIA_About_Widget {

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->defaults = array(
			'title'    => '',
			'image'    => '',
			'alt'      => '',
			'link_url' => '',
			'new_tab'  => true,
			'nofollow' => false,
		);
		WP_Widget::__construct( 'sia_banner', __( 'SIA: Image Banner', 'sia-blog' ), array( 'description' => __( 'Clickable image banner (profile card, promo, ad image).', 'sia-blog' ), 'customize_selective_refresh' => true ) );
	}

	/**
	 * Output.
	 *
	 * @param array $args     Args.
	 * @param array $instance Instance.
	 */
	public function widget( $args, $instance ) {
		$i = $this->args( $instance );
		if ( ! $i['image'] ) {
			return;
		}
		echo $args['before_widget']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		$this->title( $args, $i );
		$img = sprintf( '<img src="%1$s" alt="%2$s"%3$s decoding="async">', esc_url( $i['image'] ), esc_attr( $i['alt'] ? $i['alt'] : $i['title'] ), sia_loading_attr() );
		if ( $i['link_url'] ) {
			$rel = array( 'noopener' );
			if ( $i['nofollow'] ) {
				$rel[] = 'nofollow';
				$rel[] = 'sponsored';
			}
			printf( '<a class="banner-link" href="%1$s"%2$s rel="%3$s">%4$s</a>', esc_url( $i['link_url'] ), $i['new_tab'] ? ' target="_blank"' : '', esc_attr( implode( ' ', $rel ) ), $img ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		} else {
			echo '<div class="banner-link">' . $img . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
		echo $args['after_widget']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/**
	 * Form.
	 *
	 * @param array $instance Instance.
	 */
	public function form( $instance ) {
		$i = $this->args( $instance );
		$this->field( $i, 'title', __( 'Title (optional)', 'sia-blog' ) );
		$this->media_field( $i, 'image', __( 'Image', 'sia-blog' ) );
		$this->field( $i, 'alt', __( 'Alt text (for SEO)', 'sia-blog' ) );
		$this->field( $i, 'link_url', __( 'Link URL', 'sia-blog' ), 'url' );
		$this->check( $i, 'new_tab', __( 'Open in new tab', 'sia-blog' ) );
		$this->check( $i, 'nofollow', __( 'Sponsored / nofollow link (for ads)', 'sia-blog' ) );
	}
}

/**
 * Put starter widgets in empty areas when the theme is activated.
 */
function sia_default_widgets() {
	$sidebars = get_option( 'sidebars_widgets', array() );
	$add      = function ( $area, $id_base, $settings ) use ( &$sidebars ) {
		if ( ! empty( $sidebars[ $area ] ) ) {
			return;
		}
		$opt           = get_option( 'widget_' . $id_base, array() );
		$opt           = is_array( $opt ) ? $opt : array();
		$num           = max( array_merge( array( 1 ), array_filter( array_keys( $opt ), 'is_int' ) ) ) + 1;
		$opt[ $num ]   = $settings;
		$opt['_multiwidget'] = 1;
		update_option( 'widget_' . $id_base, $opt );
		$sidebars[ $area ]   = isset( $sidebars[ $area ] ) ? $sidebars[ $area ] : array();
		$sidebars[ $area ][] = $id_base . '-' . $num;
	};

	$add( 'home-top', 'sia_posts_slider', array( 'title' => __( 'Featured Posts', 'sia-blog' ), 'count' => 8, 'orderby' => 'views', 'period' => 'all', 'category' => 0, 'per_view' => 4, 'autoplay' => true ) );
	$add( 'sidebar-1', 'sia_popular_posts', array( 'title' => __( 'Popular Posts', 'sia-blog' ), 'count' => 4, 'orderby' => 'views', 'period' => 'all', 'category' => 0, 'show_thumb' => true, 'show_date' => true, 'show_comments' => true, 'show_excerpt' => false ) );
	if ( empty( $sidebars['sidebar-1'] ) || 1 === count( $sidebars['sidebar-1'] ) ) {
		$opt                 = get_option( 'widget_sia_categories', array() );
		$opt                 = is_array( $opt ) ? $opt : array();
		$num                 = max( array_merge( array( 1 ), array_filter( array_keys( $opt ), 'is_int' ) ) ) + 1;
		$opt[ $num ]         = array( 'title' => __( 'Categories', 'sia-blog' ), 'show_count' => true, 'orderby' => 'name', 'number' => 0 );
		$opt['_multiwidget'] = 1;
		update_option( 'widget_sia_categories', $opt );
		$sidebars['sidebar-1'][] = 'sia_categories-' . $num;
	}
	$add( 'footer-1', 'sia_about', array( 'title' => __( 'About Me', 'sia-blog' ), 'image' => '', 'text' => get_bloginfo( 'description' ), 'more_text' => __( '[Read More]', 'sia-blog' ), 'more_url' => '' ) );
	$add( 'footer-2', 'sia_social', array( 'title' => __( 'Follow Me', 'sia-blog' ), 'columns' => 2, 'facebook_url' => 'https://facebook.com/', 'github_url' => 'https://github.com/', 'youtube_url' => 'https://youtube.com/', 'x_url' => 'https://x.com/' ) );

	update_option( 'sidebars_widgets', $sidebars );
}
add_action( 'after_switch_theme', 'sia_default_widgets' );
