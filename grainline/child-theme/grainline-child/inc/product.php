<?php
/**
 * Product page: price line, pack/colour/size pickers, bag button, info accordion and reviews.
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'wp',
	function () {
		if ( ! function_exists( 'is_product' ) || ! is_product() ) {
			return;
		}
		remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_rating', 10 );
		remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_excerpt', 20 );
		remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_meta', 40 );
		remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_sharing', 50 );
		remove_action( 'woocommerce_after_single_product_summary', 'woocommerce_output_product_data_tabs', 10 );
		add_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_excerpt', 12 );
		add_action( 'woocommerce_single_product_summary', 'gl_product_promo', 13 );
		add_action( 'woocommerce_single_product_summary', 'gl_product_info_card', 35, 0 );
		add_action( 'woocommerce_after_single_product_summary', 'gl_product_story', 8 );
		add_action( 'woocommerce_after_single_product_summary', 'gl_product_reviews', 10 );
		add_action( 'woocommerce_before_single_product_summary', 'gl_product_gallery_badge', 15 );
		add_action( 'wp_footer', 'gl_size_guide_lightbox', 5 );
	}
);

// Quick view and the product page share the same price line.
add_filter(
	'woocommerce_get_price_html',
	function ( $html, $product ) {
		if ( is_admin() && ! wp_doing_ajax() ) {
			return $html;
		}
		if ( $product->is_type( 'variable' ) ) {
			return '<span class="gl-price">' . gl_price_line( $product ) . '</span>';
		}
		return $html;
	},
	20,
	2
);

add_filter(
	'woocommerce_available_variation',
	function ( $data, $product, $variation ) {
		$data['price_html'] = '<span class="price"><span class="gl-price">' . gl_variation_price_line( $variation ) . '</span></span>';
		if ( ! empty( $data['image']['srcset'] ) && is_product() && $product->get_id() === get_queried_object_id() ) {
			$data['image']['sizes'] = gl_product_main_image_sizes();
		}
		return $data;
	},
	20,
	3
);

function gl_variation_price_line( $variation ) {
	$html = '<span class="gl-price__now">' . wc_price( wc_get_price_to_display( $variation ) ) . '</span>';
	if ( $variation->is_on_sale() ) {
		$html .= ' <del class="gl-price__was">' . wc_price( wc_get_price_to_display( $variation, array( 'price' => $variation->get_regular_price() ) ) ) . '</del>';
		$html .= ' <span class="gl-price__save">' . esc_html( gl_savings_label( $variation ) ) . '</span>';
	}
	return $html;
}


add_filter(
	'woocommerce_product_single_add_to_cart_text',
	function () {
		return __( 'Add to Bag', 'grainline' );
	}
);

function gl_product_promo() {
	$code = gl_setting( 'welcome_code' );
	if ( ! $code ) {
		return;
	}
	echo '<p class="gl-product-promo"><strong>' . esc_html( sprintf( /* translators: %d: discount percentage. */ __( 'Extra %d%% off your first order', 'grainline' ), (int) gl_setting( 'welcome_percent' ) ) ) . '</strong><span>' . esc_html( sprintf( /* translators: %s: coupon code. */ __( 'Enter code %s in your bag.', 'grainline' ), $code ) ) . '</span></p>';
}

