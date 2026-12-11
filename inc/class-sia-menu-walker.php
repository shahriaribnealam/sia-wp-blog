<?php
/**
 * Menu walker for the off-canvas sidebar menu.
 *
 * Add Font Awesome classes (for example "fa-solid fa-house") in the
 * "CSS Classes" field of a menu item and they are shown as its icon.
 * Turn that field on under Screen Options in Appearance > Menus.
 *
 * @package SIA_Blog
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Sidebar menu walker.
 */
class SIA_Menu_Walker extends Walker_Nav_Menu {

	/**
	 * Start sub-menu.
	 *
	 * @param string   $output Output.
	 * @param int      $depth  Depth.
	 * @param stdClass $args   Args.
	 */
	public function start_lvl( &$output, $depth = 0, $args = null ) {
		$output .= '<ul class="sub-menu">';
	}

	/**
	 * End element (header menu has no wrapper div to close).
	 *
	 * @param string   $output Output.
	 * @param WP_Post  $item   Item.
	 * @param int      $depth  Depth.
	 * @param stdClass $args   Args.
	 */
	public function end_el( &$output, $item, $depth = 0, $args = null ) {
		$output .= '</li>';
	}

	/**
	 * Start element.
	 *
	 * @param string   $output Output.
	 * @param WP_Post  $item   Item.
	 * @param int      $depth  Depth.
	 * @param stdClass $args   Args.
	 * @param int      $id     ID.
	 */
	public function start_el( &$output, $item, $depth = 0, $args = null, $id = 0 ) {
		$classes = empty( $item->classes ) ? array() : (array) $item->classes;
		$icon    = array();
		$keep    = array();
		foreach ( $classes as $class ) {
			if ( preg_match( '/^(fa|fa-[a-z0-9-]+)$/', $class ) ) {
				$icon[] = $class;
			} else {
				$keep[] = $class;
			}
		}
		$has_children = in_array( 'menu-item-has-children', $keep, true );
		$is_header    = ! empty( $args->sia_header );
		if ( empty( $icon ) && ! $is_header ) {
			$icon = $has_children ? array( 'fa-regular', 'fa-folder' ) : ( $depth ? array( 'fa-regular', 'fa-folder' ) : array( 'fa-solid', 'fa-angle-right' ) );
		}

		$output .= '<li class="' . esc_attr( implode( ' ', array_filter( $keep ) ) ) . '">';

		$atts = array(
			'href'   => ! empty( $item->url ) ? $item->url : '',
			'target' => ! empty( $item->target ) ? $item->target : '',
			'rel'    => ! empty( $item->xfn ) ? $item->xfn : '',
			'title'  => ! empty( $item->attr_title ) ? $item->attr_title : '',
		);
		if ( in_array( 'current-menu-item', $keep, true ) ) {
			$atts['aria-current'] = 'page';
		}
		$attr_html = '';
		foreach ( $atts as $k => $v ) {
			if ( '' !== $v ) {
				$attr_html .= ' ' . $k . '="' . ( 'href' === $k ? esc_url( $v ) : esc_attr( $v ) ) . '"';
			}
		}

		$title = apply_filters( 'the_title', $item->title, $item->ID );

		// Desktop header menu: optional icon, text, and a down/right arrow for dropdown parents.
		if ( $is_header ) {
			$icon_html = $icon ? '<i class="' . esc_attr( implode( ' ', $icon ) ) . '" aria-hidden="true"></i>' : '';
			$arrow     = $has_children ? '<i class="fa-solid ' . ( $depth ? 'fa-angle-right' : 'fa-angle-down' ) . ' hm-arrow" aria-hidden="true"></i>' : '';
			if ( $has_children ) {
				$attr_html .= ' aria-haspopup="true"';
			}
			$output .= '<a' . $attr_html . '>' . $icon_html . '<span>' . esc_html( $title ) . '</span>' . $arrow . '</a>';
			return;
		}

		$output .= '<div class="menu-row"><a' . $attr_html . '><i class="' . esc_attr( implode( ' ', $icon ) ) . '" aria-hidden="true"></i><span>' . esc_html( $title ) . '</span></a>';
		if ( $has_children ) {
			$output .= '<button type="button" class="sub-toggle" aria-expanded="false" aria-label="' . esc_attr__( 'Open sub menu', 'sia-blog' ) . '"><i class="fa-solid fa-angle-down" aria-hidden="true"></i></button>';
		}
		$output .= '</div>';
	}
}
