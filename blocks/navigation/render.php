<?php
/**
 * Navigation block. The menu itself is made by render_nav().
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
echo render_nav(
	array(
		'menu'        => $attributes['menu'],
		'label'       => ! empty( $attributes['label'] ) ? $attributes['label'] : __( 'Main menu', 'bizbase' ),
		'attributes'  => wrapper_attributes( $block, 'bb-navigation' ),
		'mobile'      => one_of( $attributes['mobile'], array( 'offcanvas', 'dropdown', 'none' ) ),
		'style'       => $attributes['panelStyle'],
		'breakpoint'  => $attributes['breakpoint'],
		'submenu'     => $attributes['submenu'],
		'vertical'    => $attributes['vertical'],
		'toggle_text' => $attributes['toggleText'],
	)
);
