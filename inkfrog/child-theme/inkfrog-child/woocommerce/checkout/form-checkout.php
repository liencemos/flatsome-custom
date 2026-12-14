<?php
/**
 * Inkfrog Modern Split-Screen Multi-Step Checkout Template.
 * Override of woocommerce/checkout/form-checkout.php.
 */

defined( 'ABSPATH' ) || exit;

if ( ! $checkout->is_registration_enabled() && $checkout->is_registration_required() && ! is_user_logged_in() ) {
	do_action( 'woocommerce_before_checkout_form', $checkout );
	echo esc_html( apply_filters( 'woocommerce_checkout_must_be_logged_in_message', __( 'You must be logged in to checkout.', 'woocommerce' ) ) );
	return;
}

$need_shipping = WC()->cart && WC()->cart->needs_shipping();
?>

<div class="if-co-bg" aria-hidden="true">
	<div class="if-co-bg__left"></div>
	<div class="if-co-bg__right"></div>
</div>

<div class="if-co-wrap" data-current-step="information">
	<!-- Left Column: Brand, Breadcrumb Steps & Form -->
	<div class="if-co-left">
		<div class="if-co-top">
			<div class="if-co-brand-row">
				<a class="if-co-back" href="<?php echo esc_url( wc_get_cart_url() ); ?>" aria-label="<?php esc_attr_e( 'Back to cart', 'inkfrog' ); ?>">
					<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M19 12H5M12 19l-7-7 7-7"/></svg>
				</a>
				<a class="if-co-logo" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php echo esc_html( get_bloginfo( 'name' ) ); ?></a>
			</div>

			<nav class="if-co-steps" aria-label="<?php esc_attr_e( 'Checkout steps', 'inkfrog' ); ?>">
				<a href="<?php echo esc_url( wc_get_cart_url() ); ?>" class="if-co-steps__item"><?php esc_html_e( 'Cart', 'inkfrog' ); ?></a>
				<span class="if-co-steps__sep" aria-hidden="true">›</span>
				<button type="button" class="if-co-steps__item is-active" data-goto-step="information"><?php esc_html_e( 'Information', 'inkfrog' ); ?></button>
				<?php if ( $need_shipping ) : ?>
					<span class="if-co-steps__sep" aria-hidden="true">›</span>
					<button type="button" class="if-co-steps__item" data-goto-step="shipping"><?php esc_html_e( 'Shipping', 'inkfrog' ); ?></button>
				<?php endif; ?>
				<span class="if-co-steps__sep" aria-hidden="true">›</span>
				<button type="button" class="if-co-steps__item" data-goto-step="payment"><?php esc_html_e( 'Payment', 'inkfrog' ); ?></button>
			</nav>
		</div>

		<!-- Mobile Order Summary Toggle -->
		<button type="button" class="if-co-mobile-toggle" aria-expanded="false" aria-controls="if-co-right">
			<span class="if-co-mobile-toggle__left">
				<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M6 6h15l-1.5 9h-12z"/><circle cx="9" cy="20" r="1"/><circle cx="18" cy="20" r="1"/><path d="M6 6L5 3H2"/></svg>
				<span class="if-co-mobile-toggle__label"><?php esc_html_e( 'Show order summary', 'inkfrog' ); ?></span>
				<svg class="if-co-mobile-toggle__chev" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m6 9 6 6 6-6"/></svg>
			</span>
			<span class="if-co-mobile-total"><?php wc_cart_totals_order_total_html(); ?></span>
		</button>

		<div class="if-co-notices" aria-live="polite"></div>

		<?php do_action( 'woocommerce_before_checkout_form', $checkout ); ?>

		<form name="checkout" method="post" class="checkout woocommerce-checkout if-co-form" action="<?php echo esc_url( wc_get_checkout_url() ); ?>" enctype="multipart/form-data">
			<!-- Summary Card shown on Step 2 (Shipping) & Step 3 (Payment) -->
			<div class="if-co-summary-card" id="if-co-summary-card" hidden>
				<div class="if-co-summary-row">
					<span class="if-co-summary-row__label"><?php esc_html_e( 'Contact', 'inkfrog' ); ?></span>
					<span class="if-co-summary-row__val if-co-summary-email"></span>
					<button type="button" class="if-co-summary-row__change" data-goto-step="information"><?php esc_html_e( 'Change', 'inkfrog' ); ?></button>
				</div>
				<?php if ( $need_shipping ) : ?>
					<div class="if-co-summary-row">
						<span class="if-co-summary-row__label"><?php esc_html_e( 'Ship to', 'inkfrog' ); ?></span>
						<span class="if-co-summary-row__val"><span class="if-co-summary-addr"></span></span>
						<button type="button" class="if-co-summary-row__change" data-goto-step="information"><?php esc_html_e( 'Change', 'inkfrog' ); ?></button>
					</div>
					<div class="if-co-summary-row if-co-summary-row--method" hidden>
						<span class="if-co-summary-row__label"><?php esc_html_e( 'Method', 'inkfrog' ); ?></span>
						<span class="if-co-summary-row__val if-co-summary-method"></span>
						<button type="button" class="if-co-summary-row__change" data-goto-step="shipping"><?php esc_html_e( 'Change', 'inkfrog' ); ?></button>
					</div>
				<?php endif; ?>
			</div>

			<?php if ( $checkout->get_checkout_fields() ) : ?>
				<?php do_action( 'woocommerce_checkout_before_customer_details' ); ?>

				<!-- STEP 1: INFORMATION -->
				<section class="if-co-pane is-active" data-step-pane="information">
					<div id="customer_details" class="if-co-customer-details">
						<div class="if-co-billing">
							<?php do_action( 'woocommerce_checkout_billing' ); ?>
						</div>
						<div class="if-co-shipping-fields">
							<?php do_action( 'woocommerce_checkout_shipping' ); ?>
						</div>
					</div>

					<div class="if-co-actions">
						<a href="<?php echo esc_url( wc_get_cart_url() ); ?>" class="if-co-back-link">‹ <?php esc_html_e( 'Return to cart', 'inkfrog' ); ?></a>
						<button type="button" class="button if-co-next-btn" data-next-step="<?php echo $need_shipping ? 'shipping' : 'payment'; ?>">
							<?php echo $need_shipping ? esc_html__( 'Continue to shipping', 'inkfrog' ) : esc_html__( 'Continue to payment', 'inkfrog' ); ?>
						</button>
					</div>
				</section>

				<?php do_action( 'woocommerce_checkout_after_customer_details' ); ?>
			<?php endif; ?>

			<?php if ( $need_shipping ) : ?>
				<!-- STEP 2: SHIPPING -->
				<section class="if-co-pane" data-step-pane="shipping" hidden>
					<h3 class="if-co-heading"><?php esc_html_e( 'Shipping method', 'inkfrog' ); ?></h3>
					<div class="if-co-shipping-wrap">
						<table class="if-co-shipping-table">
							<tbody>
								<?php wc_cart_totals_shipping_html(); ?>
							</tbody>
						</table>
					</div>

					<div class="if-co-actions">
						<button type="button" class="if-co-back-link" data-goto-step="information">‹ <?php esc_html_e( 'Return to information', 'inkfrog' ); ?></button>
						<button type="button" class="button if-co-next-btn" data-next-step="payment">
							<?php esc_html_e( 'Continue to payment', 'inkfrog' ); ?>
						</button>
					</div>
				</section>
			<?php endif; ?>

			<!-- STEP 3: PAYMENT -->
			<section class="if-co-pane" data-step-pane="payment" hidden>
				<h3 class="if-co-heading"><?php esc_html_e( 'Payment', 'inkfrog' ); ?></h3>
				<p class="if-co-sub"><?php esc_html_e( 'All transactions are secure and encrypted.', 'inkfrog' ); ?></p>

				<div id="if-co-payment-wrap" class="if-co-payment-wrap">
					<?php woocommerce_checkout_payment(); ?>
				</div>

				<div class="if-co-actions if-co-actions--payment">
					<button type="button" class="if-co-back-link" data-goto-step="<?php echo $need_shipping ? 'shipping' : 'information'; ?>">
						‹ <?php echo $need_shipping ? esc_html__( 'Return to shipping', 'inkfrog' ) : esc_html__( 'Return to information', 'inkfrog' ); ?>
					</button>
				</div>
			</section>
		</form>

		<footer class="if-co-footer">
			<a href="<?php echo esc_url( home_url( '/returns/' ) ); ?>"><?php esc_html_e( 'Refund policy', 'inkfrog' ); ?></a>
			<a href="<?php echo esc_url( home_url( '/shipping/' ) ); ?>"><?php esc_html_e( 'Shipping policy', 'inkfrog' ); ?></a>
			<a href="<?php echo esc_url( home_url( '/privacy-policy/' ) ); ?>"><?php esc_html_e( 'Privacy policy', 'inkfrog' ); ?></a>
			<a href="<?php echo esc_url( home_url( '/terms/' ) ); ?>"><?php esc_html_e( 'Terms of service', 'inkfrog' ); ?></a>
		</footer>

		<?php do_action( 'woocommerce_after_checkout_form', $checkout ); ?>
	</div>

	<!-- Right Column: Sticky Order Summary -->
	<aside id="if-co-right" class="if-co-right" aria-label="<?php esc_attr_e( 'Order summary', 'inkfrog' ); ?>">
		<div class="if-co-right__inner">
			<?php do_action( 'woocommerce_checkout_before_order_review_heading' ); ?>
			<h3 id="order_review_heading" class="if-co-heading"><?php esc_html_e( 'Your Order', 'inkfrog' ); ?></h3>
			<?php do_action( 'woocommerce_checkout_before_order_review' ); ?>

			<div id="order_review" class="woocommerce-checkout-review-order">
				<?php do_action( 'woocommerce_checkout_order_review' ); ?>
			</div>

			<?php do_action( 'woocommerce_checkout_after_order_review' ); ?>
		</div>
	</aside>
</div>
