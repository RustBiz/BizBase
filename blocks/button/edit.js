/**
 * Editor UI for the Button block.
 */
( function ( wp, bb ) {
	'use strict';

	var h = bb.h;
	var __ = wp.i18n.__;
	var be = wp.blockEditor;

	bb.registerBlock( 'bizbase/button', {
		icon: 'button',
		edit: function ( props ) {
			var a = props.attributes;
			var set = bb.setter( props );
			var icon = a.icon ? h( bb.Icon, { name: a.icon, custom: a.customIcon } ) : null;

			return h( wp.element.Fragment, null,
				h( bb.SettingsPanel, { title: __( 'Button', 'bizbase' ) },
					h( bb.Select, {
						label: __( 'Style', 'bizbase' ),
						value: a.variant,
						options: [
							{ value: 'primary', label: __( 'Solid', 'bizbase' ) },
							{ value: 'outline', label: __( 'Outline', 'bizbase' ) },
							{ value: 'light', label: __( 'Light, for dark backgrounds', 'bizbase' ) },
							{ value: 'plain', label: __( 'Text only', 'bizbase' ) },
						],
						onChange: set( 'variant' ),
					} )
				),
				h( bb.LinkPanel, Object.assign( { open: true }, props ) ),
				h( bb.IconPanel, props ),
				h( 'div', be.useBlockProps( { className: 'bb-button bb-button--' + a.variant } ),
					! a.iconAfter && icon,
					h( be.RichText, {
						tagName: 'span',
						value: a.text,
						onChange: set( 'text' ),
						placeholder: __( 'Button text', 'bizbase' ),
						allowedFormats: [ 'core/bold', 'core/italic', 'bizbase/dynamic-tag' ],
						withoutInteractiveFormatting: true,
					} ),
					a.iconAfter && icon
				)
			);
		},
		save: function ( props ) {
			var url = props.attributes.url;

			return h( be.RichText.Content, {
				tagName: 'a',
				href: url && url.indexOf( '{{' ) === -1 ? url : undefined,
				value: props.attributes.text,
			} );
		},
	} );
}( window.wp, window.bizbase ) );
