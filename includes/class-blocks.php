<?php
/**
 * The blocks and their shortcodes.
 *
 * @package Verify_Trusted
 */

namespace Verify_Trusted;

// Exit if accessed directly.
defined( 'ABSPATH' ) || die();

/**
 * Registers the blocks and shortcodes, finds the company each one means, and explains when it can't.
 *
 * @since 2.0.0
 */
class Blocks {

	/**
	 * Register the shared assets, the blocks and their shortcodes.
	 *
	 * @since 2.0.0
	 */
	public function register(): void {
		wp_register_style( HANDLE_PUBLIC, VTRUST_URL . 'assets/public/verifytrusted.css', array(), VTRUST_VERSION );
		wp_register_script(
			HANDLE_VIEW,
			VTRUST_URL . 'assets/public/view.js',
			array(),
			VTRUST_VERSION,
			array(
				'strategy'  => 'defer',
				'in_footer' => true,
			)
		);
		wp_register_script(
			HANDLE_BLOCKS,
			VTRUST_URL . 'assets/blocks/blocks.js',
			array( 'wp-api-fetch', 'wp-block-editor', 'wp-blocks', 'wp-components', 'wp-element', 'wp-server-side-render', 'wp-url' ),
			VTRUST_VERSION,
			true
		);

		register_block_type( VTRUST_PATH . 'assets/blocks/reviews', array( 'render_callback' => array( $this, 'render_reviews' ) ) );
		register_block_type( VTRUST_PATH . 'assets/blocks/source-totals', array( 'render_callback' => array( $this, 'render_source_totals' ) ) );
		register_block_type( VTRUST_PATH . 'assets/blocks/trust-seal', array( 'render_callback' => array( $this, 'render_trust_seal' ) ) );

		foreach ( array_keys( $this->get_shortcode_blocks() ) as $shortcode_tag ) {
			add_shortcode( $shortcode_tag, array( $this, 'render_shortcode' ) );
		}
	}

	/**
	 * Put the stylesheet in the head when the page's content has one of the shortcodes.
	 *
	 * @since 2.0.0
	 */
	public function enqueue_early_style(): void {
		$post = is_singular() ? get_queried_object() : null;

		if ( $post instanceof \WP_Post && array() !== array_filter( array_keys( $this->get_shortcode_blocks() ), fn( string $shortcode_tag ): bool => has_shortcode( $post->post_content, $shortcode_tag ) ) ) {
			wp_enqueue_style( HANDLE_PUBLIC );
		}
	}

	/**
	 * Pass the editor script its text.
	 *
	 * @since 2.0.0
	 */
	public function add_editor_data(): void {
		$data = array(
			'text'        => $this->get_editor_text(),
			'siteCompany' => Plugin::instance()->get_company_store()->get_site_company()['domain'],
			'companyPath' => REST_NAMESPACE . REST_ROUTE_COMPANY,
		);

		wp_add_inline_script( HANDLE_BLOCKS, 'window.verifyTrustedBlocks = ' . wp_json_encode( $data, JSON_HEX_TAG | JSON_UNESCAPED_SLASHES ) . ';', 'before' );
	}

	/**
	 * Register the route that tells the editor which review sites it can offer.
	 *
	 * @since 2.0.0
	 */
	public function register_rest_route(): void {
		register_rest_route(
			REST_NAMESPACE,
			REST_ROUTE_COMPANY,
			array(
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_company_for_editor' ),
				'permission_callback' => array( $this, 'can_use_editor' ),
				'args'                => array(
					'company' => array(
						'type'    => 'string',
						'default' => '',
					),
				),
			)
		);
	}

	/**
	 * Check whether the current user may use the editor.
	 *
	 * @since 2.0.0
	 * @return bool
	 */
	public function can_use_editor(): bool {
		return current_user_can( EDITOR_CAPABILITY );
	}

	/**
	 * Answer the editor with a company's name, the sources whose reviews can be shown, and those whose totals can.
	 *
	 * @since 2.0.0
	 * @param \WP_REST_Request $request The request.
	 * @return array{name: string, sources: array<int,array{value: string, label: string}>, totals_sources: array<int,array{value: string, label: string}>}
	 */
	public function get_company_for_editor( \WP_REST_Request $request ): array {
		$record  = $this->get_record( array( 'company' => $request['company'] ), PART_SOURCES );
		$sources = $record['parts'][ PART_SOURCES ]['data'] ?? array();

		return array(
			'name'           => $record['company']['name'] ?? '',
			'sources'        => $this->get_selectable_sources( $sources ),
			'totals_sources' => Plugin::instance()->get_source_totals()->get_selectable_sources( $sources ),
		);
	}

