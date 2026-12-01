<?php
/**
 * Shop and category pages: collection banner, sub-collection tiles and toolbar.
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'wp',
	function () {
		if ( ! function_exists( 'is_woocommerce' ) || ! ( is_shop() || is_product_taxonomy() ) ) {
			return;
		}
		// Replace Flatsome's title bar with the collection banner; keep its filter button and controls.
		remove_action( 'flatsome_after_header', 'flatsome_category_header' );
		remove_action( 'woocommerce_archive_description', 'woocommerce_taxonomy_archive_description', 10 );
		add_action( 'flatsome_after_header', 'gl_collection_banner', 20 );
		add_action( 'woocommerce_before_shop_loop', 'gl_archive_toolbar', 5 );
	}
);

function gl_collection_banner() {
	$term     = is_product_taxonomy() ? get_queried_object() : null;
	$title    = $term ? $term->name : ( is_search() ? sprintf( /* translators: %s: search term. */ __( 'Results for “%s”', 'grainline' ), get_search_query() ) : __( 'Shop All', 'grainline' ) );
	$children = array();
	$parent   = 0;
	if ( $term && 'product_cat' === $term->taxonomy ) {
		$parent = $term->term_id;
	}
	if ( ! $term || 'product_cat' === $term->taxonomy ) {
		$children = get_terms(
			array(
				'taxonomy'   => 'product_cat',
				'parent'     => $parent,
				'hide_empty' => true,
				'exclude'    => array( (int) get_option( 'default_product_cat' ) ),
				'number'     => 4,
			)
		);
		if ( is_wp_error( $children ) ) {
			$children = array();
		}
	}
	echo '<div class="gl-collection-banner"><div class="container">';
	echo '<nav class="gl-crumbs" aria-label="' . esc_attr__( 'Breadcrumb', 'grainline' ) . '">';
	echo '<a href="' . esc_url( wc_get_page_permalink( 'shop' ) ) . '">' . esc_html__( 'Shop', 'grainline' ) . '</a>';
	if ( $term && 'product_cat' === $term->taxonomy ) {
		foreach ( array_reverse( get_ancestors( $term->term_id, 'product_cat' ) ) as $ancestor_id ) {
			$ancestor = get_term( $ancestor_id, 'product_cat' );
			if ( $ancestor && ! is_wp_error( $ancestor ) ) {
				echo ' / <a href="' . esc_url( get_term_link( $ancestor ) ) . '">' . esc_html( $ancestor->name ) . '</a>';
			}
		}
	}
	echo '</nav>';
	echo '<h1 class="gl-collection-title">' . esc_html( $title ) . '</h1>';
	if ( $term && '' !== $term->description && ! $children ) {
		echo '<div class="gl-collection-intro">' . wp_kses_post( wpautop( $term->description ) ) . '</div>';
	}
	if ( $children ) {
		echo '<ul class="gl-subcollections">';
		foreach ( $children as $child ) {
			$image_id = (int) get_term_meta( $child->term_id, 'thumbnail_id', true );
			echo '<li><a href="' . esc_url( get_term_link( $child ) ) . '">';
			echo $image_id ? wp_get_attachment_image( $image_id, 'woocommerce_thumbnail', false, array( 'loading' => 'eager' ) ) : wc_placeholder_img( 'woocommerce_thumbnail' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			echo '<strong>' . esc_html( $child->name ) . '</strong>';
			if ( '' !== $child->description ) {
				echo '<span>' . esc_html( wp_strip_all_tags( $child->description ) ) . '</span>';
			}
			echo '</a></li>';
		}
		echo '</ul>';
	}
	echo '</div></div>';
}

function gl_archive_toolbar() {
	// Flatsome sets the loop up inside the title bar this theme replaces.
	wc_setup_loop();
	if ( ! wc_get_loop_prop( 'is_paginated' ) || ! woocommerce_products_will_display() ) {
		return;
	}
	$total = (int) wc_get_loop_prop( 'total' );
	echo '<div class="gl-toolbar">';
	/* translators: %s: number of products. */
	echo '<p class="gl-toolbar__count">' . esc_html( sprintf( _n( '%s Item', '%s Items', $total, 'grainline' ), number_format_i18n( $total ) ) ) . '</p>';
	wc_get_template_part( 'loop/filter-button' );
	echo '<div class="gl-toolbar__sort">';
	woocommerce_catalog_ordering();
	echo '</div></div>';
}

// Cards show the lowest (default pack) price. WooCommerce sorts "high to low", filters and sizes the price slider by the highest variation price.
if ( ! is_admin() ) {
	add_filter(
		'posts_clauses',
		function ( $clauses ) {
			foreach ( array( 'where', 'orderby' ) as $part ) {
				$clauses[ $part ] = str_replace( 'wc_product_meta_lookup.max_price', 'wc_product_meta_lookup.min_price', $clauses[ $part ] );
			}
			return $clauses;
		},
		20
	);
	add_filter(
		'woocommerce_price_filter_sql',
		function ( $sql ) {
			return str_replace( 'MAX( max_price )', 'MAX( min_price )', $sql );
		}
	);
}
