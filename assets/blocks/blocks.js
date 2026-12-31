/**
 * The blocks' editor (no build step).
 *
 * PHP renders the preview, so it matches the page.
 */
( function ( apiFetch, blockEditor, blocks, components, element, ServerSideRender, url ) {
	'use strict';

	const { createElement, Fragment, useEffect, useState } = element;
	const { InspectorControls, PanelColorSettings, useBlockProps } = blockEditor;
	const { BaseControl, CheckboxControl, Disabled, Notice, PanelBody, RangeControl, SelectControl, TextControl, ToggleControl } = components;
	const { companyPath, siteCompany, text } = window.verifyTrustedBlocks;

	/** A setting that takes its default again when it's cleared. */
	const range = ( { attributes, setAttributes }, name, label, min, max, placeholder, extra = {} ) =>
		createElement( RangeControl, {
			key: name,
			label,
			min,
			max,
			value: attributes[ name ],
			initialPosition: placeholder,
			allowReset: true,
			onChange: ( value ) => setAttributes( { [ name ]: value } ),
			__next40pxDefaultSize: true,
			__nextHasNoMarginBottom: true,
			...extra,
		} );

	const toggle = ( { attributes, setAttributes }, name, label, help ) =>
		createElement( ToggleControl, {
			key: name,
			label,
			help,
			checked: attributes[ name ],
			onChange: ( value ) => setAttributes( { [ name ]: value } ),
			__nextHasNoMarginBottom: true,
		} );

	/** Help text for a setting we recommend turning on. */
	const recommend = ( reason ) => createElement( Fragment, null, createElement( 'strong', null, text.recommended ), ' ', reason );

	const select = ( { attributes, setAttributes }, name, label, options, fallback = '' ) =>
		createElement( SelectControl, {
			key: name,
			label,
			value: attributes[ name ] ?? fallback,
			options: options.map( ( [ value, optionLabel ] ) => ( { value, label: optionLabel } ) ),
			onChange: ( value ) => setAttributes( { [ name ]: value || undefined } ),
			__next40pxDefaultSize: true,
			__nextHasNoMarginBottom: true,
		} );

	const colors = ( { attributes, setAttributes }, choices ) =>
		createElement( PanelColorSettings, {
			key: 'colors',
			title: text.colorsPanel,
			initialOpen: false,
			colorSettings: choices.map( ( [ name, label ] ) => ( {
				label,
				value: attributes[ name ],
				onChange: ( value ) => setAttributes( { [ name ]: value } ),
			} ) ),
		} );

	const panel = ( title, initialOpen, ...children ) => createElement( PanelBody, { key: title, title, initialOpen }, ...children );

	/** The company's website, used once it has been typed in full. */
	function CompanyPanel( { attributes, setAttributes, company } ) {
		const [ typed, setTyped ] = useState( attributes.company ?? '' );
		const save = () => {
			const newCompany = typed.trim() || undefined;
			if ( newCompany !== attributes.company ) {
				setAttributes( { company: newCompany, ...( attributes.sources ? { sources: [] } : {} ) } );
			}
		};
		const emptyHelp = siteCompany ? text.companyHelp.replace( '{company}', () => siteCompany ) : text.companyHelpNoDefault;
		const help = company?.name ? text.companyFound.replace( '{name}', () => company.name ) : emptyHelp;

		return panel(
			text.companyPanel,
			true,
			createElement( TextControl, {
				label: text.company,
				help,
				placeholder: siteCompany,
				value: typed,
				onChange: setTyped,
				onBlur: save,
				onKeyDown: ( event ) => event.key === 'Enter' && save(),
				__next40pxDefaultSize: true,
				__nextHasNoMarginBottom: true,
			} )
		);
	}

	/** Ask this site for the company's name and review sites; null while loading or when it fails. */
	function useCompany( companyDomain ) {
		const [ company, setCompany ] = useState( null );

		useEffect( () => {
			let isCurrent = true;
			setCompany( null );
			apiFetch( { path: url.addQueryArgs( companyPath, { company: companyDomain ?? '' } ) } ).then(
				( answer ) => isCurrent && setCompany( answer ),
				// The preview tells the user what's wrong.
				( error ) => window.console.error( 'VerifyTrusted: the company could not be read.', error )
			);
			return () => {
				isCurrent = false;
			};
		}, [ companyDomain ] );

		return company;
	}

	/** Build a block's edit function from its own settings panels. */
	function makeEdit( blockName, getPanels ) {
		return function Edit( props ) {
			const company = useCompany( props.attributes.company );

			return createElement(
				Fragment,
				null,
				createElement( InspectorControls, null, createElement( CompanyPanel, { ...props, company } ), ...getPanels( props, company ) ),
				createElement(
					'div',
					useBlockProps(),
					createElement( Disabled, null, createElement( ServerSideRender, { block: blockName, attributes: props.attributes, skipBlockSupportAttributes: true } ) )
				)
			);
		};
	}

	const columnsPanel = ( props ) =>
		panel(
			text.columnsPanel,
			false,
			range( props, 'columns', text.columnsDesktop, 1, 6, 3 ),
			range( props, 'columns_tablet', text.columnsTablet, 1, 4, 2 ),
			range( props, 'columns_mobile', text.columnsMobile, 1, 2, 1 )
		);

	const cardPanel = ( props ) =>
		panel(
			text.cardPanel,
			false,
			toggle( props, 'card_shadow', text.cardShadow ),
			range( props, 'card_padding', text.cardPadding, 0, 100, 20 ),
			range( props, 'gap', text.cardGap, 0, 100, 20 ),
			range( props, 'card_radius', text.cardRadius, 0, 100, 12 ),
			range( props, 'card_border_width', text.cardBorderWidth, 0, 20, 1 )
		);

	/** Tick boxes for the review sites; a site chosen earlier stays listed so that it can be unticked. */
	function getSourceBoxes( { attributes, setAttributes }, offered = [] ) {
		const chosenBefore = attributes.sources.filter( ( slug ) => ! offered.some( ( { value } ) => value === slug ) ).map( ( slug ) => ( { value: slug, label: slug } ) );
		const choices = [ ...offered, ...chosenBefore ];

		return choices.length < 2 && ! attributes.sources.length
			? null
			: createElement(
				// WordPress puts space between its own controls, so this gets the same as the rest.
				BaseControl,
				{ key: 'sources', __nextHasNoMarginBottom: true },
				createElement(
					'fieldset',
					null,
					createElement( 'legend', { style: { padding: 0 } }, text.sources ),
					createElement( 'p', { className: 'components-base-control__help' }, text.sourcesHelp ),
					...choices.map( ( { value, label } ) =>
						createElement( CheckboxControl, {
							key: value,
							label,
							checked: attributes.sources.includes( value ),
							onChange: ( isTicked ) => setAttributes( { sources: isTicked ? [ ...attributes.sources, value ] : attributes.sources.filter( ( slug ) => slug !== value ) } ),
							__nextHasNoMarginBottom: true,
						} )
					)
				)
			);
	}

	/** The overall rating above the cards: whether it shows, its link and its look. */
	const getSummaryPanel = ( props ) => {
		const { attributes, setAttributes } = props;
		const startSide = document.documentElement.dir === 'rtl' ? 'right' : 'left';

		return panel(
			text.summaryPanel,
			true,
			toggle( props, 'show_summary', text.showSummary ),
			...( attributes.show_summary
				? [
					toggle( props, 'show_reputation_link', text.showReputationLink, recommend( text.showReputationLinkHelp ) ),
					attributes.show_reputation_link && createElement( TextControl, {
						key: 'reputation_link_text',
						label: text.reputationLinkText,
						placeholder: text.reputationLinkDefault,
						value: attributes.reputation_link_text ?? '',
						onChange: ( value ) => setAttributes( { reputation_link_text: value || undefined } ),
						__next40pxDefaultSize: true,
						__nextHasNoMarginBottom: true,
					} ),
					select( props, 'summary_align', text.summaryAlign, [ [ 'left', text.alignLeft ], [ 'center', text.alignCenter ], [ 'right', text.alignRight ] ], startSide ),
					range( props, 'summary_size', text.summarySize, 8, 60, 16 ),
					select( props, 'summary_weight', text.summaryWeight, [ [ 'normal', text.weightNormal ], [ 'bold', text.weightBold ] ] ),
					range( props, 'summary_spacing', text.summarySpacing, 0, 100, 16 ),
				]
				: [] )
		);
	};

	const getReviewPanels = ( props, company ) => {
		const { attributes, setAttributes } = props;

		return [
			panel(
				text.reviewsPanel,
				true,
				select( props, 'layout', text.layout, [ [ 'carousel', text.layoutCarousel ], [ 'grid', text.layoutGrid ], [ 'list', text.layoutList ] ] ),
				createElement( ToggleControl, {
					key: 'choose_count',
					label: text.chooseCount,
					help: text.chooseCountHelp,
					checked: attributes.count !== undefined,
					onChange: ( isChosen ) => setAttributes( { count: isChosen ? 10 : undefined } ),
					__nextHasNoMarginBottom: true,
				} ),
				attributes.count !== undefined && range( props, 'count', text.count, 1, 20, 10, { allowReset: false } ),
				select( props, 'sort', text.sort, [
					[ '', text.sortDefault ],
					[ 'relevant', text.sortRelevant ],
					[ 'newest', text.sortNewest ],
					[ 'highest', text.sortHighest ],
					[ 'lowest', text.sortLowest ],
				] ),
				getSourceBoxes( props, company?.sources )
			),
			attributes.layout !== 'list' && columnsPanel( props ),
			getSummaryPanel( props ),
			panel(
				text.showPanel,
				false,
				toggle( props, 'show_avatar', text.showAvatar ),
				attributes.show_avatar && toggle( props, 'show_photos', text.showPhotos, text.showPhotosHelp ),
				toggle( props, 'show_date', text.showDate ),
				toggle( props, 'show_source', text.showSource ),
				range( props, 'text_lines', text.textLines, 0, 30, 5, { help: text.textLinesHelp } )
			),
			cardPanel( props ),
			panel(
				text.sizesPanel,
				false,
				range( props, 'avatar_size', text.avatarSize, 16, 160, 44 ),
				select( props, 'avatar_shape', text.avatarShape, [ [ 'circle', text.shapeCircle ], [ 'rounded', text.shapeRounded ], [ 'square', text.shapeSquare ] ] ),
				range( props, 'name_size', text.nameSize, 8, 60, 16 ),
				range( props, 'date_size', text.dateSize, 8, 60, 14 ),
				range( props, 'text_size', text.textSize, 8, 60, 16 )
			),
			colors( props, [
				[ 'card_background', text.cardBackground ],
				[ 'card_border_color', text.cardBorderColor ],
				[ 'summary_color', text.summaryColor ],
				[ 'star_color', text.starColor ],
				[ 'recommended_color', text.recommendedColor ],
				[ 'not_recommended_color', text.notRecommendedColor ],
			] ),
		];
	};

	const getTotalsPanels = ( props, company ) => [
		columnsPanel( props ),
		panel(
			text.showPanel,
			true,
			getSourceBoxes( props, company?.totals_sources ),
			toggle( props, 'show_links', text.showLinks, recommend( text.showLinksHelp ) ),
			range( props, 'logo_size', text.logoSize, 16, 160, 40 )
		),
		cardPanel( props ),
		colors( props, [
			[ 'card_background', text.cardBackground ],
			[ 'card_border_color', text.cardBorderColor ],
			[ 'star_color', text.starColor ],
			[ 'recommended_color', text.recommendedColor ],
		] ),
	];

	const getSealPanels = ( props ) => [
		panel(
			text.sealPanel,
			true,
			toggle( props, 'show_reputation_link', text.showReputationLink, recommend( text.showReputationLinkHelp ) ),
			! props.attributes.show_reputation_link && createElement( Notice, { key: 'seal_notice', status: 'warning', isDismissible: false }, text.sealNotLinked ),
			range( props, 'width', text.sealWidth, 60, 800, 200 )
		),
	];

	Object.entries( {
		'verifytrusted/reviews': getReviewPanels,
		'verifytrusted/source-totals': getTotalsPanels,
		'verifytrusted/trust-seal': getSealPanels,
	} ).forEach( ( [ blockName, getPanels ] ) => blocks.registerBlockType( blockName, { edit: makeEdit( blockName, getPanels ), save: () => null } ) );
} )( window.wp.apiFetch, window.wp.blockEditor, window.wp.blocks, window.wp.components, window.wp.element, window.wp.serverSideRender, window.wp.url );
