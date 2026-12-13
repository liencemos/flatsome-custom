<?php
defined( 'ABSPATH' ) || exit;

add_action( 'wp_enqueue_scripts', static function () {
	if ( ! function_exists( 'is_product' ) || ! is_product() ) {
		return;
	}
	$style = '/assets/css/product-reviews.css';
	$script = '/assets/js/product-reviews.js';
	wp_enqueue_style( 'gl-product-reviews', GL_URL . $style, array(), (string) filemtime( GL_DIR . $style ) );
	wp_enqueue_script( 'gl-product-reviews', GL_URL . $script, array(), (string) filemtime( GL_DIR . $script ), array( 'in_footer' => true, 'strategy' => 'defer' ) );
} );

function gl_product_review_star( $filled = false ) {
	return '<svg viewBox="0 0 24 24" width="18" height="18" fill="' . ( $filled ? 'currentColor' : 'none' ) . '" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round" focusable="false" aria-hidden="true"><path d="m12 2.5 2.9 5.9 6.5.9-4.7 4.6 1.1 6.5-5.8-3.1-5.8 3.1 1.1-6.5-4.7-4.6 6.5-.9z"/></svg>';
}

function gl_product_review_helpful_count( $id ) {
	return (int) get_comment_meta( $id, '_gl_review_helpful', true ) + count( get_comment_meta( $id, '_gl_review_vote', false ) );
}

function gl_product_review_vote() {
	if ( ! class_exists( 'WooCommerce' ) ) {
		wp_send_json_error( null, 404 );
	}
	$id = absint( is_scalar( $_POST['review'] ?? null ) ? $_POST['review'] : 0 );
	$review = get_comment( $id );
	if ( ! $id || ! $review || '1' !== $review->comment_approved || (int) $review->comment_parent
		|| ! in_array( $review->comment_type, array( 'review', 'comment', '' ), true )
		|| 'product' !== get_post_type( $review->comment_post_ID )
		|| 'publish' !== get_post_status( $review->comment_post_ID )
		|| post_password_required( $review->comment_post_ID ) ) {
		wp_send_json_error( null, 404 );
	}
	if ( ! is_string( $_POST['_ajax_nonce'] ?? null ) || ! check_ajax_referer( 'gl_review_vote_' . $review->comment_post_ID, false, false ) ) {
		wp_send_json_error( null, 403 );
	}
	$user = get_current_user_id();
	$ip = filter_var( $_SERVER['REMOTE_ADDR'] ?? '', FILTER_VALIDATE_IP );
	if ( ! $user && ! $ip ) {
		wp_send_json_error( null, 400 );
	}
	$voter = wp_hash( $user ? 'user:' . $user : 'ip:' . $ip );
	$key = 'gl_review_vote_' . $id . '_' . $voter;
	$already = (bool) get_transient( $key );
	if ( ! $already ) {
		$lock = $key . '_lock';
		if ( ! add_option( $lock, 1, '', false ) ) {
			wp_send_json_error( null, 409 );
		}
		try {
			$already = in_array( $voter, get_comment_meta( $id, '_gl_review_vote', false ), true );
			$saved = $already || add_comment_meta( $id, '_gl_review_vote', $voter );
			if ( $saved ) {
				set_transient( $key, 1, DAY_IN_SECONDS );
			}
		} finally {
			delete_option( $lock );
		}
		if ( ! $saved ) {
			wp_send_json_error( null, 500 );
		}
	}
	wp_send_json_success( array( 'count' => gl_product_review_helpful_count( $id ), 'already' => $already ) );
}
add_action( 'wp_ajax_gl_review_vote', 'gl_product_review_vote' );
add_action( 'wp_ajax_nopriv_gl_review_vote', 'gl_product_review_vote' );

function gl_product_review_insights( $reviews ) {
	$data = array( 'answered' => 0, 'recommend' => 0, 'favorable' => null, 'critical' => null );
	foreach ( $reviews as $review ) {
		$id = $review->comment_ID;
		$recommend = get_comment_meta( $id, '_gl_review_recommend', true );
		if ( in_array( $recommend, array( 'yes', 'no' ), true ) ) {
			++$data['answered'];
			$data['recommend'] += (int) ( 'yes' === $recommend );
		}
		$rating = (int) get_comment_meta( $id, 'rating', true );
		if ( $rating < 1 || $rating > 5 ) {
			continue;
		}
		$key = $rating >= 4 ? 'favorable' : 'critical';
		$helpful = gl_product_review_helpful_count( $id );
		if ( ! $data[ $key ] || $helpful > $data[ $key ]['helpful'] ) {
			$data[ $key ] = compact( 'review', 'rating', 'helpful' );
		}
	}
	return $data;
}

