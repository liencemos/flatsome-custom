<?php
/**
 * Import a Shopify public collection under Headwear with WooCommerce.
 * wp eval-file import-shopify-collection.php COLLECTION_URL CATEGORY [-- --limit=N]
 */

defined( 'ABSPATH' ) || exit;

final class GL_Shopify_Collection_Import {
	private $host;
	private $attributes = array();
	private $label_options = array();
	private $label_colors = array();
	private $sku_conflicts = array();

	public function run( $args ) {
		if ( ! class_exists( 'WooCommerce' ) ) {
			throw new RuntimeException( 'WooCommerce must be active.' );
		}
		$url = rtrim( $args[0] ?? '', '/' );
		$category = trim( $args[1] ?? '' );
		$parts = wp_parse_url( $url );
		$limit = null;
		if ( isset( $args[2] ) && preg_match( '/^--limit=([1-9][0-9]*)$/D', $args[2], $match ) ) {
			$limit = (int) $match[1];
		}
		if ( ! $category || ! $parts || 'https' !== ( $parts['scheme'] ?? '' ) || empty( $parts['host'] )
			|| ! preg_match( '~^/collections/[a-z0-9_-]+$~iD', $parts['path'] ?? '' )
			|| array_diff( array_keys( $parts ), array( 'scheme', 'host', 'path' ) )
			|| count( $args ) > ( null === $limit ? 2 : 3 ) ) {
			throw new RuntimeException( 'Usage: wp eval-file import-shopify-collection.php https://STORE/collections/HANDLE CATEGORY [-- --limit=N]' );
		}
		$this->host = strtolower( $parts['host'] );
		$products = $this->fetch( $url, $limit );
		if ( ! $products ) {
			WP_CLI::success( 'The collection is empty. Nothing changed.' );
			return;
		}
		$headwear = get_term_by( 'slug', 'headwear', 'product_cat' );
		if ( ! $headwear ) {
			throw new RuntimeException( 'Create the Headwear product category before importing.' );
		}
		$category_id = $this->term( 'product_cat', $category, (int) $headwear->term_id )->term_id;
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		$done = $variants = $simple = $errors = 0;
		foreach ( $products as $item ) {
			try {
				$count = $this->save_product( $item, (int) $category_id );
				$variants += $count;
				$simple += 0 === $count ? 1 : 0;
				++$done;
			} catch ( Exception $error ) {
				++$errors;
				WP_CLI::warning( sprintf( 'Shopify product %s: %s', $item['id'], $error->getMessage() ) );
			}
		}
		foreach ( array( 'Options imported as labels' => $this->label_options, 'Colors without a known hex (labels)' => $this->label_colors, 'Conflicting SKUs retained in source metadata only' => $this->sku_conflicts ) as $label => $values ) {
			WP_CLI::log( $label . ': ' . ( $values ? implode( ', ', array_keys( $values ) ) : 'none' ) );
		}
		$message = sprintf( '%d products imported (%d variable, %d simple), %d variations, %d errors. Category: %s.', $done, $done - $simple, $simple, $variants, $errors, get_term( $category_id )->name );
		if ( $errors ) {
			WP_CLI::error( $message );
		}
		WP_CLI::success( $message );
	}

	private function fetch( $url, $limit ) {
		$products = array();
		for ( $page = 1; ; ++$page ) {
			$response = wp_safe_remote_get( add_query_arg( array( 'limit' => 250, 'page' => $page ), $url . '/products.json' ), array( 'timeout' => 30 ) );
			if ( is_wp_error( $response ) ) {
				throw new RuntimeException( $response->get_error_message() );
			}
			$status = wp_remote_retrieve_response_code( $response );
			if ( 200 !== $status ) {
				$retry = wp_remote_retrieve_header( $response, 'retry-after' );
				throw new RuntimeException( 'Shopify page ' . $page . ' returned HTTP ' . $status . ( $retry ? ' (Retry-After: ' . $retry . ')' : '' ) . '. Nothing changed.' );
			}
			$body = json_decode( wp_remote_retrieve_body( $response ), true, 512, JSON_BIGINT_AS_STRING );
			if ( ! isset( $body['products'] ) || ! is_array( $body['products'] ) ) {
				throw new RuntimeException( 'Invalid Shopify collection JSON on page ' . $page . '. Nothing changed.' );
			}
			$before = count( $products );
			foreach ( $body['products'] as $item ) {
				if ( ! is_array( $item ) || ! $this->source_id( $item['id'] ?? null ) ) {
					throw new RuntimeException( 'Invalid product ID on Shopify page ' . $page . '. Nothing changed.' );
				}
				$products[ (string) $item['id'] ] = $item;
				if ( null !== $limit && count( $products ) >= $limit ) {
					return $products;
				}
			}
			if ( count( $body['products'] ) < 250 ) {
				return $products;
			}
			if ( count( $products ) === $before ) {
				throw new RuntimeException( 'Shopify repeated a full page instead of advancing pagination. Nothing changed.' );
			}
		}
	}

