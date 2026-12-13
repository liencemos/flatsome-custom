<?php
/**
 * Verify the installed Grainline demo. Run with WP-CLI eval-file.
 */
defined( 'ABSPATH' ) || exit;

function gl_demo_expect( $condition, $description ) {
	if ( ! $condition ) {
		WP_CLI::error( $description );
	}
}

function gl_demo_check_accordion( $content, $panels = null, $open = null ) {
	$markup = new WP_HTML_Tag_Processor( do_shortcode( $content ) );
	gl_demo_expect( $markup->next_tag( array( 'class_name' => 'gl-accordion' ) ), 'Missing Grainline accordion.' );
	$name = null;
	$count = 0;
	$open_count = 0;
	while ( $markup->next_tag( array( 'tag_name' => 'DETAILS', 'class_name' => 'gl-accordion__item' ) ) ) {
		$group = $markup->get_attribute( 'name' );
		$name = $name ?? $group;
		gl_demo_expect( is_string( $group ) && '' !== $group && $name === $group && true === $markup->get_attribute( 'data-module-accordion' ), 'Accordion panels must share a native group.' );
		$count++;
		$open_count += (int) ( true === $markup->get_attribute( 'open' ) );
		gl_demo_expect( $markup->next_tag() && 'SUMMARY' === $markup->get_tag(), 'Accordion panel is missing its summary.' );
	}
	gl_demo_expect( null === $panels ? $count > 0 : $panels === $count, 'Incorrect accordion panel count.' );
	gl_demo_expect( null === $open ? $open_count <= 1 : $open === $open_count, 'Incorrect accordion initial state.' );
}

function gl_demo_check_page_accordions( $content ) {
	preg_match_all( '/\[gl_accordion\b[^\]]*\].*?\[\/gl_accordion\]/s', $content, $accordions );
	gl_demo_expect( ! empty( $accordions[0] ), 'Missing Grainline accordion shortcode.' );
	foreach ( $accordions[0] as $accordion ) {
		gl_demo_check_accordion( $accordion );
	}
}