function gl_product_review_form( $form ) {
	$form['comment_field'] .= '<p><label for="gl-review-title">' . esc_html__( 'Review title (optional)', 'grainline' ) . '</label><input id="gl-review-title" name="gl_review_title" type="text" maxlength="120"></p>'
		. '<fieldset class="gl-review-recommend"><legend>' . esc_html__( 'Would you recommend this product? (optional)', 'grainline' ) . '</legend>'
		. '<label><input type="radio" name="gl_review_recommend" value="yes"> ' . esc_html__( 'Yes', 'grainline' ) . '</label>'
		. '<label><input type="radio" name="gl_review_recommend" value="no"> ' . esc_html__( 'No', 'grainline' ) . '</label></fieldset>'
		. wp_nonce_field( 'gl_review_fields_' . get_the_ID(), 'gl_review_fields_nonce', false, false );
	return $form;
}

add_action( 'comment_post', static function ( $id, $approved, $data ) {
	$post_id = (int) $data['comment_post_ID'];
	$nonce = $_POST['gl_review_fields_nonce'] ?? '';
	if ( 'product' !== get_post_type( $post_id ) || ! is_string( $nonce ) || ! wp_verify_nonce( wp_unslash( $nonce ), 'gl_review_fields_' . $post_id ) ) {
		return;
	}
	$title = is_string( $_POST['gl_review_title'] ?? null ) ? sanitize_text_field( wp_unslash( $_POST['gl_review_title'] ) ) : '';
	$recommend = is_string( $_POST['gl_review_recommend'] ?? null ) ? wp_unslash( $_POST['gl_review_recommend'] ) : '';
	if ( '' !== $title ) {
		update_comment_meta( $id, '_gl_review_title', wp_slash( wp_html_excerpt( $title, 120 ) ) );
	}
	if ( in_array( $recommend, array( 'yes', 'no' ), true ) ) {
		update_comment_meta( $id, '_gl_review_recommend', $recommend );
	}
}, 10, 3 );

function gl_product_review_item( $review ) {
	$id = $review->comment_ID;
	$title = get_comment_meta( $id, '_gl_review_title', true );
	if ( $title ) {
		echo '<strong class="gl-review-item-title">' . esc_html( $title ) . '</strong>';
	}
	printf( '<span hidden data-review-rating="%d"></span>', (int) get_comment_meta( $id, 'rating', true ) );
}

function gl_product_review_helpful( $review ) {
	if ( '1' !== $review->comment_approved || (int) $review->comment_parent ) {
		return;
	}
	printf(
		'<button type="button" class="gl-review-helpful" data-review-vote="%1$d" aria-pressed="false">%2$s (<span data-helpful-count="%1$d">%3$d</span>)</button> <span role="status" data-vote-status></span>',
		(int) $review->comment_ID,
		esc_html__( 'Helpful', 'grainline' ),
		gl_product_review_helpful_count( $review->comment_ID )
	);
}

function gl_product_review_card( $item, $heading, $filter, $label ) {
	if ( ! $item ) {
		return;
	}
	list( 'review' => $review, 'rating' => $rating, 'helpful' => $helpful ) = $item;
	$id = $review->comment_ID;
	$body = trim( wp_strip_all_tags( $review->comment_content ) );
	$title = get_comment_meta( $id, '_gl_review_title', true ) ?: wp_trim_words( $body, 9 );
	$excerpt = wp_trim_words( $body, 20 );
	$time = strtotime( $review->comment_date_gmt . ' UTC' );
	?>
	<article class="gl-review-card">
		<h3><?php echo esc_html( $heading ); ?></h3>
		<div class="gl-review-stars" role="img" aria-label="<?php echo esc_attr( sprintf( __( 'Rated %d out of 5', 'grainline' ), $rating ) ); ?>">
			<?php for ( $star = 1; $star <= 5; ++$star ) { echo gl_product_review_star( $star <= $rating ); } ?>
		</div>
		<strong><?php echo esc_html( $title ); ?></strong>
		<p class="gl-review-card__by"><strong><?php echo esc_html( get_comment_author( $review ) ); ?></strong><?php if ( $time ) : ?><br><time datetime="<?php echo esc_attr( gmdate( DATE_W3C, $time ) ); ?>"><?php echo esc_html( sprintf( __( '%s ago', 'grainline' ), human_time_diff( $time ) ) ); ?></time><?php endif; ?></p>
		<p class="gl-review-card__excerpt"><?php echo esc_html( $excerpt ); ?></p>
		<?php if ( $excerpt !== $body ) : ?>
			<details><summary><span><?php esc_html_e( 'Show Full Review', 'grainline' ); ?></span><span><?php esc_html_e( 'Show Less', 'grainline' ); ?></span></summary><p><?php echo esc_html( $body ); ?></p></details>
		<?php endif; ?>
		<p class="gl-review-card__helpful"><strong data-helpful-count="<?php echo (int) $id; ?>"><?php echo (int) $helpful; ?></strong> <?php esc_html_e( 'people found this helpful', 'grainline' ); ?></p>
		<button type="button" class="gl-review-control" data-review-filter="<?php echo esc_attr( $filter ); ?>" data-review-jump aria-controls="comments" aria-pressed="false"><?php echo esc_html( $label ); ?></button>
	</article>
	<?php
}

