# Odontic Instruments — WooCommerce block theme build

Client: Odontic Instruments (dental, surgical, veterinary, medical, beauty instruments). Retail store with wholesale enquiries. Build a **WordPress FSE block theme + WooCommerce blocks**. No page builder, no Elementor.

## Source of truth
- `design/boards/*.dc.html` — the approved design as plain HTML + inline CSS. Read exact sizes, spacing, colors, copy from here. (`<dc-import>`, `{{ }}`, `<sc-for>` tags are design-tool syntax, ignore them; Header and Footer are shared components.)
- `design/shots/desktop/*.png` (1440px) and `design/shots/mobile/*.png` (390px) — the visual target. Every page you build must be diffed against these.
- `design/assets/` — logo, white logo, sample product photo, kit banner.
- `PAGE_MAP.md` — which design board maps to which WordPress template, and what is native vs custom.
- `theme.json` — starter design tokens. Extend, do not replace.

## Rules
1. Core blocks + WooCommerce blocks first. Custom blocks only for the items listed under "Custom parts" in PAGE_MAP.md.
2. Layout in `theme.json` and block attributes. One `style.css` for hover states, mobile overrides and the few things blocks can't express. No inline `style=""` copied from the boards.
3. Reusable sections are PHP block patterns in `/patterns`. Header and footer are template parts in `/parts`.
4. Content is placeholder: any `[Bracket text]` in a board is client copy still to come. Keep it as editable block content, never hard-code it in PHP.
5. Prices are blue (`#01467B`) everywhere, including sale prices. Stars are amber. Green is only for primary buttons, success states and the active filter/price slider.
6. Accessibility: keep visible focus outlines, 44px minimum touch targets on mobile, real `<label>`s, alt text from the media library.
7. Do not add plugins beyond: WooCommerce, a multi-currency plugin (USD/CAD/EUR), Stripe + PayPal gateways, an SEO plugin. Everything else is theme code.

## Design tokens
Font: Montserrat (weights 400–800), self-hosted via `theme.json` `fontFace`.
| Token | Value |
|---|---|
| navy | `#072A51` |
| navy-deep | `#03112D` (body text) |
| blue (prices, links) | `#01467B` |
| blue-light | `#5596C3` |
| slate text | `#4A5A73` |
| muted text | `#66758B` |
| border | `#D5DDE8` / `#E1E8F0` |
| surface | `#F3F6FA` |
| surface-blue | `#EAF2F9` |
| green (primary CTA) | `#0B7A52`, tint `#E6F5EE`, dark `#085C3E` |
| amber (stars) | `#D97706` |
Radius: buttons 8–10px, cards 14–16px, pills 999px. Content width 1296px (page padding 72px at 1440). Mobile side padding 16px.

## Shared parts
- **Header** (`design/boards/Header.dc.html`, shots `Header-closed.png`, `Header-dropdown-open.png`): top bar (About, Contact, Track order, Log in/Register, currency switcher), logo + search + Account + Cart with count badge, category nav row with the "All products" pill, and the image-tile dropdown (6-column grid, one tile per subcategory). Mobile uses a hamburger + slide-in menu (`MenuMobile`, `MenuMobileDental`).
- **Footer** (`Footer.dc.html`): newsletter band, 4 columns, white logo, payment icons.

## Build order
1. `theme.json` + fonts + `style.css` skeleton → check tokens against a plain page.
2. Header and footer parts (desktop + mobile).
3. Home patterns (hero, trust bar, category circles, product rows with subcategory line + "Browse all" button, kits banner, band, about, reviews).
4. Shop archive with the filters block set (see PAGE_MAP).
5. Single product, Categories page, About, Contact, policies.
6. Cart, Checkout, My Account (WooCommerce blocks styled to match).
7. Mobile pass for every template.

## Verification loop (required)
After each template: run the diff tool in `tools/` against the matching screenshot at 1440 and 390 and iterate until the mismatch is small. Fix layout first (widths, spacing, type), then colors, then hover/focus states. Report the mismatch % per page when finished.
Local env: `npx @wordpress/env start` (see `.wp-env.json`), then import ~24 sample products across the 7 categories.

## Build notes (WordPress Studio)
- `validate_blocks` strips `woocommerce/product-collection-no-results` (it only exists inside a product collection) and also rewrites the PHP header/conditionals in `patterns/shop.php`. After any validation run on `patterns/shop.php`, re-insert the No-results block by hand (after `product-template`, before `query-pagination`; used by `archive-product`, `product-search-results` and empty category pages) and restore the `<?php ... ?>` header and the `is_shop() || is_search()` conditional.

