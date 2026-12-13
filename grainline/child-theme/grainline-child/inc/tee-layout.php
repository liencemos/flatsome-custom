<?php
/**
 * UX Builder elements for the Tee Product Layout.
 */

defined( 'ABSPATH' ) || exit;

function gl_tee_icon( $name ) {
	$icons = array(
		'check'     => 'M4 12l5 5L20 6',
		'truck'     => 'M1 6h13v11H1zm13 4h4l4 4v3h-8M5 17a2 2 0 1 0 4 0m7 0a2 2 0 1 0 4 0',
		'leaf'      => 'M4 20c0-7 6-12 14-14M5 17C1 8 11 7 20 3c1 9-2 17-11 16',
		'pin'       => 'M12 22s7-7 7-13a7 7 0 0 0-14 0c0 6 7 13 7 13zm0-10a3 3 0 1 0 0-6 3 3 0 0 0 0 6z',
		'returns'   => 'M4 8h16v12H4zm-1 0V4h18v4m-6 4h-5l2-2m-2 2 2 2',
		'shield'    => 'M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11zm-4-10 3 3 5-6',
		'info'      => 'M12 11v5m0-9v.1m9 4.9a9 9 0 1 1-18 0 9 9 0 0 1 18 0z',
		'facebook'  => 'M14 21h-3v-8H8v-3h3V7c0-3 2-4 5-4h2v3h-2c-1 0-2 1-2 2v2h4l-1 3h-3z',
		'pinterest' => 'M8 21l3-12m-3 7C3 14 5 5 11 4c9-2 12 9 6 12-3 2-6 0-5-3 1-2 3-4 2-5-1-1-3 0-3 4',
		'reddit'    => 'M4 12c2-4 14-4 16 0s-2 7-8 7-10-3-8-7zm8-3 1-5 5 1m-9 8h.1m5.9 0h.1M9 16c2 1 4 1 6 0M4 14a2 2 0 1 1 1-4m15 4a2 2 0 1 0-1-4m2-5a1.5 1.5 0 1 1-3 0 1.5 1.5 0 0 1 3 0z',
		'bluesky'   => 'M12 12C6 3 2 3 2 8c0 5 2 7 7 6-7 1-4 7 0 6 2-1 3-4 3-5 0 1 1 4 3 5 4 1 7-5 0-6 5 1 7-1 7-6 0-5-4-5-10 4z',
		'threads'   => 'M20 8c-1-4-4-6-8-6-5 0-8 4-8 10s3 10 8 10c7 0 9-8 3-10-5-2-8 3-4 4 3 1 5-2 5-5 0-5-5-6-7-3',
		'email'     => 'M2 5h20v14H2zm0 1 10 8L22 6',
		'copy'      => 'M9 15l6-6m-7 3-3 3a4 4 0 0 0 6 6l3-3m2-6 3-3a4 4 0 0 0-6-6l-3 3',
	);
	return '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="' . esc_attr( $icons[ $name ] ) . '"/></svg>';
}

function gl_tee_shipping_copy() {
	return array(
		'guarantee' => __( '100% Happiness Guarantee.', 'grainline' ),
		'promise'   => __( 'If your tee arrives damaged, incorrect, or not as expected, we’ll make it right with a free replacement or exchange.', 'grainline' ),
		'printed'   => __( 'Printed & shipped in the US', 'grainline' ),
		'local'     => __( 'Printed locally, on demand', 'grainline' ),
		'delivery'  => __( 'Delivery in', 'grainline' ),
		'window'    => __( '3-13 business days', 'grainline' ),
		'lead_time' => __( 'Made to order · includes production time', 'grainline' ),
		'customs'   => __( 'No customs fees or import duties*', 'grainline' ),
		'details'   => __( '*For deliveries within the United States. If you’re ordering from another country, review the delivery options and any applicable fees at checkout.', 'grainline' ),
		'emissions' => __( 'Lower-emission local production', 'grainline' ),
	);
}

function gl_tee_layout_script() {
	$script = '/assets/js/tee-layout.js';
	wp_enqueue_script( 'gl-tee-layout', GL_URL . $script, array(), (string) filemtime( GL_DIR . $script ), array( 'in_footer' => true, 'strategy' => 'defer' ) );
}

