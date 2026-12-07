<?php
/**
 * Off-canvas basket: free-shipping progress, quantity stepper, quick add suggestions.
 */

defined( 'ABSPATH' ) || exit;

/** Lowest free-shipping minimum configured in any shipping zone (0 when none). */
function if_free_shipping_threshold() {
	static $threshold = null;
	if ( null !== $threshold ) {
		return $threshold;
	}
	$threshold = 0.0;
	if ( ! class_exists( 'WC_Shipping_Zones' ) ) {
		return $threshold;
	}
	$zones   = WC_Shipping_Zones::get_zones();
	$zones[] = array( 'shipping_methods' => WC_Shipping_Zones::get_zone( 0 )->get_shipping_methods( true ) );
	foreach ( $zones as $zone ) {
		foreach ( $zone['shipping_methods'] as $method ) {
			if ( 'free_shipping' === $method->id && 'yes' === $method->enabled && in_array( $method->requires, array( 'min_amount', 'either' ), true ) ) {
				$min       = (float) $method->min_amount;
				$threshold = $threshold ? min( $threshold, $min ) : $min;
			}
		}
	}
	return $threshold;
}

/** Best-selling visible products that are not already in the cart. */
function if_basket_suggestions( $limit = 3 ) {
	$in_cart = array();
	foreach ( WC()->cart ? WC()->cart->get_cart() : array() as $item ) {
		$in_cart[] = (int) $item['product_id'];
	}
	return wc_get_products(
		array(
			'status'     => 'publish',
			'visibility' => 'catalog',
			'limit'      => $limit,
			'orderby'    => 'popularity',
			'exclude'    => $in_cart,
		)
	);
}

/** Variation for the cheapest fit + default color, with the chosen size. */
function if_quick_add_variation( $product, $size ) {
	$fits = if_product_fits( $product );
	if ( ! $fits ) {
		return null;
	}
	$defaults   = $product->get_default_attributes();
	$attributes = array(
		'attribute_pa_fit'   => key( $fits ),
		'attribute_pa_color' => isset( $defaults['pa_color'] ) ? $defaults['pa_color'] : '',
		'attribute_pa_size'  => $size,
	);
	$variation_id = ( new WC_Product_Data_Store_CPT() )->find_matching_product_variation( $product, $attributes );
	return $variation_id ? array( $variation_id, $attributes ) : null;
}

add_action(
	'wc_ajax_if_cart_qty',
	function () {
		$key = isset( $_POST['key'] ) ? wc_clean( wp_unslash( $_POST['key'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$qty = isset( $_POST['qty'] ) ? max( 0, (int) $_POST['qty'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
		if ( $key && WC()->cart->get_cart_item( $key ) ) {
			WC()->cart->set_quantity( $key, $qty );
		}
		WC_AJAX::get_refreshed_fragments();
	}
);

add_action(
	'wc_ajax_if_quick_add',
	function () {
		$product = wc_get_product( isset( $_POST['product_id'] ) ? absint( $_POST['product_id'] ) : 0 ); // phpcs:ignore WordPress.Security.NonceVerification
		$size    = isset( $_POST['size'] ) ? sanitize_title( wp_unslash( $_POST['size'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$match   = ( $product && $product->is_type( 'variable' ) && $size ) ? if_quick_add_variation( $product, $size ) : null;
		if ( ! $match || ! WC()->cart->add_to_cart( $product->get_id(), 1, $match[0], $match[1] ) ) {
			wp_send_json_error( array( 'message' => __( 'Could not add this item.', 'inkfrog' ) ), 400 );
		}
		WC_AJAX::get_refreshed_fragments();
	}
);

/** Open the basket on the page load that follows a (non-AJAX) add to cart. */
add_action(
	'woocommerce_add_to_cart',
	function () {
		if ( ! wp_doing_ajax() && WC()->session ) {
			WC()->session->set( 'if_open_basket', 1 );
		}
	}
);

add_filter(
	'body_class',
	function ( $classes ) {
		if ( function_exists( 'WC' ) && WC()->session && WC()->session->get( 'if_open_basket' ) && ! is_cart() && ! is_checkout() ) {
			WC()->session->set( 'if_open_basket', null );
			$classes[] = 'if-open-basket';
		}
		return $classes;
	}
);
