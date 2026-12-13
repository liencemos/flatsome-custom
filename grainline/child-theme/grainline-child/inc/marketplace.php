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

function gl_market_disclosure_button( $id ) {
	wp_enqueue_script( 'gl-market-details', GL_URL . '/assets/js/market-details.js', array(), (string) filemtime( GL_DIR . '/assets/js/market-details.js' ), true );
	return '<button class="button gl-market-toggle" type="button" hidden aria-expanded="false" aria-controls="' . esc_attr( $id )
		. '" data-less="' . esc_attr__( 'Show less', 'grainline' ) . '"><span class="gl-market-toggle-label">' . esc_html__( 'Show more', 'grainline' ) . '</span></button>';
}

function gl_market_description() {
	global $product;
	if ( ! $product instanceof WC_Product || '' === trim( $product->get_description() ) ) {
		return '';
	}
	$id = wp_unique_id( 'gl-market-copy-' );
	return '<section class="gl-market-section gl-market-description"><h2>' . esc_html__( 'Product description', 'grainline' ) . '</h2>'
		. '<div class="gl-market-copy" id="' . esc_attr( $id ) . '"><div>' . apply_filters( 'the_content', $product->get_description() )
		. '</div></div>' . gl_market_disclosure_button( $id ) . '</section>';
}

function gl_market_spec_groups( $product ) {
	$rows = array();
	if ( apply_filters( 'wc_product_enable_dimensions_display', $product->has_weight() || $product->has_dimensions() ) ) {
		if ( $product->has_weight() ) {
			$rows['weight'] = array( 'label' => __( 'Weight', 'woocommerce' ), 'value' => esc_html( wc_format_weight( $product->get_weight() ) ) );
		}
		if ( $product->has_dimensions() ) {
			$rows['dimensions'] = array( 'label' => __( 'Dimensions', 'woocommerce' ), 'value' => esc_html( wc_format_dimensions( $product->get_dimensions( false ) ) ) );
		}
	}
	foreach ( array_filter( $product->get_attributes(), 'wc_attributes_array_filter_visible' ) as $attribute ) {
		$values = $attribute->is_taxonomy()
			? wc_get_product_terms( $product->get_id(), $attribute->get_name(), array( 'fields' => 'names' ) )
			: $attribute->get_options();
		if ( $values ) {
			$rows[ 'attribute_' . sanitize_title_with_dashes( $attribute->get_name() ) ] = array(
				'label' => wc_attribute_label( $attribute->get_name(), $product ),
				'value' => apply_filters( 'woocommerce_attribute', esc_html( implode( ', ', $values ) ), $attribute, array_map( 'esc_html', $values ) ),
			);
		}
	}
	$rows = apply_filters( 'woocommerce_display_product_attributes', $rows, $product );
	$measurements = array_intersect_key( $rows, array_flip( array( 'weight', 'dimensions' ) ) );
	$basic = array();
	foreach ( array(
		__( 'SKU', 'woocommerce' ) => $product->get_sku(),
		__( 'GTIN / EAN', 'grainline' ) => is_callable( array( $product, 'get_global_unique_id' ) ) ? $product->get_global_unique_id() : '',
	) as $label => $value ) {
		if ( '' !== (string) $value ) {
			$basic[] = array( 'label' => $label, 'value' => esc_html( $value ) );
		}
	}
	$details = array();
	$metadata = (array) $product->get_meta( '_gl_market_specs' );
	foreach ( array(
		'material' => __( 'Material', 'grainline' ),
		'decoration' => __( 'Print / decoration method', 'grainline' ),
		'care' => __( 'Care', 'grainline' ),
		'fit' => __( 'Fit', 'grainline' ),
		'blank_origin' => __( 'Blank product origin', 'grainline' ),
	) as $key => $label ) {
		if ( isset( $metadata[ $key ] ) && is_string( $metadata[ $key ] ) && '' !== trim( $metadata[ $key ] ) ) {
			$details[] = array( 'label' => $label, 'value' => esc_html( $metadata[ $key ] ) );
		}
	}
	return array_filter( array(
		__( 'Basic information', 'grainline' ) => array_merge( $basic, $measurements ),
		__( 'Product options', 'grainline' ) => array_diff_key( $rows, $measurements ),
		__( 'Materials and care', 'grainline' ) => $details,
	) );
}

function gl_market_specs() {
	global $product;
	if ( ! $product instanceof WC_Product ) {
		return '';
	}
	$groups = gl_market_spec_groups( $product );
	if ( ! $groups ) {
		return '';
	}
	$id = wp_unique_id( 'gl-market-specs-' );
	$search = __( 'Search for features?', 'grainline' );
	$html = '<section class="gl-market-section gl-market-specs"><h2>' . esc_html__( 'Product specifications', 'grainline' )
		. '</h2><input type="search" hidden class="gl-market-spec-search" aria-label="' . esc_attr( $search ) . '" placeholder="' . esc_attr( $search )
		. '" aria-controls="' . esc_attr( $id ) . '"><p class="gl-market-spec-empty" hidden role="status">' . esc_html__( 'No matching features.', 'grainline' )
		. '</p><div id="' . esc_attr( $id ) . '">';
	foreach ( $groups as $heading => $rows ) {
		$heading_id = wp_unique_id( 'gl-market-spec-group-' );
		$html .= '<div class="gl-market-spec-group"><h3 id="' . esc_attr( $heading_id ) . '">' . esc_html( $heading ) . '</h3><table aria-labelledby="' . esc_attr( $heading_id ) . '"><tbody>';
		foreach ( $rows as $row ) {
			$html .= '<tr><th scope="row">' . esc_html( $row['label'] ) . '</th><td>' . wp_kses_post( $row['value'] ) . '</td></tr>';
		}
		$html .= '</tbody></table></div>';
	}
	return $html . '</div>' . gl_market_disclosure_button( $id ) . '</section>';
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
	$groups = array(
		'upsells' => array_merge( $product->get_upsell_ids(), $related ),
		'related' => $related,
		'cross-sells' => array_merge( $product->get_cross_sell_ids(), $related ),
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
	add_shortcode( $gl_market_tag, 'gl_market_reviews' === $gl_market_tag ? 'gl_pdp_reviews' : $gl_market_tag );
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
