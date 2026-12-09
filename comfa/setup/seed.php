<?php
/**
 * Comfa demo seed. Run with: wp eval-file seed.php
 *
 * Expects catalog.json next to this file, the demo images in
 * wp-content/uploads/comfa-demo/ and the UX Builder exports in
 * wp-content/uploads/comfa-demo/ux-builder/. Safe to re-run: records are
 * matched by slug, and pages or UX Blocks edited after seeding are left alone.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
if ( ! class_exists( 'WooCommerce' ) ) {
	WP_CLI::error( 'WooCommerce must be active before seeding.' );
}
if ( 'flatsome' !== get_template() ) {
	WP_CLI::error( 'Activate the Comfa child theme (parent: Flatsome) before seeding.' );
}

global $wpdb;
$cf_uploads = wp_upload_dir();
define( 'CF_SEED_DIR', trailingslashit( $cf_uploads['basedir'] ) . 'comfa-demo/' );

function cf_seed_asset( $filename ) {
	static $cache = array();
	if ( isset( $cache[ $filename ] ) ) {
		return $cache[ $filename ];
	}
	$existing = get_posts( array( 'post_type' => 'attachment', 'post_status' => 'inherit', 'posts_per_page' => 1, 'meta_key' => '_cf_seed_asset', 'meta_value' => $filename, 'fields' => 'ids' ) );
	if ( $existing ) {
		return $cache[ $filename ] = (int) $existing[0];
	}
	$file = CF_SEED_DIR . $filename;
	if ( ! file_exists( $file ) ) {
		WP_CLI::warning( 'Missing demo image: ' . $filename );
		return $cache[ $filename ] = 0;
	}
	require_once ABSPATH . 'wp-admin/includes/image.php';
	$id = wp_insert_attachment(
		array(
			'post_title'     => ucwords( str_replace( '-', ' ', pathinfo( $filename, PATHINFO_FILENAME ) ) ),
			// Prefixed so an image such as mission.webp cannot take the slug of the Mission page.
			'post_name'      => 'comfa-image-' . sanitize_title( pathinfo( $filename, PATHINFO_FILENAME ) ),
			'post_status'    => 'inherit',
			'post_mime_type' => wp_check_filetype( $file )['type'],
		),
		$file
	);
	if ( is_wp_error( $id ) ) {
		return $cache[ $filename ] = 0;
	}
	update_post_meta( $id, '_cf_seed_asset', $filename );
	update_post_meta( $id, '_wp_attachment_image_alt', ucwords( str_replace( '-', ' ', pathinfo( $filename, PATHINFO_FILENAME ) ) ) );
	wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $file ) );
	return $cache[ $filename ] = (int) $id;
}

function cf_seed_attribute( $label, $slug, $type ) {
	$taxonomy = wc_attribute_taxonomy_name( $slug );
	$id       = wc_attribute_taxonomy_id_by_name( $taxonomy );
	$args     = array( 'name' => $label, 'slug' => $slug, 'type' => $type, 'order_by' => 'menu_order', 'has_archives' => false );
	$result   = $id ? wc_update_attribute( $id, $args ) : wc_create_attribute( $args );
	if ( is_wp_error( $result ) ) {
		WP_CLI::error( 'Attribute ' . $label . ': ' . $result->get_error_message() );
	}
	if ( ! taxonomy_exists( $taxonomy ) ) {
		register_taxonomy( $taxonomy, array( 'product' ), array( 'hierarchical' => false, 'show_ui' => false, 'query_var' => true, 'rewrite' => false, 'public' => true, 'label' => $label ) );
	}
	return $taxonomy;
}

function cf_seed_term( $taxonomy, $name, $slug = '', $args = array() ) {
	$slug = $slug ? $slug : sanitize_title( $name );
	$term = get_term_by( 'slug', $slug, $taxonomy );
	if ( $term ) {
		wp_update_term( $term->term_id, $taxonomy, array_merge( array( 'name' => $name ), $args ) );
		return (int) $term->term_id;
	}
	$created = wp_insert_term( $name, $taxonomy, array_merge( array( 'slug' => $slug ), $args ) );
	if ( is_wp_error( $created ) ) {
		WP_CLI::error( "Term $name ($taxonomy): " . $created->get_error_message() );
	}
	return (int) $created['term_id'];
}

/**
 * Create or refresh a page / UX Block unless the merchant has edited it.
 */
function cf_seed_post( $type, $slug, $title, $content, $extra = array() ) {
	// get_page_by_path() also matches attachments, so look the slug up for this post type only.
	$found    = get_posts( array( 'post_type' => $type, 'name' => $slug, 'post_status' => 'any', 'posts_per_page' => 1 ) );
	$existing = $found ? $found[0] : null;

	$default_password = $extra['default_password'] ?? '';
	$fields           = array();
	if ( '' !== $default_password && ( ! $existing || '' === $existing->post_password ) ) {
		$fields['post_password'] = $default_password;
	}
	if ( $existing ) {
		$seeded = get_post_meta( $existing->ID, '_cf_seed_hash', true );
		$keep   = true;
		if ( $seeded && md5( $existing->post_content ) !== $seeded ) {
			WP_CLI::log( "Kept edited $type: $slug" );
		} elseif ( ! $seeded && '' !== trim( $existing->post_content ) && empty( $extra['force'] ) ) {
			WP_CLI::log( "Kept existing $type: $slug" );
		} else {
			$keep                  = false;
			$fields['post_content'] = $content;
		}
		$id = (int) $existing->ID;
		if ( $fields ) {
			$result = wp_update_post( wp_slash( array( 'ID' => $id ) + $fields ), true );
			if ( is_wp_error( $result ) ) {
				WP_CLI::error( "$type $slug: " . $result->get_error_message() );
			}
		}
		if ( $keep ) {
			return $id;
		}
	} else {
		// Stop before inserting when other content (e.g. a media file) owns the slug; WordPress would publish "slug-2".
		if ( wp_unique_post_slug( $slug, 0, 'publish', $type, 0 ) !== $slug ) {
			WP_CLI::error( "$type $slug: the slug is already used by other content." );
		}
		$id = wp_insert_post( wp_slash( array( 'post_type' => $type, 'post_name' => $slug, 'post_title' => $title, 'post_content' => $content, 'post_status' => 'publish' ) + $fields ), true );
		if ( is_wp_error( $id ) ) {
			WP_CLI::error( "$type $slug: " . $id->get_error_message() );
		}
		if ( 'page' === $type ) {
			update_post_meta( $id, '_wp_page_template', isset( $extra['template'] ) ? $extra['template'] : 'page-blank.php' );
		}
	}
	update_post_meta( $id, '_cf_seed_hash', md5( get_post_field( 'post_content', $id ) ) );
	return (int) $id;
}

function cf_seed_render( $text, $context ) {
	return preg_replace_callback(
		'/\{\{(img|src|url|cat|product|block|ids):([^}]+)\}\}/',
		function ( $match ) use ( $context ) {
			list( , $kind, $value ) = $match;
			switch ( $kind ) {
				case 'img':
					return (string) cf_seed_asset( $value );
				case 'src':
					return esc_url( (string) wp_get_attachment_url( cf_seed_asset( $value ) ) );
				case 'url':
					// "Shop" links follow the page chosen under WooCommerce > Settings > Products. Built from its
					// path, not its permalink: that is the site root while the shop is still the front page.
					if ( '/shop/' === $value && function_exists( 'wc_get_page_id' ) && wc_get_page_id( 'shop' ) > 0 ) {
						$shop_uri = get_page_uri( wc_get_page_id( 'shop' ) );
						if ( $shop_uri ) {
							return esc_url( home_url( '/' . $shop_uri . '/' ) );
						}
					}
					return esc_url( home_url( $value ) );
				case 'block':
					return isset( $context['blocks'][ $value ] ) ? (string) $context['blocks'][ $value ] : '0';
				case 'ids':
					return isset( $context['ids'][ $value ] ) ? implode( ',', $context['ids'][ $value ] ) : '';
				case 'cat':
					$link = get_term_link( $value, 'product_cat' );
					return is_wp_error( $link ) ? '' : esc_url( $link );
				case 'product':
					$id = wc_get_product_id_by_sku( $value );
					return $id && 'publish' === get_post_status( $id ) ? esc_url( get_permalink( $id ) ) : '';
			}
			return '';
		},
		$text
	);
}

