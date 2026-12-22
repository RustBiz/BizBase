/**
 * Tabs: click, arrow keys and links to a tab.
 */
( function () {
	'use strict';

	function tabsOf( list ) {
		return Array.from( list.querySelectorAll( ':scope > [role="tab"]' ) );
	}

	function select( tab, focus ) {
		tabsOf( tab.parentElement ).forEach( function ( item ) {
			var on = item === tab;

			item.setAttribute( 'aria-selected', String( on ) );
			item.tabIndex = on ? 0 : -1;
			document.getElementById( item.getAttribute( 'aria-controls' ) ).hidden = ! on;
		} );

		if ( focus ) {
			tab.focus();
		}
	}

	document.querySelectorAll( '.bb-tabs__list[role="tablist"]' ).forEach( function ( list ) {
		var vertical = list.getAttribute( 'aria-orientation' ) === 'vertical';

		list.addEventListener( 'click', function ( event ) {
			var tab = event.target.closest( '[role="tab"]' );

			if ( tab ) {
				select( tab );
			}
		} );

		list.addEventListener( 'keydown', function ( event ) {
			var tabs = tabsOf( list );
			var index = tabs.indexOf( event.target.closest( '[role="tab"]' ) );
			var next = {
				Home: 0,
				End: tabs.length - 1,
			}[ event.key ];

			if ( event.key === ( vertical ? 'ArrowDown' : 'ArrowRight' ) ) {
				next = ( index + 1 ) % tabs.length;
			} else if ( event.key === ( vertical ? 'ArrowUp' : 'ArrowLeft' ) ) {
				next = ( index - 1 + tabs.length ) % tabs.length;
			}

			if ( next !== undefined && index !== -1 ) {
				event.preventDefault();
				select( tabs[ next ], true );
			}
		} );
	} );

	/**
	 * Open the tab in the address, or the tab that holds the linked element.
	 */
	function openFromAddress() {
		var target = window.location.hash.length > 1 && document.getElementById( decodeURIComponent( window.location.hash.slice( 1 ) ) );
		var panel = target && target.closest( '.bb-tabs__panel' );
		var tab;

		while ( panel ) {
			tab = document.getElementById( panel.getAttribute( 'aria-labelledby' ) );
			if ( tab ) {
				select( tab );
			}
			panel = panel.parentElement.closest( '.bb-tabs__panel' );
		}

		if ( tab ) {
			target.scrollIntoView();
		}
	}

	window.addEventListener( 'hashchange', openFromAddress );
	openFromAddress();
}() );
