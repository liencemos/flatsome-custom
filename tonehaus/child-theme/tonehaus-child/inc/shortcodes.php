<?php
/**
 * Small shortcodes used in UX Builder content and header HTML elements.
 */

defined( 'ABSPATH' ) || exit;

add_shortcode(
	'th_year',
	function () {
		return esc_html( wp_date( 'Y' ) );
	}
);

// Phone number link, e.g. [th_phone] or [th_phone class="th-phone--big"].
add_shortcode(
	'th_phone',
	function ( $atts ) {
		$atts = shortcode_atts( array( 'class' => '' ), $atts, 'th_phone' );
		return '<a class="th-phone ' . esc_attr( $atts['class'] ) . '" href="' . esc_url( th_setting( 'phone_href' ), array( 'tel' ) ) . '">' . esc_html( th_setting( 'phone' ) ) . '</a>';
	}
);

add_shortcode(
	'th_hours',
	function () {
		return esc_html( th_setting( 'hours' ) );
	}
);

// Header contact menu: phone, chat/email links and opening hours.
add_shortcode(
	'th_header_contact',
	function () {
		$links = array(
			array( __( 'Call Us', 'tonehaus' ), th_setting( 'phone_href' ) ),
			array( __( 'Email Us', 'tonehaus' ), 'mailto:' . th_setting( 'email' ) ),
			array( __( 'Contact Page', 'tonehaus' ), home_url( '/contact/' ) ),
			array( __( 'Help Center', 'tonehaus' ), home_url( '/help/' ) ),
		);
		$html  = '<div class="th-hcontact"><span class="th-hcontact__phone">' . do_shortcode( '[th_phone]' ) . '</span>';
		$html .= '<div class="th-hcontact__menu"><button type="button" class="th-hcontact__toggle" aria-expanded="false">' . esc_html__( 'Contact Us', 'tonehaus' ) . '</button>';
		$html .= '<div class="th-hcontact__panel"><p class="th-hcontact__hours">' . esc_html( th_setting( 'hours' ) ) . '</p><ul>';
		foreach ( $links as $link ) {
			$html .= '<li><a href="' . esc_url( $link[1], array( 'http', 'https', 'tel', 'mailto' ) ) . '">' . esc_html( $link[0] ) . '</a></li>';
		}
		return $html . '</ul></div></div></div>';
	}
);
