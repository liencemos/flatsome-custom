<?php
/**
 * Product page: artist byline, fit pricing, color mockup swap, guarantees, tabs, "More from artist".
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'wp',
	function () {
		if ( ! function_exists( 'is_product' ) || ! is_product() ) {
			return;
		}
		remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_rating', 10 );
		remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_price', 10 );
		remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_excerpt', 20 );
		remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_meta', 40 );
		// Accordion sits in the summary column, under Add to cart.
		remove_action( 'woocommerce_after_single_product_summary', 'woocommerce_output_product_data_tabs', 10 );
		add_action( 'woocommerce_single_product_summary', 'woocommerce_output_product_data_tabs', 45 );
	}
);

function if_pdp_eyebrow() {
	global $product;
	$artist = if_product_artist( $product->get_id() );
	if ( $artist ) {
		printf( '<a class="if-eyebrow" href="%s">%s</a>', esc_url( get_term_link( $artist ) ), esc_html( $artist->name ) );
	}
}
add_action( 'woocommerce_single_product_summary', 'if_pdp_eyebrow', 4 );

function if_pdp_byline() {
	global $product;
	$artist = if_product_artist( $product->get_id() );
	$cats   = wc_get_product_terms( $product->get_id(), 'product_cat' );
	echo '<div class="if-byline">';
	$label  = if_product_type_label( $product->get_id() );
	if ( $cats ) {
		printf( '<a href="%s">%s</a>', esc_url( get_term_link( $cats[0] ) ), esc_html( $label ) );
	} else {
		echo esc_html( $label );
	}
	if ( $artist ) {
		printf( ' by <a class="if-byline__artist" href="%1$s">%2$s</a> <span class="if-dot">·</span> <a class="if-follow" href="%1$s">Follow</a>', esc_url( get_term_link( $artist ) ), esc_html( $artist->name ) );
	}
	if ( $product->get_review_count() ) {
		printf(
			'<a class="if-byline__rating woocommerce-review-link" href="#reviews">%s <span>%s (%s Reviews)</span></a>',
			wc_get_rating_html( $product->get_average_rating(), $product->get_review_count() ), // phpcs:ignore WordPress.Security.EscapeOutput
			esc_html( number_format( (float) $product->get_average_rating(), 1 ) ),
			esc_html( number_format_i18n( $product->get_review_count() ) )
		);
	}
	echo '</div>';
}
add_action( 'woocommerce_single_product_summary', 'if_pdp_byline', 6 );

function if_pdp_price() {
	global $product;
	$fits = if_product_fits( $product );
	if ( ! $fits ) {
		woocommerce_template_single_price();
		return;
	}
	$fit = reset( $fits );
	$off = $fit['regular'] > $fit['price'] ? round( ( $fit['regular'] - $fit['price'] ) / $fit['regular'] * 100 ) : 0;
	?>
	<div class="if-price" data-if-price>
		<span class="if-price__now"><?php echo wp_kses_post( wc_price( $fit['price'] ) ); ?></span>
		<span class="if-badge"<?php echo $off ? '' : ' hidden'; ?>><span data-if-off><?php echo esc_html( $off ); ?></span>% OFF</span>
	</div>
	<p class="if-was"<?php echo $off ? '' : ' hidden'; ?>>
		Was <del><?php echo wp_kses_post( wc_price( $fit['regular'] ) ); ?></del> <span class="if-save">You save <span data-if-save><?php echo wp_kses_post( wc_price( $fit['regular'] - $fit['price'] ) ); ?></span></span>
		<span class="if-was__note">* Comparison pricing</span>
	</p>
	<?php
}
add_action( 'woocommerce_single_product_summary', 'if_pdp_price', 11 );

/** Show each fit's price inside its swatch. */
add_filter(
	'flatsome_swatch_html',
	function ( $html, $term, $type, $args ) {
		if ( 'pa_fit' !== $args['attribute'] || empty( $args['product'] ) ) {
			return $html;
		}
		$fits = if_product_fits( $args['product'] );
		if ( ! isset( $fits[ $term->slug ] ) ) {
			return $html;
		}
		$price = '<span class="if-fit-price">' . wp_strip_all_tags( wc_price( $fits[ $term->slug ]['price'] ) ) . '</span>';
		return preg_replace( '#</span></div>$#', '</span>' . $price . '</div>', $html );
	},
	20,
	4
);

