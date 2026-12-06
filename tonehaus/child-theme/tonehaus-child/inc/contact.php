<?php
/**
 * Contact Form 7 markup for the Tonehaus contact form.
 */

defined( 'ABSPATH' ) || exit;

function th_is_seeded_form() {
	if ( ! class_exists( 'WPCF7_ContactForm' ) ) {
		return false;
	}
	$form = WPCF7_ContactForm::get_current();
	return $form && get_post_meta( $form->id(), '_th_seed_form', true );
}

// The seeded form lays out its own fields in a grid, so CF7 must not wrap them in <p> and <br>.
add_filter(
	'wpcf7_autop_or_not',
	function ( $autop, $options = array() ) {
		$for = is_array( $options ) && isset( $options['for'] ) ? $options['for'] : 'form';
		return 'form' === $for && th_is_seeded_form() ? false : $autop;
	},
	10,
	2
);
