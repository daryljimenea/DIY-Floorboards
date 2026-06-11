<?php
defined( 'ABSPATH' ) || exit;

add_action( 'woocommerce_after_add_to_cart_quantity', 'diy_area_calculator_html', 10 );

function diy_area_calculator_html() {
	global $product;

	$waste           = get_option( 'waste_per_value', 10 );
	$apply_default   = get_option( 'waste_bydefault', 'yes' );
	$label           = get_option( 'area_filed_label', 'Enter Total Area Needed' );
	$checked         = ( 'yes' === $apply_default ) ? 'checked' : '';
	$per_pack_box    = $product->get_attribute( 'pa_m-per-pack-box' );
	?>

	<input type="hidden" class="per-pack-box"  value="<?php echo esc_attr( $per_pack_box ); ?>">
	<input type="hidden" class="no-of-boxes"   name="boxes_of_product" value="">
	<input type="hidden" id="covered-area"     class="covered-area"    name="covered_area" value="">

	<label class="quantity-label"><?php echo esc_html( $label ); ?></label>
	<div class="total-area">
		<input type="button" value="-" class="area-minus" id="area-minus">
		<input type="number" id="area" class="area" min="0.01" step="any" name="area" value="1">
		<span class="unit">M<sup>2</sup></span>
		<input type="button" value="+" class="area-plus" id="area-plus">
	</div>

	<?php if ( ! empty( $waste ) ) : ?>
		<div class="wastage-checkbox">
			<input type="checkbox"
				name="waste_tile_percent"
				class="waste_tile_percent"
				value="<?php echo esc_attr( $waste ); ?>"
				<?php echo esc_attr( $checked ); ?>>
			<span class="waste">Add <?php echo esc_html( $waste ); ?>% for wastage to protect during installation.</span>
		</div>
	<?php endif; ?>

	<div class="boxes-detail">
		<span class="boxes-of-product">1</span> boxes of this product will cover
		<span class="cover-area">1 m<sup>2</sup></span>
		<span class="wastage-message"></span><br>
		<strong>Note:</strong> <span class="boxes-of-product">1</span> boxes =
		<strong><span class="notes-area"></span></strong>
	</div>
	<?php
}

add_action( 'wp_enqueue_scripts', 'diy_area_calculator_enqueue' );

function diy_area_calculator_enqueue() {
	if ( ! is_product() ) return;

	wp_enqueue_script(
		'diy-area-calculator',
		get_stylesheet_directory_uri() . '/js/area-calculator.js',
		[ 'jquery' ],
		'1.0.0',
		true
	);
}

add_filter( 'woocommerce_add_cart_item_data', 'diy_area_add_cart_item_data', 10, 2 );

function diy_area_add_cart_item_data( $cart_item_data, $product_id ) {
	foreach ( [ 'area', 'waste_tile_percent', 'covered_area' ] as $field ) {
		if ( isset( $_POST[ $field ] ) && $_POST[ $field ] !== '' ) {
			$cart_item_data[ $field ] = sanitize_text_field( wp_unslash( $_POST[ $field ] ) );
		}
	}
	return $cart_item_data;
}

add_filter( 'woocommerce_get_cart_item_from_session', 'diy_area_get_cart_item_from_session', 10, 2 );

function diy_area_get_cart_item_from_session( $cart_item, $values ) {
	foreach ( [ 'area', 'waste_tile_percent', 'covered_area' ] as $field ) {
		if ( isset( $values[ $field ] ) ) {
			$cart_item[ $field ] = $values[ $field ];
		}
	}
	return $cart_item;
}

add_action( 'woocommerce_checkout_create_order_line_item', 'diy_area_save_order_item_meta', 10, 4 );

function diy_area_save_order_item_meta( $item, $cart_item_key, $values, $order ) {
	foreach ( [ 'area', 'waste_tile_percent', 'covered_area' ] as $field ) {
		if ( ! empty( $values[ $field ] ) ) {
			$item->add_meta_data( $field, $values[ $field ], true );
		}
	}
}

add_action( 'woocommerce_after_order_itemmeta', 'diy_area_admin_order_item_meta', 10, 3 );

function diy_area_admin_order_item_meta( $item_id, $item, $product ) {
	$area         = wc_get_order_item_meta( $item_id, 'area', true );
	$covered_area = wc_get_order_item_meta( $item_id, 'covered_area', true );
	$boxes        = $item->get_quantity();
	$waste        = wc_get_order_item_meta( $item_id, 'waste_tile_percent', true );

	if ( ! $area || ! $covered_area ) return;

	echo '<div style="margin-top:8px;padding:8px;background:#f8f8f8;border-left:3px solid #21759b;">';
	echo '<strong>' . esc_html( $boxes ) . ' boxes</strong> will cover <strong>' . esc_html( $area ) . 'm²</strong>';
	if ( $waste ) {
		echo ' including <strong>' . esc_html( $waste ) . '%</strong> wastage.';
	} else {
		echo '.';
	}
	echo '<br><strong>Note:</strong> ' . esc_html( $boxes ) . ' boxes = <strong>' . esc_html( $covered_area ) . 'm²</strong>';
	echo '</div>';
}
