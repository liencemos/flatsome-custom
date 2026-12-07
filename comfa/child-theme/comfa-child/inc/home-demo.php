<?php
/**
 * Keep the homepage concept isolated from the storefront.
 */

defined( 'ABSPATH' ) || exit;

function cf_home_demo_id() {
	$page = get_page_by_path( 'home-demo', OBJECT, 'page' );
	return $page && get_post_meta( $page->ID, '_cf_home_demo_footer', true ) ? $page->ID : 0;
}

function cf_is_home_demo() {
	return is_page( 'home-demo' ) && (int) get_queried_object_id() === cf_home_demo_id();
}

add_filter( 'pre_do_shortcode_tag', function ( $output, $tag, $attributes, $match ) {
	if ( false !== $output || 'ux_products' !== $tag || ! cf_is_home_demo() || ! function_exists( 'ux_products' ) ) {
		return $output;
	}
	$options = array(
		'product_hover'          => 'fade_in_back',
		'swatches_box_attribute' => wc_attribute_taxonomy_id_by_name( 'pa_color' ),
		'swatches_box_layout'    => 'limit',
		'swatches_box_limit'     => 3,
		'swatches_box_shape'     => 'circle',
	);
	$option_filters = array();
	foreach ( $options as $name => $value ) {
		$option_filters[ $name ] = static function () use ( $value ) { return $value; };
		add_filter( 'theme_mod_' . $name, $option_filters[ $name ], 99 );
	}
	add_filter( 'flatsome_woocommerce_get_alt_product_thumbnail', 'cf_demo_card_rear' );
	add_action( 'woocommerce_before_shop_loop_item_title', 'cf_demo_card_badges', 20 );
	try {
		$attributes['class']      = trim( ( $attributes['class'] ?? '' ) . ' cf-catalog-demo-card' );
		$attributes['back_image'] = true;
		$output = ux_products( $attributes, $match[5] ?? null, $tag );
	} finally {
		remove_action( 'woocommerce_before_shop_loop_item_title', 'cf_demo_card_badges', 20 );
		remove_filter( 'flatsome_woocommerce_get_alt_product_thumbnail', 'cf_demo_card_rear' );
		foreach ( $option_filters as $name => $callback ) {
			remove_filter( 'theme_mod_' . $name, $callback, 99 );
		}
	}
	return apply_filters( 'do_shortcode_tag', $output, $tag, $attributes, $match );
}, 10, 4 );

function cf_demo_us_free_shipping_minimum() {
	$countries = WC()->countries;
	if ( 'disabled' === get_option( 'woocommerce_ship_to_countries' ) || ! isset( $countries->get_shipping_countries()['US'] ) ) {
		return null;
	}

	$bare_zone = WC_Shipping_Zones::get_zone_matching_package( array(
		'destination' => array( 'country' => 'US', 'state' => '', 'postcode' => '' ),
	) );
	$zone_methods = array( $bare_zone->get_id() => $bare_zone->get_shipping_methods( true ) );
	$continent    = $countries->get_continent_code_for_country( 'US' );
	foreach ( WC_Shipping_Zones::get_zones() as $id => $zone ) {
		if ( isset( $zone_methods[ $id ] ) ) {
			continue;
		}
		$regions = array_filter( $zone['zone_locations'], static function ( $location ) {
			return 'postcode' !== $location->type;
		} );
		// WooCommerce treats postcode-only zones as geographically unrestricted.
		if ( ! $regions ) {
			$zone_methods[ $id ] = $zone['shipping_methods'];
		}
		foreach ( $regions as $location ) {
			if ( ( 'country' === $location->type && 'US' === $location->code )
				|| ( 'state' === $location->type && 0 === strpos( $location->code, 'US:' ) )
				|| ( 'continent' === $location->type && $continent === $location->code ) ) {
				$zone_methods[ $id ] = $zone['shipping_methods'];
				break;
			}
		}
	}

	$minimum = 0.0;
	foreach ( $zone_methods as $methods ) {
		$zone_minimum = null;
		foreach ( $methods as $method ) {
			if ( 'free_shipping' !== $method->id || 'yes' !== $method->enabled ) {
				continue;
			}
			$requires = $method->get_option( 'requires' );
			if ( '' === $requires ) {
				$zone_minimum = 0.0;
				break;
			}
			if ( in_array( $requires, array( 'min_amount', 'either' ), true ) ) {
				$amount = (float) $method->get_option( 'min_amount' );
				$zone_minimum = null === $zone_minimum ? $amount : min( $zone_minimum, $amount );
			}
		}
		if ( null === $zone_minimum ) {
			return null;
		}
		$minimum = max( $minimum, $zone_minimum );
	}
	return $minimum;
}

