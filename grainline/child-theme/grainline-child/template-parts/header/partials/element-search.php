<?php
/**
 * Header search element based on Flatsome 3.20.0.
 */

defined( 'ABSPATH' ) || exit;

$icon_style = get_theme_mod( 'search_icon_style', '' );
$lightbox   = 'lightbox' === get_theme_mod( 'header_search_style', 'dropdown' );
$link_atts  = array(
	'href'          => $lightbox ? '#search-lightbox' : '#',
	'class'         => ( $lightbox ? '' : 'nav-top-link ' ) . get_flatsome_icon_class( $icon_style, 'small' ),
	'aria-label'    => esc_attr__( 'Search', 'woocommerce' ),
	'aria-haspopup' => $lightbox ? 'dialog' : 'true',
	'aria-expanded' => 'false',
	'aria-controls' => $lightbox ? 'search-lightbox' : 'ux-search-dropdown',
);
if ( $lightbox ) {
	$link_atts['role']       = 'button';
	$link_atts['data-open']  = '#search-lightbox';
	$link_atts['data-focus'] = 'input.search-field';
}
?>
<li class="header-search <?php echo $lightbox ? 'header-search-lightbox has-icon' : 'header-search-dropdown has-icon has-dropdown menu-item-has-children'; ?>">
	<?php if ( $icon_style ) : ?><div class="header-button"><?php endif; ?>
	<a <?php echo flatsome_html_atts( $link_atts ); ?>>
		<span class="gl-header-icon gl-header-search-icon">
			<svg viewBox="0 0 30 30" width="30" height="30" aria-hidden="true" focusable="false" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round">
				<circle cx="13" cy="13" r="9"/>
				<path d="m19.4 19.4 6.6 6.6"/>
			</svg>
		</span>
	</a>
	<?php if ( $icon_style ) : ?></div><?php endif; ?>

	<?php if ( $lightbox ) : ?>
		<div id="search-lightbox" class="mfp-hide dark text-center">
			<?php echo do_shortcode( '[search size="large" style="' . get_theme_mod( 'header_search_form_style' ) . '"]' ); ?>
		</div>
	<?php else : ?>
		<ul id="ux-search-dropdown" class="nav-dropdown <?php flatsome_dropdown_classes(); ?>">
			<?php get_template_part( 'template-parts/header/partials/element-search-form' ); ?>
		</ul>
	<?php endif; ?>
</li>
