<?php
/**
 * One menu renderer for the Navigation block, the secondary menu and the
 * off-canvas panel.
 *
 * It uses its own classes (bb-nav) rather than the GeneratePress ones, so the
 * parent theme's menu script does not act on it. /assets/js/front/menus.js
 * handles clicks and keyboard use.
 *
 * @package BizBase
 */

namespace BizBase;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Get the HTML of a menu.
 *
 * Arguments:
 *     menu        Menu ID, or a theme location name.
 *     label       Accessible name.
 *     class       Extra classes.
 *     attributes  Full attribute string for <nav>. Replaces class and label.
 *     mobile      offcanvas, dropdown or none (always show the links).
 *     style       Off-canvas style: right, left or overlay.
 *     breakpoint  Width in px at which the mobile version starts.
 *     submenu     hover or click.
 *     vertical    True for a stacked menu.
 *     toggle_text Text on the menu button. Empty shows only the icon.
 *
 * @param array $args Arguments. Missing ones get a default.
 * @return string
 */
function render_nav( array $args ): string {
	static $count = 0;

	$args = wp_parse_args(
		$args,
		array(
			'menu'        => 'primary',
			'label'       => __( 'Menu', 'bizbase' ),
			'class'       => '',
			'attributes'  => '',
			'mobile'      => 'dropdown',
			'style'       => 'right',
			'breakpoint'  => setting( 'mobile_breakpoint' ),
			'submenu'     => 'hover',
			'vertical'    => false,
			'toggle_text' => '',
		)
	);

	$list_id = 'bb-menu-' . ( ++$count );
	$list    = nav_list( $args['menu'], $list_id );

	if ( ! $list ) {
		return '';
	}

	wp_enqueue_script( 'bizbase-menus' );

	$classes = array(
		'bb-nav',
		'bb-nav--' . sanitize_html_class( $args['mobile'] ),
		$args['vertical'] ? 'bb-nav--vertical' : 'bb-nav--horizontal',
		'click' === $args['submenu'] || $args['vertical'] ? 'bb-nav--click' : 'bb-nav--hover',
	);

	$css    = '';
	$toggle = '';

	if ( 'none' !== $args['mobile'] ) {
		$breakpoint = max( 1, absint( $args['breakpoint'] ) );
		$classes[]  = "bb-nav--{$breakpoint}";
		$css        = nav_breakpoint_css( $breakpoint );
		$text       = trim( (string) $args['toggle_text'] );
		$toggle     = sprintf(
			'<button type="button" class="bb-nav__toggle" aria-expanded="false" aria-controls="%1$s"%2$s>%3$s%4$s</button>',
			esc_attr( $list_id ),
			$text ? '' : ' aria-label="' . esc_attr( $args['label'] ) . '"',
			'<svg viewBox="0 0 24 24" aria-hidden="true" width="1em" height="1em" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path class="bb-nav__bars" d="M3 6h18M3 12h18M3 18h18"/><path class="bb-nav__x" d="M5 5l14 14M19 5L5 19"/></svg>',
			$text ? '<span>' . esc_html( $text ) . '</span>' : ''
		);
	}

	$class = implode( ' ', $classes );

	if ( $args['attributes'] ) {
		// The attribute string always has a class.
		$attributes = preg_replace( '/class="/', 'class="' . esc_attr( $class ) . ' ', $args['attributes'], 1 );
	} else {
		$attributes = trim( html_attributes( array( 'class' => trim( $class . ' ' . $args['class'] ) ) ) );
	}

	return sprintf(
		'%1$s<nav %2$s aria-label="%3$s" data-style="%4$s">%5$s%6$s</nav>',
		$css ? "<style>{$css}</style>" : '',
		$attributes,
		esc_attr( $args['label'] ),
		esc_attr( one_of( $args['style'], array( 'right', 'left', 'overlay' ) ) ),
		$toggle,
		$list
	);
}

/**
 * The <ul> of a menu. Lists the site's pages when a location has no menu yet.
 *
 * @param int|string $menu    Menu ID or location name.
 * @param string     $list_id ID for the list.
 */
function nav_list( int|string $menu, string $list_id ): string {
	$locations = get_nav_menu_locations();
	$menu_id   = is_numeric( $menu ) ? (int) $menu : ( isset( $locations[ $menu ] ) ? (int) $locations[ $menu ] : 0 );

	if ( ! $menu_id || ! wp_get_nav_menu_object( $menu_id ) ) {
		$pages = 'primary' === $menu ? wp_list_pages( 'title_li=&echo=0&depth=1&sort_column=menu_order,post_title' ) : '';

		return $pages ? sprintf( '<ul id="%s" class="bb-nav__list">%s</ul>', esc_attr( $list_id ), $pages ) : '';
	}

	return (string) wp_nav_menu(
		array(
			'menu'        => $menu_id,
			'menu_id'     => $list_id,
			'menu_class'  => 'bb-nav__list',
			'container'   => false,
			'echo'        => false,
			'fallback_cb' => false,
			// Tells submenu_button() that this is one of our menus.
			'bizbase_nav' => true,
		)
	);
}

/**
 * CSS that switches a menu to its mobile version. Printed once per width.
 *
 * @param int $breakpoint Width in px.
 */
function nav_breakpoint_css( int $breakpoint ): string {
	static $printed = array();

	if ( isset( $printed[ $breakpoint ] ) ) {
		return '';
	}

	$printed[ $breakpoint ] = true;
	$nav                    = ".bb-nav--{$breakpoint}";

	return "@media (max-width:{$breakpoint}px){" .
		"{$nav}>.bb-nav__toggle{display:inline-flex}" .
		"{$nav}>.bb-nav__list{display:none}" .
		"{$nav}.is-open>.bb-nav__list{display:flex}" .
		'}';
}

add_filter( 'walker_nav_menu_start_el', __NAMESPACE__ . '\submenu_button', 10, 4 );
/**
 * Add a button that opens the sub-menu, so it works by keyboard and touch.
 *
 * @param string    $html  Link HTML.
 * @param object    $item  Menu item. Plugins may add items that are not a WP_Post.
 * @param int       $depth Depth.
 * @param \stdClass $args  Menu arguments.
 */
function submenu_button( string $html, object $item, int $depth, $args ): string {
	if ( empty( $args->bizbase_nav ) || ! in_array( 'menu-item-has-children', (array) ( $item->classes ?? array() ), true ) ) {
		return $html;
	}

	return $html . sprintf(
		'<button type="button" class="bb-nav__sub" aria-expanded="false" aria-label="%s"><svg viewBox="0 0 24 24" aria-hidden="true" width="1em" height="1em" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9l6 6 6-6"/></svg></button>',
		/* translators: %s: menu item name */
		esc_attr( sprintf( __( 'Sub-menu for %s', 'bizbase' ), wp_strip_all_tags( $item->title ?? '' ) ) )
	);
}