	/**
	 * Get the sources whose reviews can be chosen, as values for the reviews block's 'sources'.
	 *
	 * @since 2.0.0
	 * @param array<int,array<string,mixed>> $sources From Company_Reader::read_sources().
	 * @return array<int,array{value: string, label: string}>
	 */
	public function get_selectable_sources( array $sources ): array {
		$selectable_sources = array();

		foreach ( $sources as $source ) {
			// A source that allows neither its score nor stars to be shown gives no reviews either.
			if ( '' !== $source['reviews_slug'] && $source['reviews_count'] > 0 && ( $source['can_show_stars'] || $source['can_show_score'] ) ) {
				$selectable_sources[ $source['reviews_slug'] ] = array(
					'value' => $source['reviews_slug'],
					'label' => $source['name'],
				);
			}
		}

		return array_values( $selectable_sources );
	}

	/**
	 * Render a shortcode as its block. Its attributes have the block's names.
	 *
	 * @since 2.0.0
	 * @param mixed  $attributes    Shortcode attributes; '' when there are none.
	 * @param mixed  $content       Unused; the shortcodes enclose nothing.
	 * @param string $shortcode_tag Which shortcode it is.
	 * @return string
	 */
	public function render_shortcode( mixed $attributes, mixed $content, string $shortcode_tag ): string {
		$block_name  = $this->get_shortcode_blocks()[ $shortcode_tag ];
		$block_type  = \WP_Block_Type_Registry::get_instance()->get_registered( $block_name );
		$block_attrs = array();

		foreach ( is_array( $attributes ) ? $attributes : array() as $name => $value ) {
			$schema = $block_type->attributes[ $name ] ?? null;

			if ( ! is_array( $schema ) || ! is_string( $value ) || ! isset( $schema['type'] ) || 'object' === $schema['type'] ) {
				continue;
			}

			$typed_value = 'array' === $schema['type'] ? wp_parse_list( $value ) : rest_sanitize_value_from_schema( trim( $value ), $schema );

			// Checked before the cast above would turn "ten" into 0.
			if ( true === rest_validate_value_from_schema( 'array' === $schema['type'] ? $typed_value : trim( $value ), $schema ) ) {
				$block_attrs[ $name ] = $typed_value;
			}
		}

		return render_block(
			array(
				'blockName'    => $block_name,
				'attrs'        => $block_attrs,
				'innerBlocks'  => array(),
				'innerHTML'    => '',
				'innerContent' => array(),
			)
		);
	}

	/**
	 * Render the reviews block.
	 *
	 * @since 2.0.0
	 * @param array<string,mixed> $attributes Block attributes.
	 * @return string
	 */
	public function render_reviews( array $attributes ): string {
		$review_cards = Plugin::instance()->get_review_cards();
		$part_key     = $review_cards->get_part_key( $attributes );
		$record       = $this->get_record( $attributes, $part_key );
		$reviews      = $record['parts'][ $part_key ]['data'] ?? null;
		$content_html = is_array( $reviews ) && array() !== $reviews ? $review_cards->render( $record['company'], $reviews, $attributes ) : '';

		return $this->wrap( $content_html, $record, $attributes, is_array( $reviews ) ? __( 'There are no reviews to show yet.', 'verifytrusted' ) : '', 'verifytrusted-reviews', $review_cards->get_style( $attributes ) );
	}

	/**
	 * Render the totals block.
	 *
	 * @since 2.0.0
	 * @param array<string,mixed> $attributes Block attributes.
	 * @return string
	 */
	public function render_source_totals( array $attributes ): string {
		$source_totals = Plugin::instance()->get_source_totals();
		$record        = $this->get_record( $attributes, PART_SOURCES );
		$sources       = $record['parts'][ PART_SOURCES ]['data'] ?? null;
		$shown_sources = $source_totals->get_shown_sources( $sources ?? array() );
		$chosen        = $source_totals->get_chosen_sources( $shown_sources, $attributes['sources'] );
		$content_html  = array() === $chosen ? '' : $source_totals->render( $chosen, $attributes );

		if ( ! is_array( $sources ) ) {
			$empty_text = '';
		} elseif ( array() === $shown_sources ) {
			$empty_text = __( 'There are no reviews to count yet.', 'verifytrusted' );
		} else {
			$empty_text = __( 'The review sites you chose have no reviews to count. Choose others in the block’s settings.', 'verifytrusted' );
		}

		return $this->wrap( $content_html, $record, $attributes, $empty_text, 'verifytrusted-totals', $source_totals->get_style( $attributes ) );
	}

