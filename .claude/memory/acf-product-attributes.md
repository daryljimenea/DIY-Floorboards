---
name: ACF Product Attributes
description: 48 ACF select fields mirroring WooCommerce product attributes, with bidirectional sync and dynamic choices
type: project
originSessionId: d5d61a96-b06a-4b75-928d-18ad787c4177
---
## What was built

An ACF field group called **"Product Attributes"** (key: `group_product_attributes`) with 48 select fields — one per WooCommerce product attribute taxonomy. Assigned to the `product` post type.

## Files

- **JSON:** `wp-content/themes/woodmart-child/acf-json/group_product_attributes.json`
- **Sync logic:** `wp-content/themes/woodmart-child/inc/pa-acf-sync.php`
- **ACF load/save path registered in:** `wp-content/themes/woodmart-child/functions.php`

## Field keys & names (all prefixed `field_attr_`)

| Field key | Field name (meta key) | WC taxonomy |
|---|---|---|
| field_attr_brand | brand | pa_brand |
| field_attr_product_name | product-name | pa_product-name |
| field_attr_product_code | product-code | pa_product-code |
| field_attr_product_type | product-type | pa_product-type |
| field_attr_range | range | pa_range |
| field_attr_species | species | pa_species |
| field_attr_color | color | pa_color |
| field_attr_colour | colour | pa_colour |
| field_attr_colour_tone | colour-tone | pa_colour-tone |
| field_attr_tone | tone | pa_tone |
| field_attr_style | style | pa_style |
| field_attr_material | material | pa_material |
| field_attr_grade | grade | pa_grade |
| field_attr_plank_thickness_mm | plank-thickness-mm | pa_plank-thickness-mm |
| field_attr_plank_length_mm | plank-length-mm | pa_plank-length-mm |
| field_attr_plank_width_mm | plank-width-mm | pa_plank-width-mm |
| field_attr_plank_style | plank-style | pa_plank-style |
| field_attr_plank_layout | plank-layout | pa_plank-layout |
| field_attr_edge_type | edge-type | pa_edge-type |
| field_attr_joint_type | joint-type | pa_joint-type |
| field_attr_surface_finish | surface-finish | pa_surface-finish |
| field_attr_surface_texture | surface-texture | pa_surface-texture |
| field_attr_wear_layer | wear-layer | pa_wear-layer |
| field_attr_wear_layer_thickness_mm | wear-layer-thickness-mm | pa_wear-layer-thickness-mm |
| field_attr_wear_rating | wear-rating | pa_wear-rating |
| field_attr_janka_rating | janka-rating | pa_janka-rating |
| field_attr_slip_resistance | slip-resistance | pa_slip-resistance |
| field_attr_backing | backing | pa_backing |
| field_attr_installation_type | installation-type | pa_installation-type |
| field_attr_installation_method | installation-method | pa_installation-method |
| field_attr_m2_per_pack_box | m-per-pack-box | pa_m-per-pack-box |
| field_attr_boards_per_pack_box | boards-per-pack-box | pa_boards-per-pack-box |
| field_attr_box_weight_kg | box-weight-kg | pa_box-weight-kg |
| field_attr_length | length | pa_length |
| field_attr_roll_size | roll-size | pa_roll-size |
| field_attr_tile_size | tile-size | pa_tile-size |
| field_attr_pile_height | pile-height | pa_pile-height |
| field_attr_yarn_fibre | yarn-fibre | pa_yarn-fibre |
| field_attr_repeats | repeats | pa_repeats |
| field_attr_warranty | warranty | pa_warranty |
| field_attr_water_resistance | water-resistance | pa_water-resistance |
| field_attr_is_waterproof | is-waterproof | pa_is-waterproof |
| field_attr_voc_emissions | voc-emissions | pa_voc-emissions |
| field_attr_country_of_manufacture | country-of-manufacture | pa_country-of-manufacture |
| field_attr_inclusions | inclusions | pa_inclusions |
| field_attr_matching_accessories | matching-accessories | pa_matching-accessories |
| field_attr_roomvo_category | roomvo_category | pa_roomvo_category |
| field_attr_is_discontinued | is-discontinued | pa_is-discontinued |

## How choices are populated (dynamic)

Choices are NOT stored in the JSON. They are injected at runtime via `acf/load_field/key=field_attr_*` filters in `functions.php`. The pattern is: taxonomy = `pa_` + field name. Choices come from `get_terms()` on the WC taxonomy.

## Bidirectional sync (pa-acf-sync.php)

- **WC → ACF display:** `acf/load_value` reads the WC taxonomy term and shows it in the ACF field. On GET (form load), stores the shown value in a transient keyed `diy_pa_{user_id}_{post_id}_{field_name}`.
- **ACF → WC on save:** `acf/save_post` (priority 20) compares the ACF POST value with the transient. If changed → pushes to WC taxonomy via `wp_set_object_terms()` and updates `_product_attributes`. If unchanged → syncs current WC value back to ACF meta.
- New terms not yet in WC are auto-created via `wp_insert_term()`.

## How to recreate after template reset

1. Ensure `functions.php` includes:
   ```php
   require_once get_stylesheet_directory() . '/inc/pa-acf-sync.php';
   ```
   And has the `acf/settings/save_json` + `acf/settings/load_json` filters pointing to `acf-json/`.
   And has all 48 `acf/load_field/key=field_attr_*` filters calling `diy_acf_load_pa_choices`.
   And the `diy_acf_load_pa_choices()` function.

2. Import the JSON:
   ```bash
   docker compose exec wordpress bash -c "wp --allow-root eval '
   \$json = file_get_contents(get_stylesheet_directory().\"/acf-json/group_product_attributes.json\");
   \$group = json_decode(\$json, true);
   \$result = acf_import_field_group(\$group);
   echo \"Imported ID: \".\$result[\"ID\"].\"\\n\";
   '"
   ```

3. Flush cache: `wp --allow-root cache flush`