function cf_seed_home_demo( $home_id, $ux_dir ) {
	$home = get_post( $home_id );
	if ( ! $home || 'page' !== $home->post_type || 'publish' !== $home->post_status ) {
		WP_CLI::error( 'Home Demo requires a published homepage.' );
	}
	$body = preg_replace( '~\[section\s+class="cf-hero"(?:\s[^\]]*)?\].*?\[/section\]\s*~s', '', $home->post_content, -1, $hero_count );
	if ( 1 !== $hero_count ) {
		WP_CLI::warning( 'Home Demo could not identify a single original Comfa hero section; keeping it below the demo hero.' );
		$body = $home->post_content;
	}
	$body = preg_replace_callback( '/' . get_shortcode_regex( array( 'section' ) ) . '\s*/s', static function ( $section ) {
		$attributes = shortcode_parse_atts( $section[3] );
		if ( '' === $section[1] && '' === ( $section[6] ?? '' ) && isset( $section[5] ) && in_array( 'cf-colors', preg_split( '/\s+/', $attributes['class'] ?? '' ), true ) ) {
			return '';
		}
		return $section[0];
	}, $body );
	$exports = array();
	foreach ( array( 'hero-v2' => 'Home Demo: Hero', 'footer-v2' => 'Home Demo: Footer', 'home-demo-collections' => 'Home Demo: Collections', 'home-demo-discover' => 'Home Demo: Discover Prints', 'home-demo-closing' => 'Home Demo: Reviews and CTA', 'home-demo-mega' => 'Home Demo: Shop Menu' ) as $slug => $title ) {
		$file = $ux_dir . 'blocks/' . $slug . '.txt';
		if ( ! is_readable( $file ) ) {
			WP_CLI::error( 'Missing Home Demo export: ' . $file );
		}
		$exports[ $slug ] = array( $title, (string) file_get_contents( $file ) );
	}
	foreach ( array( 'home-demo' => 'page' ) + array_fill_keys( array_keys( $exports ), 'blocks' ) as $slug => $type ) {
		$existing = get_page_by_path( $slug, OBJECT, $type );
		if ( ( $existing && ! get_post_meta( $existing->ID, '_cf_seed_hash', true ) ) || ( ! $existing && wp_unique_post_slug( $slug, 0, 'publish', $type, 0 ) !== $slug ) ) {
			WP_CLI::error( 'Home Demo slug is already in use: ' . $slug );
		}
	}
	$blocks = array();
	foreach ( $exports as $slug => list( $title, $content ) ) {
		$blocks[ $slug ] = cf_seed_post( 'blocks', $slug, $title, cf_seed_render( $content, array() ) );
	}
	$menu_hook = has_action( 'transition_post_status', '_wp_auto_add_pages_to_menu' );
	if ( false !== $menu_hook ) {
		remove_action( 'transition_post_status', '_wp_auto_add_pages_to_menu', $menu_hook );
	}
	try {
		$content = sprintf( "[block id=\"%d\"]\n\n[block id=\"%d\"]\n\n%s\n\n[block id=\"%d\"]\n\n[block id=\"%d\"]", $blocks['hero-v2'], $blocks['home-demo-collections'], ltrim( $body ), $blocks['home-demo-discover'], $blocks['home-demo-closing'] );
		$id = cf_seed_post( 'page', 'home-demo', 'Comfa Home Demo', $content, array( 'default_password' => $home->post_password ) );
	} finally {
		if ( false !== $menu_hook ) {
			add_action( 'transition_post_status', '_wp_auto_add_pages_to_menu', $menu_hook, 3 );
		}
	}
	update_post_meta( $id, '_footer', 'disabled' );
	update_post_meta( $id, '_cf_home_demo_footer', $blocks['footer-v2'] );
	$menu = wp_get_nav_menu_object( (int) get_post_meta( $id, '_cf_home_demo_menu', true ) );
	if ( ! $menu ) {
		$menu_id = wp_create_nav_menu( 'Comfa Home Demo' );
		if ( is_wp_error( $menu_id ) ) {
			WP_CLI::error( $menu_id->get_error_message() );
		}
		$item = wp_update_nav_menu_item( $menu_id, 0, array(
			'menu-item-title'  => 'Shop',
			'menu-item-url'    => cf_seed_render( '{{url:/shop/}}', array() ),
			'menu-item-status' => 'publish',
			'menu-item-type'   => 'custom',
		) );
		if ( is_wp_error( $item ) ) {
			wp_delete_nav_menu( $menu_id );
			WP_CLI::error( $item->get_error_message() );
		}
		update_post_meta( $item, '_menu_item_block', $blocks['home-demo-mega'] );
		update_post_meta( $item, '_menu_item_design', 'full-width' );
		update_post_meta( $id, '_cf_home_demo_menu', $menu_id );
	}
	return $id;
}

function cf_seed_studio_size_guide( $ux_dir ) {
	$slug = 'studio-size-guide';
	$file = $ux_dir . 'blocks/' . $slug . '.txt';
	$existing = get_page_by_path( $slug, OBJECT, 'blocks' );
	if ( $existing && ! get_post_meta( $existing->ID, '_cf_seed_hash', true ) ) {
		WP_CLI::error( 'Studio Size Guide slug is already in use.' );
	}
	if ( ! is_readable( $file ) ) {
		WP_CLI::error( 'Missing Studio Size Guide export: ' . $file );
	}
	return cf_seed_post( 'blocks', $slug, 'Studio Size Guide', (string) file_get_contents( $file ) );
}

function cf_seed_retire_variation( $variation ) {
	if ( ! $variation instanceof WC_Product_Variation ) {
		return;
	}
	if ( 'private' === $variation->get_status() && ( ! $variation->get_meta( '_cf_retired' ) || 'outofstock' === $variation->get_stock_status() ) ) {
		return;
	}
	$variation->set_status( 'private' );
	$variation->set_stock_status( 'outofstock' );
	$variation->update_meta_data( '_cf_retired', 1 );
	$variation->save();
}

