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
	 * Render the shortcode.
	 *
	 * @since 2.0.0
	 * @param mixed $attributes Shortcode attributes; '' when there are none.
	 * @return string Empty in the admin area, during AJAX, or when the company has no known widget.
	 */
	public function render( mixed $attributes = '' ): string {
		$typed_company = is_array( $attributes ) && is_string( $attributes['company'] ?? null ) ? trim( $attributes['company'] ) : '';

		return $this->get_html( $typed_company );
	}

	/**
	 * Get the loader script and the element around it.
	 *
	 * @since 2.0.0
	 * @param string $typed_company A company's website; '' for the site's own.
	 * @param array  $more_classes  More CSS classes for the element.
	 * @return string Empty in the admin area, during AJAX, or when the company has no known widget.
	 */
	public function get_html( string $typed_company, array $more_classes = array() ): string {
		$loader_html = '';

		if ( is_admin() || wp_doing_ajax() ) {
			return $loader_html;
		}

		$widget = '' === $typed_company ? $this->get_site_widget() : $this->get_company_widget( normalise_company_domain( $typed_company ), FETCH_VISITOR );

		if ( '' !== $widget['uuid'] ) {
			$loader_html = sprintf(
				'<div class="%s">%s</div>',
				esc_attr( implode( ' ', $this->get_container_classes( $more_classes ) ) ),
				wp_get_script_tag(
					array_filter(
						array(
							'src'          => $this->get_loader_url( $widget['uuid'] ),
							'async'        => true,
							// The loader already asks this address by default, so only another one is named.
							'data-api-url' => API_HOST_PRODUCTION === $widget['api_url'] ? '' : $widget['api_url'],
						)
					)
				)
			);
		}

		return $loader_html;
	}

	/**
	 * Get the site's own widget, from the id 1.4.0 stored or from the site's company.
	 *
	 * With a stored id no request is made, and the plugin's own record only supplies newer details.
	 *
	 * @since 2.0.0
	 * @return array{uuid: string, api_url: string}
	 */
	private function get_site_widget(): array {
		$stored_uuid = get_option( OPTION_WIDGET_UUID, '' );
		$has_uuid    = is_string( $stored_uuid ) && '' !== $stored_uuid;
		$domain      = Plugin::instance()->get_company_store()->get_site_company()['domain'];
		$widget      = $this->get_company_widget( $domain, $has_uuid ? FETCH_NEVER : FETCH_VISITOR, $has_uuid );

		return '' === $widget['uuid'] && $has_uuid
			? array(
				'uuid'    => $stored_uuid,
				'api_url' => API_HOST_PRODUCTION,
			)
			: $widget;
	}

	/**
	 * Get a company's widget.
	 *
	 * @since 2.0.0
	 * @param string $domain        The company's domain.
	 * @param string $fetch_mode    One of the FETCH_* constants.
	 * @param bool   $is_exact_only Whether to refuse another company on the same domain.
	 * @return array{uuid: string, api_url: string} The uuid is '' when there is none.
	 */
	private function get_company_widget( string $domain, string $fetch_mode, bool $is_exact_only = false ): array {
		$store     = Plugin::instance()->get_company_store();
		$record    = $store->get( $domain, '', $fetch_mode );
		$is_usable = COMPANY_STATUS_FOUND === $record['status'] && ( ! $is_exact_only || $record['company']['is_exact'] );

		// An overridden API host is this site's own business, as it was in 1.4.0.
		$api_url = Plugin::instance()->get_node_list()->is_overridden() ? API_HOST_PRODUCTION : $store->get_node_address( $record );

		return array(
			'uuid'    => $is_usable ? $record['company']['widget_uuid'] : '',
			'api_url' => '' === $api_url ? API_HOST_PRODUCTION : $api_url,
		);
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
	 * @param array $more_classes Classes to add to the usual one.
	 * @return string[]
	 */
	private function get_container_classes( array $more_classes ): array {
		$default_classes = array_merge( array_filter( $more_classes, 'is_string' ), array( LOADER_CONTAINER_CLASS ) );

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
