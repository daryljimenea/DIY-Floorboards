<?php
function woodmart_child_enqueue_styles() {
    wp_enqueue_style( 'child-style', get_stylesheet_directory_uri() . '/style.css', array( 'woodmart-style' ), filemtime( get_stylesheet_directory() . '/style.css' ) );
}
add_action( 'wp_enqueue_scripts', 'woodmart_child_enqueue_styles', 10010 );

add_filter( 'auto_update_plugin', '__return_false' );

function mytheme_add_woocommerce_support() {
    add_theme_support( 'woocommerce' );
}

add_action( 'after_setup_theme', 'mytheme_add_woocommerce_support' );

add_action('wp_enqueue_scripts', function () {
    if (!is_page('quick-quote')) {
        return;
    }

    wp_register_script('beedev-cf7-autofill', '');
    wp_enqueue_script('beedev-cf7-autofill');

    $js = '
    document.addEventListener("DOMContentLoaded", function () {
      const form = document.querySelector("form.wpcf7-form");
      const firstNameInput = document.querySelector("input[name=\'first-name\']");
      const lastNameInput = document.querySelector("input[name=\'last-name\']");
      const fullNameInput = document.querySelector("input[name=\'your-name\']");

      function updateFullName() {
        const first = firstNameInput?.value?.trim() || "";
        const last = lastNameInput?.value?.trim() || "";
        const full = (first + " " + last).trim();
        if (fullNameInput) {
          fullNameInput.value = full;
        }
      }

      if (form && firstNameInput && lastNameInput && fullNameInput) {
        firstNameInput.addEventListener("input", updateFullName);
        lastNameInput.addEventListener("input", updateFullName);
        form.addEventListener("submit", updateFullName);
      }
    });
    ';

    wp_add_inline_script('beedev-cf7-autofill', $js);
});

add_filter('wpcf7_spam', function() { return false; });
add_filter( 'wpcf7_skip_spam_check', '__return_true', 20, 2 );
add_filter( 'woocommerce_structured_data_product_offer', '__return_empty_array' );

require_once get_stylesheet_directory() . '/inc/pa-acf-sync.php';
require_once get_stylesheet_directory() . '/inc/pa-bulk-sync.php';
require_once get_stylesheet_directory() . '/inc/downloadables-tab.php';
require_once get_stylesheet_directory() . '/inc/additional-info.php';
require_once get_stylesheet_directory() . '/inc/slidecart-wc.php';
require_once get_stylesheet_directory() . '/inc/quick-quote-to-cart.php';
require_once get_stylesheet_directory() . '/inc/cart-labels.php';
require_once get_stylesheet_directory() . '/inc/area-calculator.php';
require_once get_stylesheet_directory() . '/inc/quick-quote-form.php';

add_filter( 'acf/settings/save_json', function() {
    return get_stylesheet_directory() . '/acf-json';
} );
add_filter( 'acf/settings/load_json', function( $paths ) {
    $paths[] = get_stylesheet_directory() . '/acf-json';
    return $paths;
} );

