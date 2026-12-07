<?php
/**
 * Lightweight wishlist stored in the browser (localStorage), no account needed.
 */

defined( 'ABSPATH' ) || exit;

function if_heart_svg() {
	return '<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><path d="M12 20.5s-7.5-4.6-7.5-10.3A4.3 4.3 0 0 1 12 7.6a4.3 4.3 0 0 1 7.5 2.6c0 5.7-7.5 10.3-7.5 10.3z" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/></svg>';
}

function if_wish_button( $product_id, $class = '' ) {
	return sprintf(
		'<button type="button" class="if-wish %s" data-if-wish="%d" aria-pressed="false" aria-label="%s">%s</button>',
		esc_attr( $class ),
		(int) $product_id,
		esc_attr__( 'Save to wishlist', 'inkfrog' ),
		if_heart_svg()
	);
}

add_shortcode(
	'if_wishlist_link',
	function () {
		return '<a class="if-wish-link" href="' . esc_url( home_url( '/wishlist/' ) ) . '">' . if_heart_svg() . '<span>Wishlist</span><span class="if-wish-count" hidden></span></a>';
	}
);

add_action(
	'woocommerce_after_add_to_cart_button',
	function () {
		echo if_wish_button( get_the_ID(), 'if-wish--pdp' ); // phpcs:ignore WordPress.Security.EscapeOutput
	}
);

add_action(
	'flatsome_product_box_tools_top',
	function () {
		echo if_wish_button( get_the_ID(), 'if-wish--card' ); // phpcs:ignore WordPress.Security.EscapeOutput
	}
);

add_shortcode(
	'if_wishlist',
	function () {
		$ids = wc_get_products(
			array(
				'status'     => 'publish',
				'visibility' => 'catalog',
				'limit'      => -1,
				'return'     => 'ids',
			)
		);
		$known = wc_get_products(
			array(
				'status' => 'publish',
				'limit'  => -1,
				'return' => 'ids',
			)
		);
		return '<div class="if-wishlist" data-known="' . esc_attr( implode( ',', $known ) ) . '">'
			. '<p class="if-wishlist__empty">Nothing saved yet. Tap the heart on any design to save it here.</p>'
			. ( $ids ? do_shortcode( '[products ids="' . implode( ',', $ids ) . '" columns="4" limit="-1" orderby="post__in"]' ) : '' )
			. '</div>';
	}
);
