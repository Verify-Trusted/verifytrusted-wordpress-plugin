<?php
/**
 * Abilities API.
 *
 * @package Verify_Trusted
 */

namespace Verify_Trusted;

// Exit if accessed directly.
defined( 'ABSPATH' ) || die();

/**
 * Lets an AI agent look up a company, see what each block can do, and get correct markup for one.
 *
 * Nothing here edits content: the agent adds the markup with its own tools. See docs/developers/abilities.md.
 *
 * @since 2.0.0
 */
class Abilities {

	/**
	 * What each block option does. Options not listed here aren't offered. Read by agents, so not translated.
	 *
	 * @since 2.0.0
	 * @var array<string,string>
	 */
	private const OPTION_NOTES = array(
		'company'               => 'Website address of the company, such as example.com or example.com/branches/london. Leave out to use the site\'s own company.',
		'layout'                => 'How the cards are arranged.',
		'count'                 => 'How many reviews to show. Leave out to use the number set in VerifyTrusted.',
		'sort'                  => 'Order of the reviews. Leave out to use the order set in VerifyTrusted.',
		'sources'               => 'Only show these review sites. Take the values from the sources verifytrusted/get-company returns: sources_value for verifytrusted/reviews, totals_value for verifytrusted/source-totals. Leave out for all.',
		'columns'               => 'Cards side by side when the block is wide. Depends on the width of the block, not the screen.',
		'columns_tablet'        => 'Cards side by side at tablet width.',
		'columns_mobile'        => 'Cards side by side at phone width.',
		'show_summary'          => 'Show the company\'s overall rating and number of reviews above the cards.',
		'show_reputation_link'  => 'Link to the company\'s reputation page, which has all of its reviews: from the trust seal, or beside the overall rating of the review cards (needs show_summary). Recommended, as it helps search engines find that page. Off by default because the site owner has to agree: suggest it, and turn it on if they do.',
		'reputation_link_text'  => 'Text of that link. Leave out for "View reputation page" in the site\'s language.',
		'summary_align'         => 'Alignment of the overall rating above the cards. Leave out to start at the edge where the site\'s language starts reading.',
		'summary_size'          => 'Text size of the overall rating, in pixels. The score and stars scale with it.',
		'summary_weight'        => 'Text weight of the overall rating. The score itself is always bold.',
		'summary_spacing'       => 'Space between the overall rating and the cards, in pixels.',
		'summary_color'         => 'Text colour of the overall rating. Its stars use star_color.',
		'show_avatar'           => 'Show the reviewer\'s picture or initials.',
		'show_photos'           => 'Use reviewers\' photos, which load from the review site. When false, only initials are shown.',
		'show_date'             => 'Show when each review was written.',
		'show_source'           => 'Show which review site each review is from.',
		'text_lines'            => 'Lines of text before a "Read more" button. 0 shows every review in full.',
		'star_color'            => 'Colour of the stars.',
		'recommended_color'     => 'Colour of the thumb on reviews that recommend the company.',
		'not_recommended_color' => 'Colour of the thumb on reviews that do not recommend the company.',
		'avatar_size'           => 'Size of the reviewer\'s picture, in pixels.',
		'avatar_shape'          => 'Shape of the reviewer\'s picture.',
		'name_size'             => 'Size of the reviewer\'s name, in pixels.',
		'date_size'             => 'Size of the date, in pixels.',
		'text_size'             => 'Size of the review text, in pixels.',
		'card_background'       => 'Background colour of the cards.',
		'card_border_color'     => 'Border colour of the cards.',
		'card_border_width'     => 'Border width of the cards, in pixels.',
		'card_radius'           => 'Corner radius of the cards, in pixels.',
		'card_shadow'           => 'Give the cards a shadow.',
		'card_padding'          => 'Space inside the cards, in pixels.',
		'gap'                   => 'Space between the cards, in pixels.',
		'show_links'            => 'Link to the company\'s page on each review site. Recommended, so that visitors can read the reviews where they were written. Off by default because the site owner has to agree: suggest it, and turn it on if they do.',
		'logo_size'             => 'Size of each review site\'s logo, in pixels.',
		'width'                 => 'Width of the seal, in pixels.',
		'align'                 => 'WordPress block alignment.',
		'className'             => 'Extra CSS classes for the block, separated by spaces.',
		'textColor'             => 'Slug of a theme palette colour for the text.',
		'backgroundColor'       => 'Slug of a theme palette colour behind the whole block.',
		'fontSize'              => 'Slug of a theme font size.',
		'style'                 => 'Standard WordPress block style object, such as {"spacing":{"margin":{"top":"2rem"}}}. Not available in shortcodes.',
	);

