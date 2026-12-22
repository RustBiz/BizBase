/**
 * Dynamic tag picker: a toolbar button for all rich text, and DynamicText, a text
 * field with a tag button.
 */
( function ( wp, bb ) {
	'use strict';

	var h = bb.h;
	var __ = wp.i18n.__;
	var c = wp.components;
	var useState = wp.element.useState;

	/**
	 * Build "{{tag option:value|option:value}}".
	 */
	function buildTag( name, options ) {
		var parts = Object.keys( options ).filter( function ( key ) {
			return options[ key ];
		} ).map( function ( key ) {
			// These characters would end the option early.
			return key + ':' + String( options[ key ] ).replace( /[{}|]/g, '' );
		} );

		return '{{' + name + ( parts.length ? ' ' + parts.join( '|' ) : '' ) + '}}';
	}

	/**
	 * Form for choosing a tag and its options.
	 *
	 * @param {Object} props onInsert( text ).
	 */
	function TagForm( props ) {
		var name = useState( 'post_title' );
		var options = useState( {} );
		var tag = bb.data.tags.find( function ( item ) {
			return item.name === name[ 0 ];
		} );
		var text = buildTag( name[ 0 ], options[ 0 ] );

		function field( key, label ) {
			var common = {
				key: key,
				value: options[ 0 ][ key ],
				onChange: function ( value ) {
					var next = Object.assign( {}, options[ 0 ] );
					next[ key ] = value;
					options[ 1 ]( next );
				},
			};

			return Array.isArray( label ) ? h( bb.Select, Object.assign( common, { label: key, options: label, empty: __( 'Default', 'bizbase' ) } ) ) : h( bb.Text, Object.assign( common, { label: label } ) );
		}

		return h( 'div', { className: 'bizbase-tag-form' },
			h( bb.Select, {
				label: __( 'What to show', 'bizbase' ),
				value: name[ 0 ],
				onChange: function ( value ) {
					name[ 1 ]( value );
					options[ 1 ]( {} );
				},
			}, Object.keys( bb.data.tagGroups ).map( function ( group ) {
				var items = bb.data.tags.filter( function ( item ) {
					return item.group === group;
				} );

				return items.length > 0 && h( 'optgroup', { key: group, label: bb.data.tagGroups[ group ] }, items.map( function ( item ) {
					return h( 'option', { key: item.name, value: item.name }, item.label );
				} ) );
			} ) ),
			Object.keys( tag.options ).map( function ( key ) {
				return field( key, tag.options[ key ] );
			} ),
			field( 'fallback', __( 'Text to use when empty', 'bizbase' ) ),
			field( 'link', __( 'Link to: post, term, author, home, or a field name', 'bizbase' ) ),
			h( 'p', null, h( 'code', null, text ) ),
			h( c.Button, {
				variant: 'primary',
				onClick: function () {
					props.onInsert( text );
				},
			}, __( 'Insert tag', 'bizbase' ) )
		);
	}

	/**
	 * Text field that takes dynamic tags. Same props as bb.Text.
	 */
	function DynamicText( props ) {
		var fieldProps = Object.assign( {}, props );

		return h( 'div', { className: 'bizbase-dynamic-text' },
			h( bb.Text, fieldProps ),
			bb.can( 'tags' ) && h( c.Dropdown, {
				popoverProps: { placement: 'left-start' },
				renderToggle: function ( toggle ) {
					return h( c.Button, { size: 'small', variant: 'link', onClick: toggle.onToggle, 'aria-expanded': toggle.isOpen }, __( 'Dynamic tag', 'bizbase' ) );
				},
				renderContent: function ( toggle ) {
					return h( TagForm, {
						onInsert: function ( text ) {
							props.onChange( ( props.value || '' ) + text );
							toggle.onClose();
						},
					} );
				},
			} )
		);
	}

	bb.DynamicText = DynamicText;

	if ( bb.can( 'tags' ) ) {
		wp.richText.registerFormatType( 'bizbase/dynamic-tag', {
			title: __( 'Dynamic tag', 'bizbase' ),
			// The format is never applied. It only gives us a toolbar button.
			tagName: 'bizbase-tag',
			className: null,
			edit: function ( props ) {
				var open = useState( false );

				function close() {
					open[ 1 ]( false );
				}

				return h( wp.element.Fragment, null,
					h( wp.blockEditor.RichTextToolbarButton, {
						icon: 'database',
						title: __( 'Dynamic tag', 'bizbase' ),
						onClick: function () {
							open[ 1 ]( true );
						},
					} ),
					open[ 0 ] && h( c.Modal, { title: __( 'Insert a dynamic tag', 'bizbase' ), onRequestClose: close, size: 'small' },
						h( TagForm, {
							onInsert: function ( text ) {
								props.onChange( wp.richText.insert( props.value, text ) );
								close();
								props.onFocus();
							},
						} )
					)
				);
			},
		} );
	}
}( window.wp, window.bizbase ) );
