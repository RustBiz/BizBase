<?php
/**
 * Bridge to Advanced Custom Fields (or Secure Custom Fields).
 *
 * All ACF calls go through this file. When ACF is not active every function
 * returns an empty value, so blocks and tags keep working.
 *
 * @package BizBase
 */

namespace BizBase;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Is ACF available?
 */
function has_acf(): bool {
	return function_exists( 'get_field' ) && function_exists( 'get_field_object' );
}

/**
 * May tags, rules and queries use this ACF field? Password fields and fields
 * whose name looks like a key or secret are refused.
 *
 * @param array           $field  ACF field array.
 * @param int|string|null $source Where the field is read from, if known.
 */
function is_acf_field_allowed( array $field, int|string|null $source = null ): bool {
	$allow = 'password' !== $field['type'] && ! is_secret_name( $field['name'] );

	/**
	 * Allow or refuse an ACF field.
	 *
	 * @param bool            $allow  Whether to allow the field.
	 * @param array           $field  ACF field array.
	 * @param int|string|null $source Where the field is read from, if known.
	 */
	return (bool) apply_filters( 'bizbase_allow_acf_field', $allow, $field, $source );
}

/**
 * Does a field name look like it holds a secret, such as "stripe_api_key"?
 *
 * @param string $name Field, meta or option name.
 */
function is_secret_name( string $name ): bool {
	return (bool) preg_match( '/(^|[_-])(pass(word|wd)?|secret|token|credentials?|(api|private|secret|access|licen[sc]e|auth)[_-]?key)([_-]|$)/i', $name );
}

/**
 * May post or term meta with this name be read or searched? Refuses private keys
 * (starting with "_"), secrets, and ACF fields that are not allowed.
 *
 * @param string          $name   Meta key.
 * @param string          $type   post or term.
 * @param int|string|null $source ACF object ID, when one object is read.
 */
function is_meta_allowed( string $name, string $type, int|string|null $source = null ): bool {
	if ( '' === $name || is_protected_meta( $name, $type ) || is_secret_name( $name ) ) {
		return false;
	}

	$field = false;

	if ( $source && has_acf() ) {
		$field = get_field_object( $name, $source, false, false );
	} elseif ( function_exists( 'acf_get_field' ) ) {
		$field = acf_get_field( $name );
	}

	return ! $field || is_acf_field_allowed( $field, $source );
}

/**
 * Read an ACF field. Refused fields give null.
 *
 * @param string     $key    Field name.
 * @param int|string $source Post ID, "option", "term_12" or "user_3".
 * @return mixed|null Null when the field does not exist.
 */
function acf_value( string $key, int|string|null $source ): mixed {
	if ( ! has_acf() || ! $key || ! $source ) {
		return null;
	}

	$field = get_field_object( $key, $source );

	if ( ! $field || ! is_acf_field_allowed( $field, $source ) ) {
		return null;
	}

	// Choice fields: show the label rather than the saved value.
	if ( isset( $field['choices'] ) && is_scalar( $field['value'] ) && isset( $field['choices'][ $field['value'] ] ) ) {
		return $field['choices'][ $field['value'] ];
	}

	return $field['value'];
}

/**
 * Turn a "from" option into the object ID that ACF expects.
 *
 * @param string $from post, option, term, author or user (the logged-in user).
 * @param int    $id   Optional ID of a post or term.
 * @return int|string|null
 */
function acf_object( string $from, int $id = 0 ): int|string|null {
	switch ( $from ) {
		case 'option':
			return 'option';

		case 'term':
			$term = $id ? get_term( $id ) : current_term();
			return $term instanceof \WP_Term ? 'term_' . $term->term_id : null;

		case 'author':
			$author = source_user_id( 'author' );
			return $author ? 'user_' . $author : null;

		case 'user':
			return is_user_logged_in() ? 'user_' . get_current_user_id() : null;

		default:
			$post_id = $id ? $id : current_post_id();
			return $post_id && can_read_post( $post_id ) ? $post_id : null;
	}
}

/**
 * Get repeater (or flexible content, gallery, relationship) rows for a loop.
 *
 * Looks in the current loop row first, so repeaters can be nested. Falls back
 * to an array saved in plain post meta when ACF is not in use.
 *
 * @param string $key  Field name. Dot paths work inside a row.
 * @param string $from See acf_object().
 * @param int    $id   Optional object ID.
 * @return array[] A list of rows. Simple values are wrapped as array( 'value' => ... ).
 */
function repeater_rows( string $key, string $from = 'post', int $id = 0 ): array {
	$rows = null;
	$loop = Loop::current( 'row' );

	if ( $loop && 'post' === $from && ! $id ) {
		$rows = array_path( $loop['item'], $key );
	}

	if ( null === $rows ) {
		$rows = acf_value( $key, acf_object( $from, $id ) );
	}

	if ( null === $rows && 'post' === $from ) {
		$rows = meta_value( 'post', $id ? $id : current_post_id(), $key );
	}

	if ( ! is_array( $rows ) ) {
		return array();
	}

	// A group field is one row, not a list of rows.
	if ( $rows && array_keys( $rows ) !== range( 0, count( $rows ) - 1 ) ) {
		$rows = array( $rows );
	}

	return array_map(
		function ( $row ) {
			if ( $row instanceof \WP_Post && ! can_read_post( $row->ID ) ) {
				return array();
			}
			return is_array( $row ) ? $row : array( 'value' => $row );
		},
		$rows
	);
}
