<?php
/**
 * Dynamic tag engine.
 *
 * Syntax:  {{tag}}  or  {{tag option:value|option:value}}
 * Example: {{post_meta key:price|fallback:Call us}}
 *
 * Options every tag understands:
 *   fallback  Text to use when the value is empty.
 *   trim      Keep this many words.
 *   case      upper, lower or title.
 *   link      post, term, author, home, or a meta/ACF field name holding a URL.
 *
 * Tags are defined in tags-library.php. A tag returns a plain value; escaping
 * for text, attributes and URLs happens here and nowhere else.
 *
 * @package BizBase
 */

namespace BizBase;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const TAG_PATTERN = '/\{\{\s*([a-z][a-z0-9_]*)(?:\s+([^{}]*?))?\s*\}\}/i';

/**
 * Tag registry.
 */
final class Tags {

	/**
	 * Name => definition.
	 *
	 * @var array[]
	 */
	public static $all = array();
}

/**
 * Register a dynamic tag.
 *
 * @param string   $name     Lower-case name used inside {{ }}.
 * @param array    $args     label, group, options (name => label, or name => array
 *                           of choices), html (true if the value is HTML).
 * @param callable $callback Receives the options array. Returns the value.
 */
function register_tag( $name, $args, $callback ) {
	Tags::$all[ $name ] = wp_parse_args(
		$args,
		array(
			'label'    => $name,
			'group'    => 'other',
			'options'  => array(),
			'html'     => false,
			'callback' => $callback,
		)
	);
}

/**
 * Does this text contain a dynamic tag?
 *
 * @param mixed $text Text.
 */
function has_tags( $text ) {
	return is_string( $text ) && false !== strpos( $text, '{{' ) && preg_match( TAG_PATTERN, $text );
}

/**
 * Split "key:price|fallback:Call us" into an array.
 *
 * @param string $string Options part of a tag.
 */
function parse_tag_options( $string ) {
	$options = array();

	// The editor may store & and quotes as entities.
	$string = html_entity_decode( (string) $string, ENT_QUOTES, 'UTF-8' );

	foreach ( explode( '|', $string ) as $part ) {
		$pair = explode( ':', $part, 2 );
		$name = strtolower( trim( $pair[0] ) );

		if ( '' !== $name ) {
			$options[ $name ] = isset( $pair[1] ) ? trim( $pair[1] ) : true;
		}
	}

	return $options;
}

/**
 * Turn any value (image array, post object, list) into a string.
 *
 * @param mixed $value Value from meta or ACF.
 */
function value_to_string( $value ) {
	if ( is_bool( $value ) ) {
		return $value ? __( 'Yes', 'bizbase' ) : '';
	}

	if ( is_scalar( $value ) ) {
		return (string) $value;
	}

	if ( $value instanceof \WP_Post ) {
		return can_read_post( $value->ID ) ? get_the_title( $value ) : '';
	}

	if ( $value instanceof \WP_Term ) {
		return $value->name;
	}

	if ( $value instanceof \WP_User ) {
		return $value->display_name;
	}

	if ( is_array( $value ) ) {
		// ACF image, file and link arrays have a url. ACF user arrays have a display_name.
		foreach ( array( 'url', 'display_name', 'label' ) as $key ) {
			if ( isset( $value[ $key ] ) && is_scalar( $value[ $key ] ) ) {
				return (string) $value[ $key ];
			}
		}

		return implode( ', ', array_filter( array_map( __NAMESPACE__ . '\value_to_string', $value ), 'strlen' ) );
	}

	return '';
}

/**
 * Get the raw value of a tag, after fallback, trim and case. Not escaped.
 *
 * @param string $name    Tag name.
 * @param array  $options Parsed options.
 * @return string|null Null when the tag is unknown.
 */
function tag_value( $name, $options ) {
	$name = strtolower( $name );

	if ( ! isset( Tags::$all[ $name ] ) ) {
		return null;
	}

	$value = call_user_func( Tags::$all[ $name ]['callback'], $options );
	$value = value_to_string( apply_filters( 'bizbase_tag_value', $value, $name, $options ) );

	if ( '' === trim( $value ) ) {
		return isset( $options['fallback'] ) ? (string) $options['fallback'] : '';
	}

	if ( ! empty( $options['trim'] ) ) {
		$value = wp_trim_words( $value, absint( $options['trim'] ) );
	}

	if ( ! empty( $options['case'] ) ) {
		$modes = array(
			'upper' => MB_CASE_UPPER,
			'lower' => MB_CASE_LOWER,
			'title' => MB_CASE_TITLE,
		);

		if ( isset( $modes[ $options['case'] ] ) ) {
			$value = mb_convert_case( $value, $modes[ $options['case'] ], 'UTF-8' );
		}
	}

	return $value;
}

/**
 * URL for a tag's "link" option.
 *
 * @param string $to Option value.
 */
