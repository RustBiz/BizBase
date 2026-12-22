/**
 * Editor UI for the Image block.
 */
( function ( wp, bb ) {
	'use strict';

	var h = bb.h;
	var __ = wp.i18n.__;
	var be = wp.blockEditor;

	bb.registerBlock( 'bizbase/image', {
		icon: 'format-image',
		edit: function ( props ) {
			var a = props.attributes;
			var set = bb.setter( props );
			var isDynamic = !! a.src && a.src.indexOf( '{{' ) !== -1;

			function choose( media ) {
				var size = media.sizes && media.sizes[ a.size ];

				props.setAttributes( {
					mediaId: media.id,
					src: size ? size.url : media.url,
					alt: media.alt || '',
				} );
			}

			return h( wp.element.Fragment, null,
				a.src && h( be.BlockControls, { group: 'other' },
					h( be.MediaReplaceFlow, {
						mediaId: a.mediaId,
						mediaURL: a.src,
						allowedTypes: [ 'image' ],
						accept: 'image/*',
						onSelect: choose,
						onSelectURL: function ( url ) {
							props.setAttributes( { src: url, mediaId: undefined } );
						},
						name: __( 'Replace', 'bizbase' ),
					} )
				),
				h( bb.SettingsPanel, { title: __( 'Image', 'bizbase' ) },
					h( bb.DynamicText, {
						label: __( 'Image address', 'bizbase' ),
						help: __( 'For the image of each post, use {{featured_image}}.', 'bizbase' ),
						value: a.src,
						onChange: function ( src ) {
							props.setAttributes( { src: src, mediaId: undefined } );
						},
					} ),
					h( bb.DynamicText, { label: __( 'Alt text', 'bizbase' ), help: __( 'Describe the image for people who cannot see it. Leave empty if it is only decoration.', 'bizbase' ), value: a.alt, onChange: set( 'alt' ) } ),
					h( bb.Select, { label: __( 'Size', 'bizbase' ), value: a.size, options: bb.data.imageSizes, onChange: set( 'size' ) } ),
					h( bb.Toggle, { label: __( 'Load first', 'bizbase' ), help: __( 'Turn on for the main image at the top of a page. Other images load when they are needed.', 'bizbase' ), checked: a.priority, onChange: set( 'priority' ) } )
				),
				h( bb.LinkPanel, props ),
				h( 'figure', be.useBlockProps( { className: 'bb-image' } ),
					a.src && ! isDynamic && h( 'img', { src: a.src, alt: a.alt || '' } ),
					isDynamic && h( 'div', { className: 'bb-image__dynamic' }, a.src ),
					! a.src && h( be.MediaPlaceholder, {
						icon: 'format-image',
						labels: { title: __( 'Image', 'bizbase' ), instructions: __( 'Upload an image, choose one, or enter an address or dynamic tag.', 'bizbase' ) },
						allowedTypes: [ 'image' ],
						accept: 'image/*',
						onSelect: choose,
						onSelectURL: function ( url ) {
							props.setAttributes( { src: url, mediaId: undefined } );
						},
					} ),
					( a.caption || props.isSelected ) && a.src && h( be.RichText, {
						tagName: 'figcaption',
						value: a.caption,
						onChange: set( 'caption' ),
						placeholder: __( 'Caption (optional)', 'bizbase' ),
					} )
				)
			);
		},
		save: function ( props ) {
			var a = props.attributes;

			return a.src && a.src.indexOf( '{{' ) === -1 ? h( 'figure', null, h( 'img', { src: a.src, alt: a.alt || '' } ) ) : null;
		},
	} );
}( window.wp, window.bizbase ) );
