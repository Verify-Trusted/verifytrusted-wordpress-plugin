<?php
/**
 * Plugin Name:       Verify Trusted Reviews
 * Plugin URI:        https://www.verifytrusted.com/
 * Description:       Display aggregated reviews from Verify Trusted on your site.
 * Version:           1.5.0
 * Requires at least: 6.9
 * Requires PHP:      8.2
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

define( 'VTRUST_VERSION', '1.5.0' );
define( 'VTRUST_FILE', __FILE__ );
define( 'VTRUST_PATH', plugin_dir_path( __FILE__ ) );
define( 'VTRUST_URL', plugin_dir_url( __FILE__ ) );
define( 'VTRUST_BASENAME', plugin_basename( __FILE__ ) );

require_once VTRUST_PATH . 'constants.php';
require_once VTRUST_PATH . 'functions-private.php';

require_once VTRUST_PATH . 'includes/class-hosts.php';
require_once VTRUST_PATH . 'includes/class-loader-shortcode.php';
require_once VTRUST_PATH . 'includes/class-settings.php';
require_once VTRUST_PATH . 'includes/class-plugin.php';

/**
 * Start the plugin.
 *
 * @since 2.0.0
 */
function vtrust_plugin_run(): void {
	Verify_Trusted\Plugin::instance()->run();
}
vtrust_plugin_run();
