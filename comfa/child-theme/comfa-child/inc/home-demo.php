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

add_action( 'wp', function () {
	if ( ! cf_is_home_demo() || ! ( $menu = (int) get_post_meta( get_queried_object_id(), '_cf_home_demo_menu', true ) ) ) {
		return;
	}
	add_filter( 'theme_mod_nav_menu_locations', function ( $locations ) use ( $menu ) {
		$locations['primary'] = $menu;
		return $locations;
	} );
	add_filter( 'body_class', function ( $classes ) {
		$classes[] = 'cf-home-demo-expanded';
		return $classes;
	} );
	foreach ( array(
		'header_mobile_elements_bottom' => array( 'search-form' ),
		'header_sticky'                 => 1,
		'topbar_show'                   => false,
		'sticky_hide_on_scroll'         => false,
		'bottombar_sticky'              => false,
		'topbar_sticky'                 => false,
		'search_result'                 => 1,
	) as $mod => $value ) {
		add_filter( 'theme_mod_' . $mod, static function () use ( $value ) { return $value; } );
	}
	$page = get_queried_object();
	$ticker = cf_home_demo_ticker_section( $page->post_content );
	if ( '' !== $ticker && ! post_password_required( $page ) ) {
		add_action( 'flatsome_after_header', static function () use ( $ticker ) {
			echo do_shortcode( $ticker );
		}, 5 );
		add_filter( 'the_content', static function ( $content ) use ( $page, $ticker ) {
			if ( (int) get_the_ID() === $page->ID && in_the_loop() && is_main_query() ) {
				$position = strpos( $content, $ticker );
				if ( false !== $position ) {
					return substr_replace( $content, '', $position, strlen( $ticker ) );
				}
			}
			return $content;
		}, 8 );
	}
	add_action( 'flatsome_after_header', 'cf_home_demo_promises' );
} );

function cf_home_demo_ticker_section( $content ) {
	preg_match_all( '/' . get_shortcode_regex( array( 'section' ) ) . '/s', $content, $sections, PREG_SET_ORDER );
	foreach ( $sections as $section ) {
		$attributes = shortcode_parse_atts( $section[3] );
		if ( '' === $section[1] && '' === ( $section[6] ?? '' ) && in_array( 'cf-ticker', preg_split( '/\s+/', $attributes['class'] ?? '' ), true ) && has_shortcode( $section[5] ?? '', 'cf_ticker' ) ) {
			return $section[0];
		}
	}
	return '';
}

function cf_home_demo_promises() {
	$minimum = cf_demo_us_free_shipping_minimum();
	echo '<aside class="cf-demo-promises" aria-label="' . esc_attr__( 'Shopping benefits', 'comfa' ) . '"><ul>';
	if ( null !== $minimum ) {
		echo '<li><a href="' . esc_url( home_url( '/shipping-returns/' ) ) . '">';
		echo $minimum > 0
			? wp_kses_post( sprintf( __( 'Free US shipping from %s', 'comfa' ), wc_price( $minimum ) ) )
			: esc_html__( 'Free US shipping', 'comfa' );
		echo '</a></li>';
	}
	echo '<li><a href="' . esc_url( home_url( '/return-refund-policy/' ) ) . '">' . esc_html__( '60-day returns', 'comfa' ) . '</a></li>';
	echo '<li>' . esc_html__( 'Printed in the US', 'comfa' ) . '</li></ul></aside>';
}

