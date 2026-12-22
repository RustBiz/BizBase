<?php
/**
 * Loop context: what the Query block is currently looping over.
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
	private static array $stack = array();

	/**
	 * Enter a loop item.
	 *
	 * @param string $type  post, term or row.
	 * @param mixed  $item  WP_Post, WP_Term or an array of repeater values.
	 * @param int    $index Position, starting at 1.
	 * @param int    $count Total items in this loop.
	 */
	public static function push( string $type, mixed $item, int $index, int $count ): void {
		self::$stack[] = compact( 'type', 'item', 'index', 'count' );
	}

	/**
	 * Leave the current loop item.
	 */
	public static function pop(): void {
		array_pop( self::$stack );
	}

	/**
	 * The innermost entry, or the innermost entry of one type.
	 *
	 * @param string $type Optional type.
	 * @return array|null
	 */
	public static function current( string $type = '' ): ?array {
		foreach ( array_reverse( self::$stack ) as $entry ) {
			if ( ! $type || $type === $entry['type'] ) {
				return $entry;
			}
		}

		return null;
	}
}
