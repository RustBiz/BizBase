<?php
/**
 * Rules engine: "show this only when ...".
 *
 * Blocks, menu items, elements and popups all use this file.
 *
 * A saved rule set looks like this. Groups are joined with OR, and the rules in
 * one group with AND:
 *
 *     array(
 *         'mode'   => 'show',            // or 'hide'
 *         'groups' => array(
 *             array(
 *                 array( 'type' => 'logged_in', 'op' => 'is', 'key' => '', 'value' => '' ),
 *             ),
 *         ),
 *     )
 *
 * @package BizBase
 */

namespace BizBase;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Rule registry.
 */
final class Rules {

	/**
	 * Name => definition.
	 *
	 * @var array[]
	 */
	public static $all = array();
}

/**
 * Register a rule type.
 *
 * @param string   $name     Rule name.
 * @param array    $args     label, group,
 *                           input: none, text, select, posts, terms, date or time,
 *                           choices: for select (a callable is allowed),
 *                           key: label of a second text field, such as a meta key,
 *                           ops: operators to offer. See rule_operators().
 * @param callable $callback Receives ( $op, $value, $key ) and returns true or false.
 */
function register_rule( $name, $args, $callback ) {
	Rules::$all[ $name ] = wp_parse_args(
		$args,
		array(
			'label'    => $name,
			'group'    => __( 'Other', 'bizbase' ),
			'input'    => 'text',
			'choices'  => array(),
			'key'      => '',
			'ops'      => array( 'is', 'is_not' ),
			'callback' => $callback,
		)
	);
}

/**
 * Operators and their labels.
 *
 * @return array
 */
function rule_operators() {
	return array(
		'is'           => __( 'is', 'bizbase' ),
		'is_not'       => __( 'is not', 'bizbase' ),
		'contains'     => __( 'contains', 'bizbase' ),
		'not_contains' => __( 'does not contain', 'bizbase' ),
		'more'         => __( 'is more than', 'bizbase' ),
		'less'         => __( 'is less than', 'bizbase' ),
		'exists'       => __( 'has a value', 'bizbase' ),
		'not_exists'   => __( 'is empty', 'bizbase' ),
		'after'        => __( 'is after', 'bizbase' ),
		'before'       => __( 'is before', 'bizbase' ),
	);
}

/**
 * Compare a real value with the value in a rule.
 *
 * @param mixed  $actual   Real value. Arrays match when any item matches.
 * @param string $op       Operator.
 * @param mixed  $expected Value from the rule.
 */
function compare( $actual, $op, $expected = '' ) {
	if ( 'exists' === $op || 'not_exists' === $op ) {
		$empty = null === $actual || '' === $actual || array() === $actual || false === $actual;
		return 'exists' === $op ? ! $empty : $empty;
	}

	if ( 'is_not' === $op ) {
		return ! compare( $actual, 'is', $expected );
	}

	if ( 'not_contains' === $op ) {
		return ! compare( $actual, 'contains', $expected );
	}

	if ( is_array( $actual ) ) {
		foreach ( $actual as $item ) {
			if ( compare( $item, $op, $expected ) ) {
				return true;
			}
		}
		return false;
	}

	if ( is_object( $actual ) ) {
		$actual = value_to_string( $actual );
	}

	if ( is_bool( $actual ) ) {
		$actual   = $actual ? '1' : '0';
		$expected = in_array( strtolower( (string) $expected ), array( '1', 'true', 'yes', 'on' ), true ) ? '1' : '0';
	}

	$actual   = (string) $actual;
	$expected = is_scalar( $expected ) ? (string) $expected : '';

	switch ( $op ) {
		case 'contains':
			return '' !== $expected && false !== stripos( $actual, $expected );
		case 'more':
			return is_numeric( $actual ) && (float) $actual > (float) $expected;
		case 'less':
			return is_numeric( $actual ) && (float) $actual < (float) $expected;
		case 'is':
			return 0 === strcasecmp( $actual, $expected );
	}

	return false;
}

/**
 * Check one rule. Unknown rules are false, so content that was meant to be
 * limited does not appear when the code for its rule is missing.
 *
 * @param array $rule Rule.
 */
function rule_passes( $rule ) {
	$type = isset( $rule['type'] ) && is_string( $rule['type'] ) ? $rule['type'] : '';

	if ( ! isset( Rules::$all[ $type ] ) ) {
		return false;
	}

	$definition = Rules::$all[ $type ];
	$op         = one_of( isset( $rule['op'] ) ? $rule['op'] : '', $definition['ops'] );
	$value      = isset( $rule['value'] ) ? $rule['value'] : '';
	$key        = isset( $rule['key'] ) && is_string( $rule['key'] ) ? $rule['key'] : '';

	// Only the post and term pickers save a list.
	if ( is_array( $value ) && ! in_array( $definition['input'], array( 'posts', 'terms' ), true ) ) {
		$value = '';
	}

	// Tags work in values, for example {{current_year}}.
	if ( has_tags( $value ) ) {
		$value = tags_to_text( $value );
	}

	return (bool) call_user_func( $definition['callback'], $op, $value, $key );
}

/**
 * Should something with this rule set be shown?
 *
 * @param mixed $rules Rule set. No rules means yes.
 * @return bool
 */
function rules_pass( $rules ) {
	$groups = is_array( $rules ) && ! empty( $rules['groups'] ) && is_array( $rules['groups'] ) ? $rules['groups'] : array();
	$groups = array_filter( $groups );

	if ( ! $groups ) {
		return true;
	}

	$match = false;

	foreach ( $groups as $group ) {
		$group_match = true;

		foreach ( (array) $group as $rule ) {
			if ( ! rule_passes( (array) $rule ) ) {
				$group_match = false;
				break;
			}
		}

		if ( $group_match ) {
			$match = true;
			break;
		}
	}

	return isset( $rules['mode'] ) && 'hide' === $rules['mode'] ? ! $match : $match;
}

/**
 * Clean a rule set before saving it.
 *
 * @param mixed $rules Raw rule set.
 * @return array
 */
function sanitize_rules( $rules ) {
	$clean = array(
		'mode'   => is_array( $rules ) && isset( $rules['mode'] ) && 'hide' === $rules['mode'] ? 'hide' : 'show',
		'groups' => array(),
	);

	if ( ! is_array( $rules ) || empty( $rules['groups'] ) || ! is_array( $rules['groups'] ) ) {
		return $clean;
	}

	foreach ( $rules['groups'] as $group ) {
		$clean_group = array();

		foreach ( (array) $group as $rule ) {
			if ( ! is_array( $rule ) || empty( $rule['type'] ) ) {
				continue;
			}

			$value = isset( $rule['value'] ) ? $rule['value'] : '';

			$clean_group[] = array(
				'type'  => sanitize_key( $rule['type'] ),
				'op'    => isset( $rule['op'] ) ? sanitize_key( $rule['op'] ) : '',
				'key'   => isset( $rule['key'] ) && is_scalar( $rule['key'] ) ? sanitize_text_field( $rule['key'] ) : '',
				'value' => is_array( $value ) ? array_values( array_map( 'sanitize_text_field', array_filter( $value, 'is_scalar' ) ) ) : sanitize_text_field( $value ),
			);
		}

		if ( $clean_group ) {
			$clean['groups'][] = $clean_group;
		}
	}

	return $clean;
}
