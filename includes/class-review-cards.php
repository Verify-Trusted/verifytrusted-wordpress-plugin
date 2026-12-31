<?php
/**
 * Review cards.
 *
 * @package Verify_Trusted
 */

namespace Verify_Trusted;

// Exit if accessed directly.
defined( 'ABSPATH' ) || die();

/**
 * Renders a company's reviews as a carousel, grid or list.
 *
 * @since 2.0.0
 */
class Review_Cards {

	/**
	 * Get the key of the stored reviews that a block's choices need.
	 *
	 * @since 2.0.0
	 * @param array<string,mixed> $attributes Block attributes.
	 * @return string
	 */
	public function get_part_key( array $attributes ): string {
		$source_slugs = array_filter( (array) ( $attributes['sources'] ?? array() ), fn( mixed $slug ): bool => is_string( $slug ) && 1 === preg_match( '/^[a-z0-9_-]{1,60}$/D', $slug ) );

		return Plugin::instance()->get_company_store()->get_reviews_key( (string) ( $attributes['sort'] ?? '' ), array_values( array_unique( $source_slugs ) ), isset( $attributes['count'] ) );
	}

	/**
	 * Get the block's CSS custom properties.
	 *
	 * @since 2.0.0
	 * @param array<string,mixed> $attributes Block attributes.
	 * @return string
	 */
	public function get_style( array $attributes ): string {
		$markup       = Plugin::instance()->get_markup();
		$declarations = array();

		if ( in_array( $attributes['summary_align'] ?? '', array( 'left', 'center', 'right' ), true ) ) {
			$declarations[] = '--verifytrusted-summary-align:' . $attributes['summary_align'];
		}

		if ( 'bold' === ( $attributes['summary_weight'] ?? '' ) ) {
			$declarations[] = '--verifytrusted-summary-weight:bold';
		}

		$declarations[] = $markup->get_style(
			$attributes,
			array_merge(
				$markup->get_card_properties(),
				array(
					'summary-size'    => 'summary_size',
					'summary-spacing' => 'summary_spacing',
					'summary-color'   => 'summary_color',
					'avatar-size'     => 'avatar_size',
					'name-size'       => 'name_size',
					'date-size'       => 'date_size',
					'text-size'       => 'text_size',
					'lines'           => 'text_lines',
				)
			)
		);

		return implode( ';', array_filter( $declarations ) );
	}

	/**
	 * Render the summary and the cards.
	 *
	 * @since 2.0.0
	 * @param array<string,mixed>            $company    From the company's record.
	 * @param array<int,array<string,mixed>> $reviews    Reviews in the order to show them.
	 * @param array<string,mixed>            $attributes Block attributes.
	 * @return string
	 */
	public function render( array $company, array $reviews, array $attributes ): string {
		$is_carousel = 'carousel' === $attributes['layout'];
		$cards_html  = '';

		foreach ( array_slice( $reviews, 0, $attributes['count'] ?? REVIEWS_MAX ) as $review ) {
			$cards_html .= $this->render_card( $review, $attributes );
		}

		$list_html = sprintf( '<ul class="verifytrusted-list" role="list">%s</ul>', $cards_html );

		if ( $is_carousel ) {
			// The script reveals the buttons, as they do nothing without it.
			$list_html = sprintf(
				'<div class="verifytrusted-viewport" role="region" tabindex="0" aria-label="%s">%s</div><div class="verifytrusted-buttons" hidden>%s%s</div>',
				/* translators: %s is a company's name */
				esc_attr( sprintf( __( 'Reviews of %s', 'verifytrusted' ), $company['name'] ) ),
				$list_html,
				$this->render_button( 'previous', __( 'Previous reviews', 'verifytrusted' ) ),
				$this->render_button( 'next', __( 'Next reviews', 'verifytrusted' ) )
			);
		}

		return sprintf(
			'%s<div class="verifytrusted-cards verifytrusted-cards--%s%s">%s</div>',
			$attributes['show_summary'] ? $this->render_summary( $company, $attributes ) : '',
			esc_attr( $attributes['layout'] ),
			$attributes['card_shadow'] ? ' verifytrusted-cards--shadow' : '',
			$list_html
		);
	}

