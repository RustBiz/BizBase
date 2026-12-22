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

// Stands for "nothing left to show". WordPress would treat an empty excerpt as a
// missing one, and build it again from the full text.
const EMPTY_EXCERPT = "\u{200B}";

add_filter( 'get_the_excerpt', __NAMESPACE__ . '\excerpt_without_hidden_blocks', 9, 2 );
/**
 * Leave hidden blocks out of automatic excerpts. WordPress takes the text out of
 * groups and containers without rendering them, so hide_block_by_rules() never
 * sees the rules on the outer block.
 *
 * @param string        $excerpt Excerpt written by the author, or ''.
 * @param \WP_Post|null $post    Post.
 */
function excerpt_without_hidden_blocks( $excerpt, $post = null ): string {
	$post = get_post( $post );

	if ( '' !== trim( (string) $excerpt ) || ! $post || ! str_contains( $post->post_content, '"bbRules"' ) ) {
		return (string) $excerpt;
	}

	$copy               = clone $post;
	$copy->post_content = serialize_blocks( visible_blocks( parse_blocks( $post->post_content ) ) );
	// Stops get_post() from loading the original again.
	$copy->filter = 'raw';

	$excerpt = wp_trim_excerpt( '', $copy );

	return '' === trim( $excerpt ) ? EMPTY_EXCERPT : $excerpt;
}

add_filter(
	'get_the_excerpt',
	function ( $excerpt ) {
		return EMPTY_EXCERPT === $excerpt ? '' : $excerpt;
	},
	11
);

/**
 * Remove blocks whose rules fail, at any depth.
 *
 * @param array $blocks Parsed blocks.
 * @return array Parsed blocks.
 */
function visible_blocks( array $blocks ): array {
	$visible = array();

	foreach ( $blocks as $block ) {
		if ( ! empty( $block['attrs']['bbRules'] ) && ! rules_pass( $block['attrs']['bbRules'] ) ) {
			continue;
		}

		if ( $block['innerBlocks'] ) {
			$children = array();
			$content  = array();
			$position = 0;

			// innerContent holds HTML, with null in the place of each inner block.
			foreach ( $block['innerContent'] as $part ) {
				if ( null !== $part ) {
					$content[] = $part;
					continue;
				}

				$child = visible_blocks( array( $block['innerBlocks'][ $position++ ] ) );

				if ( $child ) {
					$children[] = $child[0];
					$content[]  = null;
				}
			}

			$block['innerBlocks']  = $children;
			$block['innerContent'] = $content;
		}

		$visible[] = $block;
	}

	return $visible;
}
