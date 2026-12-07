<?php
/**
 * Inkfrog off-canvas basket (overrides Flatsome/WooCommerce mini-cart).
 *
 * Rendered inside .widget_shopping_cart_content, so WooCommerce cart fragments refresh it.
 */

defined( 'ABSPATH' ) || exit;

$if_cart      = WC()->cart;
$if_progress  = if_free_shipping_progress();
$if_threshold = $if_progress ? $if_progress['min'] : 0;
$if_subtotal  = $if_progress ? $if_progress['total'] : 0;
$if_trash     = '<svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path d="M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13M10 11v6M14 11v6" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linejoin="round"/></svg>';

do_action( 'woocommerce_before_mini_cart' );
?>
<div class="if-basket">
	<h2 class="if-basket__title"><?php esc_html_e( 'Your basket', 'inkfrog' ); ?></h2>

	<?php if ( $if_threshold > 0 ) : ?>
		<?php
		$if_left = max( 0, $if_threshold - $if_subtotal );
		$if_pct  = min( 100, $if_subtotal / $if_threshold * 100 );
		?>
		<div class="if-ship<?php echo $if_left > 0 ? '' : ' is-unlocked'; ?>">
			<p class="if-ship__msg">
				<?php
				if ( $if_left > 0 ) {
					/* translators: %s: amount left */
					printf( wp_kses_post( __( 'You’re <strong>%s</strong> away from free shipping.', 'inkfrog' ) ), wp_kses_post( wc_price( $if_left ) ) );
				} else {
					echo wp_kses_post( __( '<strong>Free shipping unlocked!</strong> Your order ships free.', 'inkfrog' ) );
				}
				?>
			</p>
			<div class="if-ship__bar" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?php echo esc_attr( round( $if_pct ) ); ?>">
				<span style="width:<?php echo esc_attr( round( $if_pct, 1 ) ); ?>%"></span>
				<i class="if-ship__goal"></i>
			</div>
			<div class="if-ship__labels"><span><?php esc_html_e( 'Free shipping', 'inkfrog' ); ?></span><span><?php echo wp_kses_post( wc_price( $if_threshold, array( 'decimals' => 0 ) ) ); ?></span></div>
		</div>
	<?php endif; ?>

	<?php if ( $if_cart && ! $if_cart->is_empty() ) : ?>
		<ul class="woocommerce-mini-cart cart_list product_list_widget if-basket__items">
			<?php
			do_action( 'woocommerce_before_mini_cart_contents' );
			foreach ( $if_cart->get_cart() as $cart_item_key => $cart_item ) :
				$_product = apply_filters( 'woocommerce_cart_item_product', $cart_item['data'], $cart_item, $cart_item_key );
				if ( ! $_product instanceof WC_Product || ! $_product->exists() || $cart_item['quantity'] <= 0 || ! apply_filters( 'woocommerce_widget_cart_item_visible', true, $cart_item, $cart_item_key ) ) {
					continue;
				}
				$if_name    = apply_filters( 'woocommerce_cart_item_name', $_product->get_title(), $cart_item, $cart_item_key );
				$if_link    = apply_filters( 'woocommerce_cart_item_permalink', $_product->is_visible() ? $_product->get_permalink( $cart_item ) : '', $cart_item, $cart_item_key );
				$if_regular = (float) $_product->get_regular_price() * $cart_item['quantity'];
				$if_max     = $_product->get_max_purchase_quantity();
				$if_line    = (float) $cart_item['line_subtotal'] + ( $if_cart->display_prices_including_tax() ? (float) $cart_item['line_subtotal_tax'] : 0 );
				?>
				<li class="woocommerce-mini-cart-item mini_cart_item if-item" data-key="<?php echo esc_attr( $cart_item_key ); ?>">
					<a class="if-item__img" href="<?php echo esc_url( $if_link ); ?>"><?php echo $_product->get_image( 'woocommerce_thumbnail' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></a>
					<div class="if-item__body">
						<div class="if-item__top">
							<a class="if-item__name" href="<?php echo esc_url( $if_link ); ?>"><?php echo wp_kses_post( $if_name ); ?></a>
							<div class="if-item__price">
								<?php if ( $if_regular > $if_line ) : ?>
									<del><?php echo wp_kses_post( wc_price( $if_regular ) ); ?></del>
								<?php endif; ?>
								<strong><?php echo wp_kses_post( wc_price( $if_line ) ); ?></strong>
							</div>
						</div>
						<?php echo wc_get_formatted_cart_item_data( $cart_item ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
						<div class="if-item__actions">
							<div class="if-qty">
								<button type="button" data-if-qty="<?php echo esc_attr( $cart_item['quantity'] - 1 ); ?>" aria-label="<?php esc_attr_e( 'Decrease quantity', 'inkfrog' ); ?>">&minus;</button>
								<span><?php echo esc_html( $cart_item['quantity'] ); ?></span>
								<button type="button" data-if-qty="<?php echo esc_attr( $cart_item['quantity'] + 1 ); ?>"<?php disabled( $if_max > 0 && $cart_item['quantity'] >= $if_max ); ?> aria-label="<?php esc_attr_e( 'Increase quantity', 'inkfrog' ); ?>">+</button>
							</div>
							<button type="button" class="if-item__remove" data-if-qty="0" aria-label="<?php echo esc_attr( sprintf( __( 'Remove %s from cart', 'woocommerce' ), wp_strip_all_tags( $if_name ) ) ); ?>"><?php echo $if_trash; // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
						</div>
					</div>
				</li>
			<?php endforeach; ?>
			<?php do_action( 'woocommerce_mini_cart_contents' ); ?>
		</ul>
	<?php else : ?>
		<div class="if-basket__empty">
			<p class="woocommerce-mini-cart__empty-message"><?php esc_html_e( 'Your basket is empty.', 'inkfrog' ); ?></p>
			<a class="button is-outline" href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>"><?php esc_html_e( 'Shop all designs', 'inkfrog' ); ?></a>
		</div>
	<?php endif; ?>

	<?php $if_suggestions = if_basket_suggestions(); ?>
	<?php if ( $if_suggestions ) : ?>
		<div class="if-also">
			<h3><?php esc_html_e( 'People also loved', 'inkfrog' ); ?></h3>
			<?php foreach ( $if_suggestions as $if_product ) : ?>
				<?php $if_sizes = wc_get_product_terms( $if_product->get_id(), 'pa_size', array( 'fields' => 'all' ) ); ?>
				<div class="if-also__item">
					<a class="if-also__img" href="<?php echo esc_url( $if_product->get_permalink() ); ?>"><?php echo $if_product->get_image( 'woocommerce_thumbnail' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></a>
					<div class="if-also__body">
						<div class="if-item__top">
							<a class="if-item__name" href="<?php echo esc_url( $if_product->get_permalink() ); ?>"><?php echo esc_html( $if_product->get_name() ); ?></a>
							<span class="if-item__price"><?php echo wp_kses_post( $if_product->get_price_html() ); ?></span>
						</div>
						<?php if ( $if_sizes ) : ?>
							<form class="if-quick" data-product="<?php echo esc_attr( $if_product->get_id() ); ?>">
								<label class="screen-reader-text" for="if-size-<?php echo esc_attr( $if_product->get_id() ); ?>"><?php esc_html_e( 'Size', 'inkfrog' ); ?></label>
								<select id="if-size-<?php echo esc_attr( $if_product->get_id() ); ?>" name="size">
									<?php foreach ( $if_sizes as $if_size ) : ?>
										<option value="<?php echo esc_attr( $if_size->slug ); ?>"<?php selected( 'm', $if_size->slug ); ?>><?php echo esc_html( $if_size->name ); ?></option>
									<?php endforeach; ?>
								</select>
								<button type="submit" class="button is-outline"><?php esc_html_e( 'Add to basket', 'inkfrog' ); ?></button>
							</form>
						<?php else : ?>
							<a class="button is-outline" href="<?php echo esc_url( $if_product->get_permalink() ); ?>"><?php esc_html_e( 'View design', 'inkfrog' ); ?></a>
						<?php endif; ?>
					</div>
				</div>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>

	<?php if ( $if_cart && ! $if_cart->is_empty() ) : ?>
		<div class="if-basket__foot">
			<a class="button if-checkout" href="<?php echo esc_url( wc_get_checkout_url() ); ?>">
				<svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true"><path d="M6 11h12v9H6zM8.5 11V8a3.5 3.5 0 0 1 7 0v3" fill="none" stroke="currentColor" stroke-width="1.6"/></svg>
				<?php esc_html_e( 'Checkout', 'woocommerce' ); ?> &bull; <?php echo wp_kses_post( $if_cart->get_cart_subtotal() ); ?>
			</a>
			<a class="if-basket__viewcart" href="<?php echo esc_url( wc_get_cart_url() ); ?>"><?php esc_html_e( 'View basket', 'inkfrog' ); ?></a>
		</div>
	<?php endif; ?>
</div>
<?php do_action( 'woocommerce_after_mini_cart' ); ?>
