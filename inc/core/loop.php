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
 * A stack of loop entries. The last one is the innermost loop.
 */
final class Loop {

	/**
	 * Entries: type (post, term, row), item, index (from 1), count.
	 *
	 * @var array[]
	 */
	private static $stack = array();

	/**
	 * Enter a loop item.
	 *
	 * @param string $type  post, term or row.
	 * @param mixed  $item  WP_Post, WP_Term or an array of repeater values.
	 * @param int    $index Position, starting at 1.
	 * @param int    $count Total items in this loop.
	 */
	public static function push( $type, $item, $index, $count ) {
		self::$stack[] = compact( 'type', 'item', 'index', 'count' );
	}

	/**
	 * Leave the current loop item.
	 */
	public static function pop() {
		array_pop( self::$stack );
	}

	/**
	 * The innermost entry, or the innermost entry of one type.
	 *
	 * @param string $type Optional type.
	 * @return array|null
	 */
	public static function current( $type = '' ) {
		foreach ( array_reverse( self::$stack ) as $entry ) {
			if ( ! $type || $type === $entry['type'] ) {
				return $entry;
			}
		}

		return null;
	}
}

/**
 * The post that dynamic tags and rules refer to. 0 when there is none, for
 * example in the header of an archive.
 *
 * @return int
 */
function current_post_id() {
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
function current_term() {
	$loop = Loop::current( 'term' );

	if ( $loop ) {
		return $loop['item'];
	}

	$object = get_queried_object();

	return $object instanceof \WP_Term ? $object : null;
}
