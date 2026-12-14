<?php
/**
 * Theme support and front-end assets.
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'wp_enqueue_scripts',
	function () {
		$if_families = array( 'IBM+Plex+Mono:wght@500;600;700' );
		if ( 'etsy' === if_get_font_set() || is_customize_preview() ) {
			$if_families[] = 'Inter:wght@400;500;600;700;800';
			$if_families[] = 'Source+Serif+4:opsz,wght@8..60,300..700';
		}
		if ( 'podezzy' === if_get_font_set() || is_customize_preview() ) {
			$if_families[] = 'Onest:wght@400;500;600;700';
			$if_families[] = 'Recursive:wght,CASL@300..1000,0..1';
		}
		if ( 'classic' === if_get_font_set() || is_customize_preview() ) {
			$if_families[] = 'Outfit:wght@400;500;600;700';
		}
		if ( 'classic' === if_get_font_set() || 'saira' === if_get_label_font() || is_customize_preview() ) {
			$if_families[] = 'Saira+Semi+Condensed:wght@500;600;700;800';
		}
		wp_enqueue_style( 'inkfrog-fonts', 'https://fonts.googleapis.com/css2?family=' . implode( '&family=', $if_families ) . '&display=swap', array(), null );
		wp_enqueue_style( 'inkfrog-child', IF_CHILD_URL . '/assets/css/inkfrog.css', array(), (string) filemtime( IF_CHILD_DIR . '/assets/css/inkfrog.css' ) );
		wp_enqueue_script( 'inkfrog-child', IF_CHILD_URL . '/assets/js/inkfrog.js', array( 'jquery' ), (string) filemtime( IF_CHILD_DIR . '/assets/js/inkfrog.js' ), true );
		wp_localize_script(
			'inkfrog-child',
			'ifShop',
			array(
				'money'      => function_exists( 'if_currency_js' ) ? if_currency_js() : null,
				'searchHint' => array_values( array_filter( array_map( 'trim', explode( ',', get_theme_mod( 'if_search_hints', 'frog, hoodie, cat, space, coffee' ) ) ) ) ),
				'popular'    => array_values( array_filter( array_map( 'trim', explode( ',', get_theme_mod( 'if_popular_searches', 'Frog, Cat, Hoodie, Space, Coffee, Pizza' ) ) ) ) ),
				'popularTitle' => __( 'Popular searches', 'inkfrog' ),
			)
		);
		wp_enqueue_script( 'inkfrog-basket', IF_CHILD_URL . '/assets/js/basket.js', array( 'jquery' ), (string) filemtime( IF_CHILD_DIR . '/assets/js/basket.js' ), true );
		wp_localize_script( 'inkfrog-basket', 'ifBasket', array( 'ajax' => class_exists( 'WC_AJAX' ) ? WC_AJAX::get_endpoint( '%%endpoint%%' ) : '' ) );
	},
	120
);
