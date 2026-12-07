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
			echo '<p class="if-card-artist">' . esc_html( $artist->name ) . '</p>';
		}
	},
	5
);

/** Centered collection title with product count (Stacked-style PLP header). */
add_action(
	'flatsome_after_header',
	function () {
		if ( ! function_exists( 'is_shop' ) || ! ( is_shop() || is_product_category() || is_product_tag() ) ) {
			return;
		}
		global $wp_query;
		$count = (int) $wp_query->found_posts;
		printf(
			'<div class="if-plp-head"><h1>%s</h1><p>%s</p></div>',
			esc_html( woocommerce_page_title( false ) ),
			esc_html( sprintf( _n( '%d design', '%d designs', $count, 'inkfrog' ), $count ) )
		);
	},
	5
);

add_filter(
	'woocommerce_variable_price_html',
	function ( $html, $product ) {
		$fits = if_product_fits( $product );
		if ( ! $fits ) {
			return $html;
		}
		$cheapest = reset( $fits );
		$from = '<span class="if-from">' . esc_html__( 'From', 'inkfrog' ) . '</span> ';
		if ( $cheapest['regular'] > $cheapest['price'] ) {
			return $from . wc_format_sale_price( $cheapest['regular'], $cheapest['price'] );
		}
		return $from . wc_price( $cheapest['price'] );
	},
	10,
	2
);