gl_demo_expect( 'grainline-child' === get_stylesheet() && 'flatsome' === get_template(), 'Active theme is not Grainline + Flatsome.' );
$gl_cart_icon = get_flatsome_icon( 'icon-shopping-basket', null, array( 'data-icon-label' => 0 ) );
gl_demo_expect( str_contains( $gl_cart_icon, 'Cart, 0 items' ) && str_contains( $gl_cart_icon, '<svg' ), 'The empty header cart needs a bag icon and accessible count.' );
$gl_cart_icon = get_flatsome_icon( 'icon-shopping-basket', null, array( 'data-icon-label' => 1 ) );
gl_demo_expect( str_contains( $gl_cart_icon, 'Cart, 1 item<' ) && str_contains( $gl_cart_icon, '>1</text>' ), 'The filled header cart needs a matching visual and accessible count.' );
gl_demo_expect( ! str_contains( get_flatsome_icon( 'icon-shopping-cart' ), 'gl-header-cart-icon' ), 'Unlabeled shopping icons outside the header must remain unchanged.' );
$gl_account_icon = get_flatsome_icon( 'icon-user' );
gl_demo_expect( str_contains( $gl_account_icon, 'gl-header-account-icon' ) && str_contains( $gl_account_icon, 'aria-hidden="true"' ), 'The header account needs a decorative outline icon.' );
$gl_mobile_mods = array( 'header_mobile_elements_right' => array( 'search', 'cart' ) );
$gl_mobile_fixture = static function () use ( &$gl_mobile_mods ) { return $gl_mobile_mods; };
$gl_mobile_mods_filter = 'pre_option_theme_mods_' . get_stylesheet();
add_filter( $gl_mobile_mods_filter, $gl_mobile_fixture );
gl_demo_expect( array( 'search', 'account', 'cart' ) === get_theme_mod( 'header_mobile_elements_right' ), 'Add Account next to Cart when no mobile row has Account.' );
foreach ( array( 'left', 'right', 'top', 'bottom' ) as $gl_row ) {
	$gl_key = 'header_mobile_elements_' . $gl_row;
	$gl_original = $gl_mobile_mods[ $gl_key ] ?? array();
	$gl_mobile_mods[ $gl_key ] = array_merge( array( 'account' ), $gl_original );
	gl_demo_expect( $gl_mobile_mods['header_mobile_elements_right'] === get_theme_mod( 'header_mobile_elements_right' ), 'Keep the existing Account placement in Mobile ' . $gl_row . '.' );
	$gl_mobile_mods[ $gl_key ] = $gl_original;
}
$gl_mobile_mods['header_mobile_elements_right'] = array( 'search' );
gl_demo_expect( array( 'search' ) === get_theme_mod( 'header_mobile_elements_right' ), 'Do not insert Account into a mobile right row without Cart.' );
remove_filter( $gl_mobile_mods_filter, $gl_mobile_fixture );
ob_start();
get_template_part( 'template-parts/header/partials/element-search' );
$gl_search = new WP_HTML_Tag_Processor( ob_get_clean() );
gl_demo_expect( $gl_search->next_tag( 'A' ) && __( 'Search', 'woocommerce' ) === $gl_search->get_attribute( 'aria-label' ) && in_array( $gl_search->get_attribute( 'aria-controls' ), array( 'search-lightbox', 'ux-search-dropdown' ), true ), 'The header search needs its accessible Flatsome trigger.' );
gl_demo_expect( $gl_search->next_tag( array( 'class_name' => 'gl-header-search-icon' ) ) && $gl_search->next_tag( 'SVG' ) && 'true' === $gl_search->get_attribute( 'aria-hidden' ), 'The header search needs a decorative outline icon.' );
gl_demo_expect( shortcode_exists( 'gl_ticker' ) && shortcode_exists( 'gl_trust_badges' ), 'Missing illustrated ticker or trust badge shortcode.' );
gl_demo_expect( '' === do_shortcode( '[gl_ticker]' ) && '' === do_shortcode( '[gl_trust_badges]' ), 'Empty ticker and trust badges must not output wrappers.' );
$gl_ticker_image = get_posts( array( 'post_type' => 'attachment', 'post_status' => 'inherit', 'posts_per_page' => 1, 'meta_key' => '_gl_seed_asset', 'meta_value' => 'ticker-artwork.webp', 'fields' => 'ids' ) );
gl_demo_expect( ! empty( $gl_ticker_image[0] ), 'Missing seeded ticker illustration.' );
$gl_ticker = do_shortcode( '[gl_ticker phrase_1="Original artwork" image_1="' . (int) $gl_ticker_image[0] . '"]' );
gl_demo_expect( str_contains( $gl_ticker, 'gl-ticker__icon' ) && str_contains( $gl_ticker, 'alt=""' ) && str_contains( $gl_ticker, 'Original artwork' ), 'Ticker must render an illustration alongside readable text.' );
$gl_ticker_fallback = do_shortcode( '[gl_ticker phrase_1="<b>Test</b>" image_1="0"]' );
gl_demo_expect( str_contains( $gl_ticker_fallback, 'gl-ticker__spark' ) && str_contains( $gl_ticker_fallback, '&lt;b&gt;Test&lt;/b&gt;' ), 'Ticker must handle an invalid image and escape slogan text.' );
gl_demo_expect( str_contains( do_shortcode( '[gl_ticker text="Legacy slogan"]' ), 'Legacy slogan' ), 'Existing text-only tickers must still render.' );
$gl_trust = do_shortcode( '[gl_trust_badges checkout="Secure checkout" delivery="Delivery options"]' );
gl_demo_expect( 2 === substr_count( $gl_trust, '<li>' ) && 2 === substr_count( $gl_trust, '<svg' ) && str_contains( $gl_trust, 'Secure checkout' ), 'Trust badges must render the configured labels and decorative icons only.' );
WP_CLI::log( 'Illustrated ticker, legacy slogans, empty items, invalid image fallback and trust badges verified.' );
if ( '0' === ( $args[0] ?? '1' ) ) {
	gl_demo_expect( (bool) get_option( 'gl_existing_store' ), 'Existing-store mode was not enabled.' );
	foreach ( array( 'home', 'help' ) as $gl_slug ) {
		$gl_page = get_page_by_path( 'grainline-' . $gl_slug, OBJECT, 'page' );
		gl_demo_expect( $gl_page && 'publish' === $gl_page->post_status && ! str_contains( $gl_page->post_content, '{{' ), 'Invalid existing-store page: ' . $gl_slug );
		if ( 'home' === $gl_slug ) {
			gl_demo_expect( 'page' === get_option( 'show_on_front' ) && $gl_page->ID === (int) get_option( 'page_on_front' ), 'Existing-store home is not the front page.' );
		}
	}
	foreach ( array( 'footer', 'pdp-story', 'pdp-layout', 'marketplace-layout', 'page-404', 'bag-empty' ) as $gl_slug ) {
		$gl_block = get_page_by_path( 'grainline-' . $gl_slug, OBJECT, 'blocks' );
		gl_demo_expect( $gl_block && 'publish' === $gl_block->post_status && ! str_contains( $gl_block->post_content, '{{' ), 'Invalid existing-store UX Block: ' . $gl_slug );
		if ( 'footer' === $gl_slug ) {
			gl_demo_expect( $gl_block->ID === (int) get_theme_mod( 'footer_block' ), 'Existing-store footer is not assigned.' );
			gl_demo_check_page_accordions( $gl_block->post_content );
		}
		if ( 'marketplace-layout' === $gl_slug && get_post_meta( $gl_block->ID, '_gl_seed_hash', true ) === md5( $gl_block->post_content ) ) {
			gl_demo_expect( ! has_shortcode( $gl_block->post_content, 'gl_pdp_promo' ) && ! str_contains( $gl_block->post_content, '72 business hours' ) && ! str_contains( $gl_block->post_content, 'December 19th' ), 'Existing-store Marketplace layout should not seed demo delivery offers.' );
		}
	}
	$gl_menu = wp_get_nav_menu_object( 'Grainline Existing Store' );
	$gl_locations = get_nav_menu_locations();
	gl_demo_expect( $gl_menu && (int) ( $gl_locations['primary'] ?? 0 ) === (int) $gl_menu->term_id && (int) ( $gl_locations['primary_mobile'] ?? 0 ) === (int) $gl_menu->term_id, 'Existing-store primary menus are not assigned.' );
	WP_CLI::success( 'Grainline existing-store checks passed: home, UX Blocks, footer and menus; sample product and commerce checks skipped.' );
	return;
}
gl_demo_expect( 'USD' === get_option( 'woocommerce_currency' ) && 'US:NY' === get_option( 'woocommerce_default_country' ), 'Store currency or country mismatch.' );
gl_demo_expect( '/%postname%/' === get_option( 'permalink_structure' ), 'Permalink mismatch.' );
gl_demo_expect( get_theme_mod( 'smof_init' ) && get_theme_mod( 'swatches' ) && ! get_theme_mod( 'disable_quick_view' ), 'Flatsome commerce options were not applied.' );
gl_demo_expect( get_theme_mod( 'cart_auto_refresh' ) && get_theme_mod( 'cart_sticky_sidebar' ), 'Cart options were not applied.' );
gl_demo_expect( 2 === (int) get_theme_mod( 'category_row_count_mobile' ) && 2 === (int) get_theme_mod( 'related_products_pr_row_mobile' ), 'Mobile product grids must have two columns.' );
gl_demo_expect( shortcode_exists( 'gl_accordion' ) && shortcode_exists( 'gl_accordion_item' ), 'Missing accordion shortcodes.' );
gl_demo_check_accordion( '[gl_accordion][/gl_accordion]', 0, 0 );
gl_demo_check_accordion( '[gl_accordion][gl_accordion_item title="One" open="true"]First[/gl_accordion_item][gl_accordion_item title="Two" open="true"]Second[/gl_accordion_item][/gl_accordion]', 2, 1 );

