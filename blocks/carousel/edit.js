/**
 * Editor UI for the Carousel block.
 */
( function ( wp, bb ) {
	'use strict';

	var h = bb.h;
	var __ = wp.i18n.__;
	var be = wp.blockEditor;

	var c = wp.components;

	bb.registerBlock( 'bizbase/carousel', {
		icon: 'images-alt2',
		edit: function ( props ) {
			var a = props.attributes;
			var set = bb.setter( props );
			var inner = be.useInnerBlocksProps( { className: 'bb-carousel__track' }, {
				template: [ [ 'bizbase/carousel-slide' ], [ 'bizbase/carousel-slide' ] ],
				orientation: 'horizontal',
			} );

			function range( label, name, max ) {
				return h( c.RangeControl, Object.assign( {}, bb.modern, { label: label, min: 1, max: max, value: a[ name ], onChange: set( name ) } ) );
			}

			return h( wp.element.Fragment, null,
				h( bb.SettingsPanel, { title: __( 'Carousel', 'bizbase' ) },
					range( __( 'Slides in view', 'bizbase' ), 'slides', 8 ),
					range( __( 'Slides in view on tablets', 'bizbase' ), 'slidesTablet', 6 ),
					range( __( 'Slides in view on phones', 'bizbase' ), 'slidesMobile', 4 ),
					h( bb.NumberInput, { label: __( 'Gap (px)', 'bizbase' ), min: 0, value: a.gap, onChange: set( 'gap' ) } ),
					h( bb.Toggle, { label: __( 'Arrows', 'bizbase' ), checked: a.arrows, onChange: set( 'arrows' ) } ),
					h( bb.Toggle, { label: __( 'Dots', 'bizbase' ), checked: a.dots, onChange: set( 'dots' ) } ),
					h( bb.Toggle, { label: __( 'Return to the start after the last slide', 'bizbase' ), checked: a.loop, onChange: set( 'loop' ) } ),
					h( bb.NumberInput, { label: __( 'Move by itself every (seconds)', 'bizbase' ), help: __( '0 turns this off. Visitors who ask their device for less motion never get it.', 'bizbase' ), min: 0, value: a.autoplay, onChange: function ( value ) {
						props.setAttributes( { autoplay: value || 0 } );
					} } ),
					h( bb.Text, { label: __( 'Name for screen readers', 'bizbase' ), placeholder: __( 'Client quotes', 'bizbase' ), value: a.label, onChange: set( 'label' ) } )
				),
				h( 'div', be.useBlockProps( {
					className: 'bb-carousel',
					style: { '--bb-slides': a.slides, '--bb-slides-tablet': a.slidesTablet, '--bb-slides-mobile': a.slidesMobile, '--bb-gap': a.gap + 'px' },
				} ), h( 'div', inner ) )
			);
		},
		save: function () {
			return h( be.InnerBlocks.Content );
		},
	} );
}( window.wp, window.bizbase ) );
