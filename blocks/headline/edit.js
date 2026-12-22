/**
 * Editor UI for the Headline block.
 */
( function ( wp, bb ) {
	'use strict';

	var h = bb.h;
	var __ = wp.i18n.__;
	var be = wp.blockEditor;

	bb.registerBlock( 'bizbase/headline', {
		icon: 'heading',
		edit: function ( props ) {
			var a = props.attributes;
			var set = bb.setter( props );
			var tags = [ 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'p', 'div' ];
			var icon = a.icon ? h( bb.Icon, { name: a.icon, custom: a.customIcon } ) : null;
			var blockProps = be.useBlockProps( { className: 'bb-headline' + ( icon ? ' has-icon' : '' ) } );
			var text = {
				// Lets WordPress split the block on Enter.
				identifier: 'content',
				value: a.content,
				onChange: set( 'content' ),
				placeholder: __( 'Headline', 'bizbase' ),
			};

			return h( wp.element.Fragment, null,
				h( be.BlockControls, { group: 'block' },
					h( wp.components.ToolbarDropdownMenu, {
						icon: 'heading',
						label: __( 'Level', 'bizbase' ),
						text: a.tagName.toUpperCase(),
						controls: tags.map( function ( tag ) {
							return {
								title: tag.toUpperCase(),
								isActive: tag === a.tagName,
								onClick: function () {
									props.setAttributes( { tagName: tag } );
								},
							};
						} ),
					} )
				),
				h( bb.SettingsPanel, { title: __( 'Headline', 'bizbase' ) },
					h( bb.Select, { label: __( 'HTML tag', 'bizbase' ), value: a.tagName, options: tags, onChange: set( 'tagName' ) } )
				),
				h( bb.IconPanel, props ),
				h( bb.LinkPanel, props ),
				// Without an icon the text is the block itself. With one it needs a wrapper.
				icon ? h( a.tagName, blockProps,
					! a.iconAfter && icon,
					h( be.RichText, Object.assign( { tagName: 'span' }, text ) ),
					a.iconAfter && icon
				) : h( be.RichText, Object.assign( { tagName: a.tagName }, blockProps, text ) )
			);
		},
		merge: function ( attributes, next ) {
			return { content: ( attributes.content || '' ) + ( next.content || '' ) };
		},
		save: function ( props ) {
			return h( be.RichText.Content, { tagName: props.attributes.tagName, value: props.attributes.content } );
		},
	} );
}( window.wp, window.bizbase ) );
