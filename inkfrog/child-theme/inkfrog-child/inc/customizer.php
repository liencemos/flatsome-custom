<?php
/**
 * WP Customizer controls for Inkfrog color palette & label typography.
 *
 * @package inkfrog
 */

defined( 'ABSPATH' ) || exit;

function if_get_palette() {
	$palette = get_theme_mod( 'if_color_palette', 'stacked' );
	return in_array( $palette, array( 'stacked', 'agronomy', 'varsity' ), true ) ? $palette : 'stacked';
}

function if_get_font_set() {
	$set = get_theme_mod( 'if_font_set', 'etsy' );
	return in_array( $set, array( 'etsy', 'podezzy', 'classic' ), true ) ? $set : 'etsy';
}

function if_get_label_font() {
	$font = get_theme_mod( 'if_label_font', 'set' );
	return in_array( $font, array( 'set', 'saira', 'mono' ), true ) ? $font : 'set';
}

add_action(
	'customize_register',
	function ( $wp_customize ) {
		$wp_customize->add_section(
			'inkfrog_appearance',
			array(
				'title'       => __( 'Inkfrog: Bảng màu & Phong cách', 'inkfrog' ),
				'description' => __( 'Chuyển nhanh bảng màu toàn trang giữa bản Kem/Cam (Stacked Store), Trắng/Xanh (Agronomy Workshop) và Trắng/Đen/Xanh Digital (Varsity).', 'inkfrog' ),
				'priority'    => 25,
			)
		);

		$wp_customize->add_setting(
			'if_color_palette',
			array(
				'default'           => 'stacked',
				'transport'         => 'postMessage',
				'sanitize_callback' => function ( $val ) {
					return in_array( $val, array( 'stacked', 'agronomy', 'varsity' ), true ) ? $val : 'stacked';
				},
			)
		);

		$wp_customize->add_control(
			'if_color_palette',
			array(
				'label'       => __( 'Bảng màu (Color Palette)', 'inkfrog' ),
				'description' => __( 'Kem/Cam: #f5f0e4 · #ede2cc · #fc6b38 | Trắng/Xanh: #ffffff · #eeede8 · #0076ff | Varsity: #ffffff · #000000 · #0a6cff · #ffc71f', 'inkfrog' ),
				'section'     => 'inkfrog_appearance',
				'type'        => 'radio',
				'choices'     => array(
					'stacked'  => __( 'Kem / Cam — Stacked Store (mặc định)', 'inkfrog' ),
					'agronomy' => __( 'Trắng / Xanh — Agronomy Workshop (tối giản)', 'inkfrog' ),
					'varsity'  => __( 'Trắng / Đen / Xanh Digital — Varsity (viền đen, nhấn vàng)', 'inkfrog' ),
				),
			)
		);

		$wp_customize->add_setting(
			'if_font_set',
			array(
				'default'           => 'etsy',
				'transport'         => 'postMessage',
				'sanitize_callback' => function ( $val ) {
					return in_array( $val, array( 'etsy', 'podezzy', 'classic' ), true ) ? $val : 'etsy';
				},
			)
		);

		$wp_customize->add_control(
			'if_font_set',
			array(
				'label'   => __( 'Bộ font (Font Set)', 'inkfrog' ),
				'section' => 'inkfrog_appearance',
				'type'    => 'radio',
				'choices' => array(
					'etsy'    => __( 'Source Serif 4 + Inter — kiểu Etsy (mặc định)', 'inkfrog' ),
					'podezzy' => __( 'Recursive + Onest + IBM Plex Mono — Podezzy', 'inkfrog' ),
					'classic' => __( 'Outfit + Saira Semi Condensed — Stacked', 'inkfrog' ),
				),
			)
		);

		$wp_customize->add_setting(
			'if_label_font',
			array(
				'default'           => 'set',
				'transport'         => 'postMessage',
				'sanitize_callback' => function ( $val ) {
					return in_array( $val, array( 'set', 'saira', 'mono' ), true ) ? $val : 'set';
				},
			)
		);

		$wp_customize->add_control(
			'if_label_font',
			array(
				'label'   => __( 'Font nhãn & nút (Label Typography)', 'inkfrog' ),
				'section' => 'inkfrog_appearance',
				'type'    => 'radio',
				'choices' => array(
					'set'   => __( 'Theo bộ font (mặc định)', 'inkfrog' ),
					'saira' => __( 'Saira Semi Condensed', 'inkfrog' ),
					'mono'  => __( 'IBM Plex Mono (nhãn kỹ thuật Agronomy)', 'inkfrog' ),
				),
			)
		);
	}
);

add_filter(
	'body_class',
	function ( $classes ) {
		$classes[] = 'if-palette-' . if_get_palette();
		$classes[] = 'if-fonts-' . if_get_font_set();
		$classes[] = 'if-labels-' . if_get_label_font();
		return $classes;
	}
);

add_action(
	'customize_preview_init',
	function () {
		wp_enqueue_script(
			'inkfrog-customizer-preview',
			IF_CHILD_URL . '/assets/js/customizer-preview.js',
			array( 'customize-preview', 'jquery' ),
			(string) filemtime( IF_CHILD_DIR . '/assets/js/customizer-preview.js' ),
			true
		);
	}
);
