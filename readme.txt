=== Verify Trusted Reviews ===
Contributors: verifytrusted
Tags: reviews, testimonials, google reviews, ratings, trust
Requires at least: 6.9
Tested up to: 7.2
Requires PHP: 8.3
Stable tag: 2.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Show your VerifyTrusted reviews from Google, Facebook, Trustpilot and more, as blocks or shortcodes.

== Description ==

[VerifyTrusted](https://www.verifytrusted.com/) collects your company's reviews from Google, Facebook, Trustpilot and other sites in one place. This plugin puts them on your WordPress site.

You need a VerifyTrusted account.

= Blocks =

* **Review Cards:** your reviews, as a carousel, grid or list.
* **Review Totals:** how many reviews you have on each review site.
* **Trust Seal:** your VerifyTrusted badge.

Add a block and it finds your company from your site's address. If VerifyTrusted knows you by another address, type it in the block's settings. Each block has a shortcode too.

= Made to fit your site =

* Cards use your theme's font and colours. You can change colours, sizes, borders and spacing for each block.
* Choose how many reviews to show, their order, and which review sites they come from.
* Your site keeps its own copy of your reviews, so visitors don't wait for them. If VerifyTrusted can't be reached, the last copy stays on your pages.
* The plugin sets no cookies.

= Links to your reputation page =

The overall rating and the trust seal can link to your reputation page, where visitors can read all of your reviews. Review Totals can link to your page on each review site. These links are off until you turn them on in the block's settings. We recommend them: links to your reputation page help search engines find it.

= Ready for AI agents =

An AI agent working on your site can look up your company, see each block's options and get the right block to add, through the WordPress Abilities API. Developers can turn this off with a filter.

= Updating from version 1 =

The `[verify_trusted_reviews]` shortcode still works, and there is nothing to set up again.

== Installation ==

1. Go to **Plugins > Add New**, search for **Verify Trusted Reviews**, then install and activate it.
2. Edit a page and add the **Review Cards** block.
3. If your reviews don't appear, type your company's website in the block's settings.

== Frequently Asked Questions ==

= Do I need a VerifyTrusted account? =

Yes. Create one at [verifytrusted.com](https://www.verifytrusted.com/). The plugin shows the reviews VerifyTrusted has collected for you. It doesn't collect reviews itself.

= Why does it say VerifyTrusted has no company at my address? =

Your company may be under another address. Check it in your VerifyTrusted account, and type it in the block's settings. If a branch has its own reviews, include its path, such as `example.com/branches/london`.

= My reviews are out of date =

Your site refreshes its copy every four hours. You can change that, or refresh straight away, at **Settings > VerifyTrusted**. If your site has a page cache, clear that too.

= Why are there no stars for Trustpilot or Facebook? =

Trustpilot doesn't allow its score or stars to be shown elsewhere, so only the number of reviews appears. Facebook reviews recommend a company or don't, so they show a thumb instead of stars.

= Can I use the blocks without the block editor? =

Yes, with shortcodes: `[verifytrusted_cards]`, `[verifytrusted_totals]` and `[verifytrusted_seal]`. Add a company like this: `[verifytrusted_cards company="example.com"]`.

== External services ==

This plugin gets your reviews from VerifyTrusted, the service that collects them. It uses these servers:

* **www.verifytrusted.com:** your site fetches a list of VerifyTrusted's servers about once a week. No information about you or your visitors is sent.
* **api.verifytrusted.com, and any other server on that list:** your site sends your company's website address to find your company, then fetches your reviews, totals and trust seal. This happens when you add a block, and each time your site refreshes its copy. Visitors' browsers load review site logos and your trust seal from here.
* **admin.verifytrusted.com:** only on pages that use the `[verify_trusted_reviews]` shortcode. Visitors' browsers load VerifyTrusted's script from here, and the script fetches your reviews from VerifyTrusted.

As with any request, the server receives the IP address of whoever makes it: your site, or your visitor's browser.

VerifyTrusted's [terms of service](https://www.verifytrusted.com/terms-and-conditions) and [privacy policy](https://www.verifytrusted.com/privacy).

**Reviewers' photos** load in your visitors' browsers from the site the review came from. For Google reviews that is googleusercontent.com, run by Google ([terms](https://policies.google.com/terms), [privacy policy](https://policies.google.com/privacy)). To avoid this, turn off **Use photos** in the block's settings, and initials are shown instead.

== Changelog ==

= 2.0.0 =
The plugin has been rebuilt. Your settings and the `[verify_trusted_reviews]` shortcode carry on working.

* Added: Review Cards, Review Totals and Trust Seal blocks, with a shortcode for each.
* Added: your site keeps its own copy of your reviews, so visitors don't wait for them. You choose how often it refreshes.
* Added: optional links to your reputation page and to each review site. They are off until you turn them on.
* Added: abilities for AI agents, through the WordPress Abilities API.
* Added: the `[verify_trusted_reviews]` shortcode takes an optional `company`.
* Changed: needs WordPress 6.9 and PHP 8.3.
* Changed: the settings page is now under Settings > VerifyTrusted.
* Changed: deleting the plugin keeps its data, unless you tick the new setting to delete it.
* Fixed: themes that call version 1's `vtrust_simple_widget_html()` work again. The function is deprecated.

= 1.4.0 =
* Added: front-end `[verify_trusted_reviews]` shortcode (loader mode), rebuilt for the new API.
* Added: `verifytrusted_loader_src` filter to override the loader.js source URL.
* Added: `verifytrusted_widget_container_classes` filter (carried forward from v1).
* Added: automatic one-time migration of your company domain from the previous plugin version — no reconfiguration needed after updating.
* Fixed: company sync failed for domains with a branch path (e.g. `example.com/branches/london`) because the path was URL-encoded as a single segment. Path segments are now encoded individually.

= 1.3.0 =
* Added: new API client, settings page rebuilt on the WordPress Settings API, and admin widget/trust-seal preview with a diagnostics panel.
* Added: environment switching via the `verifytrusted_api_hosts` filter.

= 1.1.0 =
* Added: support for domain + path profiles (per-branch reviews).

= 1.0.0 =
* Initial release: connect by domain and embed the reviews widget via shortcode.

== Upgrade Notice ==

= 2.0.0 =
Rebuilt, with new blocks for your reviews. Needs WordPress 6.9 and PHP 8.3. Your settings and shortcode carry on working.

= 1.4.0 =
Rebuilt front-end shortcode and a fix for branch/per-location accounts. Recommended for all users.
