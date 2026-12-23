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

		// Front end.
		add_action( 'init', array( $this, 'load_textdomain' ) );
		add_action( 'init', array( $this->get_loader_shortcode(), 'register' ) );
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