	/**
	 * Get the text of the reputation page link when the user hasn't typed any.
	 *
	 * @since 2.0.0
	 * @return string
	 */
	public function get_default_link_text(): string {
		return __( 'View reputation page', 'verifytrusted' );
	}

	/**
	 * Render the company's overall rating and number of reviews.
	 *
	 * @since 2.0.0
	 * @param array<string,mixed> $company    From the company's record.
	 * @param array<string,mixed> $attributes Block attributes.
	 * @return string '' when the company has no rating.
	 */
	private function render_summary( array $company, array $attributes ): string {
		if ( is_null( $company['average_rating'] ) || $company['reviews_count'] < 1 ) {
			return '';
		}

		$markup     = Plugin::instance()->get_markup();
		$count_html = esc_html(
			sprintf(
				/* translators: %s is a number of reviews */
				_n( '%s review', '%s reviews', $company['reviews_count'], 'verifytrusted' ),
				number_format_i18n( $company['reviews_count'] )
			)
		);

		$page_url  = $attributes['show_reputation_link'] ? esc_url( $company['reputation_url'], array( 'https' ) ) : '';
		$link_text = trim( (string) ( $attributes['reputation_link_text'] ?? '' ) );

		return sprintf(
			'<p class="verifytrusted-summary"><strong class="verifytrusted-summary__rating" aria-hidden="true">%s</strong> %s <span class="verifytrusted-summary__count">%s</span>%s</p>',
			esc_html( $markup->format_rating( $company['average_rating'] ) ),
			$markup->get_stars( $company['average_rating'] ),
			$count_html,
			'' === $page_url ? '' : sprintf( ' <a class="verifytrusted-summary__link" href="%s">%s</a>', $page_url, esc_html( '' === $link_text ? $this->get_default_link_text() : $link_text ) )
		);
	}

	/**
	 * Render one review.
	 *
	 * @since 2.0.0
	 * @param array<string,mixed> $review     From Company_Reader::read_reviews().
	 * @param array<string,mixed> $attributes Block attributes.
	 * @return string
	 */
	private function render_card( array $review, array $attributes ): string {
		$markup      = Plugin::instance()->get_markup();
		$name        = '' === $review['name'] ? _x( 'Anonymous', 'reviewer with no name', 'verifytrusted' ) : $review['name'];
		$rating_html = '';

		if ( ! is_null( $review['is_recommended'] ) ) {
			$rating_html = $markup->get_recommendation( $review['is_recommended'] );
		} elseif ( RATING_MODEL_STARS === $review['rating_model'] && ! is_null( $review['rating'] ) ) {
			$rating_html = $markup->get_stars( $review['rating'] );
		} else {
			// The review has no rating to show.
		}

		return sprintf(
			'<li class="verifytrusted-card" data-review-id="%d"><div class="verifytrusted-card__header">%s<div class="verifytrusted-card__who"><span class="verifytrusted-card__name">%s</span>%s</div></div>%s%s%s</li>',
			$review['id'],
			$attributes['show_avatar'] ? $this->render_avatar( $name, $review['avatar_url'], $attributes ) : '',
			esc_html( $name ),
			$attributes['show_date'] ? $this->render_date( $review['date'] ) : '',
			'' === $rating_html ? '' : '<div class="verifytrusted-card__rating">' . $rating_html . '</div>',
			$this->render_text( $review, $attributes['text_lines'] > 0 ),
			$attributes['show_source'] ? $this->render_source( $review ) : ''
		);
	}

