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
	 * Render the cards.
	 *
	 * @since 2.0.0
	 * @param array<int,array<string,mixed>> $sources    From get_shown_sources().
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
	 * Render one source, leaving out a score or stars its owner doesn't allow.
	 *
	 * @since 2.0.0
	 * @param array<string,mixed> $source    The source.
	 * @param bool                $is_linked Whether to link to the company's page there.
	 * @return string
	 */
	private function render_card( array $source, bool $is_linked ): string {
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

		$count_html = esc_html(
			sprintf(
				/* translators: 1: number of reviews, 2: review site, such as Google */
				_n( '%1$s review on %2$s', '%1$s reviews on %2$s', $source['reviews_count'], 'verifytrusted' ),
				number_format_i18n( $source['reviews_count'] ),
				$source['name']
			)
		);

		$page_url = $is_linked ? esc_url( $source['url'], array( 'https', 'http' ) ) : '';

		return sprintf(
			'<li class="verifytrusted-card verifytrusted-source">%s<div class="verifytrusted-source__details">%s<span class="verifytrusted-source__count">%s</span></div></li>',
			$markup->get_logo( $source['logo'] ),
			'' === $rating_html ? '' : '<div class="verifytrusted-source__rating">' . $rating_html . '</div>',
			'' === $page_url ? $count_html : sprintf( '<a href="%s" rel="nofollow noopener">%s</a>', $page_url, $count_html )
		);
	}
}