	/**
	 * Options that take a CSS colour.
	 *
	 * @since 2.0.0
	 * @var string[]
	 */
	private const COLOR_OPTIONS = array( 'summary_color', 'star_color', 'recommended_color', 'not_recommended_color', 'card_background', 'card_border_color' );

	/**
	 * Check whether the abilities are on. They are, unless a filter says otherwise.
	 *
	 * @since 2.0.0
	 * @return bool
	 */
	public function is_enabled(): bool {
		/**
		 * Filter whether AI agents can use the plugin through the Abilities API.
		 *
		 * @since 2.0.0
		 *
		 * @param bool $is_enabled Default true.
		 */
		return (bool) apply_filters( 'verifytrusted_abilities_enabled', true );
	}

	/**
	 * Register the category.
	 *
	 * @since 2.0.0
	 */
	public function register_category(): void {
		if ( ! $this->is_enabled() ) {
			return;
		}

		wp_register_ability_category(
			ABILITY_CATEGORY,
			array(
				'label'       => PLUGIN_NAME,
				'description' => __( 'Show a company’s reviews, review totals and trust seal.', 'verifytrusted' ),
			)
		);
	}

	/**
	 * Register the abilities.
	 *
	 * @since 2.0.0
	 */
	public function register_abilities(): void {
		if ( ! $this->is_enabled() ) {
			return;
		}

		$block_input = array(
			'type'        => 'string',
			'enum'        => array_keys( $this->get_block_shortcodes() ),
			'description' => 'verifytrusted/reviews shows review cards, verifytrusted/source-totals shows a card for each review site, and verifytrusted/trust-seal shows the VerifyTrusted badge.',
		);

		$shared_args = array(
			'category'            => ABILITY_CATEGORY,
			'permission_callback' => array( $this, 'check_permission' ),
			'meta'                => array(
				'annotations'  => array(
					'readonly'    => true,
					'destructive' => false,
					'idempotent'  => true,
				),
				// WordPress before 7.1 and older MCP adapters don't read 'public', so each is set.
				'public'       => true,
				'show_in_rest' => true,
				'mcp'          => array( 'public' => true ),
			),
		);

		wp_register_ability(
			ABILITY_GET_COMPANY,
			array_merge(
				$shared_args,
				array(
					'label'            => __( 'Look up a company on VerifyTrusted', 'verifytrusted' ),
					'description'      => __( 'Finds a company by its website address and returns its rating, its number of reviews, the review sites they come from, and whether it has a trust seal. Use it first, to check there is something to show.', 'verifytrusted' ),
					'input_schema'     => array(
						'type'                 => 'object',
						'properties'           => array(
							'company' => array(
								'type'        => 'string',
								'description' => self::OPTION_NOTES['company'],
							),
						),
						'additionalProperties' => false,
						'default'              => array(),
					),
					'output_schema'    => $this->get_company_schema(),
					'execute_callback' => array( $this, 'get_company' ),
				)
			)
		);

		wp_register_ability(
			ABILITY_GET_BLOCK_OPTIONS,
			array_merge(
				$shared_args,
				array(
					'label'            => __( 'List the options of the VerifyTrusted blocks', 'verifytrusted' ),
					'description'      => __( 'Returns the blocks that show reviews, review totals and the trust seal, with each one’s shortcode and every option it takes.', 'verifytrusted' ),
					'input_schema'     => array(
						'type'                 => 'object',
						'properties'           => array( 'block' => $block_input ),
						'additionalProperties' => false,
						'default'              => array(),
					),
					'output_schema'    => array(
						'type'       => 'object',
						'properties' => array(
							'blocks' => array(
								'type'  => 'array',
								'items' => array(
									'type'       => 'object',
									'properties' => array(
										'block'       => array( 'type' => 'string' ),
										'title'       => array( 'type' => 'string' ),
										'description' => array( 'type' => 'string' ),
										'shortcode'   => array( 'type' => 'string' ),
										'options'     => array( 'type' => 'object' ),
									),
								),
							),
						),
					),
					'execute_callback' => array( $this, 'get_block_options' ),
				)
			)
		);

		wp_register_ability(
			ABILITY_BUILD_BLOCK,
			array_merge(
				$shared_args,
				array(
					'label'            => __( 'Build a VerifyTrusted block', 'verifytrusted' ),
					'description'      => __( 'Checks the options for a block and returns its markup to put in a page, the matching shortcode, and a preview of the HTML. It doesn’t change any content. Read the warnings before using the markup, and pass the recommendations on to the site owner.', 'verifytrusted' ),
					'input_schema'     => array(
						'type'                 => 'object',
						'properties'           => array(
							'block'   => $block_input,
							'options' => array(
								'type'        => 'object',
								'description' => 'Options by name, from verifytrusted/get-block-options. Leave out any that should keep their default.',
							),
						),
						'required'             => array( 'block' ),
						'additionalProperties' => false,
					),
					'output_schema'    => array(
						'type'       => 'object',
						'properties' => array(
							'block_markup'    => array(
								'type'        => 'string',
								'description' => 'Put this in the page\'s content as it is.',
							),
							'shortcode'       => array(
								'type'        => 'string',
								'description' => 'For places that don\'t take blocks.',
							),
							'preview_html'    => array(
								'type'        => 'string',
								'description' => 'What visitors get now. Never paste this into a page: it wouldn\'t update.',
							),
							'warnings'        => array(
								'type'  => 'array',
								'items' => array( 'type' => 'string' ),
							),
							'recommendations' => array(
								'type'        => 'array',
								'items'       => array( 'type' => 'string' ),
								'description' => 'Options worth suggesting to the site owner.',
							),
						),
					),
					'execute_callback' => array( $this, 'build_block' ),
				)
			)
		);
	}

