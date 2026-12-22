<?php
/**
 * Grid block.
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
$bizbase_tag   = one_of( $attributes['tagName'], array( 'div', 'section', 'ul', 'ol' ) );
$bizbase_style = implode( ';', array_filter( array( column_style( $attributes ), background_style( $attributes ) ) ) );

printf( '<%1$s %2$s>%3$s</%1$s>', $bizbase_tag, wrapper_attributes( $block, 'bb-grid', array( 'style' => $bizbase_style ) ), $content );
