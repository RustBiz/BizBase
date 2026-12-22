<?php
/**
 * Sticky, mobile, off-canvas and secondary menus for the GeneratePress header.
 *
 * A header built with blocks has the same choices on its Site Header and
 * Navigation blocks. The settings here are in the Customizer under BizBase.
 *
 * @package BizBase
 */

namespace BizBase;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'after_setup_theme', __NAMESPACE__ . '\register_menu_locations', 20 );
/**
 * Extra menu locations. The parent theme registers "primary".
 */
function register_menu_locations() {
	register_nav_menus(
		array(
			'secondary' => __( 'Secondary Menu', 'bizbase' ),
			'mobile'    => __( 'Mobile Menu', 'bizbase' ),
			'offcanvas' => __( 'Off-Canvas Menu', 'bizbase' ),
		)
	);
}

add_action( 'widgets_init', __NAMESPACE__ . '\register_offcanvas_widgets', 20 );
/**
 * Widget area below the off-canvas menu, for a phone number or a donate button.
 */
function register_offcanvas_widgets() {
	register_sidebar(
		array(
			'id'            => 'bizbase-offcanvas',
			'name'          => __( 'Off-Canvas Panel', 'bizbase' ),
			'description'   => __( 'Shows below the off-canvas menu.', 'bizbase' ),
			'before_widget' => '<div id="%1$s" class="widget %2$s">',
			'after_widget'  => '</div>',
			'before_title'  => '<h2 class="widget-title">',
			'after_title'   => '</h2>',
		)
	);
}

/**
 * Does a menu setting apply to a screen size?
 *
 * @param string $key    sticky or offcanvas.
 * @param string $screen desktop or mobile.
 */
function menu_setting_on( $key, $screen ) {
	return in_array( setting( $key ), array( 'all', $screen ), true );
}

/* -------------------------------------------------------------------------
 * Mobile menu.
 * ---------------------------------------------------------------------- */

add_filter(
	'generate_mobile_menu_media_query',
	function () {
		return '(max-width:' . absint( setting( 'mobile_breakpoint' ) ) . 'px)';
	}
);

add_filter(
	'generate_not_mobile_menu_media_query',
	function () {
		return '(min-width:' . ( absint( setting( 'mobile_breakpoint' ) ) + 1 ) . 'px)';
	}
);

add_filter(
	'generate_mobile_menu_label',
	function ( $label ) {
		return setting( 'mobile_label' ) ? esc_html( setting( 'mobile_label' ) ) : $label;
	}
);

add_action( 'generate_after_primary_menu', __NAMESPACE__ . '\print_mobile_menu', 5 );
/**
 * Print the Mobile Menu next to the primary one. CSS shows one or the other.
 */
function print_mobile_menu() {
	if ( has_nav_menu( 'mobile' ) ) {
		wp_nav_menu(
			array(
				'theme_location'  => 'mobile',
				'container'       => 'div',
				// "main-nav" gives it the parent theme's menu styles and script.
				'container_class' => 'main-nav bb-mobile-menu',
				'menu_class'      => 'menu',
				'fallback_cb'     => false,
			)
		);
	}
}

add_filter( 'generate_logo_output', __NAMESPACE__ . '\alternative_logos' );
/**
 * Add the sticky and mobile logos next to the main one.
 *
 * @param string $html Logo HTML.
 */
function alternative_logos( $html ) {
	foreach ( array( 'sticky', 'mobile' ) as $type ) {
		$url = setting( "{$type}_logo" );

		if ( $url ) {
			$image = sprintf( '<img class="bb-logo bb-logo--%1$s" src="%2$s" alt="%3$s" loading="lazy">', $type, esc_url( $url ), esc_attr( get_bloginfo( 'name', 'display' ) ) );
			$html  = str_replace( '</a>', $image . '</a>', $html );
		}
	}

	return $html;
}

/* -------------------------------------------------------------------------
 * Sticky menu.
 * ---------------------------------------------------------------------- */

/**
 * The element that sticks: a CSS selector.
 */
function sticky_selector() {
	$inside_header = in_array( generate_get_navigation_location(), array( 'nav-float-right', 'nav-float-left' ), true );
	$has_own_bar   = in_array( generate_get_navigation_location(), array( 'nav-below-header', 'nav-above-header' ), true );
	$target        = setting( 'sticky_target' );

	if ( $inside_header || 'header' === $target || ! $has_own_bar ) {
		return '#masthead';
	}

	return '#site-navigation';
}

