# Hooks

## `verifytrusted_api_hosts`

Changes the servers the plugin uses. With another `api` host, the plugin asks only that one, and doesn't use VerifyTrusted's list of servers.

```php
add_filter( 'verifytrusted_api_hosts', 'mytheme_verifytrusted_hosts' );

function mytheme_verifytrusted_hosts( $hosts ) {
	$hosts['api'] = 'https://api.example.com';

	return $hosts;
}
```

| Key | Default | Used for |
|---|---|---|
| `api` | `https://api.verifytrusted.com` | Companies, reviews, totals and seals |
| `admin` | `https://admin.verifytrusted.com` | The script in `[verify_trusted_reviews]` |

## `verifytrusted_loader_src`

Changes the script's address in `[verify_trusted_reviews]`. It receives the address, the widget's id and the `admin` host.

## `verifytrusted_widget_container_classes`

Changes the CSS classes around the script in `[verify_trusted_reviews]`. It receives an array, `array( 'verify-trusted-widget' )` by default.

## `verifytrusted_abilities_enabled`

Return `false` to stop AI agents using the plugin through the [Abilities API](abilities.md). It's `true` by default.
