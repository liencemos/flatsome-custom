<?php
/**
 * Run with wp eval-file. No arguments processes all published products;
 * optional arguments are product IDs for a pilot.
 */

if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
	exit;
}

if ( ! function_exists( 'gl_catalog_webp_sizes' ) || ! function_exists( 'wc_get_products' ) ||
	! wp_image_editor_supports( array( 'mime_type' => 'image/webp' ) ) ) {
	WP_CLI::error( 'An active Grainline/WooCommerce install and a WebP-capable WordPress image editor are required.' );
}

$ids = $args ? array_map( 'absint', $args ) : wc_get_products(
	array( 'status' => 'publish', 'limit' => -1, 'return' => 'ids' )
);
$attachments = array();
foreach ( $ids as $id ) {
	$product = wc_get_product( $id );
	if ( ! $product ) {
		WP_CLI::error( 'Invalid product ID: ' . $id );
	}
	$attachments[] = $product->get_image_id();
	$gallery       = $product->get_gallery_image_ids();
	if ( $gallery ) {
		$attachments[] = reset( $gallery );
	}
}

$generated = 0;
$existing  = 0;
$skipped   = 0;
$failed    = 0;
foreach ( array_unique( array_filter( $attachments ) ) as $id ) {
	$meta  = wp_get_attachment_metadata( $id );
	$thumb = $meta['sizes']['woocommerce_thumbnail'] ?? array();
	$file  = get_attached_file( $id );
	if ( ! $file || empty( $thumb['file'] ) || empty( $thumb['width'] ) ) {
		++$skipped;
		continue;
	}
	$source    = trailingslashit( dirname( $file ) ) . $thumb['file'];
	$available = gl_catalog_webp_sizes( $id );
	$changed   = false;
	$max_width = (int) $thumb['width'];
	foreach ( array_unique( array( min( 240, $max_width ), min( 360, $max_width ), min( 480, $max_width ), $max_width ) ) as $width ) {
		$height = max( 1, (int) round( $width * $thumb['height'] / $max_width ) );
		$suffix = 'gl-catalog-' . $id . '-' . $width . 'x' . $height;
		$name   = pathinfo( $thumb['file'], PATHINFO_FILENAME ) . '-' . $suffix . '.webp';
		$target = trailingslashit( dirname( $file ) ) . $name;
		if ( ( $available[ $width ]['file'] ?? '' ) === $name && is_file( $target ) ) {
			++$existing;
			continue;
		}
		$editor = wp_get_image_editor( $source );
		if ( ! is_wp_error( $editor ) && $width < $max_width ) {
			$result = $editor->resize( $width, $height );
		} else {
			$result = $editor;
		}
		if ( ! is_wp_error( $result ) ) {
			$result = $editor->save( $target, 'image/webp' );
		}
		if ( is_wp_error( $result ) || 'image/webp' !== $result['mime-type'] || $width !== $result['width'] ) {
			WP_CLI::warning( sprintf( 'Attachment %d width %d could not be generated: %s', $id, $width, is_wp_error( $result ) ? $result->get_error_message() : 'unexpected WebP dimensions or format' ) );
			++$failed;
			continue;
		}
		$meta['sizes'][ 'gl-catalog-' . $width ] = array_intersect_key( $result, array_flip( array( 'file', 'width', 'height', 'mime-type', 'filesize' ) ) );
		$changed = true;
		++$generated;
	}
	if ( $changed && ! wp_update_attachment_metadata( $id, $meta ) ) {
		WP_CLI::warning( 'Could not save attachment metadata for ' . $id );
		++$failed;
	}
}
$summary = sprintf( 'Catalog WebP: %d generated, %d already present, %d attachments without Woo thumbnails, %d failures.', $generated, $existing, $skipped, $failed );
if ( $failed ) {
	WP_CLI::error( $summary );
}
WP_CLI::success( $summary );
