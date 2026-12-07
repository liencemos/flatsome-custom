<?php
/**
 * Free shipping replaces paid rates once the order qualifies.
 */

defined( 'ABSPATH' ) || exit;

add_filter(
	'woocommerce_package_rates',
	function ( $rates ) {
		$free = array_filter(
			$rates,
			function ( $rate ) {
				return 'free_shipping' === $rate->get_method_id();
			}
		);
		return $free ? $free : $rates;
	},
	100
);
