<?php
/**
 * Tonehaus demo seed. Run with: wp eval-file seed.php
 *
 * Expects catalog.json next to this file, the demo images in
 * wp-content/uploads/tonehaus-demo/ and the UX Builder exports in
 * wp-content/uploads/tonehaus-demo/ux-builder/. Safe to re-run: records are
 * matched by slug or SKU, and pages or UX Blocks edited after seeding are left alone.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
if ( ! class_exists( 'WooCommerce' ) ) {
	WP_CLI::error( 'WooCommerce must be active before seeding.' );
}
if ( 'flatsome' !== get_template() ) {
	WP_CLI::error( 'Activate the Tonehaus child theme (parent: Flatsome) before seeding.' );
}

$th_uploads = wp_upload_dir();
define( 'TH_SEED_DIR', trailingslashit( $th_uploads['basedir'] ) . 'tonehaus-demo/' );
$th_catalog = json_decode( (string) file_get_contents( __DIR__ . '/catalog.json' ), true );
if ( ! $th_catalog ) {
	WP_CLI::error( 'catalog.json is missing or invalid.' );
}

function th_seed_asset( $filename ) {
	static $cache = array();
	if ( isset( $cache[ $filename ] ) ) {
		return $cache[ $filename ];
	}
	$existing = get_posts( array( 'post_type' => 'attachment', 'post_status' => 'inherit', 'posts_per_page' => 1, 'meta_key' => '_th_seed_asset', 'meta_value' => $filename, 'fields' => 'ids' ) );
	if ( $existing ) {
		return $cache[ $filename ] = (int) $existing[0];
	}
	$file = TH_SEED_DIR . $filename;
	if ( ! file_exists( $file ) ) {
		WP_CLI::warning( 'Missing demo image: ' . $filename );
		return $cache[ $filename ] = 0;
	}
	require_once ABSPATH . 'wp-admin/includes/image.php';
	$id = wp_insert_attachment(
		array(
			'post_title'     => ucwords( str_replace( '-', ' ', pathinfo( $filename, PATHINFO_FILENAME ) ) ),
			// Prefixed so an image such as about.webp cannot take the slug of the About page.
			'post_name'      => 'tonehaus-image-' . sanitize_title( pathinfo( $filename, PATHINFO_FILENAME ) ),
			'post_status'    => 'inherit',
			'post_mime_type' => wp_check_filetype( $file )['type'],
		),
		$file
	);
	if ( is_wp_error( $id ) ) {
		return $cache[ $filename ] = 0;
	}
	update_post_meta( $id, '_th_seed_asset', $filename );
	update_post_meta( $id, '_wp_attachment_image_alt', ucwords( str_replace( '-', ' ', pathinfo( $filename, PATHINFO_FILENAME ) ) ) );
	wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $file ) );
	return $cache[ $filename ] = (int) $id;
}

function th_seed_term( $taxonomy, $name, $slug = '', $args = array() ) {
	$slug = $slug ? $slug : sanitize_title( $name );
	$term = get_term_by( 'slug', $slug, $taxonomy );
	if ( $term ) {
		wp_update_term( $term->term_id, $taxonomy, array_merge( array( 'name' => $name ), $args ) );
		return (int) $term->term_id;
	}
	$created = wp_insert_term( $name, $taxonomy, array_merge( array( 'slug' => $slug ), $args ) );
	if ( is_wp_error( $created ) ) {
		WP_CLI::error( "Term $name ($taxonomy): " . $created->get_error_message() );
	}
	return (int) $created['term_id'];
}

/**
 * Create or refresh a page / UX Block unless the merchant has edited it.
 */
function th_seed_post( $type, $slug, $title, $content, $extra = array() ) {
	// get_page_by_path() also matches attachments, so look the slug up for this post type only. 'any' skips drafts when no user is logged in, so list the statuses.
	$found    = get_posts( array( 'post_type' => $type, 'name' => $slug, 'post_status' => array( 'publish', 'draft', 'pending', 'private', 'future' ), 'posts_per_page' => 1 ) );
	$existing = $found ? $found[0] : null;
	if ( $existing ) {
		$seeded = get_post_meta( $existing->ID, '_th_seed_hash', true );
		if ( $seeded && md5( $existing->post_content ) !== $seeded ) {
			WP_CLI::log( "Kept edited $type: $slug" );
			return (int) $existing->ID;
		}
		if ( ! $seeded && '' !== trim( $existing->post_content ) && empty( $extra['force'] ) ) {
			WP_CLI::log( "Kept existing $type: $slug" );
			return (int) $existing->ID;
		}
		// Only the body is refreshed; a renamed title, status or template stays as the merchant left it.
		wp_update_post( wp_slash( array( 'ID' => $existing->ID, 'post_content' => $content ) ) );
		$id = (int) $existing->ID;
	} else {
		// Stop before inserting when other content (e.g. a media file) owns the slug; WordPress would publish "slug-2".
		if ( wp_unique_post_slug( $slug, 0, 'publish', $type, 0 ) !== $slug ) {
			WP_CLI::error( "$type $slug: the slug is already used by other content." );
		}
		$id = wp_insert_post( wp_slash( array( 'post_type' => $type, 'post_name' => $slug, 'post_title' => $title, 'post_content' => $content, 'post_status' => 'publish' ) ), true );
		if ( is_wp_error( $id ) ) {
			WP_CLI::error( "$type $slug: " . $id->get_error_message() );
		}
		if ( 'page' === $type ) {
			update_post_meta( $id, '_wp_page_template', isset( $extra['template'] ) ? $extra['template'] : 'page-blank.php' );
		}
	}
	update_post_meta( $id, '_th_seed_hash', md5( get_post_field( 'post_content', $id ) ) );
	return (int) $id;
}

