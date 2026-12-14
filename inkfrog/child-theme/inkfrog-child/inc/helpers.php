<?php
/**
 * Shared helpers.
 */

defined( 'ABSPATH' ) || exit;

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
 * Sort weight for standard apparel sizes (XS -> 5XL).
 */
function if_size_sort_weight( $slug ) {
	static $order = array(
		'xxs'  => 1,
		'2xs'  => 1,
		'xs'   => 2,
		's'    => 3,
		'm'    => 4,
		'l'    => 5,
		'xl'   => 6,
		'2xl'  => 7,
		'xxl'  => 7,
		'3xl'  => 8,
		'xxxl' => 8,
		'4xl'  => 9,
		'5xl'  => 10,
	);
	$k = strtolower( trim( (string) $slug ) );
	return isset( $order[ $k ] ) ? $order[ $k ] : 50;
}

/**
 * Per-color mockup attachment IDs: [ color slug => attachment ID ].
 * Reads _if_color_images when present, otherwise falls back to WooCommerce
 * variation thumbnails (supporting both pa_color and legacy color) cached in a transient.
 */
function if_color_images( $product_id ) {
	static $cache = array();
	$product_id   = (int) $product_id;
	if ( isset( $cache[ $product_id ] ) ) {
		return $cache[ $product_id ];
	}
	$images = get_post_meta( $product_id, '_if_color_images', true );
	if ( is_array( $images ) && ! empty( $images ) ) {
		$cache[ $product_id ] = $images;
		return $images;
	}
	$t_key  = 'if_cimg_' . $product_id;
	$cached = get_transient( $t_key );
	if ( is_array( $cached ) ) {
		$cache[ $product_id ] = $cached;
		return $cached;
	}
	$images  = array();
	$product = function_exists( 'wc_get_product' ) ? wc_get_product( $product_id ) : null;
	if ( $product && $product->is_type( 'variable' ) ) {
		foreach ( $product->get_children() as $vid ) {
			$slug = get_post_meta( $vid, 'attribute_pa_color', true );
			if ( ! $slug ) {
				$slug = get_post_meta( $vid, 'attribute_color', true );
			}
			if ( ! $slug ) {
				continue;
			}
			$slug = sanitize_title( $slug );
			if ( isset( $images[ $slug ] ) ) {
				continue;
			}
			$img_id = (int) get_post_thumbnail_id( $vid );
			if ( $img_id > 0 ) {
				$images[ $slug ] = $img_id;
			}
		}
	}
	set_transient( $t_key, $images, 12 * HOUR_IN_SECONDS );
	$cache[ $product_id ] = $images;
	return $images;
}

add_action(
	'save_post_product',
	function ( $post_id ) {
		delete_transient( 'if_cimg_' . (int) $post_id );
	}
);
foreach ( array( 'woocommerce_new_product_variation', 'woocommerce_update_product_variation' ) as $if_hook ) {
	add_action(
		$if_hook,
		function ( $variation_id ) {
			$parent_id = wp_get_post_parent_id( $variation_id );
			if ( $parent_id ) {
				delete_transient( 'if_cimg_' . (int) $parent_id );
			}
		}
	);
}
