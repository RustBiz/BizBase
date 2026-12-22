<?php
/**
 * One accordion item.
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
$bizbase_title = tags_to_html( $attributes['title'] );

if ( '' === trim( wp_strip_all_tags( $bizbase_title ) ) ) {
	return;
}

$bizbase_tag = one_of( $attributes['titleTag'], array( 'span', 'h2', 'h3', 'h4', 'h5', 'h6' ) );

printf(
	'<details %1$s%2$s><summary class="bb-accordion__title"><%3$s>%4$s</%3$s></summary><div class="bb-accordion__content">%5$s</div></details>',
	wrapper_attributes( $block, 'bb-accordion__item' ),
	$attributes['open'] ? ' open' : '',
	$bizbase_tag,
	$bizbase_title,
	$content
);
