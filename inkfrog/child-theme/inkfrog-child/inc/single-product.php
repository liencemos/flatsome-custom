<?php
/**
 * Product page: category eyebrow, rating, fit/default pricing, color mockup swatches & swap,
 * guarantees, Printful size chart, tabs, Related Products above compact Merchzine-style reviews.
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
	$cats = wc_get_product_terms( $product->get_id(), 'product_cat' );
	if ( $cats ) {
		printf( '<a class="if-eyebrow" href="%s">%s</a>', esc_url( get_term_link( $cats[0] ) ), esc_html( if_product_type_label( $product->get_id() ) ) );
	}
}
add_action( 'woocommerce_single_product_summary', 'if_pdp_eyebrow', 4 );

function if_pdp_byline() {
	global $product;
	if ( ! $product->get_review_count() ) {
		return;
	}
	printf(
		'<div class="if-byline"><a class="if-byline__rating woocommerce-review-link" href="#reviews">%s <span>%s (%s Reviews)</span></a></div>',
		wc_get_rating_html( $product->get_average_rating(), $product->get_review_count() ), // phpcs:ignore WordPress.Security.EscapeOutput
		esc_html( number_format( (float) $product->get_average_rating(), 1 ) ),
		esc_html( number_format_i18n( $product->get_review_count() ) )
	);
}
add_action( 'woocommerce_single_product_summary', 'if_pdp_byline', 6 );

function if_pdp_price() {
	global $product;
	$fits = if_product_fits( $product );
	if ( $fits ) {
		$fit     = reset( $fits );
		$price   = (float) $fit['price'];
		$regular = (float) $fit['regular'];
	} elseif ( $product->is_type( 'variable' ) ) {
		$price   = (float) $product->get_variation_price( 'min', true );
		$regular = (float) $product->get_variation_regular_price( 'min', true );
	} else {
		$price   = (float) wc_get_price_to_display( $product );
		$regular = (float) wc_get_price_to_display( $product, array( 'price' => $product->get_regular_price() ) );
	}
	if ( $price <= 0 ) {
		woocommerce_template_single_price();
		return;
	}
	$off = $regular > $price ? round( ( $regular - $price ) / $regular * 100 ) : 0;
	?>
	<div class="if-price" data-if-price>
		<span class="if-price__now"><?php echo wp_kses_post( wc_price( $price ) ); ?></span>
		<span class="if-badge"<?php echo $off ? '' : ' hidden'; ?>><span data-if-off><?php echo esc_html( $off ); ?></span>% OFF</span>
	</div>
	<p class="if-was"<?php echo $off ? '' : ' hidden'; ?>>
		Was <del><?php echo wp_kses_post( wc_price( $regular ) ); ?></del> <span class="if-save">You save <span data-if-save><?php echo wp_kses_post( wc_price( $regular - $price ) ); ?></span></span>
		<span class="if-was__note">* Comparison pricing</span>
	</p>
	<?php
}
add_action( 'woocommerce_single_product_summary', 'if_pdp_price', 11 );

/** Show each fit's price and auto-render variation image thumbnails inside color swatches. */
add_filter(
	'flatsome_swatch_html',
	function ( $html, $term, $type, $args ) {
		if ( empty( $args['product'] ) || ! $args['product'] instanceof WC_Product ) {
			return $html;
		}
		if ( 'pa_fit' === $args['attribute'] ) {
			$fits = if_product_fits( $args['product'] );
			if ( ! isset( $fits[ $term->slug ] ) ) {
				return $html;
			}
			$price = '<span class="if-fit-price">' . wp_strip_all_tags( wc_price( $fits[ $term->slug ]['price'] ) ) . '</span>';
			return preg_replace( '#</span></div>$#', '</span>' . $price . '</div>', $html );
		}
		if ( in_array( $args['attribute'], array( 'pa_color', 'color' ), true ) ) {
			$cimgs = if_color_images( $args['product']->get_id() );
			$slug  = sanitize_title( is_object( $term ) ? $term->slug : (string) $term );
			if ( ! empty( $cimgs[ $slug ] ) ) {
				$thumb = wp_get_attachment_image_src( (int) $cimgs[ $slug ], 'woocommerce_gallery_thumbnail' );
				if ( $thumb ) {
					$img_tag = sprintf(
						'<img class="if-swatch__thumb" src="%s" alt="%s" loading="lazy" />',
						esc_url( $thumb[0] ),
						esc_attr( is_object( $term ) ? $term->name : $slug )
					);
					$html = preg_replace( '/class="([^"]*ux-swatch[^"]*)"/', 'class="$1 if-swatch--img"', $html, 1 );
					$html = preg_replace( '#<span class="ux-swatch__color"[^>]*></span>#', $img_tag, $html, 1 );
				}
			}
		}
		return $html;
	},
	20,
	4
);

