# Styling

The cards use your theme's font and text colour. Everything else can be changed for one block, with a shortcode option, or for the whole site in your theme's CSS.

## Options

Each option is in the block's settings, and works in its shortcode.

| Shortcode option | CSS property | Default |
|---|---|---|
| `card_background` | `--verifytrusted-card-background` | A light tint of the text colour |
| `card_border_color` | `--verifytrusted-card-border-color` | A light tint of the text colour |
| `card_border_width` | `--verifytrusted-card-border-width` | 1px |
| `card_radius` | `--verifytrusted-card-radius` | 12px |
| `card_padding` | `--verifytrusted-card-padding` | 20px |
| `gap` | `--verifytrusted-gap` | 20px |
| `star_color` | `--verifytrusted-star-color` | `#f5a623` |
| `recommended_color` | `--verifytrusted-recommended-color` | `#1877f2` |
| `not_recommended_color` | `--verifytrusted-not-recommended-color` | `#c0392b` |
| `summary_size` | `--verifytrusted-summary-size` | Your theme's size |
| `summary_spacing` | `--verifytrusted-summary-spacing` | 16px |
| `summary_color` | `--verifytrusted-summary-color` | Your theme's colour |
| `summary_align` | `--verifytrusted-summary-align` | Where your language starts reading |
| `summary_weight` | `--verifytrusted-summary-weight` | Your theme's weight |
| `avatar_size` | `--verifytrusted-avatar-size` | 44px |
| `name_size` | `--verifytrusted-name-size` | 1em |
| `date_size` | `--verifytrusted-date-size` | 0.85em |
| `text_size` | `--verifytrusted-text-size` | 1em |
| `logo_size` | `--verifytrusted-logo-size` | 40px in Review Totals, 20px in Review Cards |

Two more options have no CSS property: `card_shadow` (`true` or `false`) and `avatar_shape` (`circle`, `rounded` or `square`).

In a shortcode, sizes are whole pixels (`card_radius="8"`). Colours can be hex, `rgb()`, `hsl()`, a name, or one of your theme's, such as `var(--wp--preset--color--accent)`.

The `summary_` options change the overall rating above the cards. They, `avatar_size` to `text_size`, and `not_recommended_color` are for Review Cards. `logo_size` is for Review Totals.

## The whole site

Set the properties in your theme. An option set on a block still wins.

```css
:root {
	--verifytrusted-star-color: #00a36c;
	--verifytrusted-card-radius: 0;
}
```

## The version 1 widget

`[verify_trusted_reviews]` is drawn by VerifyTrusted, so its look is set in your VerifyTrusted account.