	/**
	 * Allow anyone who can use the block editor, as they can already do all of this there.
	 *
	 * @since 2.0.0
	 * @return bool
	 */
	public function check_permission(): bool {
		return Plugin::instance()->get_blocks()->can_use_editor();
	}

	/**
	 * Look up a company.
	 *
	 * @since 2.0.0
	 * @param mixed $input Checked against the input schema.
	 * @return array<string,mixed>
	 */
	public function get_company( mixed $input ): array {
		$attributes = is_array( $input ) ? $input : array();
		$blocks     = Plugin::instance()->get_blocks();
		$store      = Plugin::instance()->get_company_store();
		$domain     = $blocks->get_domain( $attributes );

		$store->get( $domain, PART_SEAL, FETCH_EDITOR );
		$record = $store->get( $domain, PART_SOURCES, FETCH_EDITOR );

		$is_found = COMPANY_STATUS_FOUND === $record['status'];
		$company  = $is_found ? $record['company'] : array();
		$sources  = $record['parts'][ PART_SOURCES ]['data'] ?? null;
		$seal     = $record['parts'][ PART_SEAL ]['data'] ?? null;
		$message  = $is_found ? '' : $blocks->get_problem_text( $record, $attributes, '' );

		if ( $is_found && ( is_null( $sources ) || is_null( $seal ) ) ) {
			$message = 'Some details could not be fetched just now. Try again in a minute.';
		}

		return array(
			'domain'         => $domain,
			'is_found'       => $is_found,
			'is_exact_match' => $is_found && $company['is_exact'],
			'message'        => $message,
			'name'           => $company['name'] ?? '',
			'average_rating' => $company['average_rating'] ?? null,
			'reviews_count'  => $company['reviews_count'] ?? 0,
			'reputation_url' => $company['reputation_url'] ?? '',
			'has_trust_seal' => is_null( $seal ) ? null : '' !== ( $seal['image_url'] ?? '' ),
			'sources'        => $this->describe_sources( $sources ?? array() ),
		);
	}

