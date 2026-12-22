<?php
/**
 * Accordion block. Built on <details>, so it works without JavaScript.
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
static $bizbase_count = 0;

$bizbase_name = 'bb-accordion-' . ( ++$bizbase_count );

// Inner blocks render first, so nested accordions already carry data-group.
$bizbase_html = new \WP_HTML_Tag_Processor( $content );

while ( $bizbase_html->next_tag(
	array(
		'tag_name'   => 'details',
		'class_name' => 'bb-accordion__item',
	)
) ) {
	if ( null !== $bizbase_html->get_attribute( 'data-group' ) ) {
		continue;
	}

	$bizbase_html->set_attribute( 'data-group', $bizbase_name );

	// Items with the same name close each other.
	if ( $attributes['exclusive'] ) {
		$bizbase_html->set_attribute( 'name', $bizbase_name );
	}
}

printf(
	'<div %1$s>%2$s</div>',
	wrapper_attributes( $block, 'bb-accordion bb-accordion--' . one_of( $attributes['icon'], array( 'chevron', 'plus', 'none' ) ) ),
	$bizbase_html->get_updated_html()
);
