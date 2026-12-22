<?php
/**
 * Built-in SVG artwork for the Shape block and for icons on Headline and Button.
 *
 * Add a row to add a shape or icon. Everything uses currentColor, so artwork
 * takes the text color of its block.
 *
 * @package BizBase
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// 24x24 line icon.
$bizbase_icon = function ( $label, $paths ) {
	return array(
		'label' => $label,
		'group' => 'icon',
		'svg'   => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' . $paths . '</svg>',
	);
};

// Full-width section divider.
$bizbase_divider = function ( $label, $path ) {
	return array(
		'label' => $label,
		'group' => 'divider',
		'svg'   => '<svg viewBox="0 0 1200 120" preserveAspectRatio="none" fill="currentColor"><path d="' . $path . '"/></svg>',
	);
};

// Solid shape.
$bizbase_shape = function ( $label, $paths ) {
	return array(
		'label' => $label,
		'group' => 'shape',
		'svg'   => '<svg viewBox="0 0 100 100" fill="currentColor">' . $paths . '</svg>',
	);
};

return array(
	// Dividers.
	'wave'        => $bizbase_divider( __( 'Wave', 'bizbase' ), 'M0 60C200 120 400 0 600 60s400 60 600 0v60H0z' ),
	'waves'       => $bizbase_divider( __( 'Waves', 'bizbase' ), 'M0 50c75 40 125 40 200 0s125-40 200 0 125 40 200 0 125-40 200 0 125 40 200 0 125-40 200 0v70H0z' ),
	'curve'       => $bizbase_divider( __( 'Curve up', 'bizbase' ), 'M0 120Q600-100 1200 120z' ),
	'curve-down'  => $bizbase_divider( __( 'Curve down', 'bizbase' ), 'M0 0Q600 200 1200 0V120H0z' ),
	'slant-left'  => $bizbase_divider( __( 'Slant left', 'bizbase' ), 'M0 0L1200 120H0z' ),
	'slant-right' => $bizbase_divider( __( 'Slant right', 'bizbase' ), 'M1200 0V120H0z' ),
	'peak'        => $bizbase_divider( __( 'Peak', 'bizbase' ), 'M0 120L600 0 1200 120z' ),
	'mountains'   => $bizbase_divider( __( 'Mountains', 'bizbase' ), 'M0 120V80L200 20 380 90 560 10 760 95 960 30 1200 85v35z' ),
	'zigzag'      => $bizbase_divider( __( 'Zigzag', 'bizbase' ), 'M0 120V60L100 10 200 60 300 10 400 60 500 10 600 60 700 10 800 60 900 10 1000 60 1100 10 1200 60v60z' ),

	// Shapes.
	'circle'      => $bizbase_shape( __( 'Circle', 'bizbase' ), '<circle cx="50" cy="50" r="50"/>' ),
	'blob'        => $bizbase_shape( __( 'Blob', 'bizbase' ), '<path d="M50 6c17 0 36 7 41 24s-1 31-10 43-26 22-42 17S10 70 8 53 20 6 50 6z"/>' ),
	'triangle'    => $bizbase_shape( __( 'Triangle', 'bizbase' ), '<path d="M50 5l48 90H2z"/>' ),

	// Icons.
	'check'       => $bizbase_icon( __( 'Check', 'bizbase' ), '<path d="M4 12.5l5.5 5.5L20 6.5"/>' ),
	'arrow-right' => $bizbase_icon( __( 'Arrow right', 'bizbase' ), '<path d="M4 12h16M14 6l6 6-6 6"/>' ),
	'plus'        => $bizbase_icon( __( 'Plus', 'bizbase' ), '<path d="M12 5v14M5 12h14"/>' ),
	'phone'       => $bizbase_icon( __( 'Phone', 'bizbase' ), '<path d="M5 3.5h4l2 5-2.5 1.5a11 11 0 0 0 5.5 5.5l1.5-2.5 5 2v4a1.5 1.5 0 0 1-1.5 1.5A16.5 16.5 0 0 1 3.5 5 1.5 1.5 0 0 1 5 3.5z"/>' ),
	'mail'        => $bizbase_icon( __( 'Mail', 'bizbase' ), '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3.5 7l8.5 6 8.5-6"/>' ),
	'pin'         => $bizbase_icon( __( 'Map pin', 'bizbase' ), '<path d="M12 21.5s7-6.5 7-11.5a7 7 0 0 0-14 0c0 5 7 11.5 7 11.5z"/><circle cx="12" cy="10" r="2.5"/>' ),
	'clock'       => $bizbase_icon( __( 'Clock', 'bizbase' ), '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3.5 2"/>' ),
	'calendar'    => $bizbase_icon( __( 'Calendar', 'bizbase' ), '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/>' ),
	'heart'       => $bizbase_icon( __( 'Heart', 'bizbase' ), '<path d="M12 20.5C5 15.5 3 12 3 8.5A4.5 4.5 0 0 1 12 7a4.5 4.5 0 0 1 9 1.5c0 3.5-2 7-9 12z"/>' ),
	'star'        => $bizbase_icon( __( 'Star', 'bizbase' ), '<path d="M12 3l2.7 5.8 6.3.8-4.6 4.3 1.2 6.3L12 17.1l-5.6 3.1 1.2-6.3L3 9.6l6.3-.8z"/>' ),
	'users'       => $bizbase_icon( __( 'People', 'bizbase' ), '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0M16 4.8a3.5 3.5 0 0 1 0 6.4M18 14.5a6.5 6.5 0 0 1 3.5 5.5"/>' ),
	'home'        => $bizbase_icon( __( 'Home', 'bizbase' ), '<path d="M3 11l9-7.5 9 7.5M5.5 9.5V20h13V9.5"/>' ),
	'chart'       => $bizbase_icon( __( 'Chart', 'bizbase' ), '<path d="M4 4v16h16M8.5 16v-4M13 16V8M17.5 16v-6"/>' ),
	'briefcase'   => $bizbase_icon( __( 'Briefcase', 'bizbase' ), '<rect x="3" y="8" width="18" height="12" rx="2"/><path d="M8.5 8V5h7v3M3 13h18"/>' ),
	'gift'        => $bizbase_icon( __( 'Gift', 'bizbase' ), '<path d="M4 12v8.5h16V12M3 8h18v4H3zM12 8v12.5M12 8S10.5 3.5 8 3.5 5.5 8 8 8M12 8s1.5-4.5 4-4.5S18.5 8 16 8"/>' ),
	'search'      => $bizbase_icon( __( 'Search', 'bizbase' ), '<circle cx="11" cy="11" r="7"/><path d="M20.5 20.5L16 16"/>' ),
);
