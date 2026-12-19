<?php
/**
 * Plugin Name: Birunix Site Tweaks
 * Description: Small theme fixes for birunix.com. Stops the Hello theme printing a second (hidden) H1 on pages and posts built with the site's own design (.bx-blog markup).
 * Version: 1.0.0
 * Author: Birunix
 * License: GPL-2.0-or-later
 */

defined( 'ABSPATH' ) || exit;

add_filter( 'hello_elementor_page_title', function ( $show ) {
	if ( is_singular() ) {
		$post = get_post();
		if ( $post && false !== strpos( (string) $post->post_content, 'bx-blog' ) ) {
			return false;
		}
	}
	return $show;
} );
