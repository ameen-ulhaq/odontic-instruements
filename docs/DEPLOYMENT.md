# Deployment

Managed hosting suggestion: WordPress.com or Pressable. The pipeline works on any host with SSH.

## Principles
- Code moves through git. **Content, orders and customers never do.** Deploys never touch `uploads/`, the database content or `wp-config.php`.
- Everything host specific is a variable (below). Replace each `TODO`.
- Two deploy options. Pick one per environment:

| | A. Plain rsync (`scripts/deploy-rsync`) | B. Symlink releases (`scripts/deploy-release`, `scripts/rollback`) |
|---|---|---|
| Needs | SSH + rsync | SSH + rsync + a filesystem layout you control (VPS, dedicated, some managed hosts) |
| Rollback | redeploy a previous commit (re-run CI) | instant: switch the `current` symlink back |
| Downtime | seconds of mixed files during the sync | none (atomic symlink switch) |
| Recommended for | **shared or managed hosting** | **VPS** |

Option B layout (one-time setup on the server): `$BASE/releases/<id>/`, `$BASE/current -> releases/<id>`, and in `$WP_PATH/wp-content` the symlinks `themes/odontic -> $BASE/current/wp-content/themes/odontic`, `plugins/odontic-core -> $BASE/current/wp-content/plugins/odontic-core`, plus one symlink per composer plugin (woocommerce, fluentform, mailpoet, woocommerce-gateway-stripe, woocommerce-paypal-payments). Premium plugins stay as real folders.

## Variables (GitHub > Settings > Environments > staging / production)

| Name | Type | Example | Status |
|---|---|---|---|
| `SSH_PRIVATE_KEY` | secret | deploy-only key | TODO |
| `SSH_HOST` | variable | `staging.example.com` | TODO |
| `SSH_USER` | variable | `deploy` | TODO |
| `SSH_PORT` | variable | `22` | TODO |
| `WP_PATH` | variable | `/var/www/staging` | TODO |
| `WP_CLI` | variable | `/usr/local/bin/wp` | TODO |
| `PHP_BIN` | variable | `php8.2` (optional) | TODO |
| `STAGING_BASIC_USER` | secret (staging only) | any user name | TODO |
| `STAGING_BASIC_PASS` | secret (staging only) | long random password | TODO |
| `BASE` (option B) | variable | `/var/www/odontic` | TODO |

Production uses the same names in the `production` environment, with **Required reviewers** (manual approval). The production workflow is `workflow_dispatch` only and refuses to run from any branch but `main`.

## Configuration (never in git)

Secrets go in `wp-config.php` (outside git) or in server environment variables. Production example:

```php
define( 'WP_ENVIRONMENT_TYPE', 'production' );   // staging: 'staging'; local: 'local'
define( 'WP_DEBUG', false );
define( 'WP_DEBUG_LOG', false );
define( 'DISALLOW_FILE_EDIT', true );
define( 'FORCE_SSL_ADMIN', true );
if ( isset( $_SERVER['HTTP_X_FORWARDED_PROTO'] ) && 'https' === $_SERVER['HTTP_X_FORWARDED_PROTO'] ) { $_SERVER['HTTPS'] = 'on'; }
define( 'WP_AUTO_UPDATE_CORE', 'minor' );
// Salts: unique per environment, from https://api.wordpress.org/secret-key/1.1/salt/
// Third-party credentials from the environment, never literals in committed files:
define( 'ODONTIC_STRIPE_SECRET', getenv( 'ODONTIC_STRIPE_SECRET' ) );
define( 'ODONTIC_SMTP_PASS', getenv( 'ODONTIC_SMTP_PASS' ) );
define( 'ODONTIC_TURNSTILE_SECRET', getenv( 'ODONTIC_TURNSTILE_SECRET' ) );
define( 'ODONTIC_FX_SOURCE_KEY', getenv( 'ODONTIC_FX_SOURCE_KEY' ) );
```

The `ODONTIC_*` constants are a naming convention only: nothing in the code reads them yet. Stripe, PayPal, the SMTP plugin, Turnstile (Fluent Forms) and the YayCurrency FX source read their own settings, so on production enter live keys in wp-admin on that server only, or wire the constants into those plugins' filters before launch (TODO). Because live keys then sit in the production database, never copy that database down without anonymising and removing the gateway options.

Automatic updates: WordPress minor releases automatic. Major core, WooCommerce and other plugin updates are applied on staging first, then production.

## Uploads
- Not in git, not deployed. After launch production is the source of truth.
- Down-sync for staging/local: `rsync -az --exclude='wc-logs/' --exclude='woocommerce_uploads/' --exclude='fluentform/' --exclude='*.zip' --exclude='*.sql' prod:<WP_PATH>/wp-content/uploads/ ./wp-content/uploads/`.
- Never rsync uploads **up** over a live shop. Before launch only, a single one-way push from staging is fine.

## Database rules
1. Code goes up through git; the database never goes up once the shop is live.
2. **Before launch:** a local or staging database may seed production once, after `scripts/seed purge`, URL replacement and the PRE_LAUNCH list.
3. **After launch:** data flows down only (production to staging to local):
   ```
   wp db export prod.sql                 # on production
   wp db import prod.sql                 # on the copy
   wp search-replace 'https://shop.example.com' 'https://staging.example.com' --all-tables --skip-columns=guid
   scripts/anonymise                     # on every non-production copy
   ```
