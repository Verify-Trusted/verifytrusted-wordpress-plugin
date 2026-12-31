<?php
/**
 * Review totals.
 *
 * @package Verify_Trusted
 */

namespace Verify_Trusted;

// Exit if accessed directly.
defined( 'ABSPATH' ) || die();

/**
 * Renders a card for each review site a company has reviews on.
 *
 * @since 2.0.0
 */
class Source_Totals {

	/**
	 * Get the block's CSS custom properties.
	 *
	 * @since 2.0.0
	 * @param array<string,mixed> $attributes Block attributes.
	 * @return string
	 */
	public function get_style( array $attributes ): string {
		$markup = Plugin::instance()->get_markup();

		return $markup->get_style( $attributes, array_merge( $markup->get_card_properties(), array( 'logo-size' => 'logo_size' ) ) );
	}

	/**
	 * Get the sources worth a card.
	 *
	 * @since 2.0.0
	 * @param array<int,array<string,mixed>> $sources From Company_Reader::read_sources().
	 * @return array<int,array<string,mixed>>
	 */
	public function get_shown_sources( array $sources ): array {
		return array_values( array_filter( $sources, fn( array $source ): bool => $source['reviews_count'] > 0 && '' !== $source['name'] ) );
	}

	/**
	 * Get the sources that were chosen, by either of a source's slugs.
	 *
	 * @since 2.1.0
	 * @param array<int,array<string,mixed>> $sources From get_shown_sources().
	 * @param array                          $chosen  Slugs; empty for every source.
	 * @return array<int,array<string,mixed>>
	 */
	public function get_chosen_sources( array $sources, array $chosen ): array {
		$chosen_slugs = array_map( 'strtolower', array_filter( $chosen, 'is_string' ) );

		return array() === $chosen_slugs
			? $sources
			: array_values( array_filter( $sources, fn( array $source ): bool => array() !== array_intersect( array_filter( array( $source['slug'], $source['reviews_slug'] ) ), $chosen_slugs ) ) );
	}

	/**
	 * Get the sources that can be chosen, as values for the block's 'sources'.
	 *
	 * Unlike the reviews block's, these include sources that only allow their number of reviews to be shown.
	 *
	 * @since 2.1.0
	 * @param array<int,array<string,mixed>> $sources From Company_Reader::read_sources().
	 * @return array<int,array{value: string, label: string}>
	 */
	public function get_selectable_sources( array $sources ): array {
		$selectable_sources = array();

		foreach ( $this->get_shown_sources( $sources ) as $source ) {
			$value = $this->get_source_value( $source );

			// Two sources can share a slug for their reviews; choosing it shows both.
			$selectable_sources[ $value ] ??= array(
				'value' => $value,
				'label' => $source['name'],
			);
		}

		return array_values( $selectable_sources );
	}

	/**
	 * Get the value that chooses a source: the one the reviews block uses, when it has one.
	 *
	 * @since 2.1.0
	 * @param array<string,mixed> $source The source.
	 * @return string
	 */
	public function get_source_value( array $source ): string {
		return '' === $source['reviews_slug'] ? $source['slug'] : $source['reviews_slug'];
	}

	/**
	 * Render the cards.
	 *
	 * @since 2.0.0
	 * @param array<int,array<string,mixed>> $sources    From get_chosen_sources().
	 * @param array<string,mixed>            $attributes Block attributes.
	 * @return string
	 */
	public function render( array $sources, array $attributes ): string {
		$cards_html = '';

		foreach ( $sources as $source ) {
			$cards_html .= $this->render_card( $source, $attributes['show_links'] );
		}

		return sprintf(
			'<div class="verifytrusted-cards verifytrusted-cards--grid%s"><ul class="verifytrusted-list" role="list">%s</ul></div>',
			$attributes['card_shadow'] ? ' verifytrusted-cards--shadow' : '',
			$cards_html
		);
	}

	/**
	 * Render one source: its rating, or its name when there is none to show, its number of reviews and a link.
	 *
	 * @since 2.0.0
	 * @param array<string,mixed> $source    The source.
	 * @param bool                $is_linked Whether to link to the company's page there.
	 * @return string
	 */
	private function render_card( array $source, bool $is_linked ): string {
		$is_trustpilot = SOURCE_SLUG_TRUSTPILOT === $source['slug'] && ! $source['can_show_score'] && ! $source['can_show_stars'];
		$rating_html   = $this->get_rating( $source );
		$page_url      = $is_linked ? esc_url( $source['url'], array( 'https', 'http' ) ) : '';
		$number_html   = '<strong class="verifytrusted-source__number">' . esc_html( number_format_i18n( $source['reviews_count'] ) ) . '</strong>';

		// Each card names its site once: in place of a missing rating, in the link, or here.
		if ( '' === $rating_html || '' !== $page_url ) {
			/* translators: %s is a number of reviews */
			$count_html = sprintf( esc_html( _n( '%s review', '%s reviews', $source['reviews_count'], 'verifytrusted' ) ), $number_html );
		} else {
			/* translators: 1: number of reviews, 2: review site, such as Google */
			$count_html = sprintf( esc_html( _n( '%1$s review on %2$s', '%1$s reviews on %2$s', $source['reviews_count'], 'verifytrusted' ) ), $number_html, esc_html( $source['name'] ) );
		}

		if ( $is_trustpilot ) {
			$link_text = __( 'See reviews & live score', 'verifytrusted' );
		} else {
			/* translators: %s is a review site, such as Google */
			$link_text = sprintf( __( 'See reviews on %s', 'verifytrusted' ), $source['name'] );
		}

		return sprintf(
			'<li class="verifytrusted-card verifytrusted-source%s"><div class="verifytrusted-source__main">%s<div class="verifytrusted-source__details">%s <span class="verifytrusted-source__count">%s</span></div></div>%s</li>',
			$is_trustpilot ? ' verifytrusted-source--trustpilot' : '',
			$is_trustpilot ? '' : Plugin::instance()->get_markup()->get_logo( $source['logo'] ),
			'' === $rating_html ? sprintf( '<strong class="verifytrusted-source__name">%s</strong>', esc_html( $source['name'] ) ) : '<div class="verifytrusted-source__rating">' . $rating_html . '</div>',
			$count_html,
			'' === $page_url ? '' : sprintf( '<a class="verifytrusted-source__more" href="%s" rel="nofollow noopener">%s</a>', $page_url, esc_html( $link_text ) )
		);
	}

	/**
	 * Get a source's rating, leaving out a score or stars its owner doesn't allow.
	 *
	 * @since 2.1.0
	 * @param array<string,mixed> $source The source.
	 * @return string '' when there is nothing to show.
	 */
	private function get_rating( array $source ): string {
		$markup      = Plugin::instance()->get_markup();
		$rating_html = '';

		if ( RATING_MODEL_RECOMMENDATION === $source['rating_model'] ) {
			// An average of yes and no answers isn't a star rating, so only the thumb shows.
			$rating_html = '<span class="verifytrusted-recommendation"><span class="verifytrusted-thumb" aria-hidden="true"></span></span>';
		} elseif ( ! is_null( $source['average_rating'] ) ) {
			$rating_html .= $source['can_show_score'] ? sprintf( '<strong class="verifytrusted-source__score">%s</strong> ', esc_html( $markup->format_rating( $source['average_rating'] ) ) ) : '';
			$rating_html .= $source['can_show_stars'] ? $markup->get_stars( $source['average_rating'] ) : '';
		} else {
			// Nobody has rated the company there yet.
		}

		return $rating_html;
	}
}
