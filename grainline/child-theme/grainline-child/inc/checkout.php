<?php
/**
 * Grainline's classic Checkout presentation.
 */

defined( 'ABSPATH' ) || exit;

function gl_checkout_layout() {
	return function_exists( 'is_checkout' ) && is_checkout() && ! is_wc_endpoint_url()
		&& has_shortcode( get_post_field( 'post_content', get_queried_object_id() ), 'woocommerce_checkout' );
}

add_filter(
	'woocommerce_checkout_fields',
	function ( $fields ) {
		if ( gl_checkout_layout() && isset( $fields['billing']['billing_email'] ) ) {
			$fields['billing']['billing_email']['priority'] = 5;
			$fields['billing']['billing_email']['class'] = array_unique( array_merge( $fields['billing']['billing_email']['class'] ?? array(), array( 'form-row-wide' ) ) );
		}
		return $fields;
	},
	20
);

add_action(
	'wp_enqueue_scripts',
	function () {
		if ( ! gl_checkout_layout() ) {
			return;
		}
		wp_enqueue_style( 'gl-checkout', GL_URL . '/assets/css/checkout.css', array( 'grainline-child' ), (string) filemtime( GL_DIR . '/assets/css/checkout.css' ) );
		wp_enqueue_script( 'gl-checkout', GL_URL . '/assets/js/checkout.js', array( 'wc-checkout' ), (string) filemtime( GL_DIR . '/assets/js/checkout.js' ), true );
		wp_localize_script(
			'gl-checkout',
			'glCheckout',
			array(
				'required' => __( 'Please complete this field.', 'grainline' ),
				'invalid'  => __( 'Please check this field.', 'grainline' ),
				'contact'  => __( 'Contact', 'grainline' ),
				'shipTo'   => __( 'Ship to', 'grainline' ),
				'method'   => __( 'Method', 'grainline' ),
				'change'   => __( 'Change', 'grainline' ),
				'applied'  => __( 'Discount applied.', 'grainline' ),
				'couponError' => __( 'Unable to apply this discount code.', 'grainline' ),
			)
		);
	},
	30
);

add_action(
	'woocommerce_before_checkout_form',
	function ( $checkout ) {
		if ( ! gl_checkout_layout() ) {
			return;
		}
		if ( $checkout->get_checkout_fields() ) {
			remove_action( 'woocommerce_checkout_order_review', 'woocommerce_checkout_payment', 20 );
			add_action( 'woocommerce_checkout_after_customer_details', 'gl_checkout_shipping_panel', 10 );
			add_action( 'woocommerce_checkout_after_customer_details', 'gl_checkout_payment_panel', 20 );
		}
		?>
		<header class="gl-checkout-intro">
			<h1><a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php bloginfo( 'name' ); ?><span class="screen-reader-text"> — <?php esc_html_e( 'Checkout', 'grainline' ); ?></span></a></h1>
			<span><?php esc_html_e( 'Secure checkout', 'grainline' ); ?></span>
			<a href="<?php echo esc_url( wc_get_cart_url() ); ?>"><?php esc_html_e( 'Bag', 'grainline' ); ?></a>
		</header>
		<?php
	},
	5
);

add_action(
	'woocommerce_checkout_before_customer_details',
	function () {
		if ( ! gl_checkout_layout() ) {
			return;
		}
		$stages = array( 'details' => __( 'Information', 'grainline' ) );
		if ( WC()->cart->needs_shipping() ) {
			$stages['delivery'] = __( 'Shipping', 'grainline' );
		}
		$stages['payment'] = __( 'Payment', 'grainline' );
		?>
		<nav class="gl-checkout-stages" aria-label="<?php esc_attr_e( 'Checkout sections', 'grainline' ); ?>" hidden>
			<ol>
				<li><a href="<?php echo esc_url( wc_get_cart_url() ); ?>"><?php esc_html_e( 'Bag', 'grainline' ); ?></a></li>
				<?php foreach ( $stages as $stage => $label ) : ?>
					<li><button type="button" data-gl-stage="<?php echo esc_attr( $stage ); ?>"><?php echo esc_html( $label ); ?></button></li>
				<?php endforeach; ?>
			</ol>
		</nav>
		<section id="gl-checkout-details" class="gl-checkout-panel" aria-labelledby="gl-checkout-details-title">
			<h2 id="gl-checkout-details-title"><?php esc_html_e( 'Contact', 'grainline' ); ?></h2>
		<?php
	},
	100
);

function gl_checkout_shipping_panel() {
	$shipping = WC()->cart->needs_shipping();
	?>
	<div class="gl-checkout-actions">
		<a href="<?php echo esc_url( wc_get_cart_url() ); ?>"><?php esc_html_e( 'Return to bag', 'grainline' ); ?></a>
		<?php gl_checkout_continue( $shipping ? __( 'Continue to shipping', 'grainline' ) : __( 'Continue to payment', 'grainline' ) ); ?>
	</div>
	<?php
	echo '</section>';
	if ( ! $shipping ) {
		return;
	}
	?>
	<section id="gl-checkout-delivery" class="gl-checkout-panel" aria-labelledby="gl-checkout-delivery-title" hidden>
		<div class="gl-checkout-recap"></div>
		<h2 id="gl-checkout-delivery-title"><?php esc_html_e( 'Shipping method', 'grainline' ); ?></h2>
		<table class="gl-checkout-rates"><tbody></tbody></table>
		<p class="gl-checkout-shipping-error" role="alert" tabindex="-1" hidden><?php esc_html_e( 'Choose an available shipping method before continuing. If none is shown, check your delivery address under Information.', 'grainline' ); ?></p>
		<div class="gl-checkout-actions">
			<?php gl_checkout_back( 'details', __( 'Return to information', 'grainline' ) ); ?>
			<?php gl_checkout_continue( __( 'Continue to payment', 'grainline' ) ); ?>
		</div>
	</section>
	<?php
}

