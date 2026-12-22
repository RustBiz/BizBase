/**
 * Popups: triggers, closing, and remembering that a visitor closed one.
 * The markup and settings come from /inc/features/popups.php.
 */
( function () {
	'use strict';

	var DAY = 86400000;
	var PERIODS = { day: DAY, week: 7 * DAY, month: 30 * DAY, once: Infinity };
	var root = document.documentElement;

	/* ---------- Memory. Storage can be blocked, so every call is guarded. ---------- */

	function wasClosed( popup ) {
		var frequency = popup.dataset.frequency;
		var saved;

		try {
			if ( frequency === 'session' ) {
				return window.sessionStorage.getItem( 'bb-' + popup.id ) !== null;
			}

			saved = window.localStorage.getItem( 'bb-' + popup.id );
			return PERIODS[ frequency ] !== undefined && saved !== null && Date.now() - Number( saved ) < PERIODS[ frequency ];
		} catch ( error ) {
			return false;
		}
	}

	function rememberClosed( popup ) {
		var frequency = popup.dataset.frequency;

		try {
			if ( frequency === 'session' ) {
				window.sessionStorage.setItem( 'bb-' + popup.id, '1' );
			} else if ( PERIODS[ frequency ] !== undefined ) {
				window.localStorage.setItem( 'bb-' + popup.id, String( Date.now() ) );
			}
		} catch ( error ) {
			// The popup will show again. Nothing else to do.
		}
	}

	/* ---------- Open and close ---------- */

	function open( popup ) {
		if ( popup.open ) {
			return;
		}

		if ( popup.dataset.modal === '1' ) {
			root.style.setProperty( '--bb-scrollbar', ( window.innerWidth - root.clientWidth ) + 'px' );
			popup.showModal();
			root.classList.add( 'bb-dialog-open' );
		} else {
			popup.show();
		}
	}

	function setUp( popup ) {
		var trigger = popup.dataset.trigger;

		popup.addEventListener( 'click', function ( event ) {
			var box = popup.getBoundingClientRect();
			var outside = event.target === popup && popup.dataset.outside === '1' && popup.dataset.modal === '1' &&
				( event.clientX < box.left || event.clientX > box.right || event.clientY < box.top || event.clientY > box.bottom );

			if ( outside || event.target.closest( '[data-bb-close], a[href="#close"]' ) ) {
				event.preventDefault();
				popup.close();
			}
		} );

		popup.addEventListener( 'close', function () {
			root.classList.remove( 'bb-dialog-open' );
			rememberClosed( popup );
		} );

		// The browser only closes modal dialogs on Escape.
		document.addEventListener( 'keydown', function ( event ) {
			if ( event.key === 'Escape' && popup.open && popup.dataset.modal !== '1' ) {
				popup.close();
			}
		} );

		if ( trigger === 'click' || wasClosed( popup ) ) {
			return;
		}

		// Do not cover another open window, and open by itself once per page.
		function openOnce() {
			if ( ! document.querySelector( 'dialog[open]' ) ) {
				open( popup );
				return true;
			}
			return false;
		}

		if ( trigger === 'load' ) {
			window.setTimeout( openOnce, Number( popup.dataset.delay ) * 1000 );
		}

		if ( trigger === 'scroll' ) {
			window.addEventListener( 'scroll', function check() {
				var room = root.scrollHeight - window.innerHeight;

				if ( room > 0 && window.scrollY / room * 100 >= Number( popup.dataset.scroll ) && openOnce() ) {
					window.removeEventListener( 'scroll', check );
				}
			}, { passive: true } );
		}

		if ( trigger === 'exit' ) {
			setUpExit( openOnce );
		}
	}

	/**
	 * The pointer leaves through the top of the window. Touch screens have no
	 * pointer, so a fast scroll up counts there.
	 *
	 * @param {Function} openOnce Returns true when the popup opened.
	 */
	function setUpExit( openOnce ) {
		var lastY = window.scrollY;
		var lastTime = Date.now();

		function stop() {
			root.removeEventListener( 'mouseleave', onLeave );
			window.removeEventListener( 'scroll', onScroll );
		}

		function onLeave( event ) {
			if ( event.clientY <= 0 && openOnce() ) {
				stop();
			}
		}

		function onScroll() {
			var now = Date.now();
			var speed = ( lastY - window.scrollY ) / Math.max( 1, now - lastTime );

			if ( window.scrollY > 300 && speed > 3 && openOnce() ) {
				stop();
			}

			lastY = window.scrollY;
			lastTime = now;
		}

		root.addEventListener( 'mouseleave', onLeave );

		if ( window.matchMedia( '(hover: none)' ).matches ) {
			window.addEventListener( 'scroll', onScroll, { passive: true } );
		}
	}

	document.querySelectorAll( 'dialog.bb-popup' ).forEach( setUp );

	// Any link to #popup-12 opens that popup.
	document.addEventListener( 'click', function ( event ) {
		var link = event.target.closest( 'a[href*="#popup-"]' );
		var popup = link && document.getElementById( link.hash.slice( 1 ) );

		if ( popup && popup.matches( 'dialog.bb-popup' ) ) {
			event.preventDefault();
			open( popup );
		}
	} );
}() );