add_filter( 'body_class', __NAMESPACE__ . '\menu_body_classes' );
/**
 * Classes used by the CSS and script.
 *
 * @param string[] $classes Body classes.
 */
function menu_body_classes( $classes ) {
	if ( has_nav_menu( 'mobile' ) ) {
		$classes[] = 'bb-has-mobile-menu';
	}

	if ( 'off' !== setting( 'sticky' ) ) {
		$classes[] = 'bb-sticky-on';
	}

	return $classes;
}

add_action( 'wp_enqueue_scripts', __NAMESPACE__ . '\menu_assets', 30 );
/**
 * Settings for menus.js and the CSS that depends on Customizer values.
 */
function menu_assets() {
	$breakpoint = absint( setting( 'mobile_breakpoint' ) );
	$mobile     = "(max-width:{$breakpoint}px)";
	$desktop    = '(min-width:' . ( $breakpoint + 1 ) . 'px)';
	$css        = '';

	$ranges = array(
		'all'     => 'all',
		'desktop' => $desktop,
		'mobile'  => $mobile,
	);

	if ( isset( $ranges[ setting( 'sticky' ) ] ) ) {
		$selector = sticky_selector();
		$css     .= "@media {$ranges[ setting( 'sticky' ) ]}{{$selector}{position:sticky;top:var(--bb-admin-bar,0px);z-index:500;transition:transform .25s,box-shadow .25s}";
		$css     .= setting( 'sticky_shadow' ) ? "{$selector}.is-stuck{box-shadow:0 2px 12px rgba(0,0,0,.12)}" : '';
		$css     .= "{$selector}.is-tucked{transform:translateY(-110%)}";

		if ( setting( 'sticky_shrink' ) ) {
			$css .= '#masthead.is-stuck .inside-header{padding-top:6px;padding-bottom:6px}.is-stuck .site-logo img{max-height:44px;width:auto}';
			$css .= '#site-navigation.is-stuck .main-nav>ul>li>a,.is-stuck #site-navigation .main-nav>ul>li>a{line-height:46px}';
		}

		$css .= setting( 'sticky_logo' ) ? '.is-stuck .site-logo img{display:none}.is-stuck .site-logo .bb-logo--sticky{display:inline-block}' : '';
		$css .= '}';
	}

	$css .= "@media {$mobile}{";
	$css .= '.bb-has-mobile-menu .main-navigation .main-nav:not(.bb-mobile-menu){display:none!important}';
	$css .= '.bb-offcanvas-item{display:none!important}';
	$css .= setting( 'mobile_logo' ) ? '.site-logo img{display:none}.site-logo .bb-logo--mobile{display:inline-block}' : '';
	$css .= '}';
	$css .= "@media {$desktop}{.bb-mobile-menu{display:none!important}}";

	// Off-canvas and secondary colors.
	$colors = array(
		'.bb-offcanvas'     => array( setting( 'offcanvas_bg' ), setting( 'offcanvas_text' ) ),
		'.bb-secondary-nav' => array( setting( 'secondary_bg' ), setting( 'secondary_text' ) ),
	);

	foreach ( $colors as $selector => list( $background, $text ) ) {
		$css .= $background ? "{$selector}{--bb-bar-bg:{$background}}" : '';
		$css .= $text ? "{$selector}{--bb-bar-text:{$text}}" : '';
	}

	wp_add_inline_style( 'bizbase', $css );

	wp_localize_script(
		'bizbase-menus',
		'bizbaseMenus',
		array(
			'sticky'           => isset( $ranges[ setting( 'sticky' ) ] ) ? array(
				'selector' => sticky_selector(),
				'hide'     => (bool) setting( 'sticky_hide' ),
			) : null,
			'offcanvasMobile'  => menu_setting_on( 'offcanvas', 'mobile' ),
			'close'            => __( 'Close menu', 'bizbase' ),
		)
	);

	if ( 'off' !== setting( 'sticky' ) || 'off' !== setting( 'offcanvas' ) ) {
		wp_enqueue_script( 'bizbase-menus' );
	}
}

