/**
 * Rules on Appearance > Menus. Each menu item has a hidden input with its rules
 * (see /inc/features/menu-rules.php). This draws the builder next to it.
 */
( function ( wp, bb ) {
	'use strict';

	var h = bb.h;
	var __ = wp.i18n.__;
	var useState = wp.element.useState;

	function MenuItemRules( props ) {
		var state = useState( function () {
			var saved = JSON.parse( props.input.value || '{}' );
			return saved.groups && saved.groups.length ? saved : undefined;
		} );
		var open = useState( false );
		var rules = state[ 0 ];

		return h( 'div', null,
			h( wp.components.Button, {
				variant: 'secondary',
				size: 'small',
				'aria-expanded': open[ 0 ],
				onClick: function () {
					open[ 1 ]( ! open[ 0 ] );
				},
			}, rules ? __( 'Display rules (on)', 'bizbase' ) : __( 'Display rules', 'bizbase' ) ),
			open[ 0 ] && h( bb.RulesBuilder, {
				value: rules,
				empty: __( 'Always shown. Add a rule to limit when this item appears. Items below it follow the same rules.', 'bizbase' ),
				onChange: function ( next ) {
					state[ 1 ]( next );
					props.input.value = JSON.stringify( next || {} );
				},
			} )
		);
	}

	function mount( root ) {
		root.querySelectorAll( '.bizbase-menu-rules:not([data-ready])' ).forEach( function ( field ) {
			var holder = document.createElement( 'div' );

			field.setAttribute( 'data-ready', '1' );
			field.appendChild( holder );
			wp.element.createRoot( holder ).render( h( MenuItemRules, { input: field.querySelector( 'input' ) } ) );
		} );
	}

	document.addEventListener( 'DOMContentLoaded', function () {
		var menu = document.getElementById( 'menu-to-edit' );

		if ( ! menu ) {
			return;
		}

		mount( menu );

		// Items added without a page load.
		new window.MutationObserver( function () {
			mount( menu );
		} ).observe( menu, { childList: true } );
	} );
}( window.wp, window.bizbase ) );
