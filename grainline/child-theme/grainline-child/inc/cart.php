<?php
/**
 * Bag: page heading, free-shipping progress, empty state, cross-sells.
 */

defined( 'ABSPATH' ) || exit;

add_filter( 'theme_mod_cart_icon_style', static function () { return 'plain'; } );
add_filter( 'theme_mod_custom_cart_icon', '__return_zero', 20 );
add_filter( 'theme_mod_account_icon_style', static function () { return 'plain'; } );

add_filter(
	'theme_mod_header_mobile_elements_right',
	static function ( $elements ) {
		if ( ! is_array( $elements ) || in_array( 'account', $elements, true ) ||
			in_array( 'account', (array) get_theme_mod( 'header_mobile_elements_left' ), true ) ||
			in_array( 'account', (array) get_theme_mod( 'header_mobile_elements_top' ), true ) ||
			in_array( 'account', (array) get_theme_mod( 'header_mobile_elements_bottom' ), true ) ) {
			return $elements;
		}
		$cart = array_search( 'cart', array_values( $elements ), true );
		if ( false !== $cart ) {
			array_splice( $elements, $cart, 0, 'account' );
		}
		return $elements;
	}
);

function gl_header_cart_icon( $count ) {
	$label = number_format_i18n( $count );
	/* translators: %s: number of items in the cart. */
	$name = sprintf( _n( 'Cart, %s item', 'Cart, %s items', $count, 'grainline' ), $label );

	return '<span class="gl-header-icon gl-header-cart-icon"><span class="screen-reader-text">' . esc_html( $name ) . '</span>'
		. '<svg viewBox="0 0 30 30" width="30" height="30" aria-hidden="true" focusable="false">'
		. '<path d="M9.75 9V8a5.25 5.25 0 0 1 10.5 0v1M3.3 9h23.4a1 1 0 0 1 1 1.15l-2.1 15.1a1 1 0 0 1-1 .85H5.4a1 1 0 0 1-1-.85l-2.1-15.1a1 1 0 0 1 1-1.15Z" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>'
		. '<text x="15" y="21" text-anchor="middle"' . ( $count > 999 ? ' class="gl-header-cart-icon__compact"' : '' ) . '>' . esc_html( $count > 999 ? '999+' : $label ) . '</text></svg></span>';
}

add_filter(
	'flatsome_icon',
	static function ( $html, $name, $size, $atts ) {
		if ( str_starts_with( $name, 'icon-shopping-' ) && isset( $atts['data-icon-label'] ) ) {
			return gl_header_cart_icon( (int) $atts['data-icon-label'] );
		}
		if ( 'icon-user' === $name ) {
			return '<span class="gl-header-icon gl-header-account-icon">'
				. '<svg viewBox="0 0 30 30" width="30" height="30" aria-hidden="true" focusable="false" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">'
				. '<circle cx="15" cy="8.5" r="5.25"/><path d="M3.75 26.1v-1.6a11.25 8.2 0 0 1 22.5 0v1.6"/></svg></span>';
		}
		return $html;
	},
	10,
	4
);

add_filter(
	'flatsome_html_atts',
	static function ( $atts ) {
		$classes = explode( ' ', implode( ' ', (array) ( $atts['class'] ?? array() ) ) );
		if ( in_array( 'header-cart-link', $classes, true ) && in_array( 'nav-top-link', $classes, true ) ) {
			unset( $atts['aria-label'] );
		}
		return $atts;
	}
);

add_filter(
	'woocommerce_add_to_cart_fragments',
	static function ( $fragments ) {
		$fragments['.header .gl-header-cart-icon'] = gl_header_cart_icon( WC()->cart->get_cart_contents_count() );
		return $fragments;
	}
);

/**
 * Free-shipping rule for the customer's shipping zone, read from WooCommerce so the
 * bag never promises what checkout does not offer.
 *
 * @return array|null { minimum, ignore_discounts } or null when the zone has no minimum-based free shipping.
 */
