<?php
/**
 * Idempotent WP-CLI seed for the Inkfrog print-on-demand demo store.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$if_catalog = json_decode( file_get_contents( dirname( __FILE__ ) . '/catalog.json' ), true );

function if_seed_asset( $filename, $title = '' ) {
	$uploads = wp_upload_dir();
	$file    = trailingslashit( $uploads['basedir'] ) . 'inkfrog/' . $filename;
	if ( ! file_exists( $file ) ) {
		WP_CLI::warning( "Missing asset $filename" );
		return 0;
	}
	require_once ABSPATH . 'wp-admin/includes/image.php';
	$existing = get_posts(
		array(
			'post_type'      => 'attachment',
			'post_status'    => 'inherit',
			'posts_per_page' => 1,
			'meta_key'       => '_if_seed_asset',
			'meta_value'     => $filename,
			'fields'         => 'ids',
		)
	);
	$hash = md5_file( $file );
	if ( $existing ) {
		$attachment_id = (int) $existing[0];
		// Regenerate thumbnails when the generated image changed since the last run.
		if ( get_post_meta( $attachment_id, '_if_seed_hash', true ) !== $hash ) {
			wp_update_attachment_metadata( $attachment_id, wp_generate_attachment_metadata( $attachment_id, $file ) );
			update_post_meta( $attachment_id, '_if_seed_hash', $hash );
		}
		return $attachment_id;
	}
	$attachment_id = wp_insert_attachment(
		array(
			'post_title'     => $title ? $title : pathinfo( $filename, PATHINFO_FILENAME ),
			'post_status'    => 'inherit',
			'post_mime_type' => wp_check_filetype( $file )['type'],
		),
		$file
	);
	if ( is_wp_error( $attachment_id ) ) {
		return 0;
	}
	update_post_meta( $attachment_id, '_if_seed_asset', $filename );
	update_post_meta( $attachment_id, '_if_seed_hash', $hash );
	update_post_meta( $attachment_id, '_wp_attachment_image_alt', $title );
	wp_update_attachment_metadata( $attachment_id, wp_generate_attachment_metadata( $attachment_id, $file ) );
	return (int) $attachment_id;
}

function if_seed_term( $taxonomy, $name, $slug = '', $args = array() ) {
	$slug = $slug ? $slug : sanitize_title( $name );
	$term = get_term_by( 'slug', $slug, $taxonomy );
	if ( $term ) {
		wp_update_term( $term->term_id, $taxonomy, array_merge( array( 'name' => $name ), $args ) );
		return (int) $term->term_id;
	}
	$created = wp_insert_term( $name, $taxonomy, array_merge( array( 'slug' => $slug ), $args ) );
	return is_wp_error( $created ) ? 0 : (int) $created['term_id'];
}

/**
 * Create a global attribute and force its swatch type (wc_create_attribute() only
 * accepts Flatsome's swatch types when the swatches extension was loaded for this request).
 */
function if_seed_attribute( $label, $slug, $type, $archives = false ) {
	global $wpdb;
	$taxonomy     = wc_attribute_taxonomy_name( $slug );
	$attribute_id = wc_attribute_taxonomy_id_by_name( $taxonomy );
	if ( ! $attribute_id ) {
		$attribute_id = wc_create_attribute(
			array(
				'name'         => $label,
				'slug'         => $slug,
				'type'         => 'select',
				'order_by'     => 'menu_order',
				'has_archives' => $archives,
			)
		);
		if ( is_wp_error( $attribute_id ) ) {
			WP_CLI::error( 'Could not create attribute ' . $label . ': ' . $attribute_id->get_error_message() );
		}
	}
	$wpdb->update(
		$wpdb->prefix . 'woocommerce_attribute_taxonomies',
		array( 'attribute_type' => $type, 'attribute_public' => $archives ? 1 : 0, 'attribute_label' => $label ),
		array( 'attribute_id' => $attribute_id )
	);
	delete_transient( 'wc_attribute_taxonomies' );
	WC_Cache_Helper::invalidate_cache_group( 'woocommerce-attributes' );
	if ( ! taxonomy_exists( $taxonomy ) ) {
		register_taxonomy( $taxonomy, array( 'product' ), array( 'hierarchical' => false, 'public' => $archives, 'show_ui' => false, 'query_var' => true, 'rewrite' => false, 'label' => $label ) );
	}
	return (int) $attribute_id;
}

