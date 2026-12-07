<?php
/**
 * Header extras: scrolling announcement bar.
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'flatsome_before_header',
	function () {
		$text = get_theme_mod( 'if_promo_text', '' );
		if ( ! $text ) {
			return;
		}
		$items = '';
		foreach ( array_filter( array_map( 'trim', explode( '|', $text ) ) ) as $item ) {
			$items .= '<span>' . wp_kses_post( $item ) . '</span>';
		}
		// Rendered twice so the CSS marquee loops seamlessly.
		printf(
			'<a class="if-promo" href="%1$s"><span class="if-promo__track">%2$s%2$s</span></a>',
			esc_url( home_url( get_theme_mod( 'if_promo_link', '/shop/' ) ) ),
			$items // phpcs:ignore WordPress.Security.EscapeOutput
		);
	}
);
