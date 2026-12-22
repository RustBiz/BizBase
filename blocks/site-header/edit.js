/**
 * Editor UI for the Site Header block.
 */
( function ( wp, bb ) {
	'use strict';

	var h = bb.h;
	var __ = wp.i18n.__;
	var be = wp.blockEditor;

	bb.registerBlock( 'bizbase/site-header', {
		icon: 'table-row-before',
		edit: function ( props ) {
			var a = props.attributes;
			var set = bb.setter( props );
			var blockProps = be.useBlockProps( {
				className: 'bb-site-header' + ( a.contained ? ' bb-contained' : '' ),
				style: bb.backgroundStyle( a ),
			} );
			var inner = be.useInnerBlocksProps( blockProps, {
				template: [
					[ 'bizbase/headline', { tagName: 'p', content: '{{site_title}}', url: '{{site_url}}', styles: { base: { fontSize: '24', fontWeight: '700', marginBottom: '0' } } } ],
					[ 'bizbase/container', { styles: { base: { display: 'flex', alignItems: 'center', columnGap: '20' } } }, [
						[ 'bizbase/navigation' ],
						[ 'bizbase/phone', { compact: true } ],
						[ 'bizbase/button', { text: __( 'Contact us', 'bizbase' ), url: '/contact/', styles: { mobile: { display: 'none' } } } ],
					] ],
				],
			} );

			return h( wp.element.Fragment, null,
				h( bb.SettingsPanel, { title: __( 'Header', 'bizbase' ) },
					h( bb.Toggle, { label: __( 'Keep content at the site width', 'bizbase' ), checked: a.contained, onChange: set( 'contained' ) } ),
					h( bb.Toggle, { label: __( 'Lay over the content below', 'bizbase' ), help: __( 'For a see-through header on top of a large image.', 'bizbase' ), checked: a.overlay, onChange: set( 'overlay' ) } ),
					h( bb.Select, {
						label: __( 'Stick to the top', 'bizbase' ),
						value: a.sticky,
						options: [
							{ value: 'off', label: __( 'Off', 'bizbase' ) },
							{ value: 'all', label: __( 'All screens', 'bizbase' ) },
							{ value: 'desktop', label: __( 'Desktop only', 'bizbase' ) },
							{ value: 'mobile', label: __( 'Mobile only', 'bizbase' ) },
						],
						onChange: set( 'sticky' ),
					} ),
					a.sticky !== 'off' && h( bb.Toggle, { label: __( 'Shrink while scrolling', 'bizbase' ), checked: a.shrink, onChange: set( 'shrink' ) } ),
					a.sticky !== 'off' && h( bb.Toggle, { label: __( 'Hide when scrolling down', 'bizbase' ), checked: a.hideOnScroll, onChange: set( 'hideOnScroll' ) } )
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