function if_seed_page( $title, $slug, $content ) {
	$page = get_page_by_path( $slug, OBJECT, 'page' );
	$data = array(
		'post_title'   => $title,
		'post_name'    => $slug,
		'post_content' => $content,
		'post_status'  => 'publish',
		'post_type'    => 'page',
	);
	if ( $page ) {
		$data['ID'] = $page->ID;
	}
	$page_id = $page ? wp_update_post( $data, true ) : wp_insert_post( $data, true );
	return is_wp_error( $page_id ) ? 0 : (int) $page_id;
}

function if_seed_block( $slug, $title, $content ) {
	$block = get_page_by_path( $slug, OBJECT, 'blocks' );
	$data  = array(
		'post_title'   => $title,
		'post_name'    => $slug,
		'post_content' => $content,
		'post_status'  => 'publish',
		'post_type'    => 'blocks',
	);
	if ( $block ) {
		$data['ID'] = $block->ID;
	}
	$id = $block ? wp_update_post( $data, true ) : wp_insert_post( $data, true );
	return is_wp_error( $id ) ? 0 : (int) $id;
}

function if_seed_menu( $name, $location, $items ) {
	$menu    = wp_get_nav_menu_object( $name );
	$menu_id = $menu ? (int) $menu->term_id : wp_create_nav_menu( $name );
	foreach ( (array) wp_get_nav_menu_items( $menu_id ) as $item ) {
		wp_delete_post( $item->ID, true );
	}
	foreach ( $items as $item ) {
		$item_id = wp_update_nav_menu_item(
			$menu_id,
			0,
			array(
				'menu-item-title'  => $item[0],
				'menu-item-url'    => home_url( $item[1] ),
				'menu-item-status' => 'publish',
				'menu-item-type'   => 'custom',
			)
		);
		if ( ! empty( $item[2] ) && ! is_wp_error( $item_id ) ) {
			update_post_meta( $item_id, '_menu_item_design', 'full-width' );
			update_post_meta( $item_id, '_menu_item_block', (int) $item[2] );
		}
	}
	if ( $location ) {
		$locations              = get_theme_mod( 'nav_menu_locations', array() );
		$locations[ $location ] = (int) $menu_id;
		set_theme_mod( 'nav_menu_locations', $locations );
	}
}

/** Approved reviews whose average matches the catalog rating. */
function if_seed_reviews( $product_id, $rating, $index ) {
	if ( get_comments( array( 'post_id' => $product_id, 'count' => true, 'type' => 'review' ) ) ) {
		return;
	}
	$names = array( 'Jordan M.', 'Taylor R.', 'Morgan L.', 'Casey D.', 'Sam P.', 'Avery K.', 'Riley W.', 'Jamie B.', 'Drew C.', 'Alex P.' );
	$texts = array(
		'Print quality is great and the colors are super vibrant. Already got compliments!',
		'Soft shirt, true to size, and the design is even better in person.',
		'Bought it as a gift and they loved it. Shipping was quick too.',
		'The artwork held up perfectly after a few washes.',
		'Fun design, comfy fit. The Extra Soft blend is worth the upgrade.',
		'Fits a little roomy, which I like. The print is crisp and centered.',
	);
	$count = 6;
	$total = (int) round( $rating * $count );
	for ( $i = 0; $i < $count; $i++ ) {
		$stars  = $i < max( 0, $total - 4 * $count ) ? 5 : 4;
		$cid    = wp_insert_comment(
			array(
				'comment_post_ID'  => $product_id,
				'comment_author'   => $names[ ( $index + $i ) % count( $names ) ],
				'comment_content'  => $texts[ ( $index + $i ) % count( $texts ) ],
				'comment_type'     => 'review',
				'comment_approved' => 1,
				'comment_date'     => gmdate( 'Y-m-d H:i:s', time() - DAY_IN_SECONDS * ( 3 + $i * 9 + $index ) ),
			)
		);
		update_comment_meta( $cid, 'rating', $stars );
		update_comment_meta( $cid, 'verified', 1 );
	}
	WC_Comments::clear_transients( $product_id );
}

