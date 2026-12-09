<?php
/**
 * Smoke check for the seeded Comfa demo. Run with: wp eval-file check-demo.php
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$cf_catalog  = json_decode( (string) file_get_contents( __DIR__ . '/catalog.json' ), true );
$cf_failures = array();
$cf_expect   = function ( $condition, $message ) use ( &$cf_failures ) {
	if ( ! $condition ) {
		$cf_failures[] = $message;
	}
};

$cf_expect( 'comfa-child' === get_stylesheet() && 'flatsome' === get_template(), 'Comfa Child (parent Flatsome) is not the active theme.' );
$cf_wall_art = $cf_catalog['wall_art'];
$cf_art_category = get_term_by( 'slug', 'wall-art', 'product_cat' );
$cf_expect( $cf_art_category && wp_attachment_is_image( get_term_meta( $cf_art_category->term_id, 'thumbnail_id', true ) ), 'Wall Art category or cover image is missing.' );
$cf_wall_filters = array();
$cf_layered = get_option( 'widget_woocommerce_layered_nav', array() );
foreach ( wp_get_sidebars_widgets()['shop-sidebar'] ?? array() as $cf_widget_id ) {
	if ( preg_match( '/^woocommerce_layered_nav-(\d+)$/', $cf_widget_id, $cf_widget_match ) ) {
		$cf_wall_filters[] = $cf_layered[ $cf_widget_match[1] ]['attribute'] ?? '';
	}
}
foreach ( array( 'art-format' => 'ux_label', 'art-size' => 'ux_label', 'art-frame' => 'ux_color' ) as $cf_slug => $cf_type ) {
	$cf_art_attribute = wc_get_attribute( wc_attribute_taxonomy_id_by_name( $cf_slug ) );
	$cf_expect( $cf_art_attribute && $cf_type === $cf_art_attribute->type, 'Wall Art swatch type is incorrect: ' . $cf_slug );
	$cf_expect( 1 === count( array_keys( $cf_wall_filters, $cf_slug, true ) ), 'Expected one active Wall Art filter: ' . $cf_slug );
}
foreach ( $cf_wall_art['frames'] as $cf_slug => $cf_frame ) {
	$cf_frame_term = get_term_by( 'slug', $cf_slug, 'pa_art-frame' );
	$cf_expect( $cf_frame_term && $cf_frame[1] === get_term_meta( $cf_frame_term->term_id, 'ux_color', true ), 'Missing Wall Art swatch color: ' . $cf_slug );
}
$cf_art_variations = 0;
foreach ( $cf_wall_art['designs'] as $cf_design ) {
	$cf_sku = 'CF-' . strtoupper( $cf_design['slug'] );
	$cf_product = wc_get_product( wc_get_product_id_by_sku( $cf_sku ) );
	$cf_expect( $cf_product instanceof WC_Product_Variable && 'publish' === $cf_product->get_status() && has_term( 'wall-art', 'product_cat', $cf_product->get_id() ), 'Wall Art variable product is missing: ' . $cf_sku );
	if ( ! $cf_product instanceof WC_Product_Variable ) {
		continue;
	}
	$cf_expect( $cf_design['description'] === $cf_product->get_description() && $cf_wall_art['specifications'] === $cf_product->get_meta( '_cf_wall_art_specifications' ) && ! cf_studio_active( $cf_product->get_id() ), 'Wall Art description, specifications or default layout is incorrect: ' . $cf_sku );
	$cf_default = cf_default_variation( $cf_product );
	$cf_minimum = INF;
	$cf_expected_ids = array();
	$cf_expected_images = array();
	$cf_expected_terms = array();
	foreach ( $cf_wall_art['formats'] as $cf_format_slug => $cf_format ) {
		foreach ( $cf_format['frames'] as $cf_frame_slug ) {
			foreach ( array_keys( $cf_wall_art['sizes'] ) as $cf_index => $cf_size ) {
				$cf_minimum = min( $cf_minimum, $cf_format['prices'][ $cf_index ] );
				$cf_expected_terms['pa_art-format'][ $cf_format_slug ] = true;
				$cf_expected_terms['pa_art-size'][ $cf_size ] = true;
				$cf_expected_terms['pa_art-frame'][ $cf_frame_slug ] = true;
				$cf_variation_sku = $cf_sku . '-' . strtoupper( "$cf_format_slug-$cf_size-$cf_frame_slug" );
				$cf_variation = wc_get_product( wc_get_product_id_by_sku( $cf_variation_sku ) );
				$cf_expect( $cf_variation instanceof WC_Product_Variation && $cf_product->get_id() === $cf_variation->get_parent_id() && 'publish' === $cf_variation->get_status(), 'Missing Wall Art variation: ' . $cf_variation_sku );
				if ( $cf_variation instanceof WC_Product_Variation ) {
					$cf_expected_ids[] = $cf_variation->get_id();
					++$cf_art_variations;
					$cf_expect( $cf_variation->get_attributes() === array( 'pa_art-format' => $cf_format_slug, 'pa_art-size' => $cf_size, 'pa_art-frame' => $cf_frame_slug ) && (float) $cf_variation->get_price() === (float) $cf_format['prices'][ $cf_index ], 'Wall Art attributes or price are incorrect: ' . $cf_variation_sku );
					$cf_image_id = $cf_variation->get_image_id( 'edit' );
					$cf_expected_images[] = $cf_image_id;
					$cf_expect( wp_attachment_is_image( $cf_image_id ) && $cf_design['slug'] . "-$cf_format_slug-$cf_frame_slug.webp" === get_post_meta( $cf_image_id, '_cf_seed_asset', true ), 'Wall Art variation image is incorrect: ' . $cf_variation_sku );
				}
			}
		}
	}
	$cf_expect( $cf_default instanceof WC_Product_Variation && $cf_default->get_attributes() === $cf_product->get_default_attributes() && (float) $cf_default->get_price() === (float) $cf_minimum && (int) $cf_default->get_image_id() === (int) $cf_product->get_image_id(), 'Wall Art default variation must match the lowest seeded price and featured image: ' . $cf_sku );
	foreach ( $cf_product->get_children() as $cf_child_id ) {
		$cf_child = wc_get_product( $cf_child_id );
		if ( ! $cf_child instanceof WC_Product_Variation ) {
			continue;
		}
		if ( $cf_child->get_meta( '_cf_retired' ) ) {
			$cf_expect( 'private' === $cf_child->get_status() && 'outofstock' === $cf_child->get_stock_status(), 'Retired Wall Art variation must be private and out of stock: ' . $cf_child->get_sku() );
		}
		if ( 'publish' !== $cf_child->get_status() ) {
			continue;
		}
		foreach ( array_intersect_key( $cf_child->get_attributes(), $cf_expected_terms ) as $cf_taxonomy => $cf_slug ) {
			if ( '' !== $cf_slug && get_term_by( 'slug', $cf_slug, $cf_taxonomy ) ) {
				$cf_expected_terms[ $cf_taxonomy ][ $cf_slug ] = true;
			}
		}
	}
	foreach ( $cf_expected_terms as $cf_taxonomy => $cf_terms ) {
		$cf_actual = wc_get_product_terms( $cf_product->get_id(), $cf_taxonomy, array( 'fields' => 'slugs' ) );
		$cf_slugs = array_keys( $cf_terms );
		sort( $cf_actual );
		sort( $cf_slugs );
		$cf_expect( $cf_actual === $cf_slugs, 'Wall Art product terms do not match its offered combinations: ' . $cf_sku . ' / ' . $cf_taxonomy );
	}
	$cf_expect( array() === array_diff( $cf_expected_ids, $cf_product->get_visible_children() ) && array() === array_diff( $cf_expected_images, array_merge( array( $cf_product->get_image_id() ), $cf_product->get_gallery_image_ids() ) ), 'Wall Art seeded variations or product gallery are not visible: ' . $cf_sku );
}
$cf_wall_tabs = cf_wall_art_tabs( array( 'description' => array( 'title' => 'Description' ), 'additional_information' => array( 'title' => 'Additional information' ), 'reviews' => array( 'title' => 'Reviews' ) ) );
$cf_expect( array( 'description', 'additional_information' ) === array_keys( $cf_wall_tabs ) && __( 'Specifications', 'comfa' ) === $cf_wall_tabs['additional_information']['title'], 'Wall Art accordion should contain the Description and Specifications tabs only.' );

$cf_variations = 0;
foreach ( $cf_catalog['products'] as $cf_item ) {
	$cf_product = wc_get_product( wc_get_product_id_by_sku( 'CF-' . strtoupper( $cf_item['slug'] ) ) );
	if ( ! $cf_product instanceof WC_Product_Variable ) {
		$cf_failures[] = 'Missing variable product: ' . $cf_item['slug'];
		continue;
	}
	$cf_expected = count( $cf_item['colors'] ) * count( $cf_catalog['pack_sets'][ $cf_item['packs'] ] );
	$cf_children = $cf_product->get_children();
	$cf_variations += count( $cf_children );
	$cf_expect( count( $cf_children ) === $cf_expected, $cf_item['slug'] . ': expected ' . $cf_expected . ' variations, found ' . count( $cf_children ) );
	$cf_expect( $cf_product->get_image_id() && count( $cf_product->get_gallery_image_ids() ) >= 2, $cf_item['slug'] . ': images missing.' );
	$cf_default = function_exists( 'cf_default_variation' ) ? cf_default_variation( $cf_product ) : null;
	$cf_expect( $cf_default && $cf_default->is_purchasable() && $cf_default->is_in_stock(), $cf_item['slug'] . ': default variation is not purchasable.' );
	// Cards show the default variation's price; WooCommerce sorts and filters by the lowest one.
	$cf_expect( $cf_default && (float) $cf_default->get_price() === (float) $cf_product->get_variation_price( 'min' ), $cf_item['slug'] . ': default variation is not the lowest-priced one.' );
	foreach ( $cf_children as $cf_child_id ) {
		$cf_child = wc_get_product( $cf_child_id );
		$cf_pack  = get_term_by( 'slug', $cf_child->get_attributes()['pa_pack'], 'pa_pack' );
		$cf_count = cf_pack_count( $cf_pack );
		$cf_expect( abs( (float) $cf_child->get_regular_price() - $cf_item['price'] * $cf_count ) < 0.01, $cf_child->get_sku() . ': regular price does not match pack size.' );
		$cf_expect( $cf_count > 1 ? $cf_child->is_on_sale() : ! $cf_child->is_on_sale(), $cf_child->get_sku() . ': pack saving is wrong.' );
	}
}
// Print-to-order designs: exactly one variation per product (style) x colour x size the style comes in, priced style + size surcharge.
global $wpdb;
$cf_design_variations = 0;
foreach ( $cf_catalog['designs'] as $cf_item ) {
	$cf_product = wc_get_product( wc_get_product_id_by_sku( 'CF-' . strtoupper( $cf_item['slug'] ) ) );
	if ( ! $cf_product instanceof WC_Product_Variable ) {
		$cf_failures[] = 'Missing variable product: ' . $cf_item['slug'];
		continue;
	}
	$cf_expected = array();
	$cf_styles   = 'all' === $cf_item['styles'] ? array_keys( $cf_catalog['styles'] ) : $cf_item['styles'];
	foreach ( $cf_styles as $cf_style_slug ) {
		$cf_style  = $cf_catalog['styles'][ $cf_style_slug ];
		$cf_colors = isset( $cf_item['colors'] ) ? array_intersect( $cf_style['colors'], $cf_item['colors'] ) : $cf_style['colors'];
		foreach ( $cf_colors as $cf_color ) {
			foreach ( $cf_style['sizes'] as $cf_size ) {
				$cf_extra = isset( $cf_catalog['size_extra'][ $cf_size ] ) ? $cf_catalog['size_extra'][ $cf_size ] : 0;
				$cf_expected[ $cf_style_slug . '/' . $cf_color . '/' . sanitize_title( $cf_size ) ] = $cf_style['price'] + $cf_extra;
			}
		}
	}
	$cf_found = array();
	if ( isset( $cf_item['default_sale_price'] ) ) {
		$cf_expected[ $cf_item['default'][0] . '/' . $cf_item['default'][1] . '/' . sanitize_title( $cf_item['default'][2] ) ] = $cf_item['default_sale_price'];
	}
	foreach ( $wpdb->get_results( $wpdb->prepare( "SELECT p.ID, MAX( CASE WHEN m.meta_key = 'attribute_pa_style' THEN m.meta_value END ) AS style, MAX( CASE WHEN m.meta_key = 'attribute_pa_color' THEN m.meta_value END ) AS color, MAX( CASE WHEN m.meta_key = 'attribute_pa_size' THEN m.meta_value END ) AS size, MAX( CASE WHEN m.meta_key = '_price' THEN m.meta_value END ) AS price, MAX( CASE WHEN m.meta_key = '_thumbnail_id' THEN m.meta_value END ) AS image, MAX( CASE WHEN m.meta_key = '_stock_status' THEN m.meta_value END ) AS stock FROM {$wpdb->posts} p JOIN {$wpdb->postmeta} m ON m.post_id = p.ID WHERE p.post_parent = %d AND p.post_type = 'product_variation' AND p.post_status = 'publish' GROUP BY p.ID", $cf_product->get_id() ) ) as $cf_row ) {
		$cf_key = $cf_row->style . '/' . $cf_row->color . '/' . $cf_row->size;
		$cf_expect( ! isset( $cf_found[ $cf_key ] ), $cf_item['slug'] . ': duplicate variation ' . $cf_key );
		$cf_found[ $cf_key ] = (float) $cf_row->price;
		$cf_expect( (int) $cf_row->image > 0 && 'instock' === $cf_row->stock, $cf_item['slug'] . ': variation ' . $cf_key . ' has no image or is out of stock.' );
	}
	$cf_design_variations += count( $cf_found );
	$cf_missing = array_diff_key( $cf_expected, $cf_found );
	$cf_extra   = array_diff_key( $cf_found, $cf_expected );
	$cf_expect( ! $cf_missing, $cf_item['slug'] . ': ' . count( $cf_missing ) . ' variations missing, e.g. ' . (string) key( $cf_missing ) );
	$cf_expect( ! $cf_extra, $cf_item['slug'] . ': ' . count( $cf_extra ) . ' unexpected variations, e.g. ' . (string) key( $cf_extra ) );
	foreach ( array_intersect_key( $cf_expected, $cf_found ) as $cf_key => $cf_price ) {
		$cf_expect( abs( $cf_found[ $cf_key ] - $cf_price ) < 0.005, $cf_item['slug'] . ': ' . $cf_key . ' costs ' . $cf_found[ $cf_key ] . ', expected ' . $cf_price );
	}
	$cf_expect( function_exists( 'cf_style_count' ) && count( $cf_styles ) === cf_style_count( $cf_product ), $cf_item['slug'] . ': product count is wrong.' );
	// The default selection must be a real variation, so the page opens with a price and photo.
	$cf_default = $cf_product->get_default_attributes();
	$cf_expect( isset( $cf_default['pa_style'], $cf_default['pa_color'], $cf_default['pa_size'] ) && isset( $cf_expected[ $cf_default['pa_style'] . '/' . $cf_default['pa_color'] . '/' . $cf_default['pa_size'] ] ), $cf_item['slug'] . ': default product, colour and size are not a real combination.' );
	$cf_expect( $cf_product->get_image_id() && $cf_product->get_gallery_image_ids(), $cf_item['slug'] . ': images missing.' );
	$cf_expect( abs( (float) $cf_product->get_variation_price( 'min' ) - min( $cf_expected ) ) < 0.005 && abs( (float) $cf_product->get_variation_price( 'max' ) - max( $cf_expected ) ) < 0.005, $cf_item['slug'] . ': price range is wrong.' );
}
foreach ( $cf_catalog['styles'] as $cf_slug => $cf_style ) {
	$cf_term = get_term_by( 'slug', $cf_slug, 'pa_style' );
	$cf_expect( $cf_term && $cf_term->name === $cf_style['name'] && wp_attachment_is_image( (int) get_term_meta( $cf_term->term_id, 'ux_image', true ) ), 'Product term missing or has no thumbnail: ' . $cf_slug );
	foreach ( $cf_style['sizes'] as $cf_size ) {
		$cf_expect( (bool) get_term_by( 'name', $cf_size, 'pa_size' ), 'Size term missing: ' . $cf_size );
	}
	foreach ( $cf_style['colors'] as $cf_color ) {
		$cf_term = get_term_by( 'slug', $cf_color, 'pa_color' );
		$cf_expect( $cf_term && '' !== (string) get_term_meta( $cf_term->term_id, 'ux_color', true ), 'Colour term missing or has no swatch: ' . $cf_color );
	}
}
foreach ( array( 'footer', 'mega-tees', 'mega-caps', 'pdp-story', 'page-404', 'bag-empty', 'pdp-studio', 'hero-v2', 'footer-v2', 'studio-size-guide', 'home-demo-collections', 'home-demo-discover', 'home-demo-closing', 'home-demo-mega' ) as $cf_slug ) {
	$cf_block = get_page_by_path( $cf_slug, OBJECT, 'blocks' );
	$cf_expect( $cf_block && 'publish' === $cf_block->post_status && false === strpos( $cf_block->post_content, '{{' ), 'UX Block missing or has unresolved placeholders: ' . $cf_slug );
}
$cf_studio_size_guide = get_page_by_path( 'studio-size-guide', OBJECT, 'blocks' );
$cf_expect( $cf_studio_size_guide && '' === $cf_studio_size_guide->post_password && has_shortcode( $cf_studio_size_guide->post_content, 'cf_studio_size_diagram' ) && is_readable( CF_DIR . '/assets/size-guide.svg' ), 'Studio Size Guide must include the measurement diagram.' );
$cf_studio_product = wc_get_product_id_by_sku( 'CF-SUNRISE-TRAIL' );
$cf_studio_block   = get_page_by_path( 'pdp-studio', OBJECT, 'blocks' );
$cf_expect( $cf_studio_product && get_post_meta( $cf_studio_product, '_cf_studio_layout_seeded', true ), 'Studio product layout was not seeded.' );
$cf_expect( $cf_studio_block && has_shortcode( $cf_studio_block->post_content, 'ux_product_add_to_cart' ) && has_shortcode( $cf_studio_block->post_content, 'ux_product_gallery' ), 'Studio product layout must retain the native Flatsome gallery and WooCommerce form.' );
if ( $cf_studio_block && md5( $cf_studio_block->post_content ) === get_post_meta( $cf_studio_block->ID, '_cf_seed_hash', true ) ) {
	$cf_returns_link = 'href="' . esc_url( home_url( '/return-refund-policy/' ) ) . '"';
	$cf_expect( 2 === substr_count( $cf_studio_block->post_content, $cf_returns_link ), 'Both seeded Studio return policy links must use the site home URL.' );
}
$cf_expect( ! $cf_studio_block || 'custom' !== get_theme_mod( 'product_layout' ) || (int) get_theme_mod( 'product_custom_layout' ) !== $cf_studio_block->ID, 'The Studio product layout must not replace the default product layout.' );
if ( $cf_studio_product ) {
	$cf_previous_product = $GLOBALS['product'] ?? null;
	$GLOBALS['product'] = wc_get_product( $cf_studio_product );
	$cf_deal = do_shortcode( '[cf_studio_deal]' );
	$cf_expect( false !== strpos( $cf_deal, 'cf-price__from' ) && false === strpos( $cf_deal, '<del>' ), 'The Studio price without a variation must show the starting price without variation savings.' );
	$cf_enable_taxes = static function () {
		return 'yes';
	};
	$cf_price_suffix = static function () {
		return '(tax excluded)';
	};
	add_filter( 'pre_option_woocommerce_calc_taxes', $cf_enable_taxes );
	add_filter( 'pre_option_woocommerce_price_display_suffix', $cf_price_suffix );
	$cf_expect( false !== strpos( do_shortcode( '[cf_studio_deal]' ), '<small class="woocommerce-price-suffix">(tax excluded)</small>' ), 'The Studio starting price must show the WooCommerce price suffix.' );
	remove_filter( 'pre_option_woocommerce_price_display_suffix', $cf_price_suffix );
	remove_filter( 'pre_option_woocommerce_calc_taxes', $cf_enable_taxes );
	$GLOBALS['product'] = $cf_previous_product;
}
foreach ( array( 'home', 'mission', 'help', 'shipping-returns', 'size-guide', 'contact', 'privacy-policy', 'terms-of-service', 'return-refund-policy', 'dmca', 'ip-claim' ) as $cf_slug ) {
	$cf_page = get_page_by_path( $cf_slug );
	$cf_expect( $cf_page && 'publish' === $cf_page->post_status && false === strpos( $cf_page->post_content, '{{' ), 'Page missing or has unresolved placeholders: ' . $cf_slug );
}
$cf_expect( (int) get_option( 'page_on_front' ) === (int) get_page_by_path( 'home' )->ID, 'Home is not the front page.' );
$cf_expect( (int) get_theme_mod( 'footer_block' ) === (int) get_page_by_path( 'footer', OBJECT, 'blocks' )->ID, 'Footer UX Block is not assigned.' );
$cf_home_demo = get_page_by_path( 'home-demo', OBJECT, 'page' );
$cf_demo_hero = get_page_by_path( 'hero-v2', OBJECT, 'blocks' );
$cf_demo_footer = get_page_by_path( 'footer-v2', OBJECT, 'blocks' );
$cf_expect( $cf_home_demo && 'publish' === $cf_home_demo->post_status && 'disabled' === get_post_meta( $cf_home_demo->ID, '_footer', true ) && $cf_demo_footer && $cf_demo_footer->ID === (int) get_post_meta( $cf_home_demo->ID, '_cf_home_demo_footer', true ), 'Home Demo must use its own footer without replacing the global footer.' );
$cf_demo_hero_shortcode = $cf_demo_hero ? '[block id="' . $cf_demo_hero->ID . '"]' : '';
$cf_demo_collections = get_page_by_path( 'home-demo-collections', OBJECT, 'blocks' );
$cf_demo_closing = get_page_by_path( 'home-demo-closing', OBJECT, 'blocks' );
$cf_demo_discover = get_page_by_path( 'home-demo-discover', OBJECT, 'blocks' );
$cf_demo_discover_shortcode = $cf_demo_discover ? sprintf( '[block id="%d"]', $cf_demo_discover->ID ) : '';
$cf_demo_closing_shortcode = $cf_demo_closing ? sprintf( '[block id="%d"]', $cf_demo_closing->ID ) : '';
if ( $cf_demo_discover && md5( $cf_demo_discover->post_content ) === get_post_meta( $cf_demo_discover->ID, '_cf_seed_hash', true ) ) {
	$cf_discover_markup = $cf_demo_discover->post_content;
	$cf_discover_picks = explode( '[/tab]', $cf_discover_markup, 2 )[0];
	$cf_discover_html = do_shortcode( $cf_discover_markup );
	$cf_expect( 24 === substr_count( $cf_discover_picks, '[cf_home_demo_print ' ) && 4 === substr_count( $cf_discover_html, 'role="tab"' ) && substr_count( $cf_discover_markup, '[cf_home_demo_print ' ) === substr_count( $cf_discover_html, 'class="cf-discover-card"' ), 'Discover Prints must render four tabs and 24 cards in the default tab with valid products and images.' );
	$cf_dog_product_id = wc_get_product_id_by_sku( 'CF-GOOD-DOG-WALKING-CLUB' );
	$cf_dog_mug_url = add_query_arg( array( 'attribute_pa_style' => 'ceramic-mug', 'attribute_pa_color' => 'black' ), get_permalink( $cf_dog_product_id ) );
	$cf_expect( 3 <= substr_count( $cf_discover_html, 'href="' . esc_url( $cf_dog_mug_url ) . '"' ), 'Discover Prints must link its Black mug card to the Ceramic Mug and Black options.' );
}
$cf_demo_mega = get_page_by_path( 'home-demo-mega', OBJECT, 'blocks' );
$cf_demo_menu = $cf_home_demo ? (int) get_post_meta( $cf_home_demo->ID, '_cf_home_demo_menu', true ) : 0;
$cf_demo_menu_items = $cf_demo_menu ? wp_get_nav_menu_items( $cf_demo_menu ) : array();
$cf_expect( $cf_demo_mega && $cf_demo_menu_items && $cf_demo_mega->ID === (int) get_post_meta( $cf_demo_menu_items[0]->ID, '_menu_item_block', true ) && ! in_array( $cf_demo_menu, array_map( 'intval', get_nav_menu_locations() ), true ), 'Demo mega menu must be assigned only on Home Demo.' );
$cf_expect( $cf_home_demo && $cf_demo_hero && 0 === strpos( $cf_home_demo->post_content, $cf_demo_hero_shortcode ) && false === strpos( $cf_home_demo->post_content, '{{' ), 'Home Demo must start with its own hero and resolve all placeholders.' );
$cf_home_content = get_post_field( 'post_content', (int) get_option( 'page_on_front' ), 'raw' );
if ( $cf_home_demo && has_shortcode( $cf_home_demo->post_content, 'cf_ticker' ) ) {
	$cf_ticker = cf_home_demo_ticker_section( $cf_home_demo->post_content );
	$cf_expect( has_shortcode( $cf_ticker, 'cf_ticker' ) && false !== strpos( do_shortcode( $cf_ticker ), 'cf-ticker__track' ), 'Home Demo must locate and render its existing marquee for the after-header hook.' );
}
if ( $cf_home_demo && md5( $cf_home_demo->post_content ) === get_post_meta( $cf_home_demo->ID, '_cf_seed_hash', true ) ) {
	$cf_expect( ! has_shortcode( $cf_home_demo->post_content, 'cf_color_nav' ) && false === strpos( $cf_home_demo->post_content, 'class="cf-colors"' ), 'Home Demo must omit the Shop by Colour section.' );
	$cf_expect( $cf_demo_discover && $cf_demo_closing && false !== strpos( $cf_home_demo->post_content, "$cf_demo_discover_shortcode\n\n$cf_demo_closing_shortcode" ) && false === strpos( $cf_home_content, $cf_demo_discover_shortcode ), 'The Discover Prints block must appear before the closing block on Home Demo only.' );
}
if ( $cf_home_demo && 1 === preg_match_all( '~\[section\s+class="cf-hero"(?:\s[^\]]*)?\].*?\[/section\]~s', $cf_home_content ) ) {
	$cf_expect( false === strpos( $cf_home_demo->post_content, 'class="cf-hero"' ), 'Home Demo must replace the original hero.' );
} elseif ( $cf_home_demo && md5( $cf_home_demo->post_content ) === get_post_meta( $cf_home_demo->ID, '_cf_seed_hash', true ) ) {
	$cf_home_without_colours = preg_replace_callback( '/' . get_shortcode_regex( array( 'section' ) ) . '\s*/s', static function ( $section ) {
		$attributes = shortcode_parse_atts( $section[3] );
		return '' === $section[1] && '' === ( $section[6] ?? '' ) && isset( $section[5] ) && in_array( 'cf-colors', preg_split( '/\s+/', $attributes['class'] ?? '' ), true ) ? '' : $section[0];
	}, $cf_home_content );
	$cf_expect( $cf_demo_collections && $cf_demo_discover && $cf_demo_closing && sprintf( "%s\n\n[block id=\"%d\"]\n\n%s\n\n%s\n\n%s", $cf_demo_hero_shortcode, $cf_demo_collections->ID, ltrim( $cf_home_without_colours ), $cf_demo_discover_shortcode, $cf_demo_closing_shortcode ) === $cf_home_demo->post_content, 'Home Demo must keep the rest of the homepage body when it cannot identify the original hero.' );
}
$cf_expect( $cf_demo_footer && has_shortcode( $cf_demo_footer->post_content, 'cf_newsletter' ) && has_shortcode( $cf_demo_footer->post_content, 'ux_payment_icons' ), 'Home Demo footer must retain the newsletter and payment icons.' );
ob_start();
cf_home_demo_promises();
$cf_demo_promises = ob_get_clean();
$cf_expect( false !== strpos( $cf_demo_promises, esc_url( home_url( '/return-refund-policy/' ) ) . '">' . esc_html__( '60-day returns', 'comfa' ) . '</a>' ), 'Home Demo must advertise the 60-day returns policy.' );
if ( $cf_home_demo && $cf_demo_closing ) {
	$cf_original_query = $GLOBALS['wp_query'];
	$GLOBALS['wp_query'] = new WP_Query( array( 'page_id' => $cf_home_demo->ID ) );
	$cf_reviews_disabled = static function () { return 'no'; };
	add_filter( 'pre_option_woocommerce_enable_reviews', $cf_reviews_disabled );
	try {
		$cf_closing_html = do_shortcode( $cf_demo_closing->post_content );
		$cf_expect( false === strpos( $cf_closing_html, 'cf-demo-closing' ) && false !== strpos( $cf_closing_html, 'cf-demo-fit' ), 'Disabling WooCommerce reviews must hide the review section but keep the size guide CTA.' );
		$cf_expect( '' === do_shortcode( '[cf_home_demo_reviews]' ), 'The Home Demo reviews shortcode must be empty when WooCommerce reviews are disabled.' );
	} finally {
		remove_filter( 'pre_option_woocommerce_enable_reviews', $cf_reviews_disabled );
		$GLOBALS['wp_query'] = $cf_original_query;
	}
}
$cf_previous_product = $GLOBALS['product'] ?? null;
$GLOBALS['product'] = new WC_Product_Simple();
$GLOBALS['product']->set_price( '80' );
foreach ( array( array( 'min_amount', '75', true ), array( 'min_amount', '100', false ), array( 'coupon', '75', false ), array( 'both', '75', false ), array( 'either', '75', true ), array( '', '100', true ), array( null, '75', false ) ) as list( $cf_requires, $cf_minimum, $cf_show_badge ) ) {
	$cf_settings = static function () use ( $cf_requires, $cf_minimum ) {
		return array( 'requires' => $cf_requires, 'min_amount' => $cf_minimum );
	};
	$cf_methods = static function () use ( $cf_requires ) {
		return null === $cf_requires ? array() : array( new WC_Shipping_Free_Shipping( PHP_INT_MAX ) );
	};
	add_filter( 'pre_option_woocommerce_free_shipping_' . PHP_INT_MAX . '_settings', $cf_settings );
	add_filter( 'woocommerce_shipping_zone_shipping_methods', $cf_methods );
	ob_start();
	cf_demo_card_badges();
	$cf_badges = ob_get_clean();
	remove_filter( 'woocommerce_shipping_zone_shipping_methods', $cf_methods );
	remove_filter( 'pre_option_woocommerce_free_shipping_' . PHP_INT_MAX . '_settings', $cf_settings );
	$cf_expect( $cf_show_badge === ( false !== strpos( $cf_badges, 'cf-demo-card-badge--ship' ) ), 'Home Demo Free ship badge must honor the enabled US shipping rule: ' . var_export( $cf_requires, true ) . ' / ' . $cf_minimum );
}
$GLOBALS['product'] = $cf_previous_product;
$cf_regional_zone = new WC_Shipping_Zone();
$cf_regional_zone->set_zone_name( 'Comfa check: California' );
$cf_regional_zone->add_location( 'US:CA', 'state' );
$cf_regional_zone->save();
$cf_regional_minimum = null;
$cf_shipping_mode = 'all';
$cf_zone_methods = static function ( $methods, $raw, $classes, $zone ) use ( $cf_regional_zone, &$cf_regional_minimum ) {
	$minimum = $zone->get_id() === $cf_regional_zone->get_id() ? $cf_regional_minimum : '75';
	if ( null === $minimum ) {
		return array();
	}
	$method = new WC_Shipping_Free_Shipping( PHP_INT_MAX );
	$method->instance_settings = array( 'requires' => 'min_amount', 'min_amount' => $minimum );
	return array( $method );
};
$cf_ship_to_mode = static function () use ( &$cf_shipping_mode ) { return $cf_shipping_mode; };
$cf_ship_to_list = static function () { return array( 'CA' ); };
add_filter( 'woocommerce_shipping_zone_shipping_methods', $cf_zone_methods, 10, 4 );
add_filter( 'pre_option_woocommerce_ship_to_countries', $cf_ship_to_mode );
add_filter( 'pre_option_woocommerce_specific_ship_to_countries', $cf_ship_to_list );
try {
	$cf_expect( null === cf_demo_us_free_shipping_minimum(), 'A US state zone without free shipping must suppress the badge.' );
	$cf_regional_minimum = '100';
	$cf_expect( 100.0 === cf_demo_us_free_shipping_minimum(), 'The badge must use the highest minimum across US zones.' );
	$cf_shipping_mode = 'specific';
	$cf_expect( null === cf_demo_us_free_shipping_minimum(), 'Excluding the US from shipping destinations must suppress the badge.' );
	$cf_shipping_mode = 'disabled';
	$cf_expect( null === cf_demo_us_free_shipping_minimum(), 'Disabling shipping must suppress the badge.' );
} finally {
	remove_filter( 'pre_option_woocommerce_specific_ship_to_countries', $cf_ship_to_list );
	remove_filter( 'pre_option_woocommerce_ship_to_countries', $cf_ship_to_mode );
	remove_filter( 'woocommerce_shipping_zone_shipping_methods', $cf_zone_methods );
	$cf_regional_zone->delete( true );
}
if ( $cf_home_demo ) {
	$cf_home_password = get_post_field( 'post_password', (int) get_option( 'page_on_front' ), 'raw' );
	$cf_expect( '' === $cf_home_password || '' !== $cf_home_demo->post_password, 'Home Demo must be password-protected when the homepage is protected.' );
	$cf_expect( in_array( $cf_home_demo->ID, apply_filters( 'wp_list_pages_excludes', array() ), true ), 'Home Demo must be excluded from fallback page menus.' );
	$cf_expect( in_array( $cf_home_demo->ID, apply_filters( 'wp_sitemaps_posts_query_args', array( 'post__not_in' => array( 1 ) ), 'page' )['post__not_in'], true ), 'Home Demo must be excluded from the WordPress sitemap.' );
}
$cf_expect( (int) get_theme_mod( '404_block' ) === (int) get_page_by_path( 'page-404', OBJECT, 'blocks' )->ID, '404 UX Block is not assigned.' );
$cf_expect( (bool) get_theme_mod( 'smof_init' ), 'Flatsome Advanced options are not initialised; the first wp-admin visit would switch swatches and the 404 block off.' );
$cf_expect( (bool) get_theme_mod( 'cart_auto_refresh' ) && (bool) get_theme_mod( 'cart_sticky_sidebar' ), 'Flatsome cart options are not set.' );
$cf_checkout_page = get_post( wc_get_page_id( 'checkout' ) );
$cf_expect( $cf_checkout_page && 'publish' === $cf_checkout_page->post_status && has_shortcode( $cf_checkout_page->post_content, 'woocommerce_checkout' ), 'Classic WooCommerce checkout is not configured.' );
$cf_terms_page_id = wc_terms_and_conditions_page_id();
$cf_expect( $cf_terms_page_id && 'page' === get_post_type( $cf_terms_page_id ) && 'publish' === get_post_status( $cf_terms_page_id ), 'WooCommerce is not configured with a published terms page.' );
$cf_expect( (bool) get_theme_mod( 'swatches' ) && wc_get_attribute( get_theme_mod( 'swatches_box_attribute' ) ), 'Flatsome swatches are not configured.' );
foreach ( array( 'pa_pack' => 'ux_label', 'pa_color' => 'ux_color', 'pa_size' => 'ux_label', 'pa_style' => 'ux_image' ) as $cf_taxonomy => $cf_type ) {
	$cf_swatch = get_option( 'flatsome_product_attribute-' . wc_attribute_taxonomy_id_by_name( $cf_taxonomy ) );
	$cf_expect( 'pa_pack' === $cf_taxonomy || ! empty( $cf_swatch['swatch_size'] ), 'Flatsome swatch size is not set for ' . $cf_taxonomy );
	$cf_attribute = wc_get_attribute( wc_attribute_taxonomy_id_by_name( $cf_taxonomy ) );
	$cf_expect( $cf_attribute && $cf_type === $cf_attribute->type, $cf_taxonomy . ' is not a ' . $cf_type . ' swatch attribute.' );
}
$cf_expect( (bool) wc_get_coupon_id_by_code( 'HELLO10' ), 'Coupon HELLO10 is missing.' );
$cf_expect( false !== strpos( get_post_field( 'post_content', wc_get_page_id( 'cart' ) ), '[woocommerce_cart]' ), 'Cart page does not use the classic shortcode.' );

