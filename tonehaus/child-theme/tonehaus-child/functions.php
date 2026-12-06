<?php
/**
 * Tonehaus child theme bootstrap.
 */

defined( 'ABSPATH' ) || exit;

define( 'TH_VERSION', '1.0.0' );
define( 'TH_DIR', get_stylesheet_directory() );
define( 'TH_URL', get_stylesheet_directory_uri() );

foreach ( array( 'setup', 'loop', 'newsletter', 'shortcodes', 'contact', 'product', 'cart', 'filters' ) as $th_file ) {
	require_once TH_DIR . '/inc/' . $th_file . '.php';
}