function cf_demo_card_badges() {
	global $product;
	if ( ! $product instanceof WC_Product ) {
		return;
	}
	$badge = strtolower( (string) $product->get_meta( '_cf_badge' ) );
	$created = $product->get_date_created();
	$is_new = 'new' === $badge || has_term( 'new', 'product_tag', $product->get_id() ) || ( $created && $created->getTimestamp() > time() - 30 * DAY_IN_SECONDS );
	$is_best = in_array( $badge, array( 'in demand', 'best seller' ), true ) || has_term( 'best-seller', 'product_tag', $product->get_id() );
	$threshold = cf_demo_us_free_shipping_minimum();
	$max_price = $product->is_type( 'variable' ) ? (float) $product->get_variation_price( 'max' ) : (float) $product->get_price();
	$min_price = $product->is_type( 'variable' ) ? (float) $product->get_variation_price() : $max_price;
	$free_ship = null !== $threshold && $max_price >= $threshold && $product->needs_shipping();
	if ( ! $is_new && ! $is_best && ! $free_ship ) {
		return;
	}
	echo '<div class="cf-demo-card-badges">';
	if ( $is_new ) {
		echo '<span class="badge-inner cf-demo-card-badge cf-demo-card-badge--new">' . esc_html__( 'New', 'comfa' ) . '</span>';
	}
	if ( $is_best ) {
		echo '<span class="badge-inner cf-demo-card-badge">' . esc_html__( 'Best seller', 'comfa' ) . '</span>';
	}
	if ( $free_ship ) {
		echo '<span class="badge-inner cf-demo-card-badge cf-demo-card-badge--ship">' . esc_html__( 'Free ship', 'comfa' ) . '<small>' . ( $min_price < $threshold ? esc_html__( 'Eligible US packs', 'comfa' ) : esc_html__( 'Eligible US orders', 'comfa' ) ) . '</small></span>';
	}
	echo '</div>';
}

function cf_demo_card_rear( $html ) {
	global $product;
	if ( ! $product instanceof WC_Product || ! $product->get_meta( '_cf_seed' ) ) {
		return $html;
	}
	$term = get_term_by( 'slug', $product->get_variation_default_attribute( 'pa_color' ), 'pa_color' );
	$colour = $term ? sanitize_hex_color( get_term_meta( $term->term_id, 'ux_color', true ) ) : '';
	if ( ! $colour ) {
		return $html;
	}
	if ( has_term( 'beanies', 'product_cat', $product->get_id() ) ) {
		$shape = 'M49 193V151c0-39 20-62 51-62s51 23 51 62v42Q100 204 49 193Z';
		$seams = 'M49 170q51 9 102 0M62 190v-39q0-39 27-57m0 101v-44q0-34 8-57m13 101v-44q0-34-8-57m36 97v-40q0-39-27-57';
	} elseif ( has_term( 'caps', 'product_cat', $product->get_id() ) ) {
		$shape = 'M28 176q0-70 72-74 72 4 72 74l-48 5v-16a24 24 0 0 0-48 0v16Zm41-5h64v10H69Z';
		$seams = 'M99 106q-38 12-43 61m45-61q38 12 43 61M30 167l42 6m57 0 42-6M84 176h31';
	} elseif ( has_term( 't-shirts', 'product_cat', $product->get_id() ) ) {
		$shape = 'M75 58q25 8 50 0l29 9 32 47-31 20-14-18 4 93q-45 6-90 0l4-93-14 18-31-20 32-47Z';
		$seams = 'M73 61q27 13 54 0M46 70l13 46m95-46-13 46M20 111l24 16m136-16-24 16M57 202q43 5 86 0';
	} else {
		return $html;
	}
	$view = '<rect width="200" height="266" fill="#f3f3f1"/><path d="' . $shape . '" fill="currentColor"/><path d="' . $shape . '" fill="none" stroke="#12151a" stroke-opacity=".22"/><path d="' . $seams . '" fill="none" stroke="#f7f6f1" stroke-opacity=".46" stroke-width="1.5"/>';
	return '<svg class="show-on-hover absolute fill hide-for-small back-image cf-demo-card-rear" viewBox="0 0 200 266" preserveAspectRatio="xMidYMid slice" style="color:' . esc_attr( $colour ) . '" aria-hidden="true" focusable="false">' . $view . '</svg>';
}

add_action(
	'flatsome_footer',
	function () {
		if ( cf_is_home_demo() ) {
			$block = (int) get_post_meta( get_queried_object_id(), '_cf_home_demo_footer', true );
			echo do_shortcode( '[block id="' . $block . '"]' );
		}
	},
	9
);

add_filter(
	'wp_robots',
	function ( $robots ) {
		if ( cf_is_home_demo() ) {
			unset( $robots['index'] );
			$robots['noindex'] = true;
		}
		return $robots;
	}
);

add_filter(
	'wp_sitemaps_posts_query_args',
	function ( $query, $type ) {
		if ( 'page' === $type && ( $id = cf_home_demo_id() ) ) {
			$query['post__not_in']   = (array) ( $query['post__not_in'] ?? array() );
			$query['post__not_in'][] = $id;
		}
		return $query;
	},
	10,
	2
);

add_filter(
	'wp_list_pages_excludes',
	function ( $excluded ) {
		if ( ( $id = cf_home_demo_id() ) ) {
			$excluded[] = $id;
		}
		return $excluded;
	}
);
