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
 * Read an ACF field. Password fields are never returned.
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

	if ( ! $field || 'password' === $field['type'] ) {
		return null;
	}

	/**
	 * Block an ACF field from dynamic tags and query loops.
	 *
	 * @param bool       $allow  Whether to allow the field.
	 * @param array      $field  ACF field array.
	 * @param int|string $source Where the field is read from.
	 */
	if ( ! apply_filters( 'bizbase_allow_acf_field', true, $field, $source ) ) {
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