	private function source_id( $id ) {
		return ( is_int( $id ) || is_string( $id ) ) && preg_match( '/^[1-9][0-9]*$/D', (string) $id ) ? (string) $id : '';
	}

	private function find( $type, $key, $id, $parent = 0 ) {
		$posts = get_posts( array(
			'post_type'   => $type,
			'post_status' => array_keys( get_post_stati() ),
			'numberposts' => 1,
			'fields'      => 'ids',
			'post_parent' => $parent ?: null,
			'meta_query'  => array(
				array( 'key' => '_gl_shopify_host', 'value' => $this->host ),
				array( 'key' => $key, 'value' => $id ),
			),
		) );
		return (int) ( $posts[0] ?? 0 );
	}

	private function term( $taxonomy, $name, $parent = 0 ) {
		$terms = get_terms( array( 'taxonomy' => $taxonomy, 'name' => $name, 'hide_empty' => false, 'parent' => $parent ) );
		if ( is_wp_error( $terms ) ) {
			throw new RuntimeException( $terms->get_error_message() );
		}
		if ( $terms ) {
			return reset( $terms );
		}
		if ( 'product_cat' === $taxonomy ) {
			$term = get_term_by( 'slug', sanitize_title( $name ), $taxonomy );
			if ( $term && $parent === (int) $term->parent ) {
				return $term;
			}
		}
		$result = wp_insert_term( $name, $taxonomy, array( 'parent' => $parent ) );
		if ( is_wp_error( $result ) ) {
			throw new RuntimeException( $result->get_error_message() );
		}
		return get_term( $result['term_id'], $taxonomy );
	}

	private function attribute( $name ) {
		$slug = sanitize_title( $name );
		$slug = 'colour' === $slug ? 'color' : $slug;
		if ( isset( $this->attributes[ $slug ] ) ) {
			return $this->attributes[ $slug ];
		}
		$types = array( 'color' => 'ux_color', 'size' => 'ux_label', 'style' => 'ux_image' );
		if ( ! isset( $types[ $slug ] ) ) {
			$this->label_options[ $name ] = true;
		}
		$label = isset( $types[ $slug ] ) ? ucfirst( $slug ) : $name;
		$taxonomy = wc_attribute_taxonomy_name( $slug );
		$id = wc_attribute_taxonomy_id_by_name( $taxonomy );
		if ( ! $id ) {
			$type = $types[ $slug ] ?? 'ux_label';
			$id = wc_create_attribute( array( 'name' => $label, 'slug' => $slug, 'type' => isset( wc_get_attribute_types()[ $type ] ) ? $type : 'select', 'order_by' => 'menu_order' ) );
			if ( is_wp_error( $id ) ) {
				throw new RuntimeException( $id->get_error_message() );
			}
		}
		if ( ! taxonomy_exists( $taxonomy ) ) {
			register_taxonomy( $taxonomy, 'product', array( 'label' => $label, 'public' => false, 'show_ui' => false ) );
		}
		return $this->attributes[ $slug ] = array( $taxonomy, (int) $id );
	}

	private function color( $term ) {
		if ( get_term_meta( $term->term_id, 'ux_color', true ) ) {
			return;
		}
		$hexes = array(
			'black' => '#201100', 'white' => '#FFFFFF', 'navy' => '#22334D', 'dark navy' => '#151F32',
			'blue' => '#365EAD', 'royal' => '#3055A6', 'light blue' => '#A8CBE4', 'teal' => '#168483',
			'red' => '#B82430', 'cranberry' => '#A22743', 'maroon' => '#752D42', 'burgundy' => '#6B263D',
			'pink' => '#F18ABD', 'hot pink' => '#EB4C93', 'light pink' => '#F5BCD2', 'dusty rose' => '#C48692',
			'green' => '#38754D', 'dark green' => '#284C3C', 'spruce' => '#335A49', 'olive' => '#696E40',
			'gray' => '#838385', 'grey' => '#838385', 'dark grey' => '#525358', 'dark gray' => '#525358',
			'khaki' => '#B6A27D', 'stone' => '#D2C6B3', 'natural' => '#DFCEAC', 'beige' => '#D9C4A7',
			'brown' => '#72503D', 'dark brown' => '#483028', 'yellow' => '#F2C447', 'orange' => '#EB783D',
			'purple' => '#775194',
		);
		$hex = sanitize_hex_color( $term->name ) ?: ( $hexes[ strtolower( $term->name ) ] ?? '' );
		if ( $hex ) {
			update_term_meta( $term->term_id, 'ux_color', $hex );
		} else {
			$this->label_colors[ $term->name ] = true;
		}
	}

