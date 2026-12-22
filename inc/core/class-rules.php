<?php
/**
 * Registry of display rules. See rules.php for the functions that use it.
 *
 * @package BizBase
 */

namespace BizBase;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Rule registry.
 */
final class Rules {

	/**
	 * Name => definition.
	 *
	 * @var array[]
	 */
	public static array $all = array();
}
