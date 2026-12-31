<?php
/**
 * Functions from earlier versions, kept so that themes calling them still work.
 *
 * @package Verify_Trusted
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || die();

if ( ! function_exists( 'vtrust_simple_widget_html' ) ) {
	/**
	 * Print the site's review widget.
	 *
	 * @since 1.0.0
	 * @deprecated 2.0.0 Use the [verify_trusted_reviews] shortcode, or the Review Cards block.
	 *
	 * @param mixed $classes More CSS classes for the element around the widget.
	 */
	function vtrust_simple_widget_html( $classes = array() ): void {
		_deprecated_function( __FUNCTION__, '2.0.0', "do_shortcode( '[verify_trusted_reviews]' )" );

		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- get_html() escapes everything it prints.
		echo Verify_Trusted\Plugin::instance()->get_loader_shortcode()->get_html( '', is_array( $classes ) ? $classes : array() );
	}
}