add_filter(
	'woocommerce_dropdown_variation_attribute_options_args',
	function ( $args ) {
		$attr = isset( $args['attribute'] ) ? (string) $args['attribute'] : '';
		if ( in_array( $attr, array( 'pa_size', 'size' ), true ) ) {
			$args['show_option_none'] = __( 'Choose a size', 'inkfrog' );
			if ( ! empty( $args['options'] ) && is_array( $args['options'] ) ) {
				usort(
					$args['options'],
					function ( $a, $b ) {
						$wa = if_size_sort_weight( $a );
						$wb = if_size_sort_weight( $b );
						return $wa !== $wb ? $wa - $wb : strnatcasecmp( (string) $a, (string) $b );
					}
				);
			}
		}
		// Threadless-style deep links: ?color=Black, ?fit=premium.
		$key = 0 === strpos( $attr, 'pa_' ) ? substr( $attr, 3 ) : $attr;
		if ( in_array( $key, array( 'color', 'fit' ), true ) && isset( $_GET[ $key ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			$want = sanitize_title( wp_unslash( $_GET[ $key ] ) ); // phpcs:ignore WordPress.Security.NonceVerification
			if ( ! empty( $args['options'] ) && is_array( $args['options'] ) ) {
				foreach ( $args['options'] as $opt ) {
					if ( sanitize_title( $opt ) === $want ) {
						$args['selected'] = $opt;
						break;
					}
				}
			}
		}
		// Resolve the requested (e.g. basket link) or default attribute first; WooCommerce only does it after this filter.
		if ( empty( $args['selected'] ) && ! empty( $args['product'] ) ) {
			$request_key      = 'attribute_' . sanitize_title( $attr );
			$args['selected'] = isset( $_REQUEST[ $request_key ] ) ? wc_clean( wp_unslash( $_REQUEST[ $request_key ] ) ) : $args['product']->get_variation_default_attribute( $attr ); // phpcs:ignore WordPress.Security.NonceVerification
		}
		// Auto-select default variation when none is chosen so Add to Basket is ready immediately.
		if ( empty( $args['selected'] ) && ! empty( $args['options'] ) && is_array( $args['options'] ) ) {
			if ( in_array( $attr, array( 'pa_size', 'size' ), true ) ) {
				$preferred = null;
				foreach ( $args['options'] as $opt ) {
					if ( 'm' === strtolower( trim( (string) $opt ) ) ) {
						$preferred = $opt;
						break;
					}
				}
				$args['selected'] = null !== $preferred ? $preferred : reset( $args['options'] );
			} elseif ( in_array( $attr, array( 'pa_color', 'color', 'pa_fit', 'fit' ), true ) ) {
				$args['selected'] = reset( $args['options'] );
			}
		}
		return $args;
	}
);

/** Data for the fit price + color mockup swap + live ATC total script. */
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
				'amount'  => (float) $fit['price'],
				'price'   => $plain( $fit['price'] ),
				'regular' => $plain( $fit['regular'] ),
				'save'    => $plain( $fit['regular'] - $fit['price'] ),
				'off'     => $fit['regular'] > $fit['price'] ? round( ( $fit['regular'] - $fit['price'] ) / $fit['regular'] * 100 ) : 0,
			);
		}
		$colors = array();
		foreach ( if_color_images( $product->get_id() ) as $slug => $attachment_id ) {
			$full  = wp_get_attachment_image_src( $attachment_id, 'full' );
			$main  = wp_get_attachment_image_src( $attachment_id, 'woocommerce_single' );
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
		$base_price = $product->is_type( 'variable' )
			? (float) $product->get_variation_price( 'min', true )
			: (float) wc_get_price_to_display( $product );
		printf(
			'<script type="application/json" id="if-product-data">%s</script>',
			wp_json_encode(
				array(
					'fits'      => $fits,
					'colors'    => $colors,
					'basePrice' => $base_price,
					'currency'  => html_entity_decode( get_woocommerce_currency_symbol(), ENT_QUOTES, 'UTF-8' ),
				)
			)
		);
	}
);

