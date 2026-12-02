<?php
/**
 * UX Builder elements for the opt-in Grainline product layout.
 */

defined( 'ABSPATH' ) || exit;

function gl_pdp_capture( $callback ) {
	ob_start();
	$callback();
	return ob_get_clean();
}

function gl_pdp_rating() {
	global $product;
	if ( ! $product instanceof WC_Product || ! comments_open( $product->get_id() ) ) {
		return '';
	}
	$count = (int) $product->get_review_count();
	$text = $count
		? sprintf( /* translators: %s: review count. */ _n( '%s review', '%s reviews', $count, 'grainline' ), number_format_i18n( $count ) )
		: __( 'Be the first to review', 'grainline' );
	return '<a class="gl-pdp-rating" href="#gl-reviews">' . wc_get_rating_html( $product->get_average_rating(), $count ) . esc_html( $text ) . '</a>';
}

function gl_pdp_badge() {
	return gl_pdp_capture( 'gl_product_gallery_badge' );
}

function gl_pdp_details() {
	return gl_pdp_capture( static function () { gl_product_info_card( false ); } );
}

function gl_pdp_reviews() {
	return gl_pdp_capture( 'gl_product_reviews' );
}

function gl_pdp_jump( $atts ) {
	$atts = shortcode_atts( array( 'label' => __( 'Choose options', 'grainline' ) ), $atts, 'gl_pdp_jump' );
	return '<div id="gl-pdp-buy" class="gl-pdp-buy-anchor" tabindex="-1"></div><div class="gl-pdp-jump"><a class="button gl-action" href="#gl-pdp-buy">' . esc_html( $atts['label'] ) . '</a></div>';
}

function gl_pdp_promo( $atts, $content = '' ) {
	$body = trim( wp_kses_post( (string) $content ) );
	return '' === $body ? '' : '<div class="gl-pdp-promo">' . $body . '</div>';
}

function gl_pdp_reassurance( $atts ) {
	$atts = shortcode_atts( array(
		'checkout'  => __( 'Secure checkout', 'grainline' ),
		'packaging' => __( 'Carefully packaged, ready to give as a gift', 'grainline' ),
		'support'   => __( 'Customer service is available to help you', 'grainline' ),
	), $atts, 'gl_pdp_reassurance' );
	$icons = array(
		'checkout' => 'M5 10h14v11H5zM8 10V7a4 4 0 0 1 8 0v3m-4 4v3',
		'packaging' => 'M3 7l9-4 9 4v10l-9 4-9-4zm0 0 9 4 9-4m-9 4v10M7 5l10 4',
		'support' => 'M21 11a8 8 0 0 1-8 8H4l2-4a8 8 0 1 1 15-4zm-13 0h1m3 0h1m3 0h1',
	);
	$html = '';
	foreach ( $icons as $key => $path ) {
		if ( '' !== trim( $atts[ $key ] ) ) {
			$html .= '<li><svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" stroke-linecap="round" aria-hidden="true" focusable="false"><path d="' . esc_attr( $path ) . '"/></svg><span>' . esc_html( $atts[ $key ] ) . '</span></li>';
		}
	}
	return '' === $html ? '' : '<ul class="gl-pdp-reassurance">' . $html . '</ul>';
}

function gl_delivery_notice( $atts, $content = '' ) {
	$atts = shortcode_atts( array( 'tone' => 'green', 'icon' => 'none', 'cutoff' => '' ), $atts, 'gl_delivery_notice' );
	$cutoff = trim( $atts['cutoff'] );
	if ( $cutoff && preg_match( '/^\d{4}-\d{2}-\d{2}$/D', $cutoff ) && wp_date( 'Y-m-d' ) > $cutoff ) {
		return '';
	}

	$body = trim( wp_kses( (string) $content, array( 'p' => array(), 'br' => array(), 'strong' => array(), 'b' => array(), 'em' => array() ) ) );
	if ( '' === $body ) {
		return '';
	}
	$tone = 'orange' === $atts['tone'] ? 'orange' : 'green';
	$icon = 'package' === $atts['icon'] ? '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true" focusable="false"><path d="M3 6h18v15H3zM2 3h20v3H2zM10 6v5h4V6"/></svg>' : '';
	return '<div class="gl-delivery-notice gl-delivery-notice--' . $tone . '">' . $icon . '<div>' . $body . '</div></div>';
}

