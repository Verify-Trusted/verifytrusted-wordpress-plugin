<?php
/**
 * Stored copies of companies and their reviews.
 *
 * @package Verify_Trusted
 */

namespace Verify_Trusted;

// Exit if accessed directly.
defined( 'ABSPATH' ) || die();

/**
 * Finds each company's node, and keeps one record of its data for every block that shows it.
 *
 * See docs/developers/how-it-works.md. A record that has been shown is never emptied by a failure.
 *
 * @since 2.0.0
 */
class Company_Store {

	/**
	 * Records read this request, keyed by option name.
	 *
	 * @since 2.0.0
	 * @var array<string,array<string,mixed>>
	 */
	private array $records = array();

	/**
	 * Domains to refresh once the visitor has their page, because WP-Cron hasn't.
	 *
	 * @since 2.0.0
	 * @var array<string,true>
	 */
	private array $overdue_domains = array();

	/**
	 * Get the company a block means when it names none, and where that came from.
	 *
	 * @since 2.0.0
	 * @return array{domain: string, origin: string} Origin is 'option' or 'site'.
	 */
	public function get_site_company(): array {
		$domain = normalise_company_domain( Plugin::instance()->get_settings()->get_string( OPTION_COMPANY_DOMAIN ) );

		if ( '' === $domain ) {
			$domain = normalise_company_domain( get_option( OPTION_V1_COMPANY_DOMAIN, '' ) );
		}

		return array(
			'domain' => '' === $domain ? normalise_company_domain( home_url() ) : $domain,
			'origin' => '' === $domain ? 'site' : 'option',
		);
	}

	/**
	 * Get a company's record, with one of its parts, fetching what is missing if that's allowed.
	 *
	 * @since 2.0.0
	 * @param string $domain     Domain from normalise_company_domain().
	 * @param string $part_key   A PART_* constant, a key from get_reviews_key(), or '' for the company alone.
	 * @param string $fetch_mode One of the FETCH_* constants.
	 * @return array<string,mixed> The record. Its 'status' is a COMPANY_STATUS_* constant.
	 */
	public function get( string $domain, string $part_key, string $fetch_mode ): array {
		$record = $this->load( $domain );

		if ( '' === $domain || FETCH_NEVER === $fetch_mode ) {
			return $record;
		}

		Plugin::instance()->get_api_client()->start_task( $fetch_mode );

		if ( COMPANY_STATUS_FOUND !== $record['status'] && $this->may_fetch( $record['tried_at'], $record['search_after'], $fetch_mode ) ) {
			$record = $this->search( $this->claim_search( $record ) );
			$this->save( $record );
		}

		if ( COMPANY_STATUS_FOUND === $record['status'] ) {
			$part = $record['parts'][ $part_key ] ?? $this->get_empty_part();

			if ( '' !== $part_key && null === $part['data'] && $this->may_fetch( $part['tried_at'], $part['retry_at'], $fetch_mode ) ) {
				// Stored first, so that other visitors don't make the same request meanwhile.
				$record['parts'][ $part_key ] = array_merge( $part, $this->get_attempt_times() );
				$this->save( $record );

				$record['parts'][ $part_key ] = $this->fetch_part( $record, $part_key );
				$this->save( $record );
			}

			$record = $this->note_use( $record, $part_key );
			$this->request_refresh( $record );
		}

		return $record;
	}

	/**
	 * Get the key of a choice of reviews.
	 *
	 * With no choices it's the request the loader script makes, so that both show the same reviews.
	 *
	 * @since 2.0.0
	 * @param string   $sort         One of REVIEW_SORTS, or '' for the company's own.
	 * @param string[] $source_slugs Sources to include; empty for all.
	 * @param bool     $is_full      Whether to ask for as many as the API gives.
	 * @return string
	 */
	public function get_reviews_key( string $sort, array $source_slugs, bool $is_full ): string {
		sort( $source_slugs );

		return '' === $sort && array() === $source_slugs && ! $is_full
			? PART_REVIEWS
			: PART_REVIEWS . '|' . $sort . '|' . implode( ',', $source_slugs );
	}

