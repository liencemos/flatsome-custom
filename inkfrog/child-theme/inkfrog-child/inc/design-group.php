<?php
/**
 * Inkfrog Design Group: links separate Printful-synced WooCommerce products
 * (same artwork across different blanks/genders) into a Threadless-style
 * GENDER + FIT switcher on the PDP while keeping 100% native Printful fulfillment.
 *
 * @package inkfrog
 */

defined( 'ABSPATH' ) || exit;

/**
 * Allowed Gender choices.
 */
function if_dg_gender_options() {
	return array(
		''       => __( '— None —', 'inkfrog' ),
		'men'    => __( 'Men', 'inkfrog' ),
		'women'  => __( 'Women', 'inkfrog' ),
		'unisex' => __( 'Unisex', 'inkfrog' ),
		'youth'  => __( 'Youth', 'inkfrog' ),
	);
}

/**
 * Common Fit / Garment Style presets for Printful blanks.
 */
function if_dg_fit_presets() {
	return array(
		'Classic Tee',
		'Extra Soft Tee',
		'Premium Heavy Tee',
		'Long Sleeve',
		'Crewneck',
		'Hoodie',
		'Tank Top',
		'Relaxed Fit',
		'Fitted',
	);
}

/**
 * Fetch all distinct Design Group slugs currently in use (for wp-admin datalist).
 */
function if_dg_existing_groups() {
	global $wpdb;
	$rows = $wpdb->get_col(
		"SELECT DISTINCT meta_value FROM {$wpdb->postmeta} WHERE meta_key = '_if_design_group' AND meta_value != '' ORDER BY meta_value ASC"
	);
	return is_array( $rows ) ? $rows : array();
}

/**
 * Fetch all published products belonging to the same Design Group.
 */
function if_dg_get_group_products( $group_slug ) {
	static $cache = array();
	$group_slug   = sanitize_title( (string) $group_slug );
	if ( '' === $group_slug ) {
		return array();
	}
	if ( isset( $cache[ $group_slug ] ) ) {
		return $cache[ $group_slug ];
	}

	$ids = get_posts(
		array(
			'post_type'      => 'product',
			'post_status'    => 'publish',
			'posts_per_page' => 30,
			'fields'         => 'ids',
			'meta_query'     => array(
				array(
					'key'   => '_if_design_group',
					'value' => $group_slug,
				),
			),
		)
	);

	$items = array();
	foreach ( $ids as $pid ) {
		$prod = wc_get_product( $pid );
		if ( ! $prod ) {
			continue;
		}
		$gender = sanitize_key( (string) get_post_meta( $pid, '_if_gender', true ) );
		$fit    = trim( (string) get_post_meta( $pid, '_if_fit', true ) );
		if ( '' === $fit ) {
			$fit = $prod->get_name();
		}
		$order = (int) get_post_meta( $pid, '_if_fit_order', true );
		$price = $prod->is_type( 'variable' )
			? (float) $prod->get_variation_price( 'min', true )
			: (float) wc_get_price_to_display( $prod );

		$items[] = array(
			'id'     => (int) $pid,
			'gender' => $gender ? $gender : 'unisex',
			'fit'    => $fit,
			'order'  => $order,
			'price'  => $price,
			'url'    => get_permalink( $pid ),
		);
	}

	$gender_rank = array( 'men' => 1, 'women' => 2, 'unisex' => 3, 'youth' => 4 );
	usort(
		$items,
		function ( $a, $b ) use ( $gender_rank ) {
			$ga = isset( $gender_rank[ $a['gender'] ] ) ? $gender_rank[ $a['gender'] ] : 9;
			$gb = isset( $gender_rank[ $b['gender'] ] ) ? $gender_rank[ $b['gender'] ] : 9;
			if ( $ga !== $gb ) {
				return $ga - $gb;
			}
			if ( $a['order'] !== $b['order'] ) {
				return $a['order'] - $b['order'];
			}
			if ( $a['price'] !== $b['price'] ) {
				return $a['price'] <=> $b['price'];
			}
			return strcmp( $a['fit'], $b['fit'] );
		}
	);

	$cache[ $group_slug ] = $items;
	return $items;
}

/**
 * Product edit screen metabox for Printful Design Group (Gender + Fit).
 */
add_action(
	'add_meta_boxes',
	function () {
		add_meta_box(
			'if_design_group_box',
			__( 'Design Group (Printful Gender & Fit)', 'inkfrog' ),
			'if_dg_render_metabox',
			'product',
			'side',
			'high'
		);
	}
);

