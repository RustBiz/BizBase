<?php
/**
 * Show or hide any block with rules.
 *
 * Saved in the block's "bbRules" attribute. A hidden block is never rendered, so
 * its HTML, scripts and queries are not on the page.
 *
 * @package BizBase
 */

namespace BizBase;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Last, because a WordPress callback on this hook always returns null and would
// undo the result of any callback before it.
add_filter( 'pre_render_block', __NAMESPACE__ . '\hide_block_by_rules', PHP_INT_MAX, 2 );
/**
 * Return an empty string instead of the block when its rules fail.
 *
 * @param string|null $pre   Null to render as normal.
 * @param array       $block Parsed block.
 */
function hide_block_by_rules( $pre, array $block ): ?string {
	if ( empty( $block['attrs']['bbRules'] ) ) {
		return $pre;
	}

	return rules_pass( $block['attrs']['bbRules'] ) ? $pre : '';
}
