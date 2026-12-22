<?php
/**
 * One tab panel. The Tabs block adds the ID and the tab button.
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
printf( '<div %1$s>%2$s</div>', wrapper_attributes( $block, 'bb-tabs__panel', array( 'role' => 'tabpanel' ) ), $content );