function cf_seed_wall_art( $catalog ) {
	$plans = array();
	foreach ( $catalog['designs'] as $design ) {
		$sku = 'CF-' . strtoupper( $design['slug'] );
		$id = wc_get_product_id_by_sku( $sku );
		$product = $id ? wc_get_product( $id ) : new WC_Product_Variable();
		if ( ! $product instanceof WC_Product_Variable || ( $id && ! $product->get_meta( '_cf_seed' ) ) ) {
			WP_CLI::error( "Wall Art SKU $sku is already in use." );
		}
		$rows = array();
		foreach ( $catalog['formats'] as $medium => $format ) {
			foreach ( $format['frames'] as $frame ) {
				foreach ( array_keys( $catalog['sizes'] ) as $index => $size ) {
					$variation_sku = "$sku-" . strtoupper( "$medium-$size-$frame" );
					$variation_id = wc_get_product_id_by_sku( $variation_sku );
					$variation = $variation_id ? wc_get_product( $variation_id ) : null;
					if ( $variation_id && ( ! $variation instanceof WC_Product_Variation || $id !== $variation->get_parent_id() ) ) {
						WP_CLI::error( "Wall Art variation SKU $variation_sku is already in use." );
					}
					$rows[ $variation_sku ] = array( $medium, $size, $frame, $format['prices'][ $index ], $variation );
				}
			}
		}
		$plans[] = array( $design, $sku, $product, $rows );
	}

	add_filter( 'product_attributes_type_selector', function ( $types ) {
		return array_merge( array( 'ux_label' => 'Label', 'ux_color' => 'Color' ), $types );
	} );
	$taxonomies = array(
		'format' => cf_seed_attribute( 'Format', 'art-format', 'ux_label' ),
		'size'   => cf_seed_attribute( 'Size', 'art-size', 'ux_label' ),
		'frame'  => cf_seed_attribute( 'Frame', 'art-frame', 'ux_color' ),
	);
	$terms = array();
	foreach ( $catalog['formats'] as $slug => $format ) {
		$terms['format'][ $slug ] = cf_seed_term( $taxonomies['format'], $format['name'], $slug );
	}
	foreach ( $catalog['sizes'] as $slug => $label ) {
		$terms['size'][ $slug ] = cf_seed_term( $taxonomies['size'], $label, $slug );
	}
	foreach ( $catalog['frames'] as $slug => $frame ) {
		$terms['frame'][ $slug ] = cf_seed_term( $taxonomies['frame'], $frame[0], $slug );
		update_term_meta( $terms['frame'][ $slug ], 'ux_color', $frame[1] );
	}
	$position = 0;
	$attributes = array();
	foreach ( $taxonomies as $key => $taxonomy ) {
		foreach ( array_values( $terms[ $key ] ) as $order => $term_id ) {
			update_term_meta( $term_id, 'order', $order );
		}
		$attribute_id = wc_attribute_taxonomy_id_by_name( $taxonomy );
		update_option( 'flatsome_product_attribute-' . $attribute_id, array(
			'swatch_size' => 'large',
			'swatch_shape' => 'frame' === $key ? 'circle' : 'rounded',
			'swatch_variation_images' => '',
		) );
		$attribute = new WC_Product_Attribute();
		$attribute->set_id( $attribute_id );
		$attribute->set_name( $taxonomy );
		$attribute->set_position( $position++ );
		$attribute->set_visible( true );
		$attribute->set_variation( true );
		$attributes[ $key ] = $attribute;
	}

	$category_id = cf_seed_term( 'product_cat', 'Wall Art', 'wall-art', array(
		'description' => 'Original Comfa graphics for your walls. Find your design as an art print, wrapped canvas or framed print.',
	) );
	$category_image = cf_seed_asset( $catalog['designs'][0]['slug'] . '-framed-print-natural.webp' );
	if ( $category_image ) {
		update_term_meta( $category_id, 'thumbnail_id', $category_image );
	}
	foreach ( $plans as list( $design, $sku, $product, $rows ) ) {
		$id = $product->get_id();
		$images = array();
		$used_terms = array();
		$minimum = INF;
		foreach ( $rows as $variation_sku => list( $medium, $size, $frame, $price, $variation ) ) {
			$image_key = "$medium-$frame";
			if ( ! isset( $images[ $image_key ] ) ) {
				$image = cf_seed_asset( $design['slug'] . "-$medium-$frame.webp" );
				if ( ! $image ) {
					WP_CLI::error( "Missing Wall Art image for $sku ($medium / $frame)." );
				}
				$images[ $image_key ] = $image;
			}
			$choice = array_combine( $taxonomies, array( $medium, $size, $frame ) );
			foreach ( $choice as $taxonomy => $term_slug ) {
				$used_terms[ $taxonomy ][ $term_slug ] = true;
			}
			$rows[ $variation_sku ] = array( $choice, $price, $images[ $image_key ], $variation );
			if ( $price < $minimum ) {
				$minimum = $price;
				$defaults = $choice;
				$default_image = $images[ $image_key ];
			}
		}
		if ( $id ) {
			foreach ( $product->get_children() as $child_id ) {
				$child = wc_get_product( $child_id );
				if ( ! $child instanceof WC_Product_Variation || isset( $rows[ $child->get_sku() ] ) ) {
					continue;
				}
				if ( 'publish' !== $child->get_status() ) {
					if ( 'private' === $child->get_status() && $child->get_meta( '_cf_retired' ) ) {
						cf_seed_retire_variation( $child );
					}
					continue;
				}
				// The initial Wall Art import identified its variations by generated SKU only.
				$choice = array_replace( array_fill_keys( $taxonomies, '' ), array_intersect_key( $child->get_attributes(), array_flip( $taxonomies ) ) );
				if ( $child->get_meta( '_cf_seed' ) || ( ! in_array( '', $choice, true ) && $child->get_sku() === $sku . '-' . strtoupper( implode( '-', $choice ) ) ) ) {
					cf_seed_retire_variation( $child );
					continue;
				}
				foreach ( $taxonomies as $key => $taxonomy ) {
					$slug = $choice[ $taxonomy ];
					if ( '' === $slug ) {
						continue;
					}
					if ( ! isset( $terms[ $key ][ $slug ] ) ) {
						$term = get_term_by( 'slug', $slug, $taxonomy );
						if ( ! $term ) {
							continue;
						}
						$terms[ $key ][ $slug ] = $term->term_id;
					}
					$used_terms[ $taxonomy ][ $slug ] = true;
				}
			}
		}
		$product->set_name( $design['name'] );
		$product->set_slug( $design['slug'] );
		$product->set_sku( $sku );
		$product->set_status( 'publish' );
		$product->set_catalog_visibility( 'visible' );
		$product->set_short_description( $design['short'] );
		$product->set_description( $design['description'] );
		$product->set_category_ids( array( $category_id ) );
		$product_attributes = array();
		foreach ( $attributes as $key => $attribute ) {
			$attribute = clone $attribute;
			$attribute->set_options( array_values( array_intersect_key( $terms[ $key ], $used_terms[ $attribute->get_name() ] ?? array() ) ) );
			$product_attributes[] = $attribute;
		}
		$product->set_attributes( $product_attributes );
		$product->set_default_attributes( $defaults );
		$product->set_image_id( $default_image );
		$product->set_gallery_image_ids( array_values( array_diff( $images, array( $default_image ) ) ) );
		$product->update_meta_data( '_cf_seed', 1 );
		$product->update_meta_data( '_cf_wall_art_specifications', $catalog['specifications'] );
		$id = $product->save();

		$position = 0;
		foreach ( $rows as $variation_sku => list( $choice, $price, $image, $variation ) ) {
			$variation = $variation ?? new WC_Product_Variation();
			$variation->set_parent_id( $id );
			$variation->set_sku( $variation_sku );
			$variation->set_attributes( $choice );
			$variation->set_regular_price( wc_format_decimal( $price, 2 ) );
			$variation->set_image_id( $image );
			$variation->set_stock_status( 'instock' );
			$variation->set_menu_order( $position++ );
			if ( $variation->get_meta( '_cf_retired' ) ) {
				$variation->set_status( 'publish' );
				$variation->delete_meta_data( '_cf_retired' );
			}
			$variation->update_meta_data( '_cf_seed', 1 );
			$variation->save();
		}
		WC_Product_Variable::sync( $id );
		wc_delete_product_transients( $id );
		WP_CLI::log( sprintf( '%s: %d variations', $design['name'], count( $rows ) ) );
	}

	$widgets = get_option( 'widget_woocommerce_layered_nav', array() );
	$sidebars = get_option( 'sidebars_widgets', array() );
	$sidebar = $sidebars['shop-sidebar'] ?? array();
	$next = max( array_merge( array( 1 ), array_filter( array_keys( $widgets ), 'is_int' ) ) ) + 1;
	foreach ( array( 'art-format' => 'Format', 'art-size' => 'Size', 'art-frame' => 'Frame' ) as $slug => $label ) {
		$found = false;
		foreach ( $sidebar as $widget_id ) {
			if ( preg_match( '/^woocommerce_layered_nav-(\d+)$/', $widget_id, $matches ) && $slug === ( $widgets[ $matches[1] ]['attribute'] ?? '' ) ) {
				$found = true;
				break;
			}
		}
		if ( ! $found ) {
			$widgets[ $next ] = array( 'title' => $label, 'attribute' => $slug, 'display_type' => 'list', 'query_type' => 'or' );
			$sidebar[] = 'woocommerce_layered_nav-' . $next++;
		}
	}
	$widgets['_multiwidget'] = 1;
	update_option( 'widget_woocommerce_layered_nav', $widgets );
	$sidebars['shop-sidebar'] = array_values( array_unique( $sidebar ) );
	wp_set_sidebars_widgets( $sidebars );
}

if ( 'home-demo' === ( $args[0] ?? '' ) ) {
	$cf_demo_id = cf_seed_home_demo( (int) get_option( 'page_on_front' ), trailingslashit( $args[1] ?? CF_SEED_DIR . 'ux-builder' ) );
	WP_CLI::success( 'Home Demo ready: ' . get_permalink( $cf_demo_id ) );
	return;
}
if ( 'studio-size-guide' === ( $args[0] ?? '' ) ) {
	$cf_diagram_id = cf_seed_studio_size_guide( trailingslashit( $args[1] ?? CF_SEED_DIR . 'ux-builder' ) );
	WP_CLI::success( sprintf( 'Studio Size Guide ready: UX Block #%d.', $cf_diagram_id ) );
	return;
}

$cf_catalog = json_decode( (string) file_get_contents( __DIR__ . '/catalog.json' ), true );
if ( ! $cf_catalog ) {
	WP_CLI::error( 'catalog.json is missing or invalid.' );
}
if ( 'wall-art' === ( $args[0] ?? '' ) ) {
	cf_seed_wall_art( $cf_catalog['wall_art'] );
	WP_CLI::success( 'Comfa Wall Art catalog seeded.' );
	return;
}

// ---------------------------------------------------------------- Store basics.
update_option( 'blogname', 'Comfa' );
update_option( 'blogdescription', 'Comfort basics that give back' );
update_option( 'woocommerce_currency', 'USD' );
update_option( 'woocommerce_default_country', 'US:NY' );
update_option( 'woocommerce_price_num_decimals', 2 );
update_option( 'woocommerce_enable_reviews', 'yes' );
update_option( 'woocommerce_enable_review_rating', 'yes' );
update_option( 'woocommerce_coming_soon', 'no' );
update_option( 'woocommerce_cart_redirect_after_add', 'no' );
update_option( 'woocommerce_enable_ajax_add_to_cart', 'yes' );
foreach ( array( 'woocommerce_thumbnail_cropping' => 'custom', 'woocommerce_thumbnail_cropping_custom_width' => 3, 'woocommerce_thumbnail_cropping_custom_height' => 4, 'woocommerce_thumbnail_image_width' => 600, 'woocommerce_single_image_width' => 1000 ) as $cf_key => $cf_value ) {
	update_option( $cf_key, $cf_value );
}

