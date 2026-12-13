<?php
/**
 * Grainline child theme bootstrap.
 */

defined( 'ABSPATH' ) || exit;

define( 'GL_VERSION', '1.0.0' );
define( 'GL_DIR', get_stylesheet_directory() );
define( 'GL_URL', get_stylesheet_directory_uri() );

foreach ( array( 'setup', 'helpers', 'catalog-images', 'loop', 'archive', 'accordion', 'product', 'pdp-layout', 'tee-layout', 'reviews', 'product-reviews', 'marketplace', 'cart', 'checkout', 'newsletter', 'ip-claim', 'shortcodes' ) as $gl_file ) {
	require_once GL_DIR . '/inc/' . $gl_file . '.php';
}