/**
 * Gives a product a few demo reviews the first time it is seeded.
 */
function th_seed_reviews( $product_id, $index ) {
	if ( get_comments( array( 'post_id' => $product_id, 'count' => true, 'status' => 'all' ) ) ) {
		return;
	}
	$reviews = array(
		array( 'Marcus T.', 5, 'Arrived perfectly set up and sounds even better than I hoped. My sales engineer checked in a week later to make sure I was happy.' ),
		array( 'Priya S.', 5, 'Great build quality for the price. Shipping was fast and the packaging was bulletproof.' ),
		array( 'Dan R.', 4, 'Does everything I need on stage and in the studio. Took a little time to dial in, but support walked me through it.' ),
		array( 'Elena V.', 5, 'Second purchase from Tonehaus and the experience was just as good. Highly recommend.' ),
	);
	$count = 2 + $index % 3;
	for ( $i = 0; $i < $count; $i++ ) {
		$review = $reviews[ ( $index + $i ) % count( $reviews ) ];
		$id     = wp_insert_comment(
			array(
				'comment_post_ID'      => $product_id,
				'comment_author'       => $review[0],
				'comment_author_email' => sanitize_title( $review[0] ) . '@example.com',
				'comment_content'      => $review[2],
				'comment_type'         => 'review',
				'comment_approved'     => 1,
				'comment_date'         => gmdate( 'Y-m-d H:i:s', strtotime( '-' . ( 3 + $index + $i * 9 ) . ' days' ) ),
			)
		);
		if ( $id ) {
			update_comment_meta( $id, 'rating', $review[1] );
			update_comment_meta( $id, 'verified', 1 );
		}
	}
	WC_Comments::clear_transients( $product_id );
}

function th_seed_render( $text, $context ) {
	return preg_replace_callback(
		'/\{\{(img|src|url|block|ids|form):([^}]+)\}\}/',
		function ( $match ) use ( $context ) {
			list( , $kind, $value ) = $match;
			switch ( $kind ) {
				case 'img':
					return (string) th_seed_asset( $value );
				case 'src':
					return esc_url( (string) wp_get_attachment_url( th_seed_asset( $value ) ) );
				case 'url':
					// "Shop" links follow the page chosen under WooCommerce > Settings > Products. Built from its
					// path, not its permalink: that is the site root while the shop is still the front page.
					if ( '/shop/' === $value && function_exists( 'wc_get_page_id' ) && wc_get_page_id( 'shop' ) > 0 ) {
						$shop_uri = get_page_uri( wc_get_page_id( 'shop' ) );
						if ( $shop_uri ) {
							return esc_url( home_url( '/' . $shop_uri . '/' ) );
						}
					}
					// Policy links follow the page chosen under Settings > Privacy once it is published.
					if ( '/privacy-policy/' === $value && get_privacy_policy_url() ) {
						return esc_url( get_privacy_policy_url() );
					}
					return esc_url( home_url( $value ) );
				case 'block':
					return isset( $context['blocks'][ $value ] ) ? (string) $context['blocks'][ $value ] : '0';
				case 'form':
					return isset( $context['forms'][ $value ] ) ? (string) $context['forms'][ $value ] : '0';
				case 'ids':
					return isset( $context['ids'][ $value ] ) ? implode( ',', $context['ids'][ $value ] ) : '';
			}
			return '';
		},
		$text
	);
}

