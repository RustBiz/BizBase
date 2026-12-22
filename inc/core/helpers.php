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
		// Private keys stay private at any depth, whatever object or array holds them.
		if ( in_array( $key, array( 'user_pass', 'user_email', 'user_login', 'user_activation_key', 'session_tokens', 'post_password' ), true ) ) {
			return null;
		}

		if ( is_object( $data ) ) {
			$data = readable_fields( $data );
		}

		if ( ! is_array( $data ) || ! array_key_exists( $key, $data ) ) {
			return null;
		}

		$data = $data[ $key ];
	}

	return $data;
}

/**
 * The fields of an object that are safe to show. ACF can return whole user and
 * post objects, which also hold password hashes and unpublished text.
 *
 * @param object $data Any object.
 * @return array Empty when the visitor may not read it.
 */
function readable_fields( object $data ): array {
	if ( $data instanceof \WP_User ) {
		$fields = array( 'ID' => $data->ID );

		foreach ( allowed_user_fields() as $name ) {
			$fields[ $name ] = $data->get( $name );
		}

		return $fields;
	}

	if ( $data instanceof \WP_Post ) {
		return can_read_post( $data->ID ) ? get_object_vars( $data ) : array();
	}

	return $data instanceof \WP_Term || $data instanceof \stdClass ? get_object_vars( $data ) : array();
}

/**
 * Stop text from being run as a shortcode. Text from a visitor, such as search
 * words, can end up in HTML that WordPress later scans for shortcodes.
 *
 * @param string $html Escaped HTML.
 */
function neutralize_shortcodes( string $html ): string {
	return str_replace( array( '[', ']' ), array( '&#091;', '&#093;' ), $html );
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

		$html .= true === $value ? ' ' . $name : sprintf( ' %s="%s"', $name, neutralize_shortcodes( esc_attr( $value ) ) );
	}

	return $html;
}
