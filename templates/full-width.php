<?php
/**
 * Template Name: Full Width (no sidebar)
 * Template Post Type: page, post
 *
 * @package SIA_Blog
 */

if ( is_singular( 'post' ) ) {
	require get_template_directory() . '/single.php';
	return;
}
require get_template_directory() . '/page.php';