// ---------------------------------------------------------------- Store basics.
update_option( 'blogname', 'Tonehaus' );
update_option( 'blogdescription', 'Musical instruments, pro audio and more' );
update_option( 'woocommerce_currency', 'USD' );
update_option( 'woocommerce_default_country', 'US:CA' );
update_option( 'woocommerce_price_num_decimals', 2 );
// Fresh WooCommerce installs start in Coming Soon mode, which hides the demo catalog from shoppers.
update_option( 'woocommerce_coming_soon', 'no' );
// The homepage's Create Account button links to My Account, which needs the registration form.
update_option( 'woocommerce_enable_myaccount_registration', 'yes' );

// Flatsome stores part of its options (Advanced) outside theme mods; initialise them once.
if ( ! get_theme_mod( 'smof_init' ) ) {
	$th_advanced = get_template_directory() . '/inc/admin/advanced/index.php';
	if ( ! function_exists( 'of_save_options' ) && file_exists( $th_advanced ) ) {
		require_once $th_advanced;
	}
	if ( function_exists( 'of_options' ) && function_exists( 'of_save_options' ) && class_exists( 'Options_Machine' ) ) {
		of_options();
		$th_machine = new Options_Machine( $GLOBALS['of_options'] );
		of_get_options();
		of_save_options( $th_machine->Defaults );
		of_save_options( gmdate( 'r' ), 'smof_init' );
	} else {
		WP_CLI::warning( 'Flatsome Advanced options could not be initialised; re-run this script after the first wp-admin visit.' );
	}
}

// ---------------------------------------------------------------- Categories and brands.
$th_cats = array();
$th_order = 0;
foreach ( $th_catalog['categories'] as $th_slug => $th_cat ) {
	$th_cats[ $th_slug ] = th_seed_term( 'product_cat', $th_cat['name'], $th_slug );
	update_term_meta( $th_cats[ $th_slug ], 'thumbnail_id', th_seed_asset( $th_cat['image'] ) );
	update_term_meta( $th_cats[ $th_slug ], 'order', $th_order++ );
	foreach ( $th_cat['children'] as $th_child_slug => $th_child ) {
		$th_cats[ $th_child_slug ] = th_seed_term( 'product_cat', $th_child, $th_child_slug, array( 'parent' => $th_cats[ $th_slug ] ) );
	}
}
$th_has_brands = taxonomy_exists( 'product_brand' );
if ( ! $th_has_brands ) {
	WP_CLI::warning( 'WooCommerce Brands (product_brand) is not available; brand names will not show on product cards.' );
}