	private function image( $image ) {
		$id = $this->source_id( $image['id'] ?? null );
		$url = $image['src'] ?? '';
		if ( ! $id || 'https' !== wp_parse_url( $url, PHP_URL_SCHEME ) ) {
			throw new RuntimeException( 'Missing Shopify image ID or HTTPS image URL.' );
		}
		$attachment = $this->find( 'attachment', '_gl_shopify_image_id', $id );
		if ( $attachment ) {
			return $attachment;
		}
		$attachment = media_sideload_image( $url, 0, null, 'id' );
		if ( is_wp_error( $attachment ) ) {
			throw new RuntimeException( "Image {$id}: " . $attachment->get_error_message() );
		}
		update_post_meta( $attachment, '_gl_shopify_host', $this->host );
		update_post_meta( $attachment, '_gl_shopify_image_id', $id );
		update_post_meta( $attachment, '_wp_attachment_image_alt', sanitize_text_field( $image['alt'] ?? '' ) );
		return $attachment;
	}

	private function offer( $product, $row ) {
		$price = wc_format_decimal( $row['price'] );
		$compare = wc_format_decimal( $row['compare_at_price'] ?? '' );
		$sale = '' !== $compare && (float) $compare > (float) $price;
		$product->set_regular_price( $sale ? $compare : $price );
		$product->set_sale_price( $sale ? $price : '' );
		$product->set_price( $price );
		if ( isset( $row['requires_shipping'] ) ) {
			$product->set_virtual( false === $row['requires_shipping'] );
		}
		$product->set_manage_stock( false );
		$product->set_stock_status( false === ( $row['available'] ?? true ) ? 'outofstock' : 'instock' );
		$sku = sanitize_text_field( $row['sku'] ?? '' );
		$product->update_meta_data( '_gl_shopify_source_sku', $sku );
		if ( '' === $sku || wc_product_has_unique_sku( $product->get_id(), $sku ) ) {
			$product->set_sku( $sku );
		} else {
			$this->sku_conflicts[ $sku ] = true;
			$product->set_sku( '' );
		}
		$product->update_meta_data( '_gl_shopify_variant_id', (string) $row['id'] );
	}