## Pre-launch checklist (sample data to replace)

Everything below was generated for development. Records carry `_dev_sample=1` (post meta on products, comment meta on reviews).

- [ ] **Product descriptions and specifications** (31 products): every product with `_dev_sample=1` has generated copy and spec rows. Replace with the client's catalogue data. Lengths, weights and finishes are plausible placeholders. No CE, ISO or FDA claims were made; add those only from client documents.
- [ ] **Reviews**: all reviews carry `_dev_sample=1`. Delete in bulk with `wp eval-file handoff/tools/remove-sample-reviews.php` before launch (it removes every comment with this flag).
- [ ] **Product photos**: every product uses the same forceps image; test products added for QA use the same image.
- [ ] **QA test products** (names start with "QA ") are flagged `_dev_sample=1`; delete them before launch.
- [ ] **Footer address and email**: sample address `Sample Street 1, City, Country` and `email@odonticinstruments.com` in `parts/footer.html`, plus the same details in the Contact page cards (editable in the page).
- [ ] **Home page reviews**: three placeholder reviews, or hide the section until real ones exist.
- [ ] **Wholesale and quote form notifications**: currently go to a placeholder address. Set the client's address (Fluent Forms, forms 3 and 4) and install an SMTP plugin on staging (FluentSMTP).
- [ ] **Turnstile keys** for Fluent Forms (client's Cloudflare account).
- [ ] **Static pages (sample copy, all flagged `_dev_sample=1`)**: About (ID 97: headline, story, 4 stats 12,500+/60+/15+/98%, value cards), Contact (104: address, phone, email, opening hours; Fluent Form #6 notifies a placeholder address), Privacy Policy (3), Terms & Conditions (109), Shipping & Returns (107). Policy text is generic sample copy, must be reviewed by the owner or a lawyer; governing law and delivery times are placeholders. Replace the sample stats with real figures or remove them. Contact map is a decorative block; swap for a real map or remove.
- [ ] **Contact form Turnstile + SMTP** (same as wholesale forms).

## Product page status (ON HOLD, changes to come from the client)

**Done and verified**
- Template, gallery, price, variation chips, quantity stepper, trust cards, wholesale quote form (Fluent Form #4), sticky bar, related products, reviews summary and list.
- Desktop tabs (Description, Specifications, Shipping & returns) with ARIA, arrow keys and hash; mobile accordions below 768.
- 31 products have sample descriptions/specs/reviews (`_dev_sample=1`); delete script `tools/remove-sample-reviews.php`.
- Currency symbols USD `$`, CAD `CA$`, EUR `€` (`inc/currency.php`); checked on price, sticky bar, related cards.
- Header nav fits 782-1240 (chevron-only All products button at 940 and below). Footer payment icons wrap.
- 14 hidden "QA ..." products (`_dev_sample=1`, hidden from catalogue) kept for state tests. Screenshots of 8 viewed at 1440, no horizontal scroll on any.

**Still open**
- Out-of-stock variation options: class + aria-disabled set by `pdp.js` (data-odt-oos); not yet confirmed in the browser (click test aborted).
- Out-of-stock simple product: disabled button + red stock line + disabled sticky bar added, not yet viewed.
- 6 QA products not yet viewed: kit, wholesale, best seller, no image, bare, long title.
- Tabs re-check (green underline, no scroll jump) and re-measure heights vs design (3610 desktop, 4014 mobile).
- 3x stepper zoom shown to client; gallery at 768/390/340 re-measure.
- Container width table for page types other than /shop/.
- Star checks at 390 and on Home.
- Final report with screenshots at 1920/1440/1366/1024/768/390/340.

## Pre-launch checklist: sample data to replace (added after Batch A/B)
- About: stats (12,500+, 60+, 15+, 98%), story and values copy.
- Contact: detail cards (email, phone, address, hours), map placeholder, Turnstile keys, SMTP.
- All policy pages (Privacy, Terms, Shipping & returns): legal review by the client.
- Footer address, phone and email; Home review cards.
- Shipping zone rates (Standard 9.95, Express 24.95, Free over 99) and tax settings.
- Stripe live keys, PayPal live credentials (test placeholders now).
- Sample orders and the `qa_customer` user (flagged `_dev_sample=1`) must be deleted.


## Batch C update (design export re-read)

- **Design export date:** `design/*.dc.html` re-exported **2026-12-10 15:12**. Boards used: Shop, ShopMobile, FiltersMobile, Home, HomeMobile, Categories, CategoriesMobile. Product boards ignored (page on hold).
- No black Home variation exists in the theme (checked `patterns/home.php`, `front-page.html`).

### Shared product card
- Markup: `odontic_card_markup()` in `inc/card.php`. `patterns/shop.php` and all 5 product rows in `patterns/home.php` echo it. Styles: `/* card v2 */` block at the end of `style.css`.
- Render filters in `inc/card.php`: category line "Parent · Subcategory", ONE badge, "$X to $Y" range, multi-buy line.
- Badge precedence: Sale (green, native WooCommerce on-sale) > Best seller (#B45309) > New (navy). Badge and the Shop filter read the same `odt_highlight` terms.
- Multi-buy line: shown only when meta `_odt_multibuy_max_pct` > 0 (display only). Editable on the product edit screen (General tab).
- NOTE: `templates/single-product.html` (related products) uses the same `.odt-card` class, so it picks up the shared card style. The template file itself was not edited.

### Highlight and type rules (`inc/highlights.php`)
- Constants `ODT_NEW_DAYS` (30) and `ODT_BEST_TOP` (20), one place.
- `new-arrival`: published within 30 days. `best-seller`: top 20 by `total_sales` (above 0) OR the "Best seller" checkbox (`_odt_best_seller_force`). Synced on product save, after a completed order and by daily WP-Cron `odontic_daily_highlights`.
- `odt_type`: product in any "... Kits & Sets" category gets `set`; otherwise `single-piece`. `wholesale-available` is set per product by hand. Counts are real term counts.

### Shop filters
- Order: On Sale, Category tree, Price, Product Type, Product Highlights, Clear all.
- Category = custom block `odontic/category-tree` (`blocks/category-tree/`). URL arg `?odt_cat=slug,slug` (OR inside the group, AND with other filters), handled in `inc/taxonomies.php`. Chevron button (aria-expanded) shows/hides a branch; branches with a selection or the current archive open, else the first.
- "Clear all filters" (desktop) is handled in `blocks/category-tree/view.js` so it also drops `odt_cat` and `on_sale`.

### Categories page
- Page `/categories/` (ID 150, template `page-no-title`, source `tmp/pages/categories.html`) with custom block `odontic/category-directory`, reading the live tree, term descriptions and thumbnails.

### Dev-only data to remove before launch
- Everything with meta `_dev_sample=1` (31 seeded products with retitled listings, QA products 74-94, variations), `qa_customer`, sample orders, dev shipping zone, Stripe placeholder keys.

## Product page (built 2026-12, design export 2026-12-15)
- Block `odontic/product-page` (PHP: `inc/product-page.php`, `pdp-buybox.php`, `product-sections.php`, `pdp-settings.php`, `multibuy.php`; JS: `assets/js/pdp.js` logic, `pdp-ui.js` gallery/listbox/tabs/dialog; CSS `.pdp-*` at end of `style.css`). Admin guide: `PRODUCT_ADMIN.md`.
- Flagship product 17, SKU ODX-EXF, 5 variations ODX-EXF-UU/UML/UMR/LM/LR; meta `_odt_variation_gallery`, `_odt_condition`, `_odt_mb_mode`, `_odt_mb_2/3/4`, `_odt_multibuy_max_pct`. Option `odontic_pdp`, `odontic_spec_groups`. Synced pattern post 180 (shipping and returns).
- Multi-buy: per parent product, integer-cent rounding, set on cart-item price object, coupons on top, order meta. Sale stacking via setting.
- Edge-case seeds (`_dev_sample`): 181 simple, 182 sale+wholesale, 183 out of stock, 184 variable no default (Large OOS), 188 bare.
- Reviews: native; title meta; 3 per page; sort `?rsort=`, page `?rpage=`.
- Known: Stripe 401 console messages come from placeholder test keys. Product heights 1440: 4181 (board 4104), 390: 6468 (board 6199).

## Product page: tightening pass (2026-12-15)
- Heights: 1440 = 3989 (board 4038, -49); 390 = 6095-6164 (board 6199, within 100). Rows use `line-height: normal` like the board; sort row hidden on mobile; 3 reviews per page.
- Breadcrumb uses `odontic_full_label()` ("Dental Instruments"); related heading is "More from <top category label>".
- Multi-buy price is flagged `_odt_final` (in memory) and the `yay_currency_is_original_product_price` filter stops YayCurrency converting it a second time.
- YayCurrency option `yay_currency_checkout_different_currency` = 1 so cart/checkout/orders use the chosen currency. Symbols come from `woocommerce_currency_symbols` (CA$, EUR sign).
- Quote dialog traps Tab/Shift+Tab. No-JS add to cart shows the WooCommerce notice (`.pdp-notices`).
- `assets/js/listbox.js` stays: the Shop sort select still uses it. Old product CSS was removed earlier.
- Dev sample data additions: orders 193 and 195 (flagged `_dev_sample`), Bank transfer (BACS) gateway enabled for tests only (disable before launch), Fluent Form #4 submission, edge products 181-184, 188.

## Closing pass: currency, orders, height stability, touch targets (2026-12-15)

- **Free shipping and currency:** YayCurrency converts the free-shipping minimum, coupon minimums, fixed-cart coupon amounts and flat-rate costs. Tested just below and just above the threshold in USD ($99), CAD (CA$134.64) and EUR (€91.08): no violations. Taxes are off, so there is no tax threshold.
- **Orders:** order currency, totals and Multi-buy line verified in admin, email and order-received page. Orders also store `_odt_base_currency`, `_odt_fx_rate`, `_odt_base_total` (`odontic_record_fx()` in `inc/currency.php`). The raw `_odt_multibuy_pct` row is hidden in admin; the "Multi-buy" label stays. Stripe/PayPal take `$order->get_currency()` and `$order->get_total()` (Stripe 10780 usd, 15306 cad, 10353 eur for the three test orders).
- **Height stability:** the product-page height changed on every load because WooCommerce shuffles related products; `odontic_related_ids()` now sorts them. Card button wrapper reserves 44px and the multi-buy line reserves its height. Montserrat has `font-display: swap`, a preload and a metric-adjusted fallback (estimated metrics; validate). The mobile wholesale form used `content-visibility: auto` and caused 0.70 CLS; it is now `hidden` until opened.
- **Shop 390:** the wholesale block is now a "Send an enquiry" button that opens the form (as in ShopMobile); mobile card price/promo/button sizes follow the board. Build 4108 vs board DOM 4051.
- **Touch targets:** card category links keep their size and have a 44px tap area; review form controls are 44px; mobile card buttons are 44px / 12px. Header search (42px) is untouched (shared part).

## Pre-launch checklist additions
- Disable the Bank transfer (BACS) gateway.
- Delete test orders #193, #195, #197, #198, #199 and dev coupons `odt10`/`odtfix10` (id 196) if not wanted, plus all `_dev_sample` data.
- Set real YayCurrency rates (the CAD 1.36 / EUR 0.92 are test rates).
- Set real shipping zones, rates and the free-shipping threshold.

## Closing items (2026-12-15, after product page acceptance)
- **Order currency meta** (`_odt_base_currency`, `_odt_fx_rate`, `_odt_base_total`): written with the order CRUD API (`$order->update_meta_data`), so it is HPOS compatible. Underscore keys are not listed in the admin Custom Fields box, and they do not appear in customer emails or the order pages. Verified for #195 and #197.
- **Header:** search input and button are 46px tall (the navy border is drawn on top, the look is unchanged); logo links have a 44px tap area (they were the two 34px links, header and footer logo).
- **Related products:** `odontic_related_ids()` = same subcategory, then same top-level category, then bestsellers; each tier by sales, no randomness; cached per product in a transient keyed by WooCommerce's `product_query` version.
- **Font fallback** (`functions.php`): measured with fontTools. Regular/medium face: Arial, size-adjust 112.5%, ascent 86%, descent 22.3%, line gap 0. Semibold-black face: Arial Bold, size-adjust 110.5%, ascent 87.6%, descent 22.7%.
- **Home chips** use the board colour #66758B and an 18px mobile gap; tap area 44px via negative margins.

### Pre-launch additions
- Confirm the order currency meta fields are still wanted and written on live orders.
- Set a real FX source (rates source and update schedule) in YayCurrency.
- Related-products override: remove or revisit `odontic_related_ids()` if WooCommerce's own related logic is acceptable (it is random per load) or the catalog is large.