// ---------------------------------------------------------------- Products.
$th_ids = array( 'all' => array() );
$th_by_slug = array();
foreach ( $th_catalog['products'] as $th_index => $th_item ) {
	$th_sku     = 'TH-' . strtoupper( $th_item['slug'] );
	$th_id      = wc_get_product_id_by_sku( $th_sku );
	$th_product = $th_id ? wc_get_product( $th_id ) : new WC_Product_Simple();
	$th_cat_ids = array();
	foreach ( $th_item['cats'] as $th_cat_slug ) {
		$th_term = get_term( $th_cats[ $th_cat_slug ], 'product_cat' );
		$th_cat_ids[] = $th_cats[ $th_cat_slug ];
		if ( $th_term && $th_term->parent ) {
			$th_cat_ids[] = (int) $th_term->parent;
		}
	}
	$th_product->set_name( $th_item['name'] );
	$th_product->set_slug( $th_item['slug'] );
	$th_product->set_sku( $th_sku );
	$th_product->set_status( 'publish' );
	$th_product->set_catalog_visibility( 'visible' );
	$th_product->set_regular_price( (string) $th_item['regular'] );
	$th_product->set_sale_price( $th_item['sale'] ? (string) $th_item['sale'] : '' );
	$th_product->set_short_description( $th_item['short'] );
	$th_features = '';
	foreach ( isset( $th_item['specs'] ) ? $th_item['specs'] : array() as $th_label => $th_spec ) {
		$th_features .= '<li>' . esc_html( $th_label . ': ' . $th_spec ) . '</li>';
	}
	$th_product->set_description( '<p>' . esc_html( $th_item['short'] ) . '</p><p>Every ' . esc_html( $th_item['brand'] ) . ' we sell is unboxed, inspected and set up by the Tonehaus gear team before it ships, so it is ready to play the day it arrives. Not sure it fits your rig? Call your Sales Engineer and we will talk it through.</p><h3>' . esc_html( $th_item['name'] ) . ' Features:</h3><ul>' . $th_features . '<li>Free shipping and a free 2-year warranty</li><li>Inspected and tested by our gear experts before it ships</li><li>30-day hassle-free returns</li></ul>' );
	$th_product->set_category_ids( array_values( array_unique( $th_cat_ids ) ) );
	$th_product->set_image_id( th_seed_asset( $th_item['slug'] . '.webp' ) );
	$th_product->set_manage_stock( false );
	$th_product->set_stock_status( 'instock' );
	$th_product->set_menu_order( $th_index );
	$th_product->set_reviews_allowed( true );
	// Tech Specs come from visible custom attributes, so merchants edit them under Product data > Attributes.
	$th_specs = array();
	foreach ( isset( $th_item['specs'] ) ? $th_item['specs'] : array() as $th_label => $th_spec ) {
		$th_attr = new WC_Product_Attribute();
		$th_attr->set_name( $th_label );
		$th_attr->set_options( array( $th_spec ) );
		$th_attr->set_position( count( $th_specs ) );
		$th_attr->set_visible( true );
		$th_attr->set_variation( false );
		$th_specs[ sanitize_title( $th_label ) ] = $th_attr;
	}
	if ( $th_specs ) {
		$th_product->set_attributes( $th_specs );
	}
	$th_product->update_meta_data( '_th_badge', $th_item['badge'] );
	// The product page shows a "Limited-time Offer" card while both fields are filled in (Custom Fields panel).
	if ( array_intersect( $th_item['cats'], array( 'electric-guitars', 'acoustic-guitars', 'bass-guitars' ) ) && ! $th_product->meta_exists( '_th_offer_seeded' ) ) {
		$th_product->update_meta_data( '_th_offer_seeded', 1 );
		if ( ! $th_product->meta_exists( 'th_offer_title' ) && ! $th_product->meta_exists( 'th_offer_text' ) ) {
			$th_product->update_meta_data( 'th_offer_title', 'Free Tonehaus Gig Bag with this guitar' );
			$th_product->update_meta_data( 'th_offer_text', 'Order this guitar and we add a padded Tonehaus gig bag to your shipment at no extra cost.' );
		}
	}
	$th_product->update_meta_data( '_th_seed', 1 );
	$th_id = $th_product->save();
	if ( $th_has_brands ) {
		wp_set_object_terms( $th_id, array( th_seed_term( 'product_brand', $th_item['brand'] ) ), 'product_brand' );
	}
	th_seed_reviews( $th_id, $th_index );
	$th_ids['all'][]                 = $th_id;
	$th_by_slug[ $th_item['slug'] ] = $th_id;
}
// "Complete Your Order" on the product page pairs each item with two accessories (its cross-sells).
$th_accessories = array(
	'guitars'                => array( 'cable', 'overdrive' ),
	'bass'                   => array( 'cable', 'overdrive' ),
	'drums-percussion'       => array( 'drumsticks', 'drumhead' ),
	'live-sound-lighting'    => array( 'cable', 'led-par' ),
	'studio-recording'       => array( 'cable', 'interface-4' ),
	'microphones-wireless'   => array( 'cable', 'interface-4' ),
	'keyboards-synthesizers' => array( 'cable', 'interface-4' ),
);
foreach ( $th_catalog['products'] as $th_item ) {
	if ( in_array( $th_item['slug'], array( 'cable', 'drumsticks', 'drumhead' ), true ) ) {
		continue;
	}
	$th_root = 'studio-recording';
	foreach ( $th_item['cats'] as $th_cat_slug ) {
		$th_term = get_term( $th_cats[ $th_cat_slug ], 'product_cat' );
		$th_root = $th_term && $th_term->parent ? get_term( $th_term->parent, 'product_cat' )->slug : $th_cat_slug;
	}
	$th_acc = isset( $th_accessories[ $th_root ] ) ? $th_accessories[ $th_root ] : array( 'cable', 'bt-speaker' );
	$th_acc = array_diff( $th_acc, array( $th_item['slug'] ) );
	$th_product = wc_get_product( $th_by_slug[ $th_item['slug'] ] );
	if ( $th_product->get_cross_sell_ids() ) {
		continue;
	}
	$th_product->set_cross_sell_ids( array_values( array_intersect_key( $th_by_slug, array_flip( $th_acc ) ) ) );
	$th_product->save();
}
foreach ( $th_catalog['groups'] as $th_group => $th_slugs ) {
	$th_ids[ $th_group ] = array_map( function ( $slug ) use ( $th_by_slug ) { return $th_by_slug[ $slug ]; }, $th_slugs );
}

// ---------------------------------------------------------------- UX Blocks and pages.
$th_ux      = TH_SEED_DIR . 'ux-builder/';
$th_context = array( 'ids' => $th_ids, 'blocks' => array(), 'forms' => array() );

