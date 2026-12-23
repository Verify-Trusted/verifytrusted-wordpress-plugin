<?php
/**
 * The list of VerifyTrusted API nodes.
 *
 * @package Verify_Trusted
 */

namespace Verify_Trusted;

// Exit if accessed directly.
defined( 'ABSPATH' ) || die();

/**
 * Fetches, checks and stores the published node list. Each company lives on one node.
 *
 * @since 2.0.0
 */
class Node_List {

	/**
	 * Nodes for this request, keyed by slug; null until loaded.
	 *
	 * @since 2.0.0
	 * @var ?array<string,array{slug: string, name: string, api_url: string}>
	 */
	private ?array $nodes = null;

	/**
	 * Get the nodes to use, keyed by slug, in the published order.
	 *
	 * A site that overrides the API host with verifytrusted_api_hosts has only that one.
	 *
	 * @since 2.0.0
	 * @return array<string,array{slug: string, name: string, api_url: string}>
	 */
	public function get_nodes(): array {
		if ( is_null( $this->nodes ) ) {
			if ( $this->is_overridden() ) {
				$this->nodes = array(
					NODE_SLUG_OVERRIDE => array(
						'slug'    => NODE_SLUG_OVERRIDE,
						'name'    => 'verifytrusted_api_hosts',
						'api_url' => Plugin::instance()->get_hosts()->get_url( HOST_KEY_API ),
					),
				);
			} else {
				$stored      = get_option( OPTION_NODES );
				$nodes       = $this->read_list( is_array( $stored ) ? ( $stored['list'] ?? null ) : null );
				$this->nodes = array() === $nodes ? $this->get_bundled_nodes() : $nodes;
			}
		}

		return $this->nodes;
	}

	/**
	 * Get one node, or null when neither the held list nor the bundled one has it.
	 *
	 * @since 2.0.0
	 * @param string $node_slug Node's slug.
	 * @return ?array{slug: string, name: string, api_url: string}
	 */
	public function get_node( string $node_slug ): ?array {
		return $this->get_nodes()[ $node_slug ] ?? ( $this->is_overridden() ? null : $this->get_bundled_nodes()[ $node_slug ] ?? null );
	}

	/**
	 * Check whether the site has pointed the plugin at an API host of its own.
	 *
	 * @since 2.0.0
	 * @return bool
	 */
	public function is_overridden(): bool {
		return API_HOST_PRODUCTION !== Plugin::instance()->get_hosts()->get_url( HOST_KEY_API );
	}

	/**
	 * Fetch the list when the held copy is older than a given age; a bad list changes nothing.
	 *
	 * @since 2.0.0
	 * @param int $maximum_age Seconds.
	 */
	public function refresh_if_older_than( int $maximum_age ): void {
		$stored     = get_option( OPTION_NODES );
		$checked_at = is_array( $stored ) ? (int) ( $stored['checked_at'] ?? 0 ) : 0;

		if ( $this->is_overridden() || time() - $checked_at < $maximum_age ) {
			return;
		}

		$answer = Plugin::instance()->get_api_client()->get_json( NODE_LIST_URL );
		$list   = is_array( $stored ) ? ( $stored['list'] ?? null ) : null;

		if ( ANSWER_FOUND !== $answer->outcome ) {
			log_error( 'The node list could not be fetched: ' . $answer->reason );
		} elseif ( array() === $this->read_list( $answer->data ) ) {
			log_error( 'The fetched node list failed its checks, so the previous one stays in use.' );
		} else {
			$list = $answer->data;
		}

		// A failed check is stamped too, an hour before it's due again, so that searches don't repeat it.
		$is_new_list = ANSWER_FOUND === $answer->outcome && $list === $answer->data;
		update_option(
			OPTION_NODES,
			array(
				'checked_at' => $is_new_list ? time() : time() - NODE_LIST_SEARCH_AGE + HOUR_IN_SECONDS,
				'list'       => $list,
			),
			false
		);
		$this->nodes = null;
	}

	/**
	 * Check a list and read its nodes. One bad node refuses the whole list.
	 *
	 * These addresses reach script tags and server requests, so only VerifyTrusted's own hosts pass.
	 *
	 * @since 2.0.0
	 * @param mixed $candidate Decoded JSON.
	 * @return array<string,array{slug: string, name: string, api_url: string}> Empty when refused.
	 */
	public function read_list( mixed $candidate ): array {
		$entries  = is_array( $candidate ) ? ( $candidate['nodes'] ?? null ) : null;
		$is_valid = is_array( $entries ) && NODE_LIST_VERSION === ( $candidate['version'] ?? null ) && count( $entries ) <= NODE_LIST_MAX_NODES;
		$nodes    = array();

		foreach ( $is_valid ? $entries : array() as $entry ) {
			$node_slug = is_array( $entry ) ? ( $entry['slug'] ?? null ) : null;
			$node_name = is_array( $entry ) ? ( $entry['name'] ?? null ) : null;
			$api_url   = is_array( $entry ) ? ( $entry['api_url'] ?? null ) : null;

			$is_valid = is_string( $node_slug ) && 1 === preg_match( '/^[a-z][a-z0-9-]{1,38}$/D', $node_slug )
				&& ! isset( $nodes[ $node_slug ] )
				&& is_string( $node_name ) && '' !== trim( $node_name )
				&& is_string( $api_url ) && $this->is_node_address( $api_url );

			if ( ! $is_valid ) {
				$nodes = array();
				break;
			}

			$nodes[ $node_slug ] = array(
				'slug'    => $node_slug,
				'name'    => sanitize_text_field( $node_name ),
				'api_url' => $api_url,
			);
		}

		return $nodes;
	}

	/**
	 * Check that an address is a bare https origin under verifytrusted.com.
	 *
	 * @since 2.0.0
	 * @param string $address Address to check.
	 * @return bool
	 */
	private function is_node_address( string $address ): bool {
		return 1 === preg_match( '#^https://(?:[a-z0-9](?:[a-z0-9-]*[a-z0-9])?\.)*[a-z0-9](?:[a-z0-9-]*[a-z0-9])?' . preg_quote( NODE_HOST_SUFFIX, '#' ) . '$#D', $address );
	}

	/**
	 * Read the list shipped with the plugin.
	 *
	 * @since 2.0.0
	 * @return array<string,array{slug: string, name: string, api_url: string}>
	 */
	private function get_bundled_nodes(): array {
		return $this->read_list( wp_json_file_decode( VTRUST_PATH . NODE_LIST_BUNDLED, array( 'associative' => true ) ) );
	}
}
