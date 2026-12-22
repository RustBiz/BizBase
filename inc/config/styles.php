<?php
/**
 * Style controls shared by every BizBase block.
 *
 * One list drives three things: the controls in the editor sidebar, the CSS
 * preview in the editor, and the CSS on the front end. A property that is not
 * listed here is never printed.
 *
 * Row keys:
 *   label    Shown in the editor.
 *   css      CSS property name.
 *   type     text, select, color or area (long text).
 *   options  For selects.
 *   px       True adds "px" to plain numbers.
 *   format   Optional. "columns" and "span" turn a number into grid CSS.
 *   child    Optional selector added after the block selector, such as " a".
 *
 * The group key is also the permission name on BizBase > Control panel.
 *
 * @package BizBase
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Short builders, so each control below is one readable row.
$bizbase_size   = function ( $label, $css ) {
	return compact( 'label', 'css' ) + array(
		'type' => 'text',
		'px'   => true,
	);
};
$bizbase_text   = function ( $label, $css, $format = '' ) {
	return compact( 'label', 'css', 'format' ) + array( 'type' => 'text' );
};
$bizbase_color  = function ( $label, $css, $child = '' ) {
	return compact( 'label', 'css', 'child' ) + array( 'type' => 'color' );
};
$bizbase_choice = function ( $label, $css, $options ) {
	return compact( 'label', 'css', 'options' ) + array( 'type' => 'select' );
};

return array(
	'layout'     => array(
		'label'  => __( 'Layout', 'bizbase' ),
		'fields' => array(
			'display'        => $bizbase_choice( __( 'Display', 'bizbase' ), 'display', array( 'block', 'flex', 'grid', 'inline-flex', 'inline-block', 'none' ) ),
			'gridColumns'    => $bizbase_text( __( 'Grid columns (a number, or CSS such as 2fr 1fr)', 'bizbase' ), 'grid-template-columns', 'columns' ),
			'gridSpan'       => $bizbase_text( __( 'Columns this block spans', 'bizbase' ), 'grid-column', 'span' ),
			'flexDirection'  => $bizbase_choice( __( 'Direction', 'bizbase' ), 'flex-direction', array( 'row', 'column', 'row-reverse', 'column-reverse' ) ),
			'flexWrap'       => $bizbase_choice( __( 'Wrap', 'bizbase' ), 'flex-wrap', array( 'wrap', 'nowrap' ) ),
			'justifyContent' => $bizbase_choice( __( 'Justify', 'bizbase' ), 'justify-content', array( 'flex-start', 'center', 'flex-end', 'space-between', 'space-around', 'space-evenly' ) ),
			'alignItems'     => $bizbase_choice( __( 'Align items', 'bizbase' ), 'align-items', array( 'stretch', 'flex-start', 'center', 'flex-end', 'baseline' ) ),
			'columnGap'      => $bizbase_size( __( 'Column gap', 'bizbase' ), 'column-gap' ),
			'rowGap'         => $bizbase_size( __( 'Row gap', 'bizbase' ), 'row-gap' ),
			'flex'           => $bizbase_text( __( 'Flex (for example 1 1 300px)', 'bizbase' ), 'flex' ),
			'order'          => $bizbase_text( __( 'Order', 'bizbase' ), 'order' ),
		),
	),
	'sizing'     => array(
		'label'  => __( 'Size', 'bizbase' ),
		'fields' => array(
			'width'       => $bizbase_size( __( 'Width', 'bizbase' ), 'width' ),
			'maxWidth'    => $bizbase_size( __( 'Max width', 'bizbase' ), 'max-width' ),
			'minWidth'    => $bizbase_size( __( 'Min width', 'bizbase' ), 'min-width' ),
			'height'      => $bizbase_size( __( 'Height', 'bizbase' ), 'height' ),
			'minHeight'   => $bizbase_size( __( 'Min height', 'bizbase' ), 'min-height' ),
			'maxHeight'   => $bizbase_size( __( 'Max height', 'bizbase' ), 'max-height' ),
			'aspectRatio' => $bizbase_text( __( 'Aspect ratio (for example 16/9)', 'bizbase' ), 'aspect-ratio' ),
			'objectFit'   => $bizbase_choice( __( 'Image fit', 'bizbase' ), 'object-fit', array( 'cover', 'contain', 'fill', 'none' ) ),
		),
	),
	'spacing'    => array(
		'label'  => __( 'Spacing', 'bizbase' ),
		'fields' => array(
			'paddingTop'    => $bizbase_size( __( 'Padding top', 'bizbase' ), 'padding-top' ),
			'paddingRight'  => $bizbase_size( __( 'Padding right', 'bizbase' ), 'padding-right' ),
			'paddingBottom' => $bizbase_size( __( 'Padding bottom', 'bizbase' ), 'padding-bottom' ),
			'paddingLeft'   => $bizbase_size( __( 'Padding left', 'bizbase' ), 'padding-left' ),
			'marginTop'     => $bizbase_size( __( 'Margin top', 'bizbase' ), 'margin-top' ),
			'marginRight'   => $bizbase_size( __( 'Margin right', 'bizbase' ), 'margin-right' ),
			'marginBottom'  => $bizbase_size( __( 'Margin bottom', 'bizbase' ), 'margin-bottom' ),
			'marginLeft'    => $bizbase_size( __( 'Margin left', 'bizbase' ), 'margin-left' ),
		),
	),
	'typography' => array(
		'label'  => __( 'Typography', 'bizbase' ),
		'fields' => array(
			'fontSize'       => $bizbase_size( __( 'Font size', 'bizbase' ), 'font-size' ),
			'fontWeight'     => $bizbase_choice( __( 'Weight', 'bizbase' ), 'font-weight', array( '300', '400', '500', '600', '700', '800', '900' ) ),
			'lineHeight'     => $bizbase_text( __( 'Line height', 'bizbase' ), 'line-height' ),
			'letterSpacing'  => $bizbase_size( __( 'Letter spacing', 'bizbase' ), 'letter-spacing' ),
			'textAlign'      => $bizbase_choice( __( 'Align', 'bizbase' ), 'text-align', array( 'left', 'center', 'right', 'justify' ) ),
			'textTransform'  => $bizbase_choice( __( 'Letter case', 'bizbase' ), 'text-transform', array( 'none', 'uppercase', 'lowercase', 'capitalize' ) ),
			'textDecoration' => $bizbase_choice( __( 'Decoration', 'bizbase' ), 'text-decoration', array( 'none', 'underline', 'line-through' ) ),
			'fontFamily'     => $bizbase_text( __( 'Font family', 'bizbase' ), 'font-family' ),
		),
	),
	'colors'     => array(
		'label'  => __( 'Colors', 'bizbase' ),
		'fields' => array(
			'color'              => $bizbase_color( __( 'Text', 'bizbase' ), 'color' ),
			'backgroundColor'    => $bizbase_color( __( 'Background', 'bizbase' ), 'background-color' ),
			'linkColor'          => $bizbase_color( __( 'Links', 'bizbase' ), 'color', ' a:not(.bb-button)' ),
			'linkHoverColor'     => $bizbase_color( __( 'Links on hover', 'bizbase' ), 'color', ' a:not(.bb-button):hover' ),
			'backgroundGradient' => array(
				'label' => __( 'Gradient (CSS, such as linear-gradient(90deg, #123, #456))', 'bizbase' ),
				'css'   => 'background-image',
				'type'  => 'area',
			),
			'backgroundSize'     => $bizbase_text( __( 'Background image size', 'bizbase' ), 'background-size' ),
			'backgroundPosition' => $bizbase_text( __( 'Background image position', 'bizbase' ), 'background-position' ),
			'backgroundRepeat'   => $bizbase_choice( __( 'Background image repeat', 'bizbase' ), 'background-repeat', array( 'no-repeat', 'repeat', 'repeat-x', 'repeat-y' ) ),
		),
	),
	'borders'    => array(
		'label'  => __( 'Borders', 'bizbase' ),
		'fields' => array(
			'borderStyle'       => $bizbase_choice( __( 'Style', 'bizbase' ), 'border-style', array( 'none', 'solid', 'dashed', 'dotted', 'double' ) ),
			'borderColor'       => $bizbase_color( __( 'Color', 'bizbase' ), 'border-color' ),
			'borderWidth'       => $bizbase_text( __( 'Width, all sides (for example 1px)', 'bizbase' ), 'border-width' ),
			'borderTopWidth'    => $bizbase_size( __( 'Top width', 'bizbase' ), 'border-top-width' ),
			'borderRightWidth'  => $bizbase_size( __( 'Right width', 'bizbase' ), 'border-right-width' ),
			'borderBottomWidth' => $bizbase_size( __( 'Bottom width', 'bizbase' ), 'border-bottom-width' ),
			'borderLeftWidth'   => $bizbase_size( __( 'Left width', 'bizbase' ), 'border-left-width' ),
			'borderRadius'      => $bizbase_size( __( 'Corner radius', 'bizbase' ), 'border-radius' ),
		),
	),
	'effects'    => array(
		'label'  => __( 'Effects', 'bizbase' ),
		'fields' => array(
			'boxShadow'  => $bizbase_text( __( 'Box shadow (for example 0 4px 20px rgba(0,0,0,.1))', 'bizbase' ), 'box-shadow' ),
			'opacity'    => $bizbase_text( __( 'Opacity (0 to 1)', 'bizbase' ), 'opacity' ),
			'transform'  => $bizbase_text( __( 'Transform (for example translateY(-4px))', 'bizbase' ), 'transform' ),
			'transition' => $bizbase_text( __( 'Transition (for example all .2s)', 'bizbase' ), 'transition' ),
			'filter'     => $bizbase_text( __( 'Filter (for example grayscale(1))', 'bizbase' ), 'filter' ),
		),
	),
	'position'   => array(
		'label'  => __( 'Position', 'bizbase' ),
		'fields' => array(
			'position' => $bizbase_choice( __( 'Position', 'bizbase' ), 'position', array( 'static', 'relative', 'absolute', 'sticky', 'fixed' ) ),
			'top'      => $bizbase_size( __( 'Top', 'bizbase' ), 'top' ),
			'right'    => $bizbase_size( __( 'Right', 'bizbase' ), 'right' ),
			'bottom'   => $bizbase_size( __( 'Bottom', 'bizbase' ), 'bottom' ),
			'left'     => $bizbase_size( __( 'Left', 'bizbase' ), 'left' ),
			'zIndex'   => $bizbase_text( __( 'Stack order (z-index)', 'bizbase' ), 'z-index' ),
			'overflow' => $bizbase_choice( __( 'Overflow', 'bizbase' ), 'overflow', array( 'visible', 'hidden', 'auto' ) ),
		),
	),
);
