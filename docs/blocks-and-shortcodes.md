# Blocks and shortcodes

| Block | Shortcode | Shows |
|---|---|---|
| Review Cards | `[verify_trusted_cards]` | Your reviews |
| Review Totals | `[verify_trusted_totals]` | How many reviews you have on each review site |
| Trust Seal | `[verify_trusted_seal]` | Your VerifyTrusted badge |
| None | `[verify_trusted_reviews]` | VerifyTrusted's own widget, as in version 1 |

Each shortcode takes the same options as its block. An option with a value it doesn't understand is ignored.

All of them take `company`: a website address, such as `example.com` or `example.com/branches/london`. Without it, they use your site's address, or the company you set in version 1.

## Review Cards

```
[verify_trusted_cards layout="grid" count="6" columns="3" sort="newest"]
```

With no options, it shows the same reviews in the same order as your VerifyTrusted widget.

| Option | Values | Default |
|---|---|---|
| `layout` | `carousel`, `grid`, `list` | `carousel` |
| `count` | 1 to 20 | The number set in VerifyTrusted |
| `sort` | `relevant`, `newest`, `highest`, `lowest` | The order set in VerifyTrusted |
| `sources` | Review sites, such as `google,facebook` | All |
| `columns`, `columns_tablet`, `columns_mobile` | Up to 6, 4 and 2 | 3, 2, 1 |
| `show_summary` | `true`, `false`: your overall rating | `true` |
| `link_summary` | `true`, `false`: link it to your VerifyTrusted page | `false` |
| `show_avatar` | `true`, `false`: the reviewer's picture or initials | `true` |
| `show_photos` | `true`, `false`: when `false`, initials only | `true` |
| `show_date`, `show_source` | `true`, `false` | `true` |
| `text_lines` | 0 to 30. Longer reviews get a "Read more" button; 0 shows them in full | 5 |

Columns depend on the width of the block, not the screen, so cards fit in a sidebar too.

The overall rating covers all of the company's reviews, even when `sources` limits which are shown.

## Review Totals

```
[verify_trusted_totals columns="4"]
```

| Option | Values | Default |
|---|---|---|
| `columns`, `columns_tablet`, `columns_mobile` | Up to 6, 4 and 2 | 3, 2, 1 |
| `show_links` | `true`, `false`: link to your page on each review site | `true` |

- **Some sites show only a count.** Trustpilot, for example, doesn't allow its score or stars to be shown
- **Facebook shows a thumb**, because its reviews recommend a company or don't, instead of giving stars
- **The totals may not add up** to your overall number of reviews, which can include sites that aren't listed

## Trust Seal

```
[verify_trusted_seal width="160"]
```

| Option | Values | Default |
|---|---|---|
| `width` | 60 to 800 pixels | 200 |

Colours and sizes are in [Styling](styling.md).
