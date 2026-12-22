<?php
/**
 * Block registration.
 *
 * Every folder in /blocks is one block and is picked up automatically:
 *
 *   block.json   Name, title, attributes. May hold a "bizbase" key:
 *                  styleTargets  Extra style groups: attribute => { label, selector }.
 *                  skipInner     True if render.php renders the inner blocks itself.
 *   render.php   Front-end HTML. Gets $attributes, $content and $block.
 *   edit.js      Editor UI. Calls bizbase.registerBlock( name, { edit } ).
 *   style.css    Optional. Loaded on the front end and in the editor.
 *   view.js      Optional. Loaded only on pages that use the block.
 *
 * Every BizBase block gets these attributes without listing them:
 *   styles       Handled by /inc/core/styles.php.
 *   anchor       HTML id.
 * Every block of any kind gets:
 *   bbRules      Display rules. See /inc/features/block-rules.php.
 *   bbAttrs      Custom HTML attributes. See /inc/features/attributes.php.
 *
 * There is no build step. The files run as they are.
 *
 * @package BizBase
 */

namespace BizBase;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Block folders as folder name => decoded block.json.
 *
 * @return array
 */
function block_folders(): array {
	static $folders = null;

	if ( null === $folders ) {
		$folders = array();

		foreach ( (array) glob( BIZBASE_DIR . '/blocks/*/block.json' ) as $file ) {
			$folders[ basename( dirname( $file ) ) ] = json_decode( file_get_contents( $file ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions -- Local theme file.
		}
	}

	return $folders;
}

/**
 * The "bizbase" settings from a block's block.json.
 *
 * @param string $block_name Full block name.
 * @return array
 */
function block_options( string $block_name ): array {
	$folder = str_replace( 'bizbase/', '', $block_name );
	$all    = block_folders();

	return isset( $all[ $folder ]['bizbase'] ) ? $all[ $folder ]['bizbase'] : array();
}

/**
 * Which attributes of a block hold styles, and which selector each one styles.
 *
 * @param string $block_name Full block name.
 * @return array Attribute => array( label, selector ).
 */
function style_targets( string $block_name ): array {
	$options = block_options( $block_name );
	$targets = $options['styleTargets'] ?? array();

	return $targets + array(
		'styles' => array(
			'label'    => '',
			'selector' => '',
		),
	);
}

/**
 * URL and version for a theme file. The version changes when the file does.
 *
 * @param string $path Path inside the theme.
 * @return string[] The URL, then the version.
 */
function asset( string $path ): array {
	$file = BIZBASE_DIR . '/' . $path;

	return array( BIZBASE_URI . '/' . $path, file_exists( $file ) ? (string) filemtime( $file ) : BIZBASE_VERSION );
}

add_action( 'init', __NAMESPACE__ . '\register_blocks', 9 );
/**
 * Register each block and the scripts and styles in its folder.
 */
function register_blocks(): void {
	foreach ( block_folders() as $folder => $json ) {
		$args = array();

		if ( file_exists( BIZBASE_DIR . "/blocks/{$folder}/style.css" ) ) {
			list( $url, $version ) = asset( "blocks/{$folder}/style.css" );
			wp_register_style( "bizbase-{$folder}", $url, array(), $version );
			$args['style_handles'] = array( "bizbase-{$folder}" );
		}

		if ( file_exists( BIZBASE_DIR . "/blocks/{$folder}/view.js" ) ) {
			list( $url, $version ) = asset( "blocks/{$folder}/view.js" );
			wp_register_script(
				"bizbase-{$folder}-view",
				$url,
				array(),
				$version,
				array(
					'strategy'  => 'defer',
					'in_footer' => true,
				)
			);
			$args['view_script_handles'] = array( "bizbase-{$folder}-view" );
		}

		if ( ! empty( $json['bizbase']['skipInner'] ) ) {
			$args['skip_inner_blocks'] = true;
		}

		register_block_type( BIZBASE_DIR . "/blocks/{$folder}", $args );
	}
}

add_filter( 'block_categories_all', __NAMESPACE__ . '\block_category' );
/**
 * Put the BizBase category first in the inserter.
 *
 * @param array $categories Existing categories.
 */
function block_category( array $categories ): array {
	array_unshift(
		$categories,
		array(
			'slug'  => 'bizbase',
			'title' => __( 'BizBase', 'bizbase' ),
		)
	);

	return $categories;
}

add_action(
	'init',
	function () {
		// The patterns themselves are files in /patterns.
		register_block_pattern_category( 'bizbase', array( 'label' => __( 'BizBase', 'bizbase' ) ) );
	},
	9
);

add_filter( 'register_block_type_args', __NAMESPACE__ . '\shared_block_attributes', 10, 2 );
/**
 * Add the shared attributes described at the top of this file.
 *
 * @param array  $args Block type arguments.
 * @param string $name Block name.
 */
function shared_block_attributes( array $args, string $name ): array {
	$attributes = isset( $args['attributes'] ) && is_array( $args['attributes'] ) ? $args['attributes'] : array();

	$attributes += array(
		'bbRules' => array( 'type' => 'object' ),
		'bbAttrs' => array( 'type' => 'array' ),
	);

	if ( str_starts_with( $name, 'bizbase/' ) ) {
		$attributes['anchor'] = array( 'type' => 'string' );

		foreach ( style_targets( $name ) as $attribute => $target ) {
			$attributes += array( $attribute => array( 'type' => 'object' ) );
		}
	}

	$args['attributes'] = $attributes;

	return $args;
}

add_filter(
	'excerpt_allowed_blocks',
	function ( $blocks ) {
		// Without this, WordPress leaves our text out of automatic excerpts.
		return array_merge( $blocks, array( 'bizbase/text', 'bizbase/headline' ) );
	}
);

add_filter(
	'excerpt_allowed_wrapper_blocks',
	function ( $blocks ) {
		return array_merge( $blocks, array( 'bizbase/container', 'bizbase/grid' ) );
	}
);

/*
-------------------------------------------------------------------------
 * Helpers for render.php files.
 */

/**
 * Attributes for a block's outer element: class, id, inline style and extras.
 *
 * @param \WP_Block $block   Block instance.
 * @param string    $classes Extra classes.
 * @param array     $extra   Other attributes. Values are escaped here.
 * @return string Ready to print inside the opening tag.
 */
function wrapper_attributes( \WP_Block $block, string $classes = '', array $extra = array() ): string {
	$attributes = $block->attributes;

	$extra['class'] = trim( $classes . ' ' . Styles::class_name( $block->name, $block->parsed_block['attrs'] ) );

	if ( ! empty( $attributes['anchor'] ) ) {
		$extra['id'] = $attributes['anchor'];
	}

	return get_block_wrapper_attributes( array_filter( $extra, 'is_string' ) );
}

/**
 * Background image style for containers and headers. The image address may hold
 * a dynamic tag, so this is printed inline instead of in the shared CSS.
 *
 * @param array $attributes Block attributes: bgImage and bgOverlay.
 * @return string CSS declaration or ''.
 */
function background_style( array $attributes ): string {
	$url = ! empty( $attributes['bgImage'] ) ? tags_to_url( $attributes['bgImage'] ) : '';

	if ( ! $url ) {
		return '';
	}

	$layers  = array();
	$overlay = isset( $attributes['bgOverlay'] ) ? Styles::clean_value( $attributes['bgOverlay'] ) : '';

	if ( $overlay ) {
		$layers[] = str_contains( $overlay, 'gradient(' ) ? $overlay : "linear-gradient({$overlay},{$overlay})";
	}

	// esc_url() leaves brackets and quotes that would end url("") early.
	$layers[] = 'url("' . str_replace( array( '"', "'", '(', ')', '&#038;' ), array( '%22', '%27', '%28', '%29', '&' ), $url ) . '")';

	return 'background-image:' . implode( ',', $layers );
}

/**
 * Link attributes for Button, Image and Headline.
 *
 * @param array $attributes Block attributes: url, newTab, rel.
 * @return array Empty when there is no link.
 */
function link_attributes( array $attributes ): array {
	$url = ! empty( $attributes['url'] ) ? tags_to_url( $attributes['url'] ) : '';

	if ( ! $url ) {
		return array();
	}

	$new_tab = ! empty( $attributes['newTab'] );
	$rel     = trim( ( $attributes['rel'] ?? '' ) . ( $new_tab ? ' noopener' : '' ) );

	return array(
		'href'   => html_entity_decode( $url, ENT_QUOTES, 'UTF-8' ),
		'target' => $new_tab ? '_blank' : null,
		'rel'    => $rel ? $rel : null,
	);
}

/**
 * CSS variables for blocks with column settings: columns, columnsTablet,
 * columnsMobile and gap.
 *
 * @param array $attributes Block attributes.
 */
function column_style( array $attributes ): string {
	return sprintf(
		'--bb-cols:%d;--bb-cols-tablet:%d;--bb-cols-mobile:%d;--bb-gap:%dpx',
		max( 1, (int) $attributes['columns'] ),
		max( 1, (int) $attributes['columnsTablet'] ),
		max( 1, (int) $attributes['columnsMobile'] ),
		max( 0, isset( $attributes['gap'] ) ? (int) $attributes['gap'] : 24 )
	);
}

/**
 * Render a list of parsed inner blocks. For blocks with "skipInner".
 *
 * @param array $blocks Parsed blocks.
 */
function render_blocks( array $blocks ): string {
	$html = '';

	foreach ( $blocks as $block ) {
		$html .= render_block( $block );
	}

	return $html;
}