function gl_pdp_elements() {
	return array(
		'gl_pdp_rating'      => array( __( 'Grainline Rating', 'grainline' ), array() ),
		'gl_pdp_badge'       => array( __( 'Grainline Product Badge', 'grainline' ), array() ),
		'gl_pdp_details'     => array( __( 'Grainline Product Accordions', 'grainline' ), array() ),
		'gl_pdp_reviews'     => array( __( 'Grainline Product Reviews', 'grainline' ), array() ),
		'gl_pdp_jump'        => array( __( 'Grainline Mobile Purchase Link', 'grainline' ), array(
			'label' => array( 'type' => 'textfield', 'heading' => __( 'Button text', 'grainline' ), 'default' => __( 'Choose options', 'grainline' ) ),
		) ),
		'gl_pdp_promo'       => array( __( 'Grainline Product Promo Strip', 'grainline' ), array(
			'$content' => array( 'type' => 'text-editor', 'full_width' => true, 'height' => '240px' ),
		) ),
		'gl_pdp_reassurance' => array( __( 'Grainline Product Reassurance', 'grainline' ), array(
			'checkout'  => array( 'type' => 'textfield', 'heading' => __( 'Checkout', 'grainline' ), 'default' => __( 'Secure checkout', 'grainline' ) ),
			'packaging' => array( 'type' => 'textfield', 'heading' => __( 'Packaging', 'grainline' ), 'default' => __( 'Carefully packaged, ready to give as a gift', 'grainline' ) ),
			'support'   => array( 'type' => 'textfield', 'heading' => __( 'Customer service', 'grainline' ), 'default' => __( 'Customer service is available to help you', 'grainline' ) ),
		) ),
		'gl_delivery_notice' => array( __( 'Grainline Delivery Notice', 'grainline' ), array(
			'tone'     => array( 'type' => 'select', 'heading' => __( 'Tone', 'grainline' ), 'default' => 'green', 'options' => array( 'green' => __( 'Green', 'grainline' ), 'orange' => __( 'Orange', 'grainline' ) ) ),
			'icon'     => array( 'type' => 'select', 'heading' => __( 'Icon', 'grainline' ), 'default' => 'none', 'options' => array( 'none' => __( 'None', 'grainline' ), 'package' => __( 'Package', 'grainline' ) ) ),
			'cutoff'   => array( 'type' => 'textfield', 'heading' => __( 'Last day to show (YYYY-MM-DD)', 'grainline' ), 'default' => '' ),
			'$content' => array( 'type' => 'text-editor', 'full_width' => true, 'height' => '240px' ),
		) ),
	);
}

foreach ( gl_pdp_elements() as $gl_pdp_tag => $gl_pdp_element ) {
	add_shortcode( $gl_pdp_tag, $gl_pdp_tag );
}

add_action(
	'ux_builder_setup',
	static function () {
		foreach ( gl_pdp_elements() as $tag => list( $name, $options ) ) {
			$config = array( 'name' => $name, 'category' => __( 'Product Page', 'grainline' ), 'options' => $options );
			if ( 'gl_delivery_notice' === $tag ) {
				$config['presets'] = array( array(
					'name'    => __( 'Default', 'grainline' ),
					'content' => '[gl_delivery_notice tone="green" icon="package"]' . esc_html__( 'Shipping information', 'grainline' ) . '[/gl_delivery_notice]',
				) );
			}
			if ( 'gl_pdp_promo' === $tag ) {
				$config['presets'] = array( array( 'name' => __( 'Default', 'grainline' ), 'content' => '[gl_pdp_promo]' . esc_html__( 'Product offer', 'grainline' ) . '[/gl_pdp_promo]' ) );
			}
			add_ux_builder_shortcode( $tag, $config );
		}
	}
);

add_action(
	'wp_enqueue_scripts',
	static function () {
		if ( ! is_singular( 'product' ) || ! function_exists( 'flatsome_product_block' ) ) {
			return;
		}
		$product_id = get_queried_object_id();
		$layout     = flatsome_product_block( $product_id );
		$content    = empty( $layout['id'] ) ? '' : (string) get_post_field( 'post_content', $layout['id'] );
		if ( ! str_contains( $content, 'gl-pdp-layout' ) || ! has_shortcode( $content, 'ux_product_add_to_cart' ) ) {
			return;
		}
		$product = wc_get_product( $product_id );
		if ( ! $product ) {
			return;
		}
		wp_enqueue_script( 'gl-pdp-layout', GL_URL . '/assets/js/pdp-layout.js', array( 'jquery', 'wc-add-to-cart-variation' ), (string) filemtime( GL_DIR . '/assets/js/pdp-layout.js' ), true );
		wp_localize_script(
			'gl-pdp-layout',
			'glPdpPricing',
			array(
				'min'      => (string) ( $product->is_type( 'variable' ) ? $product->get_variation_price( 'min', true ) : wc_get_price_to_display( $product ) ),
				'currency' => get_woocommerce_currency(),
				'decimals' => wc_get_price_decimals(),
				'from'     => __( 'From', 'grainline' ),
				'add'      => __( 'Add to cart', 'grainline' ),
			)
		);
	},
	30
);
