<?php
/**
 * Tabs block. Renders its own panels so it can skip hidden tabs.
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
$bizbase_tabs   = '';
$bizbase_panels = '';
$bizbase_first  = true;
$bizbase_used   = array();

foreach ( $block->parsed_block['innerBlocks'] as $bizbase_inner ) {
	// Empty when a display rule hides the tab.
	$bizbase_panel = 'bizbase/tab-item' === $bizbase_inner['blockName'] ? render_block( $bizbase_inner ) : '';

	// WordPress has not checked the types of these yet, so ignore anything but text.
	$bizbase_attrs = array_filter( $bizbase_inner['attrs'], 'is_string' );
	$bizbase_title = tags_to_html( $bizbase_attrs['title'] ?? '' );

	if ( '' === $bizbase_panel || '' === trim( wp_strip_all_tags( $bizbase_title ) ) ) {
		continue;
	}

	// The ID comes from the title, so a link such as /services/#pricing opens that tab.
	$bizbase_slug = ! empty( $bizbase_attrs['anchor'] ) ? $bizbase_attrs['anchor'] : sanitize_title( wp_strip_all_tags( $bizbase_title ) );
	$bizbase_slug = $bizbase_slug ? $bizbase_slug : 'tab';

	if ( isset( $bizbase_used[ $bizbase_slug ] ) ) {
		$bizbase_slug = wp_unique_id( $bizbase_slug . '-' );
	}

	$bizbase_used[ $bizbase_slug ] = true;

	$bizbase_tabs .= '<button' . html_attributes(
		array(
			'type'          => 'button',
			'role'          => 'tab',
			'class'         => 'bb-tabs__tab',
			'id'            => "tab-{$bizbase_slug}",
			'aria-controls' => $bizbase_slug,
			'aria-selected' => $bizbase_first ? 'true' : 'false',
			'tabindex'      => $bizbase_first ? null : '-1',
		)
	) . ">{$bizbase_title}</button>";

	$bizbase_html = new \WP_HTML_Tag_Processor( $bizbase_panel );
	$bizbase_html->next_tag( array( 'class_name' => 'bb-tabs__panel' ) );
	$bizbase_html->set_attribute( 'id', $bizbase_slug );
	$bizbase_html->set_attribute( 'aria-labelledby', "tab-{$bizbase_slug}" );

	if ( ! $bizbase_first ) {
		$bizbase_html->set_attribute( 'hidden', true );
	}

	$bizbase_panels .= $bizbase_html->get_updated_html();
	$bizbase_first   = false;
}

if ( ! $bizbase_tabs ) {
	return;
}

printf(
	'<div %1$s><div class="bb-tabs__list" role="tablist"%2$s>%3$s</div>%4$s</div>',
	wrapper_attributes( $block, 'bb-tabs' . ( $attributes['vertical'] ? ' bb-tabs--vertical' : '' ) ),
	html_attributes(
		array(
			'aria-label'       => ! empty( $attributes['label'] ) ? $attributes['label'] : null,
			'aria-orientation' => $attributes['vertical'] ? 'vertical' : null,
		)
	),
	$bizbase_tabs,
	$bizbase_panels
);
