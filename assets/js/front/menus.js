/**
 * Menus: sub-menus, mobile menus, the off-canvas panel and sticky headers.
 *
 * Settings from PHP are in window.bizbaseMenus (see /inc/features/menus.php).
 */
( function () {
	'use strict';

	var settings = window.bizbaseMenus || {};
	var root = document.documentElement;

	/* ---------- Dialog helpers ---------- */

	function openDialog( dialog ) {
		if ( ! dialog.open ) {
			root.style.setProperty( '--bb-scrollbar', ( window.innerWidth - root.clientWidth ) + 'px' );
			dialog.showModal();
			root.classList.add( 'bb-dialog-open' );
		}
	}

	/**
	 * Close on the close button, a click outside, or a link to this page.
	 *
	 * @param {HTMLDialogElement} dialog Panel.
	 */
	function setUpDialog( dialog ) {
		dialog.addEventListener( 'click', function ( event ) {
			var link = event.target.closest( 'a[href*="#"]' );
			var box = dialog.getBoundingClientRect();

			// A click on the backdrop also has the dialog as its target. So does a click
			// on the panel's own padding, which should not close it.
			var outside = event.target === dialog && ( event.clientX < box.left || event.clientX > box.right || event.clientY < box.top || event.clientY > box.bottom );

			if ( outside || event.target.closest( '[data-bb-close]' ) || ( link && link.pathname === window.location.pathname && link.hash.length > 1 ) ) {
				dialog.close();
			}
		} );

		dialog.addEventListener( 'close', function () {
			root.classList.remove( 'bb-dialog-open' );
		} );
	}

	/* ---------- Off-canvas panel ---------- */

	var panel = document.getElementById( 'offcanvas' );

	if ( panel ) {
		setUpDialog( panel );

		// Capture phase, so this runs before the GeneratePress menu script.
		document.addEventListener( 'click', function ( event ) {
			var link = event.target.closest( 'a[href$="#offcanvas"]' );
			var toggle = settings.offcanvasMobile && event.target.closest( '.main-navigation .menu-toggle, .mobile-menu-control-wrapper .menu-toggle' );

			if ( link || toggle ) {
				event.preventDefault();
				event.stopImmediatePropagation();
				openDialog( panel );
			}
		}, true );

		// "#offcanvas" links act as buttons, so the space bar should work too.
		document.addEventListener( 'keydown', function ( event ) {
			if ( event.key === ' ' && event.target.matches( 'a[href$="#offcanvas"]' ) ) {
				event.preventDefault();
				openDialog( panel );
			}
		} );

		if ( settings.offcanvasMobile ) {
			document.querySelectorAll( '.menu-toggle' ).forEach( function ( toggle ) {
				toggle.setAttribute( 'aria-haspopup', 'dialog' );
				toggle.setAttribute( 'aria-controls', 'offcanvas' );
				toggle.removeAttribute( 'aria-expanded' );
			} );
		}
	}

	/* ---------- Menus with class bb-nav ---------- */

	function setSubmenu( item, open ) {
		var button = item.querySelector( ':scope > .bb-nav__sub' );
		var submenu = item.querySelector( ':scope > .sub-menu' );

		item.classList.toggle( 'is-open', open );

		if ( button ) {
			button.setAttribute( 'aria-expanded', String( open ) );
		}

		if ( open && submenu ) {
			keepOnScreen( item, submenu );
		}
	}

	/**
	 * Open the other way when a sub-menu would leave the screen.
	 */
	function keepOnScreen( item, submenu ) {
		var box;

		item.classList.remove( 'opens-back' );
		box = submenu.getBoundingClientRect();

		if ( box.right > root.clientWidth || box.left < 0 ) {
			item.classList.add( 'opens-back' );
		}
	}

	function closeSubmenus( scope, except ) {
		scope.querySelectorAll( 'li.is-open' ).forEach( function ( item ) {
			if ( ! except || ! item.contains( except ) ) {
				setSubmenu( item, false );
			}
		} );
	}

	/**
	 * Build the side panel for a Navigation block from its own list.
	 *
	 * @param {HTMLElement} nav Menu.
	 * @return {HTMLDialogElement} Panel.
	 */
	function buildPanel( nav ) {
		var dialog = document.createElement( 'dialog' );
		var close = document.createElement( 'button' );
		var copy = document.createElement( 'nav' );
		var list = nav.querySelector( '.bb-nav__list' ).cloneNode( true );

		// IDs must stay unique on the page.
		list.removeAttribute( 'id' );
		list.querySelectorAll( '[id]' ).forEach( function ( element ) {
			element.removeAttribute( 'id' );
		} );
		list.querySelectorAll( '.is-open' ).forEach( function ( item ) {
			setSubmenu( item, false );
		} );

		dialog.className = 'bb-offcanvas bb-offcanvas--' + nav.dataset.style;
		dialog.setAttribute( 'aria-label', nav.getAttribute( 'aria-label' ) );

		close.type = 'button';
		close.className = 'bb-close';
		close.setAttribute( 'data-bb-close', '' );
		close.setAttribute( 'aria-label', settings.close );
		close.innerHTML = '<svg viewBox="0 0 24 24" aria-hidden="true" width="1em" height="1em" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M5 5l14 14M19 5L5 19"/></svg>';

		copy.className = 'bb-nav bb-nav--vertical bb-nav--click';
		copy.setAttribute( 'aria-label', nav.getAttribute( 'aria-label' ) );
		copy.appendChild( list );

		dialog.appendChild( close );
		dialog.appendChild( copy );
		document.body.appendChild( dialog );
		setUpDialog( dialog );
		setUpNav( copy );

		return dialog;
	}

	function setUpNav( nav ) {
		var toggle = nav.querySelector( ':scope > .bb-nav__toggle' );
		var usesPanel = nav.classList.contains( 'bb-nav--offcanvas' );
		var clicksOnly = nav.classList.contains( 'bb-nav--click' );
		var dialog = null;

		function setOpen( open ) {
			nav.classList.toggle( 'is-open', open );
			toggle.setAttribute( 'aria-expanded', String( open ) );
		}

		if ( toggle ) {
			if ( usesPanel ) {
				toggle.removeAttribute( 'aria-expanded' );
				toggle.removeAttribute( 'aria-controls' );
				toggle.setAttribute( 'aria-haspopup', 'dialog' );
			}

			toggle.addEventListener( 'click', function () {
				if ( usesPanel ) {
					dialog = dialog || buildPanel( nav );
					openDialog( dialog );
				} else {
					setOpen( ! nav.classList.contains( 'is-open' ) );
				}
			} );
		}

		nav.addEventListener( 'click', function ( event ) {
			var button = event.target.closest( '.bb-nav__sub' );
			var link = event.target.closest( 'a' );
			var item;

			// A parent without its own page ("#") opens its sub-menu, and so does any
			// parent in a menu that is set to open on click.
			if ( ! button && link && link.nextElementSibling && link.nextElementSibling.matches( '.bb-nav__sub' ) && ( ! link.getAttribute( 'href' ) || link.getAttribute( 'href' ) === '#' || ( clicksOnly && nav.classList.contains( 'bb-nav--horizontal' ) ) ) ) {
				event.preventDefault();
				button = link.nextElementSibling;
			}

			if ( ! button ) {
				return;
			}

			item = button.parentElement;
			closeSubmenus( nav, item );
			setSubmenu( item, ! item.classList.contains( 'is-open' ) );
		} );

		nav.addEventListener( 'keydown', function ( event ) {
			var open;

			if ( event.key !== 'Escape' ) {
				return;
			}

			open = event.target.closest( 'li.is-open' );

			if ( open ) {
				setSubmenu( open, false );
				open.querySelector( '.bb-nav__sub' ).focus();
				event.stopPropagation();
				event.preventDefault();
			} else if ( nav.classList.contains( 'is-open' ) ) {
				setOpen( false );
				toggle.focus();
			}
		} );

		// Close when focus or a click moves elsewhere.
		nav.addEventListener( 'focusout', function ( event ) {
			if ( event.relatedTarget && ! nav.contains( event.relatedTarget ) && nav.classList.contains( 'bb-nav--horizontal' ) ) {
				closeSubmenus( nav );
			}
		} );

		nav.querySelectorAll( '.menu-item-has-children' ).forEach( function ( item ) {
			item.addEventListener( 'mouseenter', function () {
				var submenu = item.querySelector( ':scope > .sub-menu' );

				if ( submenu && nav.classList.contains( 'bb-nav--hover' ) ) {
					keepOnScreen( item, submenu );
				}
			} );
		} );

		document.addEventListener( 'click', function ( event ) {
			if ( nav.contains( event.target ) ) {
				return;
			}
			if ( nav.classList.contains( 'bb-nav--horizontal' ) ) {
				closeSubmenus( nav );
			}
			if ( nav.classList.contains( 'is-open' ) ) {
				setOpen( false );
			}
		} );
	}

	document.querySelectorAll( '.bb-nav' ).forEach( setUpNav );

	/* ---------- Sticky headers ---------- */

	/**
	 * Mark a header as stuck, and tuck it away on the way down if asked.
	 *
	 * CSS does the sticking. This only adds classes: is-stuck and is-tucked.
	 *
	 * @param {HTMLElement} header Element.
	 * @param {boolean}     hides  Hide while scrolling down.
	 */
	function setUpSticky( header, hides ) {
		var last = window.scrollY;
		var start = header.getBoundingClientRect().top + window.scrollY;
		var waiting = false;
		var fullHeight = header.offsetHeight;

		// A header that shrinks would pull the page up under the visitor. A margin
		// makes up for the lost height, so nothing below it moves.
		new window.ResizeObserver( function () {
			if ( header.classList.contains( 'is-stuck' ) ) {
				header.style.marginBottom = Math.max( 0, fullHeight - header.offsetHeight ) + 'px';
			} else {
				header.style.marginBottom = '';
				fullHeight = header.offsetHeight;
			}
		} ).observe( header );

		function update() {
			var y = window.scrollY;
			var position = window.getComputedStyle( header ).position;
			var sticks = position === 'sticky' || position === 'fixed' || header.classList.contains( 'bb-site-header--overlay' );
			var stuck = sticks && y > start + 4;
			var busy = header.contains( document.activeElement ) && document.activeElement.matches( ':focus-visible' );
			var menuOpen = header.querySelector( '.toggled, .is-open' );

			waiting = false;
			header.classList.toggle( 'is-stuck', stuck );

			if ( hides && Math.abs( y - last ) > 6 ) {
				header.classList.toggle( 'is-tucked', stuck && y > last && y > start + header.offsetHeight && ! busy && ! menuOpen );
			}

			last = y;
		}

		window.addEventListener( 'scroll', function () {
			if ( ! waiting ) {
				waiting = true;
				window.requestAnimationFrame( update );
			}
		}, { passive: true } );

		header.addEventListener( 'focusin', function () {
			header.classList.remove( 'is-tucked' );
		} );

		update();
	}

	if ( settings.sticky ) {
		var themeHeader = document.querySelector( settings.sticky.selector );

		if ( themeHeader ) {
			setUpSticky( themeHeader, settings.sticky.hide );
		}
	}

	document.querySelectorAll( '.bb-site-header--sticky' ).forEach( function ( header ) {
		setUpSticky( header, header.dataset.hide === '1' );
	} );
}() );
