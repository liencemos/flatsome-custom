<?php
/**
 * Newsletter sign-up (footer form and welcome offer).
 *
 * Each address is stored as a private `gl_subscriber` post (listed under
 * "Subscribers" in wp-admin) and passed to the `gl_newsletter_signup` action
 * so a mailing service can be connected.
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'init',
	function () {
		register_post_type(
			'gl_subscriber',
			array(
				'labels'              => array(
					'name'          => __( 'Subscribers', 'grainline' ),
					'singular_name' => __( 'Subscriber', 'grainline' ),
				),
				'public'              => false,
				'show_ui'             => true,
				'menu_icon'           => 'dashicons-email',
				'supports'            => array( 'title' ),
				// Addresses are personal data: administrators only, and no manual entries.
				'capabilities'        => array(
					'edit_posts'              => 'manage_options',
					'edit_others_posts'       => 'manage_options',
					'edit_private_posts'      => 'manage_options',
					'edit_published_posts'    => 'manage_options',
					'delete_posts'            => 'manage_options',
					'delete_others_posts'     => 'manage_options',
					'delete_private_posts'    => 'manage_options',
					'delete_published_posts'  => 'manage_options',
					'publish_posts'           => 'manage_options',
					'read_private_posts'      => 'manage_options',
					'create_posts'            => 'do_not_allow',
				),
				'map_meta_cap'        => true,
				'exclude_from_search' => true,
				'rewrite'             => false,
			)
		);
	}
);

/**
 * Store one sign-up. Returns true when the address is new.
 */
function gl_newsletter_store( $email ) {
	$email = strtolower( $email );
	$slug  = md5( $email );
	if ( get_posts( array( 'post_type' => 'gl_subscriber', 'name' => $slug, 'post_status' => 'private', 'posts_per_page' => 1, 'fields' => 'ids' ) ) ) {
		return false;
	}
	$id = wp_insert_post(
		array(
			'post_type'   => 'gl_subscriber',
			'post_status' => 'private',
			'post_title'  => $email,
			'post_name'   => $slug,
		),
		true
	);
	return ! is_wp_error( $id );
}

function gl_newsletter_form( $atts = array() ) {
	$atts = shortcode_atts(
		array(
			'button'      => __( 'Sign Up', 'grainline' ),
			'placeholder' => __( 'Email address', 'grainline' ),
		),
		$atts,
		'gl_newsletter'
	);
	$id = wp_unique_id( 'gl-news-' );
	ob_start();
	?>
	<form class="gl-newsletter" method="post" action="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>" novalidate>
		<label class="screen-reader-text" for="<?php echo esc_attr( $id ); ?>"><?php esc_html_e( 'Email address', 'grainline' ); ?></label>
		<div class="gl-newsletter__row">
			<input id="<?php echo esc_attr( $id ); ?>" type="email" name="email" autocomplete="email" required placeholder="<?php echo esc_attr( $atts['placeholder'] ); ?>">
			<input type="text" name="company" tabindex="-1" autocomplete="off" class="gl-newsletter__hp" aria-hidden="true">
			<button type="submit" class="button gl-newsletter__button"><?php echo esc_html( $atts['button'] ); ?> <span aria-hidden="true">→</span></button>
		</div>
		<p class="gl-newsletter__message" role="status" aria-live="polite"></p>
	</form>
	<?php
	return ob_get_clean();
}
add_shortcode( 'gl_newsletter', 'gl_newsletter_form' );

function gl_newsletter_submit() {
	check_ajax_referer( 'gl_newsletter', 'nonce' );
	$email = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
	$trap  = isset( $_POST['company'] ) ? trim( (string) wp_unslash( $_POST['company'] ) ) : '';
	$code  = (string) gl_setting( 'welcome_code' );
	/* translators: %s: coupon code. */
	$success = $code ? sprintf( __( 'You are in. Use code %s for your first order.', 'grainline' ), $code ) : __( 'You are in. Thanks for signing up.', 'grainline' );
	if ( '' !== $trap ) {
		wp_send_json_success( array( 'message' => $success ) );
	}
	if ( ! is_email( $email ) ) {
		wp_send_json_error( array( 'message' => __( 'Please enter a valid email address.', 'grainline' ) ), 400 );
	}
	$ip_key = 'gl_news_' . md5( isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : 'unknown' );
	$tries  = (int) get_transient( $ip_key );
	if ( $tries >= 5 ) {
		wp_send_json_error( array( 'message' => __( 'Too many attempts. Please try again later.', 'grainline' ) ), 429 );
	}
	set_transient( $ip_key, $tries + 1, 10 * MINUTE_IN_SECONDS );

	if ( gl_newsletter_store( $email ) ) {
		do_action( 'gl_newsletter_signup', $email );
	}
	wp_send_json_success( array( 'message' => $success ) );
}
add_action( 'wp_ajax_gl_newsletter', 'gl_newsletter_submit' );
add_action( 'wp_ajax_nopriv_gl_newsletter', 'gl_newsletter_submit' );

/**
 * Floating welcome-offer pill that opens a Flatsome lightbox.
 */
add_action(
	'wp_footer',
	function () {
		if ( ! gl_setting( 'welcome_code' ) || ! is_front_page() ) {
			return;
		}
		$percent = (int) gl_setting( 'welcome_percent' );
		echo '<div class="gl-offer-pill" hidden><a href="#gl-offer">' . esc_html( sprintf( /* translators: %d: discount percentage. */ __( 'Get %d%% Off', 'grainline' ), $percent ) ) . '</a><button type="button" aria-label="' . esc_attr__( 'Dismiss offer', 'grainline' ) . '">×</button></div>';
		$body  = '<div class="gl-offer"><p class="gl-offer__eyebrow">' . esc_html__( 'New here?', 'grainline' ) . '</p><h3>' . esc_html( sprintf( /* translators: %d: discount percentage. */ __( 'Get %d%% Off', 'grainline' ), $percent ) ) . '</h3><p>' . esc_html__( 'Join the list for your welcome code and news about the studio.', 'grainline' ) . '</p>';
		$body .= gl_newsletter_form( array( 'button' => sprintf( /* translators: %d: discount percentage. */ __( 'Get My %d%% Off', 'grainline' ), $percent ) ) ) . '</div>';
		echo do_shortcode( '[lightbox id="gl-offer" width="460px" padding="36px"]' . $body . '[/lightbox]' );
	},
	6
);