	/**
	 * List the blocks and their options.
	 *
	 * @since 2.0.0
	 * @param mixed $input Checked against the input schema.
	 * @return array{blocks: array<int,array<string,mixed>>}
	 */
	public function get_block_options( mixed $input ): array {
		$wanted_block = is_array( $input ) ? ( $input['block'] ?? '' ) : '';
		$blocks       = array();

		foreach ( $this->get_block_shortcodes() as $block_name => $shortcode_tag ) {
			if ( '' !== $wanted_block && $block_name !== $wanted_block ) {
				continue;
			}

			$block_type = \WP_Block_Type_Registry::get_instance()->get_registered( $block_name );

			if ( $block_type instanceof \WP_Block_Type ) {
				$blocks[] = array(
					'block'       => $block_name,
					'title'       => $block_type->title,
					'description' => $block_type->description,
					'shortcode'   => $shortcode_tag,
					'options'     => $this->get_options( $block_type ),
				);
			}
		}

		return array( 'blocks' => $blocks );
	}

	/**
	 * Check a block's options, and return its markup, shortcode and preview.
	 *
	 * @since 2.0.0
	 * @param mixed $input Checked against the input schema.
	 * @return array{block_markup: string, shortcode: string, preview_html: string, warnings: string[], recommendations: string[]}|\WP_Error
	 */
	public function build_block( mixed $input ): array|\WP_Error {
		$block_name = is_array( $input ) ? (string) ( $input['block'] ?? '' ) : '';
		$block_type = \WP_Block_Type_Registry::get_instance()->get_registered( $block_name );

		if ( ! $block_type instanceof \WP_Block_Type || ! isset( $this->get_block_shortcodes()[ $block_name ] ) ) {
			return new \WP_Error( 'verifytrusted_unknown_block', 'That block is not registered.', array( 'status' => 400 ) );
		}

		$options    = $this->get_options( $block_type );
		$attributes = array();
		$problems   = array();

		foreach ( (array) ( $input['options'] ?? array() ) as $name => $value ) {
			$problem = isset( $options[ $name ] ) ? $this->get_option_problem( $name, $value, $options[ $name ] ) : sprintf( '%1$s is not an option of this block. Its options are: %2$s.', $name, implode( ', ', array_keys( $options ) ) );

			if ( '' !== $problem ) {
				$problems[] = $problem;
				continue;
			}

			$clean_value = rest_sanitize_value_from_schema( $value, $options[ $name ] );

			// The editor leaves defaults out too.
			if ( ! array_key_exists( 'default', $options[ $name ] ) || $clean_value !== $options[ $name ]['default'] ) {
				$attributes[ $name ] = $clean_value;
			}
		}

		if ( array() !== $problems ) {
			$result = new \WP_Error( 'verifytrusted_invalid_options', implode( ' ', $problems ), array( 'status' => 400 ) );
		} else {
			$result = $this->describe_block( $block_name, $attributes );
		}

		return $result;
	}

	/**
	 * Get the shortcode of each block.
	 *
	 * @since 2.0.0
	 * @return array<string,string> Block name => shortcode.
	 */
	private function get_block_shortcodes(): array {
		return array_flip( Plugin::instance()->get_blocks()->get_shortcode_blocks() );
	}

