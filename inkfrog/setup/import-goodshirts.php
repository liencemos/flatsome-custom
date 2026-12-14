<?php
/**
 * Imports the designs listed in goodshirts.json from the owner's Shopify store (public product JSON)
 * as Inkfrog variable products: one "Classic" fit at the Shopify price, the Shopify colors with their
 * mockups, and the Shopify sizes. Safe to rerun: products, terms and images are updated in place.
 *
 * Run with: wp eval-file import-goodshirts.php (after seed.php).
 */

defined( 'ABSPATH' ) || exit;

require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';
require_once ABSPATH . 'wp-admin/includes/image.php';

$gs_config = json_decode( file_get_contents( dirname( __FILE__ ) . '/goodshirts.json' ), true );

function if_gs_term( $taxonomy, $name ) {
	$term = get_term_by( 'slug', sanitize_title( $name ), $taxonomy );
	if ( $term ) {
		return (int) $term->term_id;
	}
	$created = wp_insert_term( $name, $taxonomy, array( 'slug' => sanitize_title( $name ) ) );
	return is_wp_error( $created ) ? 0 : (int) $created['term_id'];
}

function if_gs_image( $image, $title ) {
	$existing = get_posts(
		array(
			'post_type'      => 'attachment',
			'post_status'    => 'inherit',
			'posts_per_page' => 1,
			'meta_key'       => '_if_gs_image',
			'meta_value'     => (string) $image['id'],
			'fields'         => 'ids',
		)
	);
	if ( $existing ) {
		return (int) $existing[0];
	}
	$tmp = download_url( add_query_arg( 'width', 1200, $image['src'] ), 60 );
	if ( is_wp_error( $tmp ) ) {
		WP_CLI::warning( 'Image download failed: ' . $tmp->get_error_message() );
		return 0;
	}
	$name          = sanitize_file_name( wp_basename( wp_parse_url( $image['src'], PHP_URL_PATH ) ) );
	$attachment_id = media_handle_sideload( array( 'name' => $name, 'tmp_name' => $tmp ), 0, $title );
	if ( is_wp_error( $attachment_id ) ) {
		@unlink( $tmp );
		WP_CLI::warning( 'Image import failed: ' . $attachment_id->get_error_message() );
		return 0;
	}
	update_post_meta( $attachment_id, '_if_gs_image', (string) $image['id'] );
	update_post_meta( $attachment_id, '_wp_attachment_image_alt', $title );
	return (int) $attachment_id;
}