function gl_checkout_continue( $label ) {
	printf( '<button type="button" class="button gl-checkout-next" hidden>%s <span aria-hidden="true">→</span></button>', esc_html( $label ) );
}

function gl_checkout_back( $stage, $label ) {
	printf( '<button type="button" class="gl-checkout-back" data-gl-go="%1$s">%2$s</button>', esc_attr( $stage ), esc_html( $label ) );
}

function gl_checkout_payment_panel() {
	$shipping = WC()->cart->needs_shipping();
	?>
	<section id="gl-checkout-payment" class="gl-checkout-panel" aria-labelledby="gl-checkout-payment-title">
		<div class="gl-checkout-recap"></div>
		<h2 id="gl-checkout-payment-title"><?php esc_html_e( 'Payment', 'grainline' ); ?></h2>
		<p class="gl-checkout-muted"><?php esc_html_e( 'All transactions are secure and encrypted.', 'grainline' ); ?></p>
		<?php woocommerce_checkout_payment(); ?>
		<div class="gl-checkout-actions">
			<?php gl_checkout_back( $shipping ? 'delivery' : 'details', $shipping ? __( 'Return to shipping', 'grainline' ) : __( 'Return to information', 'grainline' ) ); ?>
		</div>
	</section>
	<?php
}

add_action(
	'woocommerce_checkout_before_order_review_heading',
	function () {
		if ( gl_checkout_layout() ) {
			?>
			<button type="button" class="gl-checkout-summary-toggle" aria-controls="gl-checkout-summary" aria-expanded="true" hidden>
				<span><span class="gl-summary-show"><?php esc_html_e( 'Show order summary', 'grainline' ); ?></span><span class="gl-summary-hide"><?php esc_html_e( 'Hide order summary', 'grainline' ); ?></span></span><strong></strong>
			</button>
			<div id="gl-checkout-summary">
			<?php
		}
	}
);

add_action(
	'woocommerce_checkout_after_order_review',
	function () {
		if ( gl_checkout_layout() ) {
			?>
				<div class="gl-checkout-coupon" hidden>
					<label class="screen-reader-text" for="gl-checkout-code"><?php esc_html_e( 'Discount code', 'grainline' ); ?></label>
					<input id="gl-checkout-code" class="input-text" type="text" placeholder="<?php esc_attr_e( 'Discount code', 'grainline' ); ?>" autocomplete="off">
					<button type="button" class="button"><?php esc_html_e( 'Apply', 'grainline' ); ?></button>
				</div>
				<p class="gl-checkout-coupon-note" role="status" hidden></p>
				<?php echo gl_checkout_progress_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<p class="gl-checkout-note"><?php esc_html_e( 'Need help with your order?', 'grainline' ); ?> <a href="<?php echo esc_url( home_url( '/contact/' ) ); ?>"><?php esc_html_e( 'Contact us', 'grainline' ); ?></a></p>
			</div>
			<?php
		}
	}
);

function gl_checkout_progress_html() {
	ob_start();
	gl_bag_progress();
	return '<div class="gl-checkout-progress">' . ob_get_clean() . '</div>';
}

add_filter(
	'woocommerce_update_order_review_fragments',
	function ( $fragments ) {
		$fragments['.gl-checkout-progress'] = gl_checkout_progress_html();
		return $fragments;
	}
);

add_action(
	'woocommerce_after_checkout_form',
	function () {
		if ( ! gl_checkout_layout() ) {
			return;
		}
		$return_policy = get_page_by_path( 'return-refund-policy', OBJECT, array( 'page' ) );
		$links         = array(
			__( 'Privacy Policy', 'grainline' ) => get_privacy_policy_url(),
			__( 'Terms of Service', 'grainline' ) => wc_get_page_permalink( 'terms', '' ),
			__( 'Return & Refund Policy', 'grainline' ) => $return_policy && 'publish' === $return_policy->post_status ? get_permalink( $return_policy ) : '',
			__( 'Contact', 'grainline' ) => home_url( '/contact/' ),
		);
		echo '<nav class="gl-checkout-legal" aria-label="' . esc_attr__( 'Checkout policies', 'grainline' ) . '">';
		foreach ( $links as $label => $url ) {
			if ( $url ) {
				printf( '<a href="%1$s">%2$s</a>', esc_url( $url ), esc_html( $label ) );
			}
		}
		echo '</nav>';
	}
);

add_filter(
	'woocommerce_cart_item_name',
	function ( $name, $item ) {
		if ( ! doing_action( 'woocommerce_checkout_order_review' ) && ! doing_action( 'wc_ajax_update_order_review' ) ) {
			return $name;
		}
		return '<span class="gl-checkout-media">' . $item['data']->get_image( 'woocommerce_thumbnail', array( 'class' => 'gl-checkout-thumb', 'alt' => '' ) )
			. '<span class="gl-checkout-qty" aria-hidden="true">' . esc_html( $item['quantity'] ) . '</span></span>' . $name;
	},
	10,
	2
);
