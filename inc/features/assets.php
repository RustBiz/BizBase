<?php
/**
 * Front-end CSS and JavaScript that is not tied to one block.
 *
 * Scripts are registered here and enqueued by the feature that needs them, so
 * pages do not load code they do not use.
 *
 * @package BizBase
 */

namespace BizBase;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'init', __NAMESPACE__ . '\register_assets' );
/**
 * Register shared files.
 */
function register_assets(): void {
	list( $url, $version ) = asset( 'assets/css/bizbase.css' );
	wp_register_style( 'bizbase', $url, array(), $version );

	foreach ( array( 'menus', 'load-more', 'popups' ) as $name ) {
		list( $url, $version ) = asset( "assets/js/front/{$name}.js" );
		wp_register_script(
			"bizbase-{$name}",
			$url,
			array(),
			$version,
			array(
				'strategy'  => 'defer',
				'in_footer' => true,
			)
		);
	}

	wp_localize_script(
		'bizbase-load-more',
		'bizbaseLoadMore',
		array(
			'loading' => __( 'Loading more', 'bizbase' ),
			'loaded'  => __( 'More items loaded', 'bizbase' ),
			'error'   => __( 'Could not load more. Try again.', 'bizbase' ),
		)
	);
}

add_action( 'wp_enqueue_scripts', __NAMESPACE__ . '\enqueue_assets', 20 );
/**
 * Load the base stylesheet after GeneratePress.
 */
function enqueue_assets(): void {
	wp_enqueue_style( 'bizbase' );
	wp_add_inline_style( 'bizbase', css_variables() );
}

/**
 * Values from GeneratePress that our CSS needs.
 */
function css_variables(): string {
	return sprintf( ':root{--bb-container:%dpx}', absint( generate_get_option( 'container_width' ) ) );
}