// ---------------------------------------------------------------- Attributes.
// Flatsome only registers its swatch attribute types once swatches are switched on, and WooCommerce
// falls back to "select" for unknown types. Enable them for this run before creating attributes.
// On the first wp-admin visit Flatsome writes the defaults of its Advanced panel over the theme mods,
// which switches swatches and the 404 block back off. Let it do that now, before the Comfa settings are applied.
if ( ! get_theme_mod( 'smof_init' ) ) {
	$cf_advanced = get_template_directory() . '/inc/admin/advanced/index.php';
	if ( ! function_exists( 'of_save_options' ) && file_exists( $cf_advanced ) ) {
		require_once $cf_advanced;
	}
	if ( function_exists( 'of_options' ) && function_exists( 'of_save_options' ) && class_exists( 'Options_Machine' ) ) {
		of_options();
		$cf_machine = new Options_Machine( $GLOBALS['of_options'] );
		of_get_options();
		of_save_options( $cf_machine->Defaults );
		of_save_options( gmdate( 'r' ), 'smof_init' );
	} else {
		WP_CLI::warning( 'Flatsome Advanced options could not be initialised; re-run this script after the first wp-admin visit.' );
	}
}
set_theme_mod( 'swatches', 1 );
add_filter(
	'product_attributes_type_selector',
	function ( $types ) {
		return array_merge( array( 'ux_color' => 'Color', 'ux_image' => 'Image', 'ux_label' => 'Label' ), $types );
	}
);
$cf_tax = array(
	'pack'   => cf_seed_attribute( 'Pack', 'pack', 'ux_label' ),
	'color'  => cf_seed_attribute( 'Color', 'color', 'ux_color' ),
	'size'   => cf_seed_attribute( 'Size', 'size', 'ux_label' ),
	// Garment a design is printed on (T-Shirt, Hoodie, Mug ...), shown as a row of thumbnails.
	'style'  => cf_seed_attribute( 'Product', 'style', 'ux_image' ),
	'fit'    => cf_seed_attribute( 'Fit', 'fit', 'select' ),
	'weight' => cf_seed_attribute( 'Weight', 'weight', 'select' ),
);
delete_transient( 'wc_attribute_taxonomies' );
WC_Cache_Helper::invalidate_cache_group( 'woocommerce-attributes' );
// Flatsome's own per-attribute swatch settings (Products > Attributes > Edit): size and shape of each picker.
foreach ( array( 'style' => array( 'x-large', 'rounded' ), 'color' => array( 'large', 'circle' ), 'size' => array( 'large', 'rounded' ) ) as $cf_key => $cf_swatch ) {
	update_option( 'flatsome_product_attribute-' . wc_attribute_taxonomy_id_by_name( $cf_tax[ $cf_key ] ), array( 'swatch_size' => $cf_swatch[0], 'swatch_shape' => $cf_swatch[1], 'swatch_variation_images' => '' ) );
}

$cf_order = 0;
foreach ( $cf_catalog['colors'] as $cf_slug => $cf_color ) {
	$cf_id = cf_seed_term( $cf_tax['color'], $cf_color[0], $cf_slug );
	update_term_meta( $cf_id, 'ux_color', $cf_color[1] );
	update_term_meta( $cf_id, 'order', $cf_order++ );
}
$cf_order = 0;
foreach ( $cf_catalog['pack_sets'] as $cf_set ) {
	foreach ( $cf_set as $cf_pack ) {
		$cf_id = cf_seed_term( $cf_tax['pack'], $cf_pack[0] );
		update_term_meta( $cf_id, 'cf_pack_count', (int) $cf_pack[1] );
		update_term_meta( $cf_id, 'order', (int) $cf_pack[1] );
	}
}
foreach ( $cf_catalog['size_sets'] as $cf_set ) {
	foreach ( $cf_set as $cf_size ) {
		$cf_id = cf_seed_term( $cf_tax['size'], $cf_size[0], '', array( 'description' => '' ) );
		update_term_meta( $cf_id, 'order', $cf_order++ );
	}
}
cf_seed_term( $cf_tax['fit'], 'Unisex' );
$cf_order = 0;
foreach ( $cf_catalog['styles'] as $cf_slug => $cf_style ) {
	$cf_id = cf_seed_term( $cf_tax['style'], $cf_style['name'], $cf_slug );
	update_term_meta( $cf_id, 'ux_image', cf_seed_asset( 'style-' . $cf_slug . '.webp' ) );
	update_term_meta( $cf_id, 'order', $cf_order++ );
	foreach ( $cf_style['sizes'] as $cf_size ) {
		cf_seed_term( $cf_tax['size'], $cf_size );
	}
}
// One running order for every size, so XS sorts before S and 2XL after XL.
foreach ( $cf_catalog['size_order'] as $cf_order => $cf_size ) {
	$cf_term = get_term_by( 'name', $cf_size, $cf_tax['size'] );
	if ( $cf_term ) {
		update_term_meta( $cf_term->term_id, 'order', $cf_order );
	}
}

// ---------------------------------------------------------------- Categories and tags.
$cf_cats = array();
foreach ( $cf_catalog['categories'] as $cf_slug => $cf_cat ) {
	$cf_cats[ $cf_slug ] = cf_seed_term( 'product_cat', $cf_cat['name'], $cf_slug, array( 'description' => $cf_cat['blurb'] ) );
	update_term_meta( $cf_cats[ $cf_slug ], 'thumbnail_id', cf_seed_asset( $cf_cat['image'] ) );
	foreach ( $cf_cat['children'] as $cf_child_slug => $cf_child ) {
		$cf_cats[ $cf_child_slug ] = cf_seed_term( 'product_cat', $cf_child[0], $cf_child_slug, array( 'parent' => $cf_cats[ $cf_slug ], 'description' => $cf_child[1] ) );
		update_term_meta( $cf_cats[ $cf_child_slug ], 'thumbnail_id', cf_seed_asset( 'sub-' . $cf_child_slug . '.webp' ) );
	}
}
$cf_styles = array( 'casual' => 'Casual', 'sport' => 'Sport', 'graphic' => 'Graphic', 'outdoor' => 'Outdoor' );
foreach ( $cf_styles as $cf_slug => $cf_name ) {
	cf_seed_term( 'product_tag', $cf_name, $cf_slug );
}

