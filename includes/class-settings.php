<?php
/**
 * Plugin settings.
 *
 * @package Verify_Trusted
 */

namespace Verify_Trusted;

// Exit if accessed directly.
defined( 'ABSPATH' ) || die();

/**
 * Typed, validated settings reads, plus the settings page.
 *
 * @since 2.0.0
 */
class Settings {

	/**
	 * Validated settings for this request, keyed by option name; null until loaded.
	 *
	 * @since 2.0.0
	 * @var ?array<string,mixed>
	 */
	private ?array $values = null;

	/**
	 * Validation rules, keyed by option name; null until first built.
	 *
	 * @since 2.0.0
	 * @var ?array<string,array{type: string, validate: callable, sanitize: ?string}>
	 */
	private ?array $rules = null;

	/**
	 * Invalid-value messages already logged this request, as keys; survives flush_cache().
	 *
	 * @since 2.0.0
	 * @var array<string,true>
	 */
	private array $logged_errors = array();

	/**
	 * Get a string setting.
	 *
	 * @since 2.0.0
	 * @param string $key Option name, an OPTION_* constant.
	 * @return string
	 * @throws \LogicException When $key is not a string setting.
	 */
	public function get_string( string $key ): string {
		$value = $this->get_value( $key );

		if ( ! is_string( $value ) ) {
			throw new \LogicException( sprintf( 'VerifyTrusted: %s is not a string setting.', esc_html( $key ) ) );
		}

		return $value;
	}

	/**
	 * Get an integer setting.
	 *
	 * @since 2.0.0
	 * @param string $key Option name, an OPTION_* constant.
	 * @return int
	 * @throws \LogicException When $key is not an integer setting.
	 */
	public function get_int( string $key ): int {
		$value = $this->get_value( $key );

		if ( ! is_int( $value ) ) {
			throw new \LogicException( sprintf( 'VerifyTrusted: %s is not an integer setting.', esc_html( $key ) ) );
		}

		return $value;
	}

	/**
	 * Get a boolean setting.
	 *
	 * @since 2.0.0
	 * @param string $key Option name, an OPTION_* constant.
	 * @return bool
	 * @throws \LogicException When $key is not a boolean setting.
	 */
	public function get_bool( string $key ): bool {
		$value = $this->get_value( $key );

		if ( ! is_bool( $value ) ) {
			throw new \LogicException( sprintf( 'VerifyTrusted: %s is not a boolean setting.', esc_html( $key ) ) );
		}

		return $value;
	}

	/**
	 * Drop the loaded settings when one of them is added, updated or deleted.
	 *
	 * @since 2.0.0
	 * @param mixed $option_name Name of the option that changed.
	 */
	public function flush_cache( mixed $option_name ): void {
		if ( is_string( $option_name ) && array_key_exists( $option_name, $this->get_rules() ) ) {
			$this->values = null;
		}
	}

	/**
	 * Get one validated setting, loading them all on first use.
	 *
	 * @since 2.0.0
	 * @param string $key Option name.
	 * @return mixed
	 * @throws \LogicException When $key is not a setting.
	 */
	private function get_value( string $key ): mixed {
		$values = $this->load();

		if ( ! array_key_exists( $key, $values ) ) {
			throw new \LogicException( sprintf( 'VerifyTrusted: %s is not a setting.', esc_html( $key ) ) );
		}

		return $values[ $key ];
	}

	/**
	 * Read and validate every setting, logging each stored value that fails validation.
	 *
	 * A missing option or a blank string takes the default silently; an invalid
	 * stored value takes the default and is logged.
	 *
	 * @since 2.0.0
	 * @return array<string,mixed>
	 */
	private function load(): array {
		if ( null === $this->values ) {
			$defaults = get_default_settings();
			$values   = array();

			foreach ( $this->get_rules() as $key => $rule ) {
				// A null default marks a missing option: get_option() never returns null for a stored one.
				$stored = get_option( $key, null );
				$value  = $defaults[ $key ];

				if ( null !== $stored ) {
					$validated = ( $rule['validate'] )( $stored );

					if ( null === $validated ) {
						$this->log_error_once(
							sprintf(
								'%s: stored value %s is not valid; using the default %s.',
								$key,
								wp_json_encode( $stored ),
								wp_json_encode( $value )
							)
						);
					} elseif ( '' === $validated ) {
						// Blank text setting: the default applies.
					} else {
						$value = $validated;
					}
				}

				$values[ $key ] = $value;
			}

			$this->values = $values;
		}

		return $this->values;
	}