	/**
	 * Get the options a block takes, as schemas with a description.
	 *
	 * @since 2.0.0
	 * @param \WP_Block_Type $block_type The block.
	 * @return array<string,array<string,mixed>>
	 */
	private function get_options( \WP_Block_Type $block_type ): array {
		$options = array();

		foreach ( self::OPTION_NOTES as $name => $note ) {
			$attribute = $block_type->attributes[ $name ] ?? null;

			if ( ! is_array( $attribute ) ) {
				continue;
			}

			$options[ $name ]                = array_intersect_key( $attribute, array_flip( array( 'type', 'enum', 'items', 'minimum', 'maximum', 'default' ) ) );
			$options[ $name ]['description'] = $note;

			// WordPress lists every alignment, whichever ones the block supports.
			if ( 'align' === $name && is_array( $block_type->supports['align'] ?? null ) ) {
				$options[ $name ]['enum'] = $block_type->supports['align'];
			}

			if ( in_array( $name, self::COLOR_OPTIONS, true ) ) {
				$options[ $name ]['description'] .= ' A CSS colour, such as #ffb400, or a theme colour, such as var(--wp--preset--color--accent).';
			}
		}

		return $options;
	}

	/**
	 * Explain what's wrong with an option's value.
	 *
	 * @since 2.0.0
	 * @param string              $name   The option.
	 * @param mixed               $value  Its value.
	 * @param array<string,mixed> $schema From get_options().
	 * @return string '' when it's fine.
	 */
	private function get_option_problem( string $name, mixed $value, array $schema ): string {
		$validity = rest_validate_value_from_schema( $value, $schema, $name );

		if ( is_wp_error( $validity ) ) {
			$problem = $validity->get_error_message();
		} elseif ( in_array( $name, self::COLOR_OPTIONS, true ) && ! Plugin::instance()->get_markup()->is_color( $value ) ) {
			$problem = sprintf( '%s is not a colour this block accepts. Use hex, rgb(), hsl(), a colour name or var(--name).', $name );
		} elseif ( 'company' === $name && '' !== trim( $value ) && '' === normalise_company_domain( $value ) ) {
			$problem = 'company is not a website address. Use one like example.com.';
		} else {
			$problem = '';
		}

		return $problem;
	}