function if_seed_product( $design, $catalog, $attr_ids, $index ) {
	$type_cats = array( 'tee' => 't-shirts', 'long-sleeve' => 'long-sleeve', 'hoodie' => 'hoodies' );
	$fits      = $catalog['fits'][ $design['type'] ];
	$type_name = array( 'tee' => 'T-Shirt', 'long-sleeve' => 'Long Sleeve Tee', 'hoodie' => 'Hoodie' )[ $design['type'] ];

	$post    = get_page_by_path( $design['slug'], OBJECT, 'product' );
	$product = $post ? wc_get_product( $post->ID ) : false;
	$product = $product instanceof WC_Product_Variable ? $product : new WC_Product_Variable( $post ? $post->ID : 0 );
	$product->set_name( $design['title'] );
	$product->set_slug( $design['slug'] );
	$product->set_status( 'publish' );
	$product->set_featured( ! empty( $design['featured'] ) );
	$product->set_description(
		sprintf(
			"<p><strong>%s</strong> is an original Inkfrog design, printed on demand on a %s.</p>\n<p>Every order is printed just for you with water-based inks, so it's soft to the touch and gentle on the planet.</p>",
			esc_html( $design['title'] ),
			strtolower( $type_name )
		)
	);
	$product->set_short_description( sprintf( 'Original %s design.', strtolower( $type_name ) ) );
	$product->set_category_ids( array( (int) get_term_by( 'slug', $type_cats[ $design['type'] ], 'product_cat' )->term_id ) );
	$product->set_tag_ids( array_map( function ( $tag ) { return if_seed_term( 'product_tag', $tag ); }, $design['tags'] ) );
	$product->set_reviews_allowed( true );
	$product->set_manage_stock( false );

	$color_slugs = array_map( 'sanitize_title', $design['colors'] );
	$fit_slugs   = array_map( function ( $f ) { return sanitize_title( $f[0] ); }, $fits );
	$attributes  = array();
	foreach (
		array(
			array( 'pa_fit', $attr_ids['fit'], $fit_slugs, true ),
			array( 'pa_color', $attr_ids['color'], $color_slugs, true ),
			array( 'pa_size', $attr_ids['size'], array_map( 'sanitize_title', $catalog['sizes'] ), true ),
		) as $position => $def
	) {
		$attribute = new WC_Product_Attribute();
		$attribute->set_id( $def[1] );
		$attribute->set_name( $def[0] );
		$attribute->set_options( array_map( function ( $slug ) use ( $def ) { return (int) get_term_by( 'slug', $slug, $def[0] )->term_id; }, $def[2] ) );
		$attribute->set_position( $position );
		$attribute->set_visible( false );
		$attribute->set_variation( $def[3] );
		$attributes[] = $attribute;
	}
	$product->set_attributes( $attributes );
	$product->set_default_attributes( array( 'pa_fit' => $fit_slugs[0], 'pa_color' => sanitize_title( $design['default'] ) ) );
	$product_id = $product->save();

	$images = array();
	foreach ( $design['colors'] as $color ) {
		$images[ sanitize_title( $color ) ] = if_seed_asset( $design['slug'] . '-' . sanitize_title( $color ) . '.jpg', $design['title'] . ' ' . $type_name . ' – ' . $color );
	}
	$product->set_image_id( $images[ sanitize_title( $design['default'] ) ] );
	$product->set_gallery_image_ids( array( if_seed_asset( $design['slug'] . '-art.jpg', $design['title'] . ' artwork' ) ) );
	update_post_meta( $product_id, '_if_color_images', $images );
	update_post_meta( $product_id, '_if_apparel_type', $design['type'] );
	if ( ! $post ) {
		update_post_meta( $product_id, 'total_sales', 40 + ( ( $index * 37 ) % 160 ) + ( ! empty( $design['featured'] ) ? 200 : 0 ) );
	}
	$product->save();

	// One variation per fit × color; size is "any" so every size shares the fit price.
	$existing = array();
	foreach ( $product->get_children() as $child_id ) {
		$child = wc_get_product( $child_id );
		$key   = $child->get_attribute( 'pa_fit' ) ? $child->get_attributes()['pa_fit'] . '|' . $child->get_attributes()['pa_color'] : '';
		$existing[ $key ] = $child_id;
	}
	$keep = array();
	foreach ( $fits as $order => $fit ) {
		foreach ( $color_slugs as $color_slug ) {
			$key       = sanitize_title( $fit[0] ) . '|' . $color_slug;
			$variation = new WC_Product_Variation( isset( $existing[ $key ] ) ? $existing[ $key ] : 0 );
			$variation->set_parent_id( $product_id );
			$variation->set_attributes( array( 'pa_fit' => sanitize_title( $fit[0] ), 'pa_color' => $color_slug, 'pa_size' => '' ) );
			$variation->set_regular_price( (string) $fit[1] );
			$variation->set_sale_price( (string) $fit[2] );
			$variation->set_image_id( $images[ $color_slug ] );
			$variation->set_sku( strtoupper( 'IF-' . substr( md5( $design['slug'] ), 0, 6 ) . '-' . $key ) );
			$variation->set_status( 'publish' );
			$variation->set_manage_stock( false );
			$variation->set_stock_status( 'instock' );
			$variation->set_menu_order( $order );
			$keep[] = $variation->save();
		}
	}
	foreach ( array_diff( $existing, $keep ) as $stale_id ) {
		wp_delete_post( $stale_id, true );
	}
	WC_Product_Variable::sync( $product_id );
	delete_post_meta( $product_id, '_flatsome_product_percentage' );
	if_seed_reviews( $product_id, $design['rating'], $index );
	wc_delete_product_transients( $product_id );
	return $product_id;
}

