/**
 * Editor UI for the Shape block.
 */
( function ( wp, bb ) {
	'use strict';

	var h = bb.h;
	var __ = wp.i18n.__;
	var be = wp.blockEditor;

	bb.registerBlock( 'bizbase/shape', {
		icon: 'star-filled',
		edit: function ( props ) {
			var a = props.attributes;
			var set = bb.setter( props );
			var group = bb.data.shapes[ a.shape ] ? bb.data.shapes[ a.shape ].group : 'shape';
			var classes = [ 'bb-shape', 'bb-shape--' + group ];

			if ( a.placement !== 'inline' ) {
				classes.push( 'bb-shape--' + a.placement );
			}
			if ( a.flipX ) {
				classes.push( 'is-flipped-x' );
			}
			if ( a.flipY ) {
				classes.push( 'is-flipped-y' );
			}

			return h( wp.element.Fragment, null,
				h( bb.SettingsPanel, { title: __( 'Shape', 'bizbase' ) },
					h( bb.ShapePicker, {
						groups: [ 'divider', 'shape', 'icon' ],
						required: true,
						value: a.shape,
						custom: a.customShape,
						onChange: function ( next ) {
							props.setAttributes( { shape: next.name || 'wave', customShape: next.custom } );
						},
					} ),
					h( bb.Select, {
						label: __( 'Placement', 'bizbase' ),
						help: __( 'Top and bottom attach a divider to the edge of the container around it.', 'bizbase' ),
						value: a.placement,
						options: [
							{ value: 'inline', label: __( 'In the content', 'bizbase' ) },
							{ value: 'top', label: __( 'Top edge', 'bizbase' ) },
							{ value: 'bottom', label: __( 'Bottom edge', 'bizbase' ) },
						],
						onChange: set( 'placement' ),
					} ),
					h( bb.Toggle, { label: __( 'Flip left to right', 'bizbase' ), checked: a.flipX, onChange: set( 'flipX' ) } ),
					h( bb.Toggle, { label: __( 'Flip upside down', 'bizbase' ), checked: a.flipY, onChange: set( 'flipY' ) } )
				),
				h( 'div', Object.assign( {}, be.useBlockProps( { className: classes.join( ' ' ) } ), { dangerouslySetInnerHTML: { __html: bb.svgMarkup( a.shape, a.customShape ) } } ) )
			);
		},
	} );
}( window.wp, window.bizbase ) );