function gl_product_review_summary( $product, $data, $insights ) {
	if ( ! class_exists( 'WooCommerce' ) ) {
		return;
	}
	$rating_enabled = wc_review_ratings_enabled();
	$can_review = 'yes' !== get_option( 'woocommerce_review_rating_verification_required' ) || wc_customer_bought_product( '', get_current_user_id(), $product->get_id() );
	$can_rate = $can_review && ( ! get_option( 'comment_registration' ) || is_user_logged_in() );
	?>
	<header class="gl-product-review-summary">
		<?php if ( $rating_enabled ) : ?>
			<div>
				<h3><?php esc_html_e( 'Rating Snapshot', 'grainline' ); ?></h3>
				<p><?php esc_html_e( 'Select a row below to filter reviews.', 'grainline' ); ?></p>
				<?php for ( $stars = 5; $stars >= 1; --$stars ) :
					$count = $data['histogram'][ $stars ];
					$percent = $data['rated'] ? 100 * $count / $data['rated'] : 0;
					?>
					<button type="button" class="gl-review-rank" data-review-filter="<?php echo $stars; ?>" aria-controls="comments" aria-pressed="false"<?php disabled( 0, $count ); ?>>
						<span><?php echo esc_html( sprintf( _n( '%d star', '%d stars', $stars, 'grainline' ), $stars ) ); ?></span><span class="gl-review-rank__track" aria-hidden="true"><span style="width:<?php echo esc_attr( $percent ); ?>%"></span></span><span><?php echo esc_html( number_format_i18n( $count ) ); ?></span>
					</button>
				<?php endfor; ?>
			</div>
		<?php endif; ?>
		<div>
			<h3><?php esc_html_e( 'Overall Rating', 'grainline' ); ?></h3>
			<p class="gl-product-review-score">
				<?php if ( $rating_enabled && $data['rated'] ) : ?><strong><?php echo esc_html( number_format_i18n( $data['average'], 1 ) ); ?></strong><?php endif; ?>
				<span><?php echo esc_html( sprintf( _n( '%s Review', '%s Reviews', $data['count'], 'grainline' ), number_format_i18n( $data['count'] ) ) ); ?></span>
			</p>
			<?php if ( $insights['answered'] ) : ?>
				<p><?php echo esc_html( sprintf( __( '%1$s out of %2$s (%3$s%%) reviewers recommend this product.', 'grainline' ), number_format_i18n( $insights['recommend'] ), number_format_i18n( $insights['answered'] ), number_format_i18n( 100 * $insights['recommend'] / $insights['answered'] ) ) ); ?></p>
			<?php else : ?>
				<p><?php esc_html_e( 'No recommendations yet.', 'grainline' ); ?></p>
			<?php endif; ?>
		</div>
		<div>
			<h3><?php esc_html_e( 'Review this Product', 'grainline' ); ?></h3>
			<?php if ( $can_rate && $rating_enabled ) : ?>
				<div class="gl-review-stars gl-review-stars--actions">
					<?php for ( $star = 1; $star <= 5; ++$star ) : ?>
						<button type="button" class="gl-review-control" data-review-rate="<?php echo $star; ?>" aria-label="<?php echo esc_attr( sprintf( __( 'Write a %d-star review', 'grainline' ), $star ) ); ?>"><?php echo gl_product_review_star(); ?></button>
					<?php endfor; ?>
				</div>
			<?php elseif ( $can_review ) : ?>
				<a href="#review_form"><?php esc_html_e( 'Write a review', 'grainline' ); ?></a>
			<?php else : ?>
				<p><?php esc_html_e( 'Only verified owners can leave a review.', 'grainline' ); ?></p>
			<?php endif; ?>
			<?php if ( $can_rate && ! is_user_logged_in() && get_option( 'require_name_email', 1 ) ) : ?>
				<p><?php esc_html_e( 'Adding a review will require a valid email for verification.', 'grainline' ); ?></p>
			<?php endif; ?>
		</div>
	</header>
	<?php
}

