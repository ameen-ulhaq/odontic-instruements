# Architecture

## Split of responsibilities

| Layer | Lives in | Owns |
|---|---|---|
| Presentation | theme `odontic` | templates, parts, patterns, custom blocks (`blocks/`), `style.css`, `theme.json`, card rendering (`inc/card*.php`), product page rendering (`inc/product-*.php`, `inc/pdp-buybox.php`), cart/checkout/account presentation, menu data, JS in `assets/js` |
| Business logic | plugin `odontic-core` | multi-buy pricing (`inc/multibuy.php`), order currency meta (`inc/currency.php`), `odt_type` / `odt_highlight` taxonomies and the On Sale / category filters (`inc/taxonomies.php`), highlight rules (`inc/highlights.php`), settings screens "Odontic: Product page" and "Odontic: Specification groups" plus product edit fields (`inc/pdp-settings.php`), related products and category path (`inc/catalog-data.php`) |
| Content | database | pages, products, the synced pattern "Shipping and returns (global)", forms |

Rule: if switching the theme would lose it, it belongs in `odontic-core`.

## Theme without the plugin

`inc/fallbacks.php` defines safe stubs (`odontic_pdp_opt`, `odontic_product_tiers`, `odontic_spec_groups`, `odontic_spec_group_names`, `odontic_related_ids`, `odontic_cat_path`, `ODT_SOLD_MIN`) only when the plugin has not defined them, and shows an admin notice. The storefront renders without multi-buy, filters, or settings.

## Contract that must not change

Option keys `odontic_pdp`, `odontic_spec_groups`; meta keys `_odt_condition`, `_odt_mb_mode`, `_odt_mb_2/3/4`, `_odt_multibuy_max_pct`, `_odt_multibuy_pct`, `_odt_variation_gallery`, `_odt_base_currency`, `_odt_fx_rate`, `_odt_base_total`, `_odt_content_seeded`, comment meta `odt_review_title`; taxonomies `odt_type`, `odt_highlight`; transient `odt_rel_<id>_<version>` (12 h plus cleared when WooCommerce bumps the product query version); hooks as in the source. Order meta is hidden from admin raw rows, emails and the order page, and uses `$order->update_meta_data` (HPOS compatible).

## Fluent Forms ids

Blocks reference forms by id: 3 wholesale enquiry (Shop), 7 newsletter signup (footer band, see `docs/NEWSLETTER.md`), 4 wholesale quote (product dialog, option `odontic_pdp[quote_form]`), 6 Contact. `scripts/content/forms/*.php` create them with those ids when missing.

## Local development outside WordPress Studio

The repo is environment neutral. Pick any:

- **Local (Flywheel):** create a blank site, delete its `wp-content/themes/odontic` and `plugins/odontic-core` if present, `git clone` this repo into a temp folder and copy its contents over the site's `app/public`, or clone first and point Local at that folder. Then `composer install` and `scripts/setup` from Local's shell (it provides `wp`).
- **wp-env:** `.wp-env.json` example: `{ "core": null, "themes": ["./wp-content/themes/odontic"], "plugins": ["./wp-content/plugins/odontic-core", "https://downloads.wordpress.org/plugin/woocommerce.latest-stable.zip"] }`, then `npx wp-env run cli wp ...` and set `WP_CLI="npx wp-env run cli wp"` for the scripts.
- **Plain Docker:** `wordpress:php8.3-apache` + MariaDB, mount `wp-content/themes/odontic` and `wp-content/plugins/odontic-core` as volumes, use `wordpress:cli` for `scripts/setup`.
- Always set `WP_ENVIRONMENT_TYPE=local` in `wp-config.php` so `scripts/seed` is allowed and production-only behaviour is off.

Studio uses SQLite; staging/production use MySQL/MariaDB. Avoid raw SQL in code; use WP APIs (as the code does) so both work.

## Scripts

| Script | Purpose | Safe on production |
|---|---|---|
| `scripts/setup` | activate theme and plugins; create missing forms, attributes, categories, option defaults, pages (once), the shipping pattern (once) | yes, idempotent |
| `scripts/seed [purge]` | sample products flagged `_dev_sample` | refuses on production |
| `scripts/lint` | php -l, WPCS | n/a |
| `scripts/build` | deployable tree in `build/dist` | n/a |
| `scripts/deploy-rsync`, `deploy-release`, `rollback`, `post-deploy` | deployment (see DEPLOYMENT.md) | yes |

`scripts/setup` writes a page only when its marker meta `_odt_content_seeded` is missing, and creates the Shipping and returns pattern, categories and attributes only when absent. It never edits existing client content.

## Design docs

`DESIGN_HANDOFF.md` (the original spec, formerly CLAUDE.md) and `PAGE_MAP.md` describe the design. Paths in them that start with `handoff/` refer to the design export that is kept outside git (about 100 MB of boards and screenshots). Keep that export in shared storage, or add it with Git LFS if the team wants it versioned.

## Planned (not done yet)
- Run `phpcbf` once as a separate, style-only commit (WPCS currently reports about 1230 mostly auto-fixable findings; `scripts/lint` treats them as advisory).
- Wire SMTP and the other `ODONTIC_*` constants (Stripe, PayPal, Turnstile, FX source) from `wp-config.php`. Today nothing reads them; keys are entered in wp-admin.