// ---------------------------------------------------------------- Products.
$cf_reviews = array(
	array( 'Maya R.', 5, 'Softest thing I own', 'Washed it a dozen times and it still looks new. Ordering more colours.' ),
	array( 'Daniel K.', 5, 'Fits exactly as described', 'True to size and the fabric has a really nice weight to it.' ),
	array( 'Priya S.', 4, 'Great quality', 'Lovely colour and very comfortable. Shipping took a day longer than expected.' ),
	array( 'Tom H.', 5, 'Bought the pack, glad I did', 'Good value in the pack and I like that every one bought means one given.' ),
);
$cf_ids = array( 'all' => array(), 'featured' => array() );
foreach ( $cf_catalog['products'] as $cf_index => $cf_item ) {
	$cf_id      = wc_get_product_id_by_sku( 'CF-' . strtoupper( $cf_item['slug'] ) );
	$cf_product = $cf_id ? wc_get_product( $cf_id ) : new WC_Product_Variable();
	if ( ! $cf_product instanceof WC_Product_Variable ) {
		WP_CLI::error( 'SKU CF-' . strtoupper( $cf_item['slug'] ) . ' belongs to a non-variable product.' );
	}
	$cf_packs = $cf_catalog['pack_sets'][ $cf_item['packs'] ];
	$cf_sizes = wp_list_pluck( $cf_catalog['size_sets'][ $cf_item['sizes'] ], 0 );
	cf_seed_term( $cf_tax['weight'], $cf_item['weight'] );

	$cf_attributes = array();
	$cf_defs       = array(
		array( 'pack', wp_list_pluck( $cf_packs, 0 ), true, true ),
		array( 'color', array_map( function ( $slug ) use ( $cf_catalog ) { return $cf_catalog['colors'][ $slug ][0]; }, $cf_item['colors'] ), true, true ),
		array( 'size', $cf_sizes, true, true ),
		array( 'fit', array( 'Unisex' ), false, false ),
		array( 'weight', array( $cf_item['weight'] ), false, true ),
	);
	foreach ( $cf_defs as $cf_position => $cf_def ) {
		$cf_attribute = new WC_Product_Attribute();
		$cf_attribute->set_id( wc_attribute_taxonomy_id_by_name( $cf_tax[ $cf_def[0] ] ) );
		$cf_attribute->set_name( $cf_tax[ $cf_def[0] ] );
		$cf_attribute->set_options( array_map( function ( $name ) use ( $cf_tax, $cf_def ) { return (int) get_term_by( 'name', $name, $cf_tax[ $cf_def[0] ] )->term_id; }, $cf_def[1] ) );
		$cf_attribute->set_position( $cf_position );
		$cf_attribute->set_visible( $cf_def[3] );
		$cf_attribute->set_variation( $cf_def[2] );
		$cf_attributes[] = $cf_attribute;
	}
	$cf_gallery = array( cf_seed_asset( $cf_item['slug'] . '-detail.webp' ), cf_seed_asset( 'tees' === str_replace( 't-shirts', 'tees', $cf_item['cat'] ) ? 'pdp-wear.webp' : $cf_catalog['categories'][ $cf_item['cat'] ]['image'] ), cf_seed_asset( 'fabric.webp' ) );
	$cf_product->set_name( $cf_item['name'] );
	$cf_product->set_slug( $cf_item['slug'] );
	$cf_product->set_sku( 'CF-' . strtoupper( $cf_item['slug'] ) );
	$cf_product->set_status( 'publish' );
	$cf_product->set_catalog_visibility( 'visible' );
	$cf_product->set_featured( ! empty( $cf_item['featured'] ) );
	$cf_product->set_short_description( $cf_item['short'] );
	$cf_product->set_description( '<ul><li>Combed ringspun cotton, pre-shrunk</li><li>Machine wash cold with like colours, tumble dry low</li><li>Made in small batches in certified workshops</li></ul>' );
	$cf_product->set_attributes( $cf_attributes );
	$cf_product->set_default_attributes( array( $cf_tax['pack'] => sanitize_title( $cf_item['default_pack'] ), $cf_tax['color'] => $cf_item['colors'][0] ) );
	$cf_product->set_category_ids( array_values( array_filter( array( $cf_cats[ $cf_item['cat'] ], $cf_item['sub'] ? $cf_cats[ $cf_item['sub'] ] : 0 ) ) ) );
	$cf_product->set_tag_ids( array( (int) get_term_by( 'slug', $cf_item['style'], 'product_tag' )->term_id ) );
	$cf_product->set_image_id( cf_seed_asset( $cf_item['slug'] . '-' . $cf_item['colors'][0] . '.webp' ) );
	$cf_product->set_gallery_image_ids( array_values( array_filter( $cf_gallery ) ) );
	$cf_product->set_menu_order( $cf_index );
	$cf_product->set_reviews_allowed( true );
	$cf_product->update_meta_data( '_cf_badge', $cf_item['badge'] );
	$cf_product->update_meta_data( '_cf_highlight', $cf_item['highlight'] );
	$cf_notes = array();
	foreach ( $cf_catalog['size_sets'][ $cf_item['sizes'] ] as $cf_size ) {
		$cf_notes[ sanitize_title( $cf_size[0] ) ] = $cf_size[1];
	}
	$cf_product->update_meta_data( '_cf_size_notes', $cf_notes );
	$cf_product->update_meta_data( '_cf_seed', 1 );
	$cf_id = $cf_product->save();

	$cf_existing = array();
	foreach ( $cf_product->get_children() as $cf_child_id ) {
		$cf_child = wc_get_product( $cf_child_id );
		if ( $cf_child ) {
			$cf_existing[ $cf_child->get_sku() ] = $cf_child;
		}
	}
	foreach ( $cf_packs as $cf_pack ) {
		foreach ( $cf_item['colors'] as $cf_color_index => $cf_color ) {
			$cf_sku       = 'CF-' . strtoupper( $cf_item['slug'] . '-' . sanitize_title( $cf_pack[0] ) . '-' . $cf_color );
			$cf_variation = isset( $cf_existing[ $cf_sku ] ) ? $cf_existing[ $cf_sku ] : new WC_Product_Variation();
			$cf_regular   = $cf_item['price'] * $cf_pack[1];
			$cf_variation->set_parent_id( $cf_id );
			$cf_variation->set_sku( $cf_sku );
			$cf_variation->set_attributes( array( $cf_tax['pack'] => sanitize_title( $cf_pack[0] ), $cf_tax['color'] => $cf_color, $cf_tax['size'] => '' ) );
			$cf_variation->set_regular_price( wc_format_decimal( $cf_regular, 2 ) );
			$cf_variation->set_sale_price( $cf_pack[2] ? wc_format_decimal( $cf_regular * ( 100 - $cf_pack[2] ) / 100, 2 ) : '' );
			$cf_variation->set_image_id( cf_seed_asset( $cf_item['slug'] . '-' . $cf_color . '.webp' ) );
			$cf_variation->set_manage_stock( false );
			$cf_variation->set_stock_status( 'instock' );
			$cf_variation->set_menu_order( $cf_pack[1] * 100 + $cf_color_index );
			$cf_variation->save();
			unset( $cf_existing[ $cf_sku ] );
		}
	}
	WC_Product_Variable::sync( $cf_id );

	if ( ! get_comments( array( 'post_id' => $cf_id, 'count' => true, 'meta_key' => '_cf_seed', 'meta_value' => 1 ) ) ) {
		foreach ( $cf_reviews as $cf_review_index => $cf_review ) {
			if ( ( $cf_index + $cf_review_index ) % 4 === 3 ) {
				continue;
			}
			$cf_comment = wp_insert_comment(
				array(
					'comment_post_ID'      => $cf_id,
					'comment_author'       => $cf_review[0],
					'comment_author_email' => sanitize_title( $cf_review[0] ) . '@example.com',
					'comment_content'      => '<strong>' . $cf_review[2] . '</strong> ' . $cf_review[3],
					'comment_type'         => 'review',
					'comment_approved'     => 1,
					'comment_date'         => gmdate( 'Y-m-d H:i:s', time() - DAY_IN_SECONDS * ( 3 + $cf_review_index * 9 + $cf_index ) ),
				)
			);
			update_comment_meta( $cf_comment, 'rating', $cf_review[1] );
			update_comment_meta( $cf_comment, 'verified', 1 );
			update_comment_meta( $cf_comment, '_cf_seed', 1 );
		}
		WC_Comments::clear_transients( $cf_id );
	}
	$cf_ids['all'][]                 = $cf_id;
	$cf_ids[ $cf_item['cat'] ][]     = $cf_id;
	if ( ! empty( $cf_item['featured'] ) ) {
		$cf_ids['featured'][] = $cf_id;
	}
}
$cf_ids['tees'] = array_slice( $cf_ids['t-shirts'], 0, 4 );

