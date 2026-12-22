<?php
/**
 * Image markup for the Image block.
 *
 * @package BizBase
 */

namespace BizBase;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Get an <img>. Media library images come with srcset and sizes, also when they
 * come from a dynamic tag such as {{featured_image}} or {{acf key:photo}}.
 *
 * @param array $attributes Block attributes: mediaId, src, alt, size, priority.
 * @return string
 */
function image_html( $attributes ) {
	$src      = isset( $attributes['src'] ) ? trim( $attributes['src'] ) : '';
	$alt      = isset( $attributes['alt'] ) ? tags_to_text( $attributes['alt'] ) : '';
	$media_id = has_tags( $src ) ? tag_attachment_id( $src ) : ( isset( $attributes['mediaId'] ) ? (int) $attributes['mediaId'] : 0 );
	$loading  = $attributes['priority'] ? array( 'loading' => 'eager', 'fetchpriority' => 'high' ) : array( 'loading' => 'lazy' );

	if ( $media_id && wp_attachment_is_image( $media_id ) ) {
		// Without alt text on the block, WordPress uses the one from the library.
		$extra = $alt ? $loading + array( 'alt' => $alt ) : $loading;

		return wp_get_attachment_image( $media_id, $attributes['size'], false, $extra );
	}

	$url = tags_to_url( $src );

	if ( ! $url ) {
		return '';
	}

	return '<img' . html_attributes(
		array(
			'src'      => html_entity_decode( $url, ENT_QUOTES, 'UTF-8' ),
			'alt'      => $alt,
			'decoding' => 'async',
		) + $loading
	) . '>';
}

/**
 * The attachment behind a dynamic tag, if it has one.
 *
 * @param string $src A single dynamic tag.
 * @return int Attachment ID or 0.
 */
function tag_attachment_id( $src ) {
	if ( ! preg_match( TAG_PATTERN, $src, $match ) || trim( $src ) !== $match[0] ) {
		return 0;
	}

	$name    = strtolower( $match[1] );
	$options = parse_tag_options( isset( $match[2] ) ? $match[2] : '' );

	if ( 'featured_image' === $name ) {
		$post = tag_post( $options );
		return $post ? (int) get_post_thumbnail_id( $post ) : 0;
	}

	if ( 'site_logo_url' === $name ) {
		return (int) get_theme_mod( 'custom_logo' );
	}

	if ( ! in_array( $name, array( 'acf', 'loop_item', 'post_meta', 'term_meta', 'user_meta' ), true ) ) {
		return 0;
	}

	// ACF image fields return an array, an ID or an address, depending on the field.
	$value = call_user_func( Tags::$all[ $name ]['callback'], $options );

	if ( is_array( $value ) ) {
		$value = isset( $value['ID'] ) ? $value['ID'] : ( isset( $value['id'] ) ? $value['id'] : 0 );
	}

	return is_numeric( $value ) ? (int) $value : 0;
}
