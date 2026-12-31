<?php
/**
 * Plugin Name:       Verify Trusted Reviews
 * Plugin URI:        https://www.verifytrusted.com/
 * Description:       Display aggregated reviews from Verify Trusted on your site.
 * Version: 2.1.0-beta4
 * Requires at least: 6.9
 * Requires PHP:      8.3
 * Author:            Verify Trusted
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       verifytrusted
 * Domain Path:       /languages
 *
 * @package Verify_Trusted
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || die();

define( 'VTRUST_VERSION', '2.1.0-beta4' );
define( 'VTRUST_FILE', __FILE__ );
define( 'VTRUST_PATH', plugin_dir_path( __FILE__ ) );
define( 'VTRUST_URL', plugin_dir_url( __FILE__ ) );
define( 'VTRUST_BASENAME', plugin_basename( __FILE__ ) );

require_once VTRUST_PATH . 'constants.php';
require_once VTRUST_PATH . 'functions-private.php';
require_once VTRUST_PATH . 'functions-deprecated.php';

require_once VTRUST_PATH . 'includes/class-abilities.php';
require_once VTRUST_PATH . 'includes/class-api-answer.php';
require_once VTRUST_PATH . 'includes/class-api-client.php';
require_once VTRUST_PATH . 'includes/class-blocks.php';
require_once VTRUST_PATH . 'includes/class-company-reader.php';
require_once VTRUST_PATH . 'includes/class-company-store.php';
require_once VTRUST_PATH . 'includes/class-hosts.php';
require_once VTRUST_PATH . 'includes/class-loader-shortcode.php';
require_once VTRUST_PATH . 'includes/class-markup.php';
require_once VTRUST_PATH . 'includes/class-node-list.php';
require_once VTRUST_PATH . 'includes/class-review-cards.php';
require_once VTRUST_PATH . 'includes/class-settings.php';
require_once VTRUST_PATH . 'includes/class-source-totals.php';
require_once VTRUST_PATH . 'includes/class-trust-seal.php';
require_once VTRUST_PATH . 'includes/class-plugin.php';

/**
 * Stop the scheduled events when the plugin is deactivated.
 *
 * @since 2.0.0
 */
function vtrust_deactivate(): void {
	wp_unschedule_hook( Verify_Trusted\EVENT_DAILY );
	wp_unschedule_hook( Verify_Trusted\EVENT_REFRESH_COMPANY );
}
register_deactivation_hook( __FILE__, 'vtrust_deactivate' );

/**
 * Start the plugin.
 *
 * @since 2.0.0
 */
function vtrust_plugin_run(): void {
	Verify_Trusted\Plugin::instance()->run();
}
vtrust_plugin_run();
