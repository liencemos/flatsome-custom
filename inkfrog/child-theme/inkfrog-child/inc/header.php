<?php
/**
 * Header extras: dismissible scrolling announcement bar.
 */

defined( 'ABSPATH' ) || exit;

/** Hide the bar before first paint when it was closed earlier in this browser session. */
add_action(
	'wp_head',
	function () {
		echo "<script>try{if(sessionStorage.getItem('ifPromoClosed'))document.documentElement.classList.add('if-promo-closed')}catch(e){}</script>\n";
	},
	1
);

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
			'<div class="if-promo"><a class="if-promo__link" href="%1$s"><span class="if-promo__track">%2$s%2$s</span></a><button type="button" class="if-promo__close" aria-label="%3$s">&times;</button></div>',
			esc_url( home_url( get_theme_mod( 'if_promo_link', '/shop/' ) ) ),
			$items, // phpcs:ignore WordPress.Security.EscapeOutput
			esc_attr__( 'Close announcement', 'inkfrog' )
		);
	}
);
