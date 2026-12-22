<?php
/**
 * Every BizBase Customizer setting.
 *
 * Add a row here and the control, default value and sanitizing are done for you.
 * Read a value anywhere with BizBase\setting( 'key' ).
 *
 * Field types: checkbox, number, select, color, image, text, textarea.
 *
 * @package BizBase
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Short builders, so each setting below is one readable row.
$bizbase_select = function ( $label, $choices, $standard, $description = '' ) {
	return compact( 'label', 'choices', 'description' ) + array( 'default' => $standard ) + array( 'type' => 'select' );
};
$bizbase_check  = function ( $label, $standard, $description = '' ) {
	return compact( 'label', 'description' ) + array( 'default' => $standard ) + array( 'type' => 'checkbox' );
};
$bizbase_number = function ( $label, $min, $max, $standard ) {
	return compact( 'label', 'min', 'max' ) + array( 'default' => $standard ) + array( 'type' => 'number' );
};
$bizbase_field  = function ( $type, $label, $description = '', $standard = '' ) {
	return compact( 'type', 'label', 'description' ) + array( 'default' => $standard );
};

$bizbase_screens = array(
	'off'     => __( 'Off', 'bizbase' ),
	'all'     => __( 'All screens', 'bizbase' ),
	'desktop' => __( 'Desktop only', 'bizbase' ),
	'mobile'  => __( 'Mobile only', 'bizbase' ),
);

$bizbase_sections = array(

	/* ---------- Phone ---------- */
	'phone'       => array(
		'title'       => __( 'Phone Number', 'bizbase' ),
		'description' => __( 'Used by the header, every Phone block and the {{site_phone}} tag. You can also change it in the block editor, by typing in a Phone block.', 'bizbase' ),
		'fields'      => array(
			'phone'        => $bizbase_field( 'text', __( 'Phone number', 'bizbase' ), __( 'Write it the way visitors should see it, for example (503) 555-0100.', 'bizbase' ) ),
			'phone_label'  => $bizbase_field( 'text', __( 'Small text above the number', 'bizbase' ), __( 'Optional, for example: Call us.', 'bizbase' ) ),
			'phone_header' => $bizbase_check( __( 'Show in the header', 'bizbase' ), true, __( 'For the standard header. In a header built with blocks, add a Phone block.', 'bizbase' ) ),
		),
	),

	/* ---------- Menus ---------- */
	'sticky'      => array(
		'title'  => __( 'Sticky Menu', 'bizbase' ),
		'fields' => array(
			'sticky'        => $bizbase_select( __( 'Sticky menu', 'bizbase' ), $bizbase_screens, 'off' ),
			'sticky_target' => $bizbase_select(
				__( 'What sticks', 'bizbase' ),
				array(
					'auto'       => __( 'Automatic', 'bizbase' ),
					'header'     => __( 'Header', 'bizbase' ),
					'navigation' => __( 'Menu bar only', 'bizbase' ),
				),
				'auto',
				__( 'Automatic sticks the whole header when the menu sits inside it.', 'bizbase' )
			),
			'sticky_shrink' => $bizbase_check( __( 'Shrink while scrolling', 'bizbase' ), false ),
			'sticky_hide'   => $bizbase_check( __( 'Hide when scrolling down, show when scrolling up', 'bizbase' ), false ),
			'sticky_shadow' => $bizbase_check( __( 'Shadow while stuck', 'bizbase' ), true ),
			'sticky_logo'   => $bizbase_field( 'image', __( 'Logo while stuck', 'bizbase' ), __( 'Optional. Replaces the main logo once the visitor scrolls.', 'bizbase' ) ),
		),
	),
	'mobile'      => array(
		'title'       => __( 'Mobile Menu', 'bizbase' ),
		'description' => __( 'Assign a menu to the "Mobile Menu" location to show different links on phones. Without one, the Primary Menu is used.', 'bizbase' ),
		'fields'      => array(
			'mobile_breakpoint' => $bizbase_number( __( 'Switch to the mobile menu at this width or below (px)', 'bizbase' ), 320, 2000, 768 ),
			'mobile_label'      => $bizbase_field( 'text', __( 'Menu button label', 'bizbase' ), __( 'Leave empty for the GeneratePress default.', 'bizbase' ) ),
			'mobile_logo'       => $bizbase_field( 'image', __( 'Mobile logo', 'bizbase' ), __( 'Optional. Replaces the main logo at the mobile width.', 'bizbase' ) ),
		),
	),
	'offcanvas'   => array(
		'title'       => __( 'Off-Canvas Menu', 'bizbase' ),
		'description' => __( 'A panel that slides in. It uses the "Off-Canvas Menu" location, then the Mobile Menu, then the Primary Menu.', 'bizbase' ),
		'fields'      => array(
			'offcanvas'       => $bizbase_select( __( 'Off-canvas menu', 'bizbase' ), $bizbase_screens, 'off' ),
			'offcanvas_style' => $bizbase_select(
				__( 'Style', 'bizbase' ),
				array(
					'right'   => __( 'Slide from the right', 'bizbase' ),
					'left'    => __( 'Slide from the left', 'bizbase' ),
					'overlay' => __( 'Full screen', 'bizbase' ),
				),
				'right'
			),
			'offcanvas_width' => $bizbase_number( __( 'Panel width (px)', 'bizbase' ), 200, 900, 340 ),
			'offcanvas_bg'    => $bizbase_field( 'color', __( 'Background', 'bizbase' ) ),
			'offcanvas_text'  => $bizbase_field( 'color', __( 'Text and links', 'bizbase' ) ),
		),
	),
	'secondary'   => array(
		'title'       => __( 'Secondary Menu', 'bizbase' ),
		'description' => __( 'Shows when a menu is assigned to the "Secondary Menu" location.', 'bizbase' ),
		'fields'      => array(
			'secondary_position' => $bizbase_select(
				__( 'Position', 'bizbase' ),
				array(
					'above-header'  => __( 'Above the header', 'bizbase' ),
					'below-header'  => __( 'Below the header', 'bizbase' ),
					'before-footer' => __( 'Above the footer', 'bizbase' ),
				),
				'above-header'
			),
			'secondary_align'    => $bizbase_select(
				__( 'Alignment', 'bizbase' ),
				array(
					'left'   => __( 'Left', 'bizbase' ),
					'center' => __( 'Center', 'bizbase' ),
					'right'  => __( 'Right', 'bizbase' ),
				),
				'right'
			),
			'secondary_mobile'   => $bizbase_select(
				__( 'On mobile', 'bizbase' ),
				array(
					'toggle' => __( 'Menu button', 'bizbase' ),
					'show'   => __( 'Always show links', 'bizbase' ),
					'hide'   => __( 'Hide', 'bizbase' ),
				),
				'toggle'
			),
			'secondary_bg'       => $bizbase_field( 'color', __( 'Background', 'bizbase' ) ),
			'secondary_text'     => $bizbase_field( 'color', __( 'Links', 'bizbase' ) ),
		),
	),

	/* ---------- Blog ---------- */
	'blog'        => array(
		'title'       => __( 'Blog Layout', 'bizbase' ),
		'description' => __( 'Applies to the blog, categories, tags, authors, dates and search results.', 'bizbase' ),
		'fields'      => array(
			'blog_columns'        => $bizbase_select(
				__( 'Columns', 'bizbase' ),
				array(
					'1' => '1',
					'2' => '2',
					'3' => '3',
					'4' => '4',
				),
				'1'
			),
			'blog_columns_tablet' => $bizbase_select(
				__( 'Columns on tablets', 'bizbase' ),
				array(
					'1' => '1',
					'2' => '2',
					'3' => '3',
				),
				'2'
			),
			'blog_gap'            => $bizbase_number( __( 'Space between posts (px)', 'bizbase' ), 0, 200, 30 ),
			'blog_masonry'        => $bizbase_check( __( 'Masonry', 'bizbase' ), false, __( 'Packs posts of different heights together. Needs 2 or more columns.', 'bizbase' ) ),
			'blog_featured_first' => $bizbase_check( __( 'Make the first post full width', 'bizbase' ), false ),
			'blog_more'           => $bizbase_select(
				__( 'Older posts', 'bizbase' ),
				array(
					'pages'    => __( 'Page numbers', 'bizbase' ),
					'button'   => __( 'Load more button', 'bizbase' ),
					'infinite' => __( 'Infinite scroll', 'bizbase' ),
				),
				'pages'
			),
			'blog_more_label'     => $bizbase_field( 'text', __( 'Load more button text', 'bizbase' ), '', __( 'Load more', 'bizbase' ) ),
			'blog_image'          => $bizbase_select(
				__( 'Featured image', 'bizbase' ),
				array(
					'below' => __( 'Below the title', 'bizbase' ),
					'above' => __( 'Above the title', 'bizbase' ),
					'hide'  => __( 'Hide', 'bizbase' ),
				),
				'below'
			),
			'blog_image_size'     => $bizbase_select(
				__( 'Image size', 'bizbase' ),
				array(
					'full'         => __( 'Full', 'bizbase' ),
					'large'        => __( 'Large', 'bizbase' ),
					'medium_large' => __( 'Medium large', 'bizbase' ),
					'medium'       => __( 'Medium', 'bizbase' ),
				),
				'full'
			),
			'blog_excerpt'        => $bizbase_number( __( 'Excerpt length (words)', 'bizbase' ), 0, 500, 55 ),
			'blog_date'           => $bizbase_check( __( 'Show the date', 'bizbase' ), true ),
			'blog_author'         => $bizbase_check( __( 'Show the author', 'bizbase' ), true ),
			'blog_categories'     => $bizbase_check( __( 'Show categories', 'bizbase' ), true ),
			'blog_tags'           => $bizbase_check( __( 'Show tags', 'bizbase' ), true ),
			'blog_comments'       => $bizbase_check( __( 'Show the comments link', 'bizbase' ), true ),
		),
	),

	/* ---------- Footer ---------- */
	'copyright'   => array(
		'title'  => __( 'Footer Copyright', 'bizbase' ),
		'fields' => array(
			'copyright' => $bizbase_field( 'textarea', __( 'Copyright text', 'bizbase' ), __( 'HTML and dynamic tags work here, for example: &copy; {{current_year}} {{site_title}}. Leave empty for the GeneratePress default.', 'bizbase' ) ),
		),
	),

	/* ---------- Backgrounds: filled in by the loop below ---------- */
	'backgrounds' => array(
		'title'  => __( 'Background Images', 'bizbase' ),
		'fields' => array(),
	),
);