// Contact Form 7 forms, created once; later runs keep the merchant's edits.
$th_forms = array(
	'contact'       => array(
		'title' => 'Tonehaus Contact',
		'mail'  => array(
			'subject'            => '[_site_title] [topic]: [first-name] [last-name]',
			'body'               => "From: [first-name] [last-name] <[your-email]>\nPhone: [your-phone]\nTopic: [topic]\nOrder: [order-number]\n\n[your-message]\n\n-- \nSent from [_url]",
		),
	),
	'cart-question' => array(
		'title' => 'Tonehaus Cart Question',
		'mail'  => array(
			'subject'            => '[_site_title] Cart question from [your-email]',
			'body'               => "From: <[your-email]>\n\n[your-question]\n\n-- \nSent from [_url]",
		),
	),
);
if ( function_exists( 'wpcf7_save_contact_form' ) ) {
	foreach ( $th_forms as $th_slug => $th_spec ) {
		$th_form = get_posts( array( 'post_type' => 'wpcf7_contact_form', 'post_status' => array( 'publish', 'draft', 'pending', 'private', 'future' ), 'meta_key' => '_th_seed_form', 'meta_value' => $th_slug, 'posts_per_page' => 1, 'fields' => 'ids' ) );
		if ( ! $th_form ) {
			$th_new = wpcf7_save_contact_form(
				array(
					'title' => $th_spec['title'],
					'form'  => th_seed_render( (string) file_get_contents( $th_ux . 'forms/' . $th_slug . '.txt' ), $th_context ),
					'mail'  => $th_spec['mail'] + array(
						'sender'             => '[_site_title] <wordpress@[_site_domain]>',
						'recipient'          => '[_site_admin_email]',
						'additional_headers' => 'Reply-To: [your-email]',
						'attachments'        => '',
						'use_html'           => false,
						'exclude_blank'      => true,
					),
				)
			);
			if ( $th_new ) {
				update_post_meta( $th_new->id(), '_th_seed_form', $th_slug );
				$th_form = array( $th_new->id() );
			}
		}
		$th_context['forms'][ $th_slug ] = $th_form ? (int) $th_form[0] : 0;
	}
} else {
	WP_CLI::warning( 'Contact Form 7 is not active; the Contact Us page and cart have no forms.' );
}
foreach ( array( 'footer' => 'Footer', 'mega-shop' => 'Mega Menu: Shop By Category', 'cart-help' => 'Cart: FAQ and Help', 'pdp-experts' => 'Product: Sales Engineers' ) as $th_slug => $th_title ) {
	$th_context['blocks'][ $th_slug ] = th_seed_post( 'blocks', $th_slug, $th_title, th_seed_render( (string) file_get_contents( $th_ux . 'blocks/' . $th_slug . '.txt' ), $th_context ) );
}
$th_home = th_seed_post( 'page', 'home', 'Home', th_seed_render( (string) file_get_contents( $th_ux . 'home.txt' ), $th_context ) );
// A kept draft or private Home page may hold content the merchant has not released, so it is never published here.
if ( 'publish' === get_post_status( $th_home ) ) {
	update_option( 'show_on_front', 'page' );
	update_option( 'page_on_front', $th_home );
} else {
	WP_CLI::warning( 'The Home page is not published, so it was not set as the front page.' );
}

th_seed_post( 'page', 'contact', 'Contact Us', th_seed_render( (string) file_get_contents( $th_ux . 'pages/contact.txt' ), $th_context ) );
th_seed_post( 'page', 'help', 'Help Center', th_seed_render( (string) file_get_contents( $th_ux . 'pages/help.txt' ), $th_context ) );

$th_policies = array(
	'privacy-policy'   => 'Privacy Policy',
	'terms-of-service' => 'Terms of Use',
	'shipping'         => 'Shipping Policy',
	'returns'          => 'Returns & Refunds',
	'warranty'         => 'Warranty & Repairs',
	'financing'        => 'Financing',
	'accessibility'    => 'Accessibility',
);
foreach ( $th_policies as $th_slug => $th_title ) {
	$th_found = get_posts( array( 'post_type' => 'page', 'name' => $th_slug, 'post_status' => array( 'publish', 'draft', 'pending', 'private', 'future' ), 'posts_per_page' => 1 ) );
	// WordPress installs an unpublished Privacy Policy draft with its own suggested text; only that draft, never saved since, is replaced and published.
	$th_wp_draft = 'privacy-policy' === $th_slug && $th_found && 'draft' === $th_found[0]->post_status && ! get_post_meta( $th_found[0]->ID, '_th_seed_hash', true ) && $th_found[0]->post_modified_gmt === $th_found[0]->post_date_gmt && false !== strpos( $th_found[0]->post_content, 'Suggested text:' );
	$th_page     = th_seed_post( 'page', $th_slug, $th_title, th_seed_render( (string) file_get_contents( $th_ux . "pages/$th_slug.txt" ), $th_context ), array( 'force' => $th_wp_draft ) );
	if ( $th_wp_draft ) {
		wp_update_post( array( 'ID' => $th_page, 'post_status' => 'publish' ) );
	}
	if ( 'privacy-policy' === $th_slug && 'publish' === get_post_status( $th_page ) && 'publish' !== get_post_status( (int) get_option( 'wp_page_for_privacy_policy' ) ) ) {
		update_option( 'wp_page_for_privacy_policy', $th_page );
	}
}

