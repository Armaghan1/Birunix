<?php
/**
 * Plugin Name: Birunix Performance
 * Description: Adds long-lived browser caching and compression rules for static files (images, CSS, JS, fonts) to .htaccess. Removes them again on deactivation.
 * Version: 1.3.0
 * Author: Birunix
 * License: GPL-2.0-or-later
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const BIRUNIX_PERF_MARKER = 'Birunix Performance';

function birunix_perf_rules() {
	return array(
		'<IfModule mod_expires.c>',
		'ExpiresActive On',
		'ExpiresByType image/webp "access plus 1 year"',
		'ExpiresByType image/avif "access plus 1 year"',
		'ExpiresByType image/png "access plus 1 year"',
		'ExpiresByType image/jpeg "access plus 1 year"',
		'ExpiresByType image/gif "access plus 1 year"',
		'ExpiresByType image/svg+xml "access plus 1 year"',
		'ExpiresByType image/x-icon "access plus 1 year"',
		'ExpiresByType image/vnd.microsoft.icon "access plus 1 year"',
		'ExpiresByType font/woff2 "access plus 1 year"',
		'ExpiresByType font/woff "access plus 1 year"',
		'ExpiresByType font/ttf "access plus 1 year"',
		'ExpiresByType application/font-woff2 "access plus 1 year"',
		'ExpiresByType text/css "access plus 1 year"',
		'ExpiresByType application/javascript "access plus 1 year"',
		'ExpiresByType text/javascript "access plus 1 year"',
		'ExpiresByType video/mp4 "access plus 1 year"',
		'</IfModule>',
		'<IfModule mod_headers.c>',
		'<FilesMatch "\.(webp|avif|png|jpe?g|gif|svg|ico|woff2?|ttf|css|js|mp4)$">',
		'Header set Cache-Control "public, max-age=31536000, immutable"',
		'</FilesMatch>',
		'</IfModule>',
		'<IfModule mod_deflate.c>',
		'AddOutputFilterByType DEFLATE text/html text/css text/plain text/xml application/javascript text/javascript application/json application/xml image/svg+xml',
		'</IfModule>',
	);
}

function birunix_perf_write( $lines ) {
	if ( ! function_exists( 'insert_with_markers' ) ) {
		require_once ABSPATH . 'wp-admin/includes/misc.php';
	}
	if ( ! function_exists( 'get_home_path' ) ) {
		require_once ABSPATH . 'wp-admin/includes/file.php';
	}
	$file = get_home_path() . '.htaccess';
	if ( file_exists( $file ) && is_writable( $file ) ) {
		return insert_with_markers( $file, BIRUNIX_PERF_MARKER, $lines );
	}
	return false;
}

/**
 * Move jQuery (and the jQuery UI core it pulls in) from <head> to the footer on the public site,
 * so it no longer blocks the first paint. Nothing on the site's own markup calls jQuery inline
 * before the footer scripts run. Skipped in wp-admin, the Customizer and the Elementor editor/preview.
 */
add_action( 'wp_enqueue_scripts', function () {
	if ( is_admin() || is_customize_preview() || isset( $_GET['elementor-preview'] ) || ( defined( 'ELEMENTOR_VERSION' ) && class_exists( '\Elementor\Plugin' ) && \Elementor\Plugin::$instance->preview->is_preview_mode() ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		return;
	}
	$scripts = wp_scripts();
	foreach ( array( 'jquery', 'jquery-core', 'jquery-migrate', 'jquery-ui-core' ) as $handle ) {
		if ( isset( $scripts->registered[ $handle ] ) ) {
			$scripts->add_data( $handle, 'group', 1 );
		}
	}
}, 9999 );

function birunix_perf_is_public_view() {
	if ( is_admin() || is_customize_preview() || isset( $_GET['elementor-preview'] ) || is_user_logged_in() ) { // phpcs:ignore WordPress.Security.NonceVerification
		return false;
	}
	return true;
}

/* Preload the main Plus Jakarta Sans file from <head>, so headings render in the brand font on the first paint (no font-swap shift). */
add_action( 'wp_head', function () {
	if ( is_admin() ) {
		return;
	}
	echo '<link rel="preload" href="' . esc_url( content_url( '/uploads/elementor/google-fonts/fonts/plusjakartasans-d4d84dd1.woff2' ) ) . '" as="font" type="font/woff2" crossorigin>' . "\n";
}, 1 );

/* Print Elementor's per-page CSS inside the page instead of as separate files (no extra render-blocking requests). */
add_filter( 'pre_option_elementor_css_print_method', function ( $v ) {
	return birunix_perf_is_public_view() ? 'internal' : $v;
} );

/* The AIOSEO table-of-contents stylesheet loads on every page; keep it only where the block is used. */
add_action( 'wp_enqueue_scripts', function () {
	if ( ! birunix_perf_is_public_view() ) {
		return;
	}
	$post = get_queried_object();
	$has  = ( $post instanceof WP_Post ) && false !== strpos( (string) $post->post_content, 'aioseo/table-of-contents' );
	if ( ! $has ) {
		wp_dequeue_style( 'aioseo/css/src/vue/standalone/blocks/table-of-contents/global.scss' );
	}
}, 10000 );

/*
 * Inline small local stylesheets (under 12 KB) into the page head, so the browser does not wait on
 * a dozen tiny CSS requests before the first paint. Relative url() references are rewritten to absolute.
 */
add_filter( 'style_loader_tag', function ( $tag, $handle, $href, $media ) {
	if ( ! birunix_perf_is_public_view() || ! $href ) {
		return $tag;
	}
	$base = content_url();
	$src  = strtok( $href, '?' );
	if ( 0 !== strpos( $src, $base ) && 0 !== strpos( $src, '/wp-content/' ) ) {
		return $tag;
	}
	$path = WP_CONTENT_DIR . substr( $src, strpos( $src, '/wp-content/' ) + strlen( '/wp-content' ) );
	if ( ! is_readable( $path ) || filesize( $path ) > 12288 ) {
		return $tag;
	}
	$css = file_get_contents( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	if ( false === $css ) {
		return $tag;
	}
	$dir = trailingslashit( dirname( $src ) );
	$css = preg_replace_callback(
		'#url\(\s*([\'"]?)(?!data:|https?:|//|/|\#)([^\'")]+)\1\s*\)#i',
		function ( $m ) use ( $dir ) {
			return 'url(' . $m[1] . $dir . $m[2] . $m[1] . ')';
		},
		$css
	);
	$css   = preg_replace( '#/\*\#\s*sourceMappingURL=[^*]*\*/#', '', $css );
	$media = ( $media && 'all' !== $media ) ? ' media="' . esc_attr( $media ) . '"' : '';
	return '<style id="' . esc_attr( $handle ) . '-css"' . $media . '>' . $css . "</style>\n";
}, 10, 4 );

register_activation_hook( __FILE__, function () {
	update_option( 'birunix_perf_htaccess', birunix_perf_write( birunix_perf_rules() ) ? 'ok' : 'not-writable', false );
} );

register_deactivation_hook( __FILE__, function () {
	birunix_perf_write( array() );
	delete_option( 'birunix_perf_htaccess' );
} );
