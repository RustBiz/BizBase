<?php
/**
 * Block editor scripts and the data they need.
 *
 * Script files (in /assets/js/editor), in the order they depend on each other:
 *   core.js        window.bizbase: shared components and registerBlock().
 *   styles.js      Style controls and CSS preview.
 *   rules.js       Rules builder.
 *   tags.js        Dynamic tag picker for any text field.
 *   fields.js      Setting groups that several blocks share.
 *   extensions.js  Rules and HTML attributes on every block.
 *   elements.js    Settings sidebar for elements.
 *   menu-rules.js  Rules on Appearance > Menus.
 * Each block's own editor code is in /blocks/{name}/edit.js.
 *
 * @package BizBase
 */

namespace BizBase;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Register the editor scripts. Also used on Appearance > Menus.
 */
function register_editor_scripts(): void {
	if ( wp_script_is( 'bizbase-core', 'registered' ) ) {
		return;
	}

	$base = array( 'wp-element', 'wp-components', 'wp-i18n', 'wp-data', 'wp-api-fetch', 'wp-url' );
	$full = array_merge( $base, array( 'wp-blocks', 'wp-block-editor', 'wp-hooks', 'wp-compose' ) );

	$scripts = array(
		'core'       => $base,
		'rules'      => array( 'bizbase-core' ),
		'menu-rules' => array( 'bizbase-rules' ),
		'styles'     => array_merge( $full, array( 'bizbase-core' ) ),
		'tags'       => array_merge( $full, array( 'bizbase-core', 'wp-rich-text' ) ),
		'fields'     => array( 'bizbase-styles', 'bizbase-tags' ),
		'extensions' => array( 'bizbase-fields', 'bizbase-rules' ),
		'elements'   => array( 'bizbase-extensions', 'wp-plugins', 'wp-editor', 'wp-core-data' ),
	);

	foreach ( $scripts as $name => $dependencies ) {
		list( $url, $version ) = asset( "assets/js/editor/{$name}.js" );
		wp_register_script( "bizbase-{$name}", $url, $dependencies, $version, true );
		wp_set_script_translations( "bizbase-{$name}", 'bizbase' );
	}

	list( $url, $version ) = asset( 'assets/css/editor.css' );
	wp_register_style( 'bizbase-editor', $url, array( 'wp-components' ), $version );

	wp_add_inline_script( 'bizbase-core', 'window.bizbaseData = ' . wp_json_encode( editor_data() ) . ';', 'before' );
}

add_action( 'enqueue_block_editor_assets', __NAMESPACE__ . '\enqueue_editor_scripts' );
/**
 * Load everything in the block editor.
 */
function enqueue_editor_scripts(): void {
	register_editor_scripts();

	wp_enqueue_script( 'bizbase-extensions' );
	wp_enqueue_style( 'bizbase-editor' );

	$screen = get_current_screen();

	if ( $screen && ELEMENT_TYPE === $screen->post_type ) {
		wp_enqueue_script( 'bizbase-elements' );
	}

	foreach ( array_keys( block_folders() ) as $folder ) {
		list( $url, $version ) = asset( "blocks/{$folder}/edit.js" );
		wp_enqueue_script( "bizbase-{$folder}-edit", $url, array( 'bizbase-extensions', 'wp-server-side-render', 'wp-core-data' ), $version, true );
		wp_set_script_translations( "bizbase-{$folder}-edit", 'bizbase' );
	}
}

add_action( 'enqueue_block_assets', __NAMESPACE__ . '\enqueue_canvas_styles' );
/**
 * Base CSS inside the editor canvas, which is an iframe.
 */
function enqueue_canvas_styles(): void {
	if ( is_admin() ) {
		wp_enqueue_style( 'bizbase' );
		wp_add_inline_style( 'bizbase', css_variables() );

		// The width of the text column, so buttons can line up with it.
		$spacing = wp_parse_args( get_option( 'generate_spacing_settings', array() ), generate_spacing_get_defaults() );
		$width   = (int) generate_get_block_editor_content_width() - (int) $spacing['content_left'] - (int) $spacing['content_right'];
		wp_add_inline_style( 'bizbase', ":root{--bb-editor-column:{$width}px}" );
	}
}

