<?php
/**
 * Helpers private to the plugin.
 *
 * @package Verify_Trusted
 */

namespace Verify_Trusted;

// Exit if accessed directly.
defined( 'ABSPATH' ) || die();

/**
 * Get the default settings, keyed by option name.
 *
 * @since 2.0.0
 * @return array<string,mixed>
 */
function get_default_settings(): array {
	return array(
		OPTION_CACHE_HOURS              => DEFAULT_CACHE_HOURS,
		OPTION_DELETE_DATA_ON_UNINSTALL => DEFAULT_DELETE_DATA_ON_UNINSTALL,
		OPTION_COMPANY_DOMAIN           => '',
	);
}
