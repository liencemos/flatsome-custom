<?php
/**
 * Homepage/footer building blocks: section headings, trust strip, reviews, newsletter.
 */

defined( 'ABSPATH' ) || exit;

add_shortcode(
	'if_heading',
	function ( $atts ) {
		$atts = shortcode_atts(
			array(
				'title' => '',
				'link'  => '',
				'more'  => 'View all',
				'align' => 'left',
			),
			$atts
		);
		$more = $atts['link'] ? sprintf( '<a class="if-heading__more" href="%s">%s <span aria-hidden="true">&rarr;</span></a>', esc_url( home_url( $atts['link'] ) ), esc_html( $atts['more'] ) ) : '';
		return sprintf( '<div class="if-heading if-heading--%s"><h2>%s</h2>%s</div>', esc_attr( $atts['align'] ), esc_html( $atts['title'] ), $more );
	}
);

add_shortcode(
	'if_trust',
	function () {
		$items = array(
			array( 'M3 7h11v9H3zM14 10h4l3 3v3h-7zM6.5 19a1.5 1.5 0 1 0 0-3 1.5 1.5 0 0 0 0 3zM17.5 19a1.5 1.5 0 1 0 0-3 1.5 1.5 0 0 0 0 3z', 'Free shipping over $75', 'Standard US shipping $5.99' ),
			array( 'M12 21s-7-4.4-7-10a4 4 0 0 1 7-2.6A4 4 0 0 1 19 11c0 5.6-7 10-7 10z', 'Artists get paid', 'On every single sale' ),
			array( 'M5 12l4 4 10-10', '100% Happiness Guarantee', 'Free exchanges and returns' ),
			array( 'M4 4h16v16H4zM8 9h8M8 13h8M8 17h5', 'Printed on demand', 'Ships in 3–5 business days' ),
		);
		$html = '<div class="if-trust">';
		foreach ( $items as $item ) {
			$html .= sprintf(
				'<div class="if-trust__item"><svg viewBox="0 0 24 24" width="28" height="28" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linejoin="round" aria-hidden="true"><path d="%s"/></svg><div><strong>%s</strong><span>%s</span></div></div>',
				esc_attr( $item[0] ),
				esc_html( $item[1] ),
				esc_html( $item[2] )
			);
		}
		return $html . '</div>';
	}
);

add_shortcode(
	'if_reviews',
	function () {
		$reviews = array(
			array( 'Abel G', 'The Premium tee is thick and the print is super crisp. Already ordered a second design.' ),
			array( 'Ryan C', 'Love that I can follow artists and see everything they make. My hoodie arrived in four days.' ),
			array( 'Jess T', 'Got the size wrong and they swapped it for free, no questions asked. Great service.' ),
			array( 'Debra M', 'Quirky, original designs you will not find anywhere else. The frog shirt gets compliments.' ),
		);
		$html = '<div class="if-reviews">';
		foreach ( $reviews as $review ) {
			$html .= sprintf( '<figure class="if-review"><figcaption>%s</figcaption><div class="if-review__stars" aria-label="5 out of 5">★★★★★</div><blockquote>%s</blockquote></figure>', esc_html( $review[0] ), esc_html( $review[1] ) );
		}
		return $html . '</div>';
	}
);

add_shortcode(
	'if_newsletter',
	function () {
		return '<form class="if-newsletter" onsubmit="this.classList.add(\'is-done\');return false;">'
			. '<h3>Join our community</h3>'
			. '<p>Sign up for new drops, artist stories and 10% off your first order.</p>'
			. '<label class="screen-reader-text" for="if-newsletter-email">Email</label>'
			. '<input id="if-newsletter-email" type="email" placeholder="Email" required>'
			. '<button type="submit" class="button primary">Sign up</button>'
			. '<p class="if-newsletter__done">Thanks! (Demo store: no email is sent.)</p>'
			. '</form>';
	}
);

add_shortcode(
	'if_tiles',
	function ( $atts ) {
		$atts  = shortcode_atts( array( 'limit' => 8 ), $atts );
		$terms = get_terms(
			array(
				'taxonomy'   => 'product_cat',
				'hide_empty' => true,
				'exclude'    => array( (int) get_option( 'default_product_cat' ) ),
			)
		);
		$tags  = get_terms(
			array(
				'taxonomy'   => 'product_tag',
				'hide_empty' => true,
				'orderby'    => 'count',
				'order'      => 'DESC',
				'number'     => max( 0, (int) $atts['limit'] - count( $terms ) ),
			)
		);
		$html  = '<div class="if-tiles">';
		$used  = array();
		$seen  = array();
		foreach ( array_merge( $terms, $tags ) as $term ) {
			$image = (int) get_term_meta( $term->term_id, 'thumbnail_id', true );
			if ( ! $image ) {
				$ids   = wc_get_products(
					array(
						'status'     => 'publish',
						'limit'      => 6,
						'exclude'    => $used,
						'orderby'    => 'meta_value_num',
						'meta_key'   => 'total_sales', // phpcs:ignore WordPress.DB.SlowDBQuery
						'order'      => 'DESC',
						'return'     => 'ids',
						'tax_query'  => array(
							array(
								'taxonomy' => $term->taxonomy,
								'terms'    => $term->term_id,
							),
						),
					)
				);
				foreach ( $ids as $id ) {
					$image = (int) get_post_thumbnail_id( $id );
					if ( ! in_array( $image, $seen, true ) ) {
						$used[] = $id;
						break;
					}
				}
			}
			$seen[] = $image;
			$html .= sprintf(
				'<a class="if-tile" href="%s">%s<span>%s</span></a>',
				esc_url( get_term_link( $term ) ),
				wp_get_attachment_image( $image, 'woocommerce_thumbnail' ),
				esc_html( $term->name )
			);
		}
		return $html . '</div>';
	}
);