add_filter(
	'woocommerce_dropdown_variation_attribute_options_args',
	function ( $args ) {
		if ( 'pa_size' === $args['attribute'] ) {
			$args['show_option_none'] = __( 'Choose a size', 'inkfrog' );
		}
		// Threadless-style deep links: ?color=Yellow+Haze, ?fit=premium.
		$key = substr( $args['attribute'], 3 );
		if ( in_array( $key, array( 'color', 'fit' ), true ) && isset( $_GET[ $key ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			$args['selected'] = sanitize_title( wp_unslash( $_GET[ $key ] ) ); // phpcs:ignore WordPress.Security.NonceVerification
		}
		return $args;
	}
);

/** Data for the fit price + color mockup swap script. */
add_action(
	'woocommerce_before_add_to_cart_form',
	function () {
		global $product;
		$fits  = array();
		$plain = function ( $amount ) {
			return html_entity_decode( wp_strip_all_tags( wc_price( $amount ) ), ENT_QUOTES, 'UTF-8' );
		};
		foreach ( if_product_fits( $product ) as $slug => $fit ) {
			$fits[ $slug ] = array(
				'price'   => $plain( $fit['price'] ),
				'regular' => $plain( $fit['regular'] ),
				'save'    => $plain( $fit['regular'] - $fit['price'] ),
				'off'     => $fit['regular'] > $fit['price'] ? round( ( $fit['regular'] - $fit['price'] ) / $fit['regular'] * 100 ) : 0,
			);
		}
		$colors = array();
		foreach ( if_color_images( $product->get_id() ) as $slug => $attachment_id ) {
			$full = wp_get_attachment_image_src( $attachment_id, 'full' );
			$main = wp_get_attachment_image_src( $attachment_id, 'woocommerce_single' );
			$thumb = wp_get_attachment_image_src( $attachment_id, 'woocommerce_gallery_thumbnail' );
			if ( $full && $main ) {
				$colors[ $slug ] = array(
					'full'   => $full[0],
					'src'    => $main[0],
					'srcset' => (string) wp_get_attachment_image_srcset( $attachment_id, 'woocommerce_single' ),
					'thumb'  => $thumb ? $thumb[0] : $main[0],
				);
			}
		}
		printf( '<script type="application/json" id="if-product-data">%s</script>', wp_json_encode( array( 'fits' => $fits, 'colors' => $colors ) ) );
	}
);

add_action(
	'woocommerce_single_product_summary',
	function () {
		?>
		<ul class="if-guarantees">
			<li><strong>100% Happiness Guarantee.</strong> Wrong, damaged or not what you expected? Replaced or exchanged free.</li>
			<li><strong>Printed on demand</strong> just for you and shipped in 3–5 business days.</li>
			<li><strong>Artists get paid</strong> on every sale. Thanks for supporting independent art.</li>
		</ul>
		<?php
	},
	35
);

add_filter(
	'woocommerce_product_tabs',
	function ( $tabs ) {
		global $product;
		if ( isset( $tabs['description'] ) ) {
			$tabs['description']['title'] = __( 'Design Details', 'inkfrog' );
		}
		unset( $tabs['additional_information'] );
		if ( if_pdp_compact_active( $product->get_id() ) ) {
			unset( $tabs['reviews'] ); // The compact layout shows reviews full width via [if_pdp_reviews].
		}
		$tabs['if_fabric'] = array(
			'title'    => __( 'Fit & Fabric', 'inkfrog' ),
			'priority' => 20,
			'callback' => function () use ( $product ) {
				$type = get_post_meta( $product->get_id(), '_if_apparel_type', true );
				if ( 'hoodie' === $type ) {
					echo '<ul><li><strong>Classic:</strong> 8.0 oz, 50/50 cotton/poly fleece, kangaroo pocket, double-lined hood.</li><li><strong>Premium:</strong> 10.0 oz, 80/20 ring-spun cotton fleece, brushed interior, relaxed fit.</li></ul>';
				} else {
					echo '<ul><li><strong>Classic:</strong> 5.3 oz, 100% cotton (heathers are cotton/poly), regular fit.</li><li><strong>Extra Soft:</strong> 4.2 oz, 100% combed ring-spun cotton, retail fit.</li><li><strong>Premium:</strong> 6.1 oz, heavyweight ring-spun cotton, relaxed boxy fit.</li></ul>';
				}
				echo '<p>Printed with water-based inks using direct-to-garment (DTG) printing. Machine wash cold, inside out; tumble dry low.</p>';
			},
		);
		$tabs['if_sizes'] = array(
			'title'    => __( 'Size Guide', 'inkfrog' ),
			'priority' => 25,
			'callback' => function () {
				$rows = array( array( 'S', 18, 28 ), array( 'M', 20, 29 ), array( 'L', 22, 30 ), array( 'XL', 24, 31 ), array( '2XL', 26, 32 ), array( '3XL', 28, 33 ), array( '4XL', 30, 34 ), array( '5XL', 32, 35 ) );
				echo '<table class="if-size-table"><thead><tr><th>Size</th><th>Chest width (in)</th><th>Body length (in)</th></tr></thead><tbody>';
				foreach ( $rows as $row ) {
					printf( '<tr><td>%s</td><td>%d</td><td>%d</td></tr>', esc_html( $row[0] ), (int) $row[1], (int) $row[2] );
				}
				echo '</tbody></table>';
			},
		);
		return $tabs;
	},
	98
);

add_filter(
	'woocommerce_related_products',
	function ( $related, $product_id, $args ) {
		$artist = if_product_artist( $product_id );
		if ( ! $artist ) {
			return $related;
		}
		$same_artist = wc_get_products(
			array(
				'status'     => 'publish',
				'visibility' => 'catalog',
				'limit'      => isset( $args['limit'] ) ? (int) $args['limit'] : 4,
				'exclude'    => array( $product_id ),
				'return'     => 'ids',
				'tax_query'  => array(
					array(
						'taxonomy' => IF_ARTIST_TAX,
						'field'    => 'term_id',
						'terms'    => $artist->term_id,
					),
				),
			)
		);
		$GLOBALS['if_related_same_artist'] = (bool) $same_artist;
		return $same_artist ? $same_artist : $related;
	},
	10,
	3
);

add_filter(
	'woocommerce_product_related_products_heading',
	function ( $heading ) {
		$artist = is_product() && ! empty( $GLOBALS['if_related_same_artist'] ) ? if_product_artist( get_queried_object_id() ) : null;
		return $artist ? sprintf( __( 'More from %s', 'inkfrog' ), $artist->name ) : $heading;
	}
);
