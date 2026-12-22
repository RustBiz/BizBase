/**
 * Editor UI for the Accordion block.
 */
( function ( wp, bb ) {
	'use strict';

	var h = bb.h;
	var __ = wp.i18n.__;
	var be = wp.blockEditor;

	bb.registerBlock( 'bizbase/accordion', {
		icon: 'list-view',
		edit: function ( props ) {
			var a = props.attributes;
			var set = bb.setter( props );
			var inner = be.useInnerBlocksProps( be.useBlockProps( { className: 'bb-accordion bb-accordion--' + a.icon } ), {
				template: [ [ 'bizbase/accordion-item' ], [ 'bizbase/accordion-item' ] ],
			} );

			return h( wp.element.Fragment, null,
				h( bb.SettingsPanel, { title: __( 'Accordion', 'bizbase' ) },
					h( bb.Toggle, { label: __( 'Only one open at a time', 'bizbase' ), checked: a.exclusive, onChange: set( 'exclusive' ) } ),
					h( bb.Select, {
						label: __( 'Marker', 'bizbase' ),
						value: a.icon,
						options: [
							{ value: 'chevron', label: __( 'Arrow', 'bizbase' ) },
							{ value: 'plus', label: __( 'Plus and minus', 'bizbase' ) },
							{ value: 'none', label: __( 'None', 'bizbase' ) },
						],
						onChange: set( 'icon' ),
					} )
				),
				h( 'div', inner )
			);
		},
		save: function () {
			return h( be.InnerBlocks.Content );
		},
	} );
}( window.wp, window.bizbase ) );
