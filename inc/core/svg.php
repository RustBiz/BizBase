<?php
/**
 * SVG icons and shapes. Artwork lives in /inc/config/shapes.php.
 *
 * @package BizBase
 */

namespace BizBase;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Elements and attributes allowed in custom SVG. No scripts, styles or links.
 * The editor uses the same list to clean its preview.
 *
 * @return array
 */
function svg_allowed(): array {
	$shape = array_fill_keys( array( 'd', 'cx', 'cy', 'r', 'rx', 'ry', 'x', 'y', 'x1', 'y1', 'x2', 'y2', 'width', 'height', 'points', 'fill', 'fill-rule', 'clip-rule', 'fill-opacity', 'stroke', 'stroke-width', 'stroke-linecap', 'stroke-linejoin', 'stroke-dasharray', 'stroke-opacity', 'opacity', 'transform', 'offset', 'stop-color', 'stop-opacity', 'gradientunits', 'gradienttransform', 'id' ), true );
	$tags  = array_fill_keys( array( 'g', 'path', 'circle', 'ellipse', 'rect', 'line', 'polyline', 'polygon', 'defs', 'lineargradient', 'radialgradient', 'stop', 'title' ), $shape );

	$tags['svg'] = $shape + array_fill_keys( array( 'viewbox', 'xmlns', 'preserveaspectratio', 'role', 'aria-label', 'class' ), true );

	return $tags;
}

/**
 * Get SVG markup by name, or clean custom SVG.
 *
 * @param string $name   Key from the shapes config, or "custom".
 * @param string $custom Custom SVG markup.
 */
function svg( string $name, string $custom = '' ): string {
	if ( 'custom' === $name ) {
		// wp_kses() removes script tags but keeps the text inside them.
		$custom = preg_replace( '#<(script|style|foreignObject)\b.*?</\1>#is', '', (string) $custom );
		$svg    = preg_match( '/<svg\b.*<\/svg>/is', $custom, $match ) ? wp_kses( $match[0], svg_allowed() ) : '';
	} else {
		$shapes = config( 'shapes' );
		$svg    = isset( $shapes[ $name ] ) ? $shapes[ $name ]['svg'] : '';
	}

	// WordPress 7.2 lower-cases attribute names, but SVG names are case-sensitive.
	$svg = str_ireplace(
		array( ' viewbox=', ' preserveaspectratio=', ' gradientunits=', ' gradienttransform=' ),
		array( ' viewBox=', ' preserveAspectRatio=', ' gradientUnits=', ' gradientTransform=' ),
		$svg
	);

	return $svg ? preg_replace( '/<svg\b/i', '<svg aria-hidden="true" focusable="false"', $svg, 1 ) : '';
}

/**
 * An icon wrapped for use next to text.
 *
 * @param string $name   Icon name.
 * @param string $custom Custom SVG markup.
 */
function icon( string $name, string $custom = '' ): string {
	$svg = $name ? svg( $name, $custom ) : '';

	return $svg ? '<span class="bb-icon">' . $svg . '</span>' : '';
}