function gl_free_shipping_rule() {
	$packages = WC()->cart->get_shipping_packages();
	if ( ! $packages ) {
		return null;
	}
	$zone = WC_Shipping_Zones::get_zone_matching_package( reset( $packages ) );
	$rule = null;
	foreach ( $zone->get_shipping_methods( true ) as $method ) {
		if ( 'free_shipping' !== $method->id ) {
			continue;
		}
		$requires = (string) $method->get_option( 'requires' );
		if ( '' === $requires ) {
			return array( 'minimum' => 0.0, 'ignore_discounts' => false );
		}
		if ( in_array( $requires, array( 'min_amount', 'either' ), true ) ) {
			$minimum = (float) $method->get_option( 'min_amount' );
			if ( null === $rule || $minimum < $rule['minimum'] ) {
				$rule = array( 'minimum' => $minimum, 'ignore_discounts' => 'yes' === $method->get_option( 'ignore_discounts' ) );
			}
		}
	}
	return $rule;
}

function gl_bag_progress() {
	if ( ! WC()->cart || WC()->cart->is_empty() || ! WC()->cart->needs_shipping() ) {
		return;
	}
	$rule = gl_free_shipping_rule();
	if ( ! $rule ) {
		return;
	}
	$threshold = $rule['minimum'];
	$cart      = WC()->cart;
	$subtotal  = $cart->get_displayed_subtotal();
	if ( ! $rule['ignore_discounts'] ) {
		$subtotal -= $cart->get_discount_total();
		if ( $cart->display_prices_including_tax() ) {
			$subtotal -= $cart->get_discount_tax();
		}
	}
	$subtotal  = \Automattic\WooCommerce\Utilities\NumberUtil::round( $subtotal, wc_get_price_decimals() );
	$remaining = max( 0, $threshold - $subtotal );
	$percent   = $threshold > 0 ? min( 100, max( 0, $subtotal / $threshold * 100 ) ) : 100;
	$message   = $remaining > 0
		/* translators: %s: amount left. */
		? sprintf( __( 'You are %s away from free shipping', 'grainline' ), wc_price( $remaining ) )
		: __( 'You have unlocked free shipping', 'grainline' );
	echo '<div class="gl-bag-progress"><p>' . wp_kses_post( $message ) . '</p><div class="gl-bag-progress__bar" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="' . esc_attr( (string) round( $percent ) ) . '"><span style="width:' . esc_attr( (string) round( $percent, 2 ) ) . '%"></span></div>';
	echo '</div>';
}
add_action( 'woocommerce_before_mini_cart_contents', 'gl_bag_progress', 5 );
add_action( 'woocommerce_before_cart_table', 'gl_bag_progress', 5 );

/**
 * Bag page heading with the item count. It sits inside the cart form, the part WooCommerce re-renders after every update.
 */
function gl_bag_heading() {
	$count = WC()->cart->get_cart_contents_count();
	printf(
		'<header class="gl-bag-head"><h1 class="gl-bag-head__title">%1$s</h1><p class="gl-bag-head__count">%2$s</p></header>',
		esc_html__( 'Your Bag', 'grainline' ),
		/* translators: %s: number of items. */
		esc_html( sprintf( _n( '%s item', '%s items', $count, 'grainline' ), number_format_i18n( $count ) ) )
	);
}
add_action( 'woocommerce_before_cart_table', 'gl_bag_heading', 1 );

/**
 * Replace WooCommerce's empty-cart message with the editable "bag-empty" UX Block.
 */
function gl_bag_empty() {
	$block = get_page_by_path( gl_store_block_slug( 'bag-empty' ), OBJECT, 'blocks' );
	if ( ! $block || 'publish' !== $block->post_status || '' === trim( $block->post_content ) || ! shortcode_exists( 'block' ) ) {
		return;
	}
	$content = do_shortcode( '[block id="' . (int) $block->ID . '"]' );
	if ( '' === trim( $content ) ) {
		return;
	}
	remove_action( 'woocommerce_cart_is_empty', 'wc_empty_cart_message', 10 );
	echo '<div class="woocommerce-notices-wrapper wc-empty-cart-message gl-bag-empty">' . $content . '</div>';
}
add_action( 'woocommerce_cart_is_empty', 'gl_bag_empty', 9 );

