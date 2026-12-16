# Pre-launch checklist

Tick each item on **staging first**, then on production. Details of the sample copy are in `DESIGN_HANDOFF.md` (sections "Pre-launch checklist...").

## Delete before launch
The single list of test and sample data. Other sections point here instead of repeating it. Do it on staging before it seeds production (or on production if content was entered by hand). Never run `scripts/seed` on production.
- [ ] Test orders #119, #193, #195, #197, #198, #199, #202.
- [ ] Dev coupon #196.
- [ ] All `_dev_sample` data: run `scripts/seed purge` (products, variations, images, reviews, sample pages' flags). It refuses on production, so run it on staging first.
- [ ] QA products (names start with "QA ", hidden, flagged `_dev_sample`).
- [ ] User `qa_customer` and any other sample orders or customers.
- [ ] Options `odt_def_bak` and `odt_bo_bak`, if present.
- [ ] Check afterwards: no order, product, comment or user is left with `_dev_sample`, and the order and product counts match the real catalogue.

## Data and content
- [ ] Production starts **without** sample data: do not run `scripts/seed`. Remove everything in "Delete before launch" first.
- [ ] Real catalogue: products, descriptions, specs, photos, categories (final names).
- [ ] Client copy: About stats and story, Contact details and hours, Home reviews (or hide the section), footer address/phone/email, policy pages reviewed by the client.
- [ ] "Shipping and returns (global)" pattern edited by the client (Settings > Odontic: Product page > Edit Shipping and returns content).
- [ ] Test and sample data removed: see "Delete before launch".

## Payments, shipping, tax, currency
- [ ] Disable Bank transfer (BACS).
- [ ] Stripe live keys and webhook; PayPal live credentials (constants/env, never in git).
- [ ] Shipping zones and rates; free-shipping threshold (YayCurrency converts it per currency).
- [ ] Tax settings agreed with the client (currently off).
- [ ] YayCurrency: real rates, real FX source and update schedule (test rates are CAD 1.36, EUR 0.92). Confirm order currency meta (`_odt_*`) is written on a live test order.
- [ ] Product-level decision: keep or remove the `odontic_related_ids()` override.

## Email, forms, spam
- [ ] SMTP plugin or transactional provider configured; order email store address set.
- [ ] Fluent Forms 3, 4, 6, 7: recipient addresses set to the client's inbox.
- [ ] Cloudflare Turnstile keys (client account) added to Fluent Forms.
- [ ] Newsletter signup (Fluent Forms ID 7) tested end to end: submit with and without JavaScript, check the entry in Fluent Forms > Entries and the success and error messages.
- [ ] SMTP delivers the newsletter signup notification to the client's inbox (the site admin email).
- [ ] Legal text agreed with the client: privacy policy link and wording, and how unsubscribe requests are handled.
- [ ] Decision: Unsubscribe and marketing emails are handled manually until a CRM is connected. The consent checkbox and the stored entries are the record of consent. (To connect a CRM later, see `docs/NEWSLETTER.md`.)

## Platform
- [ ] `WP_ENVIRONMENT_TYPE=production`, `WP_DEBUG` off, `DISALLOW_FILE_EDIT`, force SSL, unique salts (see DEPLOYMENT.md > Configuration).
- [ ] WooCommerce > Settings > Site visibility: switch off "Coming soon" at launch (a fresh WooCommerce site is in coming-soon mode; `scripts/setup` never changes it, `scripts/seed` turns it off for dev/staging).
- [ ] Permalinks saved, XML sitemap and robots reviewed, search engines allowed only at launch.
- [ ] Backups running and a restore tested (DEPLOYMENT.md > Backups).
- [ ] Premium plugin licences registered to the client's account (PREMIUM_PLUGINS.md).
- [ ] Run the performance and SEO audits on the production URL.

## Staging protection and launch
- [ ] Remove all staging protection at launch: no `ODONTIC_STAGING_USER` / `ODONTIC_STAGING_PASS_HASH` constants in the production `wp-config.php`, no server basic auth on the production domain, `STAGING_BASIC_*` secrets only in the `staging` environment.
- [ ] `WP_ENVIRONMENT_TYPE` is `production` (then `odontic-core` stops sending `X-Robots-Tag: noindex`).
- [ ] Settings > Reading: "Discourage search engines" is OFF (`wp option get blog_public` returns `1`), especially if production was seeded from staging.
- [ ] Confirm production is indexable: `curl -I https://<domain>/` has no `X-Robots-Tag: noindex` and returns 200 without credentials; `robots.txt` does not disallow `/`; submit the sitemap in Search Console.

## Accounts, licences and plugins
- [ ] Confirm the YayCurrency licence type (free or Pro) and that it is held by the client. Confirm "checkout in the selected currency" works on the production licence.
- [ ] Stripe, PayPal and Cloudflare accounts are owned by the client; the developer is added as a user.
- [ ] Run the currency plugin comparison (u2code, psmwoo, YayCurrency) on the real Cart and Checkout blocks with USD, CAD and EUR before choosing for production.
- [ ] Check Turnstile and SMTP (see Email, forms, spam above for the newsletter form).

## Real client content
- [ ] Real shipping zones and free-shipping thresholds; real FX source.
- [ ] Real contact and wholesale email addresses; footer address, phone and hours.
- [ ] Real product photos. The two example gallery images show another company's branding and must be replaced.
