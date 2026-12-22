<?php
/**
 * Text block.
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
if ( '' === trim( $bizbase_text ) ) {
	return;
}

$bizbase_tag = one_of( $attributes['tagName'], array( 'p', 'div', 'span', 'li', 'address' ) );

// Tags such as {{post_content}} hold whole paragraphs, which a <p> cannot contain.
if ( 'p' === $bizbase_tag && preg_match( '/<(p|div|ul|ol|h[1-6]|figure|table|blockquote|section|form)\b/i', $bizbase_text ) ) {
	$bizbase_tag = 'div';
}

printf( '<%1$s %2$s>%3$s</%1$s>', $bizbase_tag, wrapper_attributes( $block, 'bb-text' ), $bizbase_text );