4. **Anonymise customers and orders on non-production copies** (`scripts/anonymise`: replaces names, emails, phones, addresses and order notes, removes payment gateway keys, blocks outgoing mail, sets `blog_public=0`). Without it, treat the copy as personal data.
5. Never push a local database over a live shop. Never run `wp db import` or `wp db reset` on production except for a documented restore.
6. Staging: `blog_public=0`, noindex header, basic auth, payment gateways in test mode (see Staging protection).
7. Studio uses SQLite, servers use MySQL/MariaDB: move data with `wp export`/WXR or a `site_export` .sql for a MySQL host, not by copying `.ht.sqlite`.

## Staging protection
Staging must never be indexed or publicly browsable (it holds copies of the shop and, until anonymised, customer data). Three layers, all applied by `scripts/staging-lock on`:
1. **Search engines discouraged:** `blog_public = 0`.
2. **`X-Robots-Tag: noindex, nofollow`** on every response. `odontic-core` sends it on every environment that is not `production`, so it needs no setup and disappears by itself when `WP_ENVIRONMENT_TYPE=production`.
3. **HTTP basic auth in front of the whole site.** `scripts/staging-lock on` reads `STAGING_USER` and `STAGING_PASS` from the environment, stores the user and a password *hash* as constants (`ODONTIC_STAGING_USER`, `ODONTIC_STAGING_PASS_HASH`) in the server's `wp-config.php`, and `odontic-core` then asks for the login. The gate only runs when `WP_ENVIRONMENT_TYPE` is `staging`. WP-CLI, cron and `wc-api` webhooks are exempt so staging still works.
   - The staging workflow runs it after every deploy. The credentials are the GitHub secrets `STAGING_BASIC_USER` and `STAGING_BASIC_PASS` and travel over SSH stdin, never on a command line or in the repo.
   - Alternative if the host offers it: server-level basic auth (`.htpasswd` outside the web root, kept on the server). It protects static files too. If you use it, the PHP gate can stay off by not setting the secrets.
   - Commands: `scripts/staging-lock status`, `scripts/staging-lock on`, `scripts/staging-lock off`. It exits with "Refusing to run on production." on production.

Test the lock: `curl -I https://staging.example.com/` returns `401` without credentials and the `X-Robots-Tag` header; with `-u user:pass` it returns `200`.

**At launch:** production has no lock (its own `wp-config.php`). If production was seeded from a staging database, `blog_public` is still `0`: set it to `1` and confirm (PRE_LAUNCH).

## Backups and rollback
- Daily database and weekly files backups at the host (or a backup plugin), kept off-server. Restore tested before launch and every quarter.
- Before each production release: `wp db export /backups/pre-release-$(date +%F).sql`.
- Code rollback: option B `scripts/rollback`; option A re-run the previous commit's workflow or `git revert` and redeploy.
- Restoring a database backup loses orders placed after it; reconcile with Stripe and PayPal.

## Step by step

### First staging deploy
1. Provision staging (WordPress, PHP 8.1+, MySQL/MariaDB, HTTPS); `wp-config.php` with `WP_ENVIRONMENT_TYPE=staging`.
2. Install WP-CLI; check `wp --info` over SSH.
3. Create a deploy user and key; public key on the server, private key in GitHub as `SSH_PRIVATE_KEY`; fill the variables.
4. Install premium plugins by hand (PREMIUM_PLUGINS.md).
5. Push the `staging` branch. The workflow lints, builds, rsyncs, then runs `scripts/post-deploy`: `core update-db`, `scripts/setup` (activates plugins, creates missing content), rewrite flush, cache flush.
6. Optional sample data: `scripts/seed` (staging only). Check Home, Shop, a product, cart, checkout, Categories.
7. Configure YayCurrency, shipping, Stripe/PayPal in test mode.

### First production deploy
1. Finish PRE_LAUNCH.md on staging.
2. Provision production with `WP_ENVIRONMENT_TYPE=production` and the config above; create the GitHub `production` environment with required reviewers.
3. Content: either a one-time DB + uploads push from staging (before launch only; `scripts/seed purge` and `wp search-replace` first) or enter real content in wp-admin.
4. Run the **Deploy production** workflow and approve. `scripts/setup` creates what is missing and never overwrites content.
5. Smoke test with a low-value real order and refund it. Allow search engines.

### Later releases
1. PR into `main`; CI (`scripts/lint`) green.
2. Merge or push to `staging`; verify.
3. Back up the DB, run the production workflow, approve. Check Home, a product, cart, checkout.

### Rollback
- Option B: `SSH_HOST=... SSH_USER=... BASE=... WP_PATH=... scripts/rollback` (optional `TARGET=<release id>`).
- Option A: redeploy the previous commit. If data changed shape (none so far), restore the pre-release DB backup too.

### Database and uploads sync
Down only, as in "Database rules" and "Uploads". Run `search-replace` and `scripts/anonymise` before anyone opens a copy.

## Open questions
1. Hosting provider and plan (WordPress.com or Pressable suggested)?
2. SSH access, and is WP-CLI installed (path)?
3. PHP and MySQL/MariaDB versions for staging and production?
4. Staging domain?
5. Can the host do symlink releases (B) or only rsync (A)?
6. Who holds the premium plugin licences and pays renewals?
7. SMTP/transactional provider and sender domain (SPF/DKIM)?
8. Who owns the Stripe, PayPal and Cloudflare (Turnstile) accounts?
9. Backup provider and retention?