$gl_catalog = json_decode( (string) file_get_contents( __DIR__ . '/catalog.json' ), true );
gl_demo_expect( ! empty( $gl_catalog['designs'] ), 'Missing or invalid demo catalog.' );
$gl_attributes = array_column( wc_get_attribute_taxonomies(), 'attribute_type', 'attribute_name' );
foreach ( array( 'style' => 'ux_image', 'color' => 'ux_color', 'size' => 'ux_label' ) as $gl_name => $gl_type ) {
	gl_demo_expect( ( $gl_attributes[ $gl_name ] ?? '' ) === $gl_type, 'Wrong swatch type: ' . $gl_name );
}
foreach ( $gl_catalog['categories'] as $gl_slug => $gl_category ) {
	$gl_parent = get_term_by( 'slug', $gl_slug, 'product_cat' );
	gl_demo_expect( $gl_parent && ! $gl_parent->parent, 'Missing department: ' . $gl_slug );
	foreach ( $gl_category['children'] as $gl_key => $gl_unused ) {
		$gl_child = get_term_by( 'slug', $gl_key, 'product_cat' );
		gl_demo_expect( $gl_child && (int) $gl_parent->term_id === (int) $gl_child->parent, 'Missing or misplaced collection: ' . $gl_key );
	}
}
foreach ( $gl_catalog['designs'] as $gl_design ) {
	$gl_product = wc_get_product( wc_get_product_id_by_sku( 'GL-' . strtoupper( $gl_design['slug'] ) ) );
	gl_demo_expect( $gl_product instanceof WC_Product_Variable && 'publish' === $gl_product->get_status(), 'Missing variable product: ' . $gl_design['slug'] );
	gl_demo_expect( wp_attachment_is_image( $gl_product->get_image_id() ) && $gl_product->get_gallery_image_ids(), 'Missing product image or gallery: ' . $gl_design['slug'] );
	$gl_expected = array();
	$gl_tee = 'tee-layout' === ( $gl_design['layout'] ?? '' );
	if ( $gl_tee ) {
		gl_demo_expect( array( 'pa_color', 'pa_size' ) === array_keys( $gl_product->get_variation_attributes() ), 'Tee demo must offer only Color and Size.' );
		$gl_style_terms = wp_get_object_terms( $gl_product->get_id(), 'pa_style', array( 'fields' => 'slugs' ) );
		gl_demo_expect( $gl_design['styles'] === $gl_style_terms, 'Tee demo must keep its Style taxonomy terms for layered navigation.' );
	}
	foreach ( $gl_design['styles'] as $gl_style ) {
		$gl_spec = $gl_catalog['styles'][ $gl_style ];
		$gl_term = get_term_by( 'slug', $gl_style, 'pa_style' );
		gl_demo_expect( $gl_term && wp_attachment_is_image( (int) get_term_meta( $gl_term->term_id, 'ux_image', true ) ), 'Missing style image: ' . $gl_style );
		foreach ( $gl_spec['colors'] as $gl_color ) {
			foreach ( $gl_spec['size_limits'][ $gl_color ] ?? $gl_spec['sizes'] as $gl_size ) {
				$gl_key = implode( '/', array( $gl_tee ? '' : $gl_style, $gl_color, sanitize_title( $gl_size ) ) );
				$gl_expected[ $gl_key ] = wc_format_decimal( $gl_spec['price'] + ( $gl_spec['size_extra'][ $gl_size ] ?? 0 ), 2 );
			}
		}
	}
	$gl_seen = array();
	$gl_default_matches = 0;
	foreach ( $gl_product->get_children() as $gl_id ) {
		$gl_variation = wc_get_product( $gl_id );
		if ( ! $gl_variation || 'publish' !== $gl_variation->get_status() ) {
			continue;
		}
		$gl_options = $gl_variation->get_attributes();
		if ( $gl_tee ) {
			gl_demo_expect( 2 === count( $gl_options ) && isset( $gl_options['pa_color'], $gl_options['pa_size'] ), 'Tee variations must match the two visible options.' );
		}
		$gl_key = implode( '/', array( $gl_options['pa_style'] ?? '', $gl_options['pa_color'] ?? 'artwork', $gl_options['pa_size'] ?? '' ) );
		gl_demo_expect( isset( $gl_expected[ $gl_key ] ) && ! isset( $gl_seen[ $gl_key ] ), 'Invalid or duplicate variation: ' . $gl_key );
		gl_demo_expect( $gl_expected[ $gl_key ] === wc_format_decimal( $gl_variation->get_regular_price(), 2 ) && wp_attachment_is_image( $gl_variation->get_image_id() ), 'Wrong price or image: ' . $gl_key );
		$gl_seen[ $gl_key ] = true;
		$gl_default_matches += $gl_product->get_default_attributes() == $gl_options ? 1 : 0;
	}
	gl_demo_expect( count( $gl_expected ) === count( $gl_seen ) && 1 === $gl_default_matches, 'Incomplete variation matrix or invalid default: ' . $gl_design['slug'] );
	$gl_card_price = gl_price_line( $gl_product, true );
	gl_demo_expect(
		str_contains( $gl_card_price, wc_price( $gl_product->get_variation_price( 'min', true ) ) ) &&
		( min( $gl_expected ) !== max( $gl_expected ) ) === str_contains( $gl_card_price, 'gl-price__from' ),
		'Card price does not match the variation minimum: ' . $gl_design['slug']
	);
	WP_CLI::log( sprintf( '%s: %d variations', $gl_design['name'], count( $gl_seen ) ) );
}
gl_demo_expect( '' === gl_price_line( new WC_Product_Variable(), true ), 'An unpriced variable product must not show a card price.' );
$gl_hoodie = wc_get_product( wc_get_product_id_by_sku( 'GL-NIGHT-SHIFT-HOODIE' ) );
ob_start();
wc_dropdown_variation_attribute_options(
	array(
		'options'   => $gl_hoodie->get_variation_attributes()['pa_color'],
		'attribute' => 'pa_color',
		'product'   => $gl_hoodie,
	)
);
$gl_color_swatches = new WP_HTML_Tag_Processor( ob_get_clean() );
$gl_color_count = 0;
while ( $gl_color_swatches->next_tag( array( 'class_name' => 'ux-swatch--color' ) ) ) {
	$gl_color_count++;
	$gl_color_name = (string) $gl_color_swatches->get_attribute( 'data-name' );
	gl_demo_expect(
		'radio' === $gl_color_swatches->get_attribute( 'role' ) &&
		'' !== $gl_color_name &&
		$gl_color_name === $gl_color_swatches->get_attribute( 'aria-label' ),
		'Flatsome color radios must have accessible term names.'
	);
}
gl_demo_expect( $gl_color_count > 0, 'No Flatsome color radios were rendered.' );

