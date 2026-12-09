<?php
/**
 * Display-only currency switcher (USD / EUR / GBP / VND).
 *
 * The store still charges in its base currency: cart, checkout, account pages and
 * order e-mails always show the base currency. Rates are fixed demo values; change
 * them with the `if_currency_rates` filter (or replace with a live-rate plugin).
 */

defined( 'ABSPATH' ) || exit;

function if_currencies() {
	return apply_filters(
		'if_currency_rates',
		array(
			'USD' => array( 'rate' => 1, 'decimals' => 2, 'format' => '%1$s%2$s', 'thousand' => ',', 'decimal' => '.' ),
			'EUR' => array( 'rate' => 0.92, 'decimals' => 2, 'format' => '%1$s%2$s', 'thousand' => ',', 'decimal' => '.' ),
			'GBP' => array( 'rate' => 0.79, 'decimals' => 2, 'format' => '%1$s%2$s', 'thousand' => ',', 'decimal' => '.' ),
			'VND' => array( 'rate' => 25400, 'decimals' => 0, 'format' => '%2$s%1$s', 'thousand' => '.', 'decimal' => ',' ),
		)
	);
}

function if_currency_code() {
	$code = isset( $_COOKIE['if_currency'] ) ? strtoupper( sanitize_key( wp_unslash( $_COOKIE['if_currency'] ) ) ) : '';
	return isset( if_currencies()[ $code ] ) ? $code : get_woocommerce_currency();
}

/** Whether prices on this request should be shown in the visitor's chosen currency. */
function if_currency_converting() {
	if ( if_currency_code() === get_woocommerce_currency() || ! isset( if_currencies()[ get_woocommerce_currency() ] ) ) {
		return false;
	}
	if ( ( is_admin() && ! wp_doing_ajax() ) || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || did_action( 'woocommerce_email_header' ) ) {
		return false;
	}
	$wc_ajax = isset( $_GET['wc-ajax'] ) ? sanitize_key( wp_unslash( $_GET['wc-ajax'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	if ( in_array( $wc_ajax, array( 'update_order_review', 'checkout', 'apply_coupon', 'remove_coupon', 'update_shipping_method', 'get_cart_totals' ), true ) ) {
		return false;
	}
	return ! ( did_action( 'wp' ) && ( is_cart() || is_checkout() || is_account_page() ) );
}

/** Money settings for scripts that format prices in the browser. */
function if_currency_js() {
	$code = if_currency_converting() ? if_currency_code() : get_woocommerce_currency();
	$c    = if_currencies()[ $code ] ?? array( 'rate' => 1, 'decimals' => wc_get_price_decimals(), 'format' => get_woocommerce_price_format(), 'thousand' => wc_get_price_thousand_separator(), 'decimal' => wc_get_price_decimal_separator() );
	if ( $code === get_woocommerce_currency() ) {
		$c = array_merge( $c, array( 'rate' => 1, 'decimals' => wc_get_price_decimals(), 'format' => get_woocommerce_price_format(), 'thousand' => wc_get_price_thousand_separator(), 'decimal' => wc_get_price_decimal_separator() ) );
	}
	return array_merge(
		$c,
		array(
			'format' => html_entity_decode( $c['format'] ),
			'symbol' => html_entity_decode( get_woocommerce_currency_symbol( $code ) ),
		)
	);
}

add_action(
	'init',
	function () {
		if ( empty( $_GET['currency'] ) || is_admin() ) { // phpcs:ignore WordPress.Security.NonceVerification
			return;
		}
		$code = strtoupper( sanitize_key( wp_unslash( $_GET['currency'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification
		if ( isset( if_currencies()[ $code ] ) ) {
			setcookie( 'if_currency', $code, time() + MONTH_IN_SECONDS, COOKIEPATH ? COOKIEPATH : '/', COOKIE_DOMAIN, is_ssl(), true );
			wp_safe_redirect( remove_query_arg( 'currency' ) );
			exit;
		}
	}
);

add_filter(
	'raw_woocommerce_price',
	function ( $price ) {
		return if_currency_converting() ? $price * if_currencies()[ if_currency_code() ]['rate'] : $price;
	}
);

add_filter(
	'wc_price_args',
	function ( $args ) {
		if ( ! if_currency_converting() || ( $args['currency'] && $args['currency'] !== get_woocommerce_currency() ) ) {
			return $args;
		}
		$c = if_currencies()[ if_currency_code() ];
		return array_merge(
			$args,
			array(
				'currency'           => if_currency_code(),
				'decimals'           => $c['decimals'],
				'price_format'       => $c['format'],
				'thousand_separator' => $c['thousand'],
				'decimal_separator'  => $c['decimal'],
			)
		);
	}
);

add_shortcode(
	'if_currency',
	function () {
		$current = if_currency_code();
		$items   = '';
		foreach ( array_keys( if_currencies() ) as $code ) {
			$items .= sprintf(
				'<li><a href="%1$s" rel="nofollow"%2$s>%3$s %4$s</a></li>',
				esc_url( add_query_arg( 'currency', $code ) ),
				$code === $current ? ' aria-current="true"' : '',
				esc_html( $code ),
				esc_html( html_entity_decode( get_woocommerce_currency_symbol( $code ) ) )
			);
		}
		return sprintf(
			'<div class="if-currency"><button type="button" class="if-currency__btn" aria-haspopup="true">%1$s %2$s<span aria-hidden="true">▾</span></button><ul class="if-currency__list">%3$s<li class="if-currency__note">%4$s</li></ul></div>',
			esc_html( $current ),
			esc_html( html_entity_decode( get_woocommerce_currency_symbol( $current ) ) ),
			$items,
			/* translators: %s: store currency code */
			esc_html( sprintf( __( 'Checkout is charged in %s.', 'inkfrog' ), get_woocommerce_currency() ) )
		);
	}
);

/** Remind shoppers browsing in another currency that payment is in the store currency. */
function if_currency_checkout_notice() {
	if ( if_currency_code() !== get_woocommerce_currency() ) {
		/* translators: 1: chosen currency, 2: store currency */
		echo '<div class="woocommerce-info if-currency-notice">' . esc_html( sprintf( __( 'You were browsing in %1$s. Your order is charged in %2$s.', 'inkfrog' ), if_currency_code(), get_woocommerce_currency() ) ) . '</div>';
	}
}
add_action( 'woocommerce_before_cart', 'if_currency_checkout_notice' );
add_action( 'woocommerce_before_checkout_form', 'if_currency_checkout_notice', 5 );
