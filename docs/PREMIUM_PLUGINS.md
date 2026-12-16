# Premium plugins and licences

Premium plugin files are **never committed** (licence terms, and they update themselves). They are installed by hand on each environment. Free plugins are in `composer.json` (wpackagist).

| Plugin | Free/Premium | Used for | Install method | Licence holder |
|---|---|---|---|---|
| YayCurrency (Pro features if used) | free core from wordpress.org; Pro is paid | multi-currency USD/CAD/EUR, converts shipping and coupon thresholds | wp-admin > Plugins > Upload, or `wp plugin install <zip>` on each server; the free version also installs with `wp plugin install yaycurrency` | TODO: client or agency account |
| WooCommerce, Fluent Forms, Stripe, PayPal Payments | free | shop, forms (including the newsletter signup), payments | `composer install` | n/a |
| Fluent Forms Pro / Turnstile integration (if needed) | optional | spam protection, advanced fields | upload zip | TODO |
| SMTP plugin (FluentSMTP is free) | free | mail delivery | wp-admin | n/a |

## Rules
1. The licence must belong to the **client** (or a shared agency account the client can take over), not a developer's personal account.
2. Keep each premium zip and licence key in the team password manager, not in git, chat or CI variables that outsiders can read.
3. `scripts/setup` only activates a plugin that is already installed and prints a warning for missing ones.
4. The deploy never deletes plugins it does not own (`rsync --delete` is limited to the theme, `odontic-core` and composer-managed plugins).
5. Update premium plugins in wp-admin on staging first, test, then production.
