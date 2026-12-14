<?php
/**
 * Inkfrog Modern Checkout Order Review Table.
 * Override of woocommerce/checkout/review-order.php.
 */

defined( 'ABSPATH' ) || exit;
?>
<table class="shop_table woocommerce-checkout-review-order-table if-co-review-table">
	<tbody>
		<?php
		do_action( 'woocommerce_review_order_before_cart_contents' );

		foreach ( WC()->cart->get_cart() as $cart_item_key => $cart_item ) {
			$_product = apply_filters( 'woocommerce_cart_item_product', $cart_item['data'], $cart_item, $cart_item_key );

			if ( $_product && $_product->exists() && $cart_item['quantity'] > 0 && apply_filters( 'woocommerce_checkout_cart_item_visible', true, $cart_item, $cart_item_key ) ) {
				$thumb = $_product->get_image( 'woocommerce_thumbnail' );
				?>
				<tr class="<?php echo esc_attr( apply_filters( 'woocommerce_cart_item_class', 'cart_item if-co-item', $cart_item, $cart_item_key ) ); ?>">
					<td class="product-name">
						<div class="if-co-item__row">
							<div class="if-co-item__thumb">
								<?php echo $thumb; // phpcs:ignore WordPress.Security.EscapeOutput ?>
								<span class="if-co-item__qty"><?php echo absint( $cart_item['quantity'] ); ?></span>
							</div>
							<div class="if-co-item__meta">
								<span class="if-co-item__title"><?php echo esc_html( $_product->get_name() ); ?></span>
								<?php echo wc_get_formatted_cart_item_data( $cart_item ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
							</div>
						</div>
					</td>
					<td class="product-total">
						<?php echo apply_filters( 'woocommerce_cart_item_subtotal', WC()->cart->get_product_subtotal( $_product, $cart_item['quantity'] ), $cart_item, $cart_item_key ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
					</td>
				</tr>
				<?php
			}
		}

		do_action( 'woocommerce_review_order_after_cart_contents' );
		?>
	</tbody>
	<tfoot>
		<?php if ( wc_coupons_enabled() ) : ?>
			<tr class="if-co-coupon-row">
				<td colspan="2">
					<div class="if-co-coupon-head">
						<button type="button" class="if-co-coupon-toggle" aria-expanded="false">
							<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/><line x1="7" y1="7" x2="7.01" y2="7"/></svg>
							<span><?php esc_html_e( 'Have a coupon code?', 'inkfrog' ); ?></span>
						</button>
						<button type="button" class="if-co-coupon-toggle if-co-coupon-toggle--action" aria-expanded="false"><?php esc_html_e( 'Add', 'inkfrog' ); ?></button>
					</div>
					<div class="if-co-coupon-box" hidden>
						<div class="if-co-coupon-fields">
							<input type="text" class="input-text if-co-coupon-input" placeholder="<?php esc_attr_e( 'Coupon code', 'inkfrog' ); ?>" autocomplete="off" />
							<button type="button" class="button if-co-coupon-apply"><?php esc_html_e( 'Apply', 'inkfrog' ); ?></button>
						</div>
					</div>
				</td>
			</tr>
		<?php endif; ?>

		<tr class="cart-subtotal">
			<th><?php esc_html_e( 'Subtotal', 'woocommerce' ); ?></th>
			<td><?php wc_cart_totals_subtotal_html(); ?></td>
		</tr>

		<?php foreach ( WC()->cart->get_coupons() as $code => $coupon ) : ?>
			<tr class="cart-discount coupon-<?php echo esc_attr( sanitize_title( $code ) ); ?>">
				<th><?php wc_cart_totals_coupon_label( $coupon ); ?></th>
				<td><?php wc_cart_totals_coupon_html( $coupon ); ?></td>
			</tr>
		<?php endforeach; ?>

		<?php if ( WC()->cart->needs_shipping() && WC()->cart->show_shipping() ) : ?>
			<?php do_action( 'woocommerce_review_order_before_shipping' ); ?>
			<tr class="if-co-review-shipping">
				<th><?php esc_html_e( 'Shipping', 'woocommerce' ); ?></th>
				<td>
					<?php
					$packages = WC()->shipping()->get_packages();
					$chosen   = (array) WC()->session->get( 'chosen_shipping_methods' );
					$label    = __( 'Calculated at next step', 'inkfrog' );
					$all_set  = ! empty( $packages );
					foreach ( $packages as $i => $package ) {
						if ( empty( $chosen[ $i ] ) || ! isset( $package['rates'][ $chosen[ $i ] ] ) ) {
							$all_set = false;
						}
					}
					if ( $all_set ) {
						$label = WC()->cart->get_cart_shipping_total();
					}
					echo wp_kses_post( $label );
					?>
				</td>
			</tr>
			<?php do_action( 'woocommerce_review_order_after_shipping' ); ?>
		<?php endif; ?>

		<?php foreach ( WC()->cart->get_fees() as $fee ) : ?>
			<tr class="fee">
				<th><?php echo esc_html( $fee->name ); ?></th>
				<td><?php wc_cart_totals_fee_html( $fee ); ?></td>
			</tr>
		<?php endforeach; ?>

		<?php if ( wc_tax_enabled() && ! WC()->cart->display_prices_including_tax() ) : ?>
			<?php if ( 'itemized' === get_option( 'woocommerce_tax_total_display' ) ) : ?>
				<?php foreach ( WC()->cart->get_tax_totals() as $code => $tax ) : ?>
					<tr class="tax-rate tax-rate-<?php echo esc_attr( sanitize_title( $code ) ); ?>">
						<th><?php echo esc_html( $tax->label ); ?></th>
						<td><?php echo wp_kses_post( $tax->formatted_amount ); ?></td>
					</tr>
				<?php endforeach; ?>
			<?php else : ?>
				<tr class="tax-total">
					<th><?php echo esc_html( WC()->countries->tax_or_vat() ); ?></th>
					<td><?php wc_cart_totals_taxes_total_html(); ?></td>
				</tr>
			<?php endif; ?>
		<?php endif; ?>

		<?php do_action( 'woocommerce_review_order_before_order_total' ); ?>

		<tr class="order-total">
			<th><?php esc_html_e( 'Total', 'woocommerce' ); ?></th>
			<td><?php wc_cart_totals_order_total_html(); ?></td>
		</tr>

		<?php do_action( 'woocommerce_review_order_after_order_total' ); ?>
	</tfoot>
</table>
