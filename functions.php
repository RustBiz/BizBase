<?php
/**
 * BizBase bootstrap.
 *
 * This file only defines constants and loads modules. Each feature lives in its
 * own file, so a feature can be changed, added or removed on its own.
 *
 * HOW TO EXTEND
 * -------------
 * New feature ........ add a file to /inc/features and list it in modules().
 * New block .......... copy a folder in /blocks. Folders are found automatically
 *                      (see /inc/blocks.php for what each file does).
 * New theme setting .. add a row to /inc/config/settings.php. The Customizer
 *                      control, default and sanitizing follow from that row.
 * New style control .. add a row to /inc/config/styles.php.
 * New dynamic tag .... call BizBase\register_tag() (see /inc/core/tags-library.php).
 * New display rule ... call BizBase\register_rule() (see /inc/core/rules-library.php).
 * New shape or icon .. add a row to /inc/config/shapes.php.
 * New starter layout . add a file to /patterns (WordPress loads it by itself).
 *
 * This file loads BEFORE the parent theme's functions.php. Do not call
 * generate_*() functions at load time; call them inside hooks.
 *
 * @package BizBase
 */

namespace BizBase;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'BIZBASE_VERSION', '1.2.1' );
define( 'BIZBASE_DIR', get_stylesheet_directory() );
define( 'BIZBASE_URI', get_stylesheet_directory_uri() );

/**
 * The files to load, in order. Paths are relative to /inc, without ".php".
 * Everything in core/ must come before features/.
 *
 * @return string[]
 */
function modules(): array {
	return array(
		// Shared engines. Features and blocks depend on these.
		'core/helpers',
		'core/settings',
		'core/class-loop',
		'core/loop',
		'core/acf',
		'core/class-styles',
		'core/styles',
		'core/class-tags',
		'core/tags',
		'core/tags-library',
		'core/class-rules',
		'core/rules',
		'core/rules-library',
		'core/svg',
		'core/images',
		'core/query',

		// Block registration.
		'blocks',

		// Features.
		'features/assets',
		'features/attributes',
		'features/block-rules',
		'features/page-options',
		'features/class-elements-controller',
		'features/elements',
		'features/popups',
		'features/phone',
		'features/nav',
		'features/menus',
		'features/menu-rules',
		'features/blog',
		'features/design',
		'features/roles',

		// Back end.
		'admin/customizer',
		'admin/editor',
		'admin/panel',
		'admin/panel-roles',
		'admin/panel-tools',
		'admin/updates',
	);
}

foreach ( modules() as $bizbase_module ) {
	require_once BIZBASE_DIR . '/inc/' . $bizbase_module . '.php';
}
unset( $bizbase_module );

add_action(
	'after_setup_theme',
	function () {
		load_child_theme_textdomain( 'bizbase', BIZBASE_DIR . '/languages' );
	}
);