	/**
	 * Render the trust seal block.
	 *
	 * @since 2.0.0
	 * @param array<string,mixed> $attributes Block attributes.
	 * @return string
	 */
	public function render_trust_seal( array $attributes ): string {
		$record       = $this->get_record( $attributes, PART_SEAL );
		$seal         = $record['parts'][ PART_SEAL ]['data'] ?? null;
		$content_html = is_array( $seal ) && array() !== $seal ? Plugin::instance()->get_trust_seal()->render( $seal, $attributes ) : '';

		return $this->wrap( $content_html, $record, $attributes, is_array( $seal ) ? __( 'This company has no trust seal yet.', 'verifytrusted' ) : '', 'verifytrusted-seal', '' );
	}

	/**
	 * Get which block each shortcode renders.
	 *
	 * @since 2.0.0
	 * @return array<string,string>
	 */
	public function get_shortcode_blocks(): array {
		return array(
			SHORTCODE_CARDS  => BLOCK_REVIEWS,
			SHORTCODE_TOTALS => BLOCK_SOURCE_TOTALS,
			SHORTCODE_SEAL   => BLOCK_TRUST_SEAL,
		);
	}

	/**
	 * Get the record of the company a block means: the one it names, or the site's.
	 *
	 * @since 2.0.0
	 * @param array<string,mixed> $attributes Block attributes.
	 * @param string              $part_key   The part of the record it needs.
	 * @return array<string,mixed>
	 */
	private function get_record( array $attributes, string $part_key ): array {
		$store      = Plugin::instance()->get_company_store();
		$is_preview = defined( 'REST_REQUEST' ) && REST_REQUEST && $this->can_use_editor();

		return $store->get( $this->get_domain( $attributes ), $part_key, $is_preview ? FETCH_EDITOR : FETCH_VISITOR );
	}

	/**
	 * Get the domain of the company a block means; '' when what was typed isn't one.
	 *
	 * @since 2.0.0
	 * @param array<string,mixed> $attributes Block attributes.
	 * @return string
	 */
	public function get_domain( array $attributes ): string {
		$typed_company = trim( (string) ( $attributes['company'] ?? '' ) );

		return '' === $typed_company ? Plugin::instance()->get_company_store()->get_site_company()['domain'] : normalise_company_domain( $typed_company );
	}

	/**
	 * Wrap a block's content, or say what's wrong to people who can edit the site. Visitors see nothing.
	 *
	 * @since 2.0.0
	 * @param string              $content_html Escaped content; '' when there is nothing to show.
	 * @param array<string,mixed> $record       The company's record.
	 * @param array<string,mixed> $attributes   Block attributes.
	 * @param string              $empty_text   What to say when the company was found but has nothing to show.
	 * @param string              $class_name   The block's own class.
	 * @param string              $style        CSS custom properties.
	 * @return string
	 */
	private function wrap( string $content_html, array $record, array $attributes, string $empty_text, string $class_name, string $style ): string {
		if ( '' === $content_html && $this->can_use_editor() ) {
			$content_html = sprintf( '<p class="%s">%s</p>', CLASS_PROBLEM, esc_html( $this->get_problem_text( $record, $attributes, $empty_text ) ) );
		}

		$block_html = '' === $content_html ? '' : sprintf(
			'<div %s>%s</div>',
			get_block_wrapper_attributes(
				array_filter(
					array(
						'class' => $class_name,
						'style' => $style,
					)
				)
			),
			$content_html
		);

		// WordPress runs shortcodes on a page after its blocks, so one in a review would run. It turns &#91; back into a bracket, but not this.
		return strtr(
			$block_html,
			array(
				'[' => '&#x5B;',
				']' => '&#x5D;',
			)
		);
	}