	/**
	 * Bring a company's record up to date, searching every node again when that's due.
	 *
	 * @since 2.0.0
	 * @param mixed  $domain     Domain from normalise_company_domain().
	 * @param string $fetch_mode FETCH_BACKGROUND, or FETCH_EDITOR when a person is waiting.
	 */
	public function refresh( mixed $domain, string $fetch_mode = FETCH_BACKGROUND ): void {
		$domain = normalise_company_domain( $domain );

		if ( '' === $domain ) {
			return;
		}

		Plugin::instance()->get_api_client()->start_task( $fetch_mode );

		$record = $this->load( $domain );
		$node   = Plugin::instance()->get_node_list()->get_node( $record['node'] );

		$is_search_due = COMPANY_STATUS_FOUND !== $record['status'] || is_null( $node ) || time() - $record['searched_at'] >= COMPANY_SEARCH_LIFETIME;
		$record        = $is_search_due ? $this->search( $record ) : $this->ask_saved_node( $record, $node );

		if ( COMPANY_STATUS_FOUND === $record['status'] && '' === $record['last_error'] ) {
			foreach ( array_keys( $record['parts'] ) as $part_key ) {
				$record['parts'][ $part_key ] = $this->fetch_part( $record, $part_key );

				if ( '' !== $record['parts'][ $part_key ]['error'] ) {
					$record['last_error'] = $record['parts'][ $part_key ]['error'];
				}
			}
		}

		if ( '' === $record['last_error'] ) {
			$lifetime               = Plugin::instance()->get_settings()->get_int( OPTION_CACHE_HOURS ) * HOUR_IN_SECONDS;
			$record['refreshed_at'] = time();
			// The offset stops sites that share a server from all asking at once.
			$record['refresh_after'] = time() + $lifetime + wp_rand( 0, (int) ( $lifetime / 10 ) );
		} else {
			$record['refresh_after'] = $this->get_next_attempt( $record['node'] );
			log_error( $domain . ' could not be refreshed: ' . $record['last_error'] );
		}

		$this->save( $record );
	}

	/**
	 * Refresh every company now, ignoring waits. Those there's no time for are refreshed when next shown.
	 *
	 * @since 2.0.0
	 * @return int How many companies still have an older copy.
	 */
	public function refresh_all(): int {
		$late_count = 0;
		$started_at = microtime( true );

		Plugin::instance()->get_api_client()->clear_waits();

		foreach ( $this->get_all() as $record ) {
			if ( microtime( true ) - $started_at > TIME_LIMIT_BACKGROUND ) {
				$record['refresh_after'] = 0;
				$this->save( $record );
				++$late_count;
				continue;
			}

			$this->refresh( $record['domain'], FETCH_EDITOR );

			if ( '' !== $this->load( $record['domain'] )['last_error'] ) {
				++$late_count;
			}
		}

		return $late_count;
	}

	/**
	 * Daily upkeep: the node list, companies nobody shows any more, and the old shortcode's company.
	 *
	 * @since 2.0.0
	 */
	public function run_daily(): void {
		$client = Plugin::instance()->get_api_client();
		$client->start_task( FETCH_BACKGROUND );
		Plugin::instance()->get_node_list()->refresh_if_older_than( NODE_LIST_LIFETIME );

		foreach ( $this->get_all() as $option_name => $record ) {
			if ( time() - $record['used_at'] > COMPANY_UNUSED_AFTER ) {
				delete_option( $option_name );
				unset( $this->records[ $option_name ] );
			}
		}

		// The old shortcode makes no requests itself, so its company is kept current here.
		$site_company = $this->get_site_company();

		if ( 'option' === $site_company['origin'] ) {
			$record = $this->load( $site_company['domain'] );

			if ( time() >= max( $record['refresh_after'], $record['search_after'] ) ) {
				$this->refresh( $site_company['domain'] );
			}

			$this->note_use( $this->load( $site_company['domain'] ), '' );
		}
	}

	/**
	 * Refresh the companies WP-Cron has left overdue, after the page has been sent.
	 *
	 * @since 2.0.0
	 */
	public function refresh_overdue(): void {
		$finish_function = array_values( array_filter( array( 'fastcgi_finish_request', 'litespeed_finish_request' ), 'function_exists' ) )[0] ?? null;

		// Without either function the visitor would wait, so it's left to WP-Cron.
		if ( array() === $this->overdue_domains || is_null( $finish_function ) ) {
			return;
		}

		$finish_function();

		foreach ( array_keys( $this->overdue_domains ) as $domain ) {
			$this->refresh( $domain );
		}
	}

