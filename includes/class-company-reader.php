<?php
/**
 * Reads VerifyTrusted's API data into the plugin's own shape.
 *
 * @package Verify_Trusted
 */

namespace Verify_Trusted;

// Exit if accessed directly.
defined( 'ABSPATH' ) || die();

/**
 * Takes the fields the plugin uses from each answer, with known types.
 *
 * Values are plain text and unescaped; the renderers escape them.
 *
 * @since 2.0.0
 */
class Company_Reader {

	/**
	 * Read a company.
	 *
	 * @since 2.0.0
	 * @param array $data Decoded answer.
	 * @return ?array{id: int, is_exact: bool, is_root: bool, name: string, average_rating: ?float, reviews_count: int, is_verified: bool, reputation_url: string, get_reviews_url: string, widget_uuid: string, seal_uuid: string} Null when it isn't a company.
	 */
	public function read_company( array $data ): ?array {
		$company_id     = $this->read_int( $data, 'id' );
		$reputation_url = $this->read_text( $data, 'reputation_page_url' );
		$match          = $this->read_text( $data, 'match' );

		if ( $company_id < 1 || ! in_array( $match, array( 'exact', 'fallback' ), true ) ) {
			return null;
		}

		return array(
			'id'              => $company_id,
			'is_exact'        => 'exact' === $match,
			// Held at the domain itself, and not at a path such as a branch.
			'is_root'         => 1 === preg_match( '#/reviews/[^/]+/?$#D', $reputation_url ),
			'name'            => $this->read_text( $data, 'name' ),
			'average_rating'  => $this->read_rating( $data, 'average_rating' ),
			'reviews_count'   => $this->read_int( $data, 'reviews_count' ),
			'is_verified'     => true === ( $data['is_verified'] ?? null ),
			'reputation_url'  => $reputation_url,
			'get_reviews_url' => $this->read_text( $data, 'get_reviews_page_url' ),
			'widget_uuid'     => $this->read_uuid( $data, 'widget_uuid' ),
			'seal_uuid'       => $this->read_uuid( $data, 'trust_seal_uuid' ),
		);
	}

	/**
	 * Read a widget feed's reviews, in the order given.
	 *
	 * @since 2.0.0
	 * @param array $data Decoded answer.
	 * @return ?array<int,array<string,mixed>> Null when it isn't a feed. A feed with no reviews is an empty array.
	 */
	public function read_reviews( array $data ): ?array {
		$entries = $this->read_list( $data['reviews'] ?? null, fn( array $entry ): bool => $this->read_int( $entry, 'id' ) > 0 );
		$reviews = array();

		if ( is_null( $entries ) ) {
			return null;
		}

		foreach ( $entries as $entry ) {
			$rating            = $this->read_rating( $entry, 'rating' );
			$is_recommendation = RATING_MODEL_RECOMMENDATION === $this->read_text( $entry, 'rating_model' );
			$is_recommended    = null;

			if ( $is_recommendation && is_bool( $entry['recommended'] ?? null ) ) {
				$is_recommended = $entry['recommended'];
			} elseif ( $is_recommendation && null !== $rating ) {
				$is_recommended = $rating >= RECOMMENDED_RATING_MIN;
			} else {
				// Stars, or a recommendation with nothing to say which way it went.
			}

			$reviews[] = array(
				'id'             => $this->read_int( $entry, 'id' ),
				'name'           => $this->read_text( $entry, 'reviewer_name' ),
				'avatar_url'     => $this->read_text( $entry, 'reviewer_avatar' ),
				'rating_model'   => $is_recommendation ? RATING_MODEL_RECOMMENDATION : RATING_MODEL_STARS,
				'rating'         => $rating,
				'is_recommended' => $is_recommended,
				'title'          => $this->read_text( $entry, 'title' ),
				'text'           => $this->read_text( $entry, 'text' ),
				'date'           => $this->read_text( $entry, 'date' ),
				'source_slug'    => $this->read_text( $entry, 'platform_slug' ),
				'source_name'    => $this->read_text( $entry, 'platform' ),
				'source_logo'    => $this->read_text( $entry, 'platform_logo' ),
				'source_url'     => $this->read_text( $entry, 'platform_page_url' ),
			);
		}

		return $reviews;
	}