	/**
	 * Get the validation rules for every setting, keyed by option name.
	 *
	 * 'validate' returns the cleaned value, or null when the value is not valid.
	 * 'sanitize' names the method register_setting() calls on save; null for a
	 * setting with no field on the settings page, which must not be registered,
	 * because saving the page writes null to every registered option it lacks.
	 *
	 * @since 2.0.0
	 * @return array<string,array{type: string, validate: callable, sanitize: ?string}>
	 */
	private function get_rules(): array {
		if ( null === $this->rules ) {
			$this->rules = array(
				OPTION_CACHE_HOURS              => array(
					'type'     => 'integer',
					'validate' => fn( mixed $value ): ?int => $this->validate_range( $value, CACHE_HOURS_MIN, CACHE_HOURS_MAX ),
					'sanitize' => 'sanitize_cache_hours',
				),
				OPTION_DELETE_DATA_ON_UNINSTALL => array(
					'type'     => 'boolean',
					'validate' => fn( mixed $value ): ?bool => $this->validate_boolean( $value ),
					'sanitize' => 'sanitize_checkbox',
				),
				OPTION_COMPANY_DOMAIN           => array(
					'type'     => 'string',
					'validate' => fn( mixed $value ): ?string => $this->validate_text( $value ),
					'sanitize' => null,
				),
			);
		}

		return $this->rules;
	}

	/**
	 * Validate an integer within a range; numeric strings are accepted.
	 *
	 * @since 2.0.0
	 * @param mixed $value   Value to check.
	 * @param int   $minimum Lowest accepted value.
	 * @param int   $maximum Highest accepted value.
	 * @return ?int The integer, or null if it is not an integer in range.
	 */
	private function validate_range( mixed $value, int $minimum, int $maximum ): ?int {
		$number = filter_var(
			$value,
			FILTER_VALIDATE_INT,
			array(
				'options' => array(
					'min_range' => $minimum,
					'max_range' => $maximum,
				),
			)
		);

		return false === $number ? null : $number;
	}

	/**
	 * Validate a boolean; '1', 'yes', 'on', 'true' and their opposites are accepted.
	 *
	 * @since 2.0.0
	 * @param mixed $value Value to check.
	 * @return ?bool The boolean, or null if the value is not recognisably one.
	 */
	private function validate_boolean( mixed $value ): ?bool {
		return filter_var( $value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE );
	}

	/**
	 * Validate a single line of text.
	 *
	 * @since 2.0.0
	 * @param mixed $value Value to check.
	 * @return ?string The sanitised text, possibly '', or null if it is not a string.
	 */
	private function validate_text( mixed $value ): ?string {
		return is_string( $value ) ? sanitize_text_field( $value ) : null;
	}

	/**
	 * Log a settings problem; always written, whatever WP_DEBUG says.
	 *
	 * @since 2.0.0
	 * @param string $message Message to log.
	 */
	private function log_error( string $message ): void {
		error_log( __NAMESPACE__ . ' Settings [error]: ' . $message ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- Invalid stored settings log unconditionally.
	}

	/**
	 * Log a settings problem unless the same message was already logged this request.
	 *
	 * @since 2.0.0
	 * @param string $message Message to log.
	 */
	private function log_error_once( string $message ): void {
		if ( ! array_key_exists( $message, $this->logged_errors ) ) {
			$this->logged_errors[ $message ] = true;
			$this->log_error( $message );
		}
	}

	/**
	 * Add settings page to WordPress admin menu.
	 *
	 * @since 2.0.0
	 */
	public function add_settings_page(): void {
		add_options_page(
			/* translators: %s is the plugin name, VerifyTrusted */
			sprintf( __( '%s Settings', 'verifytrusted' ), PLUGIN_NAME ),
			PLUGIN_NAME,
			SETTINGS_CAPABILITY,
			SETTINGS_PAGE_SLUG,
			array( $this, 'render_settings_page' )
		);
	}

	/**
	 * Send the page's address before 2.0.0 (admin.php?page=verifytrusted) to the new one.
	 *
	 * Runs on admin_menu because WordPress refuses the old address before admin_init.
	 * The redirect is temporary, as browsers would remember a permanent one after going back to 1.4.0.
	 *
	 * @since 2.0.0
	 */
	public function redirect_old_page(): void {
		global $pagenow;

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only compares the requested page's name.
		$requested_page = isset( $_GET['page'] ) && is_string( $_GET['page'] ) ? sanitize_key( $_GET['page'] ) : '';

		if ( 'admin.php' === $pagenow && SETTINGS_PAGE_SLUG === $requested_page && current_user_can( SETTINGS_CAPABILITY ) ) {
			wp_safe_redirect( $this->get_page_url() );
			exit;
		}
	}

	/**
	 * Fetch every company again, then return to the settings page.
	 *
	 * @since 2.0.0
	 */
	public function refresh_all(): void {
		if ( ! current_user_can( SETTINGS_CAPABILITY ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'verifytrusted' ), '', array( 'response' => 403 ) );
		}

		check_admin_referer( ACTION_REFRESH_ALL );

		$late_count = Plugin::instance()->get_company_store()->refresh_all();

		wp_safe_redirect( add_query_arg( QUERY_REFRESHED, 0 === $late_count ? REFRESHED_ALL : REFRESHED_NOT_ALL, $this->get_page_url() ) );
		exit;
	}

