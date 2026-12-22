<?php
/**
 * Phone block. Without its own number it shows the site number.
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

echo render_phone( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in render_phone().
	array(
		'number'     => $attributes['number'] ? $attributes['number'] : (string) setting( 'phone' ),
		'label'      => $attributes['label'],
		'icon'       => $attributes['icon'],
		'compact'    => $attributes['compact'],
		'attributes' => wrapper_attributes( $block, 'bb-phone' . ( $attributes['compact'] ? ' bb-phone--compact' : '' ) ),
	)
);
