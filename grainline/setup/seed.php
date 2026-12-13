<?php
/**
 * Grainline demo seed. Run with: wp eval-file seed.php
 *
 * Expects catalog.json next to this file, the demo images in
 * wp-content/uploads/grainline-demo/ and the UX Builder exports in
 * wp-content/uploads/grainline-demo/ux-builder/. Safe to re-run: records are
 * matched by slug, and pages or UX Blocks edited after seeding are left alone.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
if ( ! class_exists( 'WooCommerce' ) ) {
	WP_CLI::error( 'WooCommerce must be active before seeding.' );
}
if ( 'grainline-child' !== get_stylesheet() || 'flatsome' !== get_template() ) {
	WP_CLI::error( 'Activate the Grainline child theme (parent: Flatsome) before seeding.' );
}

function gl_seed_appearance_mods() {
	return array(
		'color_primary'           => '#2945B8',
		'color_secondary'         => '#192C7C',
		'color_success'           => '#286E1F',
		'color_alert'             => '#892100',
		'color_texts'             => '#13161D',
		'type_headings_color'     => '#13161D',
		'color_links'             => '#2945B8',
		'color_links_hover'       => '#192C7C',
		'body_bg'                 => '#FFFFFF',
		'type_texts'              => array( 'font-family' => 'Red Hat Text', 'variant' => '400' ),
		'type_headings'           => array( 'font-family' => 'Lora', 'variant' => '500' ),
		'type_nav'                => array( 'font-family' => 'Red Hat Text', 'variant' => '600' ),
		'type_alt'                => array( 'font-family' => 'Lora', 'variant' => '500' ),
		'google_fonts_cdn'        => 0,
		'topbar_bg'               => '#192C7C',
		'header_bg'               => '#FFFFFF',
		'type_nav_color'          => '#13161D',
		'type_nav_color_hover'    => '#2945B8',
		'swatches_color_selected' => '#2945B8',
	);
}

if ( 'appearance-only' === ( $args[0] ?? '' ) ) {
	foreach ( gl_seed_appearance_mods() as $key => $value ) {
		set_theme_mod( $key, $value );
	}
	WP_CLI::success( 'Grainline appearance settings updated.' );
	return;
}

global $wpdb;
$gl_uploads = wp_upload_dir();
define( 'GL_SEED_DIR', trailingslashit( $gl_uploads['basedir'] ) . 'grainline-demo/' );
$gl_catalog = json_decode( (string) file_get_contents( __DIR__ . '/catalog.json' ), true );
if ( ! $gl_catalog ) {
	WP_CLI::error( 'catalog.json is missing or invalid.' );
}

function gl_seed_asset( $filename ) {
	static $cache = array();
	if ( isset( $cache[ $filename ] ) ) {
		return $cache[ $filename ];
	}
	$existing = get_posts( array( 'post_type' => 'attachment', 'post_status' => 'inherit', 'posts_per_page' => 1, 'meta_key' => '_gl_seed_asset', 'meta_value' => $filename, 'fields' => 'ids' ) );
	if ( $existing ) {
		return $cache[ $filename ] = (int) $existing[0];
	}
	$file = GL_SEED_DIR . $filename;
	if ( ! file_exists( $file ) ) {
		WP_CLI::warning( 'Missing demo image: ' . $filename );
		return $cache[ $filename ] = 0;
	}
	require_once ABSPATH . 'wp-admin/includes/image.php';
	$id = wp_insert_attachment(
		array(
			'post_title'     => ucwords( str_replace( '-', ' ', pathinfo( $filename, PATHINFO_FILENAME ) ) ),
			// Prefixed so an image such as mission.webp cannot take the slug of the Mission page.
			'post_name'      => 'grainline-image-' . sanitize_title( pathinfo( $filename, PATHINFO_FILENAME ) ),
			'post_status'    => 'inherit',
			'post_mime_type' => wp_check_filetype( $file )['type'],
		),
		$file
	);
	if ( is_wp_error( $id ) ) {
		return $cache[ $filename ] = 0;
	}
	update_post_meta( $id, '_gl_seed_asset', $filename );
	update_post_meta( $id, '_wp_attachment_image_alt', ucwords( str_replace( '-', ' ', pathinfo( $filename, PATHINFO_FILENAME ) ) ) );
	wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $file ) );
	return $cache[ $filename ] = (int) $id;
}

function gl_seed_attribute( $label, $slug, $type ) {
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

function gl_seed_term( $taxonomy, $name, $slug = '', $args = array() ) {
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
function gl_seed_post( $type, $slug, $title, $content, $extra = array() ) {
	// get_page_by_path() also matches attachments, so look the slug up for this post type only.
	$found    = get_posts( array( 'post_type' => $type, 'name' => $slug, 'post_status' => 'any', 'posts_per_page' => 1 ) );
	$existing = $found ? $found[0] : null;
	if ( $existing ) {
		$seeded = get_post_meta( $existing->ID, '_gl_seed_hash', true );
		if ( ! $seeded && ! empty( $extra['require_seed_hash'] ) ) {
			WP_CLI::log( "Kept untracked $type: $slug" );
			return (int) $existing->ID;
		}
		if ( $seeded && md5( $existing->post_content ) !== $seeded ) {
			WP_CLI::log( "Kept edited $type: $slug" );
			return (int) $existing->ID;
		}
		if ( ! $seeded && '' !== trim( $existing->post_content ) && empty( $extra['force'] ) ) {
			WP_CLI::log( "Kept existing $type: $slug" );
			return (int) $existing->ID;
		}
		if ( ! empty( $extra['require_seed_hash'] ) && $existing->post_content === $content ) {
			WP_CLI::log( "Unchanged $type: $slug" );
			return (int) $existing->ID;
		}
		// Only the body is refreshed; a renamed title, status or template stays as the merchant left it.
		wp_update_post( wp_slash( array( 'ID' => $existing->ID, 'post_content' => $content ) ) );
		$id = (int) $existing->ID;
	} else {
		// Stop before inserting when other content (e.g. a media file) owns the slug; WordPress would publish "slug-2".
		if ( wp_unique_post_slug( $slug, 0, 'publish', $type, 0 ) !== $slug ) {
			WP_CLI::error( "$type $slug: the slug is already used by other content." );
		}
		$id = wp_insert_post( wp_slash( array( 'post_type' => $type, 'post_name' => $slug, 'post_title' => $title, 'post_content' => $content, 'post_status' => 'publish' ) ), true );
		if ( is_wp_error( $id ) ) {
			WP_CLI::error( "$type $slug: " . $id->get_error_message() );
		}
		if ( 'page' === $type ) {
			update_post_meta( $id, '_wp_page_template', isset( $extra['template'] ) ? $extra['template'] : 'page-blank.php' );
		}
	}
	update_post_meta( $id, '_gl_seed_hash', md5( get_post_field( 'post_content', $id ) ) );
	return (int) $id;
}

function gl_seed_marketplace_example( $product, $example, $original_sha256 ) {
	$current = hash( 'sha256', $product->get_description( 'edit' ) );
	$seeded  = $product->get_meta( '_gl_market_description_hash', true, 'edit' );
	if ( $current === ( $seeded ?: $original_sha256 ) ) {
		$paragraph = static function ( $text ) {
			return '<p>' . esc_html( $text ) . '</p>';
		};
		$html = implode( "\n", array_map( $paragraph, $example['paragraphs'] ) )
			. "\n<h3>" . esc_html( $example['advantages_title'] ) . "</h3>\n<ul>";
		foreach ( $example['advantages'] as $advantage ) {
			$html .= '<li>' . esc_html( $advantage ) . '</li>';
		}
		$product->set_description( $html . "</ul>\n" . $paragraph( $example['closing'] ) );
		$product->update_meta_data( '_gl_market_description_hash', hash( 'sha256', $product->get_description( 'edit' ) ) );
	}
	if ( ! $product->meta_exists( '_gl_market_specs' ) ) {
		$product->add_meta_data( '_gl_market_specs', $example['specs'], true );
	}
}

function gl_seed_render( $text, $context ) {
	if ( isset( $context['brand'] ) && 'Grainline' !== $context['brand'] ) {
		$brand = strtr( esc_html( $context['brand'] ), array( '[' => '&#91;', ']' => '&#93;' ) );
		$text  = strtr( $text, array( 'Grainline' => $brand, 'GRAINLINE' => $brand ) );
	}
	if ( ! empty( $context['contact_domain'] ) ) {
		$text = strtr( $text, array( '@grainline.example' => '@' . $context['contact_domain'], '@example.com' => '@' . $context['contact_domain'] ) );
	}
	return preg_replace_callback(
		'/\{\{(img|src|url|block|ids|html):([^}]+)\}\}/',
		function ( $match ) use ( $context ) {
			list( , $kind, $value ) = $match;
			switch ( $kind ) {
				case 'img':
					return (string) gl_seed_asset( $value );
				case 'src':
					return esc_url( (string) wp_get_attachment_url( gl_seed_asset( $value ) ) );
				case 'url':
					if ( isset( $context['urls'][ $value ] ) ) {
						return esc_url( $context['urls'][ $value ] );
					}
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
				case 'html':
					return $context['html'][ $value ] ?? '';
			}
			return '';
		},
		$text
	);
}

if ( '0' === ( $args[0] ?? '1' ) ) {
	require __DIR__ . '/seed-existing.php';
	return;
}

$gl_brand = sanitize_text_field( $args[1] ?? '' );
$gl_brand = '' === $gl_brand ? 'Grainline' : $gl_brand;
$gl_contact_domain = strtolower( trim( $args[2] ?? '' ) );
if ( '' !== $gl_contact_domain && ! is_email( 'hello@' . $gl_contact_domain ) ) {
	WP_CLI::error( 'GRAINLINE_CONTACT_DOMAIN must be a domain name, not a URL or email address.' );
}
if ( 'update-only' === ( $args[0] ?? '1' ) ) {
	require __DIR__ . '/seed-update.php';
	return;
}
delete_option( 'gl_existing_store' );

// ---------------------------------------------------------------- Store basics.
update_option( 'blogname', $gl_brand );
if ( 'Grainline' !== $gl_brand ) {
	update_option( 'woocommerce_email_from_name', $gl_brand );
}
update_option( 'blogdescription', 'Original graphics for what you wear and where you live' );
update_option( 'woocommerce_currency', 'USD' );
update_option( 'woocommerce_default_country', 'US:NY' );
update_option( 'woocommerce_price_num_decimals', 2 );
update_option( 'woocommerce_enable_reviews', 'yes' );
update_option( 'woocommerce_enable_review_rating', 'yes' );
update_option( 'woocommerce_coming_soon', 'no' );
update_option( 'woocommerce_cart_redirect_after_add', 'no' );
update_option( 'woocommerce_enable_ajax_add_to_cart', 'yes' );
foreach ( array( 'woocommerce_thumbnail_cropping' => 'custom', 'woocommerce_thumbnail_cropping_custom_width' => 14, 'woocommerce_thumbnail_cropping_custom_height' => 15, 'woocommerce_thumbnail_image_width' => 600, 'woocommerce_single_image_width' => 1000 ) as $gl_key => $gl_value ) {
	update_option( $gl_key, $gl_value );
}

// ---------------------------------------------------------------- Attributes.
// Flatsome only registers its swatch attribute types once swatches are switched on, and WooCommerce
// falls back to "select" for unknown types. Enable them for this run before creating attributes.
// On the first wp-admin visit Flatsome writes the defaults of its Advanced panel over the theme mods,
// which switches swatches and the 404 block back off. Let it do that now, before the Grainline settings are applied.
if ( ! get_theme_mod( 'smof_init' ) ) {
	$gl_advanced = get_template_directory() . '/inc/admin/advanced/index.php';
	if ( ! function_exists( 'of_save_options' ) && file_exists( $gl_advanced ) ) {
		require_once $gl_advanced;
	}
	if ( function_exists( 'of_options' ) && function_exists( 'of_save_options' ) && class_exists( 'Options_Machine' ) ) {
		of_options();
		$gl_machine = new Options_Machine( $GLOBALS['of_options'] );
		of_get_options();
		of_save_options( $gl_machine->Defaults );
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
$gl_tax = array(
	'color'  => gl_seed_attribute( 'Color', 'color', 'ux_color' ),
	'size'   => gl_seed_attribute( 'Size', 'size', 'ux_label' ),
	// Garment a design is printed on (T-Shirt, Hoodie, Mug ...), shown as a row of thumbnails.
	'style'  => gl_seed_attribute( 'Style', 'style', 'ux_image' ),
);
delete_transient( 'wc_attribute_taxonomies' );
WC_Cache_Helper::invalidate_cache_group( 'woocommerce-attributes' );
// Flatsome's own per-attribute swatch settings (Products > Attributes > Edit): size and shape of each picker.
foreach ( array( 'style' => array( 'x-large', 'rounded' ), 'color' => array( 'large', 'circle' ), 'size' => array( 'large', 'rounded' ) ) as $gl_key => $gl_swatch ) {
	update_option( 'flatsome_product_attribute-' . wc_attribute_taxonomy_id_by_name( $gl_tax[ $gl_key ] ), array( 'swatch_size' => $gl_swatch[0], 'swatch_shape' => $gl_swatch[1], 'swatch_variation_images' => '' ) );
}

$gl_order = 0;
foreach ( $gl_catalog['colors'] as $gl_slug => $gl_color ) {
	$gl_id = gl_seed_term( $gl_tax['color'], $gl_color[0], $gl_slug );
	update_term_meta( $gl_id, 'ux_color', $gl_color[1] );
	update_term_meta( $gl_id, 'order', $gl_order++ );
}
$gl_order = 0;
foreach ( $gl_catalog['styles'] as $gl_slug => $gl_style ) {
	$gl_id = gl_seed_term( $gl_tax['style'], $gl_style['name'], $gl_slug );
	update_term_meta( $gl_id, 'ux_image', gl_seed_asset( 'style-' . $gl_slug . '.webp' ) );
	update_term_meta( $gl_id, 'order', $gl_order++ );
	foreach ( $gl_style['sizes'] as $gl_size ) {
		gl_seed_term( $gl_tax['size'], $gl_size );
	}
}
// One running order for every size, so XS sorts before S and 2XL after XL.
foreach ( $gl_catalog['size_order'] as $gl_order => $gl_size ) {
	$gl_term = get_term_by( 'name', $gl_size, $gl_tax['size'] );
	if ( $gl_term ) {
		update_term_meta( $gl_term->term_id, 'order', $gl_order );
	}
}

// ---------------------------------------------------------------- Categories and tags.
$gl_cats = array();
foreach ( $gl_catalog['categories'] as $gl_slug => $gl_cat ) {
	$gl_cats[ $gl_slug ] = gl_seed_term( 'product_cat', $gl_cat['name'], $gl_slug, array( 'description' => $gl_cat['blurb'] ) );
	update_term_meta( $gl_cats[ $gl_slug ], 'thumbnail_id', gl_seed_asset( $gl_cat['image'] ) );
	foreach ( $gl_cat['children'] as $gl_child_slug => $gl_child ) {
		$gl_cats[ $gl_child_slug ] = gl_seed_term( 'product_cat', $gl_child[0], $gl_child_slug, array( 'parent' => $gl_cats[ $gl_slug ], 'description' => str_replace( 'Grainline', $gl_brand, $gl_child[1] ) ) );
		update_term_meta( $gl_cats[ $gl_child_slug ], 'thumbnail_id', gl_seed_asset( 'sub-' . $gl_child_slug . '.webp' ) );
	}
}
$gl_styles = array( 'casual' => 'Casual', 'sport' => 'Sport', 'graphic' => 'Graphic', 'outdoor' => 'Outdoor' );
foreach ( $gl_styles as $gl_slug => $gl_name ) {
	gl_seed_term( 'product_tag', $gl_name, $gl_slug );
}
$gl_theme_urls = array();
$gl_design_themes = array();
foreach ( $gl_catalog['home_themes'] as $gl_slug => $gl_theme ) {
	$gl_term_id = gl_seed_term( 'product_tag', $gl_theme['name'], $gl_slug );
	$gl_term_url = get_term_link( $gl_term_id, 'product_tag' );
	if ( ! is_wp_error( $gl_term_url ) ) {
		$gl_theme_urls[ '/product-tag/' . $gl_slug . '/' ] = $gl_term_url;
	}
	foreach ( $gl_theme['products'] as $gl_design_slug ) {
		$gl_design_themes[ $gl_design_slug ][] = $gl_term_id;
	}
}

// Print-to-order designs: one product per design, sold as Product (style) x Color x Size.
// A variation exists only for the colours and sizes its style comes in, priced at the style price plus the size surcharge.
$gl_ids = array( 'all' => array(), 'featured' => array() );
foreach ( $gl_catalog['designs'] as $gl_index => $gl_item ) {
	$gl_id      = wc_get_product_id_by_sku( 'GL-' . strtoupper( $gl_item['slug'] ) );
	$gl_product = $gl_id ? wc_get_product( $gl_id ) : new WC_Product_Variable();
	if ( ! $gl_product instanceof WC_Product_Variable ) {
		WP_CLI::error( 'SKU CF-' . strtoupper( $gl_item['slug'] ) . ' belongs to a non-variable product.' );
	}
	$gl_style_slugs = 'all' === $gl_item['styles'] ? array_keys( $gl_catalog['styles'] ) : $gl_item['styles'];
	$gl_options     = array( 'style' => array(), 'color' => array(), 'size' => array() );
	$gl_rows        = array();
	foreach ( $gl_style_slugs as $gl_style_slug ) {
		$gl_style  = $gl_catalog['styles'][ $gl_style_slug ];
		$gl_colors = isset( $gl_item['colors'] ) ? array_values( array_intersect( $gl_style['colors'], $gl_item['colors'] ) ) : $gl_style['colors'];
		$gl_options['style'][] = $gl_style_slug;
		foreach ( $gl_colors as $gl_color ) {
			$gl_options['color'][] = $gl_color;
			foreach ( $gl_style['sizes'] as $gl_size ) {
				if ( isset( $gl_style['size_limits'][ $gl_color ] ) && ! in_array( $gl_size, $gl_style['size_limits'][ $gl_color ], true ) ) {
					continue;
				}
				$gl_options['size'][] = sanitize_title( $gl_size );
				$gl_extra             = $gl_style['size_extra'][ $gl_size ] ?? 0;
				$gl_rows[]            = array( $gl_style_slug, $gl_color, sanitize_title( $gl_size ), $gl_style['price'] + $gl_extra );
			}
		}
	}
	$gl_dimensions = array( 'style', 'color', 'size' );
	if ( array( 'artwork' ) === array_values( array_unique( $gl_options['color'] ) ) ) {
		$gl_dimensions = array( 'style', 'size' );
	}
	$gl_variation_keys = array_intersect_key( $gl_tax, array_flip( $gl_dimensions ) );
	if ( 'tee-layout' === ( $gl_item['layout'] ?? '' ) && 1 === count( $gl_style_slugs ) ) {
		unset( $gl_variation_keys['style'] );
	}
	$gl_attributes = array();
	foreach ( $gl_dimensions as $gl_position => $gl_key ) {
		$gl_attribute = new WC_Product_Attribute();
		$gl_attribute->set_id( wc_attribute_taxonomy_id_by_name( $gl_tax[ $gl_key ] ) );
		$gl_attribute->set_name( $gl_tax[ $gl_key ] );
		$gl_attribute->set_options( array_map( function ( $slug ) use ( $gl_tax, $gl_key ) { return (int) get_term_by( 'slug', $slug, $gl_tax[ $gl_key ] )->term_id; }, array_values( array_unique( $gl_options[ $gl_key ] ) ) ) );
		$gl_attribute->set_position( $gl_position );
		$gl_attribute->set_visible( true );
		$gl_attribute->set_variation( isset( $gl_variation_keys[ $gl_key ] ) );
		$gl_attributes[] = $gl_attribute;
	}
	$gl_default = $gl_item['slug'] . '-' . $gl_item['default'][0] . '-' . $gl_item['default'][1] . '.webp';
	$gl_product->set_name( $gl_item['name'] );
	$gl_product->set_slug( $gl_item['slug'] );
	$gl_product->set_sku( 'GL-' . strtoupper( $gl_item['slug'] ) );
	$gl_product->set_status( 'publish' );
	$gl_product->set_catalog_visibility( 'visible' );
	$gl_product->set_featured( ! empty( $gl_item['featured'] ) );
	$gl_product->set_short_description( $gl_item['short'] );
	$gl_default_description = '<p>' . esc_html( $gl_item['highlight'] ) . '</p>';
	$gl_example = $gl_catalog['marketplace_examples'][ $gl_item['slug'] ] ?? null;
	if ( ! $gl_example || ! $gl_id ) {
		$gl_product->set_description( $gl_default_description );
	}
	if ( $gl_example ) {
		gl_seed_marketplace_example( $gl_product, $gl_example, hash( 'sha256', $gl_default_description ) );
	}
	$gl_product->set_attributes( $gl_attributes );
	// A complete default (product, colour and size) shows a real price and photo as soon as the page opens.
	$gl_product->set_default_attributes( array_intersect_key( array( $gl_tax['style'] => $gl_item['default'][0], $gl_tax['color'] => $gl_item['default'][1], $gl_tax['size'] => sanitize_title( $gl_item['default'][2] ) ), array_flip( $gl_variation_keys ) ) );
	$gl_product->set_category_ids( array_map( function ( $slug ) use ( $gl_cats ) { return $gl_cats[ $slug ]; }, $gl_item['cats'] ) );
	$gl_product->set_tag_ids( array_unique( array_merge(
		$gl_product->get_tag_ids(),
		array( (int) get_term_by( 'slug', $gl_item['tag'], 'product_tag' )->term_id ),
		$gl_design_themes[ $gl_item['slug'] ] ?? array()
	) ) );
	$gl_product->set_image_id( gl_seed_asset( $gl_default ) );
	$gl_product->set_gallery_image_ids( array_values( array_filter( array( gl_seed_asset( $gl_item['slug'] . '-art.webp' ) ) ) ) );
	$gl_product->set_menu_order( $gl_index );
	$gl_product->set_reviews_allowed( true );
	$gl_product->update_meta_data( '_gl_badge', $gl_item['badge'] );
	$gl_product->update_meta_data( '_gl_highlight', $gl_item['highlight'] );
	$gl_product->update_meta_data( '_gl_seed', 1 );
	$gl_id = $gl_product->save();

	// Look existing variations up by SKU without loading several hundred product objects.
	$gl_existing = array();
	foreach ( $wpdb->get_results( $wpdb->prepare( "SELECT p.ID, m.meta_value AS sku FROM {$wpdb->posts} p JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key = '_sku' WHERE p.post_parent = %d AND p.post_type = 'product_variation'", $gl_id ) ) as $gl_row ) {
		$gl_existing[ $gl_row->sku ] = (int) $gl_row->ID;
	}
	$gl_wanted = array();
	foreach ( $gl_rows as $gl_order => $gl_row ) {
		$gl_sku       = 'GL-' . strtoupper( $gl_item['slug'] . '-' . $gl_row[0] . '-' . $gl_row[1] . '-' . $gl_row[2] );
		$gl_wanted[ $gl_sku ] = true;
		$gl_variation         = isset( $gl_existing[ $gl_sku ] ) ? wc_get_product( $gl_existing[ $gl_sku ] ) : new WC_Product_Variation();
		$gl_variation->set_parent_id( $gl_id );
		$gl_variation->set_sku( $gl_sku );
		$gl_variation->set_attributes( array_intersect_key( array( $gl_tax['style'] => $gl_row[0], $gl_tax['color'] => $gl_row[1], $gl_tax['size'] => $gl_row[2] ), array_flip( $gl_variation_keys ) ) );
		$gl_variation->set_regular_price( wc_format_decimal( $gl_row[3], 2 ) );
		$gl_default_row = array( $gl_item['default'][0], $gl_item['default'][1], sanitize_title( $gl_item['default'][2] ) );
		$gl_variation->set_sale_price( isset( $gl_item['default_sale_price'] ) && array_slice( $gl_row, 0, 3 ) === $gl_default_row ? wc_format_decimal( $gl_item['default_sale_price'], 2 ) : '' );
		$gl_variation->set_image_id( gl_seed_asset( $gl_item['slug'] . '-' . $gl_row[0] . '-' . $gl_row[1] . '.webp' ) );
		$gl_variation->set_manage_stock( false );
		$gl_variation->set_stock_status( 'instock' );
		$gl_variation->set_menu_order( $gl_order );
		// Back in the catalog: re-enable what this script retired, not what was disabled by hand.
		if ( $gl_variation->get_meta( '_gl_retired' ) ) {
			$gl_variation->set_status( 'publish' );
			$gl_variation->delete_meta_data( '_gl_retired' );
		}
		$gl_variation->update_meta_data( '_gl_seed', 1 );
		$gl_variation->save();
	}
	// Combinations dropped from the catalog stop being sold: the variations this script created are disabled, not deleted,
	// so past orders keep their SKU and photo. Variations added by hand are left alone.
	foreach ( array_diff_key( $gl_existing, $gl_wanted ) as $gl_stale ) {
		if ( get_post_meta( $gl_stale, '_gl_seed', true ) && 'private' !== get_post_status( $gl_stale ) ) {
			wp_update_post( array( 'ID' => $gl_stale, 'post_status' => 'private' ) );
			update_post_meta( $gl_stale, '_gl_retired', 1 );
		}
	}
	WC_Product_Variable::sync( $gl_id );
	wc_delete_product_transients( $gl_id );
	WP_CLI::log( sprintf( '%s: %d variations', $gl_item['name'], count( $gl_rows ) ) );

	$gl_ids['all'][] = $gl_id;
	if ( ! empty( $gl_item['featured'] ) ) {
		$gl_ids['featured'][] = $gl_id;
	}
}


// Cross-sells for the bag page ("Goes well with"): three other products per product.
$gl_total = count( $gl_ids['all'] );
foreach ( $gl_ids['all'] as $gl_index => $gl_id ) {
	$gl_cross = array();
	foreach ( array( 3, 7, 11 ) as $gl_step ) {
		$gl_cross[] = $gl_ids['all'][ ( $gl_index + $gl_step ) % $gl_total ];
	}
	$gl_product = wc_get_product( $gl_id );
	// Seeded once: cross-sells the merchant set or cleared under Linked Products are kept on a re-run.
	if ( $gl_product->get_meta( '_gl_cross_sells_seeded' ) ) {
		continue;
	}
	if ( ! $gl_product->get_cross_sell_ids() ) {
		$gl_product->set_cross_sell_ids( array_values( array_diff( array_unique( $gl_cross ), array( $gl_id ) ) ) );
	}
	$gl_product->update_meta_data( '_gl_cross_sells_seeded', 1 );
	$gl_product->save();
}
wc_delete_product_transients();
if ( function_exists( 'swatches' ) ) {
	swatches()->cache_clear();
}

// ---------------------------------------------------------------- UX Blocks and pages.
$gl_ux      = GL_SEED_DIR . 'ux-builder/';
$gl_context = array( 'ids' => $gl_ids, 'blocks' => array(), 'urls' => $gl_theme_urls, 'brand' => $gl_brand, 'contact_domain' => $gl_contact_domain );
$gl_blocks  = array( 'footer' => 'Footer', 'mega-apparel' => 'Mega Menu: Apparel', 'mega-wall-art' => 'Mega Menu: Wall Art', 'pdp-story' => 'Product Story', 'pdp-layout' => 'Grainline Product Layout', 'marketplace-layout' => 'Marketplace Product Layout', 'tee-layout' => 'Tee Product Layout', 'page-404' => '404 Page', 'bag-empty' => 'Empty Bag' );
foreach ( $gl_blocks as $gl_slug => $gl_title ) {
	$gl_context['blocks'][ $gl_slug ] = gl_seed_post( 'blocks', $gl_slug, $gl_title, gl_seed_render( (string) file_get_contents( $gl_ux . 'blocks/' . $gl_slug . '.txt' ), $gl_context ) );
}
$gl_hats = get_posts( array(
	'post_type' => 'product',
	'numberposts' => 2,
	'orderby' => 'ID',
	'order' => 'ASC',
	'meta_key' => '_gl_shopify_product_id',
	'tax_query' => array( array( 'taxonomy' => 'product_cat', 'field' => 'slug', 'terms' => 'hats' ) ),
) );
$gl_assignments = array( 'switchback-tee' => 'pdp-layout', 'high-desert-print' => 'pdp-layout', 'market-loop-tote' => 'marketplace-layout' );
foreach ( $gl_catalog['designs'] as $gl_design ) {
	if ( ! empty( $gl_design['layout'] ) ) {
		$gl_assignments[ $gl_design['slug'] ] = $gl_design['layout'];
	}
}
if ( $gl_hats ) {
	$gl_assignments[ $gl_hats[0]->post_name ] = 'marketplace-layout';
}
foreach ( $gl_catalog['marketplace_examples'] as $gl_slug => $gl_example ) {
	if ( empty( $gl_example['shopify_id'] ) ) {
		continue;
	}
	$gl_demo_product = get_page_by_path( $gl_slug, OBJECT, 'product' );
	$gl_hat = $gl_demo_product ? wc_get_product( $gl_demo_product->ID ) : false;
	if ( $gl_hat && 'thegoodshirts.com' === $gl_hat->get_meta( '_gl_shopify_host' ) && $gl_example['shopify_id'] === (string) $gl_hat->get_meta( '_gl_shopify_product_id' ) ) {
		gl_seed_marketplace_example( $gl_hat, $gl_example, $gl_example['original_sha256'] );
		$gl_hat->save();
	}
}
foreach ( $gl_assignments as $gl_slug => $gl_layout_slug ) {
	$gl_demo_product = get_page_by_path( $gl_slug, OBJECT, 'product' );
	if ( $gl_demo_product && ! metadata_exists( 'post', $gl_demo_product->ID, '_gl_pdp_layout_seeded' ) ) {
		$gl_fields = get_post_meta( $gl_demo_product->ID, 'wc_productdata_options', true );
		$gl_fields = is_array( $gl_fields ) ? $gl_fields : array();
		if ( ! array_key_exists( '_product_block', $gl_fields[0] ?? array() ) ) {
			$gl_fields[0]['_product_block'] = $gl_context['blocks'][ $gl_layout_slug ];
			update_post_meta( $gl_demo_product->ID, 'wc_productdata_options', $gl_fields );
		}
		add_post_meta( $gl_demo_product->ID, '_gl_pdp_layout_seeded', 1, true );
	}
}

$gl_review_fixtures = array(
	'switchback-tee' => array( array( 'Jamie L.', 5, 'The print is crisp and the tee feels soft.' ), array( 'Sam P.', 4, 'Good everyday fit; I would size up for a looser look.' ), array( 'Cameron G.', 3, 'The design looks great, but the sleeves felt narrow on me.' ) ),
	'night-shift-hoodie' => array( array( 'Ellis R.', 5, 'Warm without being too heavy.' ), array( 'Ari M.', 4, 'The color is a little darker indoors. I like it.' ), array( 'Drew C.', 5, 'The cuffs and seams feel sturdy.' ) ),
	'market-loop-tote' => array( array( 'Tess B.', 5, 'Room for groceries and a book; the straps sit nicely.' ), array( 'Rowan D.', 4, 'The print looks sharp. I would have liked an inside pocket.' ), array( 'Lee H.', 3, 'Useful size, but the handles were shorter than I expected.' ), array( 'Avery K.', 5, 'It folds flat in my backpack, which is exactly what I wanted.' ) ),
	'open-road-sticker' => array( array( 'Riley K.', 5, 'Clean edges and easy to peel.' ), array( 'Casey N.', 4, 'Looks great on my notebook, though I would pick a larger size next time.' ), array( 'Jules W.', 5, 'The little details in the illustration came through clearly.' ) ),
	'high-desert-print' => array( array( 'Morgan S.', 5, 'The colors suit a room with warm light.' ), array( 'Marin V.', 4, 'The paper feels nice; check your frame size before ordering.' ), array( 'Quinn J.', 2, 'The colors did not suit the wall I had in mind.' ) ),
	'soft-signal-pillow' => array( array( 'Taylor F.', 4, 'The cover adds a nice color accent to the sofa.' ), array( 'Noel A.', 5, 'The stitching looks neat, even around the zipper.' ), array( 'Devon I.', 3, 'Good color, but I prefer a firmer pillow.' ) ),
);
if ( in_array( wp_parse_url( home_url(), PHP_URL_HOST ), array( 'localhost', '127.0.0.1', '[::1]' ), true ) ) {
	$gl_tee_id = wc_get_product_id_by_sku( 'GL-LITTLE-ORBIT-TEE' );
	if ( ! $gl_tee_id ) {
		WP_CLI::error( 'Missing the Little Orbit Kids Tee for demo reviews.' );
	}
	$gl_tee_reviews = array(
		array( 'Casey M.', 5, 'Bright print and a soft feel.', '2026-11-24', 'Soft everyday tee', 'yes', 3 ),
		array( 'Jordan P.', 4, 'The size guide helped us pick the right fit. There is a little room to grow without the tee looking oversized.', '2026-11-20', 'A little room to grow', 'yes', 5 ),
		array( 'Ellis R.', 5, 'The planet print is a big hit in our house.', '2026-11-18', 'A favorite print', 'yes', 2 ),
		array( 'Avery K.', 3, 'Nice design, but the sleeves fit closer than we expected.', '2026-11-12', 'Close-fitting sleeves', 'no', 4 ),
		array( 'Sam D.', 5, 'We picked this as a birthday gift for a space fan. The colors look cheerful in person, and the tee was comfortable enough to wear the rest of the day.', '2026-11-06', 'A hit with our space fan', 'yes', 8 ),
		array( 'Taylor L.', 4, 'The print looks sharp. I would go up a size for a looser fit.', '2026-10-30', 'Sharp print', 'yes', 2 ),
		array( 'Riley B.', 3, 'Good everyday tee; the fabric is lighter than I expected.', '2026-10-23', 'Lighter than expected', 'yes', 1 ),
		array( 'Morgan S.', 5, 'Easy to pair with jeans, and the print still looks bright after a wash.', '2026-10-15', 'Bright after washing', 'yes', 3 ),
		array( 'Drew C.', 2, 'The print looked great in the package, but the fit was shorter than we expected. We compared it with another tee after trying it on and would choose a different size next time.', '2026-10-09', 'Shorter than expected', 'no', 7 ),
		array( 'Blair J.', 1, 'The fit did not work for us even after trying it with a different outfit.', '2026-10-04', 'Not the right fit', 'no', 3 ),
		array( 'Devon H.', 4, 'The tee was comfortable for a full day at the museum.', '2026-09-29', 'Good for all-day wear', 'yes', 2 ),
		array( 'Alex T.', 2, 'We liked the drawing but found the fabric too light for cooler days.', '2026-09-21', 'Too light for cool weather', '', 1 ),
	);
	$gl_seeded_reviews = get_comments( array( 'post_id' => $gl_tee_id, 'type' => 'review', 'status' => 'all', 'meta_key' => '_gl_tee_demo_review' ) );
	$gl_reviews_by_date = array();
	foreach ( $gl_seeded_reviews as $gl_review ) {
		$gl_reviews_by_date[ get_comment_meta( $gl_review->comment_ID, '_gl_tee_demo_review', true ) ] = $gl_review->comment_ID;
	}
	foreach ( $gl_tee_reviews as list( $gl_author, $gl_rating, $gl_body, $gl_date, $gl_title, $gl_recommend, $gl_helpful ) ) {
		$gl_review_meta = array( '_gl_review_title' => $gl_title, '_gl_review_recommend' => $gl_recommend, '_gl_review_helpful' => $gl_helpful );
		if ( isset( $gl_reviews_by_date[ $gl_date ] ) ) {
			foreach ( $gl_review_meta as $gl_key => $gl_value ) {
				add_comment_meta( $gl_reviews_by_date[ $gl_date ], $gl_key, wp_slash( $gl_value ), true );
			}
			continue;
		}
		$gl_datetime = $gl_date . ' 12:00:00';
		if ( ! wp_insert_comment( wp_slash( array(
			'comment_post_ID'  => $gl_tee_id,
			'comment_author'   => $gl_author,
			'comment_content'  => $gl_body,
			'comment_date'     => $gl_datetime,
			'comment_date_gmt' => get_gmt_from_date( $gl_datetime ),
			'comment_type'     => 'review',
			'comment_approved' => 1,
			'comment_meta'     => array( 'rating' => $gl_rating, '_gl_tee_demo_review' => $gl_date ) + $gl_review_meta,
		) ) ) ) {
			WP_CLI::error( 'Could not seed the Tee demo review for ' . $gl_date );
		}
	}
	WC_Comments::clear_transients( $gl_tee_id );
}
$gl_hat_reviews = array(
	array( array( 'Adrian T.', 5, 'The cap adjusts easily and the lettering is tidy.' ), array( 'Reese O.', 4, 'Nice stitching; the crown sits a little high on me.' ), array( 'Parker Z.', 3, 'The brim was stiffer than I expected.' ) ),
	array( array( 'Blair E.', 5, 'The two-tone cap looks even better outdoors.' ), array( 'Hayden U.', 4, 'The adjustable strap was simple to use.' ), array( 'Sage Y.', 5, 'A good fit and a clear design.' ) ),
);
foreach ( $gl_hats as $gl_index => $gl_hat ) {
	$gl_review_fixtures[ $gl_hat->post_name ] = $gl_hat_reviews[ $gl_index ];
}
$gl_samples = array();
foreach ( $gl_review_fixtures as $gl_slug => $gl_reviews ) {
	$gl_review_product = get_page_by_path( $gl_slug, OBJECT, 'product' );
	if ( $gl_review_product ) {
		$gl_samples[ $gl_review_product->ID ] = $gl_reviews;
	}
}
update_option( 'gl_demo_reviews', $gl_samples, false );

$gl_pages = array( 'home' => 'Home', 'our-story' => 'Our Story', 'help' => 'Help & FAQ', 'shipping-returns' => 'Shipping & Returns', 'size-guide' => 'Size Guide', 'contact' => 'Contact', 'privacy-policy' => 'Privacy Policy', 'terms-of-service' => 'Terms of Service', 'return-refund-policy' => 'Return & Refund Policy', 'dmca' => 'DMCA', 'ip-claim' => 'Intellectual Property Claim Form' );
$gl_page_ids = array();
// WordPress installs a draft "Privacy Policy" on the slug the Grainline page uses. A draft is moved aside, still a draft; a published policy is kept.
$gl_policy = get_page_by_path( 'privacy-policy', OBJECT, 'page' );
if ( $gl_policy && 'draft' === $gl_policy->post_status && ! get_post_meta( $gl_policy->ID, '_gl_seed_hash', true ) ) {
	wp_update_post( array( 'ID' => $gl_policy->ID, 'post_name' => 'privacy-policy-draft' ) );
	WP_CLI::log( 'Moved the draft Privacy Policy page to privacy-policy-draft.' );
}
foreach ( $gl_pages as $gl_slug => $gl_title ) {
	$gl_file = 'home' === $gl_slug ? $gl_ux . 'home.txt' : $gl_ux . 'pages/' . $gl_slug . '.txt';
	$gl_page_ids[ $gl_slug ] = gl_seed_post( 'page', $gl_slug, $gl_title, gl_seed_render( (string) file_get_contents( $gl_file ), $gl_context ), array( 'template' => 'home' === $gl_slug ? 'page-blank.php' : 'page-blank.php' ) );
}
update_option( 'show_on_front', 'page' );
// Checkout and the footer link to the Settings > Privacy page; a published one the merchant chose is kept.
if ( 'publish' === get_post_status( $gl_page_ids['privacy-policy'] ) && 'publish' !== get_post_status( (int) get_option( 'wp_page_for_privacy_policy' ) ) ) {
	update_option( 'wp_page_for_privacy_policy', $gl_page_ids['privacy-policy'] );
}
$gl_terms_page_id = (int) get_option( 'woocommerce_terms_page_id' );
$gl_has_terms_page = $gl_terms_page_id > 0 && 'page' === get_post_type( $gl_terms_page_id ) && 'publish' === get_post_status( $gl_terms_page_id );
if ( ! $gl_has_terms_page && 'publish' === get_post_status( $gl_page_ids['terms-of-service'] ) ) {
	update_option( 'woocommerce_terms_page_id', $gl_page_ids['terms-of-service'] );
}
update_option( 'page_on_front', $gl_page_ids['home'] );

// Classic cart and checkout so Flatsome's cart/checkout styling and hooks apply.
foreach ( array( 'cart' => '[woocommerce_cart]', 'checkout' => '[woocommerce_checkout]' ) as $gl_slug => $gl_shortcode ) {
	$gl_page_id = wc_get_page_id( $gl_slug );
	$gl_page    = $gl_page_id > 0 ? get_post( $gl_page_id ) : null;
	if ( $gl_page && false !== strpos( $gl_page->post_content, 'wp:woocommerce/' . $gl_slug ) ) {
		update_post_meta( $gl_page_id, '_gl_original_content', wp_slash( $gl_page->post_content ) );
		wp_update_post( array( 'ID' => $gl_page_id, 'post_content' => $gl_shortcode ) );
	}
}

// ---------------------------------------------------------------- Menus.
$gl_menu = wp_get_nav_menu_object( 'Grainline Main' );
$gl_menu_id = $gl_menu ? (int) $gl_menu->term_id : (int) wp_create_nav_menu( 'Grainline Main' );
if ( ! wp_get_nav_menu_items( $gl_menu_id ) ) {
	$gl_links = array(
		array( 'New In', home_url( '/shop/?orderby=date' ), '' ),
		array( 'Apparel', get_term_link( $gl_cats['apparel'], 'product_cat' ), 'mega-apparel' ),
		array( 'Headwear', get_term_link( $gl_cats['headwear'], 'product_cat' ), '' ),
		array( 'Accessories', get_term_link( $gl_cats['accessories'], 'product_cat' ), '' ),
		array( 'Wall Art', get_term_link( $gl_cats['wall-art'], 'product_cat' ), 'mega-wall-art' ),
		array( 'Home Decor', get_term_link( $gl_cats['home-decor'], 'product_cat' ), '' ),
		array( 'Help', get_permalink( $gl_page_ids['help'] ), '' ),
	);
	foreach ( $gl_links as $gl_position => $gl_link ) {
		$gl_item_id = wp_update_nav_menu_item( $gl_menu_id, 0, array( 'menu-item-title' => $gl_link[0], 'menu-item-url' => $gl_link[1], 'menu-item-status' => 'publish', 'menu-item-type' => 'custom', 'menu-item-position' => $gl_position + 1 ) );
		if ( $gl_link[2] && ! is_wp_error( $gl_item_id ) ) {
			update_post_meta( $gl_item_id, '_menu_item_block', $gl_context['blocks'][ $gl_link[2] ] );
			update_post_meta( $gl_item_id, '_menu_item_design', 'full-width' );
		}
	}
}
$gl_locations = get_theme_mod( 'nav_menu_locations', array() );
$gl_locations['primary']        = $gl_menu_id;
$gl_locations['primary_mobile'] = $gl_menu_id;
set_theme_mod( 'nav_menu_locations', $gl_locations );

// ---------------------------------------------------------------- Flatsome Theme Options.
$gl_logo_overrides = 'Grainline' === $gl_brand ? array() : array(
	'site_logo'        => '',
	'site_logo_sticky' => '',
	'site_logo_dark'   => '',
	'logo_width'      => 220,
);
gl_seed_theme_mods( $gl_context['blocks'], wc_attribute_taxonomy_id_by_name( $gl_tax['color'] ), $gl_logo_overrides );

function gl_seed_theme_mods( $blocks, $color_id, $overrides = array() ) {
	$mods = array(
	'site_logo'                   => gl_seed_asset( 'logo.png' ),
	'site_logo_sticky'            => gl_seed_asset( 'logo.png' ),
	'body_layout'                 => 'full-width',
	'site_width'                  => '1680',
	'type_size'                   => 100,
	'type_size_mobile'            => 100,
	'text_transform_headings'     => 'none',
	'text_transform_buttons'      => 'none',
	'text_transform_navigation'   => 'none',
	'text_transform_section_titles' => 'none',
	'text_transform_widget_titles' => 'none',
	'topbar_show'                 => 1,
	'topbar_color'                => 'dark',
	'header_top_height'           => '30',
	'topbar_elements_left'        => array(),
	'topbar_elements_center'      => array( 'html' ),
	'topbar_elements_right'       => array(),
	'topbar_left'                 => '[gl_promo]',
	'header_elements_left'        => array( 'nav' ),
	'header_elements_right'       => array( 'account', 'search', 'cart' ),
	'header_mobile_elements_left' => array(),
	'header_mobile_elements_right' => array( 'menu-icon', 'search', 'cart' ),
	'header_mobile_elements_top'  => array( 'html' ),
	'logo_position'               => 'center',
	'logo_position_mobile'        => 'left',
	'logo_width'                  => 132,
	'header_height'               => '100',
	'header_height_mobile'        => '70',
	'header_color'                => 'light',
	'header_sticky'               => 1,
	'header_sticky_show'          => 'always',
	'nav_size'                    => 'medium',
	'nav_spacing'                 => 'medium',
	'nav_uppercase'               => 0,
	'dropdown_style'              => 'simple',
	'dropdown_border_enabled'     => 0,
	'header_search_style'         => 'lightbox',
	'search_icon_style'           => '',
	'header_account_title'        => 0,
	'account_icon_style'          => 'plain',
	'header_account_username'     => 0,
	'account_login_style'         => 'lightbox',
	'header_cart_style'           => 'off-canvas',
	'header_cart_total'           => 0,
	'header_cart_title'           => 0,
	'cart_icon_style'             => 'fill',
	'cart_icon'                   => 'basket',
	'header_cart_sticky_footer'   => 1,
	'mobile_overlay'              => 'right',
	'footer_block'                => $blocks['footer'],
	'footer_1'                    => 0,
	'footer_2'                    => 0,
	'footer_left_text'            => '',
	'footer_right_text'           => '',
	'back_to_top'                 => 0,
	'swatches'                    => 1,
	'swatches_layout'             => 'stacked',
	'swatches_box_attribute'      => (string) $color_id,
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
	'product_hover'               => 'fade_in_back',
	'category_show_title'         => 0,
	'breadcrumb_home'             => 1,
	'product_layout'              => 'default',
	'product_image_width'         => '6',
	'product_gallery_grid_layout' => '1',
	'product_next_prev_nav'       => 0,
	'product_header'              => '',
	'product_zoom'                => 0,
	'product_sticky_cart'         => 1,
	'related_products'            => 'slider',
	'related_products_pr_row'     => 4,
	'related_products_pr_row_mobile' => 2,
	'max_related_products'        => 8,
	'404_block'                   => $blocks['page-404'],
	'cart_auto_refresh'           => 1,
	'cart_sticky_sidebar'         => 1,
	'cart_steps_numbers'          => 1,
	'cart_steps_size'             => 'h4',
	'cart_steps_case'             => 'none',
	'html_cart_sidebar'           => '<ul class="gl-bag-perks"><li><strong>Printed to order.</strong> Allow 2–4 business days before dispatch.</li><li><strong>Need a hand?</strong> <a href="' . esc_url( home_url( '/help/' ) ) . '">Visit Help &amp; FAQ</a></li></ul>',
	'html_scripts_header'         => '',
	'flatsome_lightbox'           => 1,
	'lazy_load_images'            => 0,
	);
	foreach ( array_replace( $mods, gl_seed_appearance_mods(), $overrides ) as $key => $value ) {
		set_theme_mod( $key, $value );
	}
}

// ---------------------------------------------------------------- Shop sidebar filters.
$gl_layered = array();
$gl_number  = 2;
foreach ( array( 'style' => array( 'Style', 'list' ), 'size' => array( 'Size', 'list' ), 'color' => array( 'Color', 'list' ) ) as $gl_slug => $gl_widget ) {
	$gl_layered[ $gl_number++ ] = array( 'title' => $gl_widget[0], 'attribute' => $gl_slug, 'display_type' => $gl_widget[1], 'query_type' => 'or' );
}
$gl_layered['_multiwidget'] = 1;
update_option( 'widget_woocommerce_layered_nav', $gl_layered );
update_option( 'widget_woocommerce_price_filter', array( 2 => array( 'title' => 'Price' ), '_multiwidget' => 1 ) );
$gl_sidebars = get_option( 'sidebars_widgets', array() );
$gl_sidebars['shop-sidebar'] = array( 'woocommerce_layered_nav-2', 'woocommerce_layered_nav-3', 'woocommerce_layered_nav-4', 'woocommerce_price_filter-2' );
update_option( 'sidebars_widgets', $gl_sidebars );

// ---------------------------------------------------------------- Shipping, coupon, demo payment.
$gl_zone = null;
foreach ( WC_Shipping_Zones::get_zones() as $gl_existing_zone ) {
	if ( 'Grainline Demo (US)' === $gl_existing_zone['zone_name'] ) {
		$gl_zone = new WC_Shipping_Zone( $gl_existing_zone['id'] );
	}
}
if ( ! $gl_zone ) {
	$gl_zone = new WC_Shipping_Zone();
	$gl_zone->set_zone_name( 'Grainline Demo (US)' );
	$gl_zone->add_location( 'US', 'country' );
	$gl_zone->save();
	$gl_flat = $gl_zone->add_shipping_method( 'flat_rate' );
	$gl_free = $gl_zone->add_shipping_method( 'free_shipping' );
	update_option( 'woocommerce_flat_rate_' . $gl_flat . '_settings', array( 'title' => 'Standard Shipping', 'tax_status' => 'none', 'cost' => '6' ) );
	update_option( 'woocommerce_free_shipping_' . $gl_free . '_settings', array( 'title' => 'Free Shipping', 'requires' => 'min_amount', 'min_amount' => '75', 'ignore_discounts' => 'no' ) );
}
// Free shipping first, so it is preselected once the bag reaches the minimum.
foreach ( $gl_zone->get_shipping_methods() as $gl_method ) {
	$wpdb->update( $wpdb->prefix . 'woocommerce_shipping_zone_methods', array( 'method_order' => 'free_shipping' === $gl_method->id ? 1 : 2 ), array( 'instance_id' => $gl_method->instance_id ) );
}
WC_Cache_Helper::get_transient_version( 'shipping', true );
$gl_coupon_id = wc_get_coupon_id_by_code( 'HELLO10' );
$gl_coupon    = new WC_Coupon( $gl_coupon_id ? $gl_coupon_id : 0 );
$gl_coupon->set_code( 'HELLO10' );
$gl_coupon->set_discount_type( 'percent' );
$gl_coupon->set_amount( 10 );
$gl_coupon->set_usage_limit_per_user( 1 );
$gl_coupon->save();
update_option( 'woocommerce_enable_coupons', 'yes' );
$gl_cod = get_option( 'woocommerce_cod_settings', array() );
update_option( 'woocommerce_cod_settings', array_merge( is_array( $gl_cod ) ? $gl_cod : array(), array( 'enabled' => 'yes', 'title' => 'Cash on delivery (demo)' ) ) );

flush_rewrite_rules();
WP_CLI::success( sprintf( 'Grainline demo seeded: %d products, %d UX Blocks, %d pages.', count( $gl_ids['all'] ), count( $gl_context['blocks'] ), count( $gl_page_ids ) ) );