$gl_import_sample = new WC_Product_Variable();
$gl_import_sample->update_meta_data( '_gl_shopify_product_id', '123' );
$gl_import_color = new WP_Term( (object) array( 'term_id' => 0, 'slug' => 'navy-khaki', 'name' => 'Navy/Khaki', 'description' => '' ) );
$gl_import_swatch = new WP_HTML_Tag_Processor(
	apply_filters( 'flatsome_swatch_html', '', $gl_import_color, 'ux_color', array(
		'product' => $gl_import_sample,
		'attribute' => 'pa_color',
		'selected' => 'navy-khaki',
		'swatches' => array( 'use_variation_image' => false ),
	) )
);
gl_demo_expect(
	$gl_import_swatch->next_tag( array( 'class_name' => 'ux-swatch--label' ) ) &&
	'Navy/Khaki' === $gl_import_swatch->get_attribute( 'data-name' ) &&
	'true' === $gl_import_swatch->get_attribute( 'aria-checked' ),
	'An imported color without a hex value must render as a selectable label.'
);

global $post, $product;
$gl_previous_post = $post;
$gl_previous_product = $product;
$product = clone $gl_hoodie;
$post = clone get_post( $product->get_id() );
$post->post_content = '[gallery ids="' . (int) $product->get_image_id() . '"]';
$product->set_description( $post->post_content );
setup_postdata( $post );
ob_start();
gl_product_info_card();
$gl_product_info = ob_get_clean();
$post = $gl_previous_post;
$product = $gl_previous_product;
wp_reset_postdata();
gl_demo_expect(
	1 === preg_match_all( '/class=[\'"]gallery\s/', $gl_product_info ) && ! str_contains( $gl_product_info, '[gallery' ),
	'Details & Care must render the product description gallery exactly once.'
);
WP_CLI::log( 'Details & Care rendered the product description gallery exactly once.' );

