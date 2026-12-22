/**
 * window.bizbase: shared helpers for every BizBase editor script.
 *
 * Plain JavaScript without a build step. h() is React's createElement.
 * Data comes from editor_data() in /inc/admin/editor.php.
 */
( function ( wp ) {
	'use strict';

	var h = wp.element.createElement;
	var __ = wp.i18n.__;
	var c = wp.components;
	var useState = wp.element.useState;
	var useEffect = wp.element.useEffect;
	var data = window.bizbaseData;

	// Opt in to the current WordPress control sizes. Without these, WordPress logs warnings.
	var modern = { __next40pxDefaultSize: true, __nextHasNoMarginBottom: true };

	/**
	 * Can this user use a setting? See /inc/features/roles.php.
	 *
	 * @param {string} key Setting key.
	 * @return {boolean} True when allowed.
	 */
	function can( key ) {
		return data.limits.indexOf( key ) === -1;
	}

	/* ---------- Simple controls ---------- */

	function Text( props ) {
		return h( c.TextControl, Object.assign( {}, modern, props, { value: props.value === undefined || props.value === null ? '' : props.value } ) );
	}

	function TextArea( props ) {
		return h( c.TextareaControl, Object.assign( { __nextHasNoMarginBottom: true }, props, { value: props.value || '' } ) );
	}

	/**
	 * Select. Options may be strings or { value, label }.
	 */
	function Select( props ) {
		var options = ( props.options || [] ).map( function ( option ) {
			return typeof option === 'string' ? { value: option, label: option } : option;
		} );

		if ( props.empty !== undefined ) {
			options.unshift( { value: '', label: props.empty } );
		}

		var rest = Object.assign( {}, modern, props, { options: options, value: props.value || '' } );
		delete rest.empty;

		if ( props.children ) {
			delete rest.options;
		}

		return h( c.SelectControl, rest );
	}

	function Toggle( props ) {
		return h( c.ToggleControl, Object.assign( { __nextHasNoMarginBottom: true }, props, { checked: !! props.checked } ) );
	}

	function NumberInput( props ) {
		return h( Text, Object.assign( {}, props, {
			type: 'number',
			onChange: function ( value ) {
				props.onChange( value === '' ? undefined : Number( value ) );
			},
		} ) );
	}

	/* ---------- Search for posts or terms ---------- */

	/**
	 * Pick posts or terms by name. Saves strings like "12: Contact us", which PHP
	 * reads with parse_ids().
	 *
	 * @param {Object} props label, kind ("post" or "term"), value (array), onChange.
	 */
	function RemotePicker( props ) {
		var state = useState( [] );
		var search = useState( '' );

		useEffect( function () {
			if ( search[ 0 ].length < 2 ) {
				return undefined;
			}

			var timer = setTimeout( function () {
				wp.apiFetch( {
					path: wp.url.addQueryArgs( '/wp/v2/search', { search: search[ 0 ], type: props.kind, per_page: 20 } ),
				} ).then( function ( results ) {
					state[ 1 ]( results.map( function ( item ) {
						var text = document.createElement( 'textarea' );
						text.innerHTML = item.title;
						return item.id + ': ' + text.value.replace( /,/g, ' ' );
					} ) );
				}, function () {
					state[ 1 ]( [] );
				} );
			}, 250 );

			return function () {
				clearTimeout( timer );
			};
		}, [ search[ 0 ], props.kind ] );

		return h( c.FormTokenField, Object.assign( {}, modern, {
			label: props.label || __( 'Search by name', 'bizbase' ),
			value: Array.isArray( props.value ) ? props.value : [],
			suggestions: state[ 0 ],
			onInputChange: search[ 1 ],
			onChange: function ( tokens ) {
				// Keep picked results and plain IDs. Drop text that matched nothing.
				props.onChange( tokens.filter( function ( token ) {
					return /^\d+(:|$)/.test( token );
				} ) );
			},
			__experimentalExpandOnFocus: true,
			help: '',
		} ) );
	}

	/* ---------- SVG ---------- */

	/**
	 * Remove everything from custom SVG that the server would remove. Without this,
	 * SVG written by one user could run scripts in another user's editor.
	 *
	 * @param {string} markup SVG markup.
	 * @return {string} Safe markup, or ''.
	 */
	function cleanSvg( markup ) {
		var doc = new window.DOMParser().parseFromString( String( markup || '' ), 'image/svg+xml' );
		var root = doc.documentElement;

		if ( ! root || root.nodeName.toLowerCase() !== 'svg' || doc.querySelector( 'parsererror' ) ) {
			return '';
		}

		( function clean( node ) {
			var allowed = data.svgAllowed[ node.nodeName.toLowerCase() ];

			if ( ! allowed ) {
				node.parentNode.removeChild( node );
				return;
			}

			Array.from( node.attributes ).forEach( function ( attribute ) {
				if ( allowed.indexOf( attribute.name.toLowerCase() ) === -1 ) {
					node.removeAttribute( attribute.name );
				}
			} );

			// Comments, CDATA and instructions go too: HTML ends them earlier than XML
			// does, so markup hidden inside would come alive on the page.
			Array.from( node.childNodes ).forEach( function ( child ) {
				if ( child.nodeType === window.Node.ELEMENT_NODE ) {
					clean( child );
				} else if ( child.nodeType !== window.Node.TEXT_NODE ) {
					node.removeChild( child );
				}
			} );
		}( root ) );

		return new window.XMLSerializer().serializeToString( root );
	}

	/**
	 * SVG markup for a shape name.
	 *
	 * @param {string} name   Key from the shapes config, or "custom".
	 * @param {string} custom Custom SVG.
	 * @return {string} Markup.
	 */
	function svgMarkup( name, custom ) {
		if ( name === 'custom' ) {
			return cleanSvg( custom );
		}

		return data.shapes[ name ] ? data.shapes[ name ].svg : '';
	}

	/**
	 * Icon preview used inside Headline and Button.
	 */
	function Icon( props ) {
		var svg = props.name ? svgMarkup( props.name, props.custom ) : '';

		return svg ? h( 'span', { className: 'bb-icon', contentEditable: false, dangerouslySetInnerHTML: { __html: svg } } ) : null;
	}

	/**
	 * Choose a shape or icon, or paste SVG.
	 *
	 * @param {Object} props groups (array of group names), value, custom, onChange( { name, custom } ), required.
	 */
	function ShapePicker( props ) {
		var names = Object.keys( data.shapes ).filter( function ( name ) {
			return props.groups.indexOf( data.shapes[ name ].group ) !== -1;
		} );

		return h( 'div', { className: 'bizbase-shapes' },
			h( 'div', { className: 'bizbase-shapes__grid', role: 'group', 'aria-label': __( 'Shapes', 'bizbase' ) },
				names.map( function ( name ) {
					return h( c.Button, {
						key: name,
						label: data.shapes[ name ].label,
						showTooltip: true,
						isPressed: props.value === name,
						onClick: function () {
							props.onChange( { name: props.value === name && ! props.required ? '' : name, custom: props.custom } );
						},
					}, h( 'span', { dangerouslySetInnerHTML: { __html: data.shapes[ name ].svg } } ) );
				} )
			),
			h( TextArea, {
				label: __( 'Or paste SVG code', 'bizbase' ),
				value: props.custom,
				rows: 3,
				onChange: function ( custom ) {
					props.onChange( { name: custom ? 'custom' : '', custom: custom } );
				},
			} )
		);
	}

	/**
	 * A safe HTML tag name. The value comes from the post, which another user may
	 * have written, and an administrator's save would store it without a filter.
	 *
	 * @param {string}   tag     Saved tag name.
	 * @param {string[]} allowed Allowed tag names. The first is the fallback.
	 * @return {string} Tag name.
	 */
	function safeTag( tag, allowed ) {
		return allowed.indexOf( tag ) === -1 ? allowed[ 0 ] : tag;
	}

	/**
	 * A link address for saved HTML, or undefined for dynamic tags and for schemes
	 * that can run code.
	 *
	 * @param {string} url Address.
	 * @return {string|undefined} Address.
	 */
	function safeUrl( url ) {
		// Browsers ignore spaces and control characters inside "javascript:".
		var scheme = /^([a-z][a-z0-9+.-]*):/i.exec( String( url || '' ).replace( /[\u0000-\u0020]/g, '' ) );
		var isSafe = ! scheme || [ 'http', 'https', 'mailto', 'tel', 'sms' ].indexOf( scheme[ 1 ].toLowerCase() ) !== -1;

		return url && isSafe && url.indexOf( '{{' ) === -1 ? url : undefined;
	}

	window.bizbase = {
		safeTag: safeTag,
		safeUrl: safeUrl,
		h: h,
		data: data,
		can: can,
		Text: Text,
		TextArea: TextArea,
		Select: Select,
		Toggle: Toggle,
		NumberInput: NumberInput,
		RemotePicker: RemotePicker,
		Icon: Icon,
		ShapePicker: ShapePicker,
		svgMarkup: svgMarkup,
		modern: modern,
	};
}( window.wp ) );
