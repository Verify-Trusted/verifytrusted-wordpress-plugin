<?php
/**
 * Uninstaller: deletes the plugin's options, only when the site has opted in.
 *
 * @package Verify_Trusted
 */

namespace Verify_Trusted;

// Bail out if not invoked by WordPress's uninstall handler.
defined( 'WP_UNINSTALL_PLUGIN' ) || die();

require_once __DIR__ . '/constants.php';

$vtrust_is_delete_enabled = (bool) filter_var(
	get_option( OPTION_DELETE_DATA_ON_UNINSTALL, DEFAULT_DELETE_DATA_ON_UNINSTALL ),
	FILTER_VALIDATE_BOOLEAN
);

if ( $vtrust_is_delete_enabled ) {
	global $wpdb;

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- One-off prefix lookup at uninstall; there is no API for it.
	$vtrust_option_names = $wpdb->get_col(
		$wpdb->prepare(
			"SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s",
			$wpdb->esc_like( OPTION_PREFIX ) . '%'
		)
	);

	foreach ( array_merge( $vtrust_option_names, array( OPTION_V1_COMPANY_DOMAIN, OPTION_V1_HAS_PATH ) ) as $vtrust_option_name ) {
		delete_option( $vtrust_option_name );
	}
}
