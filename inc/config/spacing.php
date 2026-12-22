<?php
/**
 * Spacing controls.
 *
 * GeneratePress already prints CSS for these values from its own option
 * (generate_spacing_settings) but the free theme has no controls for them.
 * We only add the controls. Keys must exist in generate_spacing_get_defaults().
 *
 * @package BizBase
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$bizbase_sides = array(
	'top'    => __( 'top', 'bizbase' ),
	'right'  => __( 'right', 'bizbase' ),
	'bottom' => __( 'bottom', 'bizbase' ),
	'left'   => __( 'left', 'bizbase' ),
);

$bizbase_boxes = array(
	'top_bar'                 => __( 'Top bar padding', 'bizbase' ),
	'header'                  => __( 'Header padding', 'bizbase' ),
	'content'                 => __( 'Content padding', 'bizbase' ),
	'mobile_content'          => __( 'Content padding on mobile', 'bizbase' ),
	'widget'                  => __( 'Sidebar widget padding', 'bizbase' ),
	'footer_widget_container' => __( 'Footer widget area padding', 'bizbase' ),
	'footer'                  => __( 'Footer bar padding', 'bizbase' ),
);

$bizbase_spacing = array(
	'separator'               => __( 'Space between boxes', 'bizbase' ),
	'menu_item'               => __( 'Menu item width', 'bizbase' ),
	'menu_item_height'        => __( 'Menu item height', 'bizbase' ),
	'sub_menu_item_height'    => __( 'Sub-menu item height', 'bizbase' ),
	'sub_menu_width'          => __( 'Sub-menu width', 'bizbase' ),
	'footer_widget_separator' => __( 'Space between footer widgets', 'bizbase' ),
	'left_sidebar_width'      => __( 'Left sidebar width (%)', 'bizbase' ),
	'right_sidebar_width'     => __( 'Right sidebar width (%)', 'bizbase' ),
);

foreach ( $bizbase_boxes as $bizbase_key => $bizbase_name ) {
	foreach ( $bizbase_sides as $bizbase_side => $bizbase_side_name ) {
		/* translators: 1: area, such as Header padding. 2: side, such as top */
		$bizbase_spacing[ "{$bizbase_key}_{$bizbase_side}" ] = sprintf( __( '%1$s: %2$s', 'bizbase' ), $bizbase_name, $bizbase_side_name );
	}
}

return $bizbase_spacing;