function if_seed_settings() {
	update_option( 'woocommerce_coming_soon', 'no' );
	update_option( 'woocommerce_store_pages_only', 'no' );
	update_option( 'woocommerce_currency', 'USD' );
	update_option( 'woocommerce_default_country', 'US:CA' );
	update_option( 'woocommerce_calc_taxes', 'no' );
	update_option( 'woocommerce_enable_reviews', 'yes' );
	update_option( 'woocommerce_review_rating_verification_label', 'yes' );
	update_option( 'woocommerce_enable_guest_checkout', 'yes' );
	update_option( 'woocommerce_onboarding_profile', array( 'skipped' => true ) );
	update_option( 'woocommerce_task_list_hidden', 'yes' );
	update_option( 'blogname', 'Inkfrog' );
	update_option( 'blogdescription', 'Original designs, printed on demand.' );
	update_option( 'woocommerce_attribute_lookup_enabled', 'no' );

	$gateway = get_option( 'woocommerce_cod_settings', array() );
	update_option( 'woocommerce_cod_settings', array_merge( $gateway, array( 'enabled' => 'yes', 'title' => 'Demo payment (no charge)' ) ) );

	$zones = WC_Shipping_Zones::get_zones();
	if ( ! $zones ) {
		$zone = new WC_Shipping_Zone();
		$zone->set_zone_name( 'United States' );
		$zone->add_location( 'US', 'country' );
		$zone->save();
		$flat_id = $zone->add_shipping_method( 'flat_rate' );
		$free_id = $zone->add_shipping_method( 'free_shipping' );
		update_option( "woocommerce_flat_rate_{$flat_id}_settings", array( 'title' => 'Standard Shipping', 'cost' => '5.99', 'tax_status' => 'none' ) );
		update_option( "woocommerce_free_shipping_{$free_id}_settings", array( 'title' => 'Free Shipping', 'requires' => 'min_amount', 'min_amount' => '75' ) );
	}
}

