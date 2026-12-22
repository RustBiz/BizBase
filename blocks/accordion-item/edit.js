/**
 * Editor UI for the Accordion item block.
 */
( function ( wp, bb ) {
	'use strict';

	var h = bb.h;
	var __ = wp.i18n.__;
	var be = wp.blockEditor;

	bb.registerBlock( 'bizbase/accordion-item', {
		icon: 'minus',
		template: [ [ 'bizbase/text' ] ],
		edit: function ( props ) {
			var a = props.attributes;
			var set = bb.setter( props );
			var inner = be.useInnerBlocksProps( { className: 'bb-accordion__content' }, { templateLock: false } );

			// Always open in the editor, so the content can be edited.
			return h( wp.element.Fragment, null,
				h( bb.SettingsPanel, { title: __( 'Item', 'bizbase' ) },
					h( bb.Toggle, { label: __( 'Open when the page loads', 'bizbase' ), checked: a.open, onChange: set( 'open' ) } ),
					h( bb.Select, { label: __( 'HTML tag of the title', 'bizbase' ), value: a.titleTag, options: [ 'span', 'h2', 'h3', 'h4', 'h5', 'h6' ], onChange: set( 'titleTag' ) } )
				),
				h( 'div', be.useBlockProps( { className: 'bb-accordion__item is-open' } ),
					h( 'div', { className: 'bb-accordion__title' },
						h( be.RichText, { tagName: bb.safeTag( a.titleTag, [ 'span', 'h2', 'h3', 'h4', 'h5', 'h6' ] ), value: a.title, onChange: set( 'title' ), placeholder: __( 'Title', 'bizbase' ), allowedFormats: [ 'core/bold', 'core/italic', 'bizbase/dynamic-tag' ] } )
					),
					h( 'div', inner )
				)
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
