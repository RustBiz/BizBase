/**
 * Rules builder: "show this only when ...". Used for blocks, elements and menu
 * items. The saved format is described in /inc/core/rules.php.
 */
( function ( wp, bb ) {
	'use strict';

	var h = bb.h;
	var __ = wp.i18n.__;
	var c = wp.components;

	var types = {};
	var groups = {};

	bb.data.rules.forEach( function ( rule ) {
		types[ rule.name ] = rule;
		groups[ rule.group ] = groups[ rule.group ] || [];
		groups[ rule.group ].push( rule );
	} );

	/**
	 * A new rule of one type with sensible starting values.
	 *
	 * @param {string} name Rule name.
	 * @return {Object} Rule.
	 */
	function newRule( name ) {
		var type = types[ name ];

		return {
			type: name,
			op: type.ops[ 0 ],
			key: '',
			value: type.input === 'select' && type.choices.length ? type.choices[ 0 ].value : '',
		};
	}

	/**
	 * The control for a rule's value.
	 */
	function RuleValue( props ) {
		var type = types[ props.rule.type ];
		var value = props.rule.value;
		var label = __( 'Value', 'bizbase' );

		if ( type.input === 'none' || props.rule.op === 'exists' || props.rule.op === 'not_exists' ) {
			return null;
		}

		if ( type.input === 'select' ) {
			return h( bb.Select, { label: label, hideLabelFromVision: true, value: value, options: type.choices, onChange: props.onChange } );
		}

		if ( type.input === 'posts' || type.input === 'terms' ) {
			return h( bb.RemotePicker, { kind: type.input === 'posts' ? 'post' : 'term', value: value, onChange: props.onChange } );
		}

		return h( bb.Text, {
			label: label,
			hideLabelFromVision: true,
			placeholder: label,
			type: { date: 'datetime-local', time: 'time' }[ type.input ] || 'text',
			value: value,
			onChange: props.onChange,
		} );
	}

	/**
	 * One rule row.
	 */
	function Rule( props ) {
		var rule = props.rule;
		var type = types[ rule.type ];

		function set( changes ) {
			props.onChange( Object.assign( {}, rule, changes ) );
		}

		// A rule from a plugin that is no longer active.
		if ( ! type ) {
			return h( 'div', { className: 'bizbase-rule' },
				h( 'p', null, __( 'Unknown rule (never matches):', 'bizbase' ), ' ', rule.type ),
				h( c.Button, { variant: 'link', isDestructive: true, onClick: props.onRemove }, __( 'Remove', 'bizbase' ) )
			);
		}

		return h( 'div', { className: 'bizbase-rule' },
			h( bb.Select, {
				label: __( 'Rule', 'bizbase' ),
				hideLabelFromVision: true,
				value: rule.type,
				onChange: function ( name ) {
					props.onChange( newRule( name ) );
				},
			}, Object.keys( groups ).map( function ( group ) {
				return h( 'optgroup', { key: group, label: group }, groups[ group ].map( function ( item ) {
					return h( 'option', { key: item.name, value: item.name }, item.label );
				} ) );
			} ) ),
			type.key && h( bb.Text, {
				label: type.key,
				hideLabelFromVision: true,
				placeholder: type.key,
				value: rule.key,
				onChange: function ( key ) {
					set( { key: key } );
				},
			} ),
			h( bb.Select, {
				label: __( 'Comparison', 'bizbase' ),
				hideLabelFromVision: true,
				value: rule.op,
				options: type.ops.map( function ( op ) {
					return { value: op, label: bb.data.operators[ op ] };
				} ),
				onChange: function ( op ) {
					set( { op: op } );
				},
			} ),
			h( RuleValue, {
				rule: rule,
				onChange: function ( value ) {
					set( { value: value } );
				},
			} ),
			h( c.Button, { variant: 'link', isDestructive: true, onClick: props.onRemove }, __( 'Remove rule', 'bizbase' ) )
		);
	}

	/**
	 * The whole builder.
	 *
	 * @param {Object} props value (rule set or undefined), onChange( rule set or undefined ), empty (text shown without rules).
	 */
	function RulesBuilder( props ) {
		var value = props.value || {};
		var list = Array.isArray( value.groups ) ? value.groups : [];

		function save( next, mode ) {
			next = next.filter( function ( group ) {
				return group.length;
			} );
			props.onChange( next.length ? { mode: mode || value.mode || 'show', groups: next } : undefined );
		}

		function setGroup( index, group ) {
			save( list.map( function ( item, i ) {
				return i === index ? group : item;
			} ) );
		}

		return h( 'div', { className: 'bizbase-rules' },
			! list.length && h( 'p', null, props.empty || __( 'Always shown. Add a rule to limit when this appears.', 'bizbase' ) ),
			list.length > 0 && h( bb.Select, {
				label: __( 'When the rules match', 'bizbase' ),
				value: value.mode || 'show',
				options: [ { value: 'show', label: __( 'Show', 'bizbase' ) }, { value: 'hide', label: __( 'Hide', 'bizbase' ) } ],
				onChange: function ( mode ) {
					save( list, mode );
				},
			} ),
			list.map( function ( group, groupIndex ) {
				return h( 'div', { key: groupIndex, className: 'bizbase-rules__group' },
					groupIndex > 0 && h( 'p', { className: 'bizbase-rules__or' }, __( 'or', 'bizbase' ) ),
					group.map( function ( rule, ruleIndex ) {
						return h( Rule, {
							key: ruleIndex,
							rule: rule,
							onChange: function ( next ) {
								setGroup( groupIndex, group.map( function ( item, i ) {
									return i === ruleIndex ? next : item;
								} ) );
							},
							onRemove: function () {
								setGroup( groupIndex, group.filter( function ( item, i ) {
									return i !== ruleIndex;
								} ) );
							},
						} );
					} ),
					h( c.Button, {
						variant: 'secondary',
						size: 'small',
						onClick: function () {
							setGroup( groupIndex, group.concat( [ newRule( 'location' ) ] ) );
						},
					}, __( 'And', 'bizbase' ) )
				);
			} ),
			h( c.Button, {
				variant: list.length ? 'tertiary' : 'secondary',
				onClick: function () {
					save( list.concat( [ [ newRule( 'location' ) ] ] ) );
				},
			}, list.length ? __( 'Or: add another group', 'bizbase' ) : __( 'Add rule', 'bizbase' ) )
		);
	}

	bb.RulesBuilder = RulesBuilder;
}( window.wp, window.bizbase ) );
