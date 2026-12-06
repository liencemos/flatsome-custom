<?php
/**
 * Newsletter sign-up form in the footer.
 *
 * Each address is stored as a private `th_subscriber` post (wp-admin > Subscribers)
 * and passed to the `th_newsletter_signup` action so a mailing service can be connected.
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'init',
	function () {
		register_post_type(
			'th_subscriber',
			array(
				'labels'              => array(
					'name'          => __( 'Subscribers', 'tonehaus' ),
					'singular_name' => __( 'Subscriber', 'tonehaus' ),
				),
				'public'              => false,
				'show_ui'             => true,
				'menu_icon'           => 'dashicons-email',
				'supports'            => array( 'title' ),
				'capabilities'        => array(
					'edit_posts'             => 'manage_options',
					'edit_others_posts'      => 'manage_options',
					'edit_private_posts'     => 'manage_options',
					'edit_published_posts'   => 'manage_options',
					'delete_posts'           => 'manage_options',
					'delete_others_posts'    => 'manage_options',
					'delete_private_posts'   => 'manage_options',
					'delete_published_posts' => 'manage_options',
					'publish_posts'          => 'manage_options',
					'read_private_posts'     => 'manage_options',
					'create_posts'           => 'do_not_allow',
				),
				'map_meta_cap'        => true,
				'exclude_from_search' => true,
				'rewrite'             => false,
			)
		);
	}
);

function th_newsletter_store( $email ) {
	$email = strtolower( $email );
	$slug  = md5( $email );
	if ( get_posts( array( 'post_type' => 'th_subscriber', 'name' => $slug, 'post_status' => 'private', 'posts_per_page' => 1, 'fields' => 'ids' ) ) ) {
		return 'exists';
	}
	$id = wp_insert_post(
		array(
			'post_type'   => 'th_subscriber',
			'post_status' => 'private',
			'post_title'  => $email,
			'post_name'   => $slug,
		),
		true
	);
	return is_wp_error( $id ) ? false : 'new';
}

function th_newsletter_form( $atts = array() ) {
	$atts = shortcode_atts(
		array(
			'button'      => __( 'Sign Up', 'tonehaus' ),
			'placeholder' => __( 'Enter your email', 'tonehaus' ),
		),
		$atts,
		'th_newsletter'
	);
	$id   = wp_unique_id( 'th-news-' );
	ob_start();
	?>
	<form class="th-newsletter" method="post" action="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>" novalidate>
		<label class="screen-reader-text" for="<?php echo esc_attr( $id ); ?>"><?php esc_html_e( 'Email address', 'tonehaus' ); ?></label>
		<div class="th-newsletter__row">
			<input id="<?php echo esc_attr( $id ); ?>" type="email" name="email" autocomplete="email" required placeholder="<?php echo esc_attr( $atts['placeholder'] ); ?>">
			<input type="text" name="company" tabindex="-1" autocomplete="off" class="th-newsletter__hp" aria-hidden="true">
			<button type="submit" class="button th-newsletter__button"><?php echo esc_html( $atts['button'] ); ?></button>
		</div>
		<p class="th-newsletter__message" role="status" aria-live="polite"></p>
	</form>
	<?php
	return ob_get_clean();
}
add_shortcode( 'th_newsletter', 'th_newsletter_form' );

function th_newsletter_submit() {
	check_ajax_referer( 'th_newsletter', 'nonce' );
	$email   = isset( $_POST['email'] ) ? trim( (string) wp_unslash( $_POST['email'] ) ) : '';
	$trap    = isset( $_POST['company'] ) ? trim( (string) wp_unslash( $_POST['company'] ) ) : '';
	$success = __( 'Thanks! You are on the list for deals and new gear.', 'tonehaus' );
	if ( '' !== $trap ) {
		wp_send_json_success( array( 'message' => $success ) );
	}
	// Validate what the shopper typed; sanitize_email() could silently turn a typo into another address.
	if ( ! is_email( $email ) || sanitize_email( $email ) !== $email ) {
		wp_send_json_error( array( 'message' => __( 'Please enter a valid email address.', 'tonehaus' ) ), 400 );
	}
	$ip_key = 'th_news_' . md5( isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : 'unknown' );
	$tries  = (int) get_transient( $ip_key );
	if ( $tries >= 5 ) {
		wp_send_json_error( array( 'message' => __( 'Too many attempts. Please try again later.', 'tonehaus' ) ), 429 );
	}
	set_transient( $ip_key, $tries + 1, 10 * MINUTE_IN_SECONDS );
	$stored = th_newsletter_store( $email );
	if ( ! $stored ) {
		wp_send_json_error( array( 'message' => __( 'Something went wrong. Please try again.', 'tonehaus' ) ), 500 );
	}
	if ( 'new' === $stored ) {
		do_action( 'th_newsletter_signup', $email );
	}
	wp_send_json_success( array( 'message' => $success ) );
}
add_action( 'wp_ajax_th_newsletter', 'th_newsletter_submit' );
add_action( 'wp_ajax_nopriv_th_newsletter', 'th_newsletter_submit' );
