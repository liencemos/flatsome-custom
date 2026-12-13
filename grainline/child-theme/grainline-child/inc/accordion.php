<?php
/**
 * Native accordion shared by UX Builder content and product information.
 */

defined( 'ABSPATH' ) || exit;

function gl_accordion_group( $name = '' ) {
	return wp_unique_id( 'gl-' . ( sanitize_title( $name ) ?: 'accordion' ) . '-' );
}

function gl_accordion_panel( $title, $content, $group = '', $open = false, $desktop_heading = false ) {
	$title = esc_html( wp_specialchars_decode( wp_strip_all_tags( $title ), ENT_QUOTES ) );
	$name  = '' === $group ? '' : ' name="' . esc_attr( $group ) . '"';

	return '<details class="gl-accordion__item" data-module-accordion' . $name . ( $open ? ' open' : '' ) . '>'
		. '<summary class="gl-accordion__summary">' . $title . '<span class="gl-accordion__icon" aria-hidden="true"></span></summary>'
		. ( $desktop_heading ? '<h3 class="gl-accordion__heading">' . $title . '</h3>' : '' )
		. '<div class="gl-accordion__content">' . $content . '</div></details>';
}

function gl_accordion_shortcode( $atts, $content = '' ) {
	global $gl_accordion_stack;
	$atts = shortcode_atts( array( 'name' => '', 'layout' => '' ), $atts, 'gl_accordion' );
	$footer = 'footer' === $atts['layout'];
	$gl_accordion_stack[] = array(
		'name'   => gl_accordion_group( $atts['name'] ),
		'footer' => $footer,
		'opened' => false,
	);
	try {
		$html = do_shortcode( shortcode_unautop( (string) $content ) );
	} finally {
		array_pop( $gl_accordion_stack );
	}

	return '<div class="gl-accordion' . ( $footer ? ' gl-accordion--footer' : '' ) . '">' . $html . '</div>';
}
add_shortcode( 'gl_accordion', 'gl_accordion_shortcode' );

function gl_accordion_item_shortcode( $atts, $content = '' ) {
	global $gl_accordion_stack;
	$atts = shortcode_atts( array( 'title' => __( 'Accordion panel', 'grainline' ), 'open' => '' ), $atts, 'gl_accordion_item' );
	$index = empty( $gl_accordion_stack ) ? null : array_key_last( $gl_accordion_stack );
	$state = $gl_accordion_stack[ $index ] ?? array();
	$open = empty( $state['opened'] ) && filter_var( $atts['open'], FILTER_VALIDATE_BOOLEAN );
	if ( $open && null !== $index ) {
		$gl_accordion_stack[ $index ]['opened'] = true;
	}

	return gl_accordion_panel( $atts['title'], do_shortcode( shortcode_unautop( (string) $content ) ), $state['name'] ?? '', $open, ! empty( $state['footer'] ) );
}
add_shortcode( 'gl_accordion_item', 'gl_accordion_item_shortcode' );

add_action(
	'ux_builder_setup',
	function () {
		add_ux_builder_shortcode(
			'gl_accordion',
			array(
				'type'      => 'container',
				'name'      => __( 'Grainline Accordion', 'grainline' ),
				'category'  => __( 'Content', 'grainline' ),
				'thumbnail' => get_template_directory_uri() . '/inc/builder/shortcodes/thumbnails/accordion.svg',
				'template'  => '<div class="gl-accordion"><content></content></div>',
				'allow'     => array( 'gl_accordion_item' ),
				'presets'   => array(
					array(
						'name'    => __( 'Default', 'grainline' ),
						'content' => '[gl_accordion][gl_accordion_item title="' . esc_attr__( 'Accordion panel', 'grainline' ) . '"][/gl_accordion_item][/gl_accordion]',
					),
				),
				'options'   => array(
					'name'   => array(
						'type'    => 'textfield',
						'heading' => __( 'Group name', 'grainline' ),
						'default' => '',
					),
					'layout' => array(
						'type'    => 'select',
						'heading' => __( 'Layout', 'grainline' ),
						'default' => '',
						'options' => array( '' => __( 'Stacked', 'grainline' ), 'footer' => __( 'Footer columns', 'grainline' ) ),
					),
				),
			)
		);
		add_ux_builder_shortcode(
			'gl_accordion_item',
			array(
				'type'     => 'container',
				'name'     => __( 'Grainline Accordion Panel', 'grainline' ),
				'template' => '<div class="gl-accordion__item"><div class="gl-accordion__summary">{{ shortcode.options.title }}</div><div class="gl-accordion__content"><content></content></div></div>',
				'info'     => '{{ title }}',
				'require'  => array( 'gl_accordion' ),
				'wrap'     => false,
				'hidden'   => true,
				'options'  => array(
					'title' => array(
						'type'       => 'textfield',
						'heading'    => __( 'Title', 'grainline' ),
						'default'    => __( 'Accordion panel', 'grainline' ),
						'auto_focus' => true,
					),
					'open'  => array(
						'type'    => 'radio-buttons',
						'heading' => __( 'Initially open', 'grainline' ),
						'default' => '',
						'options' => array(
							''     => array( 'title' => __( 'Off', 'grainline' ) ),
							'true' => array( 'title' => __( 'On', 'grainline' ) ),
						),
					),
				),
			)
		);
	}
);
