# Blocks and shortcodes

| Block | Shortcode | Shows |
|---|---|---|
| Review Cards | `[verifytrusted_cards]` | Your reviews |
| Review Totals | `[verifytrusted_totals]` | How many reviews you have on each review site |
| Trust Seal | `[verifytrusted_seal]` | Your VerifyTrusted badge |
| None | `[verify_trusted_reviews]` | VerifyTrusted's own widget, as in version 1 |

Each shortcode takes the same options as its block. An option with a value it doesn't understand is ignored.

All of them take `company`: a website address, such as `example.com` or `example.com/branches/london`. Without it, they use your site's address, or the company you set in version 1.

## Review Cards

```
[verifytrusted_cards layout="grid" count="6" columns="3" sort="newest"]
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
| `show_reputation_link` | `true`, `false`: add a link to your reputation page beside the overall rating. Recommended, as it helps search engines find that page | `false` |
| `reputation_link_text` | The text of that link | View reputation page |
| `summary_align` | `left`, `center`, `right`: where the overall rating sits | Where your language starts reading |
| `summary_weight` | `normal`, `bold`: the text of the overall rating | `normal` |
| `show_avatar` | `true`, `false`: the reviewer's picture or initials | `true` |
| `show_photos` | `true`, `false`: when `false`, initials only | `true` |
| `show_date`, `show_source` | `true`, `false` | `true` |
| `text_lines` | 0 to 30. Longer reviews get a "Read more" button; 0 shows them in full | 5 |

Columns depend on the width of the block, not the screen, so cards fit in a sidebar too.

The overall rating covers all of the company's reviews, even when `sources` limits which are shown.

## Review Totals

```
[verifytrusted_totals columns="2" sources="google,facebook"]
```

| Option | Values | Default |
|---|---|---|
| `sources` | Review sites, such as `google,facebook,trustpilot` | All |
| `columns`, `columns_tablet`, `columns_mobile` | Up to 6, 4 and 2 | 3, 2, 1 |
| `show_links` | `true`, `false`: link to your page on each review site. Recommended, so visitors can read the reviews where they were written | `false` |

- **Some sites show only a count.** Trustpilot, for example, doesn't allow its score or stars to be shown. Its card shows its name in green instead of a logo
- **Facebook shows a thumb**, because its reviews recommend a company or don't, instead of giving stars
- **The totals may not add up** to your overall number of reviews, which can include sites that aren't listed

## Trust Seal

```
[verifytrusted_seal width="160"]
```

| Option | Values | Default |
|---|---|---|
| `show_reputation_link` | `true`, `false`: link the seal to your reputation page. Recommended, as the seal tells visitors to click it, and the link helps search engines find that page | `false` |
| `width` | 60 to 800 pixels | 200 |

Colours and sizes are in [Styling](styling.md).
