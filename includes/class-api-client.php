<?php
/**
 * HTTP requests to VerifyTrusted.
 *
 * @package Verify_Trusted
 */

namespace Verify_Trusted;

// Exit if accessed directly.
defined( 'ABSPATH' ) || die();

/**
 * Makes requests within a shared time limit, and leaves a failing node alone for a while.
 *
 * See docs/developers/how-it-works.md, "When a node can't be reached".
 *
 * @since 2.0.0
 */
class Api_Client {

	/**
	 * Seconds left for requests; every request in the page or task uses it up.
	 *
	 * @since 2.0.0
	 * @var float
	 */
	private float $seconds_left = TIME_LIMIT_VISITOR;

	/**
	 * Whether to ask a node even while its wait runs.
	 *
	 * @since 2.0.0
	 * @var bool
	 */
	private bool $is_wait_ignored = false;

	/**
	 * Give an editor or a background task its own, longer time limit.
	 *
	 * @since 2.0.0
	 * @param string $fetch_mode One of the FETCH_* constants.
	 */
	public function start_task( string $fetch_mode ): void {
		if ( FETCH_VISITOR !== $fetch_mode ) {
			$this->seconds_left = TIME_LIMIT_BACKGROUND;
		}

		$this->is_wait_ignored = FETCH_EDITOR === $fetch_mode;
	}

	/**
	 * Ask a node for something.
	 *
	 * @since 2.0.0
	 * @param array{slug: string, api_url: string} $node The node.
	 * @param string                               $path Path and query, starting with a slash.
	 * @param callable                             $reader Turns the decoded JSON into the plugin's own data, or null when it can't be read.
	 * @return Api_Answer With the reader's data. An answer it can't read is a failure of the node.
	 */
	public function ask_node( array $node, string $path, callable $reader ): Api_Answer {
		$retry_at = $this->get_retry_time( $node['slug'] );

		if ( $retry_at > time() && ! $this->is_wait_ignored ) {
			return new Api_Answer( ANSWER_UNKNOWN, array(), 'Waiting before asking ' . $node['slug'] . ' again', false );
		}

		$answer = $this->get_json( $node['api_url'] . $path );

		if ( ANSWER_FOUND === $answer->outcome ) {
			$data   = $reader( $answer->data );
			$answer = is_array( $data ) ? new Api_Answer( ANSWER_FOUND, $data ) : new Api_Answer( ANSWER_UNKNOWN, array(), 'Unreadable answer from ' . $node['api_url'] . $path );
		}

		// Running out of time says nothing about this node, as it wasn't asked.
		if ( $answer->is_asked ) {
			$this->record_outcome( $node['slug'], ANSWER_UNKNOWN !== $answer->outcome );
		}

		return $answer;
	}

	/**
	 * Fetch JSON. Redirects aren't followed, so a request can't leave the host it was meant for.
	 *
	 * @since 2.0.0
	 * @param string $url Full URL.
	 * @return Api_Answer
	 */
	public function get_json( string $url ): Api_Answer {
		if ( $this->seconds_left < REQUEST_TIMEOUT_MIN ) {
			return new Api_Answer( ANSWER_UNKNOWN, array(), 'Out of time before asking ' . $url, false );
		}

		$started_at = microtime( true );
		$response   = wp_remote_get(
			$url,
			array(
				'timeout'     => min( REQUEST_TIMEOUT, $this->seconds_left ),
				'redirection' => 0,
				'headers'     => array( 'Accept' => 'application/json' ),
				'user-agent'  => 'VerifyTrusted-WordPress/' . VTRUST_VERSION,
			)
		);

		$this->seconds_left -= microtime( true ) - $started_at;

		return $this->read_response( $url, $response );
	}

	/**
	 * Get when a node may next be asked; 0 when there is no wait.
	 *
	 * @since 2.0.0
	 * @param string $node_slug Node's slug.
	 * @return int Unix timestamp.
	 */
	public function get_retry_time( string $node_slug ): int {
		return (int) ( $this->get_waits()[ $node_slug ]['retry_at'] ?? 0 );
	}

	/**
	 * Get the nodes that have failed several times in a row.
	 *
	 * @since 2.0.0
	 * @return string[] Node slugs.
	 */
	public function get_failing_nodes(): array {
		return array_keys( array_filter( $this->get_waits(), fn( mixed $wait ): bool => (int) ( $wait['failures'] ?? 0 ) >= NODE_FAILURES_TO_REPORT ) );
	}

	/**
	 * Forget every wait, so that the next request goes ahead.
	 *
	 * @since 2.0.0
	 */
	public function clear_waits(): void {
		delete_option( OPTION_NODE_WAITS );
	}

	/**
	 * Work out what a response means.
	 *
	 * @since 2.0.0
	 * @param string $url      The URL asked.
	 * @param mixed  $response What wp_remote_get() returned.
	 * @return Api_Answer
	 */
	private function read_response( string $url, mixed $response ): Api_Answer {
		if ( is_wp_error( $response ) ) {
			return new Api_Answer( ANSWER_UNKNOWN, array(), $response->get_error_message() . ' (' . $url . ')' );
		}

		$status_code = (int) wp_remote_retrieve_response_code( $response );
		$data        = json_decode( wp_remote_retrieve_body( $response ), true );
		$has_detail  = is_array( $data ) && isset( $data['detail'] );
		$reason      = 'HTTP ' . $status_code . ' from ' . $url;

		if ( 200 === $status_code && is_array( $data ) ) {
			$answer = new Api_Answer( ANSWER_FOUND, $data );
		} elseif ( 404 === $status_code && $has_detail ) {
			$answer = new Api_Answer( ANSWER_MISSING, array(), $reason );
		} elseif ( 400 === $status_code && $has_detail ) {
			$answer = new Api_Answer( ANSWER_REJECTED, array(), $reason );
			log_error( 'The request was refused as wrong: ' . $reason );
		} else {
			$answer = new Api_Answer( ANSWER_UNKNOWN, array(), $reason );
		}

		return $answer;
	}

	/**
	 * Start, lengthen or clear a node's wait.
	 *
	 * @since 2.0.0
	 * @param string $node_slug    Node's slug.
	 * @param bool   $has_answered Whether the node gave a definite answer.
	 */
	private function record_outcome( string $node_slug, bool $has_answered ): void {
		$waits = $this->get_waits();

		if ( ! $has_answered ) {
			$failure_count       = (int) ( $waits[ $node_slug ]['failures'] ?? 0 ) + 1;
			$waits[ $node_slug ] = array(
				'failures' => $failure_count,
				'retry_at' => time() + NODE_WAITS[ min( $failure_count, count( NODE_WAITS ) ) - 1 ],
			);
			update_option( OPTION_NODE_WAITS, $waits, false );
		} elseif ( isset( $waits[ $node_slug ] ) ) {
			unset( $waits[ $node_slug ] );
			update_option( OPTION_NODE_WAITS, $waits, false );
		} else {
			// The node is answering and had no wait.
		}
	}

	/**
	 * Get the stored waits, keyed by node slug.
	 *
	 * @since 2.0.0
	 * @return array<string,array{failures: int, retry_at: int}>
	 */
	private function get_waits(): array {
		$waits = get_option( OPTION_NODE_WAITS, array() );

		return is_array( $waits ) ? $waits : array();
	}
}
