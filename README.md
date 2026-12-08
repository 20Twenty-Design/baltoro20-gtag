# Baltoro20 Analytics

WordPress plugin that adds the Google tag (gtag.js) for GA4 (`G-`), Google Ads (`AW-`), Floodlight (`DC-`) and Google tag (`GT-`) IDs, with Consent Mode v2. Updates itself from GitHub Releases.

## Install on a client site

Download `baltoro20-gtag.zip` from the [latest release](https://github.com/20Twenty-Design/baltoro20-gtag/releases/latest), then go to **Plugins > Add New > Upload Plugin**. Configure it in **Settings > Analytics**.

Do not use GitHub's "Source code (zip)". It has the wrong folder name and is missing `vendor/`.

## Features

- Several tag IDs, each with its own `gtag('config', ...)` call
- Consent Mode v2 defaults: off, denied everywhere, denied only in EEA/UK/CH, or granted
- `ads_data_redaction` and `url_passthrough`
- Cross-domain linker
- Skip tracking for chosen user roles (administrators by default)
- Event tracking with data attributes:
  ```html
  <a href="/contact" data-gtag-event="generate_lead" data-gtag-location="header">Contact</a>
  <form data-gtag-event="conversion" data-gtag-send-to="AW-123456789/AbCdEf">...</form>
  ```
- Filters: `baltoro20_gtag_should_output`, `baltoro20_gtag_config`, `baltoro20_gtag_inline_lines`

## Development

```bash
composer install
```

## Releasing an update

```bash
bin/release.sh 1.0.1
```

The script bumps the version, commits, tags `v1.0.1` and pushes. GitHub Actions checks that the tag matches the version, builds `baltoro20-gtag.zip` (with `vendor/`) and publishes the release. Sites see the update within about 12 hours, or right away with **Check for updates** on the Plugins screen.

If a host hits GitHub's API rate limit, add a read-only token in that site's `wp-config.php`:

```php
define( 'BALTORO20_GTAG_GITHUB_TOKEN', 'github_pat_...' );
```
