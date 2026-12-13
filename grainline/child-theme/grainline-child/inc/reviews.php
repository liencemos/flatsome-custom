<?php
defined( 'ABSPATH' ) || exit;

function gl_clear_store_reviews() {
	delete_transient( 'gl_store_reviews_v2' );
}

foreach ( array( 'wp_insert_comment', 'edit_comment', 'transition_comment_status', 'deleted_comment', 'transition_post_status', 'deleted_post' ) as $gl_review_hook ) {
	add_action( $gl_review_hook, 'gl_clear_store_reviews', 10, 0 );
}
foreach ( array( 'added_comment_meta', 'updated_comment_meta', 'deleted_comment_meta' ) as $gl_review_hook ) {
	add_action( $gl_review_hook, static function ( $meta_id, $comment_id, $key ) {
		if ( 'rating' === $key || '_gl_tee_demo_review' === $key ) {
			gl_clear_store_reviews();
		}
	}, 10, 3 );
}

function gl_review_scope( $product_id = 0 ) {
	global $wpdb;
	$scope = "FROM {$wpdb->comments} c JOIN {$wpdb->posts} p ON p.ID = c.comment_post_ID
		WHERE c.comment_approved = '1' AND c.comment_parent = 0 AND c.comment_type IN ('review', '', 'comment')
		  AND p.post_type = 'product' AND p.post_status = 'publish'";
	if ( $product_id ) {
		return $scope . ( post_password_required( $product_id ) ? ' AND 1 = 0' : $wpdb->prepare( ' AND p.ID = %d', $product_id ) );
	}
	return $scope . " AND p.post_password = '' AND NOT EXISTS (
		SELECT 1 FROM {$wpdb->commentmeta} sample
		WHERE sample.comment_id = c.comment_ID AND sample.meta_key = '_gl_tee_demo_review'
	)";
}

function gl_review_numbers( $product_id = 0 ) {
	global $wpdb;
	$scope = gl_review_scope( $product_id );
	$rows = $wpdb->get_results( "SELECT (SELECT CAST(m.meta_value AS UNSIGNED) FROM {$wpdb->commentmeta} m
		WHERE m.comment_id = c.comment_ID AND m.meta_key = 'rating' ORDER BY m.meta_id LIMIT 1) rating, COUNT(*) total
		$scope GROUP BY rating" );
	$counts = array_fill( 1, 5, 0 );
	$total = $rated = $points = 0;
	foreach ( $rows as $row ) {
		$rating = (int) $row->rating;
		$count = (int) $row->total;
		$total += $count;
		if ( isset( $counts[ $rating ] ) ) {
			$counts[ $rating ] = $count;
			$rated += $count;
			$points += $rating * $count;
		}
	}
	return array( 'count' => $total, 'rated' => $rated, 'average' => $rated ? $points / $rated : 0, 'histogram' => $counts );
}

function gl_review_ids( $product_id, $sort, $limit, $offset = 0 ) {
	global $wpdb;
	$scope = gl_review_scope( $product_id );
	$order = 'c.comment_date_gmt DESC, c.comment_ID DESC';
	if ( in_array( $sort, array( 'highest', 'lowest' ), true ) ) {
		$direction = 'highest' === $sort ? 'DESC' : 'ASC';
		$order = "COALESCE((SELECT CAST(m.meta_value AS UNSIGNED) FROM {$wpdb->commentmeta} m
			WHERE m.comment_id = c.comment_ID AND m.meta_key = 'rating' ORDER BY m.meta_id LIMIT 1), " . ( 'highest' === $sort ? '0' : '6' ) . ") $direction, $order";
	}
	return $wpdb->get_col( "SELECT c.comment_ID $scope ORDER BY $order " . $wpdb->prepare( 'LIMIT %d OFFSET %d', $limit, $offset ) );
}

function gl_store_review_data() {
	$data = get_transient( 'gl_store_reviews_v2' );
	if ( false === $data ) {
		$data = gl_review_numbers();
		$data['latest'] = gl_review_ids( 0, 'newest', 5 );
		set_transient( 'gl_store_reviews_v2', $data, HOUR_IN_SECONDS );
	}
	return $data;
}

