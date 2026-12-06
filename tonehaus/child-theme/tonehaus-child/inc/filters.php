<?php
/**
 * Shop sidebar "Refine Your Search": availability, category, brand, price range and rating filters with counts.
 * Brand and availability use th_brand / th_avail; price and rating reuse WooCommerce's min_price, max_price and rating_filter.
 */

defined( 'ABSPATH' ) || exit;

function th_filter_list( $key ) {
	if ( empty( $_GET[ $key ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return array();
	}
	return array_values( array_filter( array_map( 'sanitize_title', explode( ',', (string) wp_unslash( $_GET[ $key ] ) ) ) ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitize_title keeps percent-encoded slugs that sanitize_text_field would strip. // phpcs:ignore WordPress.Security.NonceVerification.Recommended
}

// The custom price form submits both bounds; WooCommerce reads an empty max_price as 0 and matches nothing.
add_action(
	'init',
	function () {
		foreach ( array( 'min_price', 'max_price' ) as $key ) {
			if ( isset( $_GET[ $key ] ) && '' === trim( (string) $_GET[ $key ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput
				unset( $_GET[ $key ], $_REQUEST[ $key ] );
			}
		}
	}
);

add_action(
	'woocommerce_product_query',
	function ( $q ) {
		$brands = th_filter_list( 'th_brand' );
		if ( $brands && taxonomy_exists( 'product_brand' ) ) {
			$tax   = (array) $q->get( 'tax_query' );
			$tax[] = array( 'taxonomy' => 'product_brand', 'field' => 'slug', 'terms' => $brands );
			$q->set( 'tax_query', $tax );
		}
		$avail = th_filter_list( 'th_avail' );
		if ( in_array( 'instock', $avail, true ) ) {
			$meta   = (array) $q->get( 'meta_query' );
			$meta[] = array( 'key' => '_stock_status', 'value' => 'instock' );
			$q->set( 'meta_query', $meta );
		}
		if ( in_array( 'sale', $avail, true ) ) {
			$sale = wc_get_product_ids_on_sale();
			$in   = (array) $q->get( 'post__in' );
			$ids  = $in ? array_intersect( $in, $sale ) : $sale;
			$q->set( 'post__in', $ids ? array_values( $ids ) : array( 0 ) );
		}
	}
);

function th_filter_current() {
	$out = array();
	foreach ( array( 'th_brand', 'th_avail', 'min_price', 'max_price', 'rating_filter', 'orderby' ) as $key ) {
		if ( isset( $_GET[ $key ] ) && '' !== $_GET[ $key ] ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$out[ $key ] = in_array( $key, array( 'th_brand', 'th_avail', 'rating_filter' ), true ) ? implode( ',', th_filter_list( $key ) ) : sanitize_text_field( wp_unslash( $_GET[ $key ] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		}
	}
	return $out;
}

function th_filter_base_url() {
	if ( is_product_taxonomy() ) {
		$link = get_term_link( get_queried_object() );
		if ( ! is_wp_error( $link ) ) {
			return $link;
		}
	}
	return wc_get_page_permalink( 'shop' );
}

/**
 * Archive URL with the current filters plus $changes (an empty value drops that filter); paging always resets.
 */
function th_filter_url( $changes ) {
	$args = array_filter(
		array_merge( th_filter_current(), $changes ),
		function ( $value ) {
			return '' !== $value && null !== $value;
		}
	);
	return add_query_arg( array_map( 'rawurlencode', $args ), th_filter_base_url() );
}

function th_filter_toggle_url( $key, $value ) {
	$list = th_filter_list( $key );
	$list = in_array( $value, $list, true ) ? array_diff( $list, array( $value ) ) : array_merge( $list, array( $value ) );
	return th_filter_url( array( $key => implode( ',', $list ) ) );
}

/**
 * Products in the current archive before filtering, used for option counts.
 */
function th_filter_base_ids() {
	static $ids = null;
	if ( null === $ids ) {
		$hidden = array( 'exclude-from-catalog' );
		if ( 'yes' === get_option( 'woocommerce_hide_out_of_stock_items' ) ) {
			$hidden[] = 'outofstock';
		}
		$tax = array( array( 'taxonomy' => 'product_visibility', 'field' => 'name', 'terms' => $hidden, 'operator' => 'NOT IN' ) );
		if ( is_product_taxonomy() ) {
			$term  = get_queried_object();
			$tax[] = array( 'taxonomy' => $term->taxonomy, 'field' => 'term_id', 'terms' => $term->term_id );
		}
		$ids = get_posts( array( 'post_type' => 'product', 'post_status' => 'publish', 'fields' => 'ids', 'posts_per_page' => -1, 'no_found_rows' => true, 'tax_query' => $tax ) ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
	}
	return $ids;
}

function th_filter_lookup() {
	global $wpdb;
	$ids = array_map( 'absint', th_filter_base_ids() );
	if ( ! $ids ) {
		return array();
	}
	return $wpdb->get_results( "SELECT product_id, min_price, max_price, stock_status, average_rating FROM {$wpdb->wc_product_meta_lookup} WHERE product_id IN (" . implode( ',', $ids ) . ')' ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery
}

function th_filter_option( $url, $label, $count, $on, $radio = false ) {
	return '<li><a class="th-refine__opt' . ( $on ? ' is-on' : '' ) . ( $radio ? ' is-radio' : '' ) . '" href="' . esc_url( $url ) . '" rel="nofollow" aria-pressed="' . ( $on ? 'true' : 'false' ) . '"><span class="th-refine__box" aria-hidden="true"></span><span class="th-refine__label">' . $label . '</span> <span class="th-refine__count">(' . (int) $count . ')</span></a></li>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}

function th_filter_group( $title, $items, $open = true ) {
	if ( ! $items ) {
		return '';
	}
	$first = array_slice( $items, 0, 8 );
	$rest  = array_slice( $items, 8 );
	$html  = '<details class="th-refine__group"' . ( $open ? ' open' : '' ) . '><summary>' . esc_html( $title ) . '</summary><ul>' . implode( '', $first ) . '</ul>';
	if ( $rest ) {
		$html .= '<details class="th-refine__more"><summary>' . esc_html__( 'More options', 'tonehaus' ) . '</summary><ul>' . implode( '', $rest ) . '</ul></details>';
	}
	return $html . '</details>';
}

function th_filter_ranges() {
	return array( array( 0, 100 ), array( 100, 250 ), array( 250, 500 ), array( 500, 1000 ), array( 1000, 2000 ), array( 2000, 5000 ), array( 5000, '' ) );
}

function th_filter_render() {
	if ( ! th_filter_archive() ) {
		return '';
	}
	$rows    = th_filter_lookup();
	$brands  = th_filter_list( 'th_brand' );
	$avail   = th_filter_list( 'th_avail' );
	$ratings = th_filter_list( 'rating_filter' );
	$current = th_filter_current();
	$chips   = array();
	$html    = '';

	// Availability.
	$in_stock = count( wp_list_filter( $rows, array( 'stock_status' => 'instock' ) ) );
	$on_sale  = count( array_intersect( wp_list_pluck( $rows, 'product_id' ), wc_get_product_ids_on_sale() ) );
	$items    = array(
		th_filter_option( th_filter_toggle_url( 'th_avail', 'instock' ), esc_html__( 'In Stock', 'tonehaus' ), $in_stock, in_array( 'instock', $avail, true ) ),
		th_filter_option( th_filter_toggle_url( 'th_avail', 'sale' ), esc_html__( 'On Sale', 'tonehaus' ), $on_sale, in_array( 'sale', $avail, true ) ),
	);
	foreach ( array( 'instock' => __( 'In Stock', 'tonehaus' ), 'sale' => __( 'On Sale', 'tonehaus' ) ) as $key => $label ) {
		if ( in_array( $key, $avail, true ) ) {
			$chips[ $label ] = th_filter_toggle_url( 'th_avail', $key );
		}
	}
	$html .= th_filter_group( __( 'Availability', 'tonehaus' ), $items );

	// Category: children of the current category, or top-level categories on the shop page.
	$parent = is_product_category() ? get_queried_object_id() : ( is_shop() ? 0 : -1 );
	if ( $parent >= 0 ) {
		$items = array();
		foreach ( get_terms( array( 'taxonomy' => 'product_cat', 'parent' => $parent, 'hide_empty' => true, 'exclude' => array( (int) get_option( 'default_product_cat' ) ) ) ) as $term ) {
			$items[] = th_filter_option( add_query_arg( array_map( 'rawurlencode', $current ), get_term_link( $term ) ), esc_html( $term->name ), $term->count, false );
		}
		$html .= th_filter_group( __( 'Category', 'tonehaus' ), $items );
	}

	// Brand.
	if ( taxonomy_exists( 'product_brand' ) && ! is_tax( 'product_brand' ) && $rows ) {
		$counts = array();
		foreach ( wp_get_object_terms( wp_list_pluck( $rows, 'product_id' ), 'product_brand', array( 'fields' => 'all_with_object_id' ) ) as $term ) {
			$counts[ $term->slug ] = array( $term->name, isset( $counts[ $term->slug ] ) ? $counts[ $term->slug ][1] + 1 : 1 );
		}
		uasort(
			$counts,
			function ( $a, $b ) {
				return $b[1] - $a[1] ?: strcmp( $a[0], $b[0] );
			}
		);
		$items = array();
		foreach ( $counts as $slug => $data ) {
			$items[] = th_filter_option( th_filter_toggle_url( 'th_brand', $slug ), esc_html( $data[0] ), $data[1], in_array( $slug, $brands, true ) );
			if ( in_array( $slug, $brands, true ) ) {
				$chips[ $data[0] ] = th_filter_toggle_url( 'th_brand', $slug );
			}
		}
		$html .= th_filter_group( __( 'Brand', 'tonehaus' ), $items );
	}

	// Price Range: one range at a time, plus a custom min / max form.
	$min   = isset( $current['min_price'] ) ? wc_format_decimal( $current['min_price'] ) : '';
	$max   = isset( $current['max_price'] ) ? wc_format_decimal( $current['max_price'] ) : '';
	$items = array();
	foreach ( th_filter_ranges() as $range ) {
		$count = 0;
		foreach ( $rows as $row ) {
			// Same overlap test as WooCommerce's price filter, so a variable product counts in every range it reaches.
			$count += (float) $row->max_price >= $range[0] && ( '' === $range[1] || (float) $row->min_price <= $range[1] ) ? 1 : 0;
		}
		if ( ! $count ) {
			continue;
		}
		$on    = (string) $range[0] === ( '' === $min ? '0' : $min ) && (string) $range[1] === $max && ( '' !== $min || '' !== $max );
		$label = '' === $range[1]
			/* translators: %s: lowest price. */
			? sprintf( esc_html__( '%s and Over', 'tonehaus' ), wp_strip_all_tags( wc_price( $range[0], array( 'decimals' => 0 ) ) ) )
			/* translators: 1: lowest price, 2: highest price. */
			: sprintf( esc_html__( '%1$s to %2$s', 'tonehaus' ), wp_strip_all_tags( wc_price( $range[0], array( 'decimals' => 0 ) ) ), wp_strip_all_tags( wc_price( $range[1], array( 'decimals' => 0 ) ) ) );
		$items[] = th_filter_option( $on ? th_filter_url( array( 'min_price' => '', 'max_price' => '' ) ) : th_filter_url( array( 'min_price' => $range[0] ? $range[0] : '', 'max_price' => $range[1] ) ), $label, $count, $on, true );
	}
	if ( $items ) {
		$form = '<form class="th-refine__price" method="get" action="' . esc_url( th_filter_base_url() ) . '">';
		foreach ( $current as $key => $value ) {
			if ( ! in_array( $key, array( 'min_price', 'max_price' ), true ) ) {
				$form .= '<input type="hidden" name="' . esc_attr( $key ) . '" value="' . esc_attr( $value ) . '">';
			}
		}
		$form .= '<label><span class="screen-reader-text">' . esc_html__( 'Minimum price', 'tonehaus' ) . '</span><input type="number" min="0" step="any" name="min_price" value="' . esc_attr( $min ) . '" placeholder="' . esc_attr( get_woocommerce_currency_symbol() ) . '"></label><span>' . esc_html__( 'to', 'tonehaus' ) . '</span>';
		$form .= '<label><span class="screen-reader-text">' . esc_html__( 'Maximum price', 'tonehaus' ) . '</span><input type="number" min="0" step="any" name="max_price" value="' . esc_attr( $max ) . '" placeholder="' . esc_attr( get_woocommerce_currency_symbol() ) . '"></label><button type="submit" class="button">' . esc_html__( 'Go', 'tonehaus' ) . '</button></form>';
		$html .= str_replace( '</ul></details>', '</ul>' . $form . '</details>', th_filter_group( __( 'Price Range', 'tonehaus' ), $items ) );
		if ( '' !== $min || '' !== $max ) {
			$chips[ ( '' !== $min ? wp_strip_all_tags( wc_price( $min, array( 'decimals' => 0 ) ) ) : '' ) . ' – ' . ( '' !== $max ? wp_strip_all_tags( wc_price( $max, array( 'decimals' => 0 ) ) ) : '' ) ] = th_filter_url( array( 'min_price' => '', 'max_price' => '' ) );
		}
	}

	// Customer Rating.
	if ( wc_review_ratings_enabled() ) {
		$items = array();
		for ( $stars = 5; $stars >= 1; $stars-- ) {
			$count = 0;
			foreach ( $rows as $row ) {
				$count += (int) round( (float) $row->average_rating ) === $stars ? 1 : 0;
			}
			if ( $count ) {
				$on = in_array( (string) $stars, $ratings, true );
				/* translators: %d: star count. */
				$items[] = th_filter_option( th_filter_toggle_url( 'rating_filter', (string) $stars ), wc_get_rating_html( $stars ) . '<span class="screen-reader-text">' . esc_html( sprintf( _n( '%d star', '%d stars', $stars, 'tonehaus' ), $stars ) ) . '</span>', $count, $on );
				if ( $on ) {
					/* translators: %d: star count. */
					$chips[ sprintf( _n( '%d star', '%d stars', $stars, 'tonehaus' ), $stars ) ] = th_filter_toggle_url( 'rating_filter', (string) $stars );
				}
			}
		}
		$html .= th_filter_group( __( 'Customer Rating', 'tonehaus' ), $items );
	}

	$top = '<h3 class="th-refine__title">' . esc_html__( 'Refine Your Search', 'tonehaus' ) . '</h3>';
	if ( $chips ) {
		$top .= '<ul class="th-refine__chips" aria-label="' . esc_attr__( 'Active filters', 'tonehaus' ) . '">';
		foreach ( $chips as $label => $url ) {
			/* translators: %s: filter name. */
			$top .= '<li><a href="' . esc_url( $url ) . '" rel="nofollow" aria-label="' . esc_attr( sprintf( __( 'Remove filter: %s', 'tonehaus' ), $label ) ) . '">' . esc_html( $label ) . '</a></li>';
		}
		$top .= '<li class="th-refine__clear"><a href="' . esc_url( add_query_arg( isset( $current['orderby'] ) ? array( 'orderby' => rawurlencode( $current['orderby'] ) ) : array(), th_filter_base_url() ) ) . '" rel="nofollow">' . esc_html__( 'Clear all', 'tonehaus' ) . '</a></li></ul>';
	}
	return '<div class="th-refine">' . $top . $html . '</div>';
}

function th_filter_archive() {
	return function_exists( 'is_shop' ) && ( is_shop() || is_product_taxonomy() );
}

class TH_Widget_Refine extends WP_Widget {
	public function __construct() {
		parent::__construct( 'th_refine', __( 'Tonehaus: Refine Your Search', 'tonehaus' ), array( 'description' => __( 'Availability, category, brand, price and rating filters for shop pages.', 'tonehaus' ) ) );
	}

	public function widget( $args, $instance ) {
		$html = th_filter_render();
		if ( $html ) {
			echo $args['before_widget'] . $html . $args['after_widget']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
	}
}

add_action(
	'widgets_init',
	function () {
		register_widget( 'TH_Widget_Refine' );
	}
);
