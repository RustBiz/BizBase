<?php
/**
 * Custom HTML attributes on any block, including core and plugin blocks.
 *
 * Saved in the block's "bbAttrs" attribute as a list of { name, value } and
 * added to the block's outer element when it renders. Values may hold tags.
 *
 * SECURITY: anyone who can write a post can add attributes, so script-running
 * attributes (onclick and other on*, srcdoc) are refused and URLs are checked.
 * Use the bizbase_allow_html_attribute filter to change that for a site.
 *
 * @package BizBase
 */

namespace BizBase;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_filter( 'render_block', __NAMESPACE__ . '\apply_custom_attributes', 20, 2 );
/**
 * Add the attributes to the first HTML element of the block.
 *
 * @param string $html  Rendered block.
 * @param array  $block Parsed block.
 */
function apply_custom_attributes( $html, array $block ): string {
	if ( '' === trim( (string) $html ) || empty( $block['attrs']['bbAttrs'] ) || ! is_array( $block['attrs']['bbAttrs'] ) ) {
		return $html;
	}

	$tag = new \WP_HTML_Tag_Processor( $html );

	if ( ! $tag->next_tag() ) {
		return $html;
	}

	foreach ( $block['attrs']['bbAttrs'] as $row ) {
		if ( ! is_array( $row ) || empty( $row['name'] ) || ! is_string( $row['name'] ) ) {
			continue;
		}

		$name  = strtolower( trim( $row['name'] ) );
		$value = isset( $row['value'] ) && is_scalar( $row['value'] ) ? (string) $row['value'] : '';

		if ( ! is_allowed_attribute( $name ) ) {
			continue;
		}

		if ( in_array( $name, url_attributes(), true ) ) {
			// The tag processor escapes, so hand it the unescaped URL.
			$tag->set_attribute( $name, html_entity_decode( tags_to_url( $value ), ENT_QUOTES, 'UTF-8' ) );
			continue;
		}

		$value = has_tags( $value ) ? tags_to_text( $value ) : $value;

		if ( 'class' === $name ) {
			foreach ( preg_split( '/\s+/', $value, -1, PREG_SPLIT_NO_EMPTY ) as $class ) {
				$tag->add_class( $class );
			}
		} elseif ( 'style' === $name ) {
			$current = (string) $tag->get_attribute( 'style' );
			$current = $current ? rtrim( $current, '; ' ) . ';' : '';
			$tag->set_attribute( 'style', $current . safecss_filter_attr( $value ) );
		} else {
			// An empty value prints a bare attribute, such as "hidden".
			$tag->set_attribute( $name, '' === $value ? true : $value );
		}
	}

	return $tag->get_updated_html();
}

/**
 * Is this attribute name valid and safe?
 *
 * @param string $name Lower-case attribute name.
 */
function is_allowed_attribute( string $name ): bool {
	$valid   = (bool) preg_match( '/^[a-z_:@][a-z0-9_:.@-]*$/', $name );
	$allowed = $valid && ! str_starts_with( $name, 'on' ) && 'srcdoc' !== $name;

	// "@click" and "x-on:click" run code when Alpine.js or Vue is on the page.
	if ( preg_match( '/^(@|:|v-|x-(on|init|data|bind|effect|html))/', $name ) ) {
		$allowed = false;
	}

	/**
	 * Allow or refuse a custom HTML attribute.
	 *
	 * @param bool   $allowed Whether the attribute is printed.
	 * @param string $name    Attribute name.
	 */
	return $valid && apply_filters( 'bizbase_allow_html_attribute', $allowed, $name );
}
