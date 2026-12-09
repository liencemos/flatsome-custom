<?php
/**
 * Off-canvas basket: free-shipping progress, quantity stepper, quick add suggestions.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Free-shipping goal for the zone that matches the current basket, measured the
 * same way WooCommerce's free_shipping method does. Null when no minimum applies.
 */
function if_free_shipping_progress() {
	$cart = WC()->cart;
	if ( ! $cart || ! class_exists( 'WC_Shipping_Zones' ) ) {
		return null;
	}
	$packages = $cart->get_shipping_packages();
	$package  = $packages ? reset( $packages ) : array(
		'destination' => array(
			'country'  => WC()->customer ? WC()->customer->get_shipping_country() : '',
			'state'    => WC()->customer ? WC()->customer->get_shipping_state() : '',
			'postcode' => WC()->customer ? WC()->customer->get_shipping_postcode() : '',
		),
	);
	$best = null;
	foreach ( WC_Shipping_Zones::get_zone_matching_package( $package )->get_shipping_methods( true ) as $method ) {
		if ( 'free_shipping' !== $method->id || ! in_array( $method->requires, array( 'min_amount', 'either' ), true ) ) {
			continue;
		}
		$total = (float) $cart->get_displayed_subtotal();
		if ( 'yes' !== $method->ignore_discounts ) {
			$total -= (float) $cart->get_discount_total() + ( $cart->display_prices_including_tax() ? (float) $cart->get_discount_tax() : 0 );
		}
		$progress = array(
			'min'   => (float) $method->min_amount,
			'total' => max( 0, $total ),
		);
		if ( ! $best || $progress['min'] - $progress['total'] < $best['min'] - $best['total'] ) {
			$best = $progress;
		}
	}
	return $best;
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
			'orderby'    => 'meta_value_num',
			'meta_key'   => 'total_sales', // phpcs:ignore WordPress.DB.SlowDBQuery
			'order'      => 'DESC',
			'exclude'    => $in_cart,
		)
	);
}

/** In-stock variation for the cheapest fit and chosen size, preferring $color, then the default color. */
function if_quick_add_variation( $product, $size, $color = '' ) {
	$fits = if_product_fits( $product );
	if ( ! $fits ) {
		return null;
	}
	$defaults = $product->get_default_attributes();
	$colors   = wc_get_product_terms( $product->get_id(), 'pa_color', array( 'fields' => 'slugs' ) );
	if ( ! empty( $defaults['pa_color'] ) ) {
		array_unshift( $colors, $defaults['pa_color'] );
	}
	if ( $color && in_array( $color, $colors, true ) ) {
		array_unshift( $colors, $color );
	}
	$store = new WC_Product_Data_Store_CPT();
	foreach ( array_unique( $colors ) as $color ) {
		$attributes = array(
			'attribute_pa_fit'   => key( $fits ),
			'attribute_pa_color' => $color,
			'attribute_pa_size'  => $size,
		);
		$variation  = wc_get_product( $store->find_matching_product_variation( $product, $attributes ) );
		if ( $variation && $variation->is_purchasable() && $variation->is_in_stock() ) {
			return array( $variation->get_id(), $attributes );
		}
	}
	return null;
}

add_action(
	'wc_ajax_if_cart_qty',
	function () {
		$key = isset( $_POST['key'] ) ? wc_clean( wp_unslash( $_POST['key'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$qty = isset( $_POST['qty'] ) ? max( 0, (int) $_POST['qty'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
		$item = $key ? WC()->cart->get_cart_item( $key ) : null;
		if ( $item ) {
			$max = $item['data']->get_max_purchase_quantity();
			WC()->cart->set_quantity( $key, $max > 0 ? min( $qty, $max ) : $qty );
		}
		WC_AJAX::get_refreshed_fragments();
	}
);

add_action(
	'wc_ajax_if_quick_add',
	function () {
		$product = wc_get_product( isset( $_POST['product_id'] ) ? absint( $_POST['product_id'] ) : 0 ); // phpcs:ignore WordPress.Security.NonceVerification
		$size    = isset( $_POST['size'] ) ? sanitize_title( wp_unslash( $_POST['size'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$color   = isset( $_POST['color'] ) ? sanitize_title( wp_unslash( $_POST['color'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$match   = ( $product && $product->is_type( 'variable' ) && $size ) ? if_quick_add_variation( $product, $size, $color ) : null;
		if ( ! $match || ! WC()->cart->add_to_cart( $product->get_id(), 1, $match[0], $match[1] ) ) {
			wp_send_json_error( array( 'message' => __( 'This design is sold out in that size.', 'inkfrog' ) ), 400 );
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

/** Discard fragments cached in the browser by an older basket template or another display currency, so the drawer never shows stale markup. */
add_filter(
	'woocommerce_cart_fragment_name',
	function ( $name ) {
		$currency = function_exists( 'if_currency_code' ) ? if_currency_code() : '';
		return $name . '_' . substr( md5( filemtime( IF_CHILD_DIR . '/woocommerce/cart/mini-cart.php' ) . filemtime( __FILE__ ) . $currency ), 0, 8 );
	}
);
