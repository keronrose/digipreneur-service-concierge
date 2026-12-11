![Keron Rose – Service Concierge](cover.svg)

# Digipreneur Service Concierge

A guided WordPress service finder with configurable questions, quote requests, email notifications and a private lead desk.

[Download the ZIP](./digipreneur-service-concierge.zip?raw=true) · [View the original site](https://keronrose.com/get-a-quote/)

**Developer preview v0.1.0** · Reusable edition adapted from KeronRose.com. Test in staging before deployment. For WordPress 6.0+ and PHP 7.4+, use Plugins → Add Plugin → Upload Plugin, select the named ZIP and activate it. Use a modern browser.

![Digipreneur Service Concierge design](screenshot.jpg)

Original KeronRose.com design. The public edition uses your own content and theme.

## Start with a goal

Place [digipreneur_concierge] in a Shortcode block. Under Settings → Service finder, enter one route per line. For example

    Grow online sales|Store review|Where are shoppers dropping out?
    Train my team|Workshop|What should your team be able to do?

The visitor chooses a goal and sees the matching service and a specific follow-up question. The server looks up the route again before saving a private service request. Administrators can review, edit and trash requests under Service requests. Email contains an admin link. It does not include the brief.

## Data handling

WordPress stores the name, email, prompt, response and consent with the request. Only grant manage_options to trusted users. Include this processing in your privacy notice. Set a deletion schedule and empty the trash. Deactivation preserves requests. A honeypot and a one-minute throttle keyed by a hashed network address reduce repeated submissions. Shared networks may trigger this limit. Exclude the form and confirmation from full-page caching.

## Staging check

Submit a test from a signed-out browser. Check the matching route and admin notification. Verify subscribers cannot read the record, an altered route fails and the same address is throttled. Delete the test. This edition omits automated pricing and payment.

## Credits

Built by [Keron Rose](https://keronrose.com/) with AI-assisted development. [More projects](https://github.com/keronrose) · [Website case study](https://github.com/keronrose/keronrose-website)

Code is GPL-2.0-or-later. Screenshots, branding and third-party material are shown for reference and excluded from the code license.
