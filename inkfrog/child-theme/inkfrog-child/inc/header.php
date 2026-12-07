<?php
/**
 * Header extras: promo strip and "Sell Your Art" link.
 */

defined( 'ABSPATH' ) || exit;

add_shortcode(
	'if_sell_link',
	function () {
		return '<a class="if-sell-link" href="' . esc_url( home_url( '/sell-your-art/' ) ) . '">Sell<br>Your Art</a>';
	}
);

add_action(
	'flatsome_after_header',
	function () {
		$text = get_theme_mod( 'if_promo_text', '' );
		if ( ! $text ) {
			return;
		}
		$link = get_theme_mod( 'if_promo_link', '/shop/' );
		printf(
			'<a class="if-promo" href="%1$s"><span class="if-promo__tag">Cyber Deals</span><span class="if-promo__main">%2$s</span><span class="if-promo__cta">Shop now</span></a>',
			esc_url( home_url( $link ) ),
			wp_kses_post( $text )
		);
	}
);
