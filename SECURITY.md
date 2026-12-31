# Security policy

## Reporting a vulnerability

**Please don't report a vulnerability in a public GitHub issue.**

Use GitHub's private form: [Report a vulnerability](https://github.com/Verify-Trusted/verifytrusted-wordpress-plugin/security/advisories/new).
If you can't use GitHub, email `info@verifytrusted.com`.

Please include:

- the version you tested, and the WordPress and PHP versions
- a small script or set of steps that reproduces the problem, and what happened when you ran it
- what an attacker could do with it, and what they'd need first (logged out, an editor, a public review)
- anything you haven't confirmed

Reports prepared with AI tools are welcome if you've run the reproduction yourself.

## What counts

This plugin puts text written by the public on your pages, and makes requests from your server, so these are the reports we're most interested in:

- a review, or anything else VerifyTrusted sends, that runs a script or a shortcode on a page
- a way to make the site send requests to an address that isn't VerifyTrusted's
- a visitor, or a user without permission, changing the plugin's settings or refreshing its data
- an ability or REST route that gives away more than the user asking is allowed to see
- a block or shortcode option that adds unsafe HTML or CSS to a page

A missing or out-of-date review isn't a vulnerability, and nor is what a review says. Please open an [ordinary issue](https://github.com/Verify-Trusted/verifytrusted-wordpress-plugin/issues) for a problem with the plugin.

## What happens next

We'll try to reproduce the problem and tell you what we find. If it's confirmed, we'll release a fix, then publish a GitHub security advisory. Please keep the details private until then. We'll credit you in the advisory and the changelog unless you'd rather we didn't.

We decide case by case whether to request a CVE. There's no bug bounty.

## Supported versions

Fixes go into a new release of the latest version. Older versions aren't patched, so please check that the problem is still there in the latest release.
