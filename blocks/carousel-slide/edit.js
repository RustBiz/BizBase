/**
 * Editor UI for the Slide block.
 */
( function ( wp, bb ) {
	'use strict';

	var h = bb.h;
	var be = wp.blockEditor;

	bb.registerBlock( 'bizbase/carousel-slide', {
		icon: 'format-image',
		edit: function ( props ) {
			var blockProps = be.useBlockProps( { className: 'bb-carousel__slide', style: bb.backgroundStyle( props.attributes ) } );
			var inner = be.useInnerBlocksProps( blockProps, { template: [ [ 'bizbase/text' ] ], templateLock: false } );

			return h( wp.element.Fragment, null,
				h( bb.BackgroundPanel, props ),
				h( 'div', inner )
			);
		},
		save: function () {
			return h( be.InnerBlocks.Content );
		},
	} );
}( window.wp, window.bizbase ) );