/**
 * Data for the editor scripts.
 *
 * @return array
 */
function editor_data(): array {
	$style_targets    = array();
	$block_attributes = array();
	$menus            = array();
	$tags             = array();
	$rules            = array();

	foreach ( array_keys( block_folders() ) as $folder ) {
		$name = "bizbase/{$folder}";
		$type = \WP_Block_Type_Registry::get_instance()->get_registered( $name );

		$style_targets[ $name ]    = style_targets( $name );
		$block_attributes[ $name ] = $type ? $type->attributes : array();
	}

	foreach ( get_registered_nav_menus() as $location => $label ) {
		$menus[] = array(
			'value' => $location,
			/* translators: %s: menu location */
			'label' => sprintf( __( 'Location: %s', 'bizbase' ), $label ),
		);
	}

	foreach ( wp_get_nav_menus() as $menu ) {
		$menus[] = array(
			'value' => (string) $menu->term_id,
			'label' => $menu->name,
		);
	}

	foreach ( Tags::$all as $name => $tag ) {
		$tags[] = array(
			'name'    => $name,
			'label'   => $tag['label'],
			'group'   => $tag['group'],
			'options' => (object) $tag['options'],
		);
	}

	foreach ( Rules::$all as $name => $rule ) {
		$choices = is_callable( $rule['choices'] ) ? call_user_func( $rule['choices'] ) : $rule['choices'];
		$rules[] = array(
			'name'    => $name,
			'label'   => $rule['label'],
			'group'   => $rule['group'],
			'input'   => $rule['input'],
			'key'     => $rule['key'],
			'ops'     => $rule['ops'],
			'choices' => to_options( $choices ),
		);
	}

	return array(
		'styles'          => config( 'styles' ),
		'styleTargets'    => $style_targets,
		'blockAttributes' => $block_attributes,
		'media'           => array(
			'tablet' => generate_get_media_query( 'tablet' ),
			'mobile' => generate_get_media_query( 'mobile' ),
		),
		'shapes'          => config( 'shapes' ),
		'svgAllowed'      => array_map( 'array_keys', svg_allowed() ),
		'tags'            => $tags,
		'tagGroups'       => array(
			'site'    => __( 'Site', 'bizbase' ),
			'post'    => __( 'Post', 'bizbase' ),
			'archive' => __( 'Archive and terms', 'bizbase' ),
			'user'    => __( 'User', 'bizbase' ),
			'acf'     => __( 'ACF and loops', 'bizbase' ),
			'other'   => __( 'Other', 'bizbase' ),
		),
		'rules'           => $rules,
		'operators'       => rule_operators(),
		'menus'           => $menus,
		'postTypes'       => to_options( post_type_choices() ),
		'taxonomies'      => to_options( taxonomy_choices() ),
		'imageSizes'      => to_options( array_combine( get_intermediate_image_sizes(), get_intermediate_image_sizes() ) + array( 'full' => 'full' ) ),
		'elements'        => array(
			'types'    => element_types(),
			'hooks'    => to_options( element_hooks() ),
			'hide'     => to_options( hideable_parts() ),
			'defaults' => element_defaults(),
			'metaKey'  => ELEMENT_META,
		),
		'phone'           => (string) setting( 'phone' ),
		'limits'          => user_limits( 'settings' ),
		'hasAcf'          => has_acf(),
	);
}

/**
 * Turn value => label into the list format that select controls use.
 *
 * @param array $choices Value => label.
 */
function to_options( array $choices ): array {
	$options = array();

	foreach ( $choices as $value => $label ) {
		$options[] = array(
			'value' => (string) $value,
			'label' => (string) $label,
		);
	}

	return $options;
}
