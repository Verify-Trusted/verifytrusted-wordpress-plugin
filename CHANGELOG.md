# Changelog

All notable changes to the Verify Trusted Reviews plugin are documented here.

---

## [Unreleased]

### Added

- **Choose which review sites Review Totals shows.** Tick them in the block's settings, or use `sources` in the `[verifytrusted_totals]` shortcode. With none chosen, all of them show, as before.
- For AI agents, `verifytrusted/get-company` gives each review site a `totals_value` to use in that option.

### Changed

- **The cards in Review Totals have a clearer design:** a large number of reviews and, when links are on, a link along the bottom of each card. All the cards are the same height.
- **Trustpilot's card** shows its name in green instead of its logo.

---

## [2.0.0] - 2026-12-31

The plugin has been rebuilt. Your settings and the `[verify_trusted_reviews]` shortcode carry on working. Versions 1.5.x were development versions and weren't published on WordPress.org.

### Added

- **Review Cards, Review Totals and Trust Seal blocks.** They use your site's address to find your company, or you can type another one.
- Shortcodes for the same three: `[verifytrusted_cards]`, `[verifytrusted_totals]` and `[verifytrusted_seal]`.
- **AI agents can add the blocks.** Three abilities for the WordPress Abilities API look up a company, list the blocks' options, and build a block's markup. They don't change any content. The `verifytrusted_abilities_enabled` filter turns them off.
- `[verify_trusted_reviews]` takes an optional `company`.
- Support for companies held on more than one VerifyTrusted server.
- The settings page lists the companies your site has stored, with a button to refresh them, and says when VerifyTrusted can't be reached.
- Optional links to your reputation page, from the overall rating and the trust seal, and to your page on each review site. They are off until you turn them on. We recommend turning them on: links to your reputation page help search engines find it.
- A setting for how often reviews are refreshed.
- A Settings link on the Plugins screen.
- German, French and British English translations of all the new text.

### Changed

- **Requires WordPress 6.9 and PHP 8.3.** Version 1.4.0 required WordPress 6.0 and PHP 8.1.
- The settings page is now under Settings > VerifyTrusted. The old address redirects to it.
- Deleting the plugin keeps its data, unless the new setting to delete it is ticked. Version 1.4.0 always deleted it.

### Deprecated

- `vtrust_simple_widget_html()`, from version 1. Version 1.4.0 left it out, which stopped pages whose theme calls it. It works again, but use `[verify_trusted_reviews]` or the Review Cards block instead.

### Removed

- The 1.4.0 source code. It remains available under the `v1.4.0` tag.

---

## [1.4.0] - 2026-07-14

### Added

- Front-end `[verify_trusted_reviews]` shortcode (loader mode), rebuilt for the new API.
- Loader.js injection built from the resolved admin host, so the `verifytrusted_api_hosts` environment filter is respected on the front end.
- `verifytrusted_loader_src` filter to override the loader.js source URL.
- `verifytrusted_widget_container_classes` filter carried forward from v1.
- Automatic one-time migration of the company domain from the legacy v1 option (`vt_profile_domain`), driven by option state and triggering widget discovery so the widget works without a manual re-save.

### Fixed

- Company profile sync failed for domains with a branch path (e.g. `example.com/branches/london`). The full domain-and-path value was URL-encoded as a single segment, turning `/` into `%2F` and causing a 404. Path segments are now encoded individually so slashes are preserved.

---

## [1.3.0] - 2026-03-07

### Added

- New API client for the rebuilt Verify Trusted Fastify API.
- Auto-discovery of widget UUID and trust seal UUID from company domain.
- Company profile caching with timestamp for admin display and TTL refresh.
- Widget and trust seal preview on the admin settings page.
- Diagnostics table showing hosts, UUIDs, company info, and environment.
- Overridable API/admin hosts via the `verifytrusted_api_hosts` filter.
- Reset Company Data button to clear all stored company data.
- PHPCS configuration and full compliance.

### Changed

- Settings page rebuilt using the WordPress Settings API.
- Company domain is now the only user input; widget UUID is auto-discovered.

---

## [1.2.0] - 2026-03-07

### Changed

- Archived v1 codebase to `archive/v1/`.
- New plugin bootstrap for v2 development against the rebuilt Verify Trusted API.

---

## [1.1.0] - 2025-11-13

### Added

- New option when configuring the review profile domain to include a URL path. Useful for per-branch reviews on Verify Trusted (e.g. `example.com/branches/london` and `example.com/branches/new-york`).

---

## [1.0.2] - 2025-10-21

### Fixed

- Fixed an issue capturing the on-boarding domain after a successful sign-up.

---

## [1.0.1] - 2025-10-11

### Changed

- Changed how the inline widget loader script is rendered, using `wp_print_inline_script_tag()` instead of `wp_kses()`.

### Updated

- Updated the README to include more information about the external Verify Trusted API connection.

---

## [1.0.0] - 2025-09-21

### Added

- Initial release.
- Connect to Verify Trusted by entering your company domain.
- In-plugin account sign-up for new users.
- `[verify_trusted_reviews]` shortcode to embed the reviews widget.
- `vtrust_simple_widget_html()` PHP function for template usage.
- Admin page with live widget preview.
- Click-to-copy shortcode helper.
- Style override system with colour pickers and font controls.
- Dark mode toggle for admin widget preview.
- API response caching with 4-hour TTL.
- Translation-ready with `.pot` file.