// Cross-sells stay where Flatsome prints them, under the items; three fit that column.
add_filter( 'woocommerce_cross_sells_columns', function () { return 3; } );
add_filter( 'woocommerce_cross_sells_total', function () { return 3; } );

add_filter(
	'woocommerce_shipping_package_name',
	function ( $name, $index ) {
		return 0 === (int) $index && count( WC()->shipping()->get_packages() ) < 2 ? __( 'Shipping', 'woocommerce' ) : $name;
	},
	10,
	2
);

add_filter(
	'woocommerce_product_add_to_cart_text',
	function ( $text, $product ) {
		return $product->is_type( 'variable' ) ? __( 'Choose Options', 'grainline' ) : $text;
	},
	10,
	2
);

add_filter(
	'gettext',
	function ( $translation, $text, $domain ) {
		if ( 'flatsome' === $domain ) {
			return 'Shopping Cart' === $text && $translation === $text ? 'Bag' : $translation;
		}
		if ( 'woocommerce' !== $domain ) {
			return $translation;
		}
		$map = array(
			'View cart'                         => 'View Bag',
			'Cart totals'                       => 'Order Summary',
			'Proceed to checkout'               => 'Checkout',
			'Add to cart'                       => 'Add to Bag',
			'Update cart'                       => 'Update Bag',
			'Your cart is currently empty.'     => 'Your bag is empty.',
			'You may be interested in&hellip;'  => 'Goes well with',
		);
		return isset( $map[ $text ] ) && $translation === $text ? $map[ $text ] : $translation;
	},
	10,
	3
);

/**
 * The welcome code is for first orders only. Eligibility is checked against the
 * account that owns the bag or order; guest emails are not looked up, because
 * anyone can type any address (WooCommerce's own per-customer limit still applies).
 */
function gl_customer_has_ordered( $user_id, $exclude_order_id = 0 ) {
	if ( ! $user_id ) {
		return false;
	}
	$statuses = array_diff( array_keys( wc_get_order_statuses() ), array( 'wc-cancelled', 'wc-failed', 'wc-refunded', 'wc-checkout-draft' ) );
	return (bool) wc_get_orders(
		array(
			'customer_id' => $user_id,
			'status'      => $statuses,
			'limit'       => 1,
			'return'      => 'ids',
			'exclude'     => array_filter( array( (int) $exclude_order_id ) ),
		)
	);
}

function gl_is_welcome_coupon( $code ) {
	$welcome = (string) gl_setting( 'welcome_code' );
	return '' !== $welcome && wc_format_coupon_code( $welcome ) === wc_format_coupon_code( $code );
}

add_filter(
	'woocommerce_coupon_is_valid',
	function ( $valid, $coupon, $discounts = null ) {
		if ( ! $valid || ! gl_is_welcome_coupon( $coupon->get_code() ) ) {
			return $valid;
		}
		// In the order editor the coupon belongs to the order's customer, not the staff member.
		$object  = $discounts instanceof WC_Discounts ? $discounts->get_object() : null;
		$ordered = $object instanceof WC_Order
			? gl_customer_has_ordered( $object->get_customer_id(), $object->get_id() )
			: gl_customer_has_ordered( get_current_user_id() );
		if ( $ordered ) {
			throw new Exception( esc_html__( 'This code is for first orders only.', 'grainline' ), 100 );
		}
		return $valid;
	},
	10,
	3
);

/**
 * WooCommerce links [privacy_policy] to the Settings > Privacy page even while that page is a draft.
 */
function gl_unlink_unpublished_privacy_policy( $text ) {
	$page_id = wc_privacy_policy_page_id();
	if ( $page_id && 'publish' !== get_post_status( $page_id ) ) {
		$text = str_replace( '[privacy_policy]', __( 'privacy policy', 'woocommerce' ), $text );
	}
	return $text;
}
add_filter( 'woocommerce_get_privacy_policy_text', 'gl_unlink_unpublished_privacy_policy' );
add_filter( 'woocommerce_get_terms_and_conditions_checkbox_text', 'gl_unlink_unpublished_privacy_policy' );
