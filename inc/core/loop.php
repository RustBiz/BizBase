<?php
/**
 * Loop context: what the Query block is currently looping over.
 *
 * Dynamic tags and rules read from here, so {{loop_item}}, {{term_title}} and
 * {{loop_index}} give the right value inside nested loops.
 *
 * @package BizBase
 */

namespace BizBase;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The post that dynamic tags and rules refer to. 0 when there is none, for
 * example in the header of an archive.
 *
 * @return int
 */
function current_post_id(): int {
	$loop = Loop::current( 'post' );

	if ( $loop ) {
		return $loop['item']->ID;
	}

	$is_rest = defined( 'REST_REQUEST' ) && REST_REQUEST;

	if ( is_singular() || in_the_loop() || $is_rest || is_admin() ) {
		return (int) get_the_ID();
	}

	// The page assigned as the blog page.
	if ( is_home() && ! is_front_page() ) {
		return (int) get_option( 'page_for_posts' );
	}

	return 0;
}

/**
 * The term that dynamic tags refer to: the looped term, or the archive's term.
 *
 * @return \WP_Term|null
 */
function current_term(): ?\WP_Term {
	$loop = Loop::current( 'term' );

	if ( $loop ) {
		return $loop['item'];
	}

	$object = get_queried_object();

	return $object instanceof \WP_Term ? $object : null;
}
