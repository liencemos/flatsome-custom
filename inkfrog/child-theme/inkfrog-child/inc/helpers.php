<?php
/**
 * Shared helpers.
 */

defined( 'ABSPATH' ) || exit;

const IF_ARTIST_TAX = 'pa_artist';

/**
 * Artist term of a product, or null.
 */
function if_product_artist( $product_id ) {
	$terms = taxonomy_exists( IF_ARTIST_TAX ) ? get_the_terms( $product_id, IF_ARTIST_TAX ) : false;
	return ( $terms && ! is_wp_error( $terms ) ) ? $terms[0] : null;
}

/**
 * Singular garment label ("T-Shirt", "Hoodie"...) from the product's apparel type.
 */
function if_product_type_label( $product_id ) {
	$labels = array(
		'tee'         => 'T-Shirt',
		'long-sleeve' => 'Long Sleeve Tee',
		'hoodie'      => 'Pullover Hoodie',
	);
	$type = get_post_meta( $product_id, '_if_apparel_type', true );
	return isset( $labels[ $type ] ) ? $labels[ $type ] : 'Apparel';
}

/**
 * Fit options of a variable product: [ fit slug => [ name, regular, price, variation_id ] ], ordered as the attribute terms.
 */
function if_product_fits( $product ) {
	$fits = array();
	if ( ! $product || ! $product->is_type( 'variable' ) ) {
		return $fits;
	}
	foreach ( $product->get_children() as $child_id ) {
		$variation = wc_get_product( $child_id );
		if ( ! $variation || ! $variation->is_purchasable() ) {
			continue;
		}
		$slug = $variation->get_attribute( 'pa_fit' ) ? sanitize_title( $variation->get_attribute( 'pa_fit' ) ) : '';
		if ( ! $slug ) {
			continue;
		}
		$fits[ $slug ] = array(
			'name'    => $variation->get_attribute( 'pa_fit' ),
			'regular' => (float) $variation->get_regular_price(),
			'price'   => (float) $variation->get_price(),
			'id'      => $child_id,
		);
	}
	uasort(
		$fits,
		function ( $a, $b ) {
			return $a['price'] <=> $b['price'];
		}
	);
	return $fits;
}

/**
 * Per-color mockup attachment IDs: [ color slug => attachment ID ].
 */
function if_color_images( $product_id ) {
	$images = get_post_meta( $product_id, '_if_color_images', true );
	return is_array( $images ) ? $images : array();
}
