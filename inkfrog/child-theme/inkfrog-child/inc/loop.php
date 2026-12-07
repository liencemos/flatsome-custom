<?php
/**
 * Product cards: artist byline, single "from" price with strikethrough, "% OFF" badge.
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'woocommerce_shop_loop_item_title',
	function () {
		$artist = if_product_artist( get_the_ID() );
		if ( $artist ) {
			echo '<p class="if-card-artist">by ' . esc_html( $artist->name ) . '</p>';
		}
	},
	20
);

add_filter(
	'woocommerce_variable_price_html',
	function ( $html, $product ) {
		$fits = if_product_fits( $product );
		if ( ! $fits ) {
			return $html;
		}
		$cheapest = reset( $fits );
		if ( $cheapest['regular'] > $cheapest['price'] ) {
			return wc_format_sale_price( $cheapest['regular'], $cheapest['price'] );
		}
		return wc_price( $cheapest['price'] );
	},
	10,
	2
);