function gl_tee_shipping( $atts ) {
	$text = shortcode_atts( gl_tee_shipping_copy(), $atts, 'gl_tee_shipping' );
	gl_tee_layout_script();
	$policy = get_page_by_path( 'return-refund-policy' );
	$label = '<strong class="gl-tee-dotted">' . esc_html( $text['guarantee'] ) . '</strong>';
	if ( $policy && 'publish' === $policy->post_status ) {
		$label = '<a href="' . esc_url( get_permalink( $policy ) ) . '">' . $label . '</a>';
	}
	ob_start();
	?>
	<div class="gl-tee-fulfillment">
		<p class="gl-tee-guarantee"><?php echo gl_tee_icon( 'check' ); ?><span><?php echo $label; ?> <?php echo esc_html( $text['promise'] ); ?></span></p>
		<div class="gl-tee-shipping">
			<div class="gl-tee-ship-head"><span class="gl-tee-ship-code">US</span><div><strong><?php echo esc_html( $text['printed'] ); ?></strong><small><?php echo esc_html( $text['local'] ); ?></small></div></div>
			<ul>
				<li><?php echo gl_tee_icon( 'truck' ); ?><div><?php echo esc_html( $text['delivery'] ); ?> <strong><?php echo esc_html( $text['window'] ); ?></strong><small><?php echo esc_html( $text['lead_time'] ); ?></small></div></li>
				<li><?php echo gl_tee_icon( 'check' ); ?>
					<details class="gl-tee-customs">
						<summary><span class="gl-tee-dotted"><?php echo esc_html( $text['customs'] ); ?></span><?php echo gl_tee_icon( 'info' ); ?></summary>
						<div><?php echo esc_html( $text['details'] ); ?></div>
					</details>
				</li>
				<li><?php echo gl_tee_icon( 'leaf' ); ?><span><?php echo esc_html( $text['emissions'] ); ?></span></li>
			</ul>
			<div class="gl-tee-ship-region" data-region-url="<?php echo esc_url( WC_AJAX::get_endpoint( 'gl_tee_region' ) ); ?>">
				<?php echo gl_tee_icon( 'pin' ); ?><span><?php esc_html_e( 'Delivery options are shown for your region at checkout.', 'grainline' ); ?></span>
			</div>
		</div>
	</div>
	<?php
	return ob_get_clean();
}

function gl_tee_region_text( $country ) {
	$countries = WC()->countries->get_countries();
	return isset( $countries[ $country ] )
		? sprintf( /* translators: %s: country name. */ __( 'Detected: you’re in %s — shown for your region', 'grainline' ), $countries[ $country ] )
		: '';
}

add_action(
	'wc_ajax_gl_tee_region',
	static function () {
		nocache_headers();
		$geo = WC_Geolocation::geolocate_ip( '', false, false );
		$customer = WC()->customer;
		$country = is_user_logged_in() && $customer ? $customer->get_shipping_country() : '';
		$country = $country ?: ( $geo['country'] ?? '' );
		if ( ! $country && $customer ) {
			$country = $customer->get_shipping_country() ?: $customer->get_billing_country();
		}
		wp_send_json_success( gl_tee_region_text( $country ) );
	}
);

function gl_tee_description() {
	global $product;
	if ( ! $product instanceof WC_Product ) {
		return '';
	}
	$short = trim( $product->get_short_description() );
	$long = trim( $product->get_description() );
	$body = '' !== $short ? wp_kses_post( wpautop( $short ) ) : '';
	if ( '' !== $long && $long !== $short ) {
		$body .= apply_filters( 'the_content', $long );
	}
	return '' !== trim( $body ) ? '<div class="gl-tee-description">' . $body . '</div>' : '';
}

