/**
 * Editor UI for the Tab block.
 */
( function ( wp, bb ) {
	'use strict';

	var h = bb.h;
	var __ = wp.i18n.__;
	var be = wp.blockEditor;

	bb.registerBlock( 'bizbase/tab-item', {
		icon: 'media-default',
		template: [ [ 'bizbase/text' ] ],
		edit: function ( props ) {
			var inner = be.useInnerBlocksProps( be.useBlockProps( { className: 'bb-tabs__panel' } ), { templateLock: false } );

			return h( wp.element.Fragment, null,
				h( bb.SettingsPanel, { title: __( 'Tab', 'bizbase' ) },
					h( bb.Text, { label: __( 'Title', 'bizbase' ), help: __( 'A link that ends with # and the title, such as #opening-hours, opens this tab.', 'bizbase' ), value: props.attributes.title, onChange: bb.setter( props )( 'title' ) } )
				),
				h( 'div', inner )
			);
		},
		save: function ( props ) {
			return h( wp.element.Fragment, null,
				h( be.RichText.Content, { tagName: 'h3', value: props.attributes.title } ),
				h( be.InnerBlocks.Content )
			);
		},
	} );
}( window.wp, window.bizbase ) );