	/**
	 * Read the totals for each review source, in the order given.
	 *
	 * @since 2.0.0
	 * @param array $data Decoded answer.
	 * @return ?array<int,array<string,mixed>> Null when it isn't a list of sources. An empty list is an empty array.
	 */
	public function read_sources( array $data ): ?array {
		$entries = $this->read_list( $data, fn( array $entry ): bool => is_array( $entry['platform'] ?? null ) && '' !== $this->read_text( $entry['platform'], 'slug' ) && '' !== $this->read_text( $entry['platform'], 'display_name' ) );
		$sources = array();

		if ( is_null( $entries ) ) {
			return null;
		}

		foreach ( $entries as $entry ) {
			$platform  = $entry['platform'];
			$sources[] = array(
				'slug'           => $this->read_text( $platform, 'slug' ),
				'reviews_slug'   => $this->read_text( $platform, 'reviews_slug' ),
				'name'           => $this->read_text( $platform, 'display_name' ),
				'logo'           => $this->read_text( $platform, 'logo' ),
				'url'            => $this->read_text( $entry, 'url' ),
				'reviews_count'  => $this->read_int( $entry, 'reviews_count' ),
				'average_rating' => $this->read_rating( $entry, 'average_rating' ),
				'rating_model'   => RATING_MODEL_RECOMMENDATION === $this->read_text( $platform, 'rating_model' ) ? RATING_MODEL_RECOMMENDATION : RATING_MODEL_STARS,
				// Some sources forbid showing these, so anything but a clear yes means no.
				'can_show_stars' => true === ( $platform['show_stars'] ?? null ),
				'can_show_score' => true === ( $platform['show_score'] ?? null ),
			);
		}

		return $sources;
	}

	/**
	 * Read a trust seal.
	 *
	 * @since 2.0.0
	 * @param array $data Decoded answer.
	 * @return ?array{image_url: string, width: int, height: int, link_url: string, alt_text: string} Null when it isn't a seal.
	 */
	public function read_seal( array $data ): ?array {
		return '' === $this->read_text( $data, 'seal_image_url' ) ? null : array(
			'image_url' => $this->read_text( $data, 'seal_image_url' ),
			'width'     => $this->read_int( $data, 'seal_image_width' ),
			'height'    => $this->read_int( $data, 'seal_image_height' ),
			'link_url'  => $this->read_text( $data, 'link_url' ),
			'alt_text'  => $this->read_text( $data, 'alt_text' ),
		);
	}

	/**
	 * Get the entries of a list that have their essential fields.
	 *
	 * @since 2.0.0
	 * @param mixed    $value     Value to read.
	 * @param callable $is_usable Checks an entry, given as an array.
	 * @return ?array<int,array> Null when it isn't a list, or nothing in it can be read.
	 */
	private function read_list( mixed $value, callable $is_usable ): ?array {
		$is_list = is_array( $value ) && array_is_list( $value );
		$entries = $is_list ? array_values( array_filter( $value, fn( mixed $entry ): bool => is_array( $entry ) && $is_usable( $entry ) ) ) : array();

		return $is_list && ( array() === $value || array() !== $entries ) ? $entries : null;
	}

	/**
	 * Read text; '' when it's missing or isn't text.
	 *
	 * @since 2.0.0
	 * @param array  $data Data to read from.
	 * @param string $key  Field name.
	 * @return string
	 */
	private function read_text( array $data, string $key ): string {
		return is_string( $data[ $key ] ?? null ) ? trim( wp_check_invalid_utf8( $data[ $key ], true ) ) : '';
	}

	/**
	 * Read a whole number of 0 or more; 0 when it's missing.
	 *
	 * @since 2.0.0
	 * @param array  $data Data to read from.
	 * @param string $key  Field name.
	 * @return int
	 */
	private function read_int( array $data, string $key ): int {
		return is_numeric( $data[ $key ] ?? null ) ? max( 0, (int) $data[ $key ] ) : 0;
	}

	/**
	 * Read a rating from 0 to 5; null when there isn't one.
	 *
	 * @since 2.0.0
	 * @param array  $data Data to read from.
	 * @param string $key  Field name.
	 * @return ?float
	 */
	private function read_rating( array $data, string $key ): ?float {
		return is_numeric( $data[ $key ] ?? null ) ? min( 5.0, max( 0.0, (float) $data[ $key ] ) ) : null;
	}

	/**
	 * Read a widget or seal id; '' when it isn't one.
	 *
	 * @since 2.0.0
	 * @param array  $data Data to read from.
	 * @param string $key  Field name.
	 * @return string
	 */
	private function read_uuid( array $data, string $key ): string {
		$uuid = $this->read_text( $data, $key );

		return wp_is_uuid( $uuid ) ? $uuid : '';
	}
}