function gl_tee_share() {
	global $product;
	if ( ! $product instanceof WC_Product || ! $product->get_id() || ! ( $link = get_permalink( $product->get_id() ) ) ) {
		return '';
	}
	$url = rawurlencode( $link );
	$title = rawurlencode( wp_strip_all_tags( $product->get_name() ) );
	$message = $title . '%20' . $url;
	$picture = wp_get_attachment_url( $product->get_image_id() );
	$links = array(
		'facebook'  => array( __( 'Share on Facebook', 'grainline' ), 'https://www.facebook.com/sharer/sharer.php?u=' . $url ),
		'pinterest' => array( __( 'Share on Pinterest', 'grainline' ), 'https://pinterest.com/pin/create/button/?url=' . $url . '&description=' . $title . ( $picture ? '&media=' . rawurlencode( $picture ) : '' ) ),
		'reddit'    => array( __( 'Share on Reddit', 'grainline' ), 'https://www.reddit.com/submit?url=' . $url . '&title=' . $title ),
		'bluesky'   => array( __( 'Share on Bluesky', 'grainline' ), 'https://bsky.app/intent/compose?text=' . $message ),
		'threads'   => array( __( 'Share on Threads', 'grainline' ), 'https://www.threads.net/intent/post?text=' . $message ),
		'email'     => array( __( 'Share by email', 'grainline' ), 'mailto:?subject=' . $title . '&body=' . $url ),
	);
	gl_tee_layout_script();
	$html = '<div class="gl-tee-share" role="group" aria-label="' . esc_attr__( 'Share this product', 'grainline' ) . '">';
	foreach ( $links as $icon => list( $label, $href ) ) {
		$html .= '<a href="' . esc_url( $href ) . '" aria-label="' . esc_attr( $label ) . '">' . gl_tee_icon( $icon ) . '</a>';
	}
	$html .= '<button type="button" data-copy-link="' . esc_url( $link ) . '" data-copy-done="' . esc_attr__( 'Link copied.', 'grainline' ) . '" data-copy-error="' . esc_attr__( 'Could not copy automatically. Select and copy the link below.', 'grainline' ) . '" aria-label="' . esc_attr__( 'Copy product link', 'grainline' ) . '">' . gl_tee_icon( 'copy' ) . '</button>';
	$html .= '<span class="gl-tee-share-status" role="status"></span><input hidden readonly type="url" aria-label="' . esc_attr__( 'Product link', 'grainline' ) . '" value="' . esc_url( $link ) . '"></div>';
	return $html;
}

function gl_tee_trust( $atts ) {
	$atts = shortcode_atts( array( 'returns' => __( 'Easy returns', 'grainline' ), 'shield' => __( 'Secure checkout', 'grainline' ) ), $atts, 'gl_tee_trust' );
	$html = '';
	foreach ( $atts as $icon => $label ) {
		if ( '' !== trim( $label ) ) {
			$html .= '<li>' . gl_tee_icon( $icon ) . esc_html( $label ) . '</li>';
		}
	}
	return $html ? '<ul class="gl-tee-trust">' . $html . '</ul>' : '';
}

function gl_tee_related_options() {
	return array( 'heading' => __( 'YOU MAY ALSO LIKE', 'grainline' ) );
}

function gl_tee_related( $atts ) {
	if ( ! is_product() ) {
		return '';
	}
	$atts = shortcode_atts( gl_tee_related_options(), $atts, 'gl_tee_related' );
	$heading = static fn() => $atts['heading'];
	$style = static fn() => 'slider';
	add_filter( 'woocommerce_product_related_products_heading', $heading );
	add_filter( 'theme_mod_related_products', $style );
	try {
		return gl_pdp_capture( 'woocommerce_output_related_products' );
	} finally {
		remove_filter( 'woocommerce_product_related_products_heading', $heading );
		remove_filter( 'theme_mod_related_products', $style );
	}
}

function gl_tee_reviews() {
	global $product;
	if ( ! $product instanceof WC_Product || ! comments_open( $product->get_id() ) || post_password_required( $product->get_id() ) ) {
		return '';
	}
	return gl_pdp_reviews() . gl_sample_review_list( $product->get_id() );
}

function gl_tee_elements() {
	return array(
		'gl_tee_shipping'    => array( __( 'Tee Shipping & Guarantee', 'grainline' ), gl_tee_shipping_copy() ),
		'gl_tee_description' => array( __( 'Tee Product Description', 'grainline' ), array() ),
		'gl_tee_share'       => array( __( 'Tee Product Share', 'grainline' ), array() ),
		'gl_tee_trust'       => array( __( 'Tee Trust Badges', 'grainline' ), array( 'returns' => __( 'Easy returns', 'grainline' ), 'shield' => __( 'Secure checkout', 'grainline' ) ) ),
		'gl_tee_related'     => array( __( 'Tee Related Products', 'grainline' ), gl_tee_related_options() ),
		'gl_tee_reviews'     => array( __( 'Tee Product Reviews', 'grainline' ), array() ),
	);
}

foreach ( gl_tee_elements() as $gl_tee_tag => $gl_tee_element ) {
	add_shortcode( $gl_tee_tag, $gl_tee_tag );
}

add_action(
	'ux_builder_setup',
	static function () {
		foreach ( gl_tee_elements() as $tag => list( $name, $fields ) ) {
			$options = array();
			foreach ( $fields as $key => $value ) {
				$options[ $key ] = array( 'type' => 'textfield', 'heading' => ucfirst( str_replace( '_', ' ', $key ) ), 'default' => $value );
			}
			add_ux_builder_shortcode( $tag, array( 'name' => $name, 'category' => __( 'Product Page', 'grainline' ), 'options' => $options ) );
		}
	}
);
