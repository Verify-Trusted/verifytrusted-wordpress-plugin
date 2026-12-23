<?php
/**
 * The [verify_trusted_reviews] shortcode.
 *
 * @package Verify_Trusted
 */

namespace Verify_Trusted;

// Exit if accessed directly.
defined( 'ABSPATH' ) || die();

/**
 * Prints VerifyTrusted's own loader script, which draws the widget in the browser.
 *
 * @since 2.0.0
 */
class Loader_Shortcode {

	/**
	 * Register the shortcode.
	 *
	 * @since 2.0.0
	 */
	public function register(): void {
		add_shortcode( SHORTCODE_LOADER, array( $this, 'render' ) );
	}

	/**
	 * Render the shortcode from the stored widget id, making no request.
	 *
	 * @since 2.0.0
	 * @return string Empty in the admin area, during AJAX, or when no widget is stored.
	 */
	public function render(): string {
		$widget_uuid = get_option( OPTION_WIDGET_UUID, '' );
		$loader_html = '';

		if ( ! is_admin() && ! wp_doing_ajax() && is_string( $widget_uuid ) && '' !== $widget_uuid ) {
			$loader_html = sprintf(
				'<div class="%s">%s</div>',
				esc_attr( implode( ' ', $this->get_container_classes() ) ),
				wp_get_script_tag(
					array(
						'src'   => $this->get_loader_url( $widget_uuid ),
						'async' => true,
					)
				)
			);
		}

		return $loader_html;
	}

	/**
	 * Get the loader script's URL for a widget.
	 *
	 * @since 2.0.0
	 * @param string $widget_uuid Widget id.
	 * @return string
	 */
	private function get_loader_url( string $widget_uuid ): string {
		$admin_host = Plugin::instance()->get_hosts()->get_url( HOST_KEY_ADMIN );
		$loader_url = $admin_host . LOADER_SCRIPT_PATH . '?' . rawurlencode( $widget_uuid );

		/**
		 * Filter the loader script's URL.
		 *
		 * @since 1.4.0
		 *
		 * @param string $loader_url  The loader's full URL.
		 * @param string $widget_uuid The widget id.
		 * @param string $admin_host  The host serving the loader.
		 */
		$filtered = apply_filters( 'verifytrusted_loader_src', $loader_url, $widget_uuid, $admin_host );

		return is_string( $filtered ) ? $filtered : $loader_url;
	}

	/**
	 * Get the CSS classes for the element around the loader.
	 *
	 * @since 2.0.0
	 * @return string[]
	 */
	private function get_container_classes(): array {
		$default_classes = array( LOADER_CONTAINER_CLASS );

		/**
		 * Filter the CSS classes of the element around the loader.
		 *
		 * @since 1.4.0
		 *
		 * @param string[] $classes The classes.
		 */
		$filtered = apply_filters( 'verifytrusted_widget_container_classes', $default_classes );
		$classes  = is_array( $filtered ) ? array_filter( $filtered, 'is_string' ) : $default_classes;

		return array_unique( array_filter( array_map( 'sanitize_html_class', $classes ) ) );
	}
}
