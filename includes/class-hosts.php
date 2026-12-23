<?php
/**
 * VerifyTrusted host addresses.
 *
 * @package Verify_Trusted
 */

namespace Verify_Trusted;

// Exit if accessed directly.
defined( 'ABSPATH' ) || die();

/**
 * Resolves the VerifyTrusted hosts, which a site can override with a filter.
 *
 * @since 2.0.0
 */
class Hosts {

	/**
	 * Resolved hosts for this request; null until first used, so a theme's filter is in place.
	 *
	 * @since 2.0.0
	 * @var ?array<string,string>
	 */
	private ?array $hosts = null;

	/**
	 * Get a host's URL, with no trailing slash.
	 *
	 * @since 2.0.0
	 * @param string $host_key One of the HOST_KEY_* constants.
	 * @return string
	 */
	public function get_url( string $host_key ): string {
		if ( is_null( $this->hosts ) ) {
			$this->hosts = $this->resolve();
		}

		return $this->hosts[ $host_key ];
	}

	/**
	 * Apply the verifytrusted_api_hosts filter; a missing or invalid host takes its default.
	 *
	 * @since 2.0.0
	 * @return array<string,string>
	 */
	private function resolve(): array {
		$defaults = array(
			HOST_KEY_API   => API_HOST_PRODUCTION,
			HOST_KEY_ADMIN => ADMIN_HOST_PRODUCTION,
		);

		/**
		 * Filter the VerifyTrusted hosts the plugin uses.
		 *
		 * @since 1.2.0
		 *
		 * @param array<string,string> $hosts URLs keyed 'api' and 'admin'.
		 */
		$filtered = apply_filters( 'verifytrusted_api_hosts', $defaults );
		$hosts    = array();

		foreach ( $defaults as $host_key => $default_url ) {
			$host_url = '';

			if ( is_array( $filtered ) && is_string( $filtered[ $host_key ] ?? null ) ) {
				$host_url = esc_url_raw( $filtered[ $host_key ] );
			}

			$hosts[ $host_key ] = untrailingslashit( '' === $host_url ? $default_url : $host_url );
		}

		return $hosts;
	}
}
