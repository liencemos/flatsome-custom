<?php
/**
 * Refresh only release content in a storefront that already uses Grainline.
 */

defined( 'ABSPATH' ) || exit;

$gl_templates = array(
	'pdp-story'          => array( 'blocks', 'Product Story', 'blocks/pdp-story.txt' ),
	'pdp-layout'         => array( 'blocks', 'Grainline Product Layout', 'blocks/pdp-layout.txt' ),
	'footer'             => array( 'blocks', 'Footer', 'blocks/footer.txt' ),
	'marketplace-layout' => array( 'blocks', 'Marketplace Product Layout', 'blocks/marketplace-layout.txt' ),
	'tee-layout'         => array( 'blocks', 'Tee Product Layout', 'blocks/tee-layout.txt' ),
	'home'               => array( 'page', 'Home', 'home.txt' ),
);
$gl_sources = array();
foreach ( $gl_templates as $gl_slug => list( , , $gl_file ) ) {
	$gl_source = file_get_contents( dirname( __DIR__ ) . '/ux-builder/' . $gl_file );
	if ( false === $gl_source || '' === trim( $gl_source ) ) {
		WP_CLI::error( "Missing release template: $gl_file" );
	}
	$gl_sources[ $gl_slug ] = $gl_source;
}

$gl_context = array( 'ids' => array( 'featured' => array() ), 'blocks' => array(), 'urls' => array(), 'brand' => $gl_brand, 'contact_domain' => $gl_contact_domain );
$gl_designs = array_column( $gl_catalog['designs'], null, 'slug' );
foreach ( $gl_designs as $gl_slug => $gl_design ) {
	if ( empty( $gl_design['featured'] ) ) {
		continue;
	}
	$gl_id = wc_get_product_id_by_sku( 'GL-' . strtoupper( $gl_slug ) );
	if ( $gl_id && 'publish' === get_post_status( $gl_id ) ) {
		$gl_context['ids']['featured'][] = $gl_id;
	}
}
$gl_missing_theme_tags = array();
foreach ( array_keys( $gl_catalog['home_themes'] ) as $gl_slug ) {
	$gl_term = get_term_by( 'slug', $gl_slug, 'product_tag' );
	$gl_url  = $gl_term ? get_term_link( $gl_term ) : false;
	if ( is_string( $gl_url ) ) {
		$gl_context['urls'][ "/product-tag/$gl_slug/" ] = $gl_url;
	} else {
		$gl_missing_theme_tags[] = $gl_slug;
	}
}

foreach ( $gl_templates as $gl_slug => list( $gl_type, $gl_title ) ) {
	$gl_post = get_page_by_path( $gl_slug, OBJECT, $gl_type );
	if ( ( ! $gl_post && ! in_array( $gl_slug, array( 'marketplace-layout', 'tee-layout' ), true ) ) ||
		( 'home' === $gl_slug && (int) get_option( 'page_on_front' ) !== (int) $gl_post->ID ) ||
		( 'pdp-layout' === $gl_slug && empty( $gl_context['blocks']['pdp-story'] ) ) ) {
		WP_CLI::warning( "Skipped $gl_type $gl_slug: missing target or prerequisite." );
		continue;
	}
	if ( $gl_post && 'publish' !== $gl_post->post_status ) {
		WP_CLI::warning( "Skipped unpublished $gl_type: $gl_slug" );
		continue;
	}
	if ( $gl_post ) {
		$gl_context['blocks'][ $gl_slug ] = $gl_post->ID;
		$gl_hash = get_post_meta( $gl_post->ID, '_gl_seed_hash', true );
		if ( ! $gl_hash || $gl_hash !== md5( $gl_post->post_content ) ) {
			WP_CLI::log( 'Kept ' . ( $gl_hash ? 'edited' : 'untracked' ) . " $gl_type: $gl_slug" );
			continue;
		}
	}
	if ( 'home' === $gl_slug && $gl_missing_theme_tags ) {
		WP_CLI::warning( 'Skipped Home: missing product-tag archives: ' . implode( ', ', $gl_missing_theme_tags ) . '.' );
		continue;
	}
	preg_match_all( '/\{\{(?:img|src):([^}]+)\}\}/', $gl_sources[ $gl_slug ], $gl_assets );
	foreach ( array_unique( $gl_assets[1] ) as $gl_asset ) {
		if ( ! gl_seed_asset( $gl_asset ) ) {
			WP_CLI::warning( "Skipped $gl_type $gl_slug: missing asset $gl_asset." );
			continue 2;
		}
	}
	$gl_content = gl_seed_render( $gl_sources[ $gl_slug ], $gl_context );
	$gl_id = gl_seed_post( $gl_type, $gl_slug, $gl_title, $gl_content, array( 'require_seed_hash' => true ) );
	$gl_context['blocks'][ $gl_slug ] = $gl_id;
	if ( ! $gl_post || $gl_content !== $gl_post->post_content ) {
		WP_CLI::log( "Refreshed $gl_type: $gl_slug (#$gl_id)" );
	}
}

