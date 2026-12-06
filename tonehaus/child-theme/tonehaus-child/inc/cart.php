<?php
/**
 * Cart page: help content under the cart.
 */

defined( 'ABSPATH' ) || exit;

/**
 * FAQ, question form and "Why Choose Tonehaus" panel, editable as the UX Block "cart-help"
 * (Flatsome > UX Blocks). Printed after the cart row because it holds its own form, which also
 * keeps the order summary ahead of it in tab order; on wide screens CSS lifts it beside the summary.
 */
function th_cart_help() {
	$block = get_page_by_path( 'cart-help', OBJECT, 'blocks' );
	if ( $block && 'publish' === $block->post_status ) {
		echo '<div class="th-cart-help">' . do_shortcode( '[block id="' . (int) $block->ID . '"]' ) . '</div>';
	}
}
add_action( 'woocommerce_after_cart', 'th_cart_help' );
add_action( 'woocommerce_cart_is_empty', 'th_cart_help', 20 );

add_filter(
	'gettext',
	function ( $translation, $text, $domain ) {
		if ( 'woocommerce' !== $domain ) {
			return $translation;
		}
		$map = array(
			'Cart totals'                      => 'Order Summary',
			'You may be interested in&hellip;' => 'Frequently Bought Together',
		);
		return isset( $map[ $text ] ) && $translation === $text ? $map[ $text ] : $translation;
	},
	10,
	3
);