$cf_snow_day = wc_get_product( wc_get_product_id_by_sku( 'CF-SNOW-DAY-CLUB' ) );
if ( $cf_snow_day instanceof WC_Product_Variable && function_exists( 'cf_compact_variation_fields' ) ) {
	$cf_compacted = array();
	$cf_repeated  = 0;
	foreach ( array_slice( $cf_snow_day->get_children(), 0, 30 ) as $cf_child_id ) {
		$cf_full = $cf_snow_day->get_available_variation( $cf_child_id );
		if ( ! $cf_full ) {
			continue;
		}
		$cf_entry = cf_compact_variation_fields( $cf_full );
		foreach ( array( 'image', 'price_html' ) as $cf_field ) {
			if ( is_int( $cf_entry[ $cf_field ] ) ) {
				++$cf_repeated;
				$cf_entry[ $cf_field ] = $cf_compacted[ $cf_entry[ $cf_field ] ][ $cf_field ] ?? null;
			}
		}
		$cf_expect( $cf_entry === $cf_full, 'Compacted variation did not preserve the WooCommerce record: ' . $cf_child_id );
		$cf_compacted[ $cf_child_id ] = $cf_entry;
	}
	$cf_expect( $cf_repeated > 0, 'Snow Day Club did not compact any recurring image or price fields.' );
	cf_compact_variation_fields();
	$cf_expect( cf_compact_variation_fields( $cf_full ) === $cf_full, 'Variation references were not reset for the next form.' );
	cf_compact_variation_fields();
}

if ( $cf_failures ) {
	foreach ( $cf_failures as $cf_failure ) {
		WP_CLI::warning( $cf_failure );
	}
	WP_CLI::error( count( $cf_failures ) . ' check(s) failed.' );
}
WP_CLI::success( sprintf( 'Comfa demo verified: %d products with %d variations, %d print-to-order designs with %d variations, 13 UX Blocks, 12 pages, swatches, coupon and classic cart.', count( $cf_catalog['products'] ), $cf_variations, count( $cf_catalog['designs'] ), $cf_design_variations ) );
WP_CLI::success( sprintf( 'Comfa Wall Art verified: %d products, %d variations, artwork, specifications, swatches and filters.', count( $cf_wall_art['designs'] ), $cf_art_variations ) );
