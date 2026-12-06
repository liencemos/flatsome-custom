<?php
/**
 * Assets and store-wide settings.
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'wp_enqueue_scripts',
	function () {
		wp_enqueue_style( 'tonehaus-child', TH_URL . '/assets/css/tonehaus.css', array(), (string) filemtime( TH_DIR . '/assets/css/tonehaus.css' ) );
		wp_enqueue_script( 'tonehaus-child', TH_URL . '/assets/js/tonehaus.js', array( 'jquery' ), (string) filemtime( TH_DIR . '/assets/js/tonehaus.js' ), true );
		wp_localize_script(
			'tonehaus-child',
			'thStore',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'th_newsletter' ),
				'i18n'    => array(
					'error' => __( 'Something went wrong. Please try again.', 'tonehaus' ),
					'prev'  => __( 'Previous', 'tonehaus' ),
					'next'  => __( 'Next', 'tonehaus' ),
				),
			)
		);
	},
	20
);

add_filter(
	'body_class',
	function ( $classes ) {
		$classes[] = 'th-store';
		return $classes;
	}
);

/**
 * Store settings that merchants can override with the `th_settings` filter.
 */
function th_setting( $key ) {
	$defaults = array(
		'phone'      => '(800) 555-0142',
		'phone_href' => 'tel:+18005550142',
		'email'      => 'sales@example.com',
		'hours'      => 'Mon–Fri 8 AM–9 PM, Sat 9 AM–7 PM ET',
		// Tonehaus Card financing shown on the product page; 0 hides the line.
		'finance_months' => 24,
	);
	$settings = apply_filters( 'th_settings', $defaults );
	return isset( $settings[ $key ] ) ? $settings[ $key ] : null;
}

// The hero banner is the LCP element: load it eagerly.
add_filter(
	'do_shortcode_tag',
	function ( $output, $tag, $attributes ) {
		if ( 'ux_banner' !== $tag || ! in_array( 'th-hero', explode( ' ', $attributes['class'] ?? '' ), true ) ) {
			return $output;
		}
		return str_replace( array( 'loading="lazy"', 'bg lazy-load' ), array( 'loading="eager" fetchpriority="high"', 'bg' ), $output );
	},
	10,
	3
);
