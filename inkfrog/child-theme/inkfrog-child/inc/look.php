<?php
/**
 * "Shop the look": lifestyle image with product pins. Each pin opens a card with size
 * buttons and Add to basket (reuses the basket quick-add endpoint).
 *
 * [if_look image="123" title="Shop the look"][if_look_pin product="76" color="black" x="33" y="55"][/if_look]
 * Both elements are editable in UX Builder (Content > Shop the Look).
 */

defined( 'ABSPATH' ) || exit;

add_shortcode(
	'if_look',
	function ( $atts, $content = '' ) {
		$atts = shortcode_atts(
			array(
				'image' => '',
				'title' => 'Shop the look',
				'class' => '',
			),
			$atts
		);
		$GLOBALS['if_look_pins'] = array();
		do_shortcode( $content );
		$pins = $GLOBALS['if_look_pins'];
		unset( $GLOBALS['if_look_pins'] );

		$image = is_numeric( $atts['image'] )
			? wp_get_attachment_image( (int) $atts['image'], 'full', false, array( 'class' => 'if-look__img', 'sizes' => '(max-width: 849px) 100vw, 60vw' ) )
			: ( $atts['image'] ? sprintf( '<img class="if-look__img" src="%s" alt="">', esc_url( $atts['image'] ) ) : '' );

		$dots  = '';
		$cards = '';
		foreach ( $pins as $i => $pin ) {
			$product = $pin['product'];
			$id      = 'if-look-' . wp_unique_id() . '-' . $i;
			$dots   .= sprintf(
				'<button type="button" class="if-look__pin" style="left:%1$s%%;top:%2$s%%" aria-controls="%3$s" aria-expanded="false" aria-label="%4$s"><span>%5$d</span></button>',
				esc_attr( $pin['x'] ),
				esc_attr( $pin['y'] ),
				esc_attr( $id ),
				/* translators: %s: product name */
				esc_attr( sprintf( __( 'Shop %s', 'inkfrog' ), $product->get_name() ) ),
				$i + 1
			);
			$cards .= if_look_card( $product, $pin['color'], $id, $i + 1 );
		}

		return sprintf(
			'<div class="if-look %1$s"><div class="if-look__head">%4$s<p class="if-look__hint">%5$s</p></div><div class="if-look__media">%2$s%3$s%6$s</div></div>',
			esc_attr( $atts['class'] ),
			$image,
			$dots,
			$atts['title'] ? '<h2 class="if-look__title">' . esc_html( $atts['title'] ) . '</h2>' : '',
			esc_html__( 'Tap a dot to shop the pieces in this photo.', 'inkfrog' ),
			$cards
		);
	}
);

add_shortcode(
	'if_look_pin',
	function ( $atts ) {
		$atts    = shortcode_atts(
			array(
				'product' => '',
				'color'   => '',
				'x'       => 50,
				'y'       => 50,
			),
			$atts
		);
		$product = wc_get_product( (int) $atts['product'] );
		if ( isset( $GLOBALS['if_look_pins'] ) && $product && $product->is_visible() ) {
			$GLOBALS['if_look_pins'][] = array(
				'product' => $product,
				'color'   => sanitize_title( $atts['color'] ),
				'x'       => min( 100, max( 0, (float) $atts['x'] ) ),
				'y'       => min( 100, max( 0, (float) $atts['y'] ) ),
			);
		}
		return '';
	}
);

