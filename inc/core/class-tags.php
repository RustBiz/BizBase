<?php
/**
 * Registry of dynamic tags. See tags.php for the functions that use it.
 *
 * @package BizBase
 */

namespace BizBase;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Tag registry.
 */
final class Tags {

	/**
	 * Name => definition.
	 *
	 * @var array[]
	 */
	public static array $all = array();
}
