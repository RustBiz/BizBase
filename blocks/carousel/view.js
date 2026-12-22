/**
 * Carousel: arrows, dots, autoplay. Swiping and snapping are plain CSS, so the
 * slides also work without this script.
 */
( function () {
	'use strict';

	var calm = window.matchMedia( '(prefers-reduced-motion: reduce)' );

	document.querySelectorAll( '.bb-carousel' ).forEach( function ( carousel ) {
		var track = carousel.querySelector( ':scope > .bb-carousel__track' );
		var slides = Array.from( track.children ).filter( function ( child ) {
			return child.matches( '.bb-carousel__slide' );
		} );
		var prev = carousel.querySelector( ':scope > .bb-carousel__arrow--prev' );
		var next = carousel.querySelector( ':scope > .bb-carousel__arrow--next' );
		var dots = carousel.querySelector( ':scope > .bb-carousel__dots' );
		var pause = carousel.querySelector( ':scope > .bb-carousel__pause' );
		var loops = carousel.dataset.loop === '1';
		var seconds = Number( carousel.dataset.autoplay );
		var current = 0;
		var lastIndex = 0;
		var paused = false;
		var held = false;

		/**
		 * The last slide that can be first in view.
		 */
		function measure() {
			var visible = parseInt( window.getComputedStyle( carousel ).getPropertyValue( '--bb-show' ), 10 ) || 1;

			lastIndex = Math.max( 0, slides.length - visible );

			[ prev, next, dots ].forEach( function ( part ) {
				if ( part ) {
					part.hidden = lastIndex === 0;
				}
			} );

			if ( pause ) {
				pause.hidden = lastIndex === 0 || calm.matches;
			}

			if ( dots && dots.children.length !== lastIndex + 1 ) {
				dots.textContent = '';

				for ( var i = 0; i <= lastIndex; i++ ) {
					dots.appendChild( makeDot( i ) );
				}
			}

			update();
		}

		function makeDot( index ) {
			var dot = document.createElement( 'button' );

			dot.type = 'button';
			dot.className = 'bb-carousel__dot';
			dot.setAttribute( 'aria-label', carousel.dataset.dotLabel.replace( '%d', index + 1 ) );
			dot.addEventListener( 'click', function () {
				go( index );
			} );

			return dot;
		}

		function go( index ) {
			if ( index < 0 ) {
				index = loops ? lastIndex : 0;
			} else if ( index > lastIndex ) {
				index = loops ? 0 : lastIndex;
			}

			track.scrollTo( {
				left: slides[ index ].offsetLeft - slides[ 0 ].offsetLeft,
				behavior: calm.matches ? 'auto' : 'smooth',
			} );
		}

		function update() {
			var left = track.scrollLeft;
			var best = Infinity;

			slides.forEach( function ( slide, index ) {
				var distance = Math.abs( slide.offsetLeft - slides[ 0 ].offsetLeft - left );

				if ( distance < best && index <= lastIndex ) {
					best = distance;
					current = index;
				}
			} );

			if ( dots ) {
				Array.from( dots.children ).forEach( function ( dot, index ) {
					dot.setAttribute( 'aria-current', String( index === current ) );
				} );
			}

			if ( prev && ! loops ) {
				prev.disabled = current === 0;
				next.disabled = current === lastIndex;
			}
		}

		if ( ! slides.length ) {
			return;
		}

		if ( prev ) {
			prev.addEventListener( 'click', function () {
				go( current - 1 );
			} );
			next.addEventListener( 'click', function () {
				go( current + 1 );
			} );
		}

		track.addEventListener( 'scroll', function () {
			window.requestAnimationFrame( update );
		}, { passive: true } );

		new window.ResizeObserver( measure ).observe( carousel );
		measure();

		if ( seconds > 0 ) {
			// Hold while the visitor points at, touches or tabs into the slides.
			[ 'mouseenter', 'focusin', 'touchstart' ].forEach( function ( name ) {
				carousel.addEventListener( name, function () {
					held = true;
				}, { passive: true } );
			} );
			[ 'mouseleave', 'focusout', 'touchend' ].forEach( function ( name ) {
				carousel.addEventListener( name, function () {
					held = false;
				}, { passive: true } );
			} );

			pause.addEventListener( 'click', function () {
				paused = ! paused;
				pause.setAttribute( 'aria-pressed', String( paused ) );
			} );

			window.setInterval( function () {
				if ( ! paused && ! held && ! calm.matches && ! document.hidden && lastIndex > 0 && ( loops || current < lastIndex ) ) {
					go( current + 1 );
				}
			}, seconds * 1000 );
		}
	} );
}() );
