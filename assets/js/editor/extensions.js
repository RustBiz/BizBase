/**
 * Two panels on every block, including WordPress and plugin blocks:
 * display rules (bbRules) and HTML attributes (bbAttrs).
 */
( function ( wp, bb ) {
	'use strict';

	var h = bb.h;
	var __ = wp.i18n.__;
	var c = wp.components;

	// PHP adds these attributes to blocks it knows. This covers the rest.
	wp.hooks.addFilter( 'blocks.registerBlockType', 'bizbase/attributes', function ( settings ) {
		settings.attributes = Object.assign( {
			bbRules: { type: 'object' },
			bbAttrs: { type: 'array' },
		}, settings.attributes );

		return settings;
	} );

	/**
	 * List of name and value pairs.
	 */
	function AttributeList( props ) {
		var rows = Array.isArray( props.value ) ? props.value : [];

		function set( index, changes ) {
			props.onChange( rows.map( function ( row, i ) {
				return i === index ? Object.assign( {}, row, changes ) : row;
			} ) );
		}

		return h( 'div', { className: 'bizbase-attributes' },
			h( 'p', null, __( 'Added to the outer HTML element. For example: data-section, aria-label, role, title. Script attributes such as onclick, and form addresses, are not printed.', 'bizbase' ) ),
			rows.map( function ( row, index ) {
				return h( 'div', { key: index, className: 'bizbase-rule' },
					h( bb.Text, {
						label: __( 'Name', 'bizbase' ),
						value: row.name,
						onChange: function ( name ) {
							set( index, { name: name.replace( /[\s"'<>=/]/g, '' ) } );
						},
					} ),
					h( bb.DynamicText, {
						label: __( 'Value', 'bizbase' ),
						value: row.value,
						onChange: function ( value ) {
							set( index, { value: value } );
						},
					} ),
					h( c.Button, {
						variant: 'link',
						isDestructive: true,
						onClick: function () {
							var next = rows.filter( function ( item, i ) {
								return i !== index;
							} );
							props.onChange( next.length ? next : undefined );
						},
					}, __( 'Remove attribute', 'bizbase' ) )
				);
			} ),
			h( c.Button, {
				variant: 'secondary',
				onClick: function () {
					props.onChange( rows.concat( [ { name: '', value: '' } ] ) );
				},
			}, __( 'Add attribute', 'bizbase' ) )
		);
	}

	wp.hooks.addFilter( 'editor.BlockEdit', 'bizbase/panels', wp.compose.createHigherOrderComponent( function ( BlockEdit ) {
		return function ( props ) {
			var attributes = props.attributes;

			return h( wp.element.Fragment, null,
				h( BlockEdit, props ),
				props.isSelected && h( wp.blockEditor.InspectorControls, null,
					bb.can( 'rules' ) && h( c.PanelBody, { title: __( 'Display rules', 'bizbase' ) + ( attributes.bbRules ? ' \u2022' : '' ), initialOpen: false },
						h( bb.RulesBuilder, {
							value: attributes.bbRules,
							onChange: function ( value ) {
								props.setAttributes( { bbRules: value } );
							},
						} )
					),
					bb.can( 'attributes' ) && h( c.PanelBody, { title: __( 'HTML attributes', 'bizbase' ) + ( attributes.bbAttrs ? ' \u2022' : '' ), initialOpen: false },
						h( AttributeList, {
							value: attributes.bbAttrs,
							onChange: function ( value ) {
								props.setAttributes( { bbAttrs: value } );
							},
						} )
					)
				)
			);
		};
	}, 'withBizBasePanels' ) );

	// Mark blocks that have rules, so it is clear why one may be missing on the site.
	wp.hooks.addFilter( 'editor.BlockListBlock', 'bizbase/rules-mark', wp.compose.createHigherOrderComponent( function ( BlockListBlock ) {
		return function ( props ) {
			if ( ! props.attributes.bbRules ) {
				return h( BlockListBlock, props );
			}

			return h( BlockListBlock, Object.assign( {}, props, { className: ( props.className || '' ) + ' bb-has-rules' } ) );
		};
	}, 'withBizBaseMark' ) );
}( window.wp, window.bizbase ) );
