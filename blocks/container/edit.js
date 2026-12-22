/**
 * Editor UI for the Container block.
 */
( function ( wp, bb ) {
	'use strict';

	var h = bb.h;
	var __ = wp.i18n.__;
	var be = wp.blockEditor;

	bb.registerBlock( 'bizbase/container', {
		icon: 'align-wide',
		edit: function ( props ) {
			var a = props.attributes;
			var set = bb.setter( props );
			var hasInner = wp.data.useSelect( function ( select ) {
				return select( 'core/block-editor' ).getBlockCount( props.clientId ) > 0;
			}, [ props.clientId ] );
			var blockProps = be.useBlockProps( {
				className: 'bb-container' + ( a.contained ? ' bb-contained' : '' ),
				style: bb.backgroundStyle( a ),
			} );
			var inner = be.useInnerBlocksProps( blockProps, {
				renderAppender: hasInner ? undefined : be.InnerBlocks.ButtonBlockAppender,
			} );

			return h( wp.element.Fragment, null,
				h( bb.SettingsPanel, { title: __( 'Container', 'bizbase' ) },
					h( bb.Toggle, {
						label: __( 'Keep content at the site width', 'bizbase' ),
						help: __( 'For full-width sections: the background fills the screen and the content lines up with the page.', 'bizbase' ),
						checked: a.contained,
						onChange: set( 'contained' ),
					} ),
					h( bb.Select, { label: __( 'HTML tag', 'bizbase' ), value: a.tagName, options: [ 'div', 'section', 'header', 'footer', 'main', 'article', 'aside', 'figure', 'ul', 'ol', 'li' ], onChange: set( 'tagName' ) } )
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