foreach ( $gl_catalog['marketplace_examples'] as $gl_slug => $gl_example ) {
	$gl_post    = get_page_by_path( $gl_slug, OBJECT, 'product' );
	$gl_product = $gl_post && 'publish' === $gl_post->post_status ? wc_get_product( $gl_post->ID ) : false;
	$gl_hat     = ! empty( $gl_example['shopify_id'] );
	if ( ! $gl_product || ( $gl_hat
		? ( 'thegoodshirts.com' !== $gl_product->get_meta( '_gl_shopify_host' ) || $gl_example['shopify_id'] !== (string) $gl_product->get_meta( '_gl_shopify_product_id' ) )
		: 'GL-' . strtoupper( $gl_slug ) !== $gl_product->get_sku() ) ) {
		WP_CLI::warning( "Skipped product $gl_slug: no matching published demo product." );
		continue;
	}
	$gl_original = $gl_hat ? $gl_example['original_sha256'] : hash( 'sha256', '<p>' . esc_html( $gl_designs[ $gl_slug ]['highlight'] ) . '</p>' );
	$gl_before   = $gl_product->get_description( 'edit' );
	$gl_desc_hash = $gl_product->get_meta( '_gl_market_description_hash', true, 'edit' );
	if ( hash( 'sha256', $gl_before ) !== ( $gl_desc_hash ?: $gl_original ) ) {
		WP_CLI::log( "Kept edited product description: $gl_slug" );
	}
	$gl_had_specs = $gl_product->meta_exists( '_gl_market_specs' );
	gl_seed_marketplace_example( $gl_product, $gl_example, $gl_original );
	if ( $gl_before !== $gl_product->get_description( 'edit' ) ) {
		$gl_product->save();
		WP_CLI::log( "Refreshed product description: $gl_slug" );
	} elseif ( ! $gl_had_specs ) {
		$gl_product->save_meta_data();
	}
	if ( ! $gl_had_specs ) {
		WP_CLI::log( "Added product specifications: $gl_slug" );
	}
	$gl_market_id = $gl_context['blocks']['marketplace-layout'] ?? 0;
	if ( ! $gl_market_id ) {
		continue;
	}
	$gl_fields = get_post_meta( $gl_post->ID, 'wc_productdata_options', true );
	if ( '' === $gl_fields ) {
		$gl_fields = array();
	}
	if ( ! is_array( $gl_fields ) || ( isset( $gl_fields[0] ) && ! is_array( $gl_fields[0] ) ) ) {
		WP_CLI::warning( "Skipped unrecognized product layout metadata: $gl_slug" );
		continue;
	}
	if ( array_key_exists( '_product_block', $gl_fields[0] ?? array() ) || metadata_exists( 'post', $gl_post->ID, '_gl_pdp_layout_seeded' ) ) {
		WP_CLI::log( "Kept existing product layout choice: $gl_slug" );
		continue;
	}
	$gl_fields[0]['_product_block'] = $gl_market_id;
	update_post_meta( $gl_post->ID, 'wc_productdata_options', $gl_fields );
	add_post_meta( $gl_post->ID, '_gl_pdp_layout_seeded', 1, true );
	WP_CLI::log( "Assigned Marketplace layout: $gl_slug (#{$gl_post->ID})" );
}

WP_CLI::success( 'Grainline content-only update completed; sample reviews and store settings were not seeded.' );