	/**
	 * Get a block's markup, shortcode, preview and warnings.
	 *
	 * @since 2.0.0
	 * @param string              $block_name The block.
	 * @param array<string,mixed> $attributes Checked options.
	 * @return array{block_markup: string, shortcode: string, preview_html: string, warnings: string[], recommendations: string[]}
	 */
	private function describe_block( string $block_name, array $attributes ): array {
		$blocks    = Plugin::instance()->get_blocks();
		$store     = Plugin::instance()->get_company_store();
		$domain    = $blocks->get_domain( $attributes );
		$warnings  = array();
		$part_keys = array(
			BLOCK_REVIEWS       => Plugin::instance()->get_review_cards()->get_part_key( $attributes ),
			BLOCK_SOURCE_TOTALS => PART_SOURCES,
			BLOCK_TRUST_SEAL    => PART_SEAL,
		);

		// Fetched as the editor does, which may try again sooner after a failure than the render below.
		$record = $store->get( $domain, $part_keys[ $block_name ], FETCH_EDITOR );

		if ( COMPANY_STATUS_FOUND === $record['status'] && ! $record['company']['is_exact'] ) {
			$warnings[] = sprintf( 'VerifyTrusted has no company at exactly %1$s. This shows %2$s, on the same domain. Check that is the right one.', $domain, $record['company']['name'] );
		}

		if ( array() !== ( $attributes['sources'] ?? array() ) ) {
			$sources       = $store->get( $domain, PART_SOURCES, FETCH_EDITOR )['parts'][ PART_SOURCES ]['data'] ?? null;
			$source_totals = Plugin::instance()->get_source_totals();

			if ( BLOCK_SOURCE_TOTALS === $block_name ) {
				$shown_sources = $source_totals->get_shown_sources( $sources ?? array() );
				$known_sources = array_column( $source_totals->get_selectable_sources( $sources ?? array() ), 'value' );
				$odd_sources   = array_filter( $attributes['sources'], fn( string $slug ): bool => array() === $source_totals->get_chosen_sources( $shown_sources, array( $slug ) ) );
			} else {
				$known_sources = array_column( $blocks->get_selectable_sources( $sources ?? array() ), 'value' );
				$odd_sources   = array_diff( $attributes['sources'], $known_sources );
			}

			$odd_sources = is_null( $sources ) ? array() : $odd_sources;

			if ( array() !== $odd_sources ) {
				$warnings[] = sprintf( 'This company has no reviews to show from: %1$s. It has: %2$s.', implode( ', ', $odd_sources ), implode( ', ', $known_sources ) );
			}
		}

		$preview_html = render_block(
			array(
				'blockName'    => $block_name,
				'attrs'        => $attributes,
				'innerBlocks'  => array(),
				'innerHTML'    => '',
				'innerContent' => array(),
			)
		);

		// Only editors see the problem, so it isn't part of what visitors get.
		if ( str_contains( $preview_html, sprintf( 'class="%s"', CLASS_PROBLEM ) ) ) {
			$warnings[]   = 'Visitors would see nothing: ' . html_entity_decode( trim( wp_strip_all_tags( $preview_html ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
			$preview_html = '';
		}

		if ( BLOCK_TRUST_SEAL === $block_name && '' !== $preview_html && true !== ( $attributes['show_reputation_link'] ?? false ) ) {
			$warnings[] = 'The seal image tells visitors to click it, but it is not a link while show_reputation_link is false. Ask the site owner to agree to the link, then turn it on.';
		}

		$shortcode_attributes = array_filter( $attributes, array( $this, 'fits_shortcode' ) );
		$left_out_names       = array_keys( array_diff_key( $attributes, $shortcode_attributes ) );

		if ( array() !== $left_out_names ) {
			$warnings[] = sprintf( 'The shortcode leaves out options it can\'t carry: %s.', implode( ', ', $left_out_names ) );
		}

		return array(
			'block_markup'    => get_comment_delimited_block_content( $block_name, $attributes, '' ),
			'shortcode'       => $this->get_shortcode( $this->get_block_shortcodes()[ $block_name ], $shortcode_attributes ),
			'preview_html'    => $preview_html,
			'warnings'        => $warnings,
			'recommendations' => $this->get_recommendations( $block_name, $attributes ),
		);
	}

	/**
	 * Recommend the links a block has switched off.
	 *
	 * @since 2.0.0
	 * @param string              $block_name The block.
	 * @param array<string,mixed> $attributes Checked options.
	 * @return string[]
	 */
	private function get_recommendations( string $block_name, array $attributes ): array {
		$link_option     = BLOCK_SOURCE_TOTALS === $block_name ? 'show_links' : 'show_reputation_link';
		$is_summary_off  = BLOCK_REVIEWS === $block_name && false === ( $attributes['show_summary'] ?? true );
		$recommendations = array();

		if ( true !== ( $attributes[ $link_option ] ?? false ) && ! $is_summary_off ) {
			$recommendations[] = sprintf( '%1$s: %2$s', $link_option, self::OPTION_NOTES[ $link_option ] );
		}

		return $recommendations;
	}

	/**
	 * Check whether a value can be written in a shortcode.
	 *
	 * @since 2.0.0
	 * @param mixed $value An option's value.
	 * @return bool
	 */
	private function fits_shortcode( mixed $value ): bool {
		$is_list = is_array( $value ) && array_is_list( $value );
		$text    = $is_list ? implode( ',', $value ) : $value;

		return is_scalar( $text ) && 1 !== preg_match( '/["\[\]<>]/', (string) $text );
	}

	/**
	 * Write a shortcode.
	 *
	 * @since 2.0.0
	 * @param string              $shortcode_tag The shortcode.
	 * @param array<string,mixed> $attributes    Options that pass fits_shortcode().
	 * @return string
	 */
	private function get_shortcode( string $shortcode_tag, array $attributes ): string {
		$shortcode = '[' . $shortcode_tag;

		foreach ( $attributes as $name => $value ) {
			if ( is_bool( $value ) ) {
				$text = $value ? 'true' : 'false';
			} elseif ( is_array( $value ) ) {
				$text = implode( ',', $value );
			} else {
				$text = (string) $value;
			}

			$shortcode .= sprintf( ' %s="%s"', $name, $text );
		}

		return $shortcode . ']';
	}

	/**
	 * Describe a company's review sites, leaving out scores a site doesn't allow to be shown.
	 *
	 * @since 2.0.0
	 * @param array<int,array<string,mixed>> $sources From Company_Reader::read_sources().
	 * @return array<int,array<string,mixed>>
	 */
	private function describe_sources( array $sources ): array {
		$selectable_values = array_column( Plugin::instance()->get_blocks()->get_selectable_sources( $sources ), 'value' );
		$source_totals     = Plugin::instance()->get_source_totals();
		$descriptions      = array();

		foreach ( $sources as $source ) {
			$descriptions[] = array(
				'name'           => $source['name'],
				'sources_value'  => in_array( $source['reviews_slug'], $selectable_values, true ) ? $source['reviews_slug'] : '',
				'totals_value'   => array() === $source_totals->get_shown_sources( array( $source ) ) ? '' : $source_totals->get_source_value( $source ),
				'reviews_count'  => $source['reviews_count'],
				'average_rating' => $source['can_show_score'] ? $source['average_rating'] : null,
				'rating_model'   => $source['rating_model'],
			);
		}

		return $descriptions;
	}

	/**
	 * Get the output schema of a company.
	 *
	 * @since 2.0.0
	 * @return array<string,mixed>
	 */
	private function get_company_schema(): array {
		return array(
			'type'       => 'object',
			'properties' => array(
				'domain'         => array( 'type' => 'string' ),
				'is_found'       => array( 'type' => 'boolean' ),
				'is_exact_match' => array(
					'type'        => 'boolean',
					'description' => 'False when VerifyTrusted answered with another company on the same domain, such as a branch.',
				),
				'message'        => array(
					'type'        => 'string',
					'description' => 'What went wrong, if anything did.',
				),
				'name'           => array( 'type' => 'string' ),
				'average_rating' => array( 'type' => array( 'number', 'null' ) ),
				'reviews_count'  => array( 'type' => 'integer' ),
				'reputation_url' => array(
					'type'        => 'string',
					'description' => 'The company\'s public page on VerifyTrusted.',
				),
				'has_trust_seal' => array(
					'type'        => array( 'boolean', 'null' ),
					'description' => 'Null when it could not be checked.',
				),
				'sources'        => array(
					'type'  => 'array',
					'items' => array(
						'type'       => 'object',
						'properties' => array(
							'name'           => array( 'type' => 'string' ),
							'sources_value'  => array(
								'type'        => 'string',
								'description' => 'Use this in the sources option of verifytrusted/reviews. Empty when this site\'s reviews can\'t be chosen.',
							),
							'totals_value'   => array(
								'type'        => 'string',
								'description' => 'Use this in the sources option of verifytrusted/source-totals. Empty when this site has no reviews to count.',
							),
							'reviews_count'  => array( 'type' => 'integer' ),
							'average_rating' => array(
								'type'        => array( 'number', 'null' ),
								'description' => 'Null when there is none, or the review site doesn\'t allow it to be shown.',
							),
							'rating_model'   => array(
								'type' => 'string',
								'enum' => array( RATING_MODEL_STARS, RATING_MODEL_RECOMMENDATION ),
							),
						),
					),
				),
			),
		);
	}
}