/* -------------------------------------------------------------------------
 * Off-canvas menu.
 * ---------------------------------------------------------------------- */

add_action( 'wp_footer', __NAMESPACE__ . '\print_offcanvas', 5 );
/**
 * Print the panel. menus.js opens it from the GeneratePress menu button, from
 * the button below, and from any link to #offcanvas.
 */
function print_offcanvas() {
	if ( 'off' === setting( 'offcanvas' ) ) {
		return;
	}

	$location = 'primary';

	foreach ( array( 'offcanvas', 'mobile' ) as $candidate ) {
		if ( has_nav_menu( $candidate ) ) {
			$location = $candidate;
			break;
		}
	}

	$nav = render_nav(
		array(
			'menu'     => $location,
			'mobile'   => 'none',
			'vertical' => true,
			'label'    => __( 'Site menu', 'bizbase' ),
		)
	);

	ob_start();
	dynamic_sidebar( 'bizbase-offcanvas' );
	$widgets = ob_get_clean();

	printf(
		'<dialog id="offcanvas" class="bb-offcanvas bb-offcanvas--%1$s" aria-label="%2$s" style="--bb-panel-width:%3$dpx"><button type="button" class="bb-close" data-bb-close aria-label="%4$s">%5$s</button>%6$s%7$s</dialog>',
		esc_attr( setting( 'offcanvas_style' ) ),
		esc_attr__( 'Site menu', 'bizbase' ),
		absint( setting( 'offcanvas_width' ) ),
		esc_attr__( 'Close menu', 'bizbase' ),
		'<svg viewBox="0 0 24 24" aria-hidden="true" width="1em" height="1em" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M5 5l14 14M19 5L5 19"/></svg>',
		$nav, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in render_nav().
		$widgets ? '<div class="bb-offcanvas__widgets">' . $widgets . '</div>' : '' // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Widgets.
	);
}

add_action( 'wp', __NAMESPACE__ . '\offcanvas_menu_bar_button', 20 );
/**
 * Menu bar button that opens the panel on large screens.
 */
function offcanvas_menu_bar_button() {
	if ( ! menu_setting_on( 'offcanvas', 'desktop' ) || is_admin() ) {
		return;
	}

	add_action(
		'generate_menu_bar_items',
		function () {
			printf(
				'<span class="menu-bar-item bb-offcanvas-item"><a href="#offcanvas" role="button" aria-haspopup="dialog" aria-label="%s">%s</a></span>',
				esc_attr__( 'Open menu', 'bizbase' ),
				generate_get_svg_icon( 'menu-bars' ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Theme icon.
			);
		},
		20
	);
}

/* -------------------------------------------------------------------------
 * Secondary menu.
 * ---------------------------------------------------------------------- */

add_action( 'wp', __NAMESPACE__ . '\place_secondary_menu', 60 );
/**
 * Hook the secondary menu into its position.
 */
function place_secondary_menu() {
	if ( is_admin() || ! has_nav_menu( 'secondary' ) || is_part_hidden( 'secondary' ) ) {
		return;
	}

	$positions = array(
		'above-header'  => array( 'generate_before_header', 7 ),
		'below-header'  => array( 'generate_after_header', 7 ),
		'before-footer' => array( 'generate_before_footer', 20 ),
	);

	list( $hook, $priority ) = $positions[ one_of( setting( 'secondary_position' ), array_keys( $positions ) ) ];

	add_action(
		$hook,
		function () {
			$modes = array(
				'toggle' => 'dropdown',
				'show'   => 'none',
				'hide'   => 'none',
			);
			$mobile = one_of( setting( 'secondary_mobile' ), array_keys( $modes ) );

			$nav = render_nav(
				array(
					'menu'        => 'secondary',
					'label'       => __( 'Secondary menu', 'bizbase' ),
					'mobile'      => $modes[ $mobile ],
					'toggle_text' => __( 'More', 'bizbase' ),
				)
			);

			if ( $nav ) {
				printf(
					'<div class="bb-secondary-nav bb-secondary-nav--%1$s%2$s"><div class="grid-container">%3$s</div></div>',
					esc_attr( setting( 'secondary_align' ) ),
					'hide' === $mobile ? ' hide-on-mobile' : '',
					$nav // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in render_nav().
				);
			}
		},
		$priority
	);
}
