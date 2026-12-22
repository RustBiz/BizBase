/**
 * Editor UI for the Phone block.
 *
 * The number typed in the block is the site number, so it changes everywhere.
 * "Use a different number here" keeps a number on this block only.
 */
( function ( wp, bb ) {
	'use strict';

	var h = bb.h;
	var __ = wp.i18n.__;
	var be = wp.blockEditor;

	bb.registerBlock( 'bizbase/phone', {
		icon: 'phone',
		edit: function ( props ) {
			var a = props.attributes;
			var set = bb.setter( props );
			var own = wp.element.useState( !! a.number );
			var site = wp.coreData.useEntityProp( 'root', 'site', 'bizbase_phone' );
			var canEditSite = wp.data.useSelect( function ( select ) {
				return !! select( 'core' ).canUser( 'update', { kind: 'root', name: 'site' } );
			}, [] );

			// People who cannot change site settings still see the current number.
			var siteNumber = canEditSite && site[ 0 ] !== undefined ? site[ 0 ] : bb.data.phone;
			var isOwn = own[ 0 ];
			var value = isOwn ? a.number : siteNumber;
			var locked = ! isOwn && ! canEditSite;

			function change( number ) {
				if ( isOwn ) {
					set( 'number' )( number );
				} else if ( canEditSite ) {
					site[ 1 ]( number );
				}
			}

			return h( wp.element.Fragment, null,
				h( bb.SettingsPanel, { title: __( 'Phone', 'bizbase' ) },
					h( bb.Text, {
						type: 'tel',
						label: isOwn ? __( 'Phone number for this block', 'bizbase' ) : __( 'Site phone number', 'bizbase' ),
						help: locked ? __( 'Only an administrator can change the site number.', 'bizbase' ) : ( isOwn ? __( 'Only this block shows this number.', 'bizbase' ) : __( 'Changes the number everywhere on the site when you save.', 'bizbase' ) ),
						disabled: locked,
						value: value,
						onChange: change,
					} ),
					h( bb.Toggle, {
						label: __( 'Use a different number here', 'bizbase' ),
						checked: isOwn,
						onChange: function ( on ) {
							own[ 1 ]( on );
							if ( ! on ) {
								set( 'number' )( '' );
							}
						},
					} ),
					h( bb.Text, { label: __( 'Small text above the number', 'bizbase' ), placeholder: __( 'Call us', 'bizbase' ), value: a.label, onChange: set( 'label' ) } ),
					h( bb.Toggle, { label: __( 'Phone icon', 'bizbase' ), checked: a.icon, onChange: set( 'icon' ) } ),
					h( bb.Toggle, { label: __( 'Only the icon on phones', 'bizbase' ), help: __( 'Saves space in a header. A tap still starts the call.', 'bizbase' ), checked: a.compact, onChange: set( 'compact' ) } )
				),
				h( 'div', be.useBlockProps( { className: 'bb-phone' } ),
					a.icon && h( bb.Icon, { name: 'phone' } ),
					h( 'span', { className: 'bb-phone__text' },
						a.label && h( 'span', { className: 'bb-phone__label' }, a.label ),
						locked ? h( 'span', { className: 'bb-phone__number' }, value || __( 'No site number yet', 'bizbase' ) ) : h( be.PlainText, {
							className: 'bb-phone__number bb-phone__input',
							__experimentalVersion: 2,
							value: value || '',
							placeholder: __( 'Phone number', 'bizbase' ),
							'aria-label': __( 'Phone number', 'bizbase' ),
							onChange: change,
						} )
					)
				)
			);
		},
	} );
}( window.wp, window.bizbase ) );