// Flatsome lays out and hooks into the classic cart; the default Cart block bypasses both.
$th_cart_page = wc_get_page_id( 'cart' );
if ( $th_cart_page > 0 && has_block( 'woocommerce/cart', $th_cart_page ) ) {
	// Only the Cart block is swapped, wherever it is nested; anything else the merchant put on the page stays.
	$th_swap_cart = function ( $blocks ) use ( &$th_swap_cart ) {
		foreach ( $blocks as $i => $block ) {
			if ( 'woocommerce/cart' === $block['blockName'] ) {
				$blocks[ $i ] = array( 'blockName' => 'core/shortcode', 'attrs' => array(), 'innerBlocks' => array(), 'innerHTML' => '[woocommerce_cart]', 'innerContent' => array( '[woocommerce_cart]' ) );
			} elseif ( $block['innerBlocks'] ) {
				$blocks[ $i ]['innerBlocks'] = $th_swap_cart( $block['innerBlocks'] );
			}
		}
		return $blocks;
	};
	$th_cart_blocks = $th_swap_cart( parse_blocks( (string) get_post_field( 'post_content', $th_cart_page ) ) );
	// wp_update_post() unslashes its input, so escaped block attributes need slashing first.
	wp_update_post( wp_slash( array( 'ID' => $th_cart_page, 'post_content' => serialize_blocks( $th_cart_blocks ) ) ) );
}

// ---------------------------------------------------------------- Menus.
$th_menu    = wp_get_nav_menu_object( 'Tonehaus Main' );
$th_menu_id = $th_menu ? (int) $th_menu->term_id : (int) wp_create_nav_menu( 'Tonehaus Main' );
if ( ! wp_get_nav_menu_items( $th_menu_id ) ) {
	$th_links = array(
		array( 'Shop By Category', home_url( '/shop/' ), 'mega-shop', 'th-nav-shop' ),
		array( 'What\'s New', home_url( '/shop/?orderby=date' ), '', '' ),
		array( 'Deals', home_url( '/shop/' ), '', 'th-nav-deals' ),
		array( 'Guitars', get_term_link( $th_cats['guitars'], 'product_cat' ), '', '' ),
		array( 'Recording', get_term_link( $th_cats['studio-recording'], 'product_cat' ), '', '' ),
		array( 'Keys', get_term_link( $th_cats['keyboards-synthesizers'], 'product_cat' ), '', '' ),
		array( 'Drums', get_term_link( $th_cats['drums-percussion'], 'product_cat' ), '', '' ),
		array( 'Live Sound', get_term_link( $th_cats['live-sound-lighting'], 'product_cat' ), '', '' ),
		array( 'Home Audio', get_term_link( $th_cats['home-audio'], 'product_cat' ), '', '' ),
		array( 'Tonehaus Card', home_url( '/financing/' ), '', '' ),
	);
	foreach ( $th_links as $th_position => $th_link ) {
		$th_item_id = wp_update_nav_menu_item( $th_menu_id, 0, array( 'menu-item-title' => $th_link[0], 'menu-item-url' => $th_link[1], 'menu-item-status' => 'publish', 'menu-item-type' => 'custom', 'menu-item-position' => $th_position + 1, 'menu-item-classes' => $th_link[3] ) );
		if ( $th_link[2] && ! is_wp_error( $th_item_id ) ) {
			update_post_meta( $th_item_id, '_menu_item_block', $th_context['blocks'][ $th_link[2] ] );
			update_post_meta( $th_item_id, '_menu_item_design', 'container-width' );
		}
	}
}
$th_mobile    = wp_get_nav_menu_object( 'Tonehaus Mobile' );
$th_mobile_id = $th_mobile ? (int) $th_mobile->term_id : (int) wp_create_nav_menu( 'Tonehaus Mobile' );
if ( ! wp_get_nav_menu_items( $th_mobile_id ) ) {
	$th_position = 0;
	wp_update_nav_menu_item( $th_mobile_id, 0, array( 'menu-item-title' => 'Deals', 'menu-item-url' => home_url( '/shop/' ), 'menu-item-status' => 'publish', 'menu-item-type' => 'custom', 'menu-item-position' => ++$th_position, 'menu-item-classes' => 'th-nav-deals' ) );
	foreach ( $th_catalog['categories'] as $th_slug => $th_cat ) {
		wp_update_nav_menu_item( $th_mobile_id, 0, array( 'menu-item-title' => $th_cat['name'], 'menu-item-object' => 'product_cat', 'menu-item-object-id' => $th_cats[ $th_slug ], 'menu-item-type' => 'taxonomy', 'menu-item-status' => 'publish', 'menu-item-position' => ++$th_position ) );
	}
}
$th_locations                   = get_theme_mod( 'nav_menu_locations', array() );
$th_locations['primary']        = $th_menu_id;
$th_locations['primary_mobile'] = $th_mobile_id;
set_theme_mod( 'nav_menu_locations', $th_locations );

