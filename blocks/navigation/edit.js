/**
 * Editor UI for the Navigation block.
 */
( function ( wp, bb ) {
	'use strict';

	var h = bb.h;
	var __ = wp.i18n.__;
	var be = wp.blockEditor;

	bb.registerBlock( 'bizbase/navigation', {
		icon: 'menu',
		edit: function ( props ) {
			var a = props.attributes;
			var set = bb.setter( props );
			var ServerSideRender = wp.serverSideRender.ServerSideRender || wp.serverSideRender;

			return h( wp.element.Fragment, null,
				h( bb.SettingsPanel, { title: __( 'Menu', 'bizbase' ) },
					h( bb.Select, { label: __( 'Menu', 'bizbase' ), help: __( 'Edit the links under Appearance > Menus.', 'bizbase' ), value: a.menu, options: bb.data.menus, onChange: set( 'menu' ) } ),
					h( bb.Toggle, { label: __( 'Stack the links', 'bizbase' ), checked: a.vertical, onChange: set( 'vertical' ) } ),
					h( bb.Select, { label: __( 'Open sub-menus', 'bizbase' ), value: a.submenu, options: [ { value: 'hover', label: __( 'On hover', 'bizbase' ) }, { value: 'click', label: __( 'On click', 'bizbase' ) } ], onChange: set( 'submenu' ) } ),
					h( bb.Text, { label: __( 'Name for screen readers', 'bizbase' ), placeholder: __( 'Main menu', 'bizbase' ), value: a.label, onChange: set( 'label' ) } )
				),
				h( bb.SettingsPanel, { title: __( 'Mobile version', 'bizbase' ) },
					h( bb.Select, {
						label: __( 'On small screens', 'bizbase' ),
						value: a.mobile,
						options: [
							{ value: 'offcanvas', label: __( 'Menu button and side panel', 'bizbase' ) },
							{ value: 'dropdown', label: __( 'Menu button and dropdown', 'bizbase' ) },
							{ value: 'none', label: __( 'Always show the links', 'bizbase' ) },
						],
						onChange: set( 'mobile' ),
					} ),
					a.mobile === 'offcanvas' && h( bb.Select, {
						label: __( 'Panel', 'bizbase' ),
						value: a.panelStyle,
						options: [
							{ value: 'right', label: __( 'From the right', 'bizbase' ) },
							{ value: 'left', label: __( 'From the left', 'bizbase' ) },
							{ value: 'overlay', label: __( 'Full screen', 'bizbase' ) },
						],
						onChange: set( 'panelStyle' ),
					} ),
					a.mobile !== 'none' && h( bb.NumberInput, { label: __( 'Switch at this width or below (px)', 'bizbase' ), min: 1, value: a.breakpoint, onChange: function ( value ) {
						props.setAttributes( { breakpoint: value || 768 } );
					} } ),
					a.mobile !== 'none' && h( bb.Text, { label: __( 'Text next to the menu icon', 'bizbase' ), value: a.toggleText, onChange: set( 'toggleText' ) } )
				),
				h( 'div', be.useBlockProps(),
					h( wp.components.Disabled, null, h( ServerSideRender, {
						block: 'bizbase/navigation',
						attributes: { menu: a.menu, vertical: a.vertical, mobile: 'none', submenu: a.submenu },
						EmptyResponsePlaceholder: function () {
							return h( 'p', null, __( 'This menu location is empty. Assign a menu under Appearance > Menus.', 'bizbase' ) );
						},
					} ) )
				)
			);
		},
	} );
}( window.wp, window.bizbase ) );