	/**
	 * Render the reviewer's initials, with their photo on top when there is one.
	 *
	 * The initials show through while the photo loads, and if it can't.
	 *
	 * @since 2.0.0
	 * @param string              $name       Reviewer's name.
	 * @param string              $avatar_url Photo's address, or ''.
	 * @param array<string,mixed> $attributes Block attributes.
	 * @return string
	 */
	private function render_avatar( string $name, string $avatar_url, array $attributes ): string {
		$words    = (array) preg_split( '/[\s.]+/u', $name, -1, PREG_SPLIT_NO_EMPTY );
		$initials = mb_substr( (string) ( $words[0] ?? '' ), 0, 1 );
		$safe_url = $attributes['show_photos'] ? esc_url( $avatar_url, array( 'https' ) ) : '';

		if ( count( $words ) > 1 ) {
			$initials .= mb_substr( (string) end( $words ), 0, 1 );
		}

		return sprintf(
			'<span class="verifytrusted-avatar verifytrusted-avatar--%s" aria-hidden="true">%s%s</span>',
			esc_attr( $attributes['avatar_shape'] ),
			esc_html( to_upper_case( $initials ) ),
			// Google refuses some photos when it's told which page they are on.
			'' === $safe_url ? '' : sprintf( '<img src="%s" alt="" loading="lazy" decoding="async" referrerpolicy="no-referrer" />', $safe_url )
		);
	}

	/**
	 * Render a review's date in the site's format; '' when it has none, or it isn't a real one.
	 *
	 * @since 2.0.0
	 * @param string $date Date as YYYY-MM-DD.
	 * @return string
	 */
	private function render_date( string $date ): string {
		$is_date = 1 === preg_match( '/^(\d{4})-(\d{2})-(\d{2})/', $date, $pieces ) && checkdate( (int) $pieces[2], (int) $pieces[3], (int) $pieces[1] );

		if ( ! $is_date ) {
			return '';
		}

		$timezone = new \DateTimeZone( 'UTC' );
		$day      = new \DateTimeImmutable( $pieces[0], $timezone );

		return sprintf(
			'<time class="verifytrusted-card__date" datetime="%s">%s</time>',
			esc_attr( $day->format( 'Y-m-d' ) ),
			esc_html( (string) wp_date( (string) get_option( 'date_format' ), $day->getTimestamp(), $timezone ) )
		);
	}

	/**
	 * Render a review's title and text.
	 *
	 * @since 2.0.0
	 * @param array<string,mixed> $review     The review.
	 * @param bool                $is_clamped Whether long text is cut short.
	 * @return string
	 */
	private function render_text( array $review, bool $is_clamped ): string {
		$title_html = '' === $review['title'] ? '' : sprintf( '<strong class="verifytrusted-card__title">%s</strong>', esc_html( $review['title'] ) );
		$text_html  = '' === $review['text'] ? '' : sprintf( '<div class="verifytrusted-card__text%s">%s</div>', $is_clamped ? ' verifytrusted-card__text--clamped' : '', nl2br( esc_html( $review['text'] ) ) );

		// The script reveals the button on the cards whose text is cut short.
		if ( '' !== $text_html && $is_clamped ) {
			$text_html .= sprintf(
				'<button type="button" class="verifytrusted-more" aria-expanded="false" data-less="%s" hidden>%s</button>',
				esc_attr_x( 'Read less', 'verb; button that shortens a review', 'verifytrusted' ),
				esc_html_x( 'Read more', 'verb; button that shows the rest of a review', 'verifytrusted' )
			);
		}

		return $title_html . $text_html;
	}

	/**
	 * Render where a review was posted.
	 *
	 * @since 2.0.0
	 * @param array<string,mixed> $review The review.
	 * @return string '' when the source has no name.
	 */
	private function render_source( array $review ): string {
		return '' === $review['source_name'] ? '' : sprintf(
			'<div class="verifytrusted-card__source">%s<span>%s</span></div>',
			Plugin::instance()->get_markup()->get_logo( $review['source_logo'] ),
			/* translators: %s is a review site, such as Google */
			esc_html( sprintf( _x( 'Posted on %s', '%s is a review site, such as Google; not a date', 'verifytrusted' ), $review['source_name'] ) )
		);
	}

	/**
	 * Render a carousel button.
	 *
	 * @since 2.0.0
	 * @param string $direction 'previous' or 'next'.
	 * @param string $label     The button's name.
	 * @return string
	 */
	private function render_button( string $direction, string $label ): string {
		return sprintf( '<button type="button" class="verifytrusted-button verifytrusted-button--%s" aria-label="%s"></button>', esc_attr( $direction ), esc_attr( $label ) );
	}
}
