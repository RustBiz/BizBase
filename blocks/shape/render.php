<?php
/**
 * Shape block. Decorative, so it is hidden from screen readers.
 *
 * @var array     $attributes Block attributes.
 * @var string    $content    Rendered inner blocks.
 * @var \WP_Block $block      Block instance.
 *
 * @package BizBase
 */

namespace BizBase;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- Values are escaped by the helper that makes them.
$bizbase_shape = $attributes['shape'];
$bizbase_svg   = svg( $bizbase_shape, isset( $attributes['customShape'] ) ? $attributes['customShape'] : '' );

if ( ! $bizbase_svg ) {
	return;
}

$bizbase_shapes = config( 'shapes' );
$bizbase_class  = array_filter(
	array(
		'bb-shape',
		'bb-shape--' . ( isset( $bizbase_shapes[ $bizbase_shape ] ) ? $bizbase_shapes[ $bizbase_shape ]['group'] : 'shape' ),
		'inline' === $attributes['placement'] ? '' : 'bb-shape--' . one_of( $attributes['placement'], array( 'top', 'bottom' ) ),
		$attributes['flipX'] ? 'is-flipped-x' : '',
		$attributes['flipY'] ? 'is-flipped-y' : '',
	)
);

printf( '<div %1$s>%2$s</div>', wrapper_attributes( $block, implode( ' ', $bizbase_class ), array( 'aria-hidden' => 'true' ) ), $bizbase_svg );
