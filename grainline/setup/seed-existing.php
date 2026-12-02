<?php
/**
 * Existing-store storefront content. Loaded by seed.php in no-sample mode.
 */

defined( 'ABSPATH' ) || exit;

function gl_seed_live_post( $type, $slug, $title, $content, $extra = array() ) {
	$slug = 'grainline-' . $slug;
	$existing = get_posts( array( 'post_type' => $type, 'name' => $slug, 'post_status' => 'any', 'posts_per_page' => 1 ) );
	if ( $existing && ( ! get_post_meta( $existing[0]->ID, '_gl_seed_hash', true ) || 'publish' !== $existing[0]->post_status ) ) {
		WP_CLI::error( 'Cannot use reserved ' . $type . ' slug: ' . $slug );
	}
	$id = gl_seed_post( $type, $slug, $title, $content, $extra );
	update_post_meta( $id, '_gl_existing_content', 1 );
	return $id;
}

$gl_shop = wc_get_page_permalink( 'shop' );
$gl_shop_id = wc_get_page_id( 'shop' );
if ( $gl_shop_id > 0 && 'page' === get_option( 'show_on_front' ) && $gl_shop_id === (int) get_option( 'page_on_front' ) && $gl_shop === home_url( '/' ) ) {
	$gl_shop = _get_page_link( $gl_shop_id );
}
$gl_departments = get_terms( array( 'taxonomy' => 'product_cat', 'parent' => 0, 'hide_empty' => true, 'pad_counts' => true ) );
if ( is_wp_error( $gl_departments ) ) {
	WP_CLI::error( $gl_departments );
}

$gl_department_links = array();
foreach ( $gl_departments as $gl_term ) {
	$gl_url = get_term_link( $gl_term );
	if ( ! is_wp_error( $gl_url ) ) {
		$gl_department_links[ $gl_term->slug ] = array( $gl_term->name, $gl_url );
	}
}
$gl_context = array(
	'blocks' => array(),
	'urls' => array(
		'/shop/'       => $gl_shop,
		'/cart/'       => wc_get_page_permalink( 'cart' ),
		'/checkout/'   => wc_get_page_permalink( 'checkout' ),
		'/my-account/' => wc_get_page_permalink( 'myaccount' ),
	),
	'html' => array(),
);
$gl_context['html']['departments'] = '';
foreach ( $gl_department_links as list( $gl_label, $gl_url ) ) {
	$gl_context['html']['departments'] .= '<li><a href="' . esc_url( $gl_url ) . '">' . esc_html( $gl_label ) . '</a></li>';
}
$gl_ux = GL_SEED_DIR . 'ux-builder/';
$gl_live = $gl_ux . 'existing/';
$gl_pages = array( 'help' => 'Grainline Help', 'home' => 'Grainline Home' );
foreach ( $gl_pages as $gl_slug => $gl_title ) {
	$gl_content = gl_seed_render( (string) file_get_contents( $gl_live . $gl_slug . '.txt' ), $gl_context );
	$gl_id = gl_seed_live_post( 'page', $gl_slug, $gl_title, $gl_content, array( 'template' => 'page-blank.php' ) );
	$gl_context['urls'][ '/' . $gl_slug . '/' ] = get_permalink( $gl_id );
	if ( 'home' === $gl_slug ) {
		$gl_home = $gl_id;
	}
}