/** Date $days business days (Mon–Fri) after $from. */
function if_add_business_days( DateTimeImmutable $from, $days ) {
	while ( $days > 0 ) {
		$from = $from->modify( '+1 day' );
		if ( (int) $from->format( 'N' ) < 6 ) {
			--$days;
		}
	}
	return $from;
}

/** "Get it by Mon, Dec 14 – Wed, Dec 16": print + ship window counted in business days from today. */
function if_delivery_estimate() {
	$today = new DateTimeImmutable( 'now', wp_timezone() );
	$min   = (int) apply_filters( 'if_delivery_min_days', 3 );
	$max   = (int) apply_filters( 'if_delivery_max_days', 5 );
	$from  = if_add_business_days( $today, $min );
	$to    = if_add_business_days( $today, $max );
	printf(
		'<p class="if-delivery"><svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><path fill="none" stroke="currentColor" stroke-width="1.6" d="M2 6h11v10H2zM13 9h4l4 4v3h-8zM6.5 19a1.5 1.5 0 1 0 0-3 1.5 1.5 0 0 0 0 3zM17.5 19a1.5 1.5 0 1 0 0-3 1.5 1.5 0 0 0 0 3z"/></svg><span>%1$s <strong>%2$s – %3$s</strong></span></p>',
		esc_html__( 'Order today, get it', 'inkfrog' ),
		esc_html( wp_date( 'D, M j', $from->getTimestamp() ) ),
		esc_html( wp_date( 'D, M j', $to->getTimestamp() ) )
	);
}
add_action( 'woocommerce_after_add_to_cart_form', 'if_delivery_estimate' );

add_filter(
	'woocommerce_product_single_add_to_cart_text',
	function () {
		return __( 'Add to basket', 'inkfrog' );
	}
);

add_action(
	'woocommerce_single_product_summary',
	function () {
		?>
		<ul class="if-guarantees">
			<li><strong>100% Happiness Guarantee.</strong> Wrong, damaged or not what you expected? Replaced or exchanged free.</li>
			<li><strong>Printed on demand</strong> just for you and shipped in 3–5 business days.</li>
			<li><strong>Easy returns</strong> within 30 days, plus free size exchanges.</li>
		</ul>
		<?php
	},
	35
);

