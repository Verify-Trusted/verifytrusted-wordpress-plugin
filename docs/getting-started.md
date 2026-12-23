# Getting started

You need a VerifyTrusted account with at least one review.

## Add your reviews

1. Install and activate the plugin
2. Edit a page and add the **Review Cards** block

The block looks for a company at your site's address. If VerifyTrusted knows you by another one, type it under **Company website** in the block's settings, and press Enter. For a branch with its own reviews, include its path, such as `example.com/branches/london`.

Without the block editor, use the shortcode instead: `[verify_trusted_cards]`, or `[verify_trusted_cards company="example.com"]`.

## If your reviews don't appear

Visitors never see an error. Sign in and look at the page, or open the block in the editor, and it tells you what's wrong.

- **"VerifyTrusted has no company at…"**: check the address against the one in your VerifyTrusted account
- **"VerifyTrusted couldn't be reached"**: wait a minute and try again. If it carries on, look at **Settings > VerifyTrusted**. Some web hosts block outgoing requests. If yours does, paste the script from your VerifyTrusted account into a Custom HTML block instead

## If your reviews are out of date

Your site keeps a copy of your reviews and refreshes it every four hours. You can change that, or refresh straight away, at **Settings > VerifyTrusted**. If your site has a page cache, clear that too.

## Updating from version 1

Pages that use `[verify_trusted_reviews]` stay as they are, and there is nothing to set up. The settings page has moved to **Settings > VerifyTrusted**.
