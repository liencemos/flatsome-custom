<?php
/**
 * Keep the homepage concept isolated from the storefront.
 */

defined( 'ABSPATH' ) || exit;

function cf_home_demo_id() {
	$page = get_page_by_path( 'home-demo', OBJECT, 'page' );
	return $page && get_post_meta( $page->ID, '_cf_home_demo_footer', true ) ? $page->ID : 0;
}

function cf_is_home_demo() {
	return is_page( 'home-demo' ) && (int) get_queried_object_id() === cf_home_demo_id();
}

add_action(
	'flatsome_footer',
	function () {
		if ( cf_is_home_demo() ) {
			$block = (int) get_post_meta( get_queried_object_id(), '_cf_home_demo_footer', true );
			echo do_shortcode( '[block id="' . $block . '"]' );
		}
	},
	9
);

add_filter(
	'wp_robots',
	function ( $robots ) {
		if ( cf_is_home_demo() ) {
			unset( $robots['index'] );
			$robots['noindex'] = true;
		}
		return $robots;
	}
);

add_filter(
	'wp_sitemaps_posts_query_args',
	function ( $query, $type ) {
		if ( 'page' === $type && ( $id = cf_home_demo_id() ) ) {
			$query['post__not_in']   = (array) ( $query['post__not_in'] ?? array() );
			$query['post__not_in'][] = $id;
		}
		return $query;
	},
	10,
	2
);

add_filter(
	'wp_list_pages_excludes',
	function ( $excluded ) {
		if ( ( $id = cf_home_demo_id() ) ) {
			$excluded[] = $id;
		}
		return $excluded;
	}
);