function if_dg_render_metabox( $post ) {
	wp_nonce_field( 'if_dg_save_meta', 'if_dg_nonce' );
	$group   = (string) get_post_meta( $post->ID, '_if_design_group', true );
	$gender  = (string) get_post_meta( $post->ID, '_if_gender', true );
	$fit     = (string) get_post_meta( $post->ID, '_if_fit', true );
	$order   = (string) get_post_meta( $post->ID, '_if_fit_order', true );
	$hide    = (string) get_post_meta( $post->ID, '_if_hide_from_shop', true );
	$groups  = if_dg_existing_groups();
	$genders = if_dg_gender_options();
	?>
	<p>
		<label for="if_design_group"><strong><?php esc_html_e( 'Design Group Slug', 'inkfrog' ); ?></strong></label><br>
		<input type="text" id="if_design_group" name="if_design_group" value="<?php echo esc_attr( $group ); ?>" list="if_dg_groups_list" placeholder="e.g. snow-day-club" style="width:100%;margin-top:4px;">
		<datalist id="if_dg_groups_list">
			<?php foreach ( $groups as $g ) : ?>
				<option value="<?php echo esc_attr( $g ); ?>"></option>
			<?php endforeach; ?>
		</datalist>
		<span class="description"><?php esc_html_e( 'Products with the same slug are linked by Gender & Fit buttons on the PDP.', 'inkfrog' ); ?></span>
	</p>
	<p>
		<label for="if_gender"><strong><?php esc_html_e( 'Gender', 'inkfrog' ); ?></strong></label><br>
		<select id="if_gender" name="if_gender" style="width:100%;margin-top:4px;">
			<?php foreach ( $genders as $k => $label ) : ?>
				<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $gender, $k ); ?>><?php echo esc_html( $label ); ?></option>
			<?php endforeach; ?>
		</select>
	</p>
	<p>
		<label for="if_fit"><strong><?php esc_html_e( 'Fit / Garment Style', 'inkfrog' ); ?></strong></label><br>
		<input type="text" id="if_fit" name="if_fit" value="<?php echo esc_attr( $fit ); ?>" list="if_dg_fits_list" placeholder="e.g. Classic Tee, Hoodie" style="width:100%;margin-top:4px;">
		<datalist id="if_dg_fits_list">
			<?php foreach ( if_dg_fit_presets() as $preset ) : ?>
				<option value="<?php echo esc_attr( $preset ); ?>"></option>
			<?php endforeach; ?>
		</datalist>
	</p>
	<p>
		<label for="if_fit_order"><strong><?php esc_html_e( 'Fit Sort Order', 'inkfrog' ); ?></strong></label><br>
		<input type="number" id="if_fit_order" name="if_fit_order" value="<?php echo esc_attr( $order ); ?>" placeholder="0" style="width:90px;margin-top:4px;">
	</p>
	<p style="margin-bottom:0;">
		<label>
			<input type="checkbox" name="if_hide_from_shop" value="1" <?php checked( $hide, '1' ); ?>>
			<?php esc_html_e( 'Hide secondary blank from Shop / Category grids', 'inkfrog' ); ?>
		</label>
	</p>
	<?php
}

