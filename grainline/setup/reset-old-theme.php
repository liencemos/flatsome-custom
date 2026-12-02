<?php
/**
 * Preview or remove a legacy Flatsome stylesheet's settings and product layouts.
 * wp eval-file reset-old-theme.php OLD_STYLESHEET [-- --apply]
 */

defined( 'ABSPATH' ) || exit;

$gl_old_stylesheet = $args[0] ?? '';
$gl_apply = '--apply' === ( $args[1] ?? '' );
if ( ! preg_match( '/^[a-zA-Z0-9_-]+$/D', $gl_old_stylesheet ) || count( $args ) > ( $gl_apply ? 2 : 1 ) ) {
	WP_CLI::error( 'Usage: wp eval-file reset-old-theme.php OLD_STYLESHEET [-- --apply]' );
}
if ( in_array( $gl_old_stylesheet, array( get_stylesheet(), 'grainline-child' ), true ) ) {
	WP_CLI::error( 'Activate Grainline before resetting an inactive legacy Flatsome theme.' );
}
$gl_theme = wp_get_theme( $gl_old_stylesheet );
if ( ! $gl_theme->exists() || 'flatsome' !== $gl_theme->get_template() || ! function_exists( 'flatsome_get_block_id' ) ) {
	WP_CLI::error( 'The legacy theme must be an installed Flatsome stylesheet, and Flatsome must be loaded.' );
}

$gl_option = 'theme_mods_' . $gl_old_stylesheet;
$gl_mods = get_option( $gl_option, false );
if ( is_array( $gl_mods ) ) {
	$gl_locations = array_keys( (array) ( $gl_mods['nav_menu_locations'] ?? array() ) );
	WP_CLI::log( sprintf( '%s %s (%d settings); menu locations: %s. Menu objects are retained.', $gl_apply ? 'Clear' : 'Would clear', $gl_option, count( $gl_mods ), implode( ', ', $gl_locations ) ?: 'none' ) );
} else {
	WP_CLI::log( 'No legacy theme settings found for ' . $gl_old_stylesheet . '.' );
}

global $wpdb;
$gl_layouts = 0;
$gl_after_id = 0;
do {
	$gl_rows = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT m.meta_id, m.post_id, m.meta_value FROM {$wpdb->postmeta} m
			INNER JOIN {$wpdb->posts} p ON p.ID = m.post_id
			WHERE m.meta_key = %s AND p.post_type = 'product' AND m.meta_id > %d
			ORDER BY m.meta_id LIMIT 200",
			'wc_productdata_options',
			$gl_after_id
		)
	);
	foreach ( $gl_rows as $gl_row ) {
		$gl_after_id = (int) $gl_row->meta_id;
		$gl_fields = maybe_unserialize( $gl_row->meta_value );
		$gl_layout = $gl_fields[0]['_product_block'] ?? '';
		if ( ! is_scalar( $gl_layout ) || ! $gl_layout ) {
			continue;
		}
		$gl_block_id = flatsome_get_block_id( $gl_layout );
		$gl_block = $gl_block_id ? get_post( $gl_block_id ) : null;
		if ( ! $gl_block || 'blocks' !== $gl_block->post_type ) {
			WP_CLI::warning( sprintf( 'Product #%d: unresolved layout; left unchanged.', $gl_row->post_id ) );
			continue;
		}
		if ( str_contains( $gl_block->post_content, 'gl-pdp-layout' ) || ( in_array( $gl_block->post_name, array( 'pdp-layout', 'grainline-pdp-layout' ), true ) && get_post_meta( $gl_block->ID, '_gl_seed_hash', true ) ) ) {
			continue;
		}
		++$gl_layouts;
		WP_CLI::log( sprintf( '%s product #%d layout: block #%d (%s).', $gl_apply ? 'Clear' : 'Would clear', $gl_row->post_id, $gl_block->ID, $gl_block->post_name ) );
		if ( $gl_apply ) {
			unset( $gl_fields[0]['_product_block'] );
			if ( ! update_metadata_by_mid( 'post', $gl_after_id, wp_slash( $gl_fields ) ) ) {
				WP_CLI::error( 'Unable to clear product layout for product #' . $gl_row->post_id . '.' );
			}
		}
	}
} while ( count( $gl_rows ) === 200 );

if ( $gl_apply && is_array( $gl_mods ) && ! delete_option( $gl_option ) ) {
	WP_CLI::error( 'Unable to clear ' . $gl_option . '.' );
}
WP_CLI::success( $gl_apply ? "Cleared legacy settings and $gl_layouts product layout assignments." : "Dry run: $gl_layouts product layout assignments match; nothing changed." );
