# Newsletter signup (Fluent Forms, free)

The footer band holds the Fluent Forms form **"Newsletter signup", ID 7**. It uses only the free Fluent Forms plugin. Nothing in it needs Pro.

## How it works

- Created by `scripts/content/forms/newsletter.php` (run from `scripts/setup`). The script is idempotent: it creates form 7 only when ID 7 is missing and never overwrites a form or its entries.
- Fields (names are stable, do not rename them): `email` (required, email check) and `consent` (required checkbox). The submit button is "Subscribe". No name field.
- Spam protection: the Fluent Forms honeypot (global setting, enabled by the script only when it was never set). Turnstile is not set up on this site, so the form does not use it. Add the Turnstile keys under Fluent Forms > Global Settings > Security, then enable it for the form (Settings & Integrations > Security & Validation).
- Submitting with JavaScript is AJAX with inline messages. Without JavaScript, `odontic-core/inc/newsletter.php` handles the plain POST, redirects to `/?odt_nl=ok#newsletter` and prints a status line above the form.
- Every signup is stored as an entry (Fluent Forms > Entries). One admin notification is sent to the site admin email (`{wp.admin_email}`, the WordPress Settings > General address). There is **no** confirmation email to the subscriber.
- The form is placed by `parts/footer.html` through the Fluent Forms block (`"formId":"7"`).

## What is free and what is Pro in Fluent Forms

Checked on this install (Fluent Forms 7.0.1, no Pro): form > Settings & Integrations > Integrations > Add New Integration lists exactly two modules.

| Capability | Free | Pro |
|---|---|---|
| Stored entries, entry list, notes, read/unread | yes | |
| Export entries as CSV, XLSX, ODS or JSON | yes | |
| Email notifications, honeypot, consent (GDPR) field | yes | |
| Mailchimp integration | yes | |
| Slack integration | yes | |
| Webhooks, Zapier, other CRMs and email-marketing modules (ActiveCampaign, HubSpot, Brevo, MailerLite, ConvertKit, GetResponse, Zoho and similar) | | yes |
| SMS and payment modules | | yes |

The Fluent Forms screen itself says: "Fluent Forms Pro has tons of integrations ... integrate them easily with Zapier." Anything not listed as free above needs Pro. If the client picks a CRM, check its exact module name on the Integrations screen after upgrading, because Fluent Forms adds modules over time.

FluentCRM (a separate plugin) and the Fluent Forms feed it adds were not installed or tested here, so treat them as unverified until tried.

## Connecting a CRM later (nothing is connected now)

Free route: Mailchimp.

1. Fluent Forms > Global Settings > Integrations > Mailchimp: paste the Mailchimp API key and save.
2. Fluent Forms > Forms > "Newsletter signup" (ID 7) > Settings & Integrations > Integrations > Add New Integration > Mailchimp.
3. Choose the audience. Map "Email" to `{inputs.email}`. Leave other merge fields empty.
4. Set the status you want in Mailchimp (use **Pending** if Mailchimp should send its own double opt-in email, which also gives a proper unsubscribe link).
5. Save, submit one test entry, and check it in Mailchimp. Delete the test contact.

Pro route (Zapier, Webhook or a native module): install and activate Fluent Forms Pro (licence held by the client), then repeat step 2 with the module, mapping `email` and `consent`. Send `consent` as a boolean-style value ("on") plus the entry date, so the CRM holds the record of consent.

Existing entries are not pushed automatically. Export them (Entries > Export > CSV) and import the file into the CRM, only for entries with `consent` = on.

## Consent record and unsubscribes

Until a CRM is connected, unsubscribes and marketing emails are handled manually. The consent checkbox and the stored entry (with its date) are the record of consent. See `docs/PRE_LAUNCH.md` for the launch decision and `docs/PRODUCT_ADMIN.md` for day-to-day handling.