	private function save_product( $item, $category ) {
		$title = sanitize_text_field( $item['title'] ?? '' );
		$variants = $item['variants'] ?? array();
		if ( ! $title || ! is_array( $variants ) || ! $variants ) {
			throw new RuntimeException( 'Missing title or variants.' );
		}
		foreach ( $variants as $row ) {
			if ( ! $this->source_id( $row['id'] ?? null ) || ! is_numeric( $row['price'] ?? null ) || (float) $row['price'] < 0 ) {
				throw new RuntimeException( 'A variation is missing a Shopify ID or valid price.' );
			}
		}
		$simple = 1 === count( $variants ) && 'Default Title' === ( $variants[0]['option1'] ?? '' ) && empty( $variants[0]['option2'] ) && empty( $variants[0]['option3'] );
		$existing = $this->find( 'product', '_gl_shopify_product_id', (string) $item['id'] );
		$product = $simple ? new WC_Product_Simple( $existing ) : new WC_Product_Variable( $existing );
		$product->set_name( $title );
		$product->set_description( wp_kses_post( $item['body_html'] ?? '' ) );
		if ( ! $existing ) {
			$product->set_slug( sanitize_title( $item['handle'] ?? $title ) );
			$product->set_status( 'draft' );
		}
		$tags = is_array( $item['tags'] ?? null ) ? $item['tags'] : explode( ',', $item['tags'] ?? '' );
		$tag_ids = array();
		foreach ( array_filter( array_map( 'trim', $tags ) ) as $tag ) {
			$tag_ids[] = (int) $this->term( 'product_tag', $tag )->term_id;
		}
		$product->set_tag_ids( $tag_ids );
		$product->set_category_ids( array_unique( array_merge( $product->get_category_ids(), array( $category ) ) ) );
		$product->update_meta_data( '_gl_shopify_host', $this->host );
		$product->update_meta_data( '_gl_shopify_product_id', (string) $item['id'] );
		$images = $variant_images = array();
		foreach ( $item['images'] ?? array() as $image ) {
			$images[ (string) $image['id'] ] = $this->image( $image );
			foreach ( $image['variant_ids'] ?? array() as $variant_id ) {
				$variant_images[ (string) $variant_id ] = $images[ (string) $image['id'] ];
			}
		}
		$gallery = array_values( array_unique( $images ) );
		$product->set_image_id( (int) array_shift( $gallery ) );
		$product->set_gallery_image_ids( $gallery );

		$attributes = $choices = array();
		foreach ( $simple ? array() : ( $item['options'] ?? array() ) as $index => $option ) {
			$name = sanitize_text_field( $option['name'] ?? '' );
			$position = (int) ( $option['position'] ?? $index + 1 );
			if ( ! $name || $position < 1 || $position > 3 ) {
				throw new RuntimeException( 'Invalid Shopify product option.' );
			}
			list( $taxonomy, $attribute_id ) = $this->attribute( $name );
			$terms = array();
			foreach ( $variants as $row ) {
				$value = trim( $row[ 'option' . $position ] ?? '' );
				if ( '' === $value ) {
					throw new RuntimeException( 'Missing variation value for ' . $name . '.' );
				}
				$term = $this->term( $taxonomy, $value );
				if ( 'pa_color' === $taxonomy ) {
					$this->color( $term );
				}
				if ( 'pa_style' === $taxonomy && ! get_term_meta( $term->term_id, 'ux_image', true ) && ! empty( $variant_images[ $row['id'] ] ) ) {
					update_term_meta( $term->term_id, 'ux_image', $variant_images[ $row['id'] ] );
				}
				$terms[] = (int) $term->term_id;
				$choices[ $row['id'] ][ $taxonomy ] = $term->slug;
			}
			$attribute = new WC_Product_Attribute();
			$attribute->set_id( $attribute_id );
			$attribute->set_name( $taxonomy );
			$attribute->set_options( array_values( array_unique( $terms ) ) );
			$attribute->set_position( $position - 1 );
			$attribute->set_visible( true );
			$attribute->set_variation( true );
			$attributes[] = $attribute;
		}
		if ( ! $simple && ! $attributes ) {
			throw new RuntimeException( 'Variable product has no Shopify options.' );
		}
		$product->set_attributes( $attributes );
		if ( $simple ) {
			$this->offer( $product, $variants[0] );
		} else {
			$product->set_manage_stock( false );
			$product->delete_meta_data( '_gl_shopify_variant_id' );
			if ( ! in_array( $product->get_default_attributes(), $choices ) ) {
				$product->set_default_attributes( array() );
				foreach ( $variants as $row ) {
					if ( false !== ( $row['available'] ?? true ) ) {
						$product->set_default_attributes( $choices[ $row['id'] ] );
						break;
					}
				}
			}
		}
		$product_id = $product->save();
		$active_variations = array();
		if ( ! $simple ) {
			foreach ( $variants as $index => $row ) {
				$variation_id = $this->find( 'product_variation', '_gl_shopify_variant_id', (string) $row['id'], $product_id );
				$variation = new WC_Product_Variation( $variation_id );
				$variation->set_parent_id( $product_id );
				$variation->set_status( 'publish' );
				$variation->set_menu_order( $index );
				$variation->set_attributes( $choices[ $row['id'] ] );
				$image_id = $row['featured_image']['id'] ?? null;
				$attachment = $image_id ? ( $images[ (string) $image_id ] ?? $this->image( $row['featured_image'] ) ) : ( $variant_images[ (string) $row['id'] ] ?? 0 );
				$variation->set_image_id( (int) $attachment );
				$variation->update_meta_data( '_gl_shopify_host', $this->host );
				$this->offer( $variation, $row );
				$active_variations[] = $variation->save();
			}
		}
		$previous_variations = get_posts( array( 'post_type' => 'product_variation', 'post_parent' => $product_id, 'post_status' => 'publish', 'numberposts' => -1, 'fields' => 'ids', 'meta_key' => '_gl_shopify_host', 'meta_value' => $this->host ) );
		foreach ( array_diff( $previous_variations, $active_variations ) as $stale_id ) {
			$stale = new WC_Product_Variation( $stale_id );
			$stale->set_status( 'private' );
			$stale->set_stock_status( 'outofstock' );
			$stale->save();
		}
		if ( ! $simple ) {
			wc_delete_product_transients( $product_id );
			$product = new WC_Product_Variable( $product_id );
			WC_Product_Variable::sync( $product, false );
		}
		if ( ! $existing || 'draft' === $product->get_status() && ! $product->get_meta( '_gl_shopify_import_complete' ) ) {
			$product->set_status( 'publish' );
		}
		$product->update_meta_data( '_gl_shopify_import_complete', 1 );
		$product->save();
		wc_delete_product_transients( $product_id );
		return $simple ? 0 : count( $variants );
	}
}

try {
	( new GL_Shopify_Collection_Import() )->run( $args );
} catch ( Exception $error ) {
	WP_CLI::error( $error->getMessage() );
}
