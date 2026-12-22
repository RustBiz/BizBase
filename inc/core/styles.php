<?php
/**
 * Turns the style settings saved on a block into CSS.
 *
 * How it works:
 * - A block stores its styles as { base: {}, hover: {}, tablet: {}, mobile: {} }.
 * - The class name is a hash of those styles. Two blocks with the same styles
 *   share one class and one rule, and copying a block needs no new ID.
 * - CSS for the main content and active elements is printed in <head>. CSS for
 *   anything else (widgets, posts in a loop) goes through late_css().
 *
 * The allowed properties come from /inc/config/styles.php. The editor preview
 * repeats this logic in /assets/js/editor/styles.js. Change both together.
 *
 * @package BizBase
 */

namespace BizBase;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'wp_enqueue_scripts', __NAMESPACE__ . '\print_block_css', 60 );
/**
 * Print the CSS of the current page's blocks in <head>.
 */
function print_block_css(): void {
	$sources = array();

	if ( is_singular() ) {
		$post = get_queried_object();

		if ( $post instanceof \WP_Post && ! post_password_required( $post ) ) {
			$sources[] = $post->post_content;
		}
	}

	/**
	 * Add block markup whose CSS belongs in <head>. Elements use this.
	 *
	 * @param string[] $sources Block markup.
	 */
	$sources = apply_filters( 'bizbase_css_sources', $sources );
	$css     = '';

	foreach ( $sources as $source ) {
		if ( str_contains( $source, '<!-- wp:' ) ) {
			$css .= Styles::blocks_css( parse_blocks( $source ) );
		}
	}

	if ( $css ) {
		wp_add_inline_style( 'bizbase', $css );
	}
}

add_filter( 'render_block', __NAMESPACE__ . '\prepend_block_css', 50, 2 );
/**
 * Add the CSS of a block that was not covered by print_block_css().
 *
 * @param string $html  Rendered block.
 * @param array  $block Parsed block.
 */
function prepend_block_css( $html, array $block ): string {
	if ( '' === $html || empty( $block['blockName'] ) || ! str_starts_with( $block['blockName'], 'bizbase/' ) ) {
		return $html;
	}

	// Output made here is often thrown away (SEO descriptions, excerpts), so do
	// not mark its CSS as printed.
	if ( doing_action( 'wp_head' ) || doing_filter( 'get_the_excerpt' ) ) {
		return $html;
	}

	$css = Styles::block_css( $block['blockName'], $block['attrs'] );

	return late_css( $css ) . $html;
}

/**
 * Add CSS that is found after <head> was sent.
 *
 * WordPress holds the page back and moves late styles into <head>, because a
 * <style> tag in the body is not valid HTML. Where it does not do that (REST
 * API, feeds, or a plugin that turned it off), the CSS is returned as a <style>
 * tag to print in place, so that the page never shows without its styles.
 *
 * @param string $css CSS.
 * @return string HTML to print, or ''.
 */
function late_css( string $css ): string {
	if ( '' === $css ) {
		return '';
	}

	$moves_to_head = did_action( 'wp_template_enhancement_output_buffer_started' )
		&& has_action( 'wp_template_enhancement_output_buffer_started', 'wp_hoist_late_printed_styles' )
		&& ! did_action( 'wp_print_footer_scripts' )
		&& ! is_embed()
		&& ! is_feed();

	if ( ! $moves_to_head ) {
		return "<style>{$css}</style>";
	}

	// No file, only inline CSS. load-more.js looks for this name.
	wp_register_style( 'bizbase-late', false, array(), BIZBASE_VERSION );
	wp_enqueue_style( 'bizbase-late' );
	wp_add_inline_style( 'bizbase-late', $css );

	return '';
}