	/**
	 * Explain why there is nothing to show.
	 *
	 * @since 2.0.0
	 * @param array<string,mixed> $record     The company's record.
	 * @param array<string,mixed> $attributes Block attributes.
	 * @param string              $empty_text What to say when the company was found but has nothing to show.
	 * @return string
	 */
	public function get_problem_text( array $record, array $attributes, string $empty_text ): string {
		if ( '' === $record['domain'] ) {
			$problem_text = sprintf(
				/* translators: %s is what the user typed */
				__( '“%s” isn’t a website address. Type one like example.com in the block’s settings.', 'verifytrusted' ),
				(string) ( $attributes['company'] ?? home_url() )
			);
		} elseif ( COMPANY_STATUS_MISSING === $record['status'] ) {
			$problem_text = sprintf(
				/* translators: %s is a company's domain, such as example.com */
				__( 'VerifyTrusted has no company at %s. If yours is under another address, type it in the block’s settings.', 'verifytrusted' ),
				$record['domain']
			);
		} elseif ( COMPANY_STATUS_FOUND === $record['status'] && '' !== $empty_text ) {
			$problem_text = $empty_text;
		} else {
			$problem_text = __( 'VerifyTrusted couldn’t be reached just now. Try again in a minute. Visitors don’t see this message.', 'verifytrusted' );
		}

		return $problem_text;
	}

