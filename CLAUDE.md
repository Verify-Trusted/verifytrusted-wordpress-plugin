# CLAUDE.md

Repository: public
Follows the headwall-wp-plugin skill. Load it before working on this plugin; this file holds
only what is specific to VerifyTrusted.

## Project tracking

This repo is tracked in HISP Projects, project 54. Use the `hisp-projects` skill: read the bundle at
the start of a session, keep items ticked as work lands, and edit planning pages in HISP rather than
in files.

## Project Overview

Shows a company's VerifyTrusted reviews on a WordPress site. **Being rebuilt from scratch**: the
blocks, shortcodes and settings page work, and it is not released yet. `docs/developers/how-it-works.md` has the design.

- **Namespace:** `Verify_Trusted` · **Text domain and slug:** `verifytrusted` · **Prefixes:**
  `verifytrusted_` (hooks and options), `VTRUST_` (constants)
- **PHP / WordPress floor:** 8.3 / 6.9
- **Versions:** development runs through 1.5.x, bumped as needed to bust asset caches. The first
  release to WordPress.org is 2.0.0, with no breaking changes for sites on 1.4.0

## Differences from the skill

- **Published on WordPress.org.** No GitHub updater, and `readme.txt` stays: it is the plugin's listing
- **Author and plugin URIs** are VerifyTrusted's
- **No defaults are written on activation.** A missing option means its default, so a 1.4.0 site's data is
  left as it is
- **Released with** `bin/build.sh` and `bin/deploy-wporg.sh`, not a GitHub workflow

## The old plugin

`archive/` is untracked and blocked from the web. `archive/plugin-1.4/` is the old source (1.4.0 plus
unreleased work, commit `8cca3af`). Use it as a reference; never load code from it.

## Public contracts

These work on live sites today and must keep working:

- The `[verify_trusted_reviews]` shortcode and its markup
- Options `verifytrusted_company_domain`, `verifytrusted_widget_uuid`, `verifytrusted_company_profile`
- Filters `verifytrusted_api_hosts`, `verifytrusted_loader_src`, `verifytrusted_widget_container_classes`

Never put a non-production VerifyTrusted host in shipped code or docs. Use `verifytrusted_api_hosts` in
the development site's theme.

## Translations

wp-translate scans the whole plugin directory, `archive/` and `dist/` included. Run it on a clean copy
made with `rsync --exclude-from=.distignore`, then copy `languages/` back. Read what it wrote: short labels
often come out wrong. Corrections made in a `.po` file are kept by later runs. Compile them with
`wp i18n make-mo languages`.

There is no `load_plugin_textdomain()` call: WordPress loads `languages/` from the plugin header.

<!-- wp-translate:begin v=1.2.0 hash=cc428c1519d1027f5ca74b77fe7211824625d9eb593f2af9080e47386ed34cc2 -->
## Translating this plugin (wp-translate conventions)

This plugin's `.po`/`.mo` files are generated from source by
[wp-translate](https://github.com/headwalluk/wp-translate-tool), which
machine-translates strings with DeepL. Machine translation is only as good as
the strings you give it — follow these conventions when adding or editing
user-facing text.

### 1. Disambiguate short or ambiguous strings with `_x()`

DeepL handles full sentences well but guesses badly on short, context-free
labels. Give it context with `_x()` (or `esc_html_x()`, `_ex()`):

```php
// Ambiguous out of context — DeepL may read "Sent" as "late", "Folder" as "leaflet"
__( 'Sent', 'verifytrusted' );

// Disambiguated — the context is passed to the translator and to DeepL
_x( 'Sent', 'email delivery status', 'verifytrusted' );
_x( 'Folder', 'IMAP mailbox', 'verifytrusted' );
_x( 'Open', 'verb; button label', 'verifytrusted' );
```

The context (2nd argument) is never shown to users. Use it whenever a string is a
single word, a short label, or has more than one plausible meaning.

### 2. Use placeholders, never concatenation

Build dynamic text with `printf`/`sprintf` so the whole sentence translates as a
unit, and add a `translators:` comment to explain each placeholder:

```php
/* translators: %s is the user's display name */
printf( esc_html__( 'Welcome back, %s', 'verifytrusted' ), $name );
```

Never split a sentence across multiple translation calls — word order differs
between languages.

### 3. Use `_n()` for anything that can be counted

Never build a count-dependent sentence by hand, and never settle for a single
form that reads correctly only for one number. Languages differ in how many
plural forms they have — English and German have two, French treats 0 as
singular, Polish and Russian have three, Japanese has one, Arabic has six — and
`_n()` is the only way to express that.

```php
// Wrong — "1 reviews", and untranslatable into languages with other forms
printf( esc_html__( '%d reviews', 'verifytrusted' ), $count );

// Right — wp-translate fills every form the target locale needs
printf(
    esc_html( _n( '%d review', '%d reviews', $count, 'verifytrusted' ) ),
    $count
);
```

Keep the placeholder in **both** forms, even when the singular reads fine
without it (`'%d review'`, not `'One review'`) — some locales use the singular
slot for other numbers too.

For a short or ambiguous countable noun, use `_nx()` — the plural equivalent of
`_x()` — so the context reaches DeepL:

```php
// "Review" alone is ambiguous: critique? opinion? inspection?
_nx( '%d review', '%d reviews', $count, 'customer feedback on a company', 'verifytrusted' );
```

**Locales needing more than two forms will have their extra slots left empty for
a human translator.** DeepL supplies a singular and a plural; nobody can invent
Polish's third form from those, and wp-translate deliberately leaves it blank
rather than filling it with a plausible guess. Expect to see empty
`msgstr[2]` entries in `pl_PL` — that is correct behaviour, not a failure.

### 4. Acronyms and technical tokens

wp-translate keeps common acronyms (`TLS`, `API`, `SMTP`, `URL`, `ID`, `UTC`, …)
verbatim automatically. If you introduce an unusual acronym or product name that
must not be translated, keep it as its own standalone string so it is recognised,
or ask the maintainer to add it to the tool's acronym list.

### 5. Don't translate dates — let WordPress localise them

Never add month or day-of-week names (full or abbreviated) as translatable
strings. DeepL frequently mistranslates short forms like `Mon`, `Tue`, `Jan`,
`Feb` even with context hints. WordPress already ships locale-aware names — use
`$wp_locale`:

```php
global $wp_locale;
$wp_locale->get_month( $month_number );        // "January" (1-based)
$wp_locale->get_month_abbrev( $month_name );   // "Jan"
$wp_locale->get_weekday( $weekday_number );     // "Monday" (0 = Sunday)
$wp_locale->get_weekday_abbrev( $weekday_name ); // "Mon"
```

For formatted dates, prefer `wp_date()` / `date_i18n()`, which localise month and
day names automatically.

### 6. English source dialect

Write source strings in standard English. wp-translate handles English targets
locally (no DeepL): `en`/`en_US` use the source as-is, and `en_GB`/`en_AU`/… get
American spellings converted to British automatically (`color` → `colour`).

### Running wp-translate

After changing strings, regenerate translations:

```bash
wp-translate /path/to/this-plugin              # auto-detect locales from languages/
wp-translate /path/to/this-plugin en_GB,fr_FR  # explicit locales
wp-translate /path/to/this-plugin --dry-run    # preview; no API calls, no writes
```

Requires WP-CLI (`wp`) and a DeepL API key at `~/.config/deepl.env`. The tool
regenerates the `.pot` from source, translates new/changed strings for each
locale, and compiles the `.mo` files.
<!-- wp-translate:end -->
