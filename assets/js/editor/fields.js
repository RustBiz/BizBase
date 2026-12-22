/**
 * Setting groups that several blocks share: link, background image, columns.
 */
( function ( wp, bb ) {
	'use strict';

	var h = bb.h;
	var __ = wp.i18n.__;
	var c = wp.components;
	var be = wp.blockEditor;

	/**
	 * A panel in the Settings tab.
	 *
	 * @param {Object} props title, initialOpen, children.
	 */
	function SettingsPanel( props ) {
		return h( be.InspectorControls, null,
			h( c.PanelBody, { title: props.title, initialOpen: props.initialOpen !== false, className: 'bizbase-settings' }, props.children )
		);
	}

	/**
	 * Returns a function that makes an onChange handler for one attribute.
	 *
	 * @param {Object} props Block edit props.
	 * @return {Function} setter( name ) => onChange.
	 */
	function setter( props ) {
		return function ( name ) {
			return function ( value ) {
				var change = {};
				change[ name ] = value;
				props.setAttributes( change );
			};
		};
	}

	/**
	 * Link address, new tab and rel. Uses the attributes url, newTab and rel.
	 */
	function LinkPanel( props ) {
		var set = setter( props );
		var a = props.attributes;

		return h( SettingsPanel, { title: __( 'Link', 'bizbase' ), initialOpen: !! props.open },
			h( bb.DynamicText, {
				label: __( 'Address', 'bizbase' ),
				help: __( 'Use #popup-12 to open a popup, or #offcanvas to open the menu panel.', 'bizbase' ),
				value: a.url,
				onChange: set( 'url' ),
			} ),
			h( bb.Toggle, { label: __( 'Open in a new tab', 'bizbase' ), checked: a.newTab, onChange: set( 'newTab' ) } ),
			h( bb.Text, { label: __( 'Link relation (rel)', 'bizbase' ), placeholder: 'nofollow', value: a.rel, onChange: set( 'rel' ) } )
		);
	}

	/**
	 * Background image. Uses the attributes bgImage and bgOverlay.
	 */
	function BackgroundPanel( props ) {
		var set = setter( props );
		var a = props.attributes;

		return h( SettingsPanel, { title: __( 'Background image', 'bizbase' ), initialOpen: false },
			h( be.MediaUploadCheck, null, h( be.MediaUpload, {
				allowedTypes: [ 'image' ],
				onSelect: function ( media ) {
					props.setAttributes( { bgImage: media.url } );
				},
				render: function ( media ) {
					return h( c.Button, { variant: 'secondary', onClick: media.open, style: { marginBottom: 12 } }, a.bgImage ? __( 'Replace image', 'bizbase' ) : __( 'Choose image', 'bizbase' ) );
				},
			} ) ),
			h( bb.DynamicText, { label: __( 'Image address', 'bizbase' ), help: __( 'For a banner on every post, use {{featured_image}}.', 'bizbase' ), value: a.bgImage, onChange: set( 'bgImage' ) } ),
			a.bgImage && h( bb.ColorField, { label: __( 'Overlay color', 'bizbase' ), value: a.bgOverlay, onChange: set( 'bgOverlay' ) } )
		);
	}

	/**
	 * Inline style for the background preview.
	 *
	 * @param {Object} a Attributes.
	 * @return {Object} React style.
	 */
	function backgroundStyle( a ) {
		var layers = [];

		// A dynamic image is only known on the site itself.
		if ( ! a.bgImage || a.bgImage.indexOf( '{{' ) !== -1 ) {
			return {};
		}

		if ( a.bgOverlay ) {
			layers.push( a.bgOverlay.indexOf( 'gradient(' ) === -1 ? 'linear-gradient(' + a.bgOverlay + ',' + a.bgOverlay + ')' : a.bgOverlay );
		}

		layers.push( 'url("' + encodeURI( decodeURI( a.bgImage ) ).replace( /[()'"]/g, escape ) + '")' );

		return { backgroundImage: layers.join( ',' ) };
	}

	/**
	 * Column counts for three screen sizes and the gap. Uses the attributes
	 * columns, columnsTablet, columnsMobile and gap.
	 */
	function ColumnFields( props ) {
		var set = setter( props );
		var a = props.attributes;

		return h( wp.element.Fragment, null,
			h( c.RangeControl, Object.assign( {}, bb.modern, { label: __( 'Columns', 'bizbase' ), min: 1, max: 12, value: a.columns, onChange: set( 'columns' ) } ) ),
			h( c.RangeControl, Object.assign( {}, bb.modern, { label: __( 'Columns on tablets', 'bizbase' ), min: 1, max: 12, value: a.columnsTablet, onChange: set( 'columnsTablet' ) } ) ),
			h( c.RangeControl, Object.assign( {}, bb.modern, { label: __( 'Columns on phones', 'bizbase' ), min: 1, max: 6, value: a.columnsMobile, onChange: set( 'columnsMobile' ) } ) ),
			h( bb.NumberInput, { label: __( 'Gap (px)', 'bizbase' ), min: 0, value: a.gap, onChange: set( 'gap' ) } )
		);
	}

	/**
	 * CSS variables for the column attributes. PHP does the same in column_style().
	 *
	 * @param {Object} a Attributes.
	 * @return {Object} React style.
	 */
	function columnStyle( a ) {
		return {
			'--bb-cols': a.columns,
			'--bb-cols-tablet': a.columnsTablet,
			'--bb-cols-mobile': a.columnsMobile,
			'--bb-gap': ( a.gap === undefined ? 24 : a.gap ) + 'px',
		};
	}

	/**
	 * Icon choice with a position. Uses the attributes icon, customIcon and iconAfter.
	 */
	function IconPanel( props ) {
		var a = props.attributes;

		return h( SettingsPanel, { title: __( 'Icon', 'bizbase' ), initialOpen: false },
			h( bb.ShapePicker, {
				groups: [ 'icon' ],
				value: a.icon,
				custom: a.customIcon,
				onChange: function ( next ) {
					props.setAttributes( { icon: next.name, customIcon: next.custom } );
				},
			} ),
			a.icon && h( bb.Toggle, { label: __( 'Put the icon after the text', 'bizbase' ), checked: a.iconAfter, onChange: setter( props )( 'iconAfter' ) } )
		);
	}

	Object.assign( bb, {
		SettingsPanel: SettingsPanel,
		setter: setter,
		LinkPanel: LinkPanel,
		BackgroundPanel: BackgroundPanel,
		backgroundStyle: backgroundStyle,
		ColumnFields: ColumnFields,
		columnStyle: columnStyle,
		IconPanel: IconPanel,
	} );
}( window.wp, window.bizbase ) );
