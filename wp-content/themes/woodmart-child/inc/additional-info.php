<?php
defined( 'ABSPATH' ) || exit;

add_action( 'woocommerce_product_additional_information', function() {
	remove_action( 'woocommerce_product_additional_information', 'wc_display_product_attributes', 10 );
}, 5 );

add_action( 'woocommerce_product_additional_information', 'diy_acf_additional_information', 10 );

function diy_acf_additional_information( $product ) {
	$post_id = $product->get_id();

	$fields = acf_get_fields( 'group_product_attributes' );
	if ( empty( $fields ) ) return;

	$rows = [];

	foreach ( $fields as $field ) {
		$value = get_field( $field['key'], $post_id );
		if ( $value === '' || $value === null || $value === false ) continue;

		$taxonomy = 'pa_' . $field['name'];
		$tax_obj  = get_taxonomy( $taxonomy );
		$label    = $tax_obj
			? $tax_obj->labels->singular_name
			: ucwords( str_replace( '-', ' ', $field['name'] ) );

		$rows[] = [
			'label' => $label,
			'value' => $value,
		];
	}

	if ( empty( $rows ) ) return;

	echo '<table class="woocommerce-product-attributes shop_attributes">';
	foreach ( $rows as $row ) {
		echo '<tr class="woocommerce-product-attributes-item woocommerce-product-attributes-item--attribute">';
		echo '<th class="woocommerce-product-attributes-item__label">' . esc_html( $row['label'] ) . '</th>';
		echo '<td class="woocommerce-product-attributes-item__value"><p>' . esc_html( $row['value'] ) . '</p></td>';
		echo '</tr>';
	}
	echo '</table>';
}
