<?php
/**
 * Small shortcodes used in the header and UX Builder content.
 */

defined( 'ABSPATH' ) || exit;

// Two-line promo for the top bar (Theme Options > Header > Top Bar > HTML).
add_shortcode(
	'gl_promo',
	function () {
		return '<p class="gl-promo"><a href="' . esc_url( wc_get_page_permalink( 'shop' ) ) . '">' . esc_html( gl_setting( 'promo_line_1' ) ) . '</a></p>';
	}
);

add_shortcode(
	'gl_year',
	function () {
		return esc_html( wp_date( 'Y' ) );
	}
);

// Link to the page chosen in Settings > Privacy. The footer form, [gl_privacy_link], is hidden until that page is
// published; the in-text form, [gl_privacy_link text="Privacy Policy"], falls back to plain text.
add_shortcode(
	'gl_privacy_link',
	function ( $atts ) {
		$atts = shortcode_atts( array( 'text' => '' ), $atts );
		$url  = get_privacy_policy_url();
		if ( '' !== $atts['text'] ) {
			return $url ? '<a href="' . esc_url( $url ) . '">' . esc_html( $atts['text'] ) . '</a>' : esc_html( $atts['text'] );
		}
		return $url ? ' <a href="' . esc_url( $url ) . '">' . esc_html__( 'Privacy', 'grainline' ) . '</a>' : '';
	}
);

// Scrolling strip: [gl_ticker text="First phrase|Second phrase"].
add_shortcode(
	'gl_ticker',
	function ( $atts ) {
		$atts  = shortcode_atts( array( 'text' => '' ), $atts, 'gl_ticker' );
		$items = array_filter( array_map( 'trim', explode( '|', $atts['text'] ) ) );
		if ( ! $items ) {
			return '';
		}
		$group = '';
		foreach ( $items as $item ) {
			$group .= '<span class="gl-ticker__item">' . esc_html( $item ) . '</span>';
		}
		$repeat = '<span class="gl-ticker__repeat" aria-hidden="true">' . str_repeat( $group, 2 ) . '</span>';
		return '<div class="gl-ticker" tabindex="0" role="region" aria-label="' . esc_attr__( 'Store highlights', 'grainline' ) . '"><div class="gl-ticker__track"><div class="gl-ticker__group">' . $group . $repeat . '</div><div class="gl-ticker__group" aria-hidden="true">' . $group . $repeat . '</div></div></div>';
	}
);

// Colour circles linking to the shop filtered by that colour: [gl_color_nav].
add_shortcode(
	'gl_color_nav',
	function () {
		if ( ! function_exists( 'wc_get_page_permalink' ) ) {
			return '';
		}
		// Term counts include products the shop hides (catalog visibility, out of stock), so list by visible products.
		$hidden = array( 'exclude-from-catalog' );
		if ( 'yes' === get_option( 'woocommerce_hide_out_of_stock_items' ) ) {
			$hidden[] = 'outofstock';
		}
		$ids   = get_posts(
			array(
				'post_type'      => 'product',
				'post_status'    => 'publish',
				'fields'         => 'ids',
				'posts_per_page' => -1,
				'tax_query'      => array(
					array(
						'taxonomy' => 'product_visibility',
						'field'    => 'name',
						'terms'    => $hidden,
						'operator' => 'NOT IN',
					),
				),
			)
		);
		$terms = $ids ? get_terms( array( 'taxonomy' => 'pa_color', 'object_ids' => $ids ) ) : array();
		if ( is_wp_error( $terms ) || ! $terms ) {
			return '';
		}
		$html = '';
		foreach ( $terms as $term ) {
			$url   = add_query_arg( 'filter_color', $term->slug, wc_get_page_permalink( 'shop' ) );
			$html .= '<li><a href="' . esc_url( $url ) . '"><span class="gl-color-nav__dot" style="background-color:' . esc_attr( sanitize_hex_color( get_term_meta( $term->term_id, 'ux_color', true ) ) ) . '"></span>' . esc_html( $term->name ) . '</a></li>';
		}
		return '<ul class="gl-color-nav">' . $html . '</ul>';
	}
);