// ---------------------------------------------------------------- Flatsome Theme Options.
$th_topbar_left  = '<ul class="th-topbar__links"><li><a href="' . esc_url( home_url( '/financing/' ) ) . '">Tonehaus Card</a></li><li><a href="' . esc_url( home_url( '/shop/' ) ) . '">Gear Exchange</a></li><li><a href="' . esc_url( home_url( '/blog/' ) ) . '">Articles &amp; Videos</a></li><li><a href="' . esc_url( home_url( '/new-gear-day/' ) ) . '">#NewGearDay</a></li></ul>';
$th_topbar_right = '<ul class="th-topbar__links"><li><span class="th-topbar__ship">Free Shipping &amp; Free 2-year Warranty</span></li><li><a href="' . esc_url( home_url( '/help/' ) ) . '">Help Center</a></li><li><a href="' . esc_url( home_url( '/my-account/orders/' ) ) . '">Order Status</a></li></ul>';
$th_mods = array(
	'site_logo'                    => '',
	'color_primary'                => '#1cfeba',
	'color_secondary'              => '#d62932',
	'color_success'                => '#0b9e6f',
	'color_alert'                  => '#d62932',
	'color_texts'                  => '#1d1e21',
	'type_headings_color'          => '#1d1e21',
	'color_links'                  => '#1d1e21',
	'color_links_hover'            => '#0a7c5b',
	'body_bg'                      => '#ffffff',
	'body_layout'                  => 'full-width',
	'site_width'                   => '1440',
	'type_texts'                   => array( 'font-family' => 'Red Hat Text', 'variant' => 'regular' ),
	'type_headings'                => array( 'font-family' => 'Lora', 'variant' => '700' ),
	'type_nav'                     => array( 'font-family' => 'Red Hat Text', 'variant' => '600' ),
	'type_alt'                     => array( 'font-family' => 'Red Hat Display', 'variant' => '700' ),
	'type_size'                    => 100,
	'type_size_mobile'             => 100,
	'text_transform_headings'      => 'none',
	'text_transform_buttons'       => 'none',
	'text_transform_navigation'    => 'none',
	'text_transform_section_titles' => 'none',
	'text_transform_widget_titles' => 'none',
	'topbar_show'                  => 1,
	'topbar_bg'                    => '#000000',
	'topbar_color'                 => 'dark',
	'header_top_height'            => '32',
	'topbar_elements_left'         => array( 'html' ),
	'topbar_elements_center'       => array(),
	'topbar_elements_right'        => array( 'html-2' ),
	'topbar_left'                  => $th_topbar_left,
	'topbar_right'                 => $th_topbar_right,
	'top_right_text'               => '[th_header_contact]',
	'logo_position'                => 'left',
	'logo_position_mobile'         => 'center',
	'logo_width'                   => 200,
	'header_height'                => '86',
	'header_height_mobile'         => '60',
	'header_bg'                    => '#0b0b0d',
	'header_color'                 => 'dark',
	'header_elements_left'         => array( 'search-form' ),
	'header_elements_right'        => array( 'html-3', 'account', 'cart' ),
	'header_search_form_style'     => 'flat',
	'search_placeholder'           => 'Search for gear, brands and more',
	'search_icon_style'            => '',
	'header_bottom_height'         => '46',
	'header_bg_bottom'             => '#1d1e21',
	'nav_position_color'           => 'dark',
	'header_elements_bottom_left'  => array( 'nav' ),
	'header_elements_bottom_center' => array(),
	'header_elements_bottom_right' => array(),
	'nav_position'                 => 'bottom',
	'nav_position_bg'              => '#1d1e21',
	'nav_height_bottom'            => '46',
	'nav_size_bottom'              => 'medium',
	'nav_spacing_bottom'           => 'large',
	'nav_uppercase_bottom'         => 0,
	'nav_style_bottom'             => '',
	'header_mobile_elements_left'  => array( 'menu-icon' ),
	'header_mobile_elements_right' => array( 'account', 'cart' ),
	'header_mobile_elements_top'   => array(),
	'header_sticky'                => 1,
	'header_sticky_show'           => 'always',
	'sticky_hide_on_scroll'        => 0,
	'dropdown_style'               => 'simple',
	'dropdown_border_enabled'      => 0,
	'header_account_title'         => 1,
	'account_icon_style'           => 'plain',
	'header_account_username'      => 0,
	'account_login_style'          => 'lightbox',
	'header_cart_style'            => 'off-canvas',
	'header_cart_total'            => 0,
	'header_cart_title'            => 1,
	'cart_icon_style'              => 'plain',
	'cart_icon'                    => 'cart',
	'header_cart_sticky_footer'    => 1,
	'mobile_overlay'               => 'left',
	'mobile_overlay_bg'            => '#0b0b0d',
	'mobile_overlay_color'         => 'dark',
	'mobile_sidebar_search'        => 1,
	'footer_block'                 => $th_context['blocks']['footer'],
	'footer_1'                     => 0,
	'footer_2'                     => 0,
	'footer_left_text'             => '',
	'footer_right_text'            => '',
	'back_to_top'                  => 0,
	'sale_bubble'                  => 1,
	'sale_bubble_percentage'       => 0,
	'bubble_style'                 => 'square',
	'grid_style'                   => 'grid1',
	'category_grid_style'          => 'grid',
	'equalize_product_box'         => 0,
	'product_box_category'         => 0,
	'product_box_rating'           => 0,
	'add_to_cart_icon'             => 'disabled',
	'product_hover'                => 'none',
	'disable_quick_view'           => 1,
	'category_sidebar'             => 'left-sidebar',
	'category_row_count'           => 4,
	'category_row_count_tablet'    => 3,
	'category_row_count_mobile'    => 2,
	'products_pr_page'             => 24,
	'flatsome_lightbox'            => 1,
	'lazy_load_images'             => 0,
	'product_layout'               => 'no-sidebar',
	'product_image_width'          => 7,
	'product_sticky_cart'          => 1,
	'cart_auto_refresh'            => 1,
	'cart_steps_numbers'           => 1,
	'product_info_meta'            => 0,
	'product_info_share'           => 0,
	'related_products'             => 'slider',
	'related_products_pr_row'      => 5,
);
// The product page's "Talk to an expert" card.
update_option( 'th_expert_image', th_seed_asset( 'engineer.webp' ) );
foreach ( $th_mods as $th_key => $th_value ) {
	set_theme_mod( $th_key, $th_value );
}

