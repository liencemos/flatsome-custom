<?php
/**
 * Help pages: policy sidebar navigation and the contact form (messages saved in wp-admin).
 */

defined( 'ABSPATH' ) || exit;

function if_help_pages() {
	return array(
		'faq'            => 'FAQ',
		'shipping'       => 'Shipping & delivery',
		'returns'        => 'Returns & exchanges',
		'size-guide'     => 'Size guide',
		'privacy-policy' => 'Privacy policy',
		'terms'          => 'Terms of service',
		'contact'        => 'Contact us',
	);
}

add_shortcode(
	'if_policy_nav',
	function () {
		$html = '<nav class="if-policy-nav" aria-label="Help"><p class="if-mega__label">Help</p><ul>';
		foreach ( if_help_pages() as $slug => $title ) {
			$page    = get_page_by_path( $slug );
			$current = $page && is_page( $page->ID );
			$html   .= sprintf(
				'<li><a href="%s"%s>%s</a></li>',
				esc_url( home_url( '/' . $slug . '/' ) ),
				$current ? ' class="is-current" aria-current="page"' : '',
				esc_html( $title )
			);
		}
		return $html . '</ul></nav>';
	}
);

add_action(
	'init',
	function () {
		register_post_type(
			'if_message',
			array(
				'labels'       => array(
					'name'          => 'Messages',
					'singular_name' => 'Message',
				),
				'public'       => false,
				'show_ui'      => true,
				'menu_icon'    => 'dashicons-email',
				'supports'     => array( 'title', 'editor', 'custom-fields' ),
				'capabilities' => array( 'create_posts' => 'do_not_allow' ),
				'map_meta_cap' => true,
			)
		);
	}
);

function if_contact_topics() {
	return array( 'Order question', 'Shipping & delivery', 'Returns & exchanges', 'Sizing help', 'Something else' );
}

