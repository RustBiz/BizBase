/**
 * Editor UI for the Tabs block.
 */
( function ( wp, bb ) {
	'use strict';

	var h = bb.h;
	var __ = wp.i18n.__;
	var be = wp.blockEditor;

	bb.registerBlock( 'bizbase/tabs', {
		icon: 'index-card',
		edit: function ( props ) {
			var a = props.attributes;
			var set = bb.setter( props );
			var actions = wp.data.useDispatch( 'core/block-editor' );
			var state = wp.data.useSelect( function ( select ) {
				var editor = select( 'core/block-editor' );
				var tabs = editor.getBlocks( props.clientId );
				var selected = editor.getSelectedBlockClientId();

				return {
					tabs: tabs,
					// The tab that is selected or holds the selected block.
					selected: ( tabs.find( function ( tab ) {
						return tab.clientId === selected || editor.getBlockParents( selected ).indexOf( tab.clientId ) !== -1;
					} ) || {} ).clientId,
				};
			}, [ props.clientId ] );
			var last = wp.element.useState( null );
			var known = state.tabs.some( function ( tab ) {
				return tab.clientId === last[ 0 ];
			} );
			var active = state.selected || ( known ? last[ 0 ] : ( state.tabs[ 0 ] || {} ).clientId );

			wp.element.useEffect( function () {
				if ( state.selected ) {
					last[ 1 ]( state.selected );
				}
			}, [ state.selected ] );

			var inner = be.useInnerBlocksProps( { className: 'bb-tabs__panels' }, {
				template: [ [ 'bizbase/tab-item', { title: __( 'Tab 1', 'bizbase' ) } ], [ 'bizbase/tab-item', { title: __( 'Tab 2', 'bizbase' ) } ] ],
				renderAppender: false,
			} );

			return h( wp.element.Fragment, null,
				h( bb.SettingsPanel, { title: __( 'Tabs', 'bizbase' ) },
					h( bb.Toggle, { label: __( 'Tabs on the side', 'bizbase' ), checked: a.vertical, onChange: set( 'vertical' ) } ),
					h( bb.Text, { label: __( 'Name for screen readers', 'bizbase' ), value: a.label, onChange: set( 'label' ) } )
				),
				h( 'div', be.useBlockProps( { className: 'bb-tabs' + ( a.vertical ? ' bb-tabs--vertical' : '' ) } ),
					// Show only the active panel.
					h( 'style', null, state.tabs.filter( function ( tab ) {
						return tab.clientId !== active;
					} ).map( function ( tab ) {
						return '#block-' + tab.clientId + '{display:none}';
					} ).join( '' ) ),
					h( 'div', { className: 'bb-tabs__list' },
						state.tabs.map( function ( tab ) {
							return h( 'div', {
								key: tab.clientId,
								className: 'bb-tabs__tab',
								'aria-selected': tab.clientId === active,
								onClick: function () {
									last[ 1 ]( tab.clientId );
									actions.selectBlock( tab.clientId );
								},
							}, h( be.RichText, {
								tagName: 'span',
								value: tab.attributes.title,
								allowedFormats: [ 'core/bold', 'core/italic', 'bizbase/dynamic-tag' ],
								placeholder: __( 'Tab', 'bizbase' ),
								onChange: function ( title ) {
									actions.updateBlockAttributes( tab.clientId, { title: title } );
								},
							} ) );
						} ),
						h( wp.components.Button, {
							icon: 'plus',
							label: __( 'Add tab', 'bizbase' ),
							onClick: function () {
								var tab = wp.blocks.createBlock( 'bizbase/tab-item', { title: __( 'New tab', 'bizbase' ) } );
								actions.insertBlock( tab, state.tabs.length, props.clientId );
							},
						} )
					),
					h( 'div', inner )
				)
			);
		},
		save: function () {
			return h( be.InnerBlocks.Content );
		},
	} );
}( window.wp, window.bizbase ) );
