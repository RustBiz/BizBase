<?php
/**
 * Turns the style settings saved on a block into CSS.
 *
 * How it works:
 * - A block stores its styles as { base: {}, hover: {}, tablet: {}, mobile: {} }.
 * - The class name is a hash of those styles. Two blocks with the same styles
 *   share one class and one rule, and copying a block needs no new ID.
 * - CSS for the main content and active elements is printed in <head>. CSS for
 *   anything else (widgets, posts in a loop) is printed just before the block.
 *
 * The allowed properties come from /inc/config/styles.php. The editor preview
 * repeats this logic in /assets/js/editor/styles.js. Change both together.
 *
 * @package BizBase
 */

namespace BizBase;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * CSS engine.
 */
final class Styles {

	/**
	 * Class names whose CSS is already on the page.
	 *
	 * @var array
	 */
	private static $printed = array();

	/**
	 * Clean one CSS value. Returns '' for anything that could break out of the rule.
	 *
	 * @param mixed $value Raw value.
	 * @param array $field Row from the styles config.
	 */
	public static function clean_value( $value, $field = array() ) {
		if ( ! is_scalar( $value ) ) {
			return '';
		}

		$value = trim( (string) $value );

		if ( '' === $value || strlen( $value ) > 400 ) {
			return '';
		}

		if ( preg_match( '/[;{}<>\\\\@]|\/\*|expression\s*\(|javascript:|url\s*\(/i', $value ) ) {
			return '';
		}

		// Unbalanced brackets or quotes would swallow the rules that follow.
		if ( substr_count( $value, '(' ) !== substr_count( $value, ')' ) || substr_count( $value, '"' ) % 2 || substr_count( $value, "'" ) % 2 ) {
			return '';
		}

		if ( isset( $field['options'] ) && ! in_array( $value, $field['options'], true ) ) {
			return '';
		}

		$is_number = is_numeric( $value );
		$format    = isset( $field['format'] ) ? $field['format'] : '';

		if ( 'columns' === $format && ctype_digit( $value ) ) {
			return 'repeat(' . max( 1, (int) $value ) . ', minmax(0, 1fr))';
		}

		if ( 'span' === $format && ctype_digit( $value ) ) {
			return 'span ' . max( 1, (int) $value );
		}

		if ( $is_number && ! empty( $field['px'] ) && 0.0 !== (float) $value ) {
			return $value . 'px';
		}

		return $value;
	}

	/**
	 * CSS for one style object.
	 *
	 * @param string $selector CSS selector.
	 * @param array  $styles   Style object with base, hover, tablet and mobile.
	 */
	public static function css( $selector, $styles ) {
		$fields = array();

		foreach ( config( 'styles' ) as $group ) {
			$fields += $group['fields'];
		}

		$states = array(
			'base'   => array( '', '' ),
			'hover'  => array( ':hover', '' ),
			'tablet' => array( '', generate_get_media_query( 'tablet' ) ),
			'mobile' => array( '', generate_get_media_query( 'mobile' ) ),
		);
		$css    = '';

		foreach ( $states as $state => list( $pseudo, $media ) ) {
			if ( empty( $styles[ $state ] ) || ! is_array( $styles[ $state ] ) ) {
				continue;
			}

			// Declarations grouped by child selector ('' is the block itself).
			$rules = array();

			foreach ( $fields as $key => $field ) {
				if ( ! isset( $styles[ $state ][ $key ] ) ) {
					continue;
				}

				$value = self::clean_value( $styles[ $state ][ $key ], $field );

				if ( '' !== $value ) {
					$child              = isset( $field['child'] ) ? $field['child'] : '';
					$rules[ $child ][] = $field['css'] . ':' . $value;
				}
			}

			$state_css = '';

			foreach ( $rules as $child => $declarations ) {
				$state_css .= $selector . $pseudo . $child . '{' . implode( ';', $declarations ) . '}';
			}

			$css .= $media && $state_css ? "@media {$media}{{$state_css}}" : $state_css;
		}

		return $css;
	}

	/**
	 * The non-empty style objects of a block, as attribute name => styles.
	 *
	 * @param string $block_name Block name.
	 * @param array  $attributes Block attributes.
	 */
	private static function sets( $block_name, $attributes ) {
		$sets = array();

		foreach ( style_targets( $block_name ) as $attribute => $target ) {
			if ( ! empty( $attributes[ $attribute ] ) && is_array( $attributes[ $attribute ] ) ) {
				$sets[ $attribute ] = array_filter( $attributes[ $attribute ] );
			}
		}

		return array_filter( $sets );
	}