	/**
	 * Get the editor's text.
	 *
	 * @since 2.0.0
	 * @return array<string,string>
	 */
	private function get_editor_text(): array {
		return array(
			'companyPanel'           => _x( 'Company', 'settings heading; whose reviews to show', 'verifytrusted' ),
			'company'                => __( 'Company website', 'verifytrusted' ),
			/* translators: {company} is replaced by a domain, such as example.com. Keep it as it is. */
			'companyHelp'            => __( 'Leave empty to use {company}.', 'verifytrusted' ),
			'companyHelpNoDefault'   => __( 'Type your company’s website, such as example.com.', 'verifytrusted' ),
			/* translators: {name} is replaced by a company's name. Keep it as it is. */
			'companyFound'           => __( 'Showing reviews for {name}.', 'verifytrusted' ),
			'reviewsPanel'           => _x( 'Reviews', 'settings heading; which reviews to show', 'verifytrusted' ),
			'layout'                 => _x( 'Layout', 'how the review cards are arranged', 'verifytrusted' ),
			'layoutCarousel'         => _x( 'Carousel', 'layout; cards that slide sideways', 'verifytrusted' ),
			'layoutGrid'             => _x( 'Grid', 'layout; cards in rows and columns', 'verifytrusted' ),
			'layoutList'             => _x( 'List', 'layout; one card under another', 'verifytrusted' ),
			'chooseCount'            => __( 'Set the number of reviews', 'verifytrusted' ),
			'chooseCountHelp'        => __( 'When off, the number set in your VerifyTrusted account is used.', 'verifytrusted' ),
			'count'                  => __( 'Number of reviews', 'verifytrusted' ),
			'sort'                   => _x( 'Sort by', 'the order reviews are shown in', 'verifytrusted' ),
			'sortDefault'            => __( 'As set in VerifyTrusted', 'verifytrusted' ),
			'sortRelevant'           => __( 'Most relevant first', 'verifytrusted' ),
			'sortNewest'             => __( 'Newest first', 'verifytrusted' ),
			'sortHighest'            => __( 'Highest rated first', 'verifytrusted' ),
			'sortLowest'             => __( 'Lowest rated first', 'verifytrusted' ),
			'sources'                => __( 'Only show reviews from', 'verifytrusted' ),
			'sourcesHelp'            => __( 'Tick none to show them all.', 'verifytrusted' ),
			'columnsPanel'           => _x( 'Columns', 'settings heading; cards side by side', 'verifytrusted' ),
			'columnsDesktop'         => _x( 'Wide screens', 'number of columns on', 'verifytrusted' ),
			'columnsTablet'          => _x( 'Tablets', 'number of columns on', 'verifytrusted' ),
			'columnsMobile'          => _x( 'Phones', 'number of columns on', 'verifytrusted' ),
			'showPanel'              => _x( 'What to show', 'settings heading; parts of a review card', 'verifytrusted' ),
			'summaryPanel'           => __( 'Overall rating', 'verifytrusted' ),
			'showSummary'            => __( 'Show the overall rating', 'verifytrusted' ),
			'summaryAlign'           => _x( 'Alignment', 'left, center or right', 'verifytrusted' ),
			'alignLeft'              => _x( 'Left', 'alignment', 'verifytrusted' ),
			'alignCenter'            => _x( 'Center', 'alignment', 'verifytrusted' ),
			'alignRight'             => _x( 'Right', 'alignment', 'verifytrusted' ),
			'summarySize'            => __( 'Text size', 'verifytrusted' ),
			'summaryWeight'          => _x( 'Text weight', 'how bold the text is', 'verifytrusted' ),
			'weightNormal'           => _x( 'Normal', 'text weight', 'verifytrusted' ),
			'weightBold'             => _x( 'Bold', 'text weight', 'verifytrusted' ),
			'summarySpacing'         => __( 'Space below', 'verifytrusted' ),
			'summaryColor'           => _x( 'Overall rating', 'color setting; the text of the overall rating', 'verifytrusted' ),
			'recommended'            => _x( 'Recommended.', 'shown in bold before the reason to turn a setting on', 'verifytrusted' ),
			'showReputationLink'     => __( 'Link to your reputation page', 'verifytrusted' ),
			'showReputationLinkHelp' => __( 'It helps search engines find your reputation page, and lets visitors read all of your reviews.', 'verifytrusted' ),
			'reputationLinkText'     => __( 'Link text', 'verifytrusted' ),
			'reputationLinkDefault'  => Plugin::instance()->get_review_cards()->get_default_link_text(),
			'showAvatar'             => __( 'Reviewer’s picture or initials', 'verifytrusted' ),
			'showPhotos'             => __( 'Use photos', 'verifytrusted' ),
			'showPhotosHelp'         => __( 'Photos load from the review site, such as Google. When off, only initials are shown.', 'verifytrusted' ),
			'showDate'               => _x( 'Date', 'when a review was written', 'verifytrusted' ),
			'showSource'             => __( 'Review site', 'verifytrusted' ),
			'textLines'              => __( 'Lines of text before “Read more”', 'verifytrusted' ),
			'textLinesHelp'          => __( 'Use 0 to show every review in full.', 'verifytrusted' ),
			'showLinks'              => __( 'Link to each review site', 'verifytrusted' ),
			'showLinksHelp'          => __( 'Visitors can read the reviews where they were written.', 'verifytrusted' ),
			'cardPanel'              => _x( 'Cards', 'settings heading; the look of review cards', 'verifytrusted' ),
			'cardShadow'             => __( 'Shadow', 'verifytrusted' ),
			'cardPadding'            => __( 'Space inside cards', 'verifytrusted' ),
			'cardGap'                => __( 'Space between cards', 'verifytrusted' ),
			'cardRadius'             => __( 'Rounded corners', 'verifytrusted' ),
			'cardBorderWidth'        => __( 'Border width', 'verifytrusted' ),
			'sizesPanel'             => _x( 'Sizes', 'settings heading; text and picture sizes', 'verifytrusted' ),
			'avatarSize'             => __( 'Reviewer’s picture', 'verifytrusted' ),
			'avatarShape'            => __( 'Picture shape', 'verifytrusted' ),
			'shapeCircle'            => _x( 'Circle', 'picture shape', 'verifytrusted' ),
			'shapeRounded'           => _x( 'Rounded square', 'picture shape', 'verifytrusted' ),
			'shapeSquare'            => _x( 'Square', 'picture shape', 'verifytrusted' ),
			'nameSize'               => __( 'Reviewer’s name', 'verifytrusted' ),
			'dateSize'               => _x( 'Date', 'when a review was written', 'verifytrusted' ),
			'textSize'               => __( 'Review text', 'verifytrusted' ),
			'logoSize'               => __( 'Review site’s logo', 'verifytrusted' ),
			'colorsPanel'            => __( 'Card colors', 'verifytrusted' ),
			'cardBackground'         => _x( 'Background', 'color setting; behind a review card', 'verifytrusted' ),
			'cardBorderColor'        => _x( 'Border', 'color setting', 'verifytrusted' ),
			'starColor'              => _x( 'Stars', 'color setting; rating stars', 'verifytrusted' ),
			'recommendedColor'       => _x( 'Recommends', 'color setting; the reviewer recommends the company', 'verifytrusted' ),
			'notRecommendedColor'    => _x( 'Doesn’t recommend', 'color setting; the reviewer does not recommend the company', 'verifytrusted' ),
			'sealPanel'              => _x( 'Seal', 'settings heading; the trust seal image', 'verifytrusted' ),
			'sealWidth'              => __( 'Width', 'verifytrusted' ),
			'sealNotLinked'          => __( 'The seal tells visitors to click it, but it isn’t a link yet. Turn on the link above.', 'verifytrusted' ),
		);
	}
}
