<?php
defined( 'ABSPATH' ) || exit;

function gl_market_brand() {
	global $product;
	if ( ! $product instanceof WC_Product ) {
		return '';
	}
	$brands = taxonomy_exists( 'product_brand' ) ? wp_get_post_terms( $product->get_id(), 'product_brand', array( 'fields' => 'names' ) ) : array();
	return '<p class="gl-market-brand">' . esc_html( $brands && ! is_wp_error( $brands ) ? implode( ', ', $brands ) : get_bloginfo( 'name' ) ) . '</p>';
}

function gl_market_stock() {
	global $product;
	if ( ! $product instanceof WC_Product ) {
		return '';
	}
	$availability = wc_get_stock_html( $product );
	return '<div class="gl-market-stock" aria-live="polite">' . ( $availability ?: '<p class="stock in-stock">' . esc_html__( 'In stock', 'grainline' ) . '</p>' ) . '</div>';
}

function gl_market_rating() {
	global $product;
	$link = gl_pdp_rating();
	$rating = $product instanceof WC_Product ? (float) $product->get_average_rating() : 0;
	return $rating && $link ? '<div class="gl-market-rating"><strong>' . esc_html( number_format_i18n( $rating, 1 ) ) . '</strong>' . $link . '</div>' : $link;
}

function gl_market_save() {
	global $product;
	return $product instanceof WC_Product ? '<button type="button" hidden class="button is-outline gl-market-save" data-product="' . esc_attr( $product->get_id() ) . '" aria-pressed="false"><span aria-hidden="true">♡</span> ' . esc_html__( 'Save for later', 'grainline' ) . '</button>' : '';
}

function gl_market_description() {
	global $product;
	if ( ! $product instanceof WC_Product || '' === trim( $product->get_description() ) ) {
		return '';
	}
	return '<section class="gl-market-section"><h2>' . esc_html__( 'Product description', 'grainline' ) . '</h2>'
		. '<details><summary>' . esc_html__( 'Show full description', 'grainline' ) . '</summary>'
		. apply_filters( 'the_content', $product->get_description() ) . '</details></section>';
}

function gl_market_specs() {
	global $product;
	if ( ! $product instanceof WC_Product ) {
		return '';
	}
	$table = gl_pdp_capture( static function () use ( $product ) { wc_display_product_attributes( $product ); } );
	return '' === trim( $table ) ? '' : '<section class="gl-market-section"><h2>' . esc_html__( 'Product specifications', 'grainline' )
		. '</h2><details><summary>' . esc_html__( 'Show all specifications', 'grainline' ) . '</summary>' . $table . '</details></section>';
}

function gl_market_help() {
	$pages = array(
		'help' => __( 'Help & FAQs', 'grainline' ),
		'shipping-returns' => __( 'Shipping & returns', 'grainline' ),
		'contact' => __( 'Contact the shop', 'grainline' ),
	);
	$links = '';
	foreach ( $pages as $slug => $label ) {
		foreach ( array_unique( array( gl_store_block_slug( $slug ), $slug ) ) as $path ) {
			$page = get_page_by_path( $path, OBJECT, 'page' );
			if ( $page && 'publish' === $page->post_status ) {
				$links .= '<li><a href="' . esc_url( get_permalink( $page ) ) . '">' . esc_html( $label ) . '</a></li>';
				break;
			}
		}
	}
	return $links ? '<section class="gl-market-section"><h2>' . esc_html__( 'Need help choosing?', 'grainline' ) . '</h2><ul class="gl-market-help">' . $links . '</ul></section>' : '';
}