function if_seed_theme_mods( $color_attr_id, $footer_block ) {
	if ( ! get_theme_mod( 'if_color_palette' ) ) {
		set_theme_mod( 'if_color_palette', 'varsity' );
	}
	// Mark Flatsome options as initialized so the first admin visit does not reset these mods to defaults.
	set_theme_mod( 'smof_init', gmdate( 'r' ) );
	$mods = array(
		'color_primary'                     => '#fc6b38',
		'color_secondary'                   => '#000000',
		'color_success'                     => '#000000',
		'color_alert'                       => '#fc6b38',
		'color_texts'                       => '#000000',
		'type_headings_color'               => '#000000',
		'color_links'                       => '#000000',
		'color_links_hover'                 => '#fc6b38',
		'disable_fonts'                     => 1,
		'body_layout'                       => 'full-width',
		'site_width'                        => '1400',
		'body_bg'                           => '#f5f0e4',
		'lazy_load_images'                  => 0,
		'topbar_show'                       => 0,
		'logo_position'                     => 'center',
		'logo_width'                        => '220',
		'header_height'                     => '70',
		'header_bg'                         => '#f5f0e4',
		'header_elements_left'              => array( 'search-form' ),
		'header_elements_right'             => array( 'html-5', 'account', 'html-4', 'cart' ),
		'nav_position_text'                 => '[if_currency]',
		'top_right_text'                    => '',
		'dropdown_arrow'                    => 0,
		'nav_position_text_top'             => '[if_wishlist_link]',
		'header_cart_sticky_footer'         => 0,
		'header_search_form_style'          => '',
		'header_search_width'               => '260',
		'search_placeholder'                => 'Search frog, hoodie, cat…',
		'header_bottom_height'              => '40',
		'header_bg_bottom'                  => '#f5f0e4',
		'nav_position_bg'                   => '#f5f0e4',
		'nav_position_color'                => 'light',
		'header_elements_bottom_left'       => array(),
		'header_elements_bottom_center'     => array( 'nav' ),
		'nav_uppercase_bottom'              => 1,
		'header_elements_bottom_right'      => array(),
		'header_mobile_elements_left'       => array( 'menu-icon', 'search' ),
		'header_mobile_elements_right'      => array( 'html-5', 'cart' ),
		'header_mobile_elements_bottom'     => array(),
		'header_sticky'                     => 0,
		'bottombar_sticky'                  => 0,
		'topbar_sticky'                     => 0,
		'header_cart_style'                 => 'off-canvas',
		'header_cart_title'                 => 0,
		'header_cart_total'                 => 0,
		'header_account_title'              => 1,
		'cart_icon_style'                   => '',
		'if_promo_text'                     => 'Cyber Deals: up to 50% off tees &amp; hoodies | Free US shipping on orders over $75 | Every piece printed just for you',
		'if_promo_link'                     => '/shop/',
		'swatches'                          => 1,
		'swatches_tooltip'                  => 0,
		'product_next_prev_nav'             => 0,
		'swatches_box_attribute'            => $color_attr_id,
		'swatches_box_size'                 => 'small',
		'swatches_box_shape'                => 'circle',
		'swatches_box_limit'                => 5,
		'sale_bubble_percentage'            => 1,
		'sale_bubble_percentage_formatting' => '{value}% OFF',
		'bubble_style'                      => 'style2',
		'product_layout'                    => 'no-sidebar',
		'product_image_width'               => '6',
		'product_image_style'               => 'normal',
		'product_display'                   => 'accordian-collapsed',
		'product_info_meta'                 => 0,
		'product_info_share'                => 0,
		'product_title_divider'             => 0,
		'product_lightbox'                  => 'default',
		'related_products'                  => 'grid',
		'related_products_pr_row'           => 4,
		'max_related_products'              => 8,
		'disable_quick_view'                => 1,
		'category_sidebar'                  => 'none',
		'shop_product_columns'              => 4,
		'shop_products_per_page'            => 24,
		'grid_style'                        => 'grid1',
		'product_box_category'              => 0,
		'add_to_cart_icon'                  => 'disabled',
		'category_title_style'              => '',
		'footer_1'                          => 0,
		'footer_2'                          => 0,
		'footer_block'                      => $footer_block,
		'footer_left_text'                  => '© ' . gmdate( 'Y' ) . ' Inkfrog demo store · Artwork and mockups are generated placeholders · <a href="/privacy-policy/">Privacy</a> · <a href="/terms/">Terms</a>',
		'footer_bottom_color'               => '#f5f0e4',
		'footer_bottom_text'                => 'light',
		'back_to_top'                       => 1,
		'back_to_top_mobile'                => 1,
	);
	// Text logo (styled in CSS) instead of an image.
	$mods['site_logo']        = '';
	$mods['site_logo_sticky'] = '';
	foreach ( $mods as $key => $value ) {
		set_theme_mod( $key, $value );
	}
}

// ---------------------------------------------------------------------------

$attr_ids = array(
	'fit'    => if_seed_attribute( 'Fit', 'fit', 'ux_label' ),
	'color'  => if_seed_attribute( 'Color', 'color', 'ux_color' ),
	'size'   => if_seed_attribute( 'Size', 'size', 'ux_label' ),
);

// Color swatches show each color's variation mockup (Flatsome "Use variation images?").
$color_swatch_options                            = (array) get_option( 'flatsome_product_attribute-' . $attr_ids['color'], array() );
$color_swatch_options['swatch_variation_images'] = true;
update_option( 'flatsome_product_attribute-' . $attr_ids['color'], $color_swatch_options );