add_shortcode(
	'if_contact_form',
	function () {
		$status = isset( $_GET['contact'] ) ? sanitize_key( $_GET['contact'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		if ( 'sent' === $status ) {
			return '<div class="if-contact__notice" role="status"><strong>Thanks, we got your message.</strong> We reply within one business day.</div>';
		}
		$html = '';
		if ( 'busy' === $status ) {
			$html .= '<div class="if-contact__notice is-error" role="alert">You have sent several messages in a row. Please wait a few minutes and try again.</div>';
		}
		if ( 'error' === $status ) {
			$html .= '<div class="if-contact__notice is-error" role="alert">Please add your name, a valid email and a message.</div>';
		}
		$options = '';
		foreach ( if_contact_topics() as $topic ) {
			$options .= '<option>' . esc_html( $topic ) . '</option>';
		}
		$html .= '<form class="if-contact" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">'
			. wp_nonce_field( 'if_contact', '_if_nonce', true, false )
			. '<input type="hidden" name="action" value="if_contact">'
			. '<p class="if-contact__trap" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></p>'
			. '<div class="if-contact__row"><p><label for="if-c-name">Name</label><input id="if-c-name" type="text" name="name" required autocomplete="name"></p>'
			. '<p><label for="if-c-email">Email</label><input id="if-c-email" type="email" name="email" required autocomplete="email"></p></div>'
			. '<div class="if-contact__row"><p><label for="if-c-topic">Topic</label><select id="if-c-topic" name="topic">' . $options . '</select></p>'
			. '<p><label for="if-c-order">Order number <span>(optional)</span></label><input id="if-c-order" type="text" name="order"></p></div>'
			. '<p><label for="if-c-message">Message</label><textarea id="if-c-message" name="message" rows="6" required></textarea></p>'
			. '<p><button type="submit" class="button primary">Send message</button></p>'
			. '</form>';
		return $html;
	}
);

function if_handle_contact() {
	$back = home_url( '/contact/' );
	if ( ! isset( $_POST['_if_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['_if_nonce'] ), 'if_contact' ) ) {
		wp_safe_redirect( add_query_arg( 'contact', 'error', $back ) );
		exit;
	}
	$ip       = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	$throttle = 'if_contact_' . md5( $ip );
	$sent     = (int) get_transient( $throttle );
	if ( $sent >= 3 ) {
		wp_safe_redirect( add_query_arg( 'contact', 'busy', $back ) );
		exit;
	}
	set_transient( $throttle, $sent + 1, 10 * MINUTE_IN_SECONDS );
	if ( ! empty( $_POST['website'] ) ) {
		wp_safe_redirect( add_query_arg( 'contact', 'sent', $back ) );
		exit;
	}
	$name    = sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) );
	$email   = sanitize_email( wp_unslash( $_POST['email'] ?? '' ) );
	$topic   = sanitize_text_field( wp_unslash( $_POST['topic'] ?? '' ) );
	$order   = sanitize_text_field( wp_unslash( $_POST['order'] ?? '' ) );
	$message = trim( wp_check_invalid_utf8( wp_unslash( $_POST['message'] ?? '' ) ) );
	if ( ! $name || ! is_email( $email ) || ! $message ) {
		wp_safe_redirect( add_query_arg( 'contact', 'error', $back ) );
		exit;
	}
	if ( ! in_array( $topic, if_contact_topics(), true ) ) {
		$topic = 'Something else';
	}
	wp_insert_post(
		wp_slash(
			array(
				'post_type'    => 'if_message',
				'post_status'  => 'private',
				'post_title'   => $topic . ' · ' . $name,
				'post_content' => htmlspecialchars( $message, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8' ),
				'meta_input'   => array(
					'email' => $email,
					'order' => $order,
				),
			)
		)
	);
	wp_mail(
		get_option( 'admin_email' ),
		'[Inkfrog] ' . $topic . ' from ' . $name,
		$message . "\n\nEmail: " . $email . ( $order ? "\nOrder: " . $order : '' ),
		array( 'Reply-To: ' . $name . ' <' . $email . '>' )
	);
	wp_safe_redirect( add_query_arg( 'contact', 'sent', $back ) );
	exit;
}
add_action( 'admin_post_if_contact', 'if_handle_contact' );
add_action( 'admin_post_nopriv_if_contact', 'if_handle_contact' );

/** Frequently asked questions, grouped by topic. Answers may contain links. */
function if_faq_items() {
	return apply_filters(
		'if_faq_items',
		array(
			'Printing'           => array(
				array( 'How are the designs printed?', 'Every order is printed on demand with water-based inks using direct-to-garment (DTG) printing. The ink soaks into the fabric, so prints stay soft and breathable.' ),
				array( 'Will the print fade or crack?', 'Not with normal care. Wash cold and inside out, tumble dry low and avoid ironing directly on the print.' ),
				array( 'Why does my shirt look slightly different from the photo?', 'Mockups are digital previews. Real fabric and screens vary, so colors can look a little lighter or darker in person.' ),
			),
			'Sizing & fit'       => array(
				array( 'How do I choose my size?', 'Measure a T-shirt you love flat across the chest and compare it with our <a href="/size-guide/">size guide</a>. Each product also lists fit details under Fit &amp; Fabric.' ),
				array( 'What is the difference between Classic, Extra Soft and Premium?', 'Classic is a regular-fit everyday cotton tee. Extra Soft is lighter ring-spun cotton with a slimmer retail fit. Premium is heavyweight cotton with a relaxed, boxy fit.' ),
				array( 'Can I exchange for a different size?', 'Yes. Size exchanges are free within 30 days of delivery. See <a href="/returns/">Returns &amp; exchanges</a>.' ),
			),
			'Returns'            => array(
				array( 'What is your return policy?', 'You can return or exchange items within 30 days of delivery. Wrong, damaged or misprinted items are replaced free under our 100% Happiness Guarantee.' ),
				array( 'How do I start a return?', 'Send us your order number through the <a href="/contact/">contact form</a> and we will reply with the next steps within one business day.' ),
			),
			'Shipping & delivery' => array(
				array( 'How long does delivery take?', 'Each piece is printed just for you, then shipped in 3–5 business days. The product page shows your estimated delivery date.' ),
				array( 'How much is shipping?', 'Shipping is free on orders over $75. Other rates are shown at checkout. See <a href="/shipping/">Shipping &amp; delivery</a>.' ),
				array( 'Do you ship internationally?', 'Yes, we ship to most countries. Delivery times and any import duties depend on your country.' ),
			),
			'Payment'            => array(
				array( 'Which payment methods do you accept?', 'All major credit and debit cards. Payment is processed securely at checkout.' ),
				array( 'Which currency will I be charged in?', 'You can browse prices in USD, EUR, GBP or VND, but orders are charged in US dollars. Your bank converts the amount at its own rate.' ),
			),
		)
	);
}

/**
 * [if_faq] renders every topic (with FAQPage structured data); [if_faq limit="5"] shows the first questions only.
 */
add_shortcode(
	'if_faq',
	function ( $atts ) {
		$atts  = shortcode_atts( array( 'limit' => 0 ), $atts );
		$limit = (int) $atts['limit'];
		$html  = '';
		$shown = 0;
		$data  = array();
		foreach ( if_faq_items() as $topic => $items ) {
			$group = '';
			foreach ( $items as $item ) {
				if ( $limit && $shown >= $limit ) {
					break;
				}
				++$shown;
				$group .= '[accordion-item title="' . esc_attr( $item[0] ) . '"]' . wp_kses_post( $item[1] ) . '[/accordion-item]';
				$data[] = array(
					'@type'          => 'Question',
					'name'           => $item[0],
					'acceptedAnswer' => array(
						'@type' => 'Answer',
						'text'  => $item[1],
					),
				);
			}
			if ( $group ) {
				$html .= ( $limit ? '' : '<h2 class="if-faq__topic">' . esc_html( $topic ) . '</h2>' ) . do_shortcode( '[accordion class="if-faq__list"]' . $group . '[/accordion]' );
			}
		}
		if ( ! $limit ) {
			$html .= '<script type="application/ld+json">' . wp_json_encode(
				array(
					'@context'   => 'https://schema.org',
					'@type'      => 'FAQPage',
					'mainEntity' => $data,
				)
			) . '</script>';
		}
		return '<div class="if-faq">' . $html . '</div>';
	}
);
