<?php
/**
 * The main plugin class.
 *
 * @package Verify_Trusted
 */

namespace Verify_Trusted;

// Exit if accessed directly.
defined( 'ABSPATH' ) || die();

/**
 * Wires every hook and owns the shared objects.
 *
 * @since 2.0.0
 */
class Plugin {

	/**
	 * Single instance of the class.
	 *
	 * @since 2.0.0
	 * @var ?Plugin
	 */
	private static ?Plugin $instance = null;

	/**
	 * Settings; created on first use.
	 *
	 * @since 2.0.0
	 * @var ?Settings
	 */
	private ?Settings $settings = null;

	/**
	 * VerifyTrusted hosts; created on first use.
	 *
	 * @since 2.0.0
	 * @var ?Hosts
	 */
	private ?Hosts $hosts = null;

	/**
	 * The loader shortcode; created on first use.
	 *
	 * @since 2.0.0
	 * @var ?Loader_Shortcode
	 */
	private ?Loader_Shortcode $loader_shortcode = null;

	/**
	 * VerifyTrusted requests; created on first use.
	 *
	 * @since 2.0.0
	 * @var ?Api_Client
	 */
	private ?Api_Client $api_client = null;

	/**
	 * The API node list; created on first use.
	 *
	 * @since 2.0.0
	 * @var ?Node_List
	 */
	private ?Node_List $node_list = null;

	/**
	 * Reads API data; created on first use.
	 *
	 * @since 2.0.0
	 * @var ?Company_Reader
	 */
	private ?Company_Reader $company_reader = null;

	/**
	 * Stored companies and reviews; created on first use.
	 *
	 * @since 2.0.0
	 * @var ?Company_Store
	 */
	private ?Company_Store $company_store = null;

	/**
	 * Get the single instance.
	 *
	 * @since 2.0.0
	 * @return Plugin
	 */
	public static function instance(): Plugin {
		if ( is_null( self::$instance ) ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Get the settings.
	 *
	 * @since 2.0.0
	 * @return Settings
	 */
	public function get_settings(): Settings {
		if ( is_null( $this->settings ) ) {
			$this->settings = new Settings();
		}

		return $this->settings;
	}

	/**
	 * Get the VerifyTrusted hosts.
	 *
	 * @since 2.0.0
	 * @return Hosts
	 */
	public function get_hosts(): Hosts {
		if ( is_null( $this->hosts ) ) {
			$this->hosts = new Hosts();
		}

		return $this->hosts;
	}

	/**
	 * Get the loader shortcode.
	 *
	 * @since 2.0.0
	 * @return Loader_Shortcode
	 */
	public function get_loader_shortcode(): Loader_Shortcode {
		if ( is_null( $this->loader_shortcode ) ) {
			$this->loader_shortcode = new Loader_Shortcode();
		}

		return $this->loader_shortcode;
	}

	/**
	 * Get the Api_Client instance.
	 *
	 * @since 2.0.0
	 * @return Api_Client
	 */
	public function get_api_client(): Api_Client {
		if ( is_null( $this->api_client ) ) {
			$this->api_client = new Api_Client();
		}

		return $this->api_client;
	}

	/**
	 * Get the Node_List instance.
	 *
	 * @since 2.0.0
	 * @return Node_List
	 */
	public function get_node_list(): Node_List {
		if ( is_null( $this->node_list ) ) {
			$this->node_list = new Node_List();
		}

		return $this->node_list;
	}

	/**
	 * Get the Company_Reader instance.
	 *
	 * @since 2.0.0
	 * @return Company_Reader
	 */
	public function get_company_reader(): Company_Reader {
		if ( is_null( $this->company_reader ) ) {
			$this->company_reader = new Company_Reader();
		}

		return $this->company_reader;
	}

	/**
	 * Get the Company_Store instance.
	 *
	 * @since 2.0.0
	 * @return Company_Store
	 */
	public function get_company_store(): Company_Store {
		if ( is_null( $this->company_store ) ) {
			$this->company_store = new Company_Store();
		}

		return $this->company_store;
	}

	/**
	 * Attach every hook.
	 *
	 * @since 2.0.0
	 */
	public function run(): void {
		$settings = $this->get_settings();

		// Settings: reload validated values after any write, and the settings page.
		add_action( 'added_option', array( $settings, 'flush_cache' ) );
		add_action( 'updated_option', array( $settings, 'flush_cache' ) );
		add_action( 'deleted_option', array( $settings, 'flush_cache' ) );
		add_action( 'admin_menu', array( $settings, 'add_settings_page' ) );
		add_action( 'admin_menu', array( $settings, 'redirect_old_page' ) );
		add_action( 'admin_init', array( $settings, 'register_settings' ) );
		add_filter( 'plugin_action_links_' . VTRUST_BASENAME, array( $settings, 'add_settings_action_link' ) );

		// Stored companies: refreshes and daily upkeep.
		add_action( EVENT_REFRESH_COMPANY, array( $this->get_company_store(), 'refresh' ), 10, 1 );
		add_action( EVENT_DAILY, array( $this->get_company_store(), 'run_daily' ) );
		add_action( 'init', array( $this, 'schedule_daily_event' ) );
		add_action( 'shutdown', array( $this->get_company_store(), 'refresh_overdue' ), PHP_INT_MAX );

		// Front end.
		add_action( 'init', array( $this, 'load_textdomain' ) );
		add_action( 'init', array( $this->get_loader_shortcode(), 'register' ) );
	}

	/**
	 * Schedule the daily upkeep when it's missing, as an update doesn't run the activation hook.
	 *
	 * The random start stops every site asking VerifyTrusted at the same time.
	 *
	 * @since 2.0.0
	 */
	public function schedule_daily_event(): void {
		if ( ! wp_next_scheduled( EVENT_DAILY ) ) {
			wp_schedule_event( time() + wp_rand( MINUTE_IN_SECONDS, DAY_IN_SECONDS ), 'daily', EVENT_DAILY );
		}
	}

	/**
	 * Load the translations bundled in languages/.
	 *
	 * @since 2.0.0
	 */
	public function load_textdomain(): void {
		load_plugin_textdomain( 'verifytrusted', false, dirname( VTRUST_BASENAME ) . '/languages' );
	}
}