	/**
	 * Get what the settings page says about each stored company.
	 *
	 * @since 2.0.0
	 * @return array<int,array{domain: string, name: string, node: string, updated: string, problem: string}>
	 */
	private function get_company_rows(): array {
		$node_list = Plugin::instance()->get_node_list();
		$rows      = array();

		foreach ( Plugin::instance()->get_company_store()->get_all() as $record ) {
			if ( COMPANY_STATUS_MISSING === $record['status'] ) {
				$problem = __( 'No company with this website address was found on VerifyTrusted.', 'verifytrusted' );
			} elseif ( '' !== $record['last_error'] ) {
				$problem = $record['last_error'];
			} else {
				$problem = implode( ', ', array_unique( array_filter( array_column( $record['parts'], 'error' ) ) ) );
			}

			$rows[] = array(
				'domain'  => $record['domain'],
				'name'    => $record['company']['name'] ?? '',
				'node'    => $node_list->get_node( $record['node'] )['name'] ?? '',
				'updated' => $record['refreshed_at'] > 0
					? sprintf( /* translators: %s is a length of time, such as "2 hours" */ __( '%s ago', 'verifytrusted' ), human_time_diff( $record['refreshed_at'] ) )
					: '',
				'problem' => $problem,
			);
		}

		return $rows;
	}

	/**
	 * Get the host names that have failed several times in a row.
	 *
	 * @since 2.0.0
	 * @return string[]
	 */
	private function get_failing_hosts(): array {
		$hosts = array();

		foreach ( Plugin::instance()->get_api_client()->get_failing_nodes() as $node_slug ) {
			$node = Plugin::instance()->get_node_list()->get_node( $node_slug );

			if ( ! is_null( $node ) ) {
				$hosts[] = (string) wp_parse_url( $node['api_url'], PHP_URL_HOST );
			}
		}

		return $hosts;
	}

	/**
	 * Check whether the site seems to keep copies of whole pages.
	 *
	 * @since 2.0.0
	 * @return bool
	 */
	private function has_page_cache(): bool {
		return ( defined( 'WP_CACHE' ) && WP_CACHE ) || file_exists( WP_CONTENT_DIR . '/advanced-cache.php' ) || defined( 'LSCWP_V' );
	}

	/**
	 * Get the settings page's URL.
	 *
	 * @since 2.0.0
	 * @return string
	 */
	private function get_page_url(): string {
		return admin_url( 'options-general.php?page=' . SETTINGS_PAGE_SLUG );
	}

	/**
	 * Add a Settings link first in the plugin's row on the Plugins screen.
	 *
	 * @since 2.0.0
	 *
	 * @param mixed $action_links The row's action links.
	 *
	 * @return mixed
	 */
	public function add_settings_action_link( mixed $action_links ): mixed {
		if ( ! is_array( $action_links ) || ! current_user_can( SETTINGS_CAPABILITY ) ) {
			return $action_links;
		}

		$settings_link = sprintf(
			'<a href="%s">%s</a>',
			esc_url( $this->get_page_url() ),
			esc_html_x( 'Settings', 'plugin action link', 'verifytrusted' )
		);

		return array_merge( array( 'settings' => $settings_link ), $action_links );
	}

	/**
	 * Register every setting that has a field on the settings page.
	 *
	 * @since 2.0.0
	 */
	public function register_settings(): void {
		$defaults = get_default_settings();

		foreach ( $this->get_rules() as $key => $rule ) {
			if ( null === $rule['sanitize'] ) {
				continue;
			}

			register_setting(
				SETTINGS_GROUP,
				$key,
				array(
					'type'              => $rule['type'],
					'sanitize_callback' => array( $this, $rule['sanitize'] ),
					'default'           => $defaults[ $key ],
				)
			);
		}
	}

	/**
	 * Sanitize the cache lifetime; a value out of range saves as the default.
	 *
	 * @since 2.0.0
	 * @param mixed $value Input value.
	 * @return int
	 */
	public function sanitize_cache_hours( mixed $value ): int {
		return $this->validate_range( $value, CACHE_HOURS_MIN, CACHE_HOURS_MAX ) ?? DEFAULT_CACHE_HOURS;
	}

	/**
	 * Sanitize a checkbox setting; an unticked box is absent from the form, so saves as false.
	 *
	 * @since 2.0.0
	 * @param mixed $value Input value.
	 * @return bool
	 */
	public function sanitize_checkbox( mixed $value ): bool {
		return $this->validate_boolean( $value ) ?? false;
	}

	/**
	 * Render the settings page.
	 *
	 * @since 2.0.0
	 */
	public function render_settings_page(): void {
		if ( ! current_user_can( SETTINGS_CAPABILITY ) ) {
			return;
		}

		$cache_hours              = $this->get_int( OPTION_CACHE_HOURS );
		$delete_data_on_uninstall = $this->get_bool( OPTION_DELETE_DATA_ON_UNINSTALL );
		$site_company             = Plugin::instance()->get_company_store()->get_site_company();
		$companies                = $this->get_company_rows();
		$failing_hosts            = $this->get_failing_hosts();
		$has_page_cache           = $this->has_page_cache();
		// Saving the settings returns to the same address, so the refresh message would show again.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only picks which message to show.
		$refresh_result = isset( $_GET['settings-updated'] ) ? '' : sanitize_key( $_GET[ QUERY_REFRESHED ] ?? '' );

		require VTRUST_PATH . 'views/settings-page.php';
	}
}
