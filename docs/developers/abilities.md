# Abilities API

The plugin registers three abilities with the WordPress Abilities API, so an AI agent can put reviews, review totals or a trust seal on a page. They are on by default, and available over REST and through the WordPress MCP Adapter.

| Ability | Does |
|---|---|
| `verifytrusted/get-company` | Finds a company, and returns its rating, review sites and whether it has a trust seal |
| `verifytrusted/get-block-options` | Lists the blocks, with each one's shortcode and options |
| `verifytrusted/build-block` | Checks a block's options, and returns its markup, shortcode and a preview |

None of them changes any content. The agent adds the markup to a page with its own tools.

The caller needs to be able to edit posts, as in the block editor.

## `verifytrusted/build-block`

```php
$result = wp_get_ability( 'verifytrusted/build-block' )->execute(
	array(
		'block'   => 'verifytrusted/reviews',
		'options' => array(
			'company' => 'example.com',
			'layout'  => 'grid',
			'count'   => 3,
		),
	)
);
```

| Field | Holds |
|---|---|
| `block_markup` | The block, to put in a page's content as it is |
| `shortcode` | The same thing as a shortcode |
| `preview_html` | What visitors would see now. Don't paste it into a page, as it wouldn't update |
| `recommendations` | Options to suggest to the site owner, such as linking to the reputation page |
| `warnings` | Anything to know first, such as a company that can't be found |

An unknown option or a bad value is an error, `verifytrusted_invalid_options`, that lists every problem.

## Over REST

The abilities are read-only, so they are called with `GET`:

```
GET /wp-json/wp-abilities/v1/abilities/verifytrusted/get-company/run?input[company]=example.com
```

## Turning them off

```php
add_filter( 'verifytrusted_abilities_enabled', '__return_false' );
```
