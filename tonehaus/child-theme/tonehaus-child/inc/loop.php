<?php
/**
 * Product cards: brand line, "SAVE $X" label and custom badges (NEW, SPECIAL OFFER ...).
 */

defined( 'ABSPATH' ) || exit;

/**
 * Brand name shown in capitals before the product title.
 */
function th_product_brand( $product_id ) {
	if ( ! taxonomy_exists( 'product_brand' ) ) {
		return '';
	}
	$terms = get_the_terms( $product_id, 'product_brand' );
	return $terms && ! is_wp_error( $terms ) ? $terms[0]->name : '';
}

add_action(
	'init',
	function () {
		remove_action( 'woocommerce_shop_loop_item_title', 'flatsome_woocommerce_shop_loop_category', 0 );
		remove_action( 'woocommerce_shop_loop_item_title', 'woocommerce_template_loop_product_title', 10 );
		add_action( 'woocommerce_shop_loop_item_title', 'th_loop_title', 10 );
	}
);

function th_loop_title() {
	global $product;
	$brand = th_product_brand( $product->get_id() );
	echo '<p class="name product-title woocommerce-loop-product__title th-title"><a href="' . esc_url( get_the_permalink() ) . '" class="woocommerce-LoopProduct-link woocommerce-loop-product__link">';
	if ( $brand ) {
		echo '<strong class="th-title__brand">' . esc_html( $brand ) . '</strong> ';
	}
	echo esc_html( get_the_title() ) . '</a></p>';
}

/**
 * Largest saving across the product (or its variations), in store currency.
 */
function th_product_saving( $product ) {
	if ( ! $product->is_on_sale() ) {
		return 0;
	}
	if ( $product->is_type( 'variable' ) ) {
		$best = 0;
		foreach ( $product->get_variation_prices( true )['regular_price'] as $id => $regular ) {
			$sale = $product->get_variation_prices( true )['sale_price'][ $id ];
			$best = max( $best, (float) $regular - (float) $sale );
		}
		return $best;
	}
	return max( 0, (float) wc_get_price_to_display( $product, array( 'price' => $product->get_regular_price() ) ) - (float) wc_get_price_to_display( $product ) );
}

// "SAVE $164" text label instead of the round sale bubble.
add_filter(
	'woocommerce_sale_flash',
	function ( $html, $post, $product ) {
		$saving = $product instanceof WC_Product ? th_product_saving( $product ) : 0;
		if ( $saving <= 0 ) {
			return '';
		}
		/* translators: %s: amount saved. */
		$label = sprintf( __( 'Save %s', 'tonehaus' ), wp_strip_all_tags( wc_price( $saving, array( 'decimals' => $saving >= 100 ? 0 : wc_get_price_decimals() ) ) ) );
		return '<div class="callout badge th-badge th-badge--save"><div class="badge-inner on-sale"><span class="onsale">' . esc_html( $label ) . '</span></div></div>';
	},
	20,
	3
);

// Merchandising badge from the `_th_badge` meta (set in Product data > Tonehaus badge).
add_filter(
	'flatsome_product_labels',
	function ( $html, $post, $product ) {
		$badge = $product instanceof WC_Product ? (string) $product->get_meta( '_th_badge' ) : '';
		if ( '' === $badge ) {
			return $html;
		}
		return $html . '<div class="callout badge th-badge th-badge--flag"><div class="badge-inner"><span>' . esc_html( $badge ) . '</span></div></div>';
	},
	20,
	3
);

add_action(
	'woocommerce_product_options_general_product_data',
	function () {
		woocommerce_wp_text_input(
			array(
				'id'          => '_th_badge',
				'label'       => __( 'Tonehaus badge', 'tonehaus' ),
				'description' => __( 'Short label on product cards, e.g. NEW or SPECIAL OFFER.', 'tonehaus' ),
				'desc_tip'    => true,
			)
		);
	}
);

add_action(
	'woocommerce_admin_process_product_object',
	function ( $product ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- WooCommerce verifies the product form nonce.
		$product->update_meta_data( '_th_badge', isset( $_POST['_th_badge'] ) ? sanitize_text_field( wp_unslash( $_POST['_th_badge'] ) ) : '' );
	}
);
