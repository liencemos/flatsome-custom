<?php
/**
 * Theme support, assets and store-wide settings.
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'wp_enqueue_scripts',
	function () {
		wp_enqueue_style( 'grainline-fonts', GL_URL . '/assets/fonts/storefront-fonts.css', array(), (string) filemtime( GL_DIR . '/assets/fonts/storefront-fonts.css' ) );
		wp_enqueue_style( 'grainline-child', GL_URL . '/assets/css/grainline.css', array(), (string) filemtime( GL_DIR . '/assets/css/grainline.css' ) );
		wp_enqueue_script( 'grainline-child', GL_URL . '/assets/js/grainline.js', array( 'jquery' ), (string) filemtime( GL_DIR . '/assets/js/grainline.js' ), array( 'in_footer' => true, 'strategy' => 'defer' ) );
		wp_script_add_data( 'flatsome-live-search', 'strategy', 'defer' );
		wp_localize_script(
			'grainline-child',
			'glStore',
			array(
				'ajaxUrl'   => admin_url( 'admin-ajax.php' ),
				'nonce'     => wp_create_nonce( 'gl_newsletter' ),
				'i18n'      => array(
					'error' => __( 'Something went wrong. Please try again.', 'grainline' ),
				),
			)
		);
	},
	20
);

add_filter(
	'wp_preload_resources',
	function ( $resources ) {
		if ( 'Red Hat Text' !== ( get_theme_mod( 'type_texts' )['font-family'] ?? '' ) ) {
			return $resources;
		}
		$resources[] = array(
			'href'        => GL_URL . '/assets/fonts/red-hat-text-latin.woff2',
			'as'          => 'font',
			'type'        => 'font/woff2',
			'crossorigin' => 'anonymous',
		);
		return $resources;
	}
);

add_action(
	'init',
	function () {
		if ( ! is_admin() ) {
			remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
			remove_action( 'wp_enqueue_scripts', 'wp_enqueue_emoji_styles' );
			remove_action( 'wp_print_styles', 'print_emoji_styles' );
		}
	}
);

function gl_load_contact_form_assets( $load ) {
	$catalog = function_exists( 'is_shop' ) && ( is_shop() || is_product_taxonomy() || is_product() || is_cart() );
	return $load && ( is_customize_preview() || ( ! is_front_page() && ! $catalog ) );
}

add_filter( 'wpcf7_load_js', 'gl_load_contact_form_assets' );
add_filter( 'wpcf7_load_css', 'gl_load_contact_form_assets' );

add_filter(
	'wpcf7_form_hidden_fields',
	function ( $fields ) {
		if ( wp_script_is( 'contact-form-7', 'registered' ) && ! wp_script_is( 'contact-form-7', 'enqueued' ) ) {
			wpcf7_enqueue_scripts();
		}
		if ( wp_style_is( 'contact-form-7', 'registered' ) && ! wp_style_is( 'contact-form-7', 'enqueued' ) ) {
			wpcf7_enqueue_styles();
		}
		return $fields;
	}
);

add_filter(
	'body_class',
	function ( $classes ) {
		$classes[] = 'gl-store';
		foreach ( array(
			'texts'    => 'Red Hat Text',
			'nav'      => 'Red Hat Text',
			'headings' => 'Lora',
			'alt'      => 'Lora',
		) as $role => $family ) {
			if ( $family === ( get_theme_mod( 'type_' . $role )['font-family'] ?? '' ) ) {
				$classes[] = 'gl-font-' . $role;
			}
		}
		return $classes;
	}
);

/**
 * Store settings that merchants can override with a filter or constant.
 */
function gl_setting( $key ) {
	$defaults = array(
		'free_shipping_threshold' => 75,
		'welcome_code'            => 'HELLO10',
		'welcome_percent'         => 10,
		'promo_line_1'            => 'Free US shipping on orders of $75 or more',
		'promo_line_2'            => 'Take 10% off your first order with code HELLO10',
	);
	if ( get_option( 'gl_existing_store' ) ) {
		$defaults = array_replace( $defaults, array(
			'free_shipping_threshold' => 0,
			'welcome_code'            => '',
			'welcome_percent'         => 0,
			'promo_line_1'            => __( 'Explore the collection', 'grainline' ),
			'promo_line_2'            => '',
		) );
	}
	$settings = apply_filters( 'gl_settings', $defaults );
	return isset( $settings[ $key ] ) ? $settings[ $key ] : null;
}

function gl_store_block_slug( $slug ) {
	return get_option( 'gl_existing_store' ) ? 'grainline-' . $slug : $slug;
}

// "$34" instead of "$34.00"; prices with cents keep them.
add_filter( 'woocommerce_price_trim_zeros', '__return_true' );

add_filter(
	'do_shortcode_tag',
	function ( $output, $tag, $attributes ) {
		if ( 'ux_image' !== $tag || ! is_front_page() || ! in_array( 'gl-hero__image', explode( ' ', $attributes['class'] ?? '' ), true ) ) {
			return $output;
		}
		$image = new WP_HTML_Tag_Processor( $output );
		if ( $image->next_tag( 'IMG' ) ) {
			$image->set_attribute( 'loading', 'eager' );
			$image->set_attribute( 'fetchpriority', 'high' );
			$image->set_attribute( 'sizes', '(max-width: 549px) calc(100vw - 14px), calc(50vw - 7px)' );
			$image->add_class( 'ux-skip-lazy' );
			$image->add_class( 'skip-lazy' );
		}
		return $image->get_updated_html();
	},
	10,
	3
);

function gl_product_main_image_sizes() {
	$columns = max( 1, min( 12, (int) get_theme_mod( 'product_image_width', 6 ) ) );
	$width   = (float) get_theme_mod( 'site_width', 1080 );
	$width   = $width > 0 ? $width : 1080;
	$layout  = get_theme_mod( 'product_layout' );
	$grid    = ! get_theme_mod( 'product_gallery_woocommerce' ) && 'stacked-right' === $layout ? get_theme_mod( 'product_gallery_grid_layout' ) : '';
	$share   = 'gallery-wide' === $layout ? 1 : $columns / 12;
	if ( '2' === (string) $grid ) {
		$share /= 2;
	}
	if ( in_array( $layout, array( 'left-sidebar', 'right-sidebar', 'left-sidebar-full', 'right-sidebar-full', 'left-sidebar-small' ), true ) ) {
		$share *= 0.75;
	}
	return sprintf( '(max-width: 849px) calc(100vw - 30px), (max-width: %dpx) calc(%svw - 30px), %dpx', (int) $width, $share * 100, max( 1, (int) ( $width * $share - 30 ) ) );
}

add_filter(
	'woocommerce_gallery_image_html_attachment_image_params',
	function ( $attributes, $attachment_id, $size, $main ) {
		if ( $main && is_product() && (int) $attachment_id === (int) get_post_thumbnail_id( get_queried_object_id() ) ) {
			$attributes['class']         = trim( ( $attributes['class'] ?? '' ) . ' ux-skip-lazy skip-lazy' );
			$attributes['loading']       = 'eager';
			$attributes['fetchpriority'] = 'high';
			$attributes['sizes']         = gl_product_main_image_sizes();
		}
		return $attributes;
	},
	20,
	4
);