function if_look_card( $product, $color, $id, $number ) {
	$images = $color ? if_color_images( $product->get_id() ) : array();
	$image  = isset( $images[ $color ] ) ? wp_get_attachment_image( $images[ $color ], 'woocommerce_thumbnail' ) : $product->get_image( 'woocommerce_thumbnail' );
	$sizes = $product->is_type( 'variable' ) ? wc_get_product_terms( $product->get_id(), 'pa_size' ) : array();
	$html  = '';
	foreach ( $sizes as $size ) {
		$html .= sprintf(
			'<label class="if-look__size"><input type="radio" name="size" value="%1$s" required><span>%2$s</span></label>',
			esc_attr( $size->slug ),
			esc_html( $size->name )
		);
	}
	return sprintf(
		'<form class="if-look__card" id="%1$s" data-product="%2$d" data-color="%14$s" hidden>'
		. '<button type="button" class="if-look__close" aria-label="%3$s">&times;</button>'
		. '<a class="if-look__thumb" href="%4$s">%5$s</a>'
		. '<div class="if-look__info"><p class="if-look__num">%6$d · %7$s</p><a class="if-look__name" href="%4$s">%8$s</a><p class="if-look__price">%9$s</p></div>'
		. '<fieldset class="if-look__sizes"><legend>%10$s</legend>%11$s</fieldset>'
		. '<button type="submit" class="button primary if-look__add">%12$s</button>'
		. '<a class="if-look__more" href="%4$s">%13$s &rarr;</a>'
		. '</form>',
		esc_attr( $id ),
		$product->get_id(),
		esc_attr__( 'Close', 'inkfrog' ),
		esc_url( $product->get_permalink() ),
		$image,
		$number,
		esc_html( if_product_type_label( $product->get_id() ) ),
		esc_html( $product->get_name() ),
		wp_kses_post( $product->get_price_html() ),
		esc_html__( 'Size', 'inkfrog' ),
		$html,
		esc_html__( 'Add to basket', 'inkfrog' ),
		esc_html__( 'Choose fit & color', 'inkfrog' ),
		esc_attr( $color )
	);
}

add_action(
	'ux_builder_setup',
	function () {
		add_ux_builder_shortcode(
			'if_look',
			array(
				'type'     => 'container',
				'name'     => __( 'Shop the Look', 'inkfrog' ),
				'category' => __( 'Content' ),
				'allow'    => array( 'if_look_pin' ),
				'wrap'     => false,
				'info'     => '{{ title }}',
				'presets'  => array(
					array(
						'name'    => __( 'Default' ),
						'content' => '[if_look title="Shop the look"][if_look_pin x="30" y="50"][if_look_pin x="70" y="55"][/if_look]',
					),
				),
				'options'  => array(
					'image' => array(
						'type'    => 'image',
						'heading' => __( 'Lifestyle image', 'inkfrog' ),
						'default' => '',
					),
					'title' => array(
						'type'    => 'textfield',
						'heading' => __( 'Title' ),
						'default' => 'Shop the look',
					),
					'class' => array(
						'type'    => 'textfield',
						'heading' => 'Class',
						'default' => '',
					),
				),
			)
		);
		add_ux_builder_shortcode(
			'if_look_pin',
			array(
				'name'     => __( 'Look pin', 'inkfrog' ),
				'category' => __( 'Content' ),
				'require'  => 'if_look',
				'allow_in' => array( 'if_look' ),
				'wrap'     => false,
				'options'  => array(
					'product' => array(
						'type'       => 'select',
						'heading'    => __( 'Product' ),
						'full-width' => true,
						'config'     => array(
							'multiple'    => false,
							'placeholder' => 'Select..',
							'postSelect'  => array( 'post_type' => array( 'product' ) ),
						),
					),
					'color'   => array(
						'type'        => 'textfield',
						'heading'     => __( 'Color slug (optional)', 'inkfrog' ),
						'placeholder' => 'black',
						'default'     => '',
					),
					'x'       => array(
						'type'    => 'slider',
						'heading' => __( 'Left (%)', 'inkfrog' ),
						'default' => 50,
						'min'     => 0,
						'max'     => 100,
					),
					'y'       => array(
						'type'    => 'slider',
						'heading' => __( 'Top (%)', 'inkfrog' ),
						'default' => 50,
						'min'     => 0,
						'max'     => 100,
					),
				),
			)
		);
	}
);
