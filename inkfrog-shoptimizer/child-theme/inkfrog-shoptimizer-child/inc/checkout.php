<?php
/**
 * Inkfrog Modern Multi-Step Checkout (Information -> Shipping -> Payment).
 * Inspired by Shopify / Elessi split-screen checkout structure, themed for Inkfrog.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Whether we are on the active checkout form (excludes Thank You / order-pay).
 */
function if_is_modern_checkout() {
	if ( is_admin() || ! function_exists( 'is_checkout' ) || ! is_checkout() ) {
		return false;
	}
	if ( function_exists( 'is_wc_endpoint_url' ) ) {
		foreach ( array( 'order-received', 'order-pay' ) as $ep ) {
			if ( is_wc_endpoint_url( $ep ) ) {
				return false;
			}
		}
	}
	return true;
}

add_filter(
	'body_class',
	function ( $classes ) {
		if ( if_is_modern_checkout() ) {
			$classes[] = 'if-modern-checkout';
		}
		return $classes;
	}
);

add_action(
	'wp',
	function () {
		if ( ! if_is_modern_checkout() ) {
			return;
		}
		// Render payment in Step 3 of the left column instead of the right order summary.
		remove_action( 'woocommerce_checkout_order_review', 'woocommerce_checkout_payment', 20 );
		// Inline coupon form lives inside the Order Summary sidebar.
		remove_action( 'woocommerce_before_checkout_form', 'woocommerce_checkout_coupon_form', 10 );
		// Remove Shoptimizer's default checkout step bar if present.
		remove_action( 'shoptimizer_before_content', 'shoptimizer_checkout_steps', 10 );
	},
	99
);

/**
 * Place email first in billing fields so Step 1 opens with Contact Information.
 */
add_filter(
	'woocommerce_checkout_fields',
	function ( $fields ) {
		if ( isset( $fields['billing']['billing_email'] ) ) {
			$fields['billing']['billing_email']['priority']    = 5;
			$fields['billing']['billing_email']['placeholder'] = __( 'Email address', 'inkfrog' );
		}
		return $fields;
	},
	20
);

/**
 * Keep Step 2/3 summary card, mobile total pill, and shipping methods live-synced on WC AJAX refresh.
 */
add_filter(
	'woocommerce_update_order_review_fragments',
	function ( $fragments ) {
		if ( ! WC()->cart ) {
			return $fragments;
		}

		ob_start();
		wc_cart_totals_order_total_html();
		$fragments['.if-co-mobile-total'] = '<span class="if-co-mobile-total">' . ob_get_clean() . '</span>';

		$packages = WC()->shipping ? WC()->shipping->get_packages() : array();
		if ( ! empty( $packages[0]['destination'] ) ) {
			$addr = WC()->countries->get_formatted_address( $packages[0]['destination'], ', ' );
			$fragments['.if-co-summary-addr'] = '<span class="if-co-summary-addr">' . wp_kses_post( $addr ) . '</span>';
		}

		if ( WC()->cart->needs_shipping() ) {
			ob_start();
			echo '<table class="if-co-shipping-table"><tbody>';
			wc_cart_totals_shipping_html();
			echo '</tbody></table>';
			$fragments['.if-co-shipping-wrap'] = '<div class="if-co-shipping-wrap">' . ob_get_clean() . '</div>';
		}

		return $fragments;
	},
	20
);

/**
 * Enqueue checkout multi-step script only on checkout.
 */
add_action(
	'wp_enqueue_scripts',
	function () {
		if ( ! if_is_modern_checkout() ) {
			return;
		}
		wp_enqueue_script(
			'inkfrog-checkout',
			IF_CHILD_URL . '/assets/js/checkout.js',
			array( 'jquery', 'wc-checkout' ),
			IF_CHILD_VERSION,
			true
		);
		wp_localize_script(
			'inkfrog-checkout',
			'ifCheckout',
			array(
				'ajaxUrl'      => admin_url( 'admin-ajax.php' ),
				'nonce'        => wp_create_nonce( 'if_checkout_validate' ),
				'needShipping' => WC()->cart && WC()->cart->needs_shipping() ? 1 : 0,
				'i18n'         => array(
					'showSummary' => __( 'Show order summary', 'inkfrog' ),
					'hideSummary' => __( 'Hide order summary', 'inkfrog' ),
					'addCoupon'   => __( 'Add', 'inkfrog' ),
					'closeCoupon' => __( 'Close', 'inkfrog' ),
					'validating'  => __( 'Validating…', 'inkfrog' ),
				),
			)
		);
	},
	35
);

/**
 * Server-side AJAX validation before advancing checkout steps (without charging payment).
 */
if ( class_exists( 'WC_Checkout' ) && ! class_exists( 'IF_WC_Checkout_Validator' ) ) {
	class IF_WC_Checkout_Validator extends WC_Checkout {
		/** @var IF_WC_Checkout_Validator|null */
		protected static $validator = null;

		public static function instance_validator() {
			if ( null === self::$validator ) {
				self::$validator = new self();
			}
			return self::$validator;
		}

		public function validate_step() {
			wc_clear_notices();
			try {
				$errors      = new WP_Error();
				$posted_data = $this->get_posted_data();
				$this->update_session( $posted_data );
				$this->validate_posted_data( $posted_data, $errors );
				$this->check_cart_items();

				if ( WC()->cart && WC()->cart->needs_shipping() ) {
					$country = ! empty( $posted_data['shipping_country'] )
						? $posted_data['shipping_country']
						: ( ! empty( $posted_data['billing_country'] ) ? $posted_data['billing_country'] : WC()->customer->get_shipping_country() );
					$allowed = array_keys( WC()->countries->get_shipping_countries() );
					if ( empty( $country ) && ! $errors->get_error_data( 'billing_country_required' ) ) {
						$errors->add( 'shipping', __( 'Please enter an address to continue.', 'inkfrog' ) );
					} elseif ( ! in_array( $country, $allowed, true ) && WC()->countries->country_exists( $country ) ) {
						$errors->add( 'shipping', __( 'Unfortunately we do not ship to the selected country.', 'inkfrog' ) );
					}
				}

				if ( ! empty( $errors->errors ) ) {
					foreach ( $errors->errors as $code => $messages ) {
						$data = $errors->get_error_data( $code );
						foreach ( $messages as $message ) {
							wc_add_notice( $message, 'error', $data );
						}
					}
				}
			} catch ( Exception $e ) {
				wc_add_notice( $e->getMessage(), 'error' );
			}

			if ( wc_notice_count( 'error' ) > 0 ) {
				wp_send_json(
					array(
						'result'   => 'failure',
						'messages' => wc_print_notices( true ),
					)
				);
			}
			wp_send_json( array( 'result' => 'success' ) );
		}
	}
}

function if_ajax_validate_checkout_step() {
	check_ajax_referer( 'if_checkout_validate', 'if_nonce' );
	if ( ! class_exists( 'IF_WC_Checkout_Validator' ) ) {
		wp_send_json( array( 'result' => 'success' ) );
	}
	IF_WC_Checkout_Validator::instance_validator()->validate_step();
}
add_action( 'wp_ajax_if_checkout_validate_step', 'if_ajax_validate_checkout_step' );
add_action( 'wp_ajax_nopriv_if_checkout_validate_step', 'if_ajax_validate_checkout_step' );
