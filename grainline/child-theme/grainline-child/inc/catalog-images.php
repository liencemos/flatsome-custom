<?php
/**
 * Responsive WebP derivatives for product cards.
 */

defined( 'ABSPATH' ) || exit;

function gl_catalog_webp_sizes( $attachment_id ) {
	$meta = wp_get_attachment_metadata( $attachment_id );
	if ( empty( $meta['sizes']['woocommerce_thumbnail']['file'] ) ) {
		return array();
	}
	$sizes = array();
	$stem  = pathinfo( $meta['sizes']['woocommerce_thumbnail']['file'], PATHINFO_FILENAME );
	foreach ( $meta['sizes'] as $key => $size ) {
		if ( 0 === strpos( $key, 'gl-catalog-' ) && ! empty( $size['width'] ) && ! empty( $size['height'] ) &&
			0 === strpos( $size['file'] ?? '', $stem . '-gl-catalog-' ) && 'image/webp' === ( $size['mime-type'] ?? '' ) ) {
			$sizes[ (int) $size['width'] ] = $size;
		}
	}
	ksort( $sizes );
	return $sizes;
}

add_filter(
	'single_product_archive_thumbnail_size',
	function ( $size ) {
		global $product;
		if ( 'woocommerce_thumbnail' !== $size || ! $product instanceof WC_Product ) {
			return $size;
		}
		$sizes = gl_catalog_webp_sizes( $product->get_image_id() );
		return $sizes ? 'gl-catalog-' . array_key_last( $sizes ) : $size;
	}
);

add_filter(
	'wp_get_attachment_image_attributes',
	function ( $attr, $attachment, $size ) {
		if ( ! is_string( $size ) || empty( $attr['src'] ) ) {
			return $attr;
		}
		$classes = explode( ' ', $attr['class'] ?? '' );
		if ( 0 !== strpos( $size, 'gl-catalog-' ) &&
			! ( 'woocommerce_thumbnail' === $size && in_array( 'back-image', $classes, true ) ) ) {
			return $attr;
		}
		$sizes = gl_catalog_webp_sizes( $attachment->ID );
		if ( ! $sizes ) {
			return $attr;
		}
		$base   = trailingslashit( dirname( $attr['src'] ) );
		$srcset = array();
		foreach ( $sizes as $width => $image ) {
			$srcset[] = $base . rawurlencode( $image['file'] ) . ' ' . $width . 'w';
		}
		$largest        = end( $sizes );
		$attr['src']    = $base . rawurlencode( $largest['file'] );
		$attr['srcset'] = implode( ', ', $srcset );
		$attr['class']  = trim( ( $attr['class'] ?? '' ) . ' gl-catalog-image' );
		return $attr;
	},
	10,
	3
);

add_filter(
	'do_shortcode_tag',
	function ( $html, $tag, $atts ) {
		global $shortcode_tags;
		if ( 'ux_products' !== ( $shortcode_tags[ $tag ] ?? null ) || 'grid' === ( $atts['type'] ?? '' ) ||
			'product_lookbook' === $tag || 'products_pinterest_style' === $tag ) {
			return $html;
		}
		$columns = max( 1, (int) ( $atts['columns'] ?? 4 ) );
		$tablet  = max( 1, (int) ( $atts['columns__md'] ?? $columns ) );
		$mobile  = max( 1, (int) ( $atts['columns__sm'] ?? 2 ) );
		$width   = max( 1, (int) ( get_theme_mod( 'site_width' ) ?: 1080 ) );
		$sizes   = sprintf(
			'(max-width: 549px) %.3Fvw, (max-width: 849px) %.3Fvw, (max-width: %dpx) %.3Fvw, %dpx',
			100 / $mobile, 100 / $tablet, $width, 100 / $columns, (int) ceil( $width / $columns )
		);
		$images = new WP_HTML_Tag_Processor( $html );
		while ( $images->next_tag( array( 'tag_name' => 'IMG', 'class_name' => 'gl-catalog-image' ) ) ) {
			$images->set_attribute( 'sizes', ( 'lazy' === $images->get_attribute( 'loading' ) ? 'auto, ' : '' ) . $sizes );
		}
		return $images->get_updated_html();
	},
	10,
	3
);
