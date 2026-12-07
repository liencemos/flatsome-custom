<?php
/**
 * Mega menu panels rendered from UX Blocks: [if_mega type="shop|category|artists"].
 */

defined( 'ABSPATH' ) || exit;

function if_mega_tile( $url, $image_id, $label ) {
	return sprintf(
		'<a class="if-mega__tile" href="%s"><span class="if-mega__img">%s</span><span class="if-mega__tile-label">%s</span></a>',
		esc_url( $url ),
		$image_id ? wp_get_attachment_image( $image_id, 'woocommerce_thumbnail' ) : '',
		esc_html( $label )
	);
}

function if_mega_more( $url, $label ) {
	return '<a class="if-mega__more" href="' . esc_url( $url ) . '">' . esc_html( $label ) . ' <span aria-hidden="true">&rarr;</span></a>';
}

/** Best-selling products, optionally limited by extra wc_get_products() args. */
function if_mega_products( $limit, $args = array() ) {
	return wc_get_products(
		array_merge(
			array(
				'status'     => 'publish',
				'visibility' => 'catalog',
				'limit'      => $limit,
				'orderby'    => 'meta_value_num',
				'meta_key'   => 'total_sales', // phpcs:ignore WordPress.DB.SlowDBQuery
				'order'      => 'DESC',
			),
			$args
		)
	);
}

function if_mega_shop() {
	$types = array(
		array( 'T-shirts', '/product-category/t-shirts/' ),
		array( 'Long sleeves', '/product-category/long-sleeve/' ),
		array( 'Hoodies', '/product-category/hoodies/' ),
		array( 'New arrivals', '/shop/?orderby=date' ),
		array( 'Best sellers', '/shop/?orderby=popularity' ),
	);
	$html = '<div class="if-mega__col"><p class="if-mega__label">Shop by type</p><ul class="if-mega__big">';
	foreach ( $types as $type ) {
		$html .= '<li><a href="' . esc_url( home_url( $type[1] ) ) . '">' . esc_html( $type[0] ) . '</a></li>';
	}
	$html .= '</ul>' . if_mega_more( home_url( '/shop/' ), 'Shop all designs' ) . '</div>';

	$tags = get_terms(
		array(
			'taxonomy'   => 'product_tag',
			'hide_empty' => true,
			'orderby'    => 'count',
			'order'      => 'DESC',
			'number'     => 8,
		)
	);
	if ( $tags && ! is_wp_error( $tags ) ) {
		$html .= '<div class="if-mega__col"><p class="if-mega__label">Theme</p><ul class="if-mega__big if-mega__big--2">';
		foreach ( $tags as $tag ) {
			$html .= '<li><a href="' . esc_url( get_term_link( $tag ) ) . '">' . esc_html( $tag->name ) . '</a></li>';
		}
		$html .= '</ul></div>';
	}

	$html .= '<div class="if-mega__col"><p class="if-mega__label">Budget, USD</p><div class="if-mega__pills">';
	foreach ( array( array( 'Under 15', '/shop/?max_price=15' ), array( '15 to 30', '/shop/?min_price=15&max_price=30' ), array( 'Over 30', '/shop/?min_price=30' ) ) as $pill ) {
		$html .= '<a href="' . esc_url( home_url( $pill[1] ) ) . '">' . esc_html( $pill[0] ) . '</a>';
	}
	$html .= '</div></div>';

	$best   = if_mega_products( 1 );
	$newest = if_mega_products( 1, array( 'orderby' => 'date', 'exclude' => wp_list_pluck( $best, 'id' ) ) );
	$html  .= '<div class="if-mega__tiles">';
	if ( $best ) {
		$html .= if_mega_tile( home_url( '/shop/?orderby=popularity' ), $best[0]->get_image_id(), 'Best sellers' );
	}
	if ( $newest ) {
		$html .= if_mega_tile( home_url( '/shop/?orderby=date' ), $newest[0]->get_image_id(), 'New in' );
	}
	return $html . '</div>';
}

function if_mega_category( $slug ) {
	$cat = get_term_by( 'slug', $slug, 'product_cat' );
	if ( ! $cat ) {
		return '';
	}
	$html  = '<div class="if-mega__col if-mega__col--title"><p class="if-mega__title">' . esc_html( $cat->name ) . '</p>';
	$html .= '<a class="if-mega__all" href="' . esc_url( get_term_link( $cat ) ) . '">All ' . esc_html( $cat->name ) . '</a></div><div class="if-mega__tiles if-mega__tiles--5">';
	foreach ( if_mega_products( 5, array( 'category' => array( $slug ) ) ) as $product ) {
		$html .= if_mega_tile( $product->get_permalink(), $product->get_image_id(), $product->get_name() );
	}
	return $html . '</div>';
}

function if_mega_artists() {
	$terms = get_terms(
		array(
			'taxonomy'   => IF_ARTIST_TAX,
			'hide_empty' => true,
			'orderby'    => 'count',
			'order'      => 'DESC',
		)
	);
	if ( ! $terms || is_wp_error( $terms ) ) {
		return '';
	}
	$html = '<div class="if-mega__col if-mega__col--wide"><p class="if-mega__label">Artist shops</p><ul class="if-mega__big if-mega__big--2">';
	foreach ( $terms as $term ) {
		$html .= '<li><a href="' . esc_url( get_term_link( $term ) ) . '">' . esc_html( $term->name ) . '</a></li>';
	}
	$html .= '</ul>' . if_mega_more( home_url( '/artists/' ), 'Shop all artists' ) . '</div><div class="if-mega__tiles if-mega__tiles--tall">';
	foreach ( array_slice( $terms, 0, 3 ) as $term ) {
		$top = if_mega_products(
			1,
			array(
				'tax_query' => array( // phpcs:ignore WordPress.DB.SlowDBQuery
					array(
						'taxonomy' => IF_ARTIST_TAX,
						'terms'    => $term->term_id,
					),
				),
			)
		);
		$html .= if_mega_tile( get_term_link( $term ), $top ? $top[0]->get_image_id() : 0, $term->name );
	}
	return $html . '</div>';
}

add_shortcode(
	'if_mega',
	function ( $atts ) {
		if ( ! function_exists( 'wc_get_products' ) ) {
			return '';
		}
		$atts = shortcode_atts(
			array(
				'type' => 'shop',
				'cat'  => '',
			),
			$atts
		);
		switch ( $atts['type'] ) {
			case 'category':
				$html = if_mega_category( $atts['cat'] );
				break;
			case 'artists':
				$html = if_mega_artists();
				break;
			default:
				$html = if_mega_shop();
		}
		return $html ? '<div class="if-mega if-mega--' . esc_attr( $atts['type'] ) . '">' . $html . '</div>' : '';
	}
);
