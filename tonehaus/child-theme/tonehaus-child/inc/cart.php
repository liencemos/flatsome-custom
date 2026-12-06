<?php
/**
 * Cart page: help content under the cart.
 */

defined( 'ABSPATH' ) || exit;

/**
 * FAQ, question form and "Why Choose Tonehaus" panel, editable as the UX Block "cart-help"
 * (Flatsome > UX Blocks). Printed outside the cart form because it holds its own form: as a
 * column of the cart row (under the items, beside the summary) or under the empty-cart notice.
 */
function th_cart_help() {
	$block = get_page_by_path( 'cart-help', OBJECT, 'blocks' );
	if ( $block && 'publish' === $block->post_status ) {
		$class = doing_action( 'woocommerce_before_cart_collaterals' ) ? 'th-cart-help col' : 'th-cart-help';
		echo '<div class="' . esc_attr( $class ) . '">' . do_shortcode( '[block id="' . (int) $block->ID . '"]' ) . '</div>';
	}
}
add_action( 'woocommerce_before_cart_collaterals', 'th_cart_help' );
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