function gl_market_products( $atts ) {
	global $product;
	static $related_by_product = array();
	static $shown_by_product = array();
	if ( ! $product instanceof WC_Product ) {
		return '';
	}
	$atts = shortcode_atts( array( 'kind' => 'related', 'title' => __( 'Also take a look', 'grainline' ) ), $atts, 'gl_market_products' );
	$product_id = $product->get_id();
	$related = $related_by_product[ $product_id ] ??= wc_get_related_products( $product_id, 12 );
	$upsells = $product->get_upsell_ids();
	$cross_sells = $product->get_cross_sell_ids();
	$groups = array(
		'upsells' => array_merge( $upsells, array_slice( $related, 0, 3 ) ),
		'related' => array_slice( $related, $upsells ? 0 : 3, 3 ),
		'cross-sells' => array_merge( $cross_sells, array_slice( $related, $upsells ? 3 : 6, 4 ) ),
	);
	$ids = array_diff( array_unique( $groups[ $atts['kind'] ] ?? array() ), array( $product_id ) );
	$html = '';
	$max = 'cross-sells' === $atts['kind'] ? 4 : 3;
	foreach ( $ids as $id ) {
		if ( isset( $shown_by_product[ $product_id ][ $id ] ) ) {
			continue;
		}
		$item = wc_get_product( $id );
		if ( ! $item || ! $item->is_visible() ) {
			continue;
		}
		$link = $item->get_permalink();
		$html .= '<li><a href="' . esc_url( $link ) . '">' . $item->get_image( 'woocommerce_thumbnail' ) . '<h3>' . esc_html( $item->get_name() ) . '</h3></a>'
			. wc_get_rating_html( $item->get_average_rating() ) . '<div class="price">' . $item->get_price_html() . '</div>'
			. '<a class="button is-outline" href="' . esc_url( $item->add_to_cart_url() ) . '" aria-label="' . esc_attr( $item->add_to_cart_description() ) . '">' . esc_html( $item->add_to_cart_text() ) . '</a></li>';
		$shown_by_product[ $product_id ][ $id ] = true;
		if ( --$max <= 0 ) {
			break;
		}
	}
	return $html ? '<section class="gl-market-section"><h2>' . esc_html( $atts['title'] ) . '</h2><ul class="gl-market-products">' . $html . '</ul></section>' : '';
}

function gl_market_elements() {
	return array(
		'gl_market_brand' => __( 'Marketplace Brand', 'grainline' ),
		'gl_market_stock' => __( 'Marketplace Availability', 'grainline' ),
		'gl_market_rating' => __( 'Marketplace Product Rating', 'grainline' ),
		'gl_market_save' => __( 'Marketplace Save for Later', 'grainline' ),
		'gl_market_description' => __( 'Marketplace Product Description', 'grainline' ),
		'gl_market_specs' => __( 'Marketplace Specifications', 'grainline' ),
		'gl_market_help' => __( 'Marketplace Help Links', 'grainline' ),
		'gl_market_products' => __( 'Marketplace Product Recommendations', 'grainline' ),
		'gl_market_reviews' => __( 'Marketplace Product Reviews', 'grainline' ),
		'gl_store_reviews' => __( 'Storewide Product Reviews', 'grainline' ),
	);
}

foreach ( gl_market_elements() as $gl_market_tag => $gl_market_label ) {
	add_shortcode( $gl_market_tag, $gl_market_tag );
}
add_action( 'ux_builder_setup', static function () {
	foreach ( gl_market_elements() as $tag => $label ) {
		$options = 'gl_market_products' === $tag ? array(
			'title' => array( 'type' => 'textfield', 'heading' => __( 'Heading', 'grainline' ), 'default' => __( 'Also take a look', 'grainline' ) ),
			'kind' => array( 'type' => 'select', 'heading' => __( 'Products', 'grainline' ), 'default' => 'related', 'options' => array(
				'related' => __( 'Related', 'grainline' ), 'upsells' => __( 'Upsells', 'grainline' ), 'cross-sells' => __( 'Cross-sells', 'grainline' ),
			) ),
		) : array();
		add_ux_builder_shortcode( $tag, array( 'name' => $label, 'category' => __( 'Product Page', 'grainline' ), 'options' => $options ) );
	}
} );