// Print-to-order designs: one product per design, sold as Product (style) x Color x Size.
// A variation exists only for the colours and sizes its style comes in, priced at the style price plus the size surcharge.
foreach ( $cf_catalog['designs'] as $cf_index => $cf_item ) {
	$cf_id      = wc_get_product_id_by_sku( 'CF-' . strtoupper( $cf_item['slug'] ) );
	$cf_product = $cf_id ? wc_get_product( $cf_id ) : new WC_Product_Variable();
	if ( ! $cf_product instanceof WC_Product_Variable ) {
		WP_CLI::error( 'SKU CF-' . strtoupper( $cf_item['slug'] ) . ' belongs to a non-variable product.' );
	}
	$cf_style_slugs = 'all' === $cf_item['styles'] ? array_keys( $cf_catalog['styles'] ) : $cf_item['styles'];
	$cf_options     = array( 'style' => array(), 'color' => array(), 'size' => array() );
	$cf_rows        = array();
	foreach ( $cf_style_slugs as $cf_style_slug ) {
		$cf_style  = $cf_catalog['styles'][ $cf_style_slug ];
		$cf_colors = isset( $cf_item['colors'] ) ? array_values( array_intersect( $cf_style['colors'], $cf_item['colors'] ) ) : $cf_style['colors'];
		$cf_options['style'][] = $cf_style_slug;
		foreach ( $cf_colors as $cf_color ) {
			$cf_options['color'][] = $cf_color;
			foreach ( $cf_style['sizes'] as $cf_size ) {
				$cf_options['size'][] = sanitize_title( $cf_size );
				$cf_extra             = isset( $cf_catalog['size_extra'][ $cf_size ] ) ? $cf_catalog['size_extra'][ $cf_size ] : 0;
				$cf_rows[]            = array( $cf_style_slug, $cf_color, sanitize_title( $cf_size ), $cf_style['price'] + $cf_extra );
			}
		}
	}
	$cf_attributes = array();
	foreach ( array( 'style', 'color', 'size' ) as $cf_position => $cf_key ) {
		$cf_attribute = new WC_Product_Attribute();
		$cf_attribute->set_id( wc_attribute_taxonomy_id_by_name( $cf_tax[ $cf_key ] ) );
		$cf_attribute->set_name( $cf_tax[ $cf_key ] );
		$cf_attribute->set_options( array_map( function ( $slug ) use ( $cf_tax, $cf_key ) { return (int) get_term_by( 'slug', $slug, $cf_tax[ $cf_key ] )->term_id; }, array_values( array_unique( $cf_options[ $cf_key ] ) ) ) );
		$cf_attribute->set_position( $cf_position );
		$cf_attribute->set_visible( true );
		$cf_attribute->set_variation( true );
		$cf_attributes[] = $cf_attribute;
	}
	$cf_default = $cf_item['slug'] . '-' . $cf_item['default'][0] . '-' . $cf_item['default'][1] . '.webp';
	$cf_product->set_name( $cf_item['name'] );
	$cf_product->set_slug( $cf_item['slug'] );
	$cf_product->set_sku( 'CF-' . strtoupper( $cf_item['slug'] ) );
	$cf_product->set_status( 'publish' );
	$cf_product->set_catalog_visibility( 'visible' );
	$cf_product->set_featured( ! empty( $cf_item['featured'] ) );
	$cf_product->set_short_description( $cf_item['short'] );
	$cf_product->set_description( '<ul><li>Printed to order: allow 2–4 business days before it ships</li><li>Pick a product first; colours and sizes follow what that product comes in</li><li>Sizes 2XL and up carry a small surcharge, shown in the price</li><li>Machine wash cold inside out, tumble dry low</li></ul>' );
	$cf_product->set_attributes( $cf_attributes );
	// A complete default (product, colour and size) shows a real price and photo as soon as the page opens.
	$cf_product->set_default_attributes( array( $cf_tax['style'] => $cf_item['default'][0], $cf_tax['color'] => $cf_item['default'][1], $cf_tax['size'] => sanitize_title( $cf_item['default'][2] ) ) );
	$cf_product->set_category_ids( array_map( function ( $slug ) use ( $cf_cats ) { return $cf_cats[ $slug ]; }, $cf_item['cats'] ) );
	$cf_product->set_tag_ids( array( (int) get_term_by( 'slug', $cf_item['tag'], 'product_tag' )->term_id ) );
	$cf_product->set_image_id( cf_seed_asset( $cf_default ) );
	$cf_product->set_gallery_image_ids( array_values( array_filter( array( cf_seed_asset( $cf_item['slug'] . '-art.webp' ), cf_seed_asset( 'fabric.webp' ) ) ) ) );
	$cf_product->set_menu_order( count( $cf_catalog['products'] ) + $cf_index );
	$cf_product->set_reviews_allowed( true );
	$cf_product->update_meta_data( '_cf_badge', $cf_item['badge'] );
	$cf_product->update_meta_data( '_cf_highlight', $cf_item['highlight'] );
	$cf_product->update_meta_data( '_cf_seed', 1 );
	$cf_id = $cf_product->save();

	// Look existing variations up by SKU without loading several hundred product objects.
	$cf_existing = array();
	foreach ( $wpdb->get_results( $wpdb->prepare( "SELECT p.ID, m.meta_value AS sku FROM {$wpdb->posts} p JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key = '_sku' WHERE p.post_parent = %d AND p.post_type = 'product_variation'", $cf_id ) ) as $cf_row ) {
		$cf_existing[ $cf_row->sku ] = (int) $cf_row->ID;
	}
	$cf_wanted = array();
	foreach ( $cf_rows as $cf_order => $cf_row ) {
		$cf_sku       = 'CF-' . strtoupper( $cf_item['slug'] . '-' . $cf_row[0] . '-' . $cf_row[1] . '-' . $cf_row[2] );
		$cf_wanted[ $cf_sku ] = true;
		$cf_variation         = isset( $cf_existing[ $cf_sku ] ) ? wc_get_product( $cf_existing[ $cf_sku ] ) : new WC_Product_Variation();
		$cf_variation->set_parent_id( $cf_id );
		$cf_variation->set_sku( $cf_sku );
		$cf_variation->set_attributes( array( $cf_tax['style'] => $cf_row[0], $cf_tax['color'] => $cf_row[1], $cf_tax['size'] => $cf_row[2] ) );
		$cf_variation->set_regular_price( wc_format_decimal( $cf_row[3], 2 ) );
		$cf_default_row = array( $cf_item['default'][0], $cf_item['default'][1], sanitize_title( $cf_item['default'][2] ) );
		$cf_variation->set_sale_price( isset( $cf_item['default_sale_price'] ) && array_slice( $cf_row, 0, 3 ) === $cf_default_row ? wc_format_decimal( $cf_item['default_sale_price'], 2 ) : '' );
		$cf_variation->set_image_id( cf_seed_asset( $cf_item['slug'] . '-' . $cf_row[0] . '-' . $cf_row[1] . '.webp' ) );
		$cf_variation->set_manage_stock( false );
		$cf_variation->set_stock_status( 'instock' );
		$cf_variation->set_menu_order( $cf_order );
		// Back in the catalog: re-enable what this script retired, not what was disabled by hand.
		if ( $cf_variation->get_meta( '_cf_retired' ) ) {
			$cf_variation->set_status( 'publish' );
			$cf_variation->delete_meta_data( '_cf_retired' );
		}
		$cf_variation->update_meta_data( '_cf_seed', 1 );
		$cf_variation->save();
	}
	// Combinations dropped from the catalog stop being sold: the variations this script created are disabled, not deleted,
	// so past orders keep their SKU and photo. Variations added by hand are left alone.
	foreach ( array_diff_key( $cf_existing, $cf_wanted ) as $cf_stale ) {
		if ( get_post_meta( $cf_stale, '_cf_seed', true ) ) {
			cf_seed_retire_variation( wc_get_product( $cf_stale ) );
		}
	}
	WC_Product_Variable::sync( $cf_id );
	wc_delete_product_transients( $cf_id );
	WP_CLI::log( sprintf( '%s: %d variations', $cf_item['name'], count( $cf_rows ) ) );

	if ( ! get_comments( array( 'post_id' => $cf_id, 'count' => true, 'meta_key' => '_cf_seed', 'meta_value' => 1 ) ) ) {
		foreach ( array_slice( $cf_reviews, 0, 3 ) as $cf_review_index => $cf_review ) {
			$cf_comment = wp_insert_comment(
				array(
					'comment_post_ID'      => $cf_id,
					'comment_author'       => $cf_review[0],
					'comment_author_email' => sanitize_title( $cf_review[0] ) . '@example.com',
					'comment_content'      => '<strong>' . $cf_review[2] . '</strong> ' . $cf_review[3],
					'comment_type'         => 'review',
					'comment_approved'     => 1,
					'comment_date'         => gmdate( 'Y-m-d H:i:s', time() - DAY_IN_SECONDS * ( 4 + $cf_review_index * 8 + $cf_index ) ),
				)
			);
			update_comment_meta( $cf_comment, 'rating', $cf_review[1] );
			update_comment_meta( $cf_comment, 'verified', 1 );
			update_comment_meta( $cf_comment, '_cf_seed', 1 );
		}
		WC_Comments::clear_transients( $cf_id );
	}
	$cf_ids['all'][] = $cf_id;
}
$cf_ids['caps'] = array_slice( $cf_ids['caps'], 0, 4 );

// Cross-sells for the bag page ("Goes well with"): three other products per product.
$cf_total = count( $cf_ids['all'] );
foreach ( $cf_ids['all'] as $cf_index => $cf_id ) {
	$cf_cross = array();
	foreach ( array( 3, 7, 11 ) as $cf_step ) {
		$cf_cross[] = $cf_ids['all'][ ( $cf_index + $cf_step ) % $cf_total ];
	}
	$cf_product = wc_get_product( $cf_id );
	// Seeded once: cross-sells the merchant set or cleared under Linked Products are kept on a re-run.
	if ( $cf_product->get_meta( '_cf_cross_sells_seeded' ) ) {
		continue;
	}
	if ( ! $cf_product->get_cross_sell_ids() ) {
		$cf_product->set_cross_sell_ids( array_values( array_diff( array_unique( $cf_cross ), array( $cf_id ) ) ) );
	}
	$cf_product->update_meta_data( '_cf_cross_sells_seeded', 1 );
	$cf_product->save();
}
wc_delete_product_transients();
if ( function_exists( 'swatches' ) ) {
	swatches()->cache_clear();
}