foreach ( array( 'footer', 'mega-apparel', 'mega-wall-art', 'pdp-story', 'pdp-layout', 'marketplace-layout', 'tee-layout', 'page-404', 'bag-empty' ) as $gl_slug ) {
	$gl_block = get_page_by_path( $gl_slug, OBJECT, 'blocks' );
	gl_demo_expect( $gl_block && 'publish' === $gl_block->post_status && str_contains( $gl_block->post_content, '[section' ) && ! str_contains( $gl_block->post_content, '{{' ), 'Invalid UX Block: ' . $gl_slug );
	if ( in_array( $gl_slug, array( 'footer', 'page-404' ), true ) ) {
		gl_demo_expect( (int) get_theme_mod( 'footer' === $gl_slug ? 'footer_block' : '404_block' ) === $gl_block->ID, 'Unassigned UX Block: ' . $gl_slug );
	}
	if ( 'footer' === $gl_slug ) {
		gl_demo_check_page_accordions( $gl_block->post_content );
	}
	if ( 'pdp-layout' === $gl_slug ) {
		$gl_layout_id = $gl_block->ID;
		if ( get_post_meta( $gl_layout_id, '_gl_seed_hash', true ) === md5( $gl_block->post_content ) ) {
			foreach ( array( 'ux_product_gallery', 'ux_product_breadcrumbs', 'ux_product_title', 'gl_pdp_rating', 'ux_product_price', 'ux_product_add_to_cart', 'gl_pdp_jump', 'gl_pdp_promo', 'gl_pdp_reassurance', 'gl_delivery_notice', 'gl_pdp_details', 'gl_pdp_reviews', 'ux_product_related' ) as $gl_tag ) {
				gl_demo_expect( has_shortcode( $gl_block->post_content, $gl_tag ), 'Missing product-layout element: ' . $gl_tag );
			}
			gl_demo_check_page_accordions( $gl_block->post_content );
		}
	}
	if ( 'marketplace-layout' === $gl_slug ) {
		$gl_market_id = $gl_block->ID;
		if ( get_post_meta( $gl_market_id, '_gl_seed_hash', true ) === md5( $gl_block->post_content ) ) {
			foreach ( array( 'ux_product_gallery', 'ux_product_add_to_cart', 'gl_pdp_promo', 'gl_pdp_reassurance', 'gl_delivery_notice', 'gl_market_description', 'gl_market_specs', 'gl_market_reviews', 'gl_market_products', 'gl_market_help', 'gl_store_reviews' ) as $gl_tag ) {
				gl_demo_expect( shortcode_exists( $gl_tag ) && has_shortcode( $gl_block->post_content, $gl_tag ), 'Missing Marketplace layout element: ' . $gl_tag );
			}
		}
	}
	if ( 'tee-layout' === $gl_slug ) {
		$gl_tee_id = $gl_block->ID;
		if ( get_post_meta( $gl_tee_id, '_gl_seed_hash', true ) === md5( $gl_block->post_content ) ) {
			$gl_cursor = -1;
			foreach ( array( 'ux_product_gallery', 'ux_product_title', 'ux_product_price', 'ux_product_add_to_cart', 'gl_tee_shipping', 'gl_tee_description', 'gl_tee_share', 'gl_tee_trust', 'gl_tee_related', 'gl_tee_reviews' ) as $gl_tag ) {
				$gl_index = strpos( $gl_block->post_content, '[' . $gl_tag );
				gl_demo_expect( shortcode_exists( $gl_tag ) && false !== $gl_index && $gl_index > $gl_cursor, 'Missing or misplaced Tee layout element: ' . $gl_tag );
				$gl_cursor = $gl_index;
			}
		}
	}
}
$gl_demo_tee = get_page_by_path( 'little-orbit-tee', OBJECT, 'product' );
gl_demo_expect( $gl_demo_tee && metadata_exists( 'post', $gl_demo_tee->ID, '_gl_pdp_layout_seeded' ), 'Missing Tee layout seed state.' );
$gl_old_product = $GLOBALS['product'] ?? null;
$GLOBALS['product'] = wc_get_product( $gl_demo_tee->ID );
if ( $gl_tee_id === (int) flatsome_get_single_product_block( $GLOBALS['product'] ) ) {
	gl_demo_expect( $gl_tee_id === (int) ( flatsome_product_block( $gl_demo_tee->ID )['id'] ?? 0 ), 'Flatsome did not resolve the Tee product layout.' );
}
gl_demo_expect( str_contains( gl_tee_description(), 'bright planet' ), 'Tee description must display product copy.' );
$gl_tee_product = $GLOBALS['product'];
$GLOBALS['product'] = clone $gl_tee_product;
$GLOBALS['product']->set_description( '[gallery ids="' . (int) $gl_tee_product->get_image_id() . '"]' );
$gl_tee_copy = gl_tee_description();
$GLOBALS['product'] = $gl_tee_product;
gl_demo_expect(
	1 === preg_match_all( '/class=[\'"]gallery\s/', $gl_tee_copy ) && ! str_contains( $gl_tee_copy, '[gallery' ) && str_contains( $gl_tee_copy, 'bright planet' ),
	'Tee description must render the long-description gallery once alongside the short description.'
);
WP_CLI::log( 'Tee description rendered the product gallery exactly once.' );
$gl_share = new WP_HTML_Tag_Processor( gl_tee_share() );
foreach ( array( 'https://www.facebook.com/', 'https://pinterest.com/', 'https://www.reddit.com/', 'https://bsky.app/', 'https://www.threads.net/', 'mailto:' ) as $gl_share_prefix ) {
	gl_demo_expect( $gl_share->next_tag( 'A' ) && str_starts_with( $gl_share->get_attribute( 'href' ), $gl_share_prefix ) && $gl_share->get_attribute( 'aria-label' ), 'Missing accessible Tee share destination: ' . $gl_share_prefix );
}
gl_demo_expect( $gl_share->next_tag( 'BUTTON' ) && get_permalink( $gl_demo_tee->ID ) === $gl_share->get_attribute( 'data-copy-link' ), 'Copy link needs the canonical product URL.' );
gl_demo_expect( str_contains( gl_tee_region_text( 'CA' ), 'Canada' ) && '' === gl_tee_region_text( '' ) && '' === gl_tee_region_text( 'ZZ' ), 'Region labels require a known country name.' );
$GLOBALS['product'] = new WC_Product_Simple();
gl_demo_expect( '' === gl_tee_description() && '' === gl_tee_share(), 'Empty product content must not render Tee description or share wrappers.' );
gl_demo_expect( '' === do_shortcode( '[gl_tee_reviews]' ) && '' === do_shortcode( '[gl_market_reviews]' ) && '' === gl_tee_related( array() ), 'Product reviews and Tee recommendations must not render outside a product.' );
$GLOBALS['product'] = $gl_old_product;
$gl_tee_samples = get_comments( array( 'post_id' => $gl_demo_tee->ID, 'type' => 'review', 'status' => 'approve', 'meta_key' => '_gl_tee_demo_review' ) );
gl_demo_expect( '' === gl_sample_review_list( $gl_demo_tee->ID ), 'Tee demo reviews should not be duplicated in the separate sample panel.' );
if ( in_array( wp_parse_url( home_url(), PHP_URL_HOST ), array( 'localhost', '127.0.0.1', '[::1]' ), true ) ) {
	$gl_tee_sample_ratings = array_map( static fn( $review ) => (int) get_comment_meta( $review->comment_ID, 'rating', true ), $gl_tee_samples );
	sort( $gl_tee_sample_ratings );
	gl_demo_expect( array( 1, 2, 2, 3, 3, 4, 4, 4, 5, 5, 5, 5 ) === $gl_tee_sample_ratings, 'Tee previews must have twelve approved WooCommerce sample reviews.' );
	gl_demo_expect( wc_get_product( $gl_demo_tee->ID )->get_review_count() >= 12, 'WooCommerce must count the seeded Tee reviews.' );
	$gl_review_lock = static fn() => true;
	add_filter( 'post_password_required', $gl_review_lock );
	$gl_locked_review_count = gl_review_numbers( $gl_demo_tee->ID )['count'];
	remove_filter( 'post_password_required', $gl_review_lock );
	gl_demo_expect( 0 === $gl_locked_review_count && gl_review_numbers( $gl_demo_tee->ID )['count'] >= 12, 'Product review totals must respect the current password access check.' );
	$gl_insights = gl_product_review_insights( $gl_tee_samples );
	gl_demo_expect( 11 === $gl_insights['answered'] && 8 === $gl_insights['recommend'], 'Tee recommendations must count both answers and skip the unanswered fixture.' );
	gl_demo_expect( $gl_insights['favorable']['rating'] >= 4 && $gl_insights['critical']['rating'] <= 3, 'Helpful cards must select from their respective rating groups.' );
	WP_CLI::log( 'Tee demo has twelve native reviews, recommendations and helpful fixtures.' );
} else {
	gl_demo_expect( ! $gl_tee_samples, 'Tee sample reviews must never be seeded on the public storefront.' );
}
$gl_review_empty = gl_product_review_insights( array() );
gl_demo_expect( 0 === $gl_review_empty['answered'] && ! $gl_review_empty['favorable'] && ! $gl_review_empty['critical'], 'No reviews must not generate recommendations or helpful cards.' );
$gl_tote = get_page_by_path( 'market-loop-tote', OBJECT, 'product' );
gl_demo_expect( $gl_tote && metadata_exists( 'post', $gl_tote->ID, '_gl_pdp_layout_seeded' ), 'Missing Marketplace layout seed state: market-loop-tote' );
$gl_previous_product = $GLOBALS['product'] ?? null;
$gl_tote_product = wc_get_product( $gl_tote->ID );
$GLOBALS['product'] = $gl_tote_product;
$gl_copy_html = gl_market_description();
$GLOBALS['product'] = $gl_tote_product;
$gl_spec_html = gl_market_specs();
foreach ( array_filter( array( $gl_copy_html, $gl_spec_html ) ) as $gl_html ) {
	gl_demo_expect( 1 === preg_match( '/aria-controls="([^"]+)"[^>]*data-less=/', $gl_html, $gl_control ) && str_contains( $gl_html, 'id="' . $gl_control[1] . '"' ), 'Marketplace disclosure does not point to its content.' );
}
gl_demo_expect( str_contains( $gl_spec_html, 'gl-market-spec-search' ) && str_contains( $gl_spec_html, 'GL-MARKET-LOOP-TOTE' ), 'Marketplace specs lack searchable stock information.' );
$gl_hash = $gl_tote_product->get_meta( '_gl_market_description_hash' );
if ( hash( 'sha256', $gl_tote_product->get_description( 'edit' ) ) === $gl_hash ) {
	gl_demo_expect( str_contains( $gl_copy_html, '<ul>' ) && str_word_count( wp_strip_all_tags( $gl_copy_html ) ) >= 400, 'Marketplace sample description must have long copy and an advantages list.' );
}
$GLOBALS['product'] = new WC_Product_Simple();
gl_demo_expect( '' === gl_market_description() && '' === gl_market_specs(), 'Empty Marketplace description/specs should not render headings or controls.' );
$GLOBALS['product'] = $gl_previous_product;
$gl_saved = flatsome_get_single_product_block( wc_get_product( $gl_tote->ID ) );
if ( $gl_market_id === (int) $gl_saved ) {
	gl_demo_expect( $gl_market_id === (int) ( flatsome_product_block( $gl_tote->ID )['id'] ?? 0 ), 'Flatsome did not resolve the seeded Marketplace layout.' );
}
$gl_metrics = gl_store_review_data();
gl_demo_expect( 5 === count( $gl_metrics['histogram'] ) && $gl_metrics['rated'] === array_sum( $gl_metrics['histogram'] ), 'Storewide review histogram does not reconcile.' );
if ( $gl_tee_samples ) {
	$gl_sample_ids = wp_list_pluck( $gl_tee_samples, 'comment_ID' );
	$gl_store_ids = gl_review_ids( 0, 'newest', $gl_metrics['count'] + count( $gl_sample_ids ) );
	gl_demo_expect( count( $gl_store_ids ) === $gl_metrics['count'] && ! array_intersect( $gl_sample_ids, $gl_store_ids ), 'Storewide review totals must exclude the native Tee samples.' );
	gl_demo_expect( ! array_intersect( $gl_sample_ids, $gl_metrics['latest'] ), 'Storewide latest reviews must exclude the native Tee samples.' );
}
gl_demo_expect( ! empty( get_option( 'gl_demo_reviews' )[ $gl_tote->ID ] ) && str_contains( gl_sample_review_list( $gl_tote->ID ), 'not customer feedback' ), 'Sample review fixtures must be separate and labeled.' );
gl_demo_expect( '' === gl_sample_review_list( PHP_INT_MAX ), 'Products without sample reviews should not show a sample panel.' );
WP_CLI::log( 'Marketplace elements, review statistics and sample review labels verified.' );
foreach ( array( 'switchback-tee', 'high-desert-print' ) as $gl_slug ) {
	$gl_demo_product = get_page_by_path( $gl_slug, OBJECT, 'product' );
	gl_demo_expect( $gl_demo_product && metadata_exists( 'post', $gl_demo_product->ID, '_gl_pdp_layout_seeded' ), 'Missing product-layout seed state: ' . $gl_slug );
	$gl_layout = flatsome_product_block( $gl_demo_product->ID );
	$gl_saved = flatsome_get_single_product_block( wc_get_product( $gl_demo_product->ID ) );
	if ( (int) $gl_saved === $gl_layout_id ) {
		gl_demo_expect( (int) ( $gl_layout['id'] ?? 0 ) === $gl_layout_id && 'single' === $gl_layout['scope'], 'Flatsome did not resolve the seeded product layout: ' . $gl_slug );
		WP_CLI::log( 'Grainline product layout assigned: ' . $gl_slug );
	} else {
		WP_CLI::log( 'Merchant product layout preserved: ' . $gl_slug );
	}
}
gl_demo_expect( ( flatsome_product_block( $gl_hoodie->get_id() )['id'] ?? null ) != $gl_layout_id || (int) flatsome_get_single_product_block( $gl_hoodie ) === $gl_layout_id, 'Grainline product layout leaked onto the default PDP.' );
gl_demo_expect( '<div class="gl-delivery-notice gl-delivery-notice--orange"><div><strong>Notice</strong></div></div>' === do_shortcode( '[gl_delivery_notice tone="orange"]<strong>Notice</strong>[/gl_delivery_notice]' ), 'Delivery notice should render its tone and bold content.' );
gl_demo_expect( '' === do_shortcode( '[gl_delivery_notice][/gl_delivery_notice]' ), 'Empty delivery notice should not render.' );
gl_demo_expect( '' === do_shortcode( '[gl_delivery_notice cutoff="2000-01-01"]Expired[/gl_delivery_notice]' ), 'Expired delivery notice should not render.' );
foreach ( array( 'home', 'our-story', 'help', 'shipping-returns', 'size-guide', 'contact', 'privacy-policy', 'terms-of-service', 'return-refund-policy', 'dmca', 'ip-claim' ) as $gl_slug ) {
	$gl_page = get_page_by_path( $gl_slug, OBJECT, 'page' );
	gl_demo_expect( $gl_page && 'publish' === $gl_page->post_status && str_contains( $gl_page->post_content, '[section' ) && ! str_contains( $gl_page->post_content, '{{' ), 'Invalid UX Builder page: ' . $gl_slug );
	if ( in_array( $gl_slug, array( 'home', 'help', 'size-guide' ), true ) ) {
		gl_demo_check_page_accordions( $gl_page->post_content );
	}
	if ( 'home' === $gl_slug ) {
		gl_demo_expect( 'page' === get_option( 'show_on_front' ) && (int) get_option( 'page_on_front' ) === $gl_page->ID, 'Home is not the front page.' );
		if ( get_post_meta( $gl_page->ID, '_gl_seed_hash', true ) === md5( $gl_page->post_content ) ) {
			$gl_home_catalog = json_decode( (string) file_get_contents( __DIR__ . '/catalog.json' ), true );
			foreach ( $gl_home_catalog['home_themes'] as $gl_theme_slug => $gl_theme ) {
				$gl_theme_term = get_term_by( 'slug', $gl_theme_slug, 'product_tag' );
				gl_demo_expect( $gl_theme_term && str_contains( $gl_page->post_content, esc_url( get_term_link( $gl_theme_term ) ) ), 'Home theme card is missing its tag archive: ' . $gl_theme_slug );
				foreach ( $gl_theme['products'] as $gl_product_slug ) {
					$gl_theme_product = wc_get_product_id_by_sku( 'GL-' . strtoupper( $gl_product_slug ) );
					gl_demo_expect( $gl_theme_product && has_term( $gl_theme_term->term_id, 'product_tag', $gl_theme_product ), 'Missing theme assignment: ' . $gl_product_slug );
				}
			}
			gl_demo_expect( str_contains( $gl_page->post_content, 'products="8" orderby="date" order="DESC"' ), 'New arrivals must query the current catalog by date.' );
			WP_CLI::log( 'Home theme archives, product tags, and dynamic new arrivals verified.' );
			gl_demo_expect( 1 === preg_match( '/class="gl-department-tiles"\](.*?)\[\/row\]/s', $gl_page->post_content, $gl_department_row ) && 5 === substr_count( $gl_department_row[1], '[ux_banner ' ), 'Home must have five department tiles in one row.' );
			gl_demo_expect( 1 === preg_match( '/class="gl-home-section gl-home-gifts".*?\](.*?)\[\/section\]/s', $gl_page->post_content, $gl_gift_section ), 'Home gift banners are missing.' );
			$gl_shop_url = esc_url( home_url( '/' . get_page_uri( wc_get_page_id( 'shop' ) ) . '/' ) );
			foreach ( array( 15, 25, 50, 75 ) as $gl_gift_limit ) {
				gl_demo_expect( str_contains( $gl_gift_section[1], 'link="' . $gl_shop_url . '?max_price=' . $gl_gift_limit . '"' ), 'Home gift banner is missing its shop price filter: ' . $gl_gift_limit );
			}
			WP_CLI::log( 'Home department tiles and all four gift links verified.' );
		}
	}
}
foreach ( array( 'cart', 'checkout' ) as $gl_slug ) {
	gl_demo_expect( has_shortcode( get_post_field( 'post_content', wc_get_page_id( $gl_slug ) ), 'woocommerce_' . $gl_slug ), 'Missing classic WooCommerce ' . $gl_slug );
}
gl_demo_expect( 10.0 === (float) ( new WC_Coupon( 'HELLO10' ) )->get_amount(), 'Demo coupon mismatch.' );
$gl_zone = WC_Shipping_Zones::get_zone_matching_package( array( 'destination' => array( 'country' => 'US', 'state' => 'NY', 'postcode' => '10001' ) ) );
$gl_rates = wp_list_pluck( $gl_zone->get_shipping_methods( true ), 'id' );
gl_demo_expect( in_array( 'flat_rate', $gl_rates, true ) && in_array( 'free_shipping', $gl_rates, true ), 'Demo US shipping methods missing.' );
WP_CLI::success( 'Grainline demo checks passed: variations, swatches, media, departments, UX Builder, and commerce settings.' );
