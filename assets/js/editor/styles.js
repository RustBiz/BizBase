/**
 * Style controls and the CSS preview in the editor, and bizbase.registerBlock().
 *
 * cleanValue() and css() repeat BizBase\Styles in /inc/core/class-styles.php, which
 * prints the front-end CSS. Change both together.
 */
( function ( wp, bb ) {
	'use strict';

	var h = bb.h;
	var __ = wp.i18n.__;
	var c = wp.components;
	var be = wp.blockEditor;
	var useState = wp.element.useState;
	var schema = bb.data.styles;

	/* ---------- CSS ---------- */

	/**
	 * Is every bracket and quote closed, in the right order?
	 */
	function isBalanced( value ) {
		var open = [];
		var quote = '';

		return value.split( '' ).every( function ( character ) {
			if ( quote ) {
				quote = character === quote ? '' : quote;
			} else if ( character === '"' || character === '\'' ) {
				quote = character;
			} else if ( character === '(' || character === '[' ) {
				open.push( character === '(' ? ')' : ']' );
			} else if ( character === ')' || character === ']' ) {
				return open.pop() === character;
			}
			return true;
		} ) && ! open.length && ! quote;
	}

	function cleanValue( value, field ) {
		value = value === undefined || value === null ? '' : String( value ).trim();

		if ( ! value || value.length > 400 || /[;{}<>\\@\u0000-\u001F\u007F]|\/\*|javascript:|(?:expression|url|src|image|image-set|cross-fade)\s*\(/i.test( value ) ) {
			return '';
		}

		if ( ! isBalanced( value ) ) {
			return '';
		}

		if ( field.format === 'columns' && /^\d+$/.test( value ) ) {
			return 'repeat(' + Math.max( 1, Number( value ) ) + ', minmax(0, 1fr))';
		}

		if ( field.format === 'span' && /^\d+$/.test( value ) ) {
			return 'span ' + Math.max( 1, Number( value ) );
		}

		if ( field.px && Number( value ) !== 0 && ! isNaN( Number( value ) ) ) {
			return value + 'px';
		}

		return value;
	}

	/**
	 * CSS for one style object.
	 *
	 * @param {string} selector CSS selector.
	 * @param {Object} styles   { base, hover, tablet, mobile }.
	 * @return {string} CSS.
	 */
	function css( selector, styles ) {
		var states = [ [ 'base', '', '' ], [ 'hover', ':hover', '' ], [ 'tablet', '', bb.data.media.tablet ], [ 'mobile', '', bb.data.media.mobile ] ];

		return states.map( function ( state ) {
			var values = styles[ state[ 0 ] ] || {};
			var rules = {};

			Object.keys( schema ).forEach( function ( group ) {
				var fields = schema[ group ].fields;

				Object.keys( fields ).forEach( function ( key ) {
					var value = cleanValue( values[ key ], fields[ key ] );
					var child = fields[ key ].child || '';

					if ( value ) {
						rules[ child ] = ( rules[ child ] || '' ) + fields[ key ].css + ':' + value + ';';
					}
				} );
			} );

			var result = Object.keys( rules ).map( function ( child ) {
				return selector + state[ 1 ] + child + '{' + rules[ child ] + '}';
			} ).join( '' );

			return state[ 2 ] && result ? '@media ' + state[ 2 ] + '{' + result + '}' : result;
		} ).join( '' );
	}

	/**
	 * <style> with the CSS of one block in the editor.
	 */
	function StyleTag( props ) {
		var targets = bb.data.styleTargets[ props.name ] || {};
		var result = Object.keys( targets ).map( function ( attribute ) {
			var styles = props.attributes[ attribute ];
			return styles ? css( '#block-' + props.clientId + targets[ attribute ].selector, styles ) : '';
		} ).join( '' );

		return result ? h( 'style', null, result ) : null;
	}

	/* ---------- Controls ---------- */

	function ColorField( props ) {
		var colors = wp.data.useSelect( function ( select ) {
			return select( 'core/block-editor' ).getSettings().colors || [];
		}, [] );

		return h( c.Dropdown, {
			className: 'bizbase-color',
			popoverProps: { placement: 'left-start' },
			renderToggle: function ( toggle ) {
				return h( c.Button, { onClick: toggle.onToggle, 'aria-expanded': toggle.isOpen, className: 'bizbase-color__button' },
					h( c.ColorIndicator, { colorValue: props.value } ),
					props.label
				);
			},
			renderContent: function () {
				return h( 'div', { style: { width: 240, padding: 8 } },
					h( c.ColorPalette, { colors: colors, value: props.value, onChange: props.onChange, enableAlpha: true } ),
					h( bb.Text, { label: __( 'Or any CSS color', 'bizbase' ), value: props.value, onChange: props.onChange } )
				);
			},
		} );
	}

	function StyleField( props ) {
		var field = props.field;
		var common = { label: field.label, value: props.value, onChange: props.onChange };

		if ( field.type === 'select' ) {
			return h( bb.Select, Object.assign( common, { options: field.options, empty: __( 'Default', 'bizbase' ) } ) );
		}

		if ( field.type === 'color' ) {
			return h( ColorField, common );
		}

		if ( field.type === 'area' ) {
			return h( bb.TextArea, Object.assign( common, { rows: 2 } ) );
		}

		return h( bb.Text, common );
	}

	/**
	 * All style panels of a block, in the Styles tab of the sidebar.
	 */
	function StylePanels( props ) {
		var targets = bb.data.styleTargets[ props.name ] || {};
		var names = Object.keys( targets );
		var target = useState( 'styles' );
		var state = useState( 'base' );
		var attribute = target[ 0 ];
		var styles = props.attributes[ attribute ] || {};
		var values = styles[ state[ 0 ] ] || {};
		var groups = Object.keys( schema ).filter( bb.can );

		function set( key, value ) {
			var nextValues = Object.assign( {}, values );
			var next = Object.assign( {}, styles );
			var change = {};

			if ( value === undefined || value === '' ) {
				delete nextValues[ key ];
			} else {
				nextValues[ key ] = value;
			}

			if ( Object.keys( nextValues ).length ) {
				next[ state[ 0 ] ] = nextValues;
			} else {
				delete next[ state[ 0 ] ];
			}

			change[ attribute ] = Object.keys( next ).length ? next : undefined;
			props.setAttributes( change );
		}

		if ( ! groups.length ) {
			return null;
		}

		var states = { base: __( 'All', 'bizbase' ), hover: __( 'Hover', 'bizbase' ), tablet: __( 'Tablet', 'bizbase' ), mobile: __( 'Mobile', 'bizbase' ) };

		return h( be.InspectorControls, { group: 'styles' },
			h( 'div', { className: 'bizbase-style-head' },
				names.length > 1 && h( bb.Select, {
					label: __( 'Part to style', 'bizbase' ),
					value: attribute,
					options: names.map( function ( name ) {
						return { value: name, label: targets[ name ].label || __( 'Whole block', 'bizbase' ) };
					} ),
					onChange: target[ 1 ],
				} ),
				h( 'div', { className: 'bizbase-states', role: 'group', 'aria-label': __( 'Apply styles to', 'bizbase' ) },
					Object.keys( states ).map( function ( key ) {
						return h( c.Button, {
							key: key,
							size: 'small',
							isPressed: state[ 0 ] === key,
							className: styles[ key ] ? 'has-values' : '',
							onClick: function () {
								state[ 1 ]( key );
							},
						}, states[ key ] );
					} )
				)
			),
			groups.map( function ( group ) {
				var fields = schema[ group ].fields;
				var used = Object.keys( fields ).some( function ( key ) {
					return values[ key ] !== undefined;
				} );

				return h( c.PanelBody, { key: group, title: schema[ group ].label + ( used ? ' \u2022' : '' ), initialOpen: false },
					h( 'div', { className: 'bizbase-fields bizbase-fields--' + group },
						Object.keys( fields ).map( function ( key ) {
							return h( StyleField, {
								key: key,
								field: fields[ key ],
								value: values[ key ],
								onChange: function ( value ) {
									set( key, value );
								},
							} );
						} )
					)
				);
			} )
		);
	}

	/* ---------- Block registration ---------- */

	/**
	 * Register the editor side of a block. Name, title and attributes come from
	 * block.json through PHP.
	 *
	 * @param {string} name     Block name.
	 * @param {Object} settings edit( props ), icon, and optionally save( props ) and
	 *                          template (the inner blocks a new block starts with).
	 *
	 * Blocks are rendered by PHP. save() only stores plain HTML, so the text is
	 * still there if the site changes to another theme.
	 */
	function registerBlock( name, settings ) {
		var Edit = settings.edit;

		wp.blocks.registerBlockType( name, Object.assign( {
			save: function () {
				return null;
			},
		}, settings, {
			icon: { src: settings.icon || 'layout', foreground: '#bf410b' },
			edit: function ( props ) {
				return h( wp.element.Fragment, null,
					props.isSelected && h( StylePanels, props ),
					h( StyleTag, props ),
					h( Edit, props )
				);
			},
			// Accept blocks that were written without the plain HTML, such as patterns.
			deprecated: settings.save ? [ {
				attributes: bb.data.blockAttributes[ name ],
				save: function () {
					return null;
				},
			} ] : [],
		} ) );
	}

	bb.css = css;
	bb.registerBlock = registerBlock;
	bb.ColorField = ColorField;
}( window.wp, window.bizbase ) );
