<?php
/**
 * Button block.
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
$bizbase_text = tags_to_html( $attributes['text'] );
$bizbase_icon = icon( isset( $attributes['icon'] ) ? $attributes['icon'] : '', isset( $attributes['customIcon'] ) ? $attributes['customIcon'] : '' );

if ( '' === trim( wp_strip_all_tags( $bizbase_text ) ) && ! $bizbase_icon ) {
	return;
}

$bizbase_link = link_attributes( $attributes );

// The address was a dynamic tag with no value, so there is nowhere to go.
if ( ! $bizbase_link && ! empty( $attributes['url'] ) ) {
	return;
}

$bizbase_text = '' === trim( $bizbase_text ) ? '' : "<span>{$bizbase_text}</span>";
$bizbase_text = $attributes['iconAfter'] ? $bizbase_text . $bizbase_icon : $bizbase_icon . $bizbase_text;

printf(
	'<%1$s %2$s>%3$s</%1$s>',
	$bizbase_link ? 'a' : 'button',
	wrapper_attributes(
		$block,
		'bb-button bb-button--' . one_of( $attributes['variant'], array( 'primary', 'outline', 'light', 'plain' ) ),
		$bizbase_link ? $bizbase_link : array( 'type' => 'button' )
	),
	$bizbase_text
);
