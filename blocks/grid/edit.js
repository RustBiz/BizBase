/**
 * Editor UI for the Grid block.
 */
( function ( wp, bb ) {
	'use strict';

	var h = bb.h;
	var __ = wp.i18n.__;
	var be = wp.blockEditor;

	bb.registerBlock( 'bizbase/grid', {
		icon: 'grid-view',
		edit: function ( props ) {
			var a = props.attributes;
			var blockProps = be.useBlockProps( { className: 'bb-grid', style: Object.assign( bb.columnStyle( a ), bb.backgroundStyle( a ) ) } );
			var inner = be.useInnerBlocksProps( blockProps, {
				template: [ [ 'bizbase/container' ], [ 'bizbase/container' ], [ 'bizbase/container' ] ],
			} );

			return h( wp.element.Fragment, null,
				h( bb.SettingsPanel, { title: __( 'Columns', 'bizbase' ) },
					h( bb.ColumnFields, props ),
					h( bb.Select, { label: __( 'HTML tag', 'bizbase' ), value: a.tagName, options: [ 'div', 'section', 'ul', 'ol' ], onChange: bb.setter( props )( 'tagName' ) } )
				),
				h( bb.BackgroundPanel, props ),
				h( 'div', inner )
			);
		},
		save: function () {
			return h( be.InnerBlocks.Content );
		},
	} );
}( window.wp, window.bizbase ) );
