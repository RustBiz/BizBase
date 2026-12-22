/**
 * Editor UI for the Text block.
 */
( function ( wp, bb ) {
	'use strict';

	var h = bb.h;
	var __ = wp.i18n.__;
	var be = wp.blockEditor;

	// Keep in step with render.php.
	var TAGS = [ 'p', 'div', 'span', 'li', 'address' ];

	bb.registerBlock( 'bizbase/text', {
		icon: 'text',
		edit: function ( props ) {
			var a = props.attributes;
			var set = bb.setter( props );

			return h( wp.element.Fragment, null,
				h( bb.SettingsPanel, { title: __( 'Text', 'bizbase' ) },
					h( bb.Select, { label: __( 'HTML tag', 'bizbase' ), value: a.tagName, options: [ 'p', 'div', 'span', 'li', 'address' ], onChange: set( 'tagName' ) } )
				),
				h( be.RichText, Object.assign( {}, be.useBlockProps( { className: 'bb-text' } ), {
					tagName: bb.safeTag( a.tagName, TAGS ),
					// Lets WordPress split the block on Enter.
					identifier: 'content',
					value: a.content,
					onChange: set( 'content' ),
					placeholder: __( 'Write something', 'bizbase' ),
				} ) )
			);
		},
		merge: function ( attributes, next ) {
			return { content: ( attributes.content || '' ) + ( next.content || '' ) };
		},
		save: function ( props ) {
			return h( be.RichText.Content, { tagName: bb.safeTag( props.attributes.tagName, TAGS ), value: props.attributes.content } );
		},
	} );
}( window.wp, window.bizbase ) );
