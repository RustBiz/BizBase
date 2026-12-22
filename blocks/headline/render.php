<?php
/**
 * Headline block.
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
$bizbase_text = tags_to_html( $attributes['content'] );

// Nothing to show, for example an empty custom field.
if ( '' === trim( wp_strip_all_tags( $bizbase_text ) ) ) {
	return;
}

$bizbase_tag  = one_of( $attributes['tagName'], array( 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'p', 'div' ), 'h2' );
$bizbase_icon = icon( isset( $attributes['icon'] ) ? $attributes['icon'] : '', isset( $attributes['customIcon'] ) ? $attributes['customIcon'] : '' );
$bizbase_link = link_attributes( $attributes );

if ( $bizbase_link ) {
	$bizbase_text = '<a' . html_attributes( $bizbase_link ) . '>' . $bizbase_text . '</a>';
}

if ( $bizbase_icon ) {
	$bizbase_text = "<span>{$bizbase_text}</span>";
	$bizbase_text = $attributes['iconAfter'] ? $bizbase_text . $bizbase_icon : $bizbase_icon . $bizbase_text;
}

printf( '<%1$s %2$s>%3$s</%1$s>', $bizbase_tag, wrapper_attributes( $block, 'bb-headline' . ( $bizbase_icon ? ' has-icon' : '' ) ), $bizbase_text );
