# Odontic Instruements store

WooCommerce store for dental and surgical instruments. This repo holds **only our code**: the block theme, the `odontic-core` plugin, setup scripts, CI and docs. WordPress core, uploads, the database, `wp-config.php` and premium plugin files are not in git.

```
wp-content/themes/odontic/       block theme: templates, parts, patterns, blocks, styles, card rendering
wp-content/plugins/odontic-core/ store logic: multi-buy, order currency meta, taxonomies, highlights, settings, related products
scripts/                         setup, seed, lint, build, deploy, rollback
docs/                            ARCHITECTURE, DEPLOYMENT, PRE_LAUNCH, PREMIUM_PLUGINS, PRODUCT_ADMIN, design handoff
.github/workflows/               CI, staging and production deploy
```

## Why this root

The repo root mirrors the WordPress root, but a whitelist `.gitignore` tracks only the paths above. Benefits: the theme and plugin sit at their real `wp-content/...` paths (no symlink tricks in Studio, Local, wp-env or Docker), deploys rsync those same paths, and nothing else can be committed by accident. WordPress core is never vendored.

## Quick start (any environment)

1. Get a WordPress install (PHP 8.1+, WordPress 6.6+) with WooCommerce support: WordPress Studio, Local, `wp-env`, or Docker (see `docs/ARCHITECTURE.md` > Local development).
2. Clone this repo **into the WordPress root** (or copy its tracked folders there).
3. `composer install` installs the free plugins (WooCommerce, Fluent Forms, MailPoet, Stripe, PayPal) into `wp-content/plugins/`.
4. Install premium plugins by hand: `docs/PREMIUM_PLUGINS.md`.
5. `scripts/setup` (idempotent: activates theme and plugins, creates pages, categories, attributes, forms, option defaults).
6. Optional, never on production: `scripts/seed` for sample products, `scripts/seed purge` to remove them.

Quality: `scripts/lint` (PHP syntax and, after `composer install`, WordPress Coding Standards).

## Rules

- Code moves through git. Content, orders and customers never do.
- Secrets never go in git (see `docs/DEPLOYMENT.md` > Configuration).
- Option keys, meta keys and hook names are a contract with existing data. Do not rename them.