// The same five controls for each area. The CSS selectors are in /inc/features/design.php.
$bizbase_areas = array(
	'body'          => __( 'Page', 'bizbase' ),
	'header'        => __( 'Header', 'bizbase' ),
	'nav'           => __( 'Primary menu', 'bizbase' ),
	'content'       => __( 'Content', 'bizbase' ),
	'widgets'       => __( 'Sidebar widgets', 'bizbase' ),
	'footerwidgets' => __( 'Footer widgets', 'bizbase' ),
	'footer'        => __( 'Footer bar', 'bizbase' ),
);

foreach ( $bizbase_areas as $bizbase_area => $bizbase_name ) {
	$bizbase_sections['backgrounds']['fields'] += array(
		/* translators: %s: area of the page, such as Header */
		"bg_{$bizbase_area}_image"    => $bizbase_field( 'image', sprintf( __( '%s: image', 'bizbase' ), $bizbase_name ) ),
		"bg_{$bizbase_area}_size"     => $bizbase_select(
			/* translators: %s: area of the page, such as Header */
			sprintf( __( '%s: size', 'bizbase' ), $bizbase_name ),
			array(
				'cover'   => __( 'Cover', 'bizbase' ),
				'contain' => __( 'Contain', 'bizbase' ),
				'auto'    => __( 'Original size', 'bizbase' ),
			),
			'cover'
		),
		"bg_{$bizbase_area}_repeat"   => $bizbase_select(
			/* translators: %s: area of the page, such as Header */
			sprintf( __( '%s: repeat', 'bizbase' ), $bizbase_name ),
			array(
				'no-repeat' => __( 'Do not repeat', 'bizbase' ),
				'repeat'    => __( 'Repeat', 'bizbase' ),
				'repeat-x'  => __( 'Repeat across', 'bizbase' ),
				'repeat-y'  => __( 'Repeat down', 'bizbase' ),
			),
			'no-repeat'
		),
		"bg_{$bizbase_area}_position" => $bizbase_select(
			/* translators: %s: area of the page, such as Header */
			sprintf( __( '%s: position', 'bizbase' ), $bizbase_name ),
			array(
				'center center' => __( 'Center', 'bizbase' ),
				'center top'    => __( 'Top', 'bizbase' ),
				'center bottom' => __( 'Bottom', 'bizbase' ),
				'left center'   => __( 'Left', 'bizbase' ),
				'right center'  => __( 'Right', 'bizbase' ),
			),
			'center center'
		),
		/* translators: %s: area of the page, such as Header */
		"bg_{$bizbase_area}_fixed"    => $bizbase_check( sprintf( __( '%s: stay still while scrolling', 'bizbase' ), $bizbase_name ), false ),
	);
}

return $bizbase_sections;