$order = 0;
$fit_names = array();
foreach ( $if_catalog['fits'] as $fits ) {
	foreach ( $fits as $fit ) {
		$fit_names[ $fit[0] ] = true;
	}
}
foreach ( array_keys( $fit_names ) as $fit ) {
	update_term_meta( if_seed_term( 'pa_fit', $fit ), 'order', $order++ );
}
foreach ( $if_catalog['colors'] as $name => $hex ) {
	$term_id = if_seed_term( 'pa_color', $name );
	update_term_meta( $term_id, 'ux_color', $hex );
	update_term_meta( $term_id, 'order', $order++ );
}
foreach ( $if_catalog['sizes'] as $size ) {
	update_term_meta( if_seed_term( 'pa_size', $size ), 'order', $order++ );
}
foreach ( $if_catalog['categories'] as $slug => $name ) {
	if_seed_term( 'product_cat', $name, $slug );
}

$product_ids = array();
foreach ( $if_catalog['designs'] as $index => $design ) {
	$product_ids[ $design['slug'] ] = if_seed_product( $design, $if_catalog, $attr_ids, $index );
	WP_CLI::log( 'Seeded ' . $design['title'] );
}

// Category thumbnails: first product image of each category.
foreach ( array_keys( $if_catalog['categories'] ) as $slug ) {
	$term = get_term_by( 'slug', $slug, 'product_cat' );
	$ids  = wc_get_products( array( 'category' => array( $slug ), 'limit' => 1, 'return' => 'ids', 'orderby' => 'meta_value_num', 'meta_key' => 'total_sales', 'order' => 'DESC' ) );
	if ( $term && $ids ) {
		update_term_meta( $term->term_id, 'thumbnail_id', get_post_thumbnail_id( $ids[0] ) );
	}
}
$uncategorized = get_term_by( 'slug', 'uncategorized', 'product_cat' );
if ( $uncategorized ) {
	update_term_meta( $uncategorized->term_id, 'order', 99 );
}

// Pages.
$hero_id   = if_seed_asset( 'hero.jpg', 'Inkfrog hero' );
$home_html = file_get_contents( dirname( __FILE__ ) . '/../ux-builder/homepage.txt' );
$home_id   = if_seed_page(
	'Home',
	'home',
	strtr(
		$home_html,
		array(
			'{{hero}}'          => (string) $hero_id,
			'{{studio_banner}}' => (string) if_seed_asset( 'studio-banner.jpg', 'Inkfrog studio' ),
			'{{look}}'          => (string) if_seed_asset( 'look.jpg', 'Friends wearing Boo Crew and Good Vibes Sun' ),
			'{{look_tee}}'      => (string) $product_ids['boo-crew'],
			'{{look_hoodie}}'   => (string) $product_ids['good-vibes-sun'],
		)
	)
);

// Newsletter welcome code.
if ( ! wc_get_coupon_id_by_code( 'welcome10' ) ) {
	$if_coupon = new WC_Coupon();
	$if_coupon->set_code( 'welcome10' );
	$if_coupon->set_description( 'Newsletter sign-up: 10% off the first order.' );
	$if_coupon->set_discount_type( 'percent' );
	$if_coupon->set_amount( 10 );
	$if_coupon->set_individual_use( true );
	$if_coupon->set_usage_limit_per_user( 1 );
	$if_coupon->save();
}
update_option( 'show_on_front', 'page' );
update_option( 'page_on_front', $home_id );
update_post_meta( $home_id, '_wp_page_template', 'page-blank.php' );

if_seed_page( 'Wishlist', 'wishlist', "[section padding=\"30px\"]\n[row]\n[col span=\"12\"]\n<h1 class=\"if-page-title\">Wishlist</h1>\n[if_wishlist]\n[/col]\n[/row]\n[/section]" );

// Help pages share a sidebar layout; content lives in ux-builder/pages/<slug>.txt.
$help_ids = array();
foreach ( array(
	'faq'            => 'FAQ',
	'shipping'       => 'Shipping & Delivery',
	'returns'        => 'Returns & Exchanges',
	'size-guide'     => 'Size Guide',
	'privacy-policy' => 'Privacy Policy',
	'terms'          => 'Terms of Service',
	'contact'        => 'Contact Us',
) as $help_slug => $help_title ) {
	$help_ids[ $help_slug ] = if_seed_page(
		$help_title,
		$help_slug,
		"[section padding=\"40px\" padding__sm=\"24px\" class=\"if-policy\"]\n[row]\n[col span=\"3\" span__sm=\"12\"]\n[if_policy_nav]\n[/col]\n[col span=\"9\" span__sm=\"12\"]\n<h1 class=\"if-policy__title\">" . esc_html( $help_title ) . "</h1>\n" . file_get_contents( dirname( __FILE__ ) . "/../ux-builder/pages/{$help_slug}.txt" ) . "\n[/col]\n[/row]\n[/section]"
	);
}
update_option( 'wp_page_for_privacy_policy', $help_ids['privacy-policy'] );
update_option( 'woocommerce_terms_page_id', $help_ids['terms'] );

