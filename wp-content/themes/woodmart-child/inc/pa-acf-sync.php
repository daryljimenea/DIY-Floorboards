<?php
defined( 'ABSPATH' ) || exit;

add_filter( 'acf/load_value', 'diy_acf_pa_load_value', 10, 3 );

function diy_acf_pa_load_value( $value, $post_id, $field ) {
    if ( ! is_admin() ) return $value;
    if ( ! is_numeric( $post_id ) || $post_id <= 0 ) return $value;
    if ( empty( $field['key'] ) || strpos( $field['key'], 'field_attr_' ) !== 0 ) return $value;
    if ( get_post_type( $post_id ) !== 'product' ) return $value;

    $taxonomy = 'pa_' . $field['name'];
    if ( ! taxonomy_exists( $taxonomy ) ) return $value;

    $terms    = wp_get_object_terms( $post_id, $taxonomy, [ 'fields' => 'names', 'number' => 1 ] );
    $wc_value = ( ! is_wp_error( $terms ) && ! empty( $terms ) ) ? $terms[0] : '';

    if ( isset( $_SERVER['REQUEST_METHOD'] ) && $_SERVER['REQUEST_METHOD'] === 'GET' ) {
        set_transient(
            diy_pa_transient_key( $post_id, $field['name'] ),
            $wc_value,
            HOUR_IN_SECONDS
        );
    }

    return $wc_value;
}

add_action( 'acf/save_post', 'diy_acf_pa_save', 20 );

function diy_acf_pa_save( $post_id ) {
    if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) return;
    if ( get_post_type( $post_id ) !== 'product' ) return;

    $fields = acf_get_fields( 'group_product_attributes' );
    if ( empty( $fields ) ) return;

    $product_attributes = get_post_meta( $post_id, '_product_attributes', true );
    if ( ! is_array( $product_attributes ) ) $product_attributes = [];

    $attrs_changed = false;

    foreach ( $fields as $field ) {
        $field_name = $field['name'];
        $taxonomy   = 'pa_' . $field_name;
        if ( ! taxonomy_exists( $taxonomy ) ) continue;

        $acf_value = get_post_meta( $post_id, $field_name, true );

        $transient_key = diy_pa_transient_key( $post_id, $field_name );
        $loaded_value  = get_transient( $transient_key );
        delete_transient( $transient_key );

        $user_changed_acf = ( $loaded_value === false ) || ( (string) $acf_value !== (string) $loaded_value );

        if ( $user_changed_acf ) {
            diy_pa_set_wc_term( $post_id, $taxonomy, $acf_value, $product_attributes );
            $attrs_changed = true;
        } else {
            $wc_terms = wp_get_object_terms( $post_id, $taxonomy, [ 'fields' => 'names', 'number' => 1 ] );
            $wc_value = ( ! is_wp_error( $wc_terms ) && ! empty( $wc_terms ) ) ? $wc_terms[0] : '';

            if ( (string) $wc_value !== (string) $acf_value ) {
                update_post_meta( $post_id, $field_name, $wc_value );
                update_post_meta( $post_id, '_' . $field_name, $field['key'] );
            }
        }
    }

    if ( $attrs_changed ) {
        update_post_meta( $post_id, '_product_attributes', $product_attributes );
        wc_delete_product_transients( $post_id );
    }
}

function diy_pa_set_wc_term( $post_id, $taxonomy, $value, &$product_attributes ) {
    if ( ! empty( $value ) ) {
        $term = get_term_by( 'name', $value, $taxonomy );

        if ( ! $term ) {
            $inserted = wp_insert_term( $value, $taxonomy );
            if ( is_wp_error( $inserted ) ) return;
            $term = get_term( $inserted['term_id'], $taxonomy );
        }

        wp_set_object_terms( $post_id, [ $term->term_id ], $taxonomy, false );

        if ( ! isset( $product_attributes[ $taxonomy ] ) ) {
            $product_attributes[ $taxonomy ] = [
                'name'         => $taxonomy,
                'value'        => '',
                'position'     => count( $product_attributes ),
                'is_visible'   => 1,
                'is_variation' => 0,
                'is_taxonomy'  => 1,
            ];
        }
    } else {
        wp_set_object_terms( $post_id, [], $taxonomy, false );
    }
}

function diy_pa_transient_key( $post_id, $field_name ) {
    return 'diy_pa_' . get_current_user_id() . '_' . $post_id . '_' . $field_name;
}