// ---------------------------------------------------------------- UX Blocks and pages.
$cf_ux      = CF_SEED_DIR . 'ux-builder/';
$cf_context = array( 'ids' => $cf_ids, 'blocks' => array() );
$cf_blocks  = array( 'footer' => 'Footer', 'mega-tees' => 'Mega Menu: T-Shirts', 'mega-caps' => 'Mega Menu: Caps', 'pdp-story' => 'Product Story', 'page-404' => '404 Page', 'bag-empty' => 'Empty Bag', 'pdp-studio' => 'Studio Product Layout' );
foreach ( $cf_blocks as $cf_slug => $cf_title ) {
	$cf_context['blocks'][ $cf_slug ] = cf_seed_post( 'blocks', $cf_slug, $cf_title, cf_seed_render( (string) file_get_contents( $cf_ux . 'blocks/' . $cf_slug . '.txt' ), $cf_context ) );
}
$cf_context['blocks']['studio-size-guide'] = cf_seed_studio_size_guide( $cf_ux );
$cf_studio_product = wc_get_product_id_by_sku( 'CF-SUNRISE-TRAIL' );
$cf_studio_block   = $cf_context['blocks']['pdp-studio'];
if ( $cf_studio_product && 'publish' === get_post_status( $cf_studio_block ) && ! get_post_meta( $cf_studio_product, '_cf_studio_layout_seeded', true ) ) {
	$cf_layout_options = get_post_meta( $cf_studio_product, 'wc_productdata_options', true );
	$cf_layout_options = is_array( $cf_layout_options ) ? $cf_layout_options : array();
	if ( ! isset( $cf_layout_options[0]['_product_block'] ) ) {
		$cf_layout_options[0]['_product_block'] = $cf_studio_block;
		update_post_meta( $cf_studio_product, 'wc_productdata_options', $cf_layout_options );
	}
	update_post_meta( $cf_studio_product, '_cf_studio_layout_seeded', 1 );
}
$cf_pages = array( 'home' => 'Home', 'mission' => 'Our Mission', 'help' => 'Help & FAQ', 'shipping-returns' => 'Shipping & Returns', 'size-guide' => 'Size Guide', 'contact' => 'Contact', 'privacy-policy' => 'Privacy Policy', 'terms-of-service' => 'Terms of Service', 'return-refund-policy' => 'Return & Refund Policy', 'dmca' => 'DMCA', 'ip-claim' => 'Intellectual Property Claim Form' );
$cf_page_ids = array();
// WordPress installs a draft "Privacy Policy" on the slug the Comfa page uses. A draft is moved aside, still a draft; a published policy is kept.
$cf_policy = get_page_by_path( 'privacy-policy', OBJECT, 'page' );
if ( $cf_policy && 'draft' === $cf_policy->post_status && ! get_post_meta( $cf_policy->ID, '_cf_seed_hash', true ) ) {
	wp_update_post( array( 'ID' => $cf_policy->ID, 'post_name' => 'privacy-policy-draft' ) );
	WP_CLI::log( 'Moved the draft Privacy Policy page to privacy-policy-draft.' );
}
foreach ( $cf_pages as $cf_slug => $cf_title ) {
	$cf_file = 'home' === $cf_slug ? $cf_ux . 'home.txt' : $cf_ux . 'pages/' . $cf_slug . '.txt';
	$cf_page_ids[ $cf_slug ] = cf_seed_post( 'page', $cf_slug, $cf_title, cf_seed_render( (string) file_get_contents( $cf_file ), $cf_context ), array( 'template' => 'home' === $cf_slug ? 'page-blank.php' : 'page-blank.php' ) );
}
update_option( 'show_on_front', 'page' );
// Checkout and the footer link to the Settings > Privacy page; a published one the merchant chose is kept.
if ( 'publish' === get_post_status( $cf_page_ids['privacy-policy'] ) && 'publish' !== get_post_status( (int) get_option( 'wp_page_for_privacy_policy' ) ) ) {
	update_option( 'wp_page_for_privacy_policy', $cf_page_ids['privacy-policy'] );
}
$cf_terms_page_id = (int) get_option( 'woocommerce_terms_page_id' );
$cf_has_terms_page = $cf_terms_page_id > 0 && 'page' === get_post_type( $cf_terms_page_id ) && 'publish' === get_post_status( $cf_terms_page_id );
if ( ! $cf_has_terms_page && 'publish' === get_post_status( $cf_page_ids['terms-of-service'] ) ) {
	update_option( 'woocommerce_terms_page_id', $cf_page_ids['terms-of-service'] );
}
update_option( 'page_on_front', $cf_page_ids['home'] );
cf_seed_home_demo( $cf_page_ids['home'], $cf_ux );

// Classic cart and checkout so Flatsome's cart/checkout styling and hooks apply.
foreach ( array( 'cart' => '[woocommerce_cart]', 'checkout' => '[woocommerce_checkout]' ) as $cf_slug => $cf_shortcode ) {
	$cf_page_id = wc_get_page_id( $cf_slug );
	$cf_page    = $cf_page_id > 0 ? get_post( $cf_page_id ) : null;
	if ( $cf_page && false !== strpos( $cf_page->post_content, 'wp:woocommerce/' . $cf_slug ) ) {
		update_post_meta( $cf_page_id, '_cf_original_content', wp_slash( $cf_page->post_content ) );
		wp_update_post( array( 'ID' => $cf_page_id, 'post_content' => $cf_shortcode ) );
	}
}

// ---------------------------------------------------------------- Menus.
$cf_menu = wp_get_nav_menu_object( 'Comfa Main' );
$cf_menu_id = $cf_menu ? (int) $cf_menu->term_id : (int) wp_create_nav_menu( 'Comfa Main' );
if ( ! wp_get_nav_menu_items( $cf_menu_id ) ) {
	$cf_links = array(
		array( 'New In', home_url( '/shop/?orderby=date' ), '' ),
		array( 'T-Shirts', get_term_link( $cf_cats['t-shirts'], 'product_cat' ), 'mega-tees' ),
		array( 'Caps', get_term_link( $cf_cats['caps'], 'product_cat' ), 'mega-caps' ),
		array( 'Hoodies', get_term_link( $cf_cats['hoodies'], 'product_cat' ), '' ),
		array( 'Socks', get_term_link( $cf_cats['socks'], 'product_cat' ), '' ),
		array( 'Mission', get_permalink( $cf_page_ids['mission'] ), '' ),
		array( 'Help', get_permalink( $cf_page_ids['help'] ), '' ),
	);
	foreach ( $cf_links as $cf_position => $cf_link ) {
		$cf_item_id = wp_update_nav_menu_item( $cf_menu_id, 0, array( 'menu-item-title' => $cf_link[0], 'menu-item-url' => $cf_link[1], 'menu-item-status' => 'publish', 'menu-item-type' => 'custom', 'menu-item-position' => $cf_position + 1 ) );
		if ( $cf_link[2] && ! is_wp_error( $cf_item_id ) ) {
			update_post_meta( $cf_item_id, '_menu_item_block', $cf_context['blocks'][ $cf_link[2] ] );
			update_post_meta( $cf_item_id, '_menu_item_design', 'full-width' );
		}
	}
}
$cf_locations = get_theme_mod( 'nav_menu_locations', array() );
$cf_locations['primary']        = $cf_menu_id;
$cf_locations['primary_mobile'] = $cf_menu_id;
set_theme_mod( 'nav_menu_locations', $cf_locations );