// Flatsome styles the classic cart/checkout templates.
foreach ( array( 'cart' => '[woocommerce_cart]', 'checkout' => '[woocommerce_checkout]' ) as $wc_page => $shortcode ) {
	$wc_page_id = wc_get_page_id( $wc_page );
	if ( $wc_page_id > 0 ) {
		wp_update_post( array( 'ID' => $wc_page_id, 'post_content' => $shortcode ) );
	}
}
$shop_id = wc_get_page_id( 'shop' );
if ( $shop_id > 0 ) {
	wp_update_post( array( 'ID' => $shop_id, 'post_title' => 'Shop All Designs' ) );
}
foreach ( array( 'sample-page', 'hello-world' ) as $sample ) {
	$p = get_page_by_path( $sample, OBJECT, array( 'page', 'post' ) );
	if ( $p ) {
		wp_delete_post( $p->ID, true );
	}
}
// The retired demo page goes to the trash (recoverable) only while it still has the seeded title.
foreach ( array( 'sell-your-art' => 'Sell Your Art', 'artists' => 'Artists' ) as $retired_slug => $retired_title ) {
	$retired = get_page_by_path( $retired_slug, OBJECT, 'page' );
	if ( $retired && $retired_title === $retired->post_title ) {
		wp_trash_post( $retired->ID );
	}
}
$retired = get_page_by_path( 'mega-artists', OBJECT, 'blocks' );
if ( $retired && '[if_mega type="artists"]' === $retired->post_content ) {
	wp_trash_post( $retired->ID );
}

// Mega menu panels are UX Blocks rendered by [if_mega].
$mega = array(
	'shop'    => if_seed_block( 'mega-shop', 'Mega: Shop All', '[if_mega type="shop"]' ),
	'tees'    => if_seed_block( 'mega-t-shirts', 'Mega: T-Shirts', '[if_mega type="category" cat="t-shirts"]' ),
	'long'    => if_seed_block( 'mega-long-sleeve', 'Mega: Long Sleeves', '[if_mega type="category" cat="long-sleeve"]' ),
	'hoodies' => if_seed_block( 'mega-hoodies', 'Mega: Hoodies', '[if_mega type="category" cat="hoodies"]' ),
);
$if_nav = array(
	array( 'Shop All', '/shop/', $mega['shop'] ),
	array( 'T-Shirts', '/product-category/t-shirts/', $mega['tees'] ),
	array( 'Long Sleeves', '/product-category/long-sleeve/', $mega['long'] ),
	array( 'Hoodies', '/product-category/hoodies/', $mega['hoodies'] ),
	array( 'Funny', '/product-tag/funny/' ),
	array( 'Animals', '/product-tag/animals/' ),
	array( 'Space', '/product-tag/space/' ),
);
if_seed_menu( 'Primary', 'primary', $if_nav );
if_seed_menu(
	'Inkfrog Mobile',
	'primary_mobile',
	array_merge(
		array_map(
			function ( $item ) {
				return array_slice( $item, 0, 2 );
			},
			$if_nav
		),
		array( array( 'Wishlist', '/wishlist/' ), array( 'My Account', '/my-account/' ), array( 'Contact Us', '/contact/' ) )
	)
);

// Compact product layout, ready to assign per product or shop-wide (not assigned by default).
if_seed_block( 'pdp-compact', 'PDP: Compact', file_get_contents( dirname( __FILE__ ) . '/../ux-builder/blocks/pdp-compact.txt' ) );

$footer_id = if_seed_block( 'footer', 'Store Footer', file_get_contents( dirname( __FILE__ ) . '/../ux-builder/blocks/footer.txt' ) );
if_seed_settings();
if_seed_theme_mods( $attr_ids['color'], $footer_id );
delete_transient( 'wc_attribute_taxonomies' );
flush_rewrite_rules( true );
WP_CLI::success( 'Inkfrog demo seeded: ' . count( $product_ids ) . ' products.' );
