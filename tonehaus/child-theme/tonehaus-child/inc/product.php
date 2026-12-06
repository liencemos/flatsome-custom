<?php
/**
 * Product page: title bar, buy box (offer, price and financing, trust badges, stock, expert), Complete Your Order,
 * and a sticky bar with Accessories / Description / Specs / Reviews sections.
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'wp',
	function () {
		if ( ! function_exists( 'is_product' ) || ! is_product() ) {
			return;
		}
		remove_action( 'woocommerce_single_product_summary', 'flatsome_woocommerce_product_breadcrumb', 0 );
		remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_title', 5 );
		remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_rating', 10 );
		remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_price', 10 );
		remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_excerpt', 20 );
		remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_meta', 40 );
		remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_sharing', 50 );
		remove_action( 'woocommerce_after_single_product_summary', 'woocommerce_output_product_data_tabs', 10 );
		remove_action( 'woocommerce_after_single_product_summary', 'woocommerce_upsell_display', 15 );
		remove_action( 'woocommerce_after_single_product_summary', 'woocommerce_output_related_products', 20 );
		add_action( 'woocommerce_before_single_product', 'th_pdp_head', 20 );
		add_action( 'woocommerce_single_product_summary', 'th_pdp_offer', 6 );
		add_action( 'woocommerce_single_product_summary', 'th_pdp_price', 10 );
		add_action( 'woocommerce_single_product_summary', 'th_pdp_pay_options', 15 );
		add_action( 'woocommerce_single_product_summary', 'th_pdp_trust', 20 );
		add_action( 'woocommerce_single_product_summary', 'th_pdp_stock', 25 );
		add_action( 'woocommerce_single_product_summary', 'th_pdp_expert', 45 );
		add_action( 'woocommerce_single_product_summary', 'th_pdp_trade_in', 50 );
		add_action( 'woocommerce_after_single_product_summary', 'th_pdp_bundle', 5 );
		add_action( 'woocommerce_after_single_product_summary', 'th_pdp_sections', 10 );
	}
);

add_filter(
	'woocommerce_product_single_add_to_cart_text',
	function () {
		return __( 'Add to Cart', 'tonehaus' );
	}
);

add_filter(
	'woocommerce_product_related_products_heading',
	function () {
		return __( 'Most Popular Accessories & Related Items', 'tonehaus' );
	}
);

function th_pdp_brand_term( $product ) {
	if ( ! taxonomy_exists( 'product_brand' ) ) {
		return null;
	}
	$terms = get_the_terms( $product->get_id(), 'product_brand' );
	return $terms && ! is_wp_error( $terms ) ? $terms[0] : null;
}

function th_pdp_head() {
	global $product;
	// WooCommerce shows its password form after this hook, so protected products must not leak details here.
	if ( ! $product instanceof WC_Product || post_password_required() ) {
		return;
	}
	echo '<div class="row th-pdp-head"><div class="col large-12">';
	woocommerce_breadcrumb();
	echo '<div class="th-pdp-head__main"><div class="th-pdp-head__text">';
	the_title( '<h1 class="product-title product_title entry-title">', '</h1>' );
	if ( $product->get_short_description() ) {
		echo '<div class="th-pdp-head__sub">' . wp_kses( $product->get_short_description(), array( 'a' => array( 'href' => true, 'target' => true, 'rel' => true ), 'strong' => array(), 'em' => array(), 'br' => array() ) ) . '</div>';
	}
	echo '<div class="th-pdp-id">';
	$count = $product->get_review_count();
	if ( $count && wc_review_ratings_enabled() ) {
		$tag = comments_open() ? 'a href="#th-reviews"' : 'span';
		echo '<' . $tag . ' class="th-pdp-id__rating">' . wc_get_rating_html( $product->get_average_rating(), $count ) . '<span>' . esc_html( sprintf( /* translators: %d: review count. */ _n( '%d review', '%d reviews', $count, 'tonehaus' ), $count ) ) . '</span></' . strtok( $tag, ' ' ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
	if ( comments_open() && ( 'yes' !== get_option( 'woocommerce_review_rating_verification_required' ) || wc_customer_bought_product( '', get_current_user_id(), $product->get_id() ) ) ) {
		echo '<a class="th-pdp-id__link" href="#review_form_wrapper">' . esc_html__( 'Write your review', 'tonehaus' ) . '</a>';
	}
	echo '<button type="button" class="th-pdp-id__share" data-th-share data-copied="' . esc_attr__( 'Link copied', 'tonehaus' ) . '">' . esc_html__( 'Share', 'tonehaus' ) . '</button>';
	if ( $product->get_sku() ) {
		echo '<span class="th-pdp-id__sku">' . esc_html__( 'Item ID:', 'tonehaus' ) . ' <strong>' . esc_html( $product->get_sku() ) . '</strong></span>';
	}
	echo '</div></div>';
	$brand = th_pdp_brand_term( $product );
	if ( $brand ) {
		$link = get_term_link( $brand );
		echo '<a class="th-pdp-head__brand" href="' . esc_url( is_wp_error( $link ) ? '#' : $link ) . '">' . esc_html( $brand->name ) . '</a>';
	}
	echo '</div></div></div>';
}

