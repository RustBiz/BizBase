/**
 * Load more, infinite scroll and masonry, for the blog and the Query block.
 *
 * A list asks for this with data attributes:
 *   data-bb-more   "button" or "infinite"
 *   data-bb-next   address of the next page
 *   data-bb-label  button text
 *   data-bb-hide   selector of the page numbers to hide
 *
 * It fetches the next page as normal HTML and takes the list with the same ID out
 * of it. Without JavaScript the page numbers stay visible and work.
 */
( function () {
	'use strict';

	var text = window.bizbaseLoadMore;
	var ROW = 4; // Same as grid-auto-rows in bizbase.css.

	/* ---------- Masonry ---------- */

	function setUpMasonry( list ) {
		var frame = 0;

		function pack() {
			var gap;

			frame = 0;
			gap = parseFloat( window.getComputedStyle( list ).columnGap ) || 0;
			list.classList.add( 'is-packed' );

			Array.from( list.children ).map( function ( item ) {
				return [ item, item.getBoundingClientRect().height ];
			} ).forEach( function ( pair ) {
				pair[ 0 ].style.gridRowEnd = 'span ' + Math.max( 1, Math.ceil( ( pair[ 1 ] + gap ) / ROW ) );
			} );
		}

		function queue() {
			if ( ! frame ) {
				frame = window.requestAnimationFrame( pack );
			}
		}

		// Item heights change when images load, fonts swap or the window resizes.
		var observer = new window.ResizeObserver( queue );

		function watch() {
			Array.from( list.children ).forEach( function ( item ) {
				observer.observe( item );
			} );
			queue();
		}

		new window.MutationObserver( watch ).observe( list, { childList: true } );
		watch();
	}

	/* ---------- Load more ---------- */

	function setUpMore( list ) {
		var infinite = list.dataset.bbMore === 'infinite';
		var numbers = document.querySelector( list.dataset.bbHide );
		var holder = document.createElement( 'div' );
		var button = document.createElement( 'button' );
		var status = document.createElement( 'p' );
		var busy = false;
		var observer = null;

		holder.className = 'bb-more';
		button.type = 'button';
		button.className = 'bb-more__button';
		button.textContent = list.dataset.bbLabel;
		button.hidden = infinite;
		status.className = 'bb-more__status';
		status.setAttribute( 'role', 'status' );
		holder.appendChild( button );
		holder.appendChild( status );
		list.after( holder );

		if ( numbers ) {
			numbers.hidden = true;
			numbers.style.display = 'none';
		}

		function finish() {
			if ( observer ) {
				observer.disconnect();
			}
			button.remove();
		}

		function load( fromButton ) {
			var next = list.dataset.bbNext;

			if ( busy || ! next ) {
				return;
			}

			busy = true;
			button.disabled = true;
			status.classList.remove( 'is-error' );
			status.textContent = text.loading;

			window.fetch( next, { credentials: 'same-origin' } ).then( function ( response ) {
				if ( ! response.ok ) {
					throw new Error( String( response.status ) );
				}
				return response.text();
			} ).then( function ( html ) {
				var page = new window.DOMParser().parseFromString( html, 'text/html' );
				var fresh = page.getElementById( list.id );
				var first = fresh && fresh.firstElementChild;

				if ( ! fresh ) {
					throw new Error( 'missing' );
				}

				// CSS that the new items need and this page does not have yet.
				page.querySelectorAll( 'head style' ).forEach( function ( style ) {
					if ( style.id === 'bizbase-inline-css' || style.id === 'bizbase-late-inline-css' ) {
						document.head.appendChild( document.importNode( style, true ) ).removeAttribute( 'id' );
					}
				} );

				Array.from( fresh.children ).forEach( function ( item ) {
					list.appendChild( document.adoptNode( item ) );
				} );

				list.dataset.bbNext = fresh.dataset.bbNext || '';
				status.textContent = text.loaded;
				busy = false;
				button.disabled = false;
				list.dispatchEvent( new window.CustomEvent( 'bizbase:loaded', { bubbles: true } ) );

				// Keep keyboard users in place: move to the first new item.
				if ( fromButton && first ) {
					var target = first.querySelector( 'a, button' );
					if ( target ) {
						target.focus( { preventScroll: true } );
					}
				}

				if ( ! list.dataset.bbNext ) {
					finish();
				} else if ( observer ) {
					// Check again in case the new items did not fill the screen.
					observer.unobserve( holder );
					observer.observe( holder );
				}
			} ).catch( function () {
				// Leave a button, so the visitor can try again.
				busy = false;
				button.disabled = false;
				button.hidden = false;
				status.classList.add( 'is-error' );
				status.textContent = text.error;
				if ( observer ) {
					observer.disconnect();
				}
			} );
		}

		button.addEventListener( 'click', function () {
			load( true );
		} );

		if ( infinite ) {
			observer = new window.IntersectionObserver( function ( entries ) {
				if ( entries[ 0 ].isIntersecting ) {
					load( false );
				}
			}, { rootMargin: '600px 0px' } );
			observer.observe( holder );
		}
	}

	document.querySelectorAll( '.bb-masonry' ).forEach( setUpMasonry );
	document.querySelectorAll( '[data-bb-more][data-bb-next]' ).forEach( setUpMore );
}() );