add_filter(
	'woocommerce_product_tabs',
	function ( $tabs ) {
		global $product;
		unset( $tabs['reviews'] ); // Reviews render full width below Related Products (if_pdp_reviews_html()).
		if ( isset( $tabs['description'] ) ) {
			$tabs['description']['title'] = __( 'Design Details', 'inkfrog' );
		}
		unset( $tabs['additional_information'] );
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
			'callback' => function () use ( $product ) {
				$pf_chart_raw = get_post_meta( $product->get_id(), 'pf_advanced_size_chart', true );
				$pf_chart     = is_string( $pf_chart_raw ) && '' !== $pf_chart_raw ? json_decode( $pf_chart_raw, true ) : null;
				$pf_sizes     = is_array( $pf_chart ) && ! empty( $pf_chart['availableSizes'] ) ? $pf_chart['availableSizes'] : array();
				$pf_rows      = array();
				if ( is_array( $pf_chart ) && ! empty( $pf_chart['productMeasurements']['sizeTableRows'] ) ) {
					foreach ( $pf_chart['productMeasurements']['sizeTableRows'] as $r ) {
						if ( isset( $r['unit'] ) && 'inch' === $r['unit'] && ! empty( $r['title'] ) && ! empty( $r['sizes'] ) ) {
							$pf_rows[] = $r;
						}
					}
				}
				if ( ! empty( $pf_sizes ) && ! empty( $pf_rows ) ) {
					echo '<table class="if-size-table"><thead><tr><th>' . esc_html__( 'Size', 'inkfrog' ) . '</th>';
					foreach ( $pf_rows as $r ) {
						echo '<th>' . esc_html( $r['title'] ) . ' (in)</th>';
					}
					echo '</tr></thead><tbody>';
					foreach ( $pf_sizes as $sz ) {
						echo '<tr><td>' . esc_html( $sz ) . '</td>';
						foreach ( $pf_rows as $r ) {
							$vals = isset( $r['sizes'][ $sz ] ) ? (array) $r['sizes'][ $sz ] : array();
							echo '<td>' . esc_html( implode( '–', $vals ) ) . '</td>';
						}
						echo '</tr>';
					}
					echo '</tbody></table>';
					return;
				}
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

/**
 * Render star icons for the compact Merchzine-style Reviews section.
 */
function if_rv_stars_svg( $rating, $size = 15 ) {
	$rating = (int) round( (float) $rating );
	$out    = '<span class="if-rv__stars" aria-label="' . esc_attr( $rating . ' out of 5 stars' ) . '">';
	for ( $i = 1; $i <= 5; $i++ ) {
		$filled = $i <= $rating;
		$out   .= '<svg width="' . (int) $size . '" height="' . (int) $size . '" viewBox="0 0 24 24" class="if-rv__star' . ( $filled ? ' is-on' : '' ) . '" aria-hidden="true"><path d="M12 2.4l2.9 6 6.6.9-4.8 4.6 1.2 6.6L12 17.3l-5.9 3.2 1.2-6.6-4.8-4.6 6.6-.9z"/></svg>';
	}
	$out .= '</span>';
	return $out;
}

/**
 * Compact Merchzine-style full-width reviews section, placed below Related Products
 * (default layout) or via [if_pdp_reviews] (UX Block layouts).
 */
function if_pdp_reviews_html() {
	if ( ! is_singular( 'product' ) || ! ( comments_open() || get_comments_number() ) ) {
		return '';
	}
	global $product;
	if ( ! $product || ! $product instanceof WC_Product ) {
		$product = wc_get_product( get_the_ID() );
	}
	if ( ! $product ) {
		return '';
	}

	$product_id = $product->get_id();
	$comments   = get_comments(
		array(
			'post_id' => $product_id,
			'status'  => 'approve',
			'type'    => 'review',
			'orderby' => 'comment_date_gmt',
			'order'   => 'DESC',
		)
	);

	$counts      = array( 5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0 );
	$parsed      = array();
	$recommended = 0;

	foreach ( $comments as $c ) {
		$r = (int) get_comment_meta( $c->comment_ID, 'rating', true );
		if ( $r < 1 || $r > 5 ) {
			continue;
		}
		++$counts[ $r ];
		if ( $r >= 4 ) {
			++$recommended;
		}
		$parsed[] = array(
			'id'       => (int) $c->comment_ID,
			'author'   => $c->comment_author ? $c->comment_author : __( 'Customer', 'inkfrog' ),
			'date'     => date_i18n( 'M j, Y', strtotime( $c->comment_date ) ),
			'rating'   => $r,
			'content'  => trim( wp_strip_all_tags( $c->comment_content ) ),
			'verified' => function_exists( 'wc_review_is_from_verified_owner' ) && wc_review_is_from_verified_owner( $c->comment_ID ),
		);
	}

	$total   = count( $parsed );
	$sum     = 0;
	foreach ( $counts as $star => $cnt ) {
		$sum += $star * $cnt;
	}
	$avg     = $total > 0 ? round( $sum / $total, 1 ) : 0.0;
	$rec_pct = $total > 0 ? round( ( $recommended / $total ) * 100 ) : 0;

	$favorable = null;
	$critical  = null;
	foreach ( $parsed as $item ) {
		if ( $item['rating'] >= 4 ) {
			if ( null === $favorable || $item['rating'] > $favorable['rating'] || ( $item['rating'] === $favorable['rating'] && strlen( $item['content'] ) > strlen( $favorable['content'] ) ) ) {
				$favorable = $item;
			}
		} else {
			if ( null === $critical || $item['rating'] < $critical['rating'] || ( $item['rating'] === $critical['rating'] && strlen( $item['content'] ) > strlen( $critical['content'] ) ) ) {
				$critical = $item;
			}
		}
	}

	$render_featured = function ( $heading, $item, $filter_key, $chip_html, $empty_msg ) {
		?>
		<article class="if-rv__feat-card">
			<h3 class="if-rv__feat-title"><?php echo esc_html( $heading ); ?></h3>
			<?php if ( $item ) : ?>
				<?php
				$short = wp_trim_words( $item['content'], 28, '...' );
				$long  = ( $short !== $item['content'] );
				?>
				<?php echo if_rv_stars_svg( $item['rating'], 15 ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				<div class="if-rv__feat-author">
					<strong><?php echo esc_html( $item['author'] ); ?></strong>
					<span><?php echo esc_html( $item['date'] ); ?></span>
				</div>
				<p class="if-rv__feat-body" data-short="<?php echo esc_attr( $short ); ?>" data-full="<?php echo esc_attr( $item['content'] ); ?>"><?php echo esc_html( $short ); ?></p>
				<?php if ( $long ) : ?>
					<button type="button" class="if-rv__toggle-full"><?php esc_html_e( 'Show Full Review', 'inkfrog' ); ?></button>
				<?php endif; ?>
				<button type="button" class="if-rv__helpful" data-if-helpful="<?php echo (int) $item['id']; ?>">
					<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M7 22H4a2 2 0 0 1-2-2v-7a2 2 0 0 1 2-2h3m7-2V5a3 3 0 0 0-3-3l-4 9v11h11.28a2 2 0 0 0 2-1.7l1.38-9a2 2 0 0 0-2-2.3H14z"/></svg>
					<span><?php esc_html_e( 'Helpful', 'inkfrog' ); ?></span> <em data-count>0</em>
				</button>
			<?php else : ?>
				<p class="if-rv__feat-empty"><?php echo esc_html( $empty_msg ); ?></p>
			<?php endif; ?>
			<div class="if-rv__feat-foot">
				<span><?php esc_html_e( 'Show Reviews:', 'inkfrog' ); ?></span>
				<button type="button" class="if-rv__chip" data-if-rv-filter="<?php echo esc_attr( $filter_key ); ?>"><?php echo wp_kses_post( $chip_html ); ?></button>
			</div>
		</article>
		<?php
	};

	ob_start();
	?>
	<section id="reviews" class="if-pdp-reviews container">
		<div class="if-rv" data-if-reviews>
			<h2 class="if-rv__heading"><?php esc_html_e( 'Reviews', 'inkfrog' ); ?></h2>

			<div class="if-rv__top">
				<div class="if-rv__col if-rv__snapshot">
					<h3 class="if-rv__sub"><?php esc_html_e( 'Rating Snapshot', 'inkfrog' ); ?></h3>
					<p class="if-rv__hint"><?php esc_html_e( 'Select a row below to filter reviews.', 'inkfrog' ); ?></p>
					<div class="if-rv__bars">
						<?php for ( $star = 5; $star >= 1; $star-- ) : ?>
							<?php
							$cnt = $counts[ $star ];
							$pct = $total > 0 ? round( ( $cnt / $total ) * 100 ) : 0;
							?>
							<button type="button" class="if-rv__bar-row" data-if-rv-filter="<?php echo (int) $star; ?>" aria-pressed="false">
								<span class="if-rv__bar-label"><?php echo esc_html( $star . ( 1 === $star ? ' star' : ' stars' ) ); ?></span>
								<span class="if-rv__bar-track"><span class="if-rv__bar-fill" style="width:<?php echo (int) $pct; ?>%"></span></span>
								<span class="if-rv__bar-count"><?php echo (int) $cnt; ?></span>
							</button>
						<?php endfor; ?>
					</div>
				</div>

				<div class="if-rv__col if-rv__overall">
					<h3 class="if-rv__sub"><?php esc_html_e( 'Overall Rating', 'inkfrog' ); ?></h3>
					<div class="if-rv__score-row">
						<span class="if-rv__score"><?php echo esc_html( $total > 0 ? number_format( $avg, 1 ) : '0.0' ); ?></span>
						<span class="if-rv__total"><?php echo esc_html( sprintf( _n( '%d Review', '%d Reviews', $total, 'inkfrog' ), $total ) ); ?></span>
					</div>
					<p class="if-rv__rec">
						<?php if ( $total > 0 ) : ?>
							<?php echo esc_html( sprintf( '%1$d out of %2$d (%3$d%%) reviewers recommend this product', $recommended, $total, $rec_pct ) ); ?>
						<?php else : ?>
							<?php esc_html_e( 'No reviews yet — be the first to review this product.', 'inkfrog' ); ?>
						<?php endif; ?>
					</p>
				</div>

				<div class="if-rv__col if-rv__cta">
					<h3 class="if-rv__sub"><?php esc_html_e( 'Review this Product', 'inkfrog' ); ?></h3>
					<div class="if-rv__star-boxes" role="group" aria-label="<?php esc_attr_e( 'Select a rating to write a review', 'inkfrog' ); ?>">
						<?php for ( $i = 1; $i <= 5; $i++ ) : ?>
							<button type="button" class="if-rv__star-btn" data-if-rate="<?php echo (int) $i; ?>" aria-label="<?php echo esc_attr( sprintf( 'Rate %d out of 5 stars', $i ) ); ?>">
								<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M12 2.4l2.9 6 6.6.9-4.8 4.6 1.2 6.6L12 17.3l-5.9 3.2 1.2-6.6-4.8-4.6 6.6-.9z"/></svg>
							</button>
						<?php endfor; ?>
					</div>
					<p class="if-rv__hint"><?php esc_html_e( 'Adding a review will require a valid email for verification', 'inkfrog' ); ?></p>
				</div>
			</div>

			<?php if ( $total > 0 ) : ?>
				<div class="if-rv__featured">
					<?php
					$render_featured(
						__( 'Most Helpful Favorable Review', 'inkfrog' ),
						$favorable,
						'favorable',
						'5 &#9733; and 4 &#9733;',
						__( 'No favorable reviews yet.', 'inkfrog' )
					);
					$render_featured(
						__( 'Most Helpful Critical Review', 'inkfrog' ),
						$critical,
						'critical',
						'3 &#9733; 2 &#9733; and 1 &#9733;',
						__( 'No critical reviews yet — all ratings so far are 4★ or higher.', 'inkfrog' )
					);
					?>
				</div>
			<?php endif; ?>

			<?php
			$pending = isset( $_GET['unapproved'], $_GET['moderation-hash'] ) ? get_comment( absint( $_GET['unapproved'] ) ) : null; // phpcs:ignore WordPress.Security.NonceVerification
			if ( $pending && (int) $pending->comment_post_ID === $product_id && '0' === $pending->comment_approved && hash_equals( wp_hash( $pending->comment_date_gmt ), sanitize_text_field( wp_unslash( $_GET['moderation-hash'] ) ) ) ) : // phpcs:ignore WordPress.Security.NonceVerification
				?>
				<p class="woocommerce-info if-rv__pending"><?php esc_html_e( 'Thanks! Your review is awaiting approval.', 'inkfrog' ); ?></p>
			<?php endif; ?>

			<div class="if-rv__form-wrap" data-if-rv-form hidden>
				<?php comments_template(); ?>
			</div>

			<?php if ( $total > 0 ) : ?>
				<div class="if-rv__filter-bar" data-if-rv-filterbar hidden>
					<span data-if-rv-filterlabel></span>
					<button type="button" class="if-rv__clear-filter" data-if-rv-filter="all"><?php esc_html_e( 'Clear filter', 'inkfrog' ); ?> &times;</button>
				</div>

				<div class="if-rv__list" data-if-rv-list>
					<?php foreach ( $parsed as $item ) : ?>
						<article class="if-rv__item" data-rating="<?php echo (int) $item['rating']; ?>">
							<div class="if-rv__item-head">
								<?php echo if_rv_stars_svg( $item['rating'], 14 ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
								<strong class="if-rv__item-author"><?php echo esc_html( $item['author'] ); ?></strong>
								<?php if ( $item['verified'] ) : ?>
									<span class="if-rv__verified"><?php esc_html_e( 'Verified Buyer', 'inkfrog' ); ?></span>
								<?php endif; ?>
								<span class="if-rv__item-date"><?php echo esc_html( $item['date'] ); ?></span>
							</div>
							<p class="if-rv__item-body"><?php echo esc_html( $item['content'] ); ?></p>
						</article>
					<?php endforeach; ?>
					<p class="if-rv__empty-filter" data-if-rv-empty hidden><?php esc_html_e( 'No reviews match this rating filter.', 'inkfrog' ); ?></p>
				</div>
			<?php endif; ?>
		</div>
	</section>
	<?php
	return ob_get_clean();
}

/** Place Reviews at priority 30 so Related Products (priority 20) renders above Reviews. */
add_action(
	'woocommerce_after_single_product_summary',
	function () {
		echo if_pdp_reviews_html(); // phpcs:ignore WordPress.Security.EscapeOutput
	},
	30
);
