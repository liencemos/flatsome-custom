<?php
/**
 * Product page: brand line, price and financing, shipping promises, expert card, and Overview / Tech Specs / Reviews sections.
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'wp',
	function () {
		if ( ! function_exists( 'is_product' ) || ! is_product() ) {
			return;
		}
		remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_rating', 10 );
		remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_price', 10 );
		remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_meta', 40 );
		remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_sharing', 50 );
		remove_action( 'woocommerce_after_single_product_summary', 'woocommerce_output_product_data_tabs', 10 );
		add_action( 'woocommerce_single_product_summary', 'th_pdp_brand', 4 );
		add_action( 'woocommerce_single_product_summary', 'th_pdp_id_line', 6 );
		add_action( 'woocommerce_single_product_summary', 'th_pdp_price', 10 );
		add_action( 'woocommerce_single_product_summary', 'th_pdp_promises', 25 );
		add_action( 'woocommerce_single_product_summary', 'th_pdp_expert', 45 );
		add_action( 'woocommerce_after_single_product_summary', 'th_pdp_sections', 10 );
	}
);

add_filter(
	'woocommerce_product_single_add_to_cart_text',
	function () {
		return __( 'Add to Cart', 'tonehaus' );
	}
);

function th_pdp_brand() {
	global $product;
	if ( ! taxonomy_exists( 'product_brand' ) ) {
		return;
	}
	$terms = get_the_terms( $product->get_id(), 'product_brand' );
	if ( ! $terms || is_wp_error( $terms ) ) {
		return;
	}
	$link = get_term_link( $terms[0] );
	echo '<p class="th-pdp-brand">' . ( is_wp_error( $link ) ? esc_html( $terms[0]->name ) : '<a href="' . esc_url( $link ) . '">' . esc_html( $terms[0]->name ) . '</a>' ) . '</p>';
}

function th_pdp_id_line() {
	global $product;
	echo '<div class="th-pdp-id">';
	$count = $product->get_review_count();
	if ( $count && wc_review_ratings_enabled() ) {
		$tag = comments_open() ? 'a href="#th-reviews"' : 'span';
		echo '<' . $tag . ' class="th-pdp-id__rating">' . wc_get_rating_html( $product->get_average_rating(), $count ) . '<span>' . esc_html( sprintf( /* translators: %d: review count. */ _n( '%d Review', '%d Reviews', $count, 'tonehaus' ), $count ) ) . '</span></' . strtok( $tag, ' ' ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
	if ( $product->get_sku() ) {
		echo '<span class="th-pdp-id__sku">' . esc_html__( 'Item ID:', 'tonehaus' ) . ' ' . esc_html( $product->get_sku() ) . '</span>';
	}
	echo '</div>';
}

