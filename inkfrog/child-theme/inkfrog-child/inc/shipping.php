<?php
/**
 * Free shipping replaces paid delivery rates once the order qualifies (pickup stays).
 */

defined( 'ABSPATH' ) || exit;

add_filter(
	'woocommerce_package_rates',
	function ( $rates ) {
		$free = array_filter(
			$rates,
			function ( $rate ) {
				return in_array( $rate->get_method_id(), array( 'free_shipping', 'local_pickup', 'pickup_location' ), true );
			}
		);
		$has_free = array_filter(
			$free,
			function ( $rate ) {
				return 'free_shipping' === $rate->get_method_id();
			}
		);
		return $has_free ? $free : $rates;
	},
	100
);