add_action(
	'save_post_product',
	function ( $post_id ) {
		if ( ! isset( $_POST['if_dg_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['if_dg_nonce'] ) ), 'if_dg_save_meta' ) ) {
			return;
		}
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$group  = isset( $_POST['if_design_group'] ) ? sanitize_title( wp_unslash( $_POST['if_design_group'] ) ) : '';
		$gender = isset( $_POST['if_gender'] ) ? sanitize_key( wp_unslash( $_POST['if_gender'] ) ) : '';
		$fit    = isset( $_POST['if_fit'] ) ? sanitize_text_field( wp_unslash( $_POST['if_fit'] ) ) : '';
		$order  = isset( $_POST['if_fit_order'] ) && '' !== $_POST['if_fit_order'] ? (int) $_POST['if_fit_order'] : '';
		$hide   = ! empty( $_POST['if_hide_from_shop'] ) ? '1' : '';

		foreach (
			array(
				'_if_design_group'   => $group,
				'_if_gender'         => $gender,
				'_if_fit'            => $fit,
				'_if_fit_order'      => $order,
				'_if_hide_from_shop' => $hide,
			) as $key => $val
		) {
			if ( '' === $val ) {
				delete_post_meta( $post_id, $key );
			} else {
				update_post_meta( $post_id, $key, $val );
			}
		}
	}
);

/**
 * Show Design Group / Gender / Fit column in wp-admin Products list.
 */
add_filter(
	'manage_edit-product_columns',
	function ( $cols ) {
		$cols['if_design_group'] = __( 'Design Group', 'inkfrog' );
		return $cols;
	}
);

add_action(
	'manage_product_posts_custom_column',
	function ( $col, $post_id ) {
		if ( 'if_design_group' !== $col ) {
			return;
		}
		$group  = get_post_meta( $post_id, '_if_design_group', true );
		$gender = get_post_meta( $post_id, '_if_gender', true );
		$fit    = get_post_meta( $post_id, '_if_fit', true );
		$hide   = get_post_meta( $post_id, '_if_hide_from_shop', true );
		if ( ! $group ) {
			echo '&mdash;';
			return;
		}
		$genders = if_dg_gender_options();
		$g_label = isset( $genders[ $gender ] ) ? $genders[ $gender ] : ucfirst( $gender );
		echo '<strong>' . esc_html( $group ) . '</strong><br>';
		echo '<span style="color:#666;font-size:12px;">' . esc_html( trim( $g_label . ( $fit ? ' · ' . $fit : '' ) ) ) . '</span>';
		if ( '1' === $hide ) {
			echo '<br><span style="color:#999;font-size:11px;">(hidden in Shop)</span>';
		}
	},
	10,
	2
);

/**
 * Hide secondary Printful blanks from Shop / Category / Search grids when flagged.
 */
add_filter(
	'woocommerce_product_query_meta_query',
	function ( $meta_query ) {
		if ( is_admin() ) {
			return $meta_query;
		}
		$meta_query[] = array(
			'relation' => 'OR',
			array(
				'key'     => '_if_hide_from_shop',
				'compare' => 'NOT EXISTS',
			),
			array(
				'key'     => '_if_hide_from_shop',
				'value'   => '1',
				'compare' => '!=',
			),
		);
		return $meta_query;
	}
);

/**
 * Render Threadless-style GENDER + FIT switcher on Single Product Page.
 */
function if_dg_render_switcher() {
	global $product;
	if ( ! $product || ! $product instanceof WC_Product ) {
		return;
	}
	$pid   = $product->get_id();
	$group = (string) get_post_meta( $pid, '_if_design_group', true );
	if ( '' === $group ) {
		return;
	}
	$items = if_dg_get_group_products( $group );
	if ( count( $items ) < 2 ) {
		return;
	}

	$cur_gender = sanitize_key( (string) get_post_meta( $pid, '_if_gender', true ) );
	if ( ! $cur_gender ) {
		$cur_gender = 'unisex';
	}
	$cur_fit = trim( (string) get_post_meta( $pid, '_if_fit', true ) );

	$by_gender = array();
	foreach ( $items as $item ) {
		$by_gender[ $item['gender'] ][] = $item;
	}

	$gender_labels = if_dg_gender_options();
	$cur_g_label   = isset( $gender_labels[ $cur_gender ] ) ? $gender_labels[ $cur_gender ] : ucfirst( $cur_gender );
	$fits_for_cur  = isset( $by_gender[ $cur_gender ] ) ? $by_gender[ $cur_gender ] : $items;
	$plain_price   = function ( $amount ) {
		return html_entity_decode( wp_strip_all_tags( wc_price( $amount ) ), ENT_QUOTES, 'UTF-8' );
	};
	?>
	<div class="if-dg" data-if-design-group="<?php echo esc_attr( $group ); ?>">
		<?php if ( count( $by_gender ) > 1 ) : ?>
			<div class="if-dg__group">
				<div class="if-dg__label">
					<?php esc_html_e( 'GENDER', 'inkfrog' ); ?><span class="if-selected">: <?php echo esc_html( $cur_g_label ); ?></span>
				</div>
				<div class="if-dg__row if-dg__row--gender">
					<?php foreach ( $by_gender as $g_slug => $g_items ) : ?>
						<?php
						$target = $g_items[0];
						foreach ( $g_items as $cand ) {
							if ( $cur_fit && 0 === strcasecmp( $cand['fit'], $cur_fit ) ) {
								$target = $cand;
								break;
							}
						}
						$active = ( $g_slug === $cur_gender );
						$label  = isset( $gender_labels[ $g_slug ] ) ? $gender_labels[ $g_slug ] : ucfirst( $g_slug );
						?>
						<a class="if-dg__btn if-dg__btn--gender<?php echo $active ? ' is-selected' : ''; ?>"
							href="<?php echo esc_url( $target['url'] ); ?>"
							data-if-dg-link
							aria-current="<?php echo $active ? 'page' : 'false'; ?>">
							<?php echo esc_html( $label ); ?>
						</a>
					<?php endforeach; ?>
				</div>
			</div>
		<?php endif; ?>

		<?php if ( count( $fits_for_cur ) > 1 || count( $by_gender ) === 1 ) : ?>
			<div class="if-dg__group">
				<div class="if-dg__label">
					<?php esc_html_e( 'FIT', 'inkfrog' ); ?><span class="if-selected">: <?php echo esc_html( $cur_fit ? $cur_fit : $product->get_name() ); ?></span>
				</div>
				<div class="if-dg__row if-dg__row--fit">
					<?php foreach ( $fits_for_cur as $f_item ) : ?>
						<?php $active = ( (int) $f_item['id'] === (int) $pid ); ?>
						<a class="if-dg__btn if-dg__btn--fit<?php echo $active ? ' is-selected' : ''; ?>"
							href="<?php echo esc_url( $f_item['url'] ); ?>"
							data-if-dg-link
							aria-current="<?php echo $active ? 'page' : 'false'; ?>">
							<span class="if-swatch__text"><?php echo esc_html( $f_item['fit'] ); ?></span>
							<?php if ( $f_item['price'] > 0 ) : ?>
								<span class="if-fit-price"><?php echo esc_html( $plain_price( $f_item['price'] ) ); ?></span>
							<?php endif; ?>
						</a>
					<?php endforeach; ?>
				</div>
			</div>
		<?php endif; ?>
	</div>
	<?php
}
add_action( 'woocommerce_single_product_summary', 'if_dg_render_switcher', 25 );
