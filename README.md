![Keron Rose – Service Concierge](cover.svg)

# Digipreneur Service Concierge

**Version 3.0.0** · Create a guided quote on your WordPress site. Visitors can compare services, edit their brief and see an estimate before sharing contact details.

[Download the WordPress ZIP](./digipreneur-service-concierge.zip?raw=true) · [See the original implementation](https://keronrose.com/get-a-quote/)

## Install the quotation workflow

1. Test on staging with WordPress 6.0+, PHP 8.1+ and mbstring. Back up before upgrading. Use Plugins → Add Plugin → Upload Plugin and activate the named ZIP. Use a single installation per site. Do not activate alongside the original bespoke plugin.
2. Create a top-level page with the slug **get-a-quote** and add **[kr_concierge]** in a Shortcode block. Use HTTPS, pretty permalinks and a theme with header and footer templates. Exclude this page from caching, analytics and session recording.
3. Open **Concierge** to review USD rates, package inclusions and scope charges. The sample catalog is for a digital consultancy. Edit the catalog in quotation.php and corresponding routes in journey.js before offering different services.
4. Set a public business mailbox via the dpsc_contact_email filter. The default is the WordPress administration email and appears on the page. Configure outbound mail and verify delivery with a test address.
5. Test a private request, issue a revision, and check the customer's response and the Reporting screen before publishing.

## What changed

- Eight starting paths, editable selections, responsive layout and separate one-time and monthly amounts. TTD and JMD figures are indicative when exchange rates are available.
- Website and social comparisons each cover the customer plus four distinct competitors. Website benchmarking requires a separate fee review. Social research supports one or two platforms.
- Private links, 14-day quotes, revisions, acceptance, changes, decline, notes, expiry controls and reporting. Deposits on manually issued quotes are invoiced separately.
- Use browser print to save a PDF. Server PDF generation requires the compatible WPO IPS bundled Dompdf class.

## Optional integrations and privacy

Payments are off by default. The adapter targets a connected live WooCommerce PayPal Payments configuration and requires DPSC_ENABLE_PAYPAL set to true. Review the adapter, merchant, event delivery and reconciliation independently before enabling live transactions. This package has no sandbox switch. The original site’s booking integration is excluded.

CRM sync needs a compatible Hubwoo connection and matching sales pipeline. Reminders use WP-Cron on days 2, 7 and 12. Both require administrator enablement and visitor opt-in. Pause reminders when a conversation starts. Exchange rates use open.er-api.com. Review privacy disclosures, retention and third-party transfers before use. Private links grant access to their holders. Restrict admin access, protect backups, and remove test data. Deactivation preserves records.

## Existing service finder

The original shortcode and its saved routes remain available independently. Its simpler enquiry form has no checkout.

Place [digipreneur_concierge] in a Shortcode block. Under Settings → Service finder, enter one route per line. For example

    Grow online sales|Store review|Where are shoppers dropping out?
    Train my team|Workshop|What should your team be able to do?

The visitor chooses a goal and sees the matching service and a specific follow-up question. The server looks up the route again before saving a private service request. Administrators can review, edit and trash requests under Service requests. Email contains an admin link. It does not include the brief.

## Data handling

WordPress stores the name, email, prompt, response and consent with the request. Only grant manage_options to trusted users. Include this processing in your privacy notice. Set a deletion schedule and empty the trash. Deactivation preserves requests. A honeypot and a one-minute throttle keyed by a hashed network address reduce repeated submissions. Shared networks may trigger this limit. Exclude the form and confirmation from full-page caching.

## Staging check

Submit a test from a signed-out browser. Check the matching route and admin notification. Verify subscribers cannot read the record, an altered route fails and the same address is throttled. Delete the test. 

## Credits

Built by [Keron Rose](https://keronrose.com/) with AI-assisted development. [More projects](https://github.com/keronrose) · [Website case study](https://github.com/keronrose/keronrose-website)

Code is GPL-2.0-or-later. Screenshots, branding and third-party material are shown for reference and excluded from the code license.