$gl_sources = array(
	'footer'     => array( 'Grainline Footer', $gl_live . 'footer.txt' ),
	'pdp-story'  => array( 'Grainline Product Story', $gl_live . 'pdp-story.txt' ),
	'pdp-layout' => array( 'Grainline Product Layout', $gl_ux . 'blocks/pdp-layout.txt' ),
	'marketplace-layout' => array( 'Marketplace Product Layout', $gl_ux . 'blocks/marketplace-layout.txt' ),
	'page-404'   => array( 'Grainline 404 Page', $gl_ux . 'blocks/page-404.txt' ),
	'bag-empty'  => array( 'Grainline Empty Bag', $gl_ux . 'blocks/bag-empty.txt' ),
);
foreach ( $gl_sources as $gl_slug => list( $gl_title, $gl_file ) ) {
	$gl_source = (string) file_get_contents( $gl_file );
	if ( 'pdp-layout' === $gl_slug ) {
		$gl_source = preg_replace( '~^\[gl_pdp_promo\].*\R|^\[gl_delivery_notice\b.*\R|^\[ux_text\]\R<p class="gl-pdp-payment">.*\R\[/ux_text\]\R~m', '', $gl_source );
		$gl_source = str_replace( array( 'Printed to order', 'US delivery', 'We print it to order', 'Original artwork, made after you order.', 'How does made to order work?', 'We print the design after you order. Your delivery options are shown at checkout.', 'Use the Size Guide next to the size choices, or check the listed dimensions for wall art.' ), array( 'Product options', 'Delivery at checkout', 'We prepare your order', 'Your order is prepared for dispatch.', 'Where can I see delivery options?', 'Delivery options are shown at checkout.', 'Check the product options and description for dimensions or sizing.' ), $gl_source );
	}
	if ( 'marketplace-layout' === $gl_slug ) {
		$gl_source = preg_replace( '~^\[gl_pdp_promo\].*\R|^\[gl_delivery_notice\s+tone="orange".*\R~m', '', $gl_source );
		$gl_source = str_replace( 'Shipped within <strong>72 business hours</strong> • United States', 'See available delivery methods and estimates at checkout.', $gl_source );
	}
	$gl_context['blocks'][ $gl_slug ] = gl_seed_live_post( 'blocks', $gl_slug, $gl_title, gl_seed_render( $gl_source, $gl_context ) );
}

$gl_menu_name = 'Grainline Existing Store';
$gl_menu = wp_get_nav_menu_object( $gl_menu_name );
$gl_menu_id = $gl_menu ? (int) $gl_menu->term_id : wp_create_nav_menu( $gl_menu_name );
if ( is_wp_error( $gl_menu_id ) ) {
	WP_CLI::error( $gl_menu_id );
}
if ( ! wp_get_nav_menu_items( $gl_menu_id ) ) {
	$gl_links = array_merge( array( array( 'Shop', $gl_shop ) ), array_values( $gl_department_links ), array( array( 'Help', $gl_context['urls']['/help/'] ) ) );
	foreach ( $gl_links as $gl_index => list( $gl_label, $gl_url ) ) {
		$gl_item = wp_update_nav_menu_item( $gl_menu_id, 0, array( 'menu-item-title' => $gl_label, 'menu-item-url' => $gl_url, 'menu-item-status' => 'publish', 'menu-item-type' => 'custom', 'menu-item-position' => $gl_index + 1 ) );
		if ( is_wp_error( $gl_item ) ) {
			WP_CLI::error( $gl_item );
		}
	}
}
$gl_locations = get_theme_mod( 'nav_menu_locations', array() );
$gl_locations['primary'] = $gl_menu_id;
$gl_locations['primary_mobile'] = $gl_menu_id;
set_theme_mod( 'nav_menu_locations', $gl_locations );
gl_seed_theme_mods( $gl_context['blocks'], wc_attribute_taxonomy_id_by_name( 'pa_color' ), array(
	'smof_init' => get_theme_mod( 'smof_init' ) ?: gmdate( 'r' ),
	'html_cart_sidebar' => '',
) );

update_option( 'gl_existing_store', 1, false );
update_option( 'show_on_front', 'page' );
update_option( 'page_on_front', $gl_home );
WP_CLI::success( sprintf( 'Grainline existing store seeded: %d UX Blocks, %d pages, %d existing departments; no sample catalog or commerce settings written.', count( $gl_context['blocks'] ), count( $gl_pages ), count( $gl_department_links ) ) );
