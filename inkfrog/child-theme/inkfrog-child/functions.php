<?php
/**
 * Inkfrog child theme bootstrap.
 */

defined( 'ABSPATH' ) || exit;

define( 'IF_CHILD_DIR', get_stylesheet_directory() );
define( 'IF_CHILD_URL', get_stylesheet_directory_uri() );

foreach ( array( 'helpers', 'customizer', 'setup-enqueue', 'header', 'design-group', 'loop', 'single-product', 'pdp-compact', 'sections', 'shipping', 'basket', 'wishlist', 'mega-menu', 'pages', 'currency', 'look', 'checkout' ) as $if_file ) {
	require_once IF_CHILD_DIR . '/inc/' . $if_file . '.php';
}