function gl_product_reviews() {
	global $product;
	static $shown = array();
	if ( ! class_exists( 'WooCommerce' ) || ! $product instanceof WC_Product || ! $product->get_id() || ! wc_reviews_enabled() ) {
		return;
	}
	$id = $product->get_id();
	if ( isset( $shown[ $id ] ) || ! comments_open( $id ) || post_password_required( $id ) ) {
		return;
	}
	$shown[ $id ] = true;
	$data = gl_review_numbers( $id );
	$reviews = get_comments( array(
		'post_id' => $id, 'status' => 'approve', 'parent' => 0,
		'type__in' => array( 'review', 'comment' ),
		'orderby' => array( 'comment_date_gmt' => 'DESC', 'comment_ID' => 'DESC' ),
	) );
	update_meta_cache( 'comment', wp_list_pluck( $reviews, 'comment_ID' ) );
	$insights = gl_product_review_insights( $reviews );
	?>
	<section class="gl-reviews gl-product-reviews" id="gl-reviews" aria-labelledby="gl-reviews-heading" data-review-url="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>" data-review-nonce="<?php echo esc_attr( wp_create_nonce( 'gl_review_vote_' . $id ) ); ?>" data-review-product="<?php echo $id; ?>" data-review-voter="<?php echo esc_attr( get_current_user_id() ?: 'guest' ); ?>" data-review-empty="<?php esc_attr_e( 'No reviews match this rating.', 'grainline' ); ?>" data-vote-saved="<?php esc_attr_e( 'Helpful vote recorded.', 'grainline' ); ?>" data-vote-repeat="<?php esc_attr_e( 'You already voted on this review.', 'grainline' ); ?>" data-vote-error="<?php esc_attr_e( 'Could not save your vote. Please try again.', 'grainline' ); ?>">
		<h2 id="gl-reviews-heading"><?php esc_html_e( 'Reviews', 'grainline' ); ?></h2>
		<?php gl_product_review_summary( $product, $data, $insights ); ?>
		<?php if ( wc_review_ratings_enabled() && ( $insights['favorable'] || $insights['critical'] ) ) : ?>
			<div class="gl-review-cards">
				<?php
				gl_product_review_card( $insights['favorable'], __( 'Most Helpful Favorable Review', 'grainline' ), '5,4', __( 'Show Reviews: 5★ and 4★', 'grainline' ) );
				gl_product_review_card( $insights['critical'], __( 'Most Helpful Critical Review', 'grainline' ), '3,2,1', __( 'Show Reviews: 3★, 2★ and 1★', 'grainline' ) );
				?>
			</div>
		<?php endif; ?>
		<div class="gl-review-feedback" tabindex="-1">
			<button type="button" class="gl-review-control" data-review-clear hidden><?php esc_html_e( 'Clear rating filter', 'grainline' ); ?></button>
			<span role="status" data-review-status></span>
		</div>
		<?php
		$unpaged = static fn() => '0';
		add_filter( 'option_page_comments', $unpaged );
		add_filter( 'woocommerce_product_review_comment_form_args', 'gl_product_review_form' );
		add_action( 'woocommerce_review_before_comment_text', 'gl_product_review_item' );
		add_action( 'woocommerce_review_after_comment_text', 'gl_product_review_helpful' );
		try {
			comments_template();
		} finally {
			remove_filter( 'option_page_comments', $unpaged );
			remove_filter( 'woocommerce_product_review_comment_form_args', 'gl_product_review_form' );
			remove_action( 'woocommerce_review_before_comment_text', 'gl_product_review_item' );
			remove_action( 'woocommerce_review_after_comment_text', 'gl_product_review_helpful' );
		}
		?>
	</section>
	<?php
}
