<?php
/**
 * Helpers private to the plugin.
 *
 * @package Verify_Trusted
 */

namespace Verify_Trusted;

// Exit if accessed directly.
defined( 'ABSPATH' ) || die();

/**
 * Get the default settings, keyed by option name.
 *
 * @since 2.0.0
 * @return array<string,mixed>
 */
function get_default_settings(): array {
	return array(
		OPTION_CACHE_HOURS              => DEFAULT_CACHE_HOURS,
		OPTION_DELETE_DATA_ON_UNINSTALL => DEFAULT_DELETE_DATA_ON_UNINSTALL,
		OPTION_COMPANY_DOMAIN           => '',
	);
}

/**
 * Make text lower case. WordPress has no stand-in for this function on servers without mbstring.
 *
 * @since 2.0.0
 * @param string $text UTF-8 text.
 * @return string Without mbstring, only A to Z change.
 */
function to_lower_case( string $text ): string {
	return function_exists( 'mb_strtolower' ) ? mb_strtolower( $text, 'UTF-8' ) : strtolower( $text );
}

/**
 * Make text upper case, as to_lower_case() does the opposite.
 *
 * @since 2.0.0
 * @param string $text UTF-8 text.
 * @return string Without mbstring, only a to z change.
 */
function to_upper_case( string $text ): string {
	return function_exists( 'mb_strtoupper' ) ? mb_strtoupper( $text, 'UTF-8' ) : strtoupper( $text );
}

/**
 * Tidy a company's domain and optional path as a person might type it.
 *
 * Keeps "www.", because a company can be held separately with and without it.
 *
 * @since 2.0.0
 * @param mixed $value Text such as "https://Example.com/branches/london/".
 * @return string Such as "example.com/branches/london", or '' when it isn't a domain.
 */
function normalise_company_domain( mixed $value ): string {
	$text   = is_string( $value ) ? trim( $value ) : '';
	$text   = (string) preg_replace( '#^(https?:)?//#i', '', $text );
	$text   = (string) preg_replace( '/[?\#].*$/s', '', $text );
	$pieces = explode( '/', trim( $text, '/' ), 2 );
	$host   = to_lower_case( $pieces[0] );
	$path   = (string) preg_replace( '#/+#', '/', $pieces[1] ?? '' );
	$domain = '' === $path ? $host : $host . '/' . $path;

	$is_host_valid = 1 === preg_match( '/^(?:[\p{L}\p{N}](?:[\p{L}\p{N}-]*[\p{L}\p{N}])?\.)+[\p{L}\p{N}-]{2,}$/Du', $host );
	$is_path_valid = 1 === preg_match( '#^[\p{L}\p{N}._~%/-]*$#Du', $path ) && ! in_array( '..', explode( '/', $path ), true );

	return $is_host_valid && $is_path_valid && mb_strlen( $domain ) <= COMPANY_DOMAIN_MAX ? $domain : '';
}

/**
 * Log a failure; always written, whatever WP_DEBUG says.
 *
 * @since 2.0.0
 * @param string $message Message to log.
 */
function log_error( string $message ): void {
	error_log( __NAMESPACE__ . ' [error]: ' . $message ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- Failures log unconditionally.
}