function gl_review_histogram( $data ) {
	$html = '<div class="gl-review-stats"><div class="gl-review-score">';
	if ( $data['rated'] ) {
		$html .= '<strong>' . esc_html( number_format_i18n( $data['average'], 1 ) ) . '<small> / 5</small></strong>' . wc_get_rating_html( $data['average'] );
	}
	$html .= '<span>' . esc_html( sprintf( _n( '%s review', '%s reviews', $data['count'], 'grainline' ), number_format_i18n( $data['count'] ) ) ) . '</span></div><ul class="gl-review-histogram">';
	for ( $stars = 5; $stars >= 1; --$stars ) {
		$count = $data['histogram'][ $stars ];
		$width = $data['rated'] ? round( $count / $data['rated'] * 100, 2 ) : 0;
		$html .= '<li><span>' . esc_html( $stars ) . ' ★</span><span class="gl-review-bar" aria-hidden="true"><span style="width:' . esc_attr( $width ) . '%"></span></span><span>' . esc_html( number_format_i18n( $count ) ) . '</span></li>';
	}
	return $html . '</ul></div>';
}

function gl_review_list( $ids, $show_products = false ) {
	$html = '';
	_prime_comment_caches( $ids );
	foreach ( $ids as $id ) {
		$comment = get_comment( $id );
		if ( ! $comment ) {
			continue;
		}
		$rating = (int) get_comment_meta( $id, 'rating', true );
		$html .= ( $show_products ? '<li>' : '<li id="comment-' . (int) $id . '">' ) . ( $rating >= 1 && $rating <= 5 ? wc_get_rating_html( $rating ) : '' );
		$html .= '<strong>' . esc_html( get_comment_author( $comment ) ) . '</strong> <small>' . esc_html( get_comment_date( '', $comment ) ) . '</small>';
		if ( wc_review_is_from_verified_owner( $id ) ) {
			$html .= ' <small>' . esc_html__( 'Verified owner', 'grainline' ) . '</small>';
		}
		if ( $show_products ) {
			$html .= '<a class="gl-review-product" href="' . esc_url( get_permalink( $comment->comment_post_ID ) ) . '">' . esc_html( get_the_title( $comment->comment_post_ID ) ) . '</a>';
		}
		if ( '0' === $comment->comment_approved ) {
			$html .= '<p class="comment-awaiting-moderation">' . esc_html__( 'Your comment is awaiting moderation.' ) . '</p>';
		}
		$html .= '<p>' . esc_html( wp_strip_all_tags( $comment->comment_content ) ) . '</p></li>';
	}
	return $html ? '<ul class="gl-review-list">' . $html . '</ul>' : '';
}

function gl_sample_review_list( $product_id = 0 ) {
	$samples = get_option( 'gl_demo_reviews', array() );
	$samples = $product_id ? ( $samples[ $product_id ] ?? array() ) : array_slice( array_merge( array(), ...array_values( $samples ) ), 0, 4 );
	if ( ! $samples || get_option( 'gl_existing_store' ) ) {
		return '';
	}
	$html = '<details class="gl-sample-reviews"><summary>' . esc_html__( 'Sample reviews · not customer feedback', 'grainline' ) . '</summary><ul class="gl-review-list">';
	foreach ( $samples as $sample ) {
		list( $author, $rating, $body ) = $sample;
		$html .= '<li>' . wc_get_rating_html( $rating ) . '<strong>' . esc_html( $author ) . '</strong>';
		if ( isset( $sample[3] ) ) {
			$html .= ' <time datetime="' . esc_attr( $sample[3] ) . '">' . esc_html( mysql2date( get_option( 'date_format' ), $sample[3] ) ) . '</time>';
		}
		$html .= '<p>' . esc_html( $body ) . '</p></li>';
	}
	return $html . '</ul></details>';
}

function gl_store_reviews() {
	if ( ! function_exists( 'wc_get_rating_html' ) ) {
		return '';
	}
	static $shown = false;
	if ( $shown && is_singular( 'product' ) ) {
		return '';
	}
	$shown = true;
	$data = gl_store_review_data();
	return '<section class="gl-store-reviews gl-review-section" id="gl-store-reviews"><h2>' . esc_html__( 'Reviews from across the shop', 'grainline' ) . '</h2>'
		. gl_review_histogram( $data ) . ( $data['count'] ? gl_review_list( $data['latest'], true ) : '<p>' . esc_html__( 'No customer reviews yet.', 'grainline' ) . '</p>' )
		. gl_sample_review_list() . '</section>';
}

add_action( 'flatsome_after_product_page', static function () {
	if ( is_singular( 'product' ) && ! post_password_required() ) {
		$html = gl_store_reviews();
		if ( $html ) {
			echo '<div class="container gl-store-reviews-wrap">' . $html . '</div>';
		}
	}
} );
