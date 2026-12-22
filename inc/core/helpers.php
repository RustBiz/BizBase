<?php
/**
 * Small helpers used across the theme.
 *
 * @package BizBase
 */

namespace BizBase;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Load a config file from /inc/config once, and let other code filter it.
 *
 * @param string $name File name without extension. Filter: bizbase_config_{name}.
 * @return array
 */
function config( string $name ): array {
	static $cache = array();

	if ( isset( $cache[ $name ] ) ) {
		return $cache[ $name ];
	}

	$data = apply_filters( "bizbase_config_{$name}", require BIZBASE_DIR . "/inc/config/{$name}.php" );

	// Labels are only translated from init on, so do not cache before that.
	if ( did_action( 'init' ) ) {
		$cache[ $name ] = $data;
	}

	return $data;
}

/**
 * Return $value if it is one of $allowed, otherwise the fallback.
 *
 * @param mixed $value    Value to check.
 * @param array $allowed  Allowed values.
 * @param mixed $fallback Returned when not allowed. Defaults to the first allowed value.
 */
function one_of( mixed $value, array $allowed, mixed $fallback = null ): mixed {
	if ( in_array( $value, $allowed, true ) ) {
		return $value;
	}

	return null === $fallback ? reset( $allowed ) : $fallback;
}

/**
 * Read a value from a nested array or object with a dot path, such as "image.url".
 *
 * @param mixed  $data Array or object.
 * @param string $path Dot path.
 * @return mixed|null
 */
function array_path( mixed $data, string $path ): mixed {
	foreach ( explode( '.', (string) $path ) as $key ) {
		if ( is_object( $data ) ) {
			$data = get_object_vars( $data );
		}

		if ( ! is_array( $data ) || ! array_key_exists( $key, $data ) ) {
			return null;
		}

		$data = $data[ $key ];
	}

	return $data;
}

/**
 * Whether the visitor may read content from a post.
 * Stops dynamic tags from exposing drafts, private posts or protected posts.
 *
 * @param int $post_id Post ID.
 */
function can_read_post( int $post_id ): bool {
	$post = get_post( $post_id );

	if ( ! $post || post_password_required( $post ) ) {
		return false;
	}

	return is_post_publicly_viewable( $post ) || current_user_can( 'read_post', $post->ID );
}

/**
 * IDs picked in the editor are stored as "12: Post title" so they stay readable.
 * This turns a list of those (or plain IDs, or a comma list) into integers.
 *
 * @param mixed $value Stored value.
 * @return int[]
 */
function parse_ids( mixed $value ): array {
	if ( is_string( $value ) && ! preg_match( '/^\d+:/', $value ) ) {
		$value = explode( ',', $value );
	}

	return array_values( array_filter( array_map( 'absint', (array) $value ) ) );
}

/**
 * Build an HTML attribute string. Values are escaped. True prints a bare attribute.
 *
 * @param array $attributes Name => value. Null and false are skipped.
 * @return string Starts with a space when not empty.
 */
function html_attributes( array $attributes ): string {
	$html = '';

	foreach ( $attributes as $name => $value ) {
		if ( null === $value || false === $value ) {
			continue;
		}

		$html .= true === $value ? ' ' . $name : sprintf( ' %s="%s"', $name, esc_attr( $value ) );
	}

	return $html;
}
