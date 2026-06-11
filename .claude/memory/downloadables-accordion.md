---
name: Downloadables Accordion Replacement
description: Replaces woodmart_accordion shortcode on product pages with a flat PDF download list (icon + label, one-click download)
type: project
originSessionId: d5d61a96-b06a-4b75-928d-18ad787c4177
---
## What was built

On single product pages, the WoodMart accordion used for downloadable files (Install Guide, Brochure, Data Sheet, Warranty, Coating Safety Test, etc.) is replaced with a plain `<ul>` list where each item is a direct `<a download>` link with an SVG download icon.

## File

`wp-content/themes/woodmart-child/inc/downloadables-tab.php`  
Included from `functions.php` via:
```php
require_once get_stylesheet_directory() . '/inc/downloadables-tab.php';
```

## Why the accordion existed

Products have a **Woodmart Extra Content block** (`_woodmart_extra_content` post meta pointing to a `cms_block` post ID). The block contains WPBakery shortcodes — specifically `[woodmart_accordion]` with `[woodmart_accordion_item title="Install Guide"]<a href="...pdf">...</a>[/woodmart_accordion_item]` items. This is rendered by `woodmart_product_extra_content()` hooked to `woodmart_after_product_content`.

Common block IDs: 22184, 22394, 22036, 21849, 22113, 22137, 22219 (Aspire range), 12394.

## How the replacement works

1. **`wp` action** → if `is_product()`, remove `woodmart_accordion` shortcode and register `diy_accordion_as_download_list` instead.
2. **`diy_accordion_as_download_list($atts, $content)`** → regex-parses `[woodmart_accordion_item title="..."]<a href="URL">...</a>[/woodmart_accordion_item]` from `$content`, renders as `<ul class="diy-downloads-list">`.
3. **`woocommerce_product_tabs` filter (priority 99)** → also replaces the callback for any tab titled "Downloadables" (secondary target).
4. **`wp_enqueue_scripts`** → injects CSS for `.diy-downloads-list` via `wp_add_inline_style('child-style', ...)` only on product pages.

## Regex used to parse accordion items

```php
'/\[woodmart_accordion_item[^\]]*title=["\']([^"\']+)["\'][^\]]*\](.*?)\[\/woodmart_accordion_item\]/s'
```
Then extracts `href` from inner HTML:
```php
'/href=["\']([^"\']+)["\']/'
```

## How to recreate after template reset

1. Copy `inc/downloadables-tab.php` to the child theme's `inc/` folder.
2. Add to `functions.php`:
   ```php
   require_once get_stylesheet_directory() . '/inc/downloadables-tab.php';
   ```
3. No database changes needed — the block content (shortcodes) stays as-is; only the rendering is intercepted.

## Key CSS classes

- `.diy-downloads-list` — the `<ul>`
- `.diy-downloads-list__item` — each `<li>`
- `.diy-downloads-list__link` — the `<a>` (full-width, bordered, hover effect)
- `.diy-downloads-list__icon` — SVG download arrow
- `.diy-downloads-list__label` — text label
