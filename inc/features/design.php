<?php
/**
 * Default look, background images and the footer copyright.
 *
 * @package BizBase
 */

namespace BizBase;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/*
-------------------------------------------------------------------------
 * Default palette and type. These are only defaults: anything saved in the
 * Customizer wins, so each client site can use its own colors without code.
 */

add_filter( 'generate_option_defaults', __NAMESPACE__ . '\default_options' );
/**
 * Rust palette for Customizer > Colors > Global Colors, plus layout defaults.
 *
 * @param array $defaults GeneratePress defaults.
 */
function default_options( array $defaults ): array {
	$colors = array(
		'contrast'   => array( __( 'Contrast', 'bizbase' ), '#1c1512' ),
		'contrast-2' => array( __( 'Contrast 2', 'bizbase' ), '#5c4a43' ),
		'contrast-3' => array( __( 'Contrast 3', 'bizbase' ), '#b5a69f' ),
		'base'       => array( __( 'Base', 'bizbase' ), '#ece6e3' ),
		'base-2'     => array( __( 'Base 2', 'bizbase' ), '#f7f4f3' ),
		'base-3'     => array( __( 'Base 3', 'bizbase' ), '#ffffff' ),
		'accent'     => array( __( 'Accent (rust)', 'bizbase' ), '#bf410b' ),
		'accent-2'   => array( __( 'Accent 2 (deep rust)', 'bizbase' ), '#8a2c06' ),
		'accent-3'   => array( __( 'Accent 3 (pale rust)', 'bizbase' ), '#fbe8df' ),
	);

	$defaults['global_colors'] = array();

	foreach ( $colors as $slug => list( $name, $color ) ) {
		$defaults['global_colors'][] = compact( 'name', 'slug', 'color' );
	}

	$defaults['underline_links'] = 'hover';

	$defaults['typography'] = array(
		default_type(
			'all-headings',
			array(
				'fontWeight'        => '700',
				'letterSpacing'     => '-0.02',
				'letterSpacingUnit' => 'em',
			)
		),
		default_type(
			'h1',
			array(
				'fontSize'       => '46',
				'fontSizeMobile' => '34',
				'lineHeight'     => '1.1',
				'lineHeightUnit' => 'em',
			)
		),
		default_type(
			'h2',
			array(
				'fontSize'       => '34',
				'fontSizeMobile' => '27',
				'lineHeight'     => '1.15',
				'lineHeightUnit' => 'em',
			)
		),
		default_type(
			'h3',
			array(
				'fontSize'       => '23',
				'lineHeight'     => '1.25',
				'lineHeightUnit' => 'em',
			)
		),
		default_type(
			'archive-content-title',
			array(
				'fontSize'       => '26',
				'lineHeight'     => '1.2',
				'lineHeightUnit' => 'em',
			)
		),
		default_type( 'widget-titles', array( 'fontSize' => '20' ) ),
		default_type( 'buttons', array( 'fontWeight' => '600' ) ),
	);

	return $defaults;
}

/**
 * One row for the GeneratePress Typography Manager.
 *
 * @param string $selector Selector name used by GeneratePress.
 * @param array  $values   Values that differ from empty.
 */
function default_type( string $selector, array $values ): array {
	return array(
		'selector' => $selector,
		'module'   => 'core',
		'group'    => 'other',
	) + $values;
}

add_filter(
	'generate_color_option_defaults',
	function ( $defaults ) {
		return array_merge(
			$defaults,
			array(
				'form_button_background_color'       => 'var(--accent)',
				'form_button_background_color_hover' => 'var(--accent-2)',
				'top_bar_background_color'           => 'var(--contrast)',
				'top_bar_link_color_hover'           => 'var(--accent-3)',
				'subnavigation_background_color'     => 'var(--base-3)',
				'subnavigation_text_hover_color'     => 'var(--accent)',
				'back_to_top_background_color'       => 'var(--accent)',
				'back_to_top_background_color_hover' => 'var(--accent-2)',
			)
		);
	}
);

add_action( 'after_switch_theme', __NAMESPACE__ . '\clear_css_cache' );
/**
 * GeneratePress caches its CSS in an option. Clear it when values change outside
 * the Customizer.
 */
function clear_css_cache(): void {
	delete_option( 'generate_dynamic_css_output' );
}

/*
-------------------------------------------------------------------------
 * Background images.
 */

/**
 * Areas from /inc/config/settings.php and their selectors.
 *
 * @return array
 */
function background_areas(): array {
	return array(
		'body'          => 'body',
		'header'        => '.site-header',
		'nav'           => '.main-navigation',
		'content'       => '.separate-containers .inside-article,.one-container .site-content',
		'widgets'       => '.sidebar .widget',
		'footerwidgets' => '.footer-widgets',
		'footer'        => '.site-info',
	);
}

add_action( 'wp_enqueue_scripts', __NAMESPACE__ . '\background_css', 40 );
/**
 * Print the background image rules.
 */
function background_css(): void {
	$css = '';

	foreach ( background_areas() as $area => $selector ) {
		$image = setting( "bg_{$area}_image" );

		if ( ! $image ) {
			continue;
		}

		$css .= sprintf(
			'%1$s{background-image:url("%2$s");background-size:%3$s;background-repeat:%4$s;background-position:%5$s%6$s}',
			$selector,
			str_replace( array( '"', '\\', '(', ')' ), array( '%22', '', '%28', '%29' ), esc_url_raw( $image ) ),
			setting( "bg_{$area}_size" ),
			setting( "bg_{$area}_repeat" ),
			setting( "bg_{$area}_position" ),
			setting( "bg_{$area}_fixed" ) ? ';background-attachment:fixed' : ''
		);
	}

	if ( $css ) {
		wp_add_inline_style( 'bizbase', $css );
	}
}

/*
-------------------------------------------------------------------------
 * Footer copyright.
 */

add_filter( 'generate_copyright', __NAMESPACE__ . '\copyright_text' );
/**
 * Replace the GeneratePress footer text.
 *
 * @param string $text Default text.
 */
function copyright_text( string $text ): string {
	$custom = trim( (string) setting( 'copyright' ) );

	return $custom ? do_shortcode( tags_to_html( $custom ) ) : $text;
}
