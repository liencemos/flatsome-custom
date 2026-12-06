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

function gl_ticker_options() {
	$options = array();
	for ( $index = 1; $index <= 4; ++$index ) {
		$options[ 'image_' . $index ] = array( 'type' => 'image', 'heading' => sprintf( __( 'Illustration %d', 'grainline' ), $index ), 'default' => '' );
		$options[ 'phrase_' . $index ] = array( 'type' => 'textfield', 'heading' => sprintf( __( 'Slogan %d', 'grainline' ), $index ), 'default' => '' );
	}
	return $options;
}

function gl_ticker( $atts ) {
	$atts = shortcode_atts( array_fill_keys( array_keys( gl_ticker_options() ), '' ) + array( 'text' => '' ), $atts, 'gl_ticker' );
	$items = array();
	for ( $index = 1; $index <= 4; ++$index ) {
		$phrase = trim( $atts[ 'phrase_' . $index ] );
		if ( '' !== $phrase ) {
			$image_id = absint( $atts[ 'image_' . $index ] );
			$image = $image_id && wp_attachment_is_image( $image_id ) ? wp_get_attachment_image( $image_id, 'thumbnail', false, array( 'class' => 'gl-ticker__icon', 'alt' => '', 'loading' => 'eager' ) ) : '';
			$items[] = array( $phrase, $image );
		}
	}
	if ( ! $items ) {
		foreach ( array_filter( array_map( 'trim', explode( '|', $atts['text'] ) ) ) as $phrase ) {
			$items[] = array( $phrase, '' );
		}
	}
	if ( ! $items ) {
		return '';
	}
	$group = '';
	foreach ( $items as list( $phrase, $image ) ) {
		$group .= '<span class="gl-ticker__item">' . ( $image ?: '<span class="gl-ticker__spark" aria-hidden="true">✦</span>' ) . '<span class="gl-ticker__text">' . esc_html( $phrase ) . '</span></span>';
	}
	$repeat = '<span class="gl-ticker__repeat" aria-hidden="true">' . str_repeat( $group, 2 ) . '</span>';
	return '<div class="gl-ticker" tabindex="0" role="region" aria-label="' . esc_attr__( 'Store highlights', 'grainline' ) . '"><div class="gl-ticker__track"><div class="gl-ticker__group">' . $group . $repeat . '</div><div class="gl-ticker__group" aria-hidden="true">' . $group . $repeat . '</div></div></div>';
}
add_shortcode( 'gl_ticker', 'gl_ticker' );

function gl_trust_badges( $atts ) {
	$icons = array(
		'checkout' => 'M5 10h14v11H5z M8 10V7a4 4 0 0 1 8 0v3 M12 15v2',
		'print'    => 'M6 8V3h12v5 M6 17H3V8h18v9h-3 M6 14h12v7H6z M6 11h2',
		'delivery' => 'M1 5h13v13H8m6 0h2m4 0h3v-5l-4-5h-5 M4 18H1V5 M8 18a2 2 0 1 0-4 0 2 2 0 0 0 4 0Zm12 0a2 2 0 1 0-4 0 2 2 0 0 0 4 0Z',
		'account'  => 'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm8 8v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2z',
		'support'  => 'M4 13v-1a8 8 0 0 1 16 0v1 M4 12h2v6H4a2 2 0 0 1-2-2v-2a2 2 0 0 1 2-2Zm16 0h-2v6h2a2 2 0 0 0 2-2v-2a2 2 0 0 0-2-2Zm0 6c0 2-3 3-6 3',
	);
	$atts = shortcode_atts( array_fill_keys( array_keys( $icons ), '' ), $atts, 'gl_trust_badges' );
	$badges = '';
	foreach ( $icons as $key => $path ) {
		$label = trim( $atts[ $key ] );
		if ( '' !== $label ) {
			$badges .= '<li><span class="gl-trust__icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="' . esc_attr( $path ) . '"/></svg></span><span>' . esc_html( $label ) . '</span></li>';
		}
	}
	return $badges ? '<ul class="gl-trust" aria-label="' . esc_attr__( 'Shopping reassurance', 'grainline' ) . '">' . $badges . '</ul>' : '';
}
add_shortcode( 'gl_trust_badges', 'gl_trust_badges' );

add_action(
	'ux_builder_setup',
	static function () {
		add_ux_builder_shortcode( 'gl_ticker', array(
			'name'     => __( 'Illustrated Ticker', 'grainline' ),
			'category' => __( 'Content', 'grainline' ),
			'options'  => gl_ticker_options() + array( 'text' => array( 'type' => 'textfield', 'heading' => __( 'Legacy slogans (separate with |)', 'grainline' ), 'default' => '' ) ),
			'presets'  => array( array( 'name' => __( 'Default', 'grainline' ), 'content' => '[gl_ticker phrase_1="' . esc_attr__( 'Original artwork', 'grainline' ) . '"]' ) ),
		) );
		$options = array();
		foreach ( array( 'checkout' => __( 'Checkout', 'grainline' ), 'print' => __( 'Print', 'grainline' ), 'delivery' => __( 'Delivery', 'grainline' ), 'account' => __( 'Account', 'grainline' ), 'support' => __( 'Support', 'grainline' ) ) as $key => $label ) {
			$options[ $key ] = array( 'type' => 'textfield', 'heading' => $label, 'default' => '' );
		}
		add_ux_builder_shortcode( 'gl_trust_badges', array(
			'name'     => __( 'Footer Trust Badges', 'grainline' ),
			'category' => __( 'Content', 'grainline' ),
			'options'  => $options,
			'presets'  => array( array( 'name' => __( 'Default', 'grainline' ), 'content' => '[gl_trust_badges checkout="' . esc_attr__( 'Secure checkout', 'grainline' ) . '"]' ) ),
		) );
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