// ---------------------------------------------------------------- Flatsome Theme Options.
$cf_mods = array(
	'site_logo'                   => cf_seed_asset( 'logo.png' ),
	'site_logo_sticky'            => cf_seed_asset( 'logo.png' ),
	'color_primary'               => '#003566',
	'color_secondary'             => '#000814',
	'color_success'               => '#3d7a52',
	'color_alert'                 => '#d4240d',
	'color_texts'                 => '#030302',
	'type_headings_color'         => '#030302',
	'color_links'                 => '#030302',
	'color_links_hover'           => '#003566',
	'body_bg'                     => '#fdfcf8',
	'body_layout'                 => 'full-width',
	'site_width'                  => '1330',
	'type_texts'                  => array( 'font-family' => 'Outfit', 'variant' => 'regular' ),
	'type_headings'               => array( 'font-family' => 'Outfit', 'variant' => '700' ),
	'type_nav'                    => array( 'font-family' => 'Outfit', 'variant' => '800' ),
	'type_alt'                    => array( 'font-family' => 'Fraunces', 'variant' => '300' ),
	'type_size'                   => 100,
	'type_size_mobile'            => 100,
	'text_transform_headings'     => 'none',
	'text_transform_buttons'      => 'none',
	'text_transform_navigation'   => 'none',
	'text_transform_section_titles' => 'none',
	'text_transform_widget_titles' => 'none',
	'topbar_show'                 => 1,
	'topbar_bg'                   => '#213858',
	'topbar_color'                => 'dark',
	'header_top_height'           => '52',
	'topbar_elements_left'        => array(),
	'topbar_elements_center'      => array( 'html' ),
	'topbar_elements_right'       => array(),
	'topbar_left'                 => '[cf_promo]',
	'header_elements_left'        => array( 'nav' ),
	'header_elements_right'       => array( 'account', 'search', 'cart' ),
	'header_mobile_elements_left' => array( 'menu-icon', 'search' ),
	'header_mobile_elements_right' => array( 'account', 'cart' ),
	'header_mobile_elements_top'  => array( 'html' ),
	'logo_position'               => 'left',
	'logo_position_mobile'        => 'center',
	'logo_width'                  => 132,
	'header_height'               => '64',
	'header_height_mobile'        => '56',
	'header_bg'                   => '#fdfcf8',
	'header_color'                => 'light',
	'header_sticky'               => 1,
	'header_sticky_show'          => 'always',
	'nav_size'                    => 'medium',
	'nav_spacing'                 => 'xlarge',
	'nav_uppercase'               => 0,
	'type_nav_color'              => '#030302',
	'type_nav_color_hover'        => '#003566',
	'dropdown_style'              => 'simple',
	'dropdown_border_enabled'     => 0,
	'header_search_style'         => 'lightbox',
	'search_icon_style'           => '',
	'header_account_title'        => 1,
	'account_icon_style'          => 'plain',
	'header_account_username'     => 0,
	'account_login_style'         => 'lightbox',
	'header_cart_style'           => 'off-canvas',
	'header_cart_total'           => 0,
	'header_cart_title'           => 0,
	'cart_icon_style'             => 'plain',
	'cart_icon'                   => 'basket',
	'header_cart_sticky_footer'   => 1,
	'mobile_overlay'              => 'left',
	'footer_block'                => $cf_context['blocks']['footer'],
	'footer_1'                    => 0,
	'footer_2'                    => 0,
	'footer_left_text'            => '',
	'footer_right_text'           => '',
	'back_to_top'                 => 0,
	'swatches'                    => 1,
	'swatches_layout'             => 'stacked',
	'swatches_color_selected'     => '#000814',
	'swatches_box_attribute'      => (string) wc_attribute_taxonomy_id_by_name( $cf_tax['color'] ),
	'swatches_box_layout'         => 'limit',
	'swatches_box_limit'          => 6,
	'swatches_box_shape'          => 'circle',
	'swatches_box_size'           => '',
	'swatches_box_select_event'   => 'click',
	'swatches_tooltip'            => 0,
	'disable_quick_view'          => 0,
	'category_sidebar'            => 'left-sidebar',
	'category_row_count'          => 3,
	'category_row_count_tablet'   => 2,
	'category_row_count_mobile'   => 2,
	'products_pr_page'            => 12,
	'grid_style'                  => 'grid1',
	'category_grid_style'         => 'grid',
	'equalize_product_box'        => 0,
	'product_box_category'        => 0,
	'product_box_rating'          => 0,
	'add_to_cart_icon'            => 'disabled',
	'product_hover'               => 'none',
	'category_show_title'         => 0,
	'breadcrumb_home'             => 0,
	'product_layout'              => 'stacked-right',
	'product_image_width'         => '8',
	'product_gallery_grid_layout' => '2',
	'product_next_prev_nav'       => 0,
	'product_header'              => '',
	'product_zoom'                => 0,
	'product_sticky_cart'         => 1,
	'related_products'            => 'slider',
	'related_products_pr_row'     => 4,
	'max_related_products'        => 8,
	'404_block'                   => $cf_context['blocks']['page-404'],
	'cart_auto_refresh'           => 1,
	'cart_sticky_sidebar'         => 1,
	'cart_steps_numbers'          => 1,
	'cart_steps_size'             => 'h4',
	'cart_steps_case'             => 'none',
	'html_cart_sidebar'           => '<ul class="cf-bag-perks"><li><strong>100% Happiness Guarantee.</strong> Not happy? We refund or exchange.</li><li><strong>One bought = one given.</strong> Every item gives one to someone in need.</li><li><strong>Need a hand?</strong> <a href="' . esc_url( home_url( '/help/' ) ) . '">Visit Help &amp; FAQ</a></li></ul>',
	'html_scripts_header'         => '',
	'flatsome_lightbox'           => 1,
	'lazy_load_images'            => 0,
);
foreach ( $cf_mods as $cf_key => $cf_value ) {
	set_theme_mod( $cf_key, $cf_value );
}

// ---------------------------------------------------------------- Shop sidebar filters.
$cf_layered = array();
$cf_number  = 2;
foreach ( array( 'style' => array( 'Product', 'list' ), 'weight' => array( 'Weight', 'list' ), 'size' => array( 'Size', 'list' ), 'color' => array( 'Color', 'list' ), 'pack' => array( 'Pack Size', 'list' ) ) as $cf_slug => $cf_widget ) {
	$cf_layered[ $cf_number++ ] = array( 'title' => $cf_widget[0], 'attribute' => $cf_slug, 'display_type' => $cf_widget[1], 'query_type' => 'or' );
}
$cf_layered['_multiwidget'] = 1;
update_option( 'widget_woocommerce_layered_nav', $cf_layered );
update_option( 'widget_woocommerce_price_filter', array( 2 => array( 'title' => 'Price' ), '_multiwidget' => 1 ) );
$cf_sidebars = get_option( 'sidebars_widgets', array() );
$cf_sidebars['shop-sidebar'] = array( 'woocommerce_layered_nav-2', 'woocommerce_layered_nav-3', 'woocommerce_layered_nav-4', 'woocommerce_layered_nav-5', 'woocommerce_layered_nav-6', 'woocommerce_price_filter-2' );
update_option( 'sidebars_widgets', $cf_sidebars );
cf_seed_wall_art( $cf_catalog['wall_art'] );

// ---------------------------------------------------------------- Shipping, coupon, demo payment.
$cf_zone = null;
foreach ( WC_Shipping_Zones::get_zones() as $cf_existing_zone ) {
	if ( 'Comfa Demo (US)' === $cf_existing_zone['zone_name'] ) {
		$cf_zone = new WC_Shipping_Zone( $cf_existing_zone['id'] );
	}
}
if ( ! $cf_zone ) {
	$cf_zone = new WC_Shipping_Zone();
	$cf_zone->set_zone_name( 'Comfa Demo (US)' );
	$cf_zone->add_location( 'US', 'country' );
	$cf_zone->save();
	$cf_flat = $cf_zone->add_shipping_method( 'flat_rate' );
	$cf_free = $cf_zone->add_shipping_method( 'free_shipping' );
	update_option( 'woocommerce_flat_rate_' . $cf_flat . '_settings', array( 'title' => 'Standard Shipping', 'tax_status' => 'none', 'cost' => '6' ) );
	update_option( 'woocommerce_free_shipping_' . $cf_free . '_settings', array( 'title' => 'Free Shipping', 'requires' => 'min_amount', 'min_amount' => '75', 'ignore_discounts' => 'no' ) );
}
// Free shipping first, so it is preselected once the bag reaches the minimum.
foreach ( $cf_zone->get_shipping_methods() as $cf_method ) {
	$wpdb->update( $wpdb->prefix . 'woocommerce_shipping_zone_methods', array( 'method_order' => 'free_shipping' === $cf_method->id ? 1 : 2 ), array( 'instance_id' => $cf_method->instance_id ) );
}
WC_Cache_Helper::get_transient_version( 'shipping', true );
$cf_coupon_id = wc_get_coupon_id_by_code( 'HELLO10' );
$cf_coupon    = new WC_Coupon( $cf_coupon_id ? $cf_coupon_id : 0 );
$cf_coupon->set_code( 'HELLO10' );
$cf_coupon->set_discount_type( 'percent' );
$cf_coupon->set_amount( 10 );
$cf_coupon->set_usage_limit_per_user( 1 );
$cf_coupon->save();
update_option( 'woocommerce_enable_coupons', 'yes' );
$cf_cod = get_option( 'woocommerce_cod_settings', array() );
update_option( 'woocommerce_cod_settings', array_merge( is_array( $cf_cod ) ? $cf_cod : array(), array( 'enabled' => 'yes', 'title' => 'Cash on delivery (demo)' ) ) );

flush_rewrite_rules();
WP_CLI::success( sprintf( 'Comfa demo seeded: %d products, %d UX Blocks, %d pages.', count( $cf_ids['all'] ) + count( $cf_catalog['wall_art']['designs'] ), count( $cf_context['blocks'] ) + 5, count( $cf_page_ids ) + 1 ) );