function th_pdp_offer() {
	global $product;
	$title = $product->get_meta( 'th_offer_title' );
	$text  = $product->get_meta( 'th_offer_text' );
	if ( ! $title || ! $text ) {
		return;
	}
	echo '<div class="th-pdp-offer"><span class="th-pdp-offer__tag">' . esc_html__( 'Limited-time Offer!', 'tonehaus' ) . '</span>';
	echo '<p class="th-pdp-offer__title">' . esc_html( $title ) . '</p><p class="th-pdp-offer__text">' . esc_html( $text ) . '</p></div>';
}

/**
 * Large price with a raised currency symbol and cents, as on the buy box.
 */
function th_pdp_big_price( $amount ) {
	$decimals = wc_get_price_decimals();
	$number   = number_format( (float) $amount, $decimals, wc_get_price_decimal_separator(), wc_get_price_thousand_separator() );
	$parts    = $decimals ? explode( wc_get_price_decimal_separator(), $number ) : array( $number );
	$cents    = isset( $parts[1] ) ? '<sup>' . esc_html( wc_get_price_decimal_separator() . $parts[1] ) . '</sup>' : '';
	return '<span class="th-big-price" aria-hidden="true"><sup>' . esc_html( html_entity_decode( get_woocommerce_currency_symbol() ) ) . '</sup>' . esc_html( $parts[0] ) . $cents . '</span><span class="screen-reader-text">' . wp_strip_all_tags( wc_price( $amount ) ) . '</span>';
}