	/**
	 * Get every stored record, keyed by option name.
	 *
	 * @since 2.0.0
	 * @return array<string,array<string,mixed>>
	 */
	public function get_all(): array {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- No API lists options by prefix; only upkeep and the settings page need it.
		$option_names = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s ORDER BY option_id",
				$wpdb->esc_like( OPTION_COMPANY_PREFIX ) . '%'
			)
		);

		$records = array();

		foreach ( $option_names as $option_name ) {
			$stored = get_option( $option_name );
			$domain = is_array( $stored ) ? normalise_company_domain( $stored['domain'] ?? null ) : '';

			// A record made under a different API host doesn't belong to this one.
			if ( '' !== $domain && $this->get_option_name( $domain ) === $option_name ) {
				$records[ $option_name ] = $this->load( $domain );
			}
		}

		return $records;
	}

	/**
	 * Get the address of the node holding a record's company; '' when it isn't known.
	 *
	 * @since 2.0.0
	 * @param array<string,mixed> $record The record.
	 * @return string
	 */
	public function get_node_address( array $record ): string {
		return Plugin::instance()->get_node_list()->get_node( $record['node'] )['api_url'] ?? '';
	}

	/**
	 * Ask every node for a company, stopping at an exact match.
	 *
	 * @since 2.0.0
	 * @param array<string,mixed> $record The company's record.
	 * @return array<string,mixed> The updated record.
	 */
	private function search( array $record ): array {
		$node_list = Plugin::instance()->get_node_list();
		$node_list->refresh_if_older_than( NODE_LIST_SEARCH_AGE );

		$company     = null;
		$node_slug   = '';
		$error       = '';
		$is_rejected = false;

		foreach ( $node_list->get_nodes() as $node ) {
			$answer    = $this->ask_for_company( $node, $record['domain'] );
			$candidate = ANSWER_FOUND === $answer->outcome ? Plugin::instance()->get_company_reader()->read_company( $answer->data ) : null;

			if ( ! is_null( $candidate ) ) {
				// Another company on the same domain is only a stand-in; one at the domain's root is the best of those.
				if ( $candidate['is_exact'] || is_null( $company ) || ( $candidate['is_root'] && ! $company['is_root'] ) ) {
					$company   = $candidate;
					$node_slug = $node['slug'];
				}
			} elseif ( ANSWER_REJECTED === $answer->outcome ) {
				$is_rejected = true;
			} elseif ( ANSWER_MISSING !== $answer->outcome ) {
				$error = '' === $answer->reason ? 'Unreadable answer from ' . $node['slug'] : $answer->reason;
			} else {
				// This node doesn't hold it.
			}

			if ( $is_rejected || ( ! is_null( $company ) && $company['is_exact'] ) ) {
				break;
			}
		}

		$is_settled = $is_rejected || '' === $error || ( ! is_null( $company ) && $company['is_exact'] );

		if ( ! $is_settled ) {
			$record['last_error']   = $error;
			$record['search_after'] = $this->get_next_attempt( '' );
		} elseif ( is_null( $company ) || $this->is_unwelcome_stand_in( $record, $company ) ) {
			$record = $this->mark_missing( $record );
		} else {
			$record = $this->apply_company( $record, $company, $node_slug );
		}

		$record['searched_at'] = $is_settled ? time() : $record['searched_at'];
		$record['tried_at']    = time();

		return $record;
	}

	/**
	 * Update a company from the node it was last found on, and search again if it isn't there.
	 *
	 * @since 2.0.0
	 * @param array<string,mixed>                  $record The company's record.
	 * @param array{slug: string, api_url: string} $node   The saved node.
	 * @return array<string,mixed> The updated record.
	 */
	private function ask_saved_node( array $record, array $node ): array {
		$answer  = $this->ask_for_company( $node, $record['domain'] );
		$company = ANSWER_FOUND === $answer->outcome ? Plugin::instance()->get_company_reader()->read_company( $answer->data ) : null;

		if ( ! is_null( $company ) && ( $company['is_exact'] || $company['id'] === $record['company']['id'] ) ) {
			$record = $this->apply_company( $record, $company, $node['slug'] );
		} elseif ( ! is_null( $company ) || ANSWER_MISSING === $answer->outcome ) {
			$record = $this->search( $record );
		} else {
			$record['last_error'] = '' === $answer->reason ? 'Unreadable answer from ' . $node['slug'] : $answer->reason;
		}

		return $record;
	}

	/**
	 * Check whether a search has only found a different company from the exact one already held.
	 *
	 * @since 2.0.0
	 * @param array<string,mixed> $record  The company's record.
	 * @param array<string,mixed> $company The company found.
	 * @return bool
	 */
	private function is_unwelcome_stand_in( array $record, array $company ): bool {
		return COMPANY_STATUS_FOUND === $record['status'] && $record['company']['is_exact'] && ! $company['is_exact'] && $company['id'] !== $record['company']['id'];
	}

	/**
	 * Put a found company in its record.
	 *
	 * @since 2.0.0
	 * @param array<string,mixed> $record    The record.
	 * @param array<string,mixed> $company   From Company_Reader::read_company().
	 * @param string              $node_slug The node it was found on.
	 * @return array<string,mixed> The updated record.
	 */
	private function apply_company( array $record, array $company, string $node_slug ): array {
		$is_same_company = COMPANY_STATUS_FOUND === $record['status'] && $record['company']['name'] === $company['name'];

		// Ids can change when a company moves node, so a changed name as well means a different company.
		if ( COMPANY_STATUS_FOUND === $record['status'] && $record['company']['id'] !== $company['id'] && ! $is_same_company ) {
			$record['parts'] = array_map( array( $this, 'get_empty_part' ), $record['parts'] );
		}

		if ( COMPANY_STATUS_FOUND !== $record['status'] ) {
			$lifetime                = Plugin::instance()->get_settings()->get_int( OPTION_CACHE_HOURS ) * HOUR_IN_SECONDS;
			$record['refreshed_at']  = time();
			$record['refresh_after'] = time() + $lifetime + wp_rand( 0, (int) ( $lifetime / 10 ) );
		}

		$record['status']        = COMPANY_STATUS_FOUND;
		$record['company']       = $company;
		$record['node']          = $node_slug;
		$record['missing_since'] = 0;
		$record['last_error']    = '';

		return $record;
	}

	/**
	 * Record that no node holds a company.
	 *
	 * A company already being shown is kept for a day, as it's briefly on no node while it moves.
	 *
	 * @since 2.0.0
	 * @param array<string,mixed> $record The record.
	 * @return array<string,mixed> The updated record.
	 */
	private function mark_missing( array $record ): array {
		$record['missing_since'] = 0 === $record['missing_since'] ? time() : $record['missing_since'];
		$record['search_after']  = time() + COMPANY_MISSING_WAIT;

		if ( COMPANY_STATUS_FOUND === $record['status'] && time() - $record['missing_since'] < COMPANY_GONE_AFTER ) {
			$record['last_error'] = 'No node holds this company any more';
		} else {
			$record['status']     = COMPANY_STATUS_MISSING;
			$record['company']    = null;
			$record['node']       = '';
			$record['parts']      = array();
			$record['last_error'] = '';
		}

		return $record;
	}

	/**
	 * Fetch one part of a company's data. A failure keeps the data already held.
	 *
	 * @since 2.0.0
	 * @param array<string,mixed> $record   The company's record.
	 * @param string              $part_key The part's key.
	 * @return array{data: ?array, tried_at: int, retry_at: int, used_at: int, error: string}
	 */
	private function fetch_part( array $record, string $part_key ): array {
		$part   = array_merge( $record['parts'][ $part_key ] ?? $this->get_empty_part(), $this->get_attempt_times() );
		$reader = Plugin::instance()->get_company_reader();
		$node   = Plugin::instance()->get_node_list()->get_node( $record['node'] );
		$path   = $this->get_part_path( $record, $part_key );

		if ( '' === $path ) {
			// The company has no widget or seal, so there is nothing to ask for.
			$part['data']  = array();
			$part['error'] = '';
		} elseif ( is_null( $node ) ) {
			$part['error'] = 'The node ' . $record['node'] . ' is no longer listed';
		} else {
			$answer = Plugin::instance()->get_api_client()->ask_node( $node, $path );

			if ( ANSWER_FOUND === $answer->outcome ) {
				$part['error'] = '';
				$part['data']  = match ( $part_key ) {
					PART_SOURCES => $reader->read_sources( $answer->data ),
					PART_SEAL    => $reader->read_seal( $answer->data ),
					default      => $reader->read_reviews( $answer->data ),
				};
			} else {
				$part['error']    = $answer->reason;
				$part['retry_at'] = ANSWER_UNKNOWN === $answer->outcome ? $this->get_next_attempt( $record['node'] ) : time() + COMPANY_MISSING_WAIT;
			}
		}

		return $part;
	}

	/**
	 * Get the API path for one part of a company's data; '' when the company has no such part.
	 *
	 * @since 2.0.0
	 * @param array<string,mixed> $record   The company's record.
	 * @param string              $part_key The part's key.
	 * @return string
	 */
	private function get_part_path( array $record, string $part_key ): string {
		$widget_uuid = $record['company']['widget_uuid'];
		$seal_uuid   = $record['company']['seal_uuid'];

		if ( PART_SOURCES === $part_key ) {
			$path = sprintf( API_PATH_SOURCES, rawurlencode( $record['domain'] ) );
		} elseif ( PART_SEAL === $part_key ) {
			$path = '' === $seal_uuid ? '' : sprintf( API_PATH_SEAL, $seal_uuid );
		} else {
			$path = '' === $widget_uuid ? '' : sprintf( API_PATH_REVIEWS, $widget_uuid );
		}

		$choices = explode( '|', $part_key );

		if ( '' !== $path && 3 === count( $choices ) ) {
			$path .= '?' . http_build_query(
				array_filter(
					array(
						'limit'    => REVIEWS_MAX,
						'sort'     => $choices[1],
						'platform' => $choices[2],
					)
				)
			);
		}

		return $path;
	}

	/**
	 * Ask one node for a company.
	 *
	 * @since 2.0.0
	 * @param array{slug: string, api_url: string} $node   The node.
	 * @param string                               $domain Domain and optional path.
	 * @return Api_Answer
	 */
	private function ask_for_company( array $node, string $domain ): Api_Answer {
		// Each piece is encoded on its own, so the slashes between them survive.
		$encoded_domain = implode( '/', array_map( 'rawurlencode', array_map( 'rawurldecode', explode( '/', $domain ) ) ) );

		return Plugin::instance()->get_api_client()->ask_node( $node, sprintf( API_PATH_COMPANY, $encoded_domain ) );
	}

	/**
	 * Check whether something missing may be fetched now.
	 *
	 * @since 2.0.0
	 * @param int    $tried_at   When it was last tried.
	 * @param int    $retry_at   When it's next due.
	 * @param string $fetch_mode One of the FETCH_* constants.
	 * @return bool
	 */
	private function may_fetch( int $tried_at, int $retry_at, string $fetch_mode ): bool {
		return FETCH_EDITOR === $fetch_mode ? time() - $tried_at >= EDITOR_RETRY_WAIT : time() >= $retry_at;
	}

	/**
	 * Store that a search is starting, so that other visitors don't start one too.
	 *
	 * @since 2.0.0
	 * @param array<string,mixed> $record The record.
	 * @return array<string,mixed> The updated record.
	 */
	private function claim_search( array $record ): array {
		$record['search_after'] = time() + NODE_WAITS[0];
		$this->save( $record );

		return $record;
	}

	/**
	 * Get the times to store on a part when it's about to be fetched.
	 *
	 * @since 2.0.0
	 * @return array{tried_at: int, retry_at: int}
	 */
	private function get_attempt_times(): array {
		return array(
			'tried_at' => time(),
			'retry_at' => time() + NODE_WAITS[0],
		);
	}

	/**
	 * Get when to try again after a failure: when the node's wait ends, and at least a minute from now.
	 *
	 * @since 2.0.0
	 * @param string $node_slug The node; '' for whichever is ready first.
	 * @return int Unix timestamp.
	 */
	private function get_next_attempt( string $node_slug ): int {
		$client     = Plugin::instance()->get_api_client();
		$node_slugs = '' === $node_slug ? array_keys( Plugin::instance()->get_node_list()->get_nodes() ) : array( $node_slug );
		$retry_at   = array_filter( array_map( array( $client, 'get_retry_time' ), $node_slugs ) );

		return max( time() + NODE_WAITS[0], array() === $retry_at ? 0 : min( $retry_at ) );
	}

	/**
	 * Ask WP-Cron to refresh a record that's out of date.
	 *
	 * @since 2.0.0
	 * @param array<string,mixed> $record The record.
	 */
	private function request_refresh( array $record ): void {
		$event_arguments = array( $record['domain'] );

		if ( time() < $record['refresh_after'] ) {
			return;
		}

		if ( ! wp_next_scheduled( EVENT_REFRESH_COMPANY, $event_arguments ) ) {
			wp_schedule_single_event( time(), EVENT_REFRESH_COMPANY, $event_arguments );
		} elseif ( time() - $record['refresh_after'] > COMPANY_OVERDUE_AFTER ) {
			$this->overdue_domains[ $record['domain'] ] = true;
		} else {
			// WP-Cron already has it.
		}
	}

	/**
	 * Note that a record and one of its parts are in use, at most once a day.
	 *
	 * @since 2.0.0
	 * @param array<string,mixed> $record   The record.
	 * @param string              $part_key The part's key, or ''.
	 * @return array<string,mixed> The updated record.
	 */
	private function note_use( array $record, string $part_key ): array {
		$is_changed = time() - $record['used_at'] > DAY_IN_SECONDS;

		if ( $is_changed ) {
			$record['used_at'] = time();
		}

		if ( isset( $record['parts'][ $part_key ] ) && time() - $record['parts'][ $part_key ]['used_at'] > DAY_IN_SECONDS ) {
			$record['parts'][ $part_key ]['used_at'] = time();
			$is_changed                              = true;
		}

		if ( $is_changed ) {
			$this->save( $record );
		}

		return $record;
	}

	/**
	 * Read a company's record, or start an empty one.
	 *
	 * @since 2.0.0
	 * @param string $domain The company's domain.
	 * @return array<string,mixed>
	 */
	private function load( string $domain ): array {
		$option_name = $this->get_option_name( $domain );

		if ( ! isset( $this->records[ $option_name ] ) ) {
			$stored = get_option( $option_name );
			$empty  = array(
				'domain'        => $domain,
				'status'        => COMPANY_STATUS_UNKNOWN,
				'node'          => '',
				'company'       => null,
				'parts'         => array(),
				'searched_at'   => 0,
				'tried_at'      => 0,
				'search_after'  => 0,
				'refreshed_at'  => 0,
				'refresh_after' => 0,
				'missing_since' => 0,
				'used_at'       => 0,
				'last_error'    => '',
			);

			$this->records[ $option_name ] = is_array( $stored ) ? array_merge( $empty, $stored ) : $empty;
		}

		return $this->records[ $option_name ];
	}

	/**
	 * Store a record, dropping choices of reviews that nothing has shown for a month.
	 *
	 * @since 2.0.0
	 * @param array<string,mixed> $record The record.
	 */
	private function save( array $record ): void {
		foreach ( $record['parts'] as $part_key => $part ) {
			if ( $part['used_at'] > 0 && time() - $part['used_at'] > COMPANY_UNUSED_AFTER ) {
				unset( $record['parts'][ $part_key ] );
			}
		}

		$option_name                   = $this->get_option_name( $record['domain'] );
		$this->records[ $option_name ] = $record;
		update_option( $option_name, $record, false );
	}

	/**
	 * Get the option holding a company's record. An overridden API host has records of its own.
	 *
	 * @since 2.0.0
	 * @param string $domain The company's domain.
	 * @return string
	 */
	private function get_option_name( string $domain ): string {
		$host_key = Plugin::instance()->get_node_list()->is_overridden() ? Plugin::instance()->get_hosts()->get_url( HOST_KEY_API ) : '';

		return OPTION_COMPANY_PREFIX . md5( $domain . '|' . $host_key );
	}

	/**
	 * Get a part with nothing fetched yet.
	 *
	 * @since 2.0.0
	 * @return array{data: ?array, tried_at: int, retry_at: int, used_at: int, error: string}
	 */
	private function get_empty_part(): array {
		return array(
			'data'     => null,
			'tried_at' => 0,
			'retry_at' => 0,
			'used_at'  => 0,
			'error'    => '',
		);
	}
}