function th_pdp_price() {
	global $product;
	echo '<div class="th-pdp-price">';
	if ( $product->is_type( 'simple' ) && $product->is_on_sale() ) {
		echo '<p class="th-pdp-price__now">' . wc_price( wc_get_price_to_display( $product ) ) . $product->get_price_suffix() . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo '<p class="th-pdp-price__was">' . esc_html__( 'List Price:', 'tonehaus' ) . ' <del>' . wc_price( wc_get_price_to_display( $product, array( 'price' => $product->get_regular_price() ) ) ) . '</del>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo ' <span class="th-pdp-price__save">' . esc_html( sprintf( /* translators: %s: amount saved. */ __( 'You save %s', 'tonehaus' ), wp_strip_all_tags( wc_price( th_product_saving( $product ) ) ) ) ) . '</span></p>';
	} else {
		echo '<div class="th-pdp-price__now">' . $product->get_price_html() . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
	$months = (int) th_setting( 'finance_months' );
	$price  = (float) wc_get_price_to_display( $product );
	// Variable products change price per variation, so a single monthly quote would be wrong.
	if ( $months > 0 && $price >= 199 && ! $product->is_type( 'variable' ) ) {
		echo '<p class="th-pdp-price__finance">' . sprintf(
			/* translators: 1: monthly payment, 2: number of months. */
			esc_html__( 'or %1$s/mo for %2$d months with the Tonehaus Card', 'tonehaus' ),
			'<strong>' . wp_strip_all_tags( wc_price( ceil( $price / $months ), array( 'decimals' => 0 ) ) ) . '</strong>', // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			(int) $months
		) . ' <a href="' . esc_url( home_url( '/financing/' ) ) . '">' . esc_html__( 'Learn more', 'tonehaus' ) . '</a></p>';
	}
	echo '</div>';
}

function th_pdp_promises() {
	global $product;
	$items = array();
	if ( 'instock' === $product->get_stock_status() ) {
		$items[] = array( 'in-stock', __( 'In Stock', 'tonehaus' ), __( 'Order today and it ships the same business day.', 'tonehaus' ) );
	} elseif ( $product->is_on_backorder() && ! $product->backorders_require_notification() && $product->managing_stock() ) {
		// The merchant chose not to tell shoppers this item is on backorder.
		$items[] = array( 'in-stock', __( 'Available to Order', 'tonehaus' ), __( 'Order today and we will confirm your ship date.', 'tonehaus' ) );
	} elseif ( $product->is_on_backorder() ) {
		$items[] = array( 'backorder', __( 'Available on Backorder', 'tonehaus' ), __( 'Order now and it ships as soon as it arrives.', 'tonehaus' ) );
	} else {
		$items[] = array( 'backorder', __( 'Out of Stock', 'tonehaus' ), __( 'Call us for the next available date.', 'tonehaus' ) );
	}
	$items[] = array( 'shipping', __( 'Free Shipping', 'tonehaus' ), __( 'Delivered to your door at no extra cost.', 'tonehaus' ) );
	$items[] = array( 'warranty', __( 'Free 2-year Warranty', 'tonehaus' ), __( 'Covered by Tonehaus on top of the maker\'s warranty.', 'tonehaus' ) );
	$items[] = array( 'support', __( 'Free Tech Support', 'tonehaus' ), __( 'Real musicians help you set it up, for as long as you own it.', 'tonehaus' ) );
	echo '<ul class="th-pdp-promises">';
	foreach ( $items as $item ) {
		echo '<li class="th-pdp-promises__' . esc_attr( $item[0] ) . '"><strong>' . esc_html( $item[1] ) . '</strong><span>' . esc_html( $item[2] ) . '</span></li>';
	}
	echo '</ul>';
}

function th_pdp_expert() {
	$image = (int) get_option( 'th_expert_image' );
	echo '<div class="th-pdp-expert">';
	if ( $image ) {
		echo wp_get_attachment_image( $image, 'thumbnail', false, array( 'class' => 'th-pdp-expert__img', 'alt' => '' ) );
	}
	echo '<div><p class="th-pdp-expert__title">' . esc_html__( 'Questions? Talk to a Sales Engineer', 'tonehaus' ) . '</p>';
	echo '<p class="th-pdp-expert__phone">' . do_shortcode( '[th_phone]' ) . '</p>';
	echo '<p class="th-pdp-expert__hours">' . esc_html( th_setting( 'hours' ) ) . '</p></div></div>';
}

function th_pdp_sections() {
	global $product;
	$sections = array( 'overview' => __( 'Overview', 'tonehaus' ) );
	$specs    = array_filter(
		$product->get_attributes(),
		function ( $attribute ) {
			return $attribute->get_visible();
		}
	);
	$shipping = array();
	if ( $product->has_weight() ) {
		$shipping[ __( 'Weight', 'tonehaus' ) ] = wc_format_weight( $product->get_weight() );
	}
	if ( $product->has_dimensions() ) {
		$shipping[ __( 'Dimensions', 'tonehaus' ) ] = wc_format_dimensions( $product->get_dimensions( false ) );
	}
	if ( $specs || $shipping ) {
		$sections['specs'] = __( 'Tech Specs', 'tonehaus' );
	}
	if ( comments_open() ) {
		$sections['reviews'] = __( 'Reviews', 'tonehaus' );
	}
	echo '<div class="th-pdp-sections">';
	echo '<nav class="th-pdp-nav" aria-label="' . esc_attr__( 'Product sections', 'tonehaus' ) . '"><ul>';
	foreach ( $sections as $id => $label ) {
		echo '<li><a href="#th-' . esc_attr( $id ) . '">' . esc_html( $label ) . '</a></li>';
	}
	echo '</ul></nav>';

	echo '<section id="th-overview" class="th-pdp-section th-pdp-overview"><h2>' . esc_html__( 'Overview', 'tonehaus' ) . '</h2>';
	echo '<div class="th-pdp-overview__body">' . apply_filters( 'the_content', $product->get_description() ) . '</div></section>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped

	if ( isset( $sections['specs'] ) ) {
		echo '<section id="th-specs" class="th-pdp-section th-pdp-specs"><h2>' . esc_html__( 'Tech Specs', 'tonehaus' ) . '</h2><table><tbody>';
		echo '<tr><th>' . esc_html__( 'Manufacturer Part Number', 'tonehaus' ) . '</th><td>' . esc_html( $product->get_sku() ) . '</td></tr>';
		foreach ( $specs as $attribute ) {
			$values = $attribute->is_taxonomy() ? wc_get_product_terms( $product->get_id(), $attribute->get_name(), array( 'fields' => 'names' ) ) : $attribute->get_options();
			echo '<tr><th>' . esc_html( wc_attribute_label( $attribute->get_name(), $product ) ) . '</th><td>' . esc_html( implode( ', ', $values ) ) . '</td></tr>';
		}
		foreach ( $shipping as $label => $value ) {
			echo '<tr><th>' . esc_html( $label ) . '</th><td>' . esc_html( $value ) . '</td></tr>';
		}
		echo '</tbody></table></section>';
	}

	if ( isset( $sections['reviews'] ) ) {
		echo '<section id="th-reviews" class="th-pdp-section th-pdp-reviews">';
		comments_template();
		echo '</section>';
	}
	echo '</div>';
}