function th_pdp_price() {
	global $product;
	$months = (int) th_setting( 'finance_months' );
	$price  = (float) wc_get_price_to_display( $product );
	echo '<div class="th-pdp-price' . ( $product->is_on_sale() ? ' is-sale' : '' ) . '">';
	echo '<div class="th-pdp-price__row">';
	if ( $product->is_type( 'variable' ) || '' === $product->get_price() ) {
		echo '<div class="th-pdp-price__now">' . $product->get_price_html() . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	} else {
		echo '<p class="th-pdp-price__now">' . th_pdp_big_price( $price ) . $product->get_price_suffix() . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
	// Variable products change price per variation, so a single monthly quote would be wrong.
	if ( $months > 0 && $price >= 199 && ! $product->is_type( 'variable' ) ) {
		echo '<span class="th-pdp-price__or">' . esc_html__( 'Or', 'tonehaus' ) . '</span>';
		echo '<div class="th-pdp-price__finance"><p class="th-pdp-price__monthly"><strong>' . wp_strip_all_tags( wc_price( ceil( $price / $months ), array( 'decimals' => 0 ) ) ) . '</strong>' . esc_html__( '/month', 'tonehaus' ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo '<p class="th-pdp-price__term">' . esc_html( sprintf( /* translators: %d: number of months. */ __( '%d Month Financing', 'tonehaus' ), $months ) ) . '</p>';
		echo '<a href="' . esc_url( home_url( '/financing/' ) ) . '">' . esc_html__( 'See All Payment Options', 'tonehaus' ) . '</a></div>';
	}
	echo '</div>';
	if ( $product->is_type( 'simple' ) && $product->is_on_sale() ) {
		echo '<p class="th-pdp-price__was">' . esc_html__( 'List Price:', 'tonehaus' ) . ' <del>' . wc_price( wc_get_price_to_display( $product, array( 'price' => $product->get_regular_price() ) ) ) . '</del>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo ' <span class="th-pdp-price__save">' . esc_html( sprintf( /* translators: %s: amount saved. */ __( 'You save %s', 'tonehaus' ), wp_strip_all_tags( wc_price( th_product_saving( $product ) ) ) ) ) . '</span></p>';
	}
	echo '</div>';
}

function th_pdp_pay_options() {
	if ( (int) th_setting( 'finance_months' ) <= 0 ) {
		return;
	}
	echo '<div class="th-pdp-pay"><p class="th-pdp-pay__title">' . esc_html__( 'Additional Payment Options', 'tonehaus' ) . '</p>';
	echo '<p>' . esc_html__( 'Pay over time with the Tonehaus Card, or pick another payment method at checkout.', 'tonehaus' ) . ' <a href="' . esc_url( home_url( '/financing/' ) ) . '">' . esc_html__( 'Learn more', 'tonehaus' ) . '</a></p></div>';
}

function th_pdp_trust() {
	echo '<ul class="th-trust th-trust--stacked">';
	echo '<li class="th-trust__item th-trust__item--ship"><span><strong>' . esc_html__( 'Free', 'tonehaus' ) . '</strong> ' . esc_html__( 'Shipping', 'tonehaus' ) . '</span></li>';
	echo '<li class="th-trust__item th-trust__item--price"><span><strong>' . esc_html__( 'Price', 'tonehaus' ) . '</strong> ' . esc_html__( 'Protection', 'tonehaus' ) . '</span></li>';
	echo '<li class="th-trust__item th-trust__item--warranty"><span><strong>' . esc_html__( 'Free', 'tonehaus' ) . '</strong> ' . esc_html__( '2-year Warranty', 'tonehaus' ) . '</span></li>';
	echo '<li class="th-trust__item th-trust__item--support"><span><strong>' . esc_html__( 'Free', 'tonehaus' ) . '</strong> ' . esc_html__( 'Tonehaus Support', 'tonehaus' ) . '</span></li>';
	echo '</ul>';
}

/**
 * Stock line: state and a short delivery note.
 */
function th_pdp_stock_state( $product ) {
	if ( 'instock' === $product->get_stock_status() ) {
		return array( 'in-stock', __( 'In Stock!', 'tonehaus' ), __( 'Ships the same business day from our warehouse.', 'tonehaus' ) );
	}
	if ( $product->is_on_backorder() && ! $product->backorders_require_notification() && $product->managing_stock() ) {
		// The merchant chose not to tell shoppers this item is on backorder.
		return array( 'in-stock', __( 'Available to Order', 'tonehaus' ), __( 'Order today and we will confirm your ship date.', 'tonehaus' ) );
	}
	if ( $product->is_on_backorder() ) {
		return array( 'backorder', __( 'Available on Backorder', 'tonehaus' ), __( 'Order now and it ships as soon as it arrives.', 'tonehaus' ) );
	}
	return array( 'backorder', __( 'Out of Stock', 'tonehaus' ), __( 'Call us for the next available date.', 'tonehaus' ) );
}

function th_pdp_stock() {
	global $product;
	$state = th_pdp_stock_state( $product );
	echo '<p class="th-pdp-stock th-pdp-stock--' . esc_attr( $state[0] ) . '"><strong>' . esc_html( $state[1] ) . '</strong> ' . esc_html( $state[2] ) . '</p>';
}

function th_pdp_expert() {
	$image = (int) get_option( 'th_expert_image' );
	echo '<div class="th-pdp-expert">';
	if ( $image ) {
		echo wp_get_attachment_image( $image, 'thumbnail', false, array( 'class' => 'th-pdp-expert__img', 'alt' => '' ) );
	}
	echo '<div><p class="th-pdp-expert__title">' . esc_html__( 'Ask an Expert', 'tonehaus' ) . '</p>';
	echo '<p class="th-pdp-expert__lead">' . esc_html__( 'Our trained Sales Engineers are ready to help!', 'tonehaus' ) . '</p>';
	echo '<p class="th-pdp-expert__contact">' . do_shortcode( '[th_phone]' ) . ' <a href="mailto:' . esc_attr( antispambot( th_setting( 'email' ) ) ) . '">' . esc_html__( 'Email', 'tonehaus' ) . '</a></p>';
	echo '<a class="th-pdp-expert__what" href="' . esc_url( home_url( '/contact/' ) ) . '">' . esc_html__( 'What is a Sales Engineer?', 'tonehaus' ) . '</a></div></div>';
}

function th_pdp_trade_in() {
	echo '<a class="th-pdp-trade" href="' . esc_url( home_url( '/contact/' ) ) . '"><strong>' . esc_html__( 'Have gear to sell?', 'tonehaus' ) . '</strong> ' . esc_html__( 'Trade it in toward your next upgrade with Tonehaus Gear Exchange.', 'tonehaus' ) . ' <span>' . esc_html__( 'Learn More', 'tonehaus' ) . '</span></a>';
}

/**
 * Products offered in "Complete Your Order": the current item plus its in-stock simple cross-sells.
 */
function th_pdp_bundle_items( $product ) {
	if ( ! $product->is_type( 'simple' ) || ! $product->is_purchasable() || ! $product->is_in_stock() ) {
		return array();
	}
	$items = array( $product );
	foreach ( array_slice( $product->get_cross_sell_ids(), 0, 2 ) as $id ) {
		$extra = wc_get_product( $id );
		if ( $extra && $extra->is_type( 'simple' ) && $extra->is_purchasable() && $extra->is_in_stock() && $extra->is_visible() ) {
			$items[] = $extra;
		}
	}
	return count( $items ) > 1 ? $items : array();
}

function th_pdp_bundle() {
	global $product;
	$items = th_pdp_bundle_items( $product );
	if ( ! $items ) {
		return;
	}
	$total = 0;
	echo '<section class="th-bundle" aria-labelledby="th-bundle-title"><h2 id="th-bundle-title">' . esc_html__( 'Complete Your Order', 'tonehaus' ) . '</h2>';
	echo '<form class="th-bundle__form" method="post" action="' . esc_url( wc_get_cart_url() ) . '" data-currency="' . esc_attr( get_woocommerce_currency() ) . '">';
	wp_nonce_field( 'th_bundle', 'th_bundle_nonce' );
	echo '<input type="hidden" name="th_bundle[]" value="' . (int) $product->get_id() . '"><div class="th-bundle__items">';
	foreach ( $items as $i => $item ) {
		$price  = (float) wc_get_price_to_display( $item );
		$total += $price;
		$brand  = th_pdp_brand_term( $item );
		echo $i ? '<span class="th-bundle__plus" aria-hidden="true">+</span>' : '';
		echo '<div class="th-bundle__item">';
		if ( $i ) {
			echo '<input type="checkbox" class="th-bundle__check" name="th_bundle[]" value="' . (int) $item->get_id() . '" data-price="' . esc_attr( $price ) . '" checked aria-label="' . esc_attr( $item->get_name() ) . '">';
		}
		echo '<a class="th-bundle__img" href="' . esc_url( $item->get_permalink() ) . '">' . $item->get_image( 'woocommerce_thumbnail' ) . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo $brand ? '<p class="th-bundle__brand">' . esc_html( $brand->name ) . '</p>' : '';
		echo '<a class="th-bundle__name" href="' . esc_url( $item->get_permalink() ) . '">' . esc_html( $item->get_name() ) . '</a>';
		echo '<p class="th-bundle__price">' . wc_price( $price ) . '</p></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
	$count = count( $items );
	echo '</div><span class="th-bundle__equals" aria-hidden="true">=</span><div class="th-bundle__buy">';
	/* translators: %d: number of items. */
	$label = __( 'Buy all %d:', 'tonehaus' );
	/* translators: %d: number of items. */
	$button = __( 'Add All %d To Cart', 'tonehaus' );
	echo '<p class="th-bundle__count" data-label="' . esc_attr( $label ) . '">' . esc_html( sprintf( $label, $count ) ) . '</p>';
	echo '<p class="th-bundle__total">' . wc_price( $total ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	echo '<button type="submit" class="button th-bundle__submit" data-label="' . esc_attr( $button ) . '">' . esc_html( sprintf( $button, $count ) ) . '</button>';
	if ( wc_get_related_products( $product->get_id(), 1 ) ) {
		echo '<p class="th-bundle__or">' . esc_html__( 'OR', 'tonehaus' ) . '</p><a class="button th-bundle__more" href="#th-accessories">' . esc_html__( 'Shop More Accessories', 'tonehaus' ) . '</a>';
	}
	echo '</div></form></section>';
}

// "Complete Your Order" adds the main item and the ticked accessories in one request, then shows the cart.
add_action(
	'wp_loaded',
	function () {
		if ( empty( $_POST['th_bundle'] ) || ! isset( $_POST['th_bundle_nonce'] ) || ! function_exists( 'WC' ) || ! WC()->cart ) {
			return;
		}
		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['th_bundle_nonce'] ) ), 'th_bundle' ) ) {
			return;
		}
		$ids   = array_slice( array_unique( array_map( 'absint', (array) wp_unslash( $_POST['th_bundle'] ) ) ), 0, 3 );
		$added = array();
		foreach ( $ids as $id ) {
			$item = wc_get_product( $id );
			if ( $item && $item->is_type( 'simple' ) && $item->is_purchasable() && $item->is_in_stock() && WC()->cart->add_to_cart( $id, 1 ) ) {
				$added[ $id ] = 1;
			}
		}
		if ( $added ) {
			wc_add_to_cart_message( $added, true );
		}
		wp_safe_redirect( wc_get_cart_url() );
		exit;
	},
	20
);

