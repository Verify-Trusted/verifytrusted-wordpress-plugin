/**
 * Carousel buttons, and "Read more" on cards whose text is cut short.
 *
 * Both work without this script: the carousel scrolls by itself, and the full text shows.
 */
( function () {
	'use strict';

	/** Run a function when an element changes size, in the next frame, as resizing inside an observer raises an error. */
	function watchSize( watchedElement, update ) {
		let frame = 0;

		new ResizeObserver( () => {
			cancelAnimationFrame( frame );
			frame = requestAnimationFrame( update );
		} ).observe( watchedElement );
	}

	/** Show the buttons when the cards don't all fit, and make them move by a whole view. */
	function setUpCarousel( cards ) {
		const viewport = cards.querySelector( '.verifytrusted-viewport' );
		const buttons = cards.querySelector( '.verifytrusted-buttons' );
		const previousButton = cards.querySelector( '.verifytrusted-button--previous' );
		const nextButton = cards.querySelector( '.verifytrusted-button--next' );
		const readingDirection = getComputedStyle( viewport ).direction === 'rtl' ? -1 : 1;

		const update = () => {
			const hiddenWidth = viewport.scrollWidth - viewport.clientWidth;
			// Negative in right-to-left pages.
			const position = Math.abs( viewport.scrollLeft );
			buttons.hidden = hiddenWidth < 2;
			// Not the disabled attribute, which would drop keyboard focus at each end.
			previousButton.setAttribute( 'aria-disabled', String( position < 2 ) );
			nextButton.setAttribute( 'aria-disabled', String( position > hiddenWidth - 2 ) );
		};

		const move = ( direction ) => viewport.scrollBy( { left: direction * readingDirection * viewport.clientWidth } );

		previousButton.addEventListener( 'click', () => move( -1 ) );
		nextButton.addEventListener( 'click', () => move( 1 ) );
		viewport.addEventListener( 'scroll', update, { passive: true } );
		watchSize( viewport, update );
	}

	/** Show the button while the text is cut short, and open or close it. */
	function setUpReadMore( button ) {
		const reviewText = button.previousElementSibling;
		const moreLabel = button.textContent;

		const update = () => {
			const isOpen = reviewText.classList.contains( 'is-open' );
			button.hidden = ! isOpen && reviewText.scrollHeight - reviewText.clientHeight < 2;
		};

		button.addEventListener( 'click', () => {
			const isOpen = reviewText.classList.toggle( 'is-open' );
			button.setAttribute( 'aria-expanded', String( isOpen ) );
			button.textContent = isOpen ? button.dataset.less : moreLabel;
		} );
		watchSize( reviewText, update );
		// A late web font can lengthen the text without resizing its shortened box.
		document.fonts.addEventListener( 'loadingdone', update );
	}

	document.querySelectorAll( '.verifytrusted-cards--carousel' ).forEach( setUpCarousel );
	document.querySelectorAll( '.verifytrusted-more' ).forEach( setUpReadMore );
} )();
