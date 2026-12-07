<?php
/**
 * Artist directory, artist shop header and homepage sections.
 */

defined( 'ABSPATH' ) || exit;

function if_artist_avatar( $term, $size = 'thumbnail' ) {
	$avatar_id = (int) get_term_meta( $term->term_id, 'if_avatar', true );
	return $avatar_id ? wp_get_attachment_image( $avatar_id, $size, false, array( 'class' => 'if-avatar', 'alt' => $term->name ) ) : '';
}

add_shortcode(
	'if_artists',
	function ( $atts ) {
		$atts  = shortcode_atts( array( 'limit' => 0 ), $atts );
		$terms = taxonomy_exists( IF_ARTIST_TAX ) ? get_terms(
			array(
				'taxonomy'   => IF_ARTIST_TAX,
				'hide_empty' => true,
				'orderby'    => 'count',
				'order'      => 'DESC',
				'number'     => (int) $atts['limit'],
			)
		) : array();
		if ( ! $terms || is_wp_error( $terms ) ) {
			return '';
		}
		$html = '<div class="if-artists">';
		foreach ( $terms as $term ) {
			$html .= sprintf(
				'<a class="if-artist-card" href="%s">%s<span class="if-artist-card__name">%s</span><span class="if-artist-card__count">%s</span></a>',
				esc_url( get_term_link( $term ) ),
				if_artist_avatar( $term ),
				esc_html( $term->name ),
				esc_html( sprintf( _n( '%s design', '%s designs', $term->count, 'inkfrog' ), number_format_i18n( $term->count ) ) )
			);
		}
		return $html . '</div>';
	}
);

add_shortcode(
	'if_values',
	function () {
		$items = array(
			array( 'Every purchase supports an artist', 'Independent artists earn on every product sold.' ),
			array( 'Printed on demand', 'Made for you when you order, so nothing goes to waste.' ),
			array( '100% Happiness Guarantee', 'Not in love with it? Free exchanges and returns.' ),
		);
		$html = '<div class="if-values">';
		foreach ( $items as $i => $item ) {
			$html .= sprintf( '<div class="if-value"><span class="if-value__num">%d</span><h3>%s</h3><p>%s</p></div>', $i + 1, esc_html( $item[0] ), esc_html( $item[1] ) );
		}
		return $html . '</div>';
	}
);

/** Artist shop header on /artist/<slug>/. */
add_action(
	'woocommerce_archive_description',
	function () {
		if ( ! is_tax( IF_ARTIST_TAX ) ) {
			return;
		}
		$term = get_queried_object();
		printf(
			'<div class="if-artist-hero">%s<div><p class="if-artist-hero__eyebrow">Artist Shop</p><h1>%s</h1><p>%s</p><span class="if-artist-hero__count">%s</span></div></div>',
			if_artist_avatar( $term, 'medium' ), // phpcs:ignore WordPress.Security.EscapeOutput
			esc_html( $term->name ),
			esc_html( $term->description ),
			esc_html( sprintf( _n( '%s design', '%s designs', $term->count, 'inkfrog' ), number_format_i18n( $term->count ) ) )
		);
	},
	5
);

add_filter(
	'woocommerce_taxonomy_archive_description_raw',
	function ( $description ) {
		return is_tax( IF_ARTIST_TAX ) ? '' : $description;
	}
);