function tag_link_url( $to ) {
	switch ( $to ) {
		case 'post':
			return current_post_id() ? get_permalink( current_post_id() ) : '';
		case 'home':
			return home_url( '/' );
		case 'term':
			$term = current_term();
			return $term ? get_term_link( $term ) : '';
		case 'author':
			$author = source_user_id( 'author' );
			return $author ? get_author_posts_url( $author ) : '';
		default:
			return tag_value( Loop::current( 'row' ) ? 'loop_item' : 'post_meta', array( 'key' => $to ) );
	}
}

/**
 * Replace tags in plain text. The result is NOT escaped.
 *
 * @param string $text Text with tags.
 */
function tags_to_text( $text ) {
	return preg_replace_callback(
		TAG_PATTERN,
		function ( $match ) {
			$value = tag_value( $match[1], parse_tag_options( isset( $match[2] ) ? $match[2] : '' ) );
			return null === $value ? $match[0] : html_entity_decode( wp_strip_all_tags( $value ), ENT_QUOTES, 'UTF-8' );
		},
		(string) $text
	);
}

/**
 * Replace tags in a URL and escape the result.
 *
 * A tag at the start may be a whole URL. A tag further in is a part of the URL,
 * so it is encoded.
 *
 * @param string $url URL with tags.
 */
function tags_to_url( $url ) {
	// The editor's link field may put http:// in front of a tag.
	$url = preg_replace( '#^https?://(?=\{\{)#i', '', trim( (string) $url ) );

	$url = preg_replace_callback(
		TAG_PATTERN,
		function ( $match ) {
			$value = tag_value( $match[1][0], parse_tag_options( isset( $match[2] ) ? $match[2][0] : '' ) );
			$value = html_entity_decode( wp_strip_all_tags( (string) $value ), ENT_QUOTES, 'UTF-8' );

			return 0 === $match[0][1] ? $value : rawurlencode( $value );
		},
		$url,
		-1,
		$count,
		PREG_OFFSET_CAPTURE
	);

	return esc_url( $url );
}

/**
 * Replace tags in HTML and escape each value for where it appears.
 *
 * @param string $html HTML written in the editor.
 * @return string
 */
function tags_to_html( $html ) {
	if ( ! has_tags( $html ) ) {
		return (string) $html;
	}

	$parts = wp_html_split( $html );

	foreach ( $parts as $i => $part ) {
		if ( ! has_tags( $part ) ) {
			continue;
		}

		// Inside an HTML tag: only attribute values can hold dynamic tags.
		if ( '' !== $part && '<' === $part[0] ) {
			$parts[ $i ] = preg_replace_callback(
				'/([a-z:_-]+)\s*=\s*(["\'])(.*?)\2/is',
				function ( $match ) {
					$is_url = in_array( strtolower( $match[1] ), url_attributes(), true );
					$value  = html_entity_decode( $match[3], ENT_QUOTES, 'UTF-8' );
					$value  = $is_url ? tags_to_url( $value ) : esc_attr( tags_to_text( $value ) );

					return $match[1] . '="' . $value . '"';
				},
				$part
			);
			continue;
		}

		$parts[ $i ] = preg_replace_callback(
			TAG_PATTERN,
			function ( $match ) {
				$options = parse_tag_options( isset( $match[2] ) ? $match[2] : '' );
				$value   = tag_value( $match[1], $options );

				if ( null === $value ) {
					return $match[0];
				}

				if ( '' === $value ) {
					return '';
				}

				// Post content was already filtered by WordPress. It may hold forms
				// and embeds that wp_kses_post() would remove.
				if ( 'post_content' !== strtolower( $match[1] ) ) {
					$value = wp_kses_post( $value );
				}

				$url = ! empty( $options['link'] ) && is_string( $options['link'] ) ? tag_link_url( $options['link'] ) : '';

				return $url && is_string( $url ) ? sprintf( '<a href="%s">%s</a>', esc_url( $url ), $value ) : $value;
			},
			$part
		);
	}

	return implode( '', $parts );
}

/**
 * Attributes that hold a URL and need a safe protocol.
 *
 * @return string[]
 */
function url_attributes() {
	return array( 'href', 'src', 'action', 'formaction', 'poster', 'cite', 'data', 'background', 'ping', 'xlink:href', 'longdesc', 'manifest' );
}

add_filter( 'render_block', __NAMESPACE__ . '\replace_tags_in_core_blocks', 8, 2 );
/**
 * Dynamic tags in the common WordPress text blocks. BizBase blocks handle their
 * own tags when they render.
 *
 * @param string $html  Rendered block.
 * @param array  $block Parsed block.
 */
function replace_tags_in_core_blocks( $html, $block ) {
	$blocks = apply_filters( 'bizbase_tag_blocks', array( 'core/paragraph', 'core/heading', 'core/button', 'core/list-item', 'core/verse' ) );

	// Blocks with inner blocks are skipped: their inner output is already final.
	if ( ! in_array( $block['blockName'], $blocks, true ) || ! empty( $block['innerBlocks'] ) ) {
		return $html;
	}

	return tags_to_html( $html );
}
