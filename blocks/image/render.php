<?php
/**
 * Image block.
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
$bizbase_image = image_html( $attributes );

if ( ! $bizbase_image ) {
	return;
}

$bizbase_link    = link_attributes( $attributes );
$bizbase_caption = tags_to_html( $attributes['caption'] );

if ( $bizbase_link ) {
	$bizbase_image = '<a' . html_attributes( $bizbase_link ) . '>' . $bizbase_image . '</a>';
}

printf(
	'<figure %1$s>%2$s%3$s</figure>',
	wrapper_attributes( $block, 'bb-image' ),
	$bizbase_image,
	$bizbase_caption ? "<figcaption>{$bizbase_caption}</figcaption>" : ''
);