add_shortcode( 'cf_home_demo_print', function ( $attributes ) {
	$attributes = shortcode_atts( array( 'sku' => '', 'title' => '', 'edition' => '', 'image' => 0 ), $attributes, 'cf_home_demo_print' );
	$product_id = wc_get_product_id_by_sku( $attributes['sku'] );
	$image_id = absint( $attributes['image'] );
	if ( ! $image_id || ! $product_id || 'publish' !== get_post_status( $product_id ) ) {
		return '';
	}
	$url = get_permalink( $product_id );
	$variation_ids = get_posts( array(
		'post_type'      => 'product_variation',
		'post_status'    => 'publish',
		'post_parent'    => $product_id,
		'meta_key'       => '_thumbnail_id',
		'meta_value'     => $image_id,
		'fields'         => 'ids',
		'posts_per_page' => 1,
	) );
	if ( $variation_ids && ( $variation = wc_get_product( $variation_ids[0] ) ) ) {
		$edition_attributes = array_intersect_key( $variation->get_variation_attributes(), array_flip( array( 'attribute_pa_style', 'attribute_pa_product', 'attribute_pa_color' ) ) );
		$url = add_query_arg( array_filter( $edition_attributes ), $url );
	}
	$wishlist = shortcode_exists( 'yith_wcwl_add_to_wishlist' )
		? do_shortcode( sprintf( '[yith_wcwl_add_to_wishlist product_id="%d" icon="fa-heart-o" added_icon="fa-heart"]', $product_id ) )
		: '';
	return '<div class="cf-discover-card">'
		. do_shortcode( sprintf( '[ux_image id="%d" image_size="medium_large" link="%s"]', $image_id, esc_url_raw( $url ) ) )
		. '<div class="cf-discover-caption"><div><a href="' . esc_url( $url ) . '"><strong>' . esc_html( $attributes['title'] ) . '</strong></a>'
		. ' <span>' . esc_html__( 'by Comfa', 'comfa' ) . ' &middot; </span><a class="cf-discover-edition" href="' . esc_url( $url ) . '">' . esc_html( $attributes['edition'] ) . '</a></div>'
		. ( $wishlist ? '<div class="cf-discover-wishlist">' . $wishlist . '</div>' : '' )
		. '</div></div>';
} );

add_filter( 'pre_do_shortcode_tag', function ( $output, $tag, $attributes ) {
	if ( false === $output && 'section' === $tag && in_array( 'cf-demo-closing', preg_split( '/\s+/', $attributes['class'] ?? '' ), true ) && cf_is_home_demo() && ! wc_reviews_enabled() ) {
		return '';
	}
	return $output;
}, 10, 3 );

add_shortcode( 'cf_home_demo_reviews', function () {
	if ( ! cf_is_home_demo() || ! wc_reviews_enabled() ) {
		return '';
	}
	$reviews = get_comments( array(
		'status'      => 'approve',
		'type'        => 'review',
		'post_type'   => 'product',
		'post_status' => 'publish',
		'meta_query'  => array(
			array( 'key' => '_cf_seed', 'compare' => 'NOT EXISTS' ),
			array( 'key' => 'rating', 'value' => array( 1, 5 ), 'type' => 'NUMERIC', 'compare' => 'BETWEEN' ),
		),
	) );
	$reviews = array_filter( $reviews, static function ( $review ) {
		return '' === get_post_field( 'post_password', $review->comment_post_ID ) && comments_open( $review->comment_post_ID );
	} );
	if ( ! $reviews ) {
		return '<p>' . esc_html__( 'No customer reviews yet.', 'comfa' ) . '</p>';
	}
	$average = array_sum( array_map( static function ( $review ) {
		return (int) get_comment_meta( $review->comment_ID, 'rating', true );
	}, $reviews ) ) / count( $reviews );
	$html = '<div class="cf-demo-review-average">' . wc_get_rating_html( $average ) . ' ' . esc_html( sprintf( __( '%s out of 5', 'comfa' ), number_format_i18n( $average, 1 ) ) ) . '</div><div class="cf-demo-review-grid">';
	foreach ( array_slice( $reviews, 0, 3 ) as $review ) {
		$photo = '';
		$image = new WP_HTML_Tag_Processor( $review->comment_content );
		if ( $image->next_tag( 'IMG' ) && preg_match( '/(?:^|\s)wp-image-(\d+)(?:\s|$)/', (string) $image->get_attribute( 'class' ), $match ) ) {
			$photo = wp_get_attachment_image( (int) $match[1], 'medium' );
		}
		$html .= '<figure>' . $photo . '<blockquote>' . esc_html( wp_trim_words( wp_strip_all_tags( $review->comment_content ), 32 ) ) . '</blockquote><figcaption>' . esc_html( $review->comment_author ) . ' · <a href="' . esc_url( get_permalink( $review->comment_post_ID ) ) . '">' . esc_html( get_the_title( $review->comment_post_ID ) ) . '</a></figcaption></figure>';
	}
	return $html . '</div>';
} );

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
