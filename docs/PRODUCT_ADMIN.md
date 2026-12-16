# Product page: admin guide

The single product page is the dynamic block `odontic/product-page` (template `templates/single-product.html`). Everything below is editable in WP Admin.

## Settings > Odontic: Product page
- **Multi-buy tiers**: Buy 2 / Buy 3 / Buy 4 or more, in percent (default 3, 5, 7). Applies to every product set to "Inherit".
- **Apply multi-buy to sale items**: ON = sale price is discounted further. OFF = sale items are excluded and the rows are hidden.
- **Trust badges**: three short texts under the Add to cart button.
- **Quote form**: Fluent Form ID used by "Request a quote" (default 4).
- **Low stock threshold**: "Only N left" is shown at or below this number.

## Settings > Odontic: Specification groups
Defines the groups of the Specifications tab (Identification, Material and finish, Sterilisation and use, Packaging and warranty) and which global attributes go in each. Reorder or rename here. Empty groups and empty rows are never printed.

## Product edit screen
- **Product data > General**: Condition (New, Refurbished...), Multi-buy mode: Inherit / Custom (own 2/3/4 percentages) / Off.
- **Attributes**: use the global attributes (Brand, Material, Finish, Sterilisation, Type, Instrument group, Intended use, Features, Packaging, Package contents, Warranty, Model, MPN). Tick "Visible on the product page". They appear in the Specifications tab.
- **Instrument** (`pa_instrument`) is the variation attribute. Each variation has price, SKU, stock, length, weight, image and a **Variation gallery** (pick several images, drag to reorder). If a variation has no gallery it falls back to the main product gallery.
- **Short description**: bullet list used as "About this item".
- **Description**: shown in the Description tab (H2, H3, bullet lists get the green check style).
- **Reviews**: native WooCommerce reviews (Comments > Reviews). Review title is stored as comment meta `odt_review_title`.
- **Wholesale quote box**: shown when the product has the Type term "Wholesale available".
- **Shipping and returns tab**: edit the synced pattern "shipping-and-returns-global" (Appearance > Patterns / Editor); changes apply to all products.

## Multi-buy rules
- Quantities are totalled per **parent product** across all variations (2A + 2B = 4 = 7%).
- Unit price = round(price x (1 - pct/100), 2 decimals), computed in integer minor units; the cart line is unit x qty.
- Coupons apply on top of the multi-buy price. Order line items store "Multi-buy" (text) and `_odt_multibuy_pct`.

## Dev data
All seed products, reviews and images carry `_dev_sample=1` and must be deleted before launch.

## Notes (tightening pass)
- Multi-buy discounts work in every YayCurrency currency; the discounted unit price is rounded to the active currency's decimals.
- Backorder products show "Available on backorder" and can be bought; multi-buy tiers stay visible.
- Before launch: disable Bank transfer, delete orders 193 and 195 and other `_dev_sample` data.

## Orders and currency (2026-12-15)
- Orders keep the customer's currency. Extra meta for accounting: `_odt_base_currency`, `_odt_fx_rate`, `_odt_base_total`.
- Related products on a product page are deterministic (the lowest four IDs among WooCommerce's related set).
- Pre-launch: disable Bank transfer, delete test orders #193, #195, #197, #198, #199, delete dev coupon 196, set real YayCurrency rates, shipping zones and thresholds.

## Editing the Shipping and returns tab
- **Where:** wp-admin > Settings > Odontic: Product page > **Edit Shipping and returns content** button. It opens the block editor for the synced pattern **"Shipping and returns (global)"** (post ID 180, slug `shipping-and-returns-global`, post type `wp_block`; also listed under Appearance > Patterns > My patterns).
- **One source:** the third tab on every product (simple or variable) is rendered from that one pattern by `odontic_pdp_shipping_html()` in `inc/product-sections.php`. There is no per-product copy. Saving the pattern changes all products immediately.
- **Do not** rename its slug or delete it: the tab looks it up by slug, and the tab disappears if it is missing (the settings page then shows a notice instead of the button).

## Related products order
Same subcategory first, then same top-level category, then bestsellers; ties by newest. Deterministic and cached per product; the cache clears when products are saved.