add_filter( 'acf/load_field/key=field_attr_brand',                    'diy_acf_load_pa_choices' );
add_filter( 'acf/load_field/key=field_attr_product_name',             'diy_acf_load_pa_choices' );
add_filter( 'acf/load_field/key=field_attr_product_code',             'diy_acf_load_pa_choices' );
add_filter( 'acf/load_field/key=field_attr_product_type',             'diy_acf_load_pa_choices' );
add_filter( 'acf/load_field/key=field_attr_range',                    'diy_acf_load_pa_choices' );
add_filter( 'acf/load_field/key=field_attr_species',                  'diy_acf_load_pa_choices' );
add_filter( 'acf/load_field/key=field_attr_color',                    'diy_acf_load_pa_choices' );
add_filter( 'acf/load_field/key=field_attr_colour',                   'diy_acf_load_pa_choices' );
add_filter( 'acf/load_field/key=field_attr_colour_tone',              'diy_acf_load_pa_choices' );
add_filter( 'acf/load_field/key=field_attr_tone',                     'diy_acf_load_pa_choices' );
add_filter( 'acf/load_field/key=field_attr_style',                    'diy_acf_load_pa_choices' );
add_filter( 'acf/load_field/key=field_attr_material',                 'diy_acf_load_pa_choices' );
add_filter( 'acf/load_field/key=field_attr_grade',                    'diy_acf_load_pa_choices' );
add_filter( 'acf/load_field/key=field_attr_plank_thickness_mm',       'diy_acf_load_pa_choices' );
add_filter( 'acf/load_field/key=field_attr_plank_length_mm',          'diy_acf_load_pa_choices' );
add_filter( 'acf/load_field/key=field_attr_plank_width_mm',           'diy_acf_load_pa_choices' );
add_filter( 'acf/load_field/key=field_attr_plank_style',              'diy_acf_load_pa_choices' );
add_filter( 'acf/load_field/key=field_attr_plank_layout',             'diy_acf_load_pa_choices' );
add_filter( 'acf/load_field/key=field_attr_edge_type',                'diy_acf_load_pa_choices' );
add_filter( 'acf/load_field/key=field_attr_joint_type',               'diy_acf_load_pa_choices' );
add_filter( 'acf/load_field/key=field_attr_surface_finish',           'diy_acf_load_pa_choices' );
add_filter( 'acf/load_field/key=field_attr_surface_texture',          'diy_acf_load_pa_choices' );
add_filter( 'acf/load_field/key=field_attr_wear_layer',               'diy_acf_load_pa_choices' );
add_filter( 'acf/load_field/key=field_attr_wear_layer_thickness_mm',  'diy_acf_load_pa_choices' );
add_filter( 'acf/load_field/key=field_attr_wear_rating',              'diy_acf_load_pa_choices' );
add_filter( 'acf/load_field/key=field_attr_janka_rating',             'diy_acf_load_pa_choices' );
add_filter( 'acf/load_field/key=field_attr_slip_resistance',          'diy_acf_load_pa_choices' );
add_filter( 'acf/load_field/key=field_attr_backing',                  'diy_acf_load_pa_choices' );
add_filter( 'acf/load_field/key=field_attr_installation_type',        'diy_acf_load_pa_choices' );
add_filter( 'acf/load_field/key=field_attr_installation_method',      'diy_acf_load_pa_choices' );
add_filter( 'acf/load_field/key=field_attr_m2_per_pack_box',          'diy_acf_load_pa_choices' );
add_filter( 'acf/load_field/key=field_attr_boards_per_pack_box',      'diy_acf_load_pa_choices' );
add_filter( 'acf/load_field/key=field_attr_box_weight_kg',            'diy_acf_load_pa_choices' );
add_filter( 'acf/load_field/key=field_attr_length',                   'diy_acf_load_pa_choices' );
add_filter( 'acf/load_field/key=field_attr_roll_size',                'diy_acf_load_pa_choices' );
add_filter( 'acf/load_field/key=field_attr_tile_size',                'diy_acf_load_pa_choices' );
add_filter( 'acf/load_field/key=field_attr_pile_height',              'diy_acf_load_pa_choices' );
add_filter( 'acf/load_field/key=field_attr_yarn_fibre',               'diy_acf_load_pa_choices' );
add_filter( 'acf/load_field/key=field_attr_repeats',                  'diy_acf_load_pa_choices' );
add_filter( 'acf/load_field/key=field_attr_warranty',                 'diy_acf_load_pa_choices' );
add_filter( 'acf/load_field/key=field_attr_water_resistance',         'diy_acf_load_pa_choices' );
add_filter( 'acf/load_field/key=field_attr_is_waterproof',            'diy_acf_load_pa_choices' );
add_filter( 'acf/load_field/key=field_attr_voc_emissions',            'diy_acf_load_pa_choices' );
add_filter( 'acf/load_field/key=field_attr_country_of_manufacture',   'diy_acf_load_pa_choices' );
add_filter( 'acf/load_field/key=field_attr_inclusions',               'diy_acf_load_pa_choices' );
add_filter( 'acf/load_field/key=field_attr_matching_accessories',     'diy_acf_load_pa_choices' );
add_filter( 'acf/load_field/key=field_attr_roomvo_category',          'diy_acf_load_pa_choices' );
add_filter( 'acf/load_field/key=field_attr_is_discontinued',          'diy_acf_load_pa_choices' );

function diy_acf_load_pa_choices( $field ) {
    $taxonomy = 'pa_' . $field['name'];

    $terms = get_terms( [
        'taxonomy'   => $taxonomy,
        'hide_empty' => false,
        'orderby'    => 'name',
        'order'      => 'ASC',
    ] );

    if ( is_wp_error( $terms ) || empty( $terms ) ) {
        return $field;
    }

    $field['choices'] = [];
    foreach ( $terms as $term ) {
        $field['choices'][ $term->name ] = $term->name;
    }

    return $field;
}

add_filter( 'woocommerce_product_add_to_cart_text', function() { return 'Quick Quote'; } );