function gl_product_gallery_badge() {
	global $product;
	$badge = $product instanceof WC_Product ? gl_badge_markup( $product ) : '';
	if ( $badge ) {
		echo '<div class="gl-gallery-badge">' . $badge . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
}

add_filter(
	'flatsome_swatch_html',
	function ( $html, $term, $type ) {
		if ( 'ux_color' !== $type || '' === $html ) {
			return $html;
		}

		$swatch = new WP_HTML_Tag_Processor( $html );
		if ( $swatch->next_tag( array( 'class_name' => 'ux-swatch--color' ) ) && 'radio' === $swatch->get_attribute( 'role' ) && ! $swatch->get_attribute( 'aria-label' ) && ! $swatch->get_attribute( 'aria-labelledby' ) ) {
			$swatch->set_attribute( 'aria-label', wp_specialchars_decode( $term->name, ENT_QUOTES ) );
		}

		return $swatch->get_updated_html();
	},
	10,
	3
);

add_filter(
	'flatsome_swatch_html',
	function ( $html, $term, $type, $args ) {
		$meta = array( 'ux_color' => 'ux_color', 'ux_image' => 'ux_image' );
		if ( isset( $meta[ $type ] ) && $args['product']->get_meta( '_gl_shopify_product_id' ) && ! get_term_meta( $term->term_id, $meta[ $type ], true ) ) {
			return \Flatsome\Extensions\swatches()->frontend()->swatch_html( '', $term, 'ux_label', $args );
		}
		return $html;
	},
	11,
	4
);

// The Size label gets a Size Guide link. Flatsome's stacked swatch layout prints the selected value next to each label.
add_action(
	'woocommerce_before_variations_form',
	function () {
		global $product;
		add_filter( 'woocommerce_attribute_label', 'gl_variation_label', 20, 2 );
		// Fit notes for the two-line size buttons (product meta: slug => note).
		$notes = $product instanceof WC_Product ? $product->get_meta( '_gl_size_notes' ) : array();
		if ( is_array( $notes ) && $notes ) {
			echo '<script type="application/json" class="gl-size-notes">' . wp_json_encode( $notes ) . '</script>';
		}
	}
);
add_action(
	'woocommerce_after_variations_form',
	function () {
		remove_filter( 'woocommerce_attribute_label', 'gl_variation_label', 20 );
	}
);

// WooCommerce stops narrowing the pickers to real combinations above 30 variations (it looks the variation up by AJAX instead).
// Print-to-order designs have hundreds, so keep the variations in the page and let WooCommerce and Flatsome's swatches do it.
add_filter(
	'woocommerce_ajax_variation_threshold',
	function ( $threshold ) {
		return max( (int) $threshold, 1000 );
	}
);

add_action(
	'woocommerce_variable_add_to_cart',
	function () {
		global $product;
		if ( $product instanceof WC_Product_Variable && isset( $product->get_attributes()['pa_style'] ) && count( $product->get_children() ) > 30 ) {
			add_filter( 'woocommerce_available_variation', 'gl_compact_variation_fields', PHP_INT_MAX );
		}
	},
	29
);
add_action(
	'woocommerce_variable_add_to_cart',
	function () {
		remove_filter( 'woocommerce_available_variation', 'gl_compact_variation_fields', PHP_INT_MAX );
		gl_compact_variation_fields();
	},
	31
);

function gl_compact_variation_fields( $variation = null ) {
	static $references = array();
	if ( null === $variation ) {
		$references = array();
		return;
	}
	foreach ( array( 'image', 'price_html' ) as $field ) {
		if ( empty( $variation[ $field ] ) ) {
			continue;
		}
		$key = serialize( $variation[ $field ] );
		if ( isset( $references[ $field ][ $key ] ) ) {
			$variation[ $field ] = $references[ $field ][ $key ];
		} else {
			$references[ $field ][ $key ] = (int) $variation['variation_id'];
		}
	}
	return $variation;
}

add_action(
	'wp_print_footer_scripts',
	function () {
		if ( wp_script_is( 'wc-add-to-cart-variation', 'enqueued' ) ) {
			$script = '/assets/js/variation-payload.js';
			wp_enqueue_script( 'grainline-variation-payload', GL_URL . $script, array( 'wc-add-to-cart-variation' ), (string) filemtime( GL_DIR . $script ), true );
		}
	},
	5
);

function gl_variation_label( $label, $name ) {
	if ( 'pa_size' === $name && gl_size_guide_page() ) {
		return esc_html( $label ) . '<a class="gl-size-guide-link" href="#gl-size-guide">' . esc_html__( 'Size Guide', 'grainline' ) . '</a>';
	}
	return $label;
}

/**
 * The Size Guide page, when it can be shown to every visitor.
 */
function gl_size_guide_page() {
	$page = get_page_by_path( 'size-guide' );
	// Password-protected pages are published too; never inline those.
	return $page && 'publish' === $page->post_status && '' === $page->post_password ? $page : null;
}

function gl_size_guide_lightbox() {
	$page = gl_size_guide_page();
	if ( ! $page ) {
		return;
	}
	echo do_shortcode( '[lightbox id="gl-size-guide" width="720px" padding="32px"]' . $page->post_content . '[/lightbox]' );
}

/**
 * Shipping, reviews and product details.
 */
function gl_product_info_card( $show_review_link = true ) {
	global $product;
	if ( ! $product instanceof WC_Product ) {
		return;
	}

	$threshold = (float) gl_setting( 'free_shipping_threshold' );
	$rating    = (float) $product->get_average_rating();
	$reviews   = (int) $product->get_review_count();
	$weight    = wc_get_product_terms( $product->get_id(), 'pa_weight', array( 'fields' => 'names' ) );
	$highlight = (string) $product->get_meta( '_gl_highlight' );
	$help_page = get_page_by_path( 'shipping-returns' );
	$help_url  = $help_page && 'publish' === $help_page->post_status ? get_permalink( $help_page ) : '';

	$group = gl_accordion_group( 'product-info' );
	$title = $threshold > 0
		? sprintf( /* translators: %s: order value. */ __( 'Free US shipping from %s', 'grainline' ), wp_strip_all_tags( wc_price( $threshold, array( 'decimals' => 0 ) ) ) )
		: __( 'Delivery', 'grainline' );
	$shipping = '<p>' . esc_html( get_option( 'gl_existing_store' )
		? __( 'Available delivery options are shown at checkout.', 'grainline' )
		: __( 'Made to order. Allow 2–4 business days before dispatch; see the policy for return eligibility.', 'grainline' ) ) . '</p>';
	if ( $help_url ) {
		$shipping .= '<p><a href="' . esc_url( $help_url ) . '">' . esc_html__( 'Shipping & Return Details', 'grainline' ) . '</a></p>';
	}
	$rows = gl_accordion_panel( $title, $shipping, $group );

	if ( $highlight || $weight ) {
		$body = '<div class="gl-highlight"><span class="gl-highlight__icon" aria-hidden="true"></span><p><strong>' . esc_html( $weight && ! is_wp_error( $weight ) ? $weight[0] : __( 'Made to last', 'grainline' ) ) . '</strong>' . esc_html( $highlight ) . '</p></div>';
		$rows .= gl_accordion_panel( __( 'Product Highlight', 'grainline' ), $body, $group );
	}

	$tabs = apply_filters( 'woocommerce_product_tabs', array() );
	if ( ! isset( $tabs['description'] ) && $product->get_short_description() ) {
		$rows .= gl_accordion_panel( __( 'Details & Care', 'grainline' ), wp_kses_post( wpautop( $product->get_short_description() ) ), $group );
	}
	foreach ( $tabs as $key => $tab ) {
		if ( 'reviews' === $key || ! is_callable( $tab['callback'] ?? null ) ) {
			continue;
		}
		if ( 'description' === $key && 'woocommerce_product_description_tab' === $tab['callback'] ) {
			$title = __( 'Details & Care', 'grainline' );
			ob_start();
			the_content();
			$body = wp_kses_post( wpautop( $product->get_short_description() ) ) . ob_get_clean();
		} else {
			$title = apply_filters( 'woocommerce_product_' . $key . '_tab_title', $tab['title'], $key );
			ob_start();
			call_user_func( $tab['callback'], $key, $tab );
			$body = ob_get_clean();
		}
		if ( '' !== trim( $body ) ) {
			$rows .= gl_accordion_panel( $title, $body, $group );
		}
	}
	echo '<div class="gl-info-card">';
	if ( $show_review_link && $reviews ) {
		echo '<a class="gl-info-card__reviews" href="#reviews"><span class="gl-star" aria-hidden="true">★</span><strong>' . esc_html( number_format_i18n( $rating, 1 ) ) . '</strong><span>' . esc_html( sprintf( /* translators: %s: review count. */ _n( '%s Review', '%s Reviews', $reviews, 'grainline' ), number_format_i18n( $reviews ) ) ) . '</span></a>';
	}
	echo '<div class="gl-accordion">' . $rows . '</div>';
	echo '</div>';
}

/**
 * Editable story band: UX Block "pdp-story" (Flatsome > UX Blocks).
 */
function gl_product_story() {
	$block = get_page_by_path( gl_store_block_slug( 'pdp-story' ), OBJECT, 'blocks' );
	if ( $block && 'publish' === $block->post_status ) {
		echo '<div class="gl-product-story">' . do_shortcode( '[block id="' . (int) $block->ID . '"]' ) . '</div>';
	}
}

function gl_product_reviews() {
	global $product;
	if ( ! $product instanceof WC_Product || ! comments_open() ) {
		return;
	}
	$rating  = (float) $product->get_average_rating();
	$reviews = (int) $product->get_review_count();
	echo '<section class="gl-reviews" id="gl-reviews">';
	echo '<header class="gl-reviews__summary"><h2>' . esc_html__( 'Reviews', 'grainline' ) . '</h2>';
	if ( $reviews ) {
		echo '<div class="gl-reviews__score"><strong>' . esc_html( number_format_i18n( $rating, 1 ) ) . '</strong><div>' . wc_get_rating_html( $rating, $reviews ) . '<span>' . esc_html( sprintf( /* translators: %s: review count. */ _n( '%s review', '%s reviews', $reviews, 'grainline' ), number_format_i18n( $reviews ) ) ) . '</span></div></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
	echo '</header>';
	comments_template();
	echo '</section>';
}