	/**
	 * Class name for a block's styles, or '' when it has none.
	 *
	 * @param string $block_name Block name.
	 * @param array  $attributes Block attributes.
	 */
	public static function class_name( $block_name, $attributes ) {
		$sets = self::sets( $block_name, $attributes );

		return $sets ? 'bb-' . substr( md5( $block_name . wp_json_encode( $sets ) ), 0, 10 ) : '';
	}

	/**
	 * CSS for a block. Returns '' if the same CSS was already printed.
	 *
	 * @param string $block_name Block name.
	 * @param array  $attributes Block attributes.
	 */
	public static function block_css( $block_name, $attributes ) {
		$class = self::class_name( $block_name, $attributes );

		if ( ! $class || isset( self::$printed[ $class ] ) ) {
			return '';
		}

		self::$printed[ $class ] = true;

		$css     = '';
		$targets = style_targets( $block_name );

		// The class is doubled so it beats theme rules such as ".site-info a".
		foreach ( self::sets( $block_name, $attributes ) as $attribute => $styles ) {
			$css .= self::css( ".{$class}.{$class}" . $targets[ $attribute ]['selector'], $styles );
		}

		return $css;
	}

	/**
	 * CSS for a list of parsed blocks and everything inside them.
	 *
	 * @param array $blocks Result of parse_blocks().
	 * @param int   $depth  Guards against synced patterns that include each other.
	 */
	public static function blocks_css( $blocks, $depth = 0 ) {
		$css = '';

		foreach ( $blocks as $block ) {
			if ( empty( $block['blockName'] ) ) {
				continue;
			}

			if ( 0 === strpos( $block['blockName'], 'bizbase/' ) ) {
				$css .= self::block_css( $block['blockName'], $block['attrs'] );
			}

			if ( 'core/block' === $block['blockName'] && ! empty( $block['attrs']['ref'] ) && $depth < 5 ) {
				$synced = get_post( (int) $block['attrs']['ref'] );
				$css   .= $synced ? self::blocks_css( parse_blocks( $synced->post_content ), $depth + 1 ) : '';
			}

			if ( ! empty( $block['innerBlocks'] ) ) {
				$css .= self::blocks_css( $block['innerBlocks'], $depth );
			}
		}

		return $css;
	}
}

add_action( 'wp_enqueue_scripts', __NAMESPACE__ . '\print_block_css', 60 );
/**
 * Print the CSS of the current page's blocks in <head>.
 */
function print_block_css() {
	$sources = array();

	if ( is_singular() ) {
		$post = get_queried_object();

		if ( $post instanceof \WP_Post && ! post_password_required( $post ) ) {
			$sources[] = $post->post_content;
		}
	}

	/**
	 * Add block markup whose CSS belongs in <head>. Elements use this.
	 *
	 * @param string[] $sources Block markup.
	 */
	$sources = apply_filters( 'bizbase_css_sources', $sources );
	$css     = '';

	foreach ( $sources as $source ) {
		if ( false !== strpos( $source, '<!-- wp:' ) ) {
			$css .= Styles::blocks_css( parse_blocks( $source ) );
		}
	}

	if ( $css ) {
		wp_add_inline_style( 'bizbase', $css );
	}
}

add_filter( 'render_block', __NAMESPACE__ . '\prepend_block_css', 50, 2 );
/**
 * Print CSS in front of a block that was not covered by print_block_css().
 *
 * @param string $html  Rendered block.
 * @param array  $block Parsed block.
 */
function prepend_block_css( $html, $block ) {
	if ( '' === $html || empty( $block['blockName'] ) || 0 !== strpos( $block['blockName'], 'bizbase/' ) ) {
		return $html;
	}

	// Output made here is often thrown away (SEO descriptions, excerpts), so do
	// not mark its CSS as printed.
	if ( doing_action( 'wp_head' ) || doing_filter( 'get_the_excerpt' ) ) {
		return $html;
	}

	$css = Styles::block_css( $block['blockName'], $block['attrs'] );

	return $css ? "<style>{$css}</style>{$html}" : $html;
}