// ---------------------------------------------------------------- Shipping and demo payment.
$th_zone = null;
foreach ( WC_Shipping_Zones::get_zones() as $th_existing_zone ) {
	if ( 'Tonehaus Demo (US)' === $th_existing_zone['zone_name'] ) {
		$th_zone = new WC_Shipping_Zone( $th_existing_zone['id'] );
	}
}
if ( ! $th_zone ) {
	$th_zone = new WC_Shipping_Zone();
	$th_zone->set_zone_name( 'Tonehaus Demo (US)' );
	$th_zone->add_location( 'US', 'country' );
	$th_zone->save();
	$th_free = $th_zone->add_shipping_method( 'free_shipping' );
	update_option( 'woocommerce_free_shipping_' . $th_free . '_settings', array( 'title' => 'Free Shipping', 'requires' => '' ) );
}
WC_Cache_Helper::get_transient_version( 'shipping', true );
$th_cod = get_option( 'woocommerce_cod_settings', array() );
update_option( 'woocommerce_cod_settings', array_merge( is_array( $th_cod ) ? $th_cod : array(), array( 'enabled' => 'yes', 'title' => 'Cash on delivery (demo)' ) ) );

flush_rewrite_rules();
// Shop sidebar: add the "Refine Your Search" filters only when the merchant has not set up the sidebar.
$th_sidebars = wp_get_sidebars_widgets();
if ( empty( $th_sidebars['shop-sidebar'] ) ) {
	$th_widgets                = (array) get_option( 'widget_th_refine', array() );
	$th_widget_id              = max( array_merge( array( 1 ), array_filter( array_keys( $th_widgets ), 'is_int' ) ) ) + 1;
	$th_widgets[ $th_widget_id ] = array();
	$th_widgets['_multiwidget']  = 1;
	update_option( 'widget_th_refine', $th_widgets );
	$th_sidebars['shop-sidebar'] = array( 'th_refine-' . $th_widget_id );
	wp_set_sidebars_widgets( $th_sidebars );
}

WP_CLI::success( sprintf( 'Tonehaus demo seeded: %d products, %d UX Blocks.', count( $th_ids['all'] ), count( $th_context['blocks'] ) ) );
