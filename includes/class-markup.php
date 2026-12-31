<?php
/**
 * Markup shared by the blocks.
 *
 * @package Verify_Trusted
 */

namespace Verify_Trusted;

// Exit if accessed directly.
defined( 'ABSPATH' ) || die();

/**
 * Prints ratings, images and style values. Everything returned is escaped.
 *
 * @since 2.0.0
 */
class Markup {

	/**
	 * Get a row of stars, filled in proportion to a rating.
	 *
	 * @since 2.0.0
	 * @param float $rating Rating from 0 to 5.
	 * @return string
	 */
	public function get_stars( float $rating ): string {
		return sprintf(
			'<span class="verifytrusted-stars" role="img" aria-label="%s" style="--verifytrusted-rating:%s%%"></span>',
			esc_attr(
				sprintf(
					/* translators: 1: rating, such as 4.5, 2: highest possible rating */
					__( 'Rated %1$s out of %2$s', 'verifytrusted' ),
					$this->format_rating( $rating ),
					number_format_i18n( RATING_MAX )
				)
			),
			esc_attr( number_format( 100 * $rating / RATING_MAX, 1, '.', '' ) )
		);
	}

	/**
	 * Get a thumb with "Recommends" or "Doesn't recommend".
	 *
	 * @since 2.0.0
	 * @param bool $is_recommended Which way the review went.
	 * @return string
	 */
	public function get_recommendation( bool $is_recommended ): string {
		return sprintf(
			'<span class="verifytrusted-recommendation%s"><span class="verifytrusted-thumb" aria-hidden="true"></span> %s</span>',
			$is_recommended ? '' : ' verifytrusted-recommendation--no',
			$is_recommended
				? esc_html_x( 'Recommends', 'verb; the reviewer recommends the company', 'verifytrusted' )
				: esc_html_x( 'Doesn’t recommend', 'verb; the reviewer does not recommend the company', 'verifytrusted' )
		);
	}

	/**
	 * Get a review site's logo; '' when there isn't one.
	 *
	 * @since 2.0.0
	 * @param string $logo_url The logo's address.
	 * @return string Decorative, as the site's name is always printed beside it.
	 */
	public function get_logo( string $logo_url ): string {
		$safe_url = esc_url( $logo_url, array( 'https' ) );

		return '' === $safe_url ? '' : sprintf( '<img class="verifytrusted-logo" src="%s" alt="" loading="lazy" decoding="async" />', $safe_url );
	}

	/**
	 * Write a rating with one decimal place, as VerifyTrusted's own pages do, in the site's number format.
	 *
	 * @since 2.0.0
	 * @param float $rating Rating from 0 to 5.
	 * @return string
	 */
	public function format_rating( float $rating ): string {
		return number_format_i18n( $rating, 1 );
	}

	/**
	 * Turn block attributes into CSS custom properties. Anything unset or unsafe is left to the stylesheet.
	 *
	 * @since 2.0.0
	 * @param array<string,mixed>  $attributes Block attributes.
	 * @param array<string,string> $properties CSS property suffix => attribute name.
	 * @return string For a style attribute; not yet escaped.
	 */
	public function get_style( array $attributes, array $properties ): string {
		$declarations = array();

		foreach ( $properties as $property => $attribute_name ) {
			$value = $attributes[ $attribute_name ] ?? null;

			if ( is_int( $value ) ) {
				$css_value = str_starts_with( $property, 'columns' ) || 'lines' === $property ? (string) $value : $value . 'px';
			} else {
				$css_value = $this->read_color( $value );
			}

			if ( '' !== $css_value ) {
				$declarations[] = '--verifytrusted-' . $property . ':' . $css_value;
			}
		}

		return implode( ';', $declarations );
	}

	/**
	 * Get the properties that every kind of card shares.
	 *
	 * @since 2.0.0
	 * @return array<string,string> CSS property suffix => attribute name.
	 */
	public function get_card_properties(): array {
		return array(
			'columns'               => 'columns',
			'columns-tablet'        => 'columns_tablet',
			'columns-mobile'        => 'columns_mobile',
			'gap'                   => 'gap',
			'card-background'       => 'card_background',
			'card-border-color'     => 'card_border_color',
			'card-border-width'     => 'card_border_width',
			'card-radius'           => 'card_radius',
			'card-padding'          => 'card_padding',
			'star-color'            => 'star_color',
			'recommended-color'     => 'recommended_color',
			'not-recommended-color' => 'not_recommended_color',
		);
	}

	/**
	 * Check whether a value is a colour the blocks accept.
	 *
	 * @since 2.0.0
	 * @param mixed $value Value to check.
	 * @return bool
	 */
	public function is_color( mixed $value ): bool {
		return '' !== $this->read_color( $value );
	}

	/**
	 * Read a colour: hex, rgb(), hsl(), a name, or a theme colour's variable.
	 *
	 * @since 2.0.0
	 * @param mixed $value Value to read.
	 * @return string '' when it isn't one.
	 */
	private function read_color( mixed $value ): string {
		$color    = is_string( $value ) ? trim( $value ) : '';
		$is_color = 1 === preg_match( '/^(?:#[0-9a-f]{3,8}|[a-z]{3,30}|(?:rgb|hsl)a?\([0-9.,%\/ deg]{5,60}\)|var\(--[a-z0-9-]{1,100}\))$/Di', $color );

		return $is_color ? $color : '';
	}
}
