<?php
/**
 * Compact product layout (modelled on the Walcial "Sunrise Trail" page), packaged as the
 * "PDP: Compact" UX Block. Assign it per product (Product data > Custom product layout) or
 * shop-wide (Customizer > WooCommerce > Product Page > Layout: Custom). Unassigned products
 * keep the default Inkfrog product page.
 */

defined( 'ABSPATH' ) || exit;

/** True when the product's Flatsome custom layout renders reviews itself via [if_pdp_reviews]. */
function if_pdp_compact_active( $product_id ) {
	if ( ! function_exists( 'flatsome_product_block' ) ) {
		return false;
	}
	$layout = flatsome_product_block( $product_id );
	return ! empty( $layout['id'] ) && has_shortcode( (string) get_post_field( 'post_content', $layout['id'] ), 'if_pdp_reviews' );
}

add_filter(
	'body_class',
	function ( $classes ) {
		if ( function_exists( 'is_product' ) && is_product() && if_pdp_compact_active( get_queried_object_id() ) ) {
			$classes[] = 'if-pdp-compact';
		}
		return $classes;
	}
);

/** Artist eyebrow, title, byline + rating, fit price. */
add_shortcode(
	'if_pdp_header',
	function () {
		if ( ! isset( $GLOBALS['product'] ) || ! $GLOBALS['product'] instanceof WC_Product ) {
			return '';
		}
		ob_start();
		if_pdp_eyebrow();
		woocommerce_template_single_title();
		if_pdp_byline();
		if_pdp_price();
		return ob_get_clean();
	}
);

/** Satisfaction promise, "Printed on demand" box and trust line under Add to cart. */
add_shortcode(
	'if_pdp_promise',
	function () {
		$returns = home_url( '/returns/' );
		ob_start();
		?>
		<p class="if-promise"><a href="<?php echo esc_url( $returns ); ?>">100% Happiness Guarantee</a>. Wrong, damaged or not what you expected? We replace or exchange it free.</p>
		<div class="if-made">
			<h4><?php esc_html_e( 'Printed on demand for you', 'inkfrog' ); ?></h4>
			<ul>
				<li><?php esc_html_e( 'Ships in 3–5 business days', 'inkfrog' ); ?></li>
				<li><?php esc_html_e( 'Free US shipping over $75', 'inkfrog' ); ?></li>
				<li><?php esc_html_e( 'The artist gets paid on every sale', 'inkfrog' ); ?></li>
			</ul>
		</div>
		<p class="if-trustline"><a href="<?php echo esc_url( $returns ); ?>"><?php esc_html_e( 'Easy returns', 'inkfrog' ); ?></a> · <?php esc_html_e( 'Secure checkout', 'inkfrog' ); ?> · <?php esc_html_e( 'Supports the artist', 'inkfrog' ); ?></p>
		<?php
		return ob_get_clean();
	}
);

/** Full-width reviews section (the compact layout drops the Reviews accordion item). */
add_shortcode(
	'if_pdp_reviews',
	function () {
		if ( ! is_singular( 'product' ) || ! ( comments_open() || get_comments_number() ) ) {
			return '';
		}
		ob_start();
		echo '<section class="if-pdp-reviews">';
		comments_template();
		echo '</section>';
		return ob_get_clean();
	}
);
