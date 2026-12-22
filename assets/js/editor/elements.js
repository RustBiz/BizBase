/**
 * Settings sidebar for elements: type, where it shows, and options per type.
 * The defaults and allowed values are in /inc/features/elements.php.
 */
( function ( wp, bb ) {
	'use strict';

	var h = bb.h;
	var __ = wp.i18n.__;
	var config = bb.data.elements;
	var DocumentPanel = wp.editor.PluginDocumentSettingPanel;
	var requested = new window.URLSearchParams( window.location.search ).get( 'bizbase_type' );

	/**
	 * Popup options.
	 */
	function PopupFields( props ) {
		var s = props.settings;
		var set = props.set;

		return h( wp.element.Fragment, null,
			h( bb.Select, {
				label: __( 'Open', 'bizbase' ),
				value: s.trigger,
				options: [
					{ value: 'click', label: __( 'From a link or button only', 'bizbase' ) },
					{ value: 'load', label: __( 'After a delay', 'bizbase' ) },
					{ value: 'scroll', label: __( 'After scrolling', 'bizbase' ) },
					{ value: 'exit', label: __( 'When the visitor is about to leave', 'bizbase' ) },
				],
				onChange: function ( value ) {
					set( { trigger: value } );
				},
			} ),
			h( 'p', null, __( 'Any link or button can open it with this address:', 'bizbase' ), ' ', h( 'code', null, '#popup-' + props.id ) ),
			s.trigger === 'load' && h( bb.NumberInput, { label: __( 'Seconds to wait', 'bizbase' ), min: 0, value: s.delay, onChange: function ( value ) {
				set( { delay: value || 0 } );
			} } ),
			s.trigger === 'scroll' && h( bb.NumberInput, { label: __( 'How far down the page (%)', 'bizbase' ), min: 1, max: 100, value: s.scroll, onChange: function ( value ) {
				set( { scroll: value || 1 } );
			} } ),
			s.trigger !== 'click' && h( bb.Select, {
				label: __( 'Show again after closing', 'bizbase' ),
				value: s.frequency,
				options: [
					{ value: 'always', label: __( 'On every page', 'bizbase' ) },
					{ value: 'session', label: __( 'On the next visit', 'bizbase' ) },
					{ value: 'day', label: __( 'After a day', 'bizbase' ) },
					{ value: 'week', label: __( 'After a week', 'bizbase' ) },
					{ value: 'month', label: __( 'After 30 days', 'bizbase' ) },
					{ value: 'once', label: __( 'Never', 'bizbase' ) },
				],
				onChange: function ( value ) {
					set( { frequency: value } );
				},
			} ),
			h( bb.Select, {
				label: __( 'Position', 'bizbase' ),
				value: s.popupPosition,
				options: [
					{ value: 'center', label: __( 'Center', 'bizbase' ) },
					{ value: 'left', label: __( 'Left side panel', 'bizbase' ) },
					{ value: 'right', label: __( 'Right side panel', 'bizbase' ) },
					{ value: 'bottom-right', label: __( 'Bottom right corner', 'bizbase' ) },
					{ value: 'bottom-left', label: __( 'Bottom left corner', 'bizbase' ) },
					{ value: 'top', label: __( 'Bar at the top', 'bizbase' ) },
					{ value: 'bottom', label: __( 'Bar at the bottom', 'bizbase' ) },
				],
				onChange: function ( value ) {
					set( { popupPosition: value } );
				},
			} ),
			h( bb.NumberInput, { label: __( 'Width (px)', 'bizbase' ), min: 200, value: s.popupWidth, onChange: function ( value ) {
				set( { popupWidth: value || 560 } );
			} } ),
			h( bb.Toggle, { label: __( 'Close when the visitor clicks outside', 'bizbase' ), checked: s.closeOutside, onChange: function ( value ) {
				set( { closeOutside: value } );
			} } ),
			h( bb.Text, { label: __( 'Name for screen readers', 'bizbase' ), help: __( 'Uses the title when empty.', 'bizbase' ), value: s.popupLabel, onChange: function ( value ) {
				set( { popupLabel: value } );
			} } )
		);
	}

	function ElementPanels() {
		var meta = wp.coreData.useEntityProp( 'postType', 'bizbase_element', 'meta' );
		var post = wp.data.useSelect( function ( select ) {
			return { id: select( 'core/editor' ).getCurrentPostId(), isNew: select( 'core/editor' ).isEditedPostNew() };
		}, [] );
		var saved = ( meta[ 0 ] && meta[ 0 ][ config.metaKey ] ) || {};
		var settings = Object.assign( {}, config.defaults, saved );
		var type = settings.type;

		function set( changes ) {
			var next = {};
			next[ config.metaKey ] = Object.assign( {}, settings, changes );
			meta[ 1 ]( Object.assign( {}, meta[ 0 ], next ) );
		}

		// Start new elements with both panels open. WordPress remembers later changes.
		wp.element.useEffect( function () {
			var editor = wp.data.select( 'core/editor' );

			[ 'bizbase-elements/bizbase-type', 'bizbase-elements/bizbase-rules' ].forEach( function ( panel ) {
				if ( post.isNew && ! editor.isEditorPanelOpened( panel ) ) {
					wp.data.dispatch( 'core/editor' ).toggleEditorPanelOpened( panel );
				}
			} );
		}, [] );

		// "Add" links on the control panel choose the type in advance.
		wp.element.useEffect( function () {
			if ( post.isNew && requested && config.types[ requested ] ) {
				set( { type: requested } );
			}
		}, [] );

		return h( wp.element.Fragment, null,
			h( DocumentPanel, { name: 'bizbase-type', title: __( 'Element', 'bizbase' ), className: 'bizbase-element-panel' },
				h( bb.Select, {
					label: __( 'Type', 'bizbase' ),
					help: config.types[ type ].help,
					value: type,
					options: Object.keys( config.types ).map( function ( key ) {
						return { value: key, label: config.types[ key ].label };
					} ),
					onChange: function ( value ) {
						set( { type: value } );
					},
				} ),
				type === 'hook' && h( bb.Select, {
					label: __( 'Place', 'bizbase' ),
					value: config.hooks.some( function ( hook ) {
						return hook.value === settings.hook;
					} ) ? settings.hook : '',
					empty: __( 'Custom hook', 'bizbase' ),
					options: config.hooks,
					onChange: function ( value ) {
						set( { hook: value } );
					},
				} ),
				type === 'hook' && h( bb.Text, { label: __( 'Hook name', 'bizbase' ), value: settings.hook, onChange: function ( value ) {
					set( { hook: value } );
				} } ),
				type === 'layout' && h( 'fieldset', null,
					h( 'legend', null, __( 'Hide', 'bizbase' ) ),
					config.hide.map( function ( part ) {
						var on = settings.hide.indexOf( part.value ) !== -1;

						return h( wp.components.CheckboxControl, {
							key: part.value,
							__nextHasNoMarginBottom: true,
							label: part.label,
							checked: on,
							onChange: function () {
								set( { hide: on ? settings.hide.filter( function ( item ) {
									return item !== part.value;
								} ) : settings.hide.concat( [ part.value ] ) } );
							},
						} );
					} )
				),
				( type === 'single' || type === 'archive' ) && h( bb.Toggle, { label: __( 'Hide sidebars', 'bizbase' ), checked: settings.noSidebar, onChange: function ( value ) {
					set( { noSidebar: value } );
				} } ),
				( type === 'single' || type === 'archive' ) && h( bb.Toggle, { label: __( 'Full width, edge to edge', 'bizbase' ), checked: settings.fullWidth, onChange: function ( value ) {
					set( { fullWidth: value } );
				} } ),
				type === 'popup' && h( PopupFields, { settings: settings, set: set, id: post.id } ),
				type !== 'popup' && type !== 'layout' && h( bb.NumberInput, {
					label: __( 'Priority', 'bizbase' ),
					help: type === 'hook' ? __( 'Lower numbers print first.', 'bizbase' ) : __( 'If several match a page, the highest number is used.', 'bizbase' ),
					value: settings.priority,
					onChange: function ( value ) {
						set( { priority: value || 0 } );
					},
				} )
			),
			h( DocumentPanel, { name: 'bizbase-rules', title: __( 'Where it shows', 'bizbase' ), className: 'bizbase-element-panel' },
				h( bb.RulesBuilder, {
					value: settings.rules,
					empty: __( 'Shows on the entire site. Add a rule to limit it.', 'bizbase' ),
					onChange: function ( rules ) {
						set( { rules: rules || { mode: 'show', groups: [] } } );
					},
				} )
			)
		);
	}

	wp.plugins.registerPlugin( 'bizbase-elements', { render: ElementPanels } );
}( window.wp, window.bizbase ) );
