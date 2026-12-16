# Pre-launch checklist

Tick each item on **staging first**, then on production. Details of the sample copy are in `DESIGN_HANDOFF.md` (sections "Pre-launch checklist...").

## Data and content
- [ ] Production starts **without** sample data: do not run `scripts/seed`. On any copied DB run `scripts/seed purge` (removes everything flagged `_dev_sample`: products, variations, images, reviews, sample pages' flags).
- [ ] Real catalogue: products, descriptions, specs, photos, categories (final names).
- [ ] Client copy: About stats and story, Contact details and hours, Home reviews (or hide the section), footer address/phone/email, policy pages reviewed by the client.
- [ ] "Shipping and returns (global)" pattern edited by the client (Settings > Odontic: Product page > Edit Shipping and returns content).
- [ ] Delete test orders (#119, #193, #195, #197, #198, #199), `qa_customer`, dev coupons `odt10` and `odtfix10`.
- [ ] Delete options `odt_def_bak`, `odt_bo_bak` if present.

## Payments, shipping, tax, currency
- [ ] Disable Bank transfer (BACS).
- [ ] Stripe live keys and webhook; PayPal live credentials (constants/env, never in git).
- [ ] Shipping zones and rates; free-shipping threshold (YayCurrency converts it per currency).
- [ ] Tax settings agreed with the client (currently off).
- [ ] YayCurrency: real rates, real FX source and update schedule (test rates are CAD 1.36, EUR 0.92). Confirm order currency meta (`_odt_*`) is written on a live test order.
- [ ] Product-level decision: keep or remove the `odontic_related_ids()` override.

## Email, forms, spam
- [ ] SMTP plugin or transactional provider configured; order email store address set.
- [ ] Fluent Forms 3, 4, 6: recipient addresses set to the client's inbox.
- [ ] Cloudflare Turnstile keys (client account) added to Fluent Forms.
- [ ] MailPoet sender and double opt-in confirmation tested.

## Platform
- [ ] `WP_ENVIRONMENT_TYPE=production`, `WP_DEBUG` off, `DISALLOW_FILE_EDIT`, force SSL, unique salts (see DEPLOYMENT.md > Configuration).
- [ ] WooCommerce > Settings > Site visibility: switch off "Coming soon" at launch (a fresh WooCommerce site is in coming-soon mode; `scripts/setup` never changes it, `scripts/seed` turns it off for dev/staging).
- [ ] Permalinks saved, XML sitemap and robots reviewed, search engines allowed only at launch.
- [ ] Backups running and a restore tested (DEPLOYMENT.md > Backups).
- [ ] Premium plugin licences registered to the client's account (PREMIUM_PLUGINS.md).
- [ ] Run the performance and SEO audits on the production URL.