function th_pdp_sections() {
	global $product;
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
	$related = wc_get_related_products( $product->get_id(), 1 );
	$sections = array();
	if ( $related ) {
		$sections['accessories'] = __( 'Accessories', 'tonehaus' );
	}
	$sections['description'] = __( 'Description', 'tonehaus' );
	$sections['specs']       = __( 'Specs', 'tonehaus' );
	if ( comments_open() ) {
		$sections['reviews'] = __( 'Reviews', 'tonehaus' );
	}
	$state = th_pdp_stock_state( $product );

	echo '<div class="th-pdp-sections">';
	echo '<div class="th-pdp-sticky">';
	echo '<div class="th-pdp-bar" aria-hidden="true"><div class="th-pdp-bar__info"><p class="th-pdp-bar__title">' . esc_html( $product->get_name() ) . '</p>';
	echo '<p class="th-pdp-stock th-pdp-stock--' . esc_attr( $state[0] ) . '"><strong>' . esc_html( $state[1] ) . '</strong> ' . esc_html( $state[2] ) . '</p></div>';
	echo '<div class="th-pdp-bar__price">' . ( $product->is_type( 'variable' ) || '' === $product->get_price() ? $product->get_price_html() : th_pdp_big_price( wc_get_price_to_display( $product ) ) ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	if ( $product->is_purchasable() && $product->is_in_stock() ) {
		echo '<button type="button" class="button th-pdp-bar__cart" tabindex="-1" data-th-buy>' . esc_html( $product->single_add_to_cart_text() ) . '</button>';
	}
	echo '</div>';
	echo '<nav class="th-pdp-nav" aria-label="' . esc_attr__( 'Product sections', 'tonehaus' ) . '"><ul>';
	foreach ( $sections as $id => $label ) {
		$stars = 'reviews' === $id && $product->get_review_count() && wc_review_ratings_enabled() ? wc_get_rating_html( $product->get_average_rating() ) : '';
		echo '<li><a href="#th-' . esc_attr( $id ) . '">' . $stars . esc_html( $label ) . '</a></li>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
	echo '</ul></nav></div>';

	if ( $related ) {
		echo '<section id="th-accessories" class="th-pdp-section th-pdp-accessories">';
		woocommerce_output_related_products();
		echo '</section>';
	}

	echo '<section id="th-description" class="th-pdp-section th-pdp-overview"><div class="th-pdp-overview__head"><h2>' . esc_html( $product->get_name() ) . '</h2>';
	$image = (int) get_option( 'th_expert_image' );
	echo '<div class="th-pdp-byline">' . ( $image ? wp_get_attachment_image( $image, 'thumbnail', false, array( 'alt' => '' ) ) : '' );
	echo '<p><span>' . esc_html__( 'Written By', 'tonehaus' ) . '</span><strong>' . esc_html__( 'The Tonehaus Gear Team', 'tonehaus' ) . '</strong><a href="' . esc_url( home_url( '/contact/' ) ) . '">' . esc_html__( 'Get to know us!', 'tonehaus' ) . '</a></p></div></div>';
	echo '<div class="th-pdp-overview__body">' . apply_filters( 'the_content', $product->get_description() ) . '</div></section>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped

	echo '<section class="th-pdp-section th-pdp-warranty"><h2>' . esc_html__( 'Warranty Info', 'tonehaus' ) . '</h2><div class="th-pdp-warranty__row"><div>';
	echo '<h3>' . esc_html__( 'Tonehaus FREE 2-Year Warranty', 'tonehaus' ) . '</h3><p>' . esc_html__( 'Extra peace of mind at no extra cost.', 'tonehaus' ) . '</p><ul>';
	foreach ( array( __( 'Free parts and labor for two years', 'tonehaus' ), __( 'Fast turnaround from our in-house repair team', 'tonehaus' ), __( 'Covers you on top of the maker\'s warranty', 'tonehaus' ) ) as $line ) {
		echo '<li>' . esc_html( $line ) . '</li>';
	}
	echo '</ul></div><div class="th-pdp-warranty__badge" aria-hidden="true"><span class="th-pdp-warranty__years">2<small>' . esc_html__( 'Year', 'tonehaus' ) . '</small></span><span class="th-pdp-warranty__name">' . esc_html__( 'Tonehaus Coverage', 'tonehaus' ) . '</span><span class="th-pdp-warranty__free">' . esc_html__( 'Free!', 'tonehaus' ) . '</span></div></div></section>';

	echo '<section id="th-specs" class="th-pdp-section th-pdp-specs"><h2>' . esc_html__( 'Tech Specs', 'tonehaus' ) . '</h2><dl>';
	if ( $product->get_sku() ) {
		echo '<div><dt>' . esc_html__( 'Manufacturer Part Number', 'tonehaus' ) . ':</dt><dd>' . esc_html( $product->get_sku() ) . '</dd></div>';
	}
	foreach ( $specs as $attribute ) {
		$values = $attribute->is_taxonomy() ? wc_get_product_terms( $product->get_id(), $attribute->get_name(), array( 'fields' => 'names' ) ) : $attribute->get_options();
		echo '<div><dt>' . esc_html( wc_attribute_label( $attribute->get_name(), $product ) ) . ':</dt><dd>' . esc_html( implode( ', ', $values ) ) . '</dd></div>';
	}
	foreach ( $shipping as $label => $value ) {
		echo '<div><dt>' . esc_html( $label ) . ':</dt><dd>' . esc_html( $value ) . '</dd></div>';
	}
	echo '</dl></section>';

	$block = get_page_by_path( 'pdp-experts', OBJECT, 'blocks' );
	if ( $block && 'publish' === $block->post_status ) {
		echo '<section class="th-pdp-section th-pdp-experts">' . do_shortcode( '[block id="' . (int) $block->ID . '"]' ) . '</section>';
	}

	if ( isset( $sections['reviews'] ) ) {
		echo '<section id="th-reviews" class="th-pdp-section th-pdp-reviews"><h2>' . esc_html__( 'Customer Reviews', 'tonehaus' ) . '</h2>';
		comments_template();
		echo '</section>';
	}
	echo '</div>';
}