function if_gs_import( $item, $store ) {
	$response = wp_remote_get( trailingslashit( $store ) . 'products/' . rawurlencode( $item['handle'] ) . '.json', array( 'timeout' => 30 ) );
	$data     = is_wp_error( $response ) ? null : json_decode( wp_remote_retrieve_body( $response ), true );
	if ( empty( $data['product'] ) ) {
		WP_CLI::warning( 'Skipped ' . $item['handle'] . ' (HTTP ' . wp_remote_retrieve_response_code( $response ) . ')' );
		return 0;
	}
	$src   = $data['product'];
	$title = rtrim( html_entity_decode( $src['title'], ENT_QUOTES ), '. ' );

	$option = array();
	foreach ( $src['options'] as $opt ) {
		$option[ $opt['name'] ] = 'option' . $opt['position'];
	}
	if ( empty( $option['Color'] ) || empty( $option['Size'] ) ) {
		WP_CLI::warning( 'Skipped ' . $item['handle'] . ' (needs Color and Size options)' );
		return 0;
	}
	$colors = array();
	$sizes  = array();
	foreach ( $src['variants'] as $variant ) {
		$colors[ $variant[ $option['Color'] ] ][] = $variant;
		$sizes[ $variant[ $option['Size'] ] ]     = true;
	}
	$images_by_id = array();
	foreach ( $src['images'] as $image ) {
		$images_by_id[ $image['id'] ] = $image;
	}

	$post    = get_page_by_path( $item['handle'], OBJECT, 'product' );
	$product = $post ? wc_get_product( $post->ID ) : false;
	$product = $product instanceof WC_Product_Variable ? $product : new WC_Product_Variable( $post ? $post->ID : 0 );
	$product->set_name( $title );
	$product->set_slug( $item['handle'] );
	$product->set_status( 'publish' );
	$product->set_description( wp_kses_post( $src['body_html'] ) );
	$product->set_short_description( 'Printed to order on a unisex classic tee.' );
	$product->set_category_ids( array( (int) get_term_by( 'slug', 't-shirts', 'product_cat' )->term_id ) );
	$product->set_tag_ids( array_map( function ( $tag ) { return if_gs_term( 'product_tag', $tag ); }, $item['tags'] ) );
	$product->set_reviews_allowed( true );
	$product->set_manage_stock( false );

	$color_slugs = array_map( 'sanitize_title', array_keys( $colors ) );
	$attributes  = array();
	foreach (
		array(
			array( 'pa_fit', array( 'classic' ), true ),
			array( 'pa_color', $color_slugs, true ),
			array( 'pa_size', array_map( 'sanitize_title', array_keys( $sizes ) ), true ),
		) as $position => $def
	) {
		$attribute = new WC_Product_Attribute();
		$attribute->set_id( wc_attribute_taxonomy_id_by_name( $def[0] ) );
		$attribute->set_name( $def[0] );
		$attribute->set_options( array_map( function ( $slug ) use ( $def ) { return (int) get_term_by( 'slug', $slug, $def[0] )->term_id; }, $def[1] ) );
		$attribute->set_position( $position );
		$attribute->set_visible( false );
		$attribute->set_variation( $def[2] );
		$attributes[] = $attribute;
	}
	$product->set_attributes( $attributes );
	$default = ! empty( $item['default'] ) && isset( $colors[ $item['default'] ] ) ? $item['default'] : array_key_first( $colors );
	$product->set_default_attributes( array( 'pa_fit' => 'classic', 'pa_color' => sanitize_title( $default ) ) );
	$product_id = $product->save();

	// Each color uses the mockup Shopify assigned to its variants; other photos (back prints...) go to the gallery.
	$color_images = array();
	$used         = array();
	foreach ( $colors as $color => $variants ) {
		$image = null;
		foreach ( $variants as $variant ) {
			if ( ! empty( $variant['image_id'] ) && isset( $images_by_id[ $variant['image_id'] ] ) ) {
				$image = $images_by_id[ $variant['image_id'] ];
				break;
			}
		}
		$image = $image ? $image : $src['images'][0];
		$used[ $image['id'] ]                     = true;
		$color_images[ sanitize_title( $color ) ] = if_gs_image( $image, $title . ' T-Shirt – ' . $color );
	}
	$gallery = array();
	foreach ( $src['images'] as $image ) {
		if ( empty( $used[ $image['id'] ] ) && count( $gallery ) < 4 ) {
			$gallery[] = if_gs_image( $image, $title . ' T-Shirt' );
		}
	}
	$product->set_image_id( $color_images[ sanitize_title( $default ) ] );
	$product->set_gallery_image_ids( array_filter( $gallery ) );
	update_post_meta( $product_id, '_if_color_images', $color_images );
	update_post_meta( $product_id, '_if_apparel_type', 'tee' );
	update_post_meta( $product_id, '_if_source_url', trailingslashit( $store ) . 'products/' . $item['handle'] );
	$product->save();

	$existing = array();
	foreach ( $product->get_children() as $child_id ) {
		$attrs = wc_get_product( $child_id )->get_attributes();
		$existing[ ( $attrs['pa_fit'] ?? '' ) . '|' . ( $attrs['pa_color'] ?? '' ) . '|' . ( $attrs['pa_size'] ?? '' ) ] = $child_id;
	}
	// One "any size" variation per color when it offers every size at one price; otherwise one per Shopify size.
	$keep = array();
	foreach ( $colors as $color => $variants ) {
		$color_slug = sanitize_title( $color );
		$prices     = array_unique( array_map( function ( $v ) { return $v['price'] . '|' . $v['compare_at_price']; }, $variants ) );
		$rows       = count( $variants ) === count( $sizes ) && 1 === count( $prices ) ? array( '' => $variants[0] ) : array();
		if ( ! $rows ) {
			foreach ( $variants as $variant ) {
				$rows[ sanitize_title( $variant[ $option['Size'] ] ) ] = $variant;
			}
		}
		foreach ( $rows as $size_slug => $variant ) {
			$key       = 'classic|' . $color_slug . '|' . $size_slug;
			$price     = (float) $variant['price'];
			$compare   = (float) $variant['compare_at_price'];
			$variation = new WC_Product_Variation( isset( $existing[ $key ] ) ? $existing[ $key ] : 0 );
			$variation->set_parent_id( $product_id );
			$variation->set_attributes( array( 'pa_fit' => 'classic', 'pa_color' => $color_slug, 'pa_size' => (string) $size_slug ) );
			$variation->set_regular_price( (string) ( $compare > $price ? $compare : $price ) );
			$variation->set_sale_price( $compare > $price ? (string) $price : '' );
			$variation->set_image_id( $color_images[ $color_slug ] );
			$variation->set_sku( strtoupper( 'GS-' . substr( md5( $item['handle'] ), 0, 6 ) . '-' . $color_slug . ( $size_slug ? '-' . $size_slug : '' ) ) );
			$variation->set_status( 'publish' );
			$variation->set_manage_stock( false );
			$variation->set_stock_status( 'instock' );
			$keep[] = $variation->save();
		}
	}
	foreach ( array_diff( $existing, $keep ) as $stale_id ) {
		wp_delete_post( $stale_id, true );
	}
	WC_Product_Variable::sync( $product_id );
	wc_delete_product_transients( $product_id );
	return $product_id;
}

$order = 1000;
foreach ( $gs_config['colors'] as $name => $hex ) {
	$term_id = if_gs_term( 'pa_color', $name );
	update_term_meta( $term_id, 'ux_color', $hex );
	if ( '' === get_term_meta( $term_id, 'order', true ) ) {
		update_term_meta( $term_id, 'order', $order++ );
	}
}
if_gs_term( 'pa_fit', 'Classic' );
foreach ( array( 'S', 'M', 'L', 'XL', '2XL', '3XL', '4XL', '5XL' ) as $size ) {
	if_gs_term( 'pa_size', $size );
}

$imported = 0;
foreach ( $gs_config['products'] as $item ) {
	if ( if_gs_import( $item, $gs_config['store'] ) ) {
		WP_CLI::log( 'Imported ' . $item['handle'] );
		$imported++;
	}
}
WP_CLI::success( "Imported $imported of " . count( $gs_config['products'] ) . ' Good Shirts designs.' );
