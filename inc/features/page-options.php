<?php
/**
 * Hide the header, title, footer and other parts of a page.
 *
 * Two ways to choose:
 * - On one page: the "Disable Elements" tab of the GeneratePress Layout box.
 * - On many pages or archives: a "Page layout" element with display rules.
 *
 * @package BizBase
 */

namespace BizBase;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const HIDE_META = '_bizbase_hide';

/**
 * Parts that can be hidden. The page title on single pages is also covered by
 * the parent's own "Content Title" checkbox.
 *
 * @return array Key => label.
 */
function hideable_parts() {
	return array(
		'top_bar'        => __( 'Top bar', 'bizbase' ),
		'header'         => __( 'Header', 'bizbase' ),
		'nav'            => __( 'Primary menu', 'bizbase' ),
		'secondary'      => __( 'Secondary menu', 'bizbase' ),
		'title'          => __( 'Title', 'bizbase' ),
		'featured_image' => __( 'Featured image', 'bizbase' ),
		'sidebars'       => __( 'Sidebars', 'bizbase' ),
		'footer_widgets' => __( 'Footer widgets', 'bizbase' ),
		'footer'         => __( 'Footer', 'bizbase' ),
	);
}

/**
 * Parts hidden on the current page.
 *
 * @return string[]
 */
function hidden_parts() {
	static $hidden = null;

	if ( null === $hidden ) {
		$page_id = is_singular() || ( is_home() && ! is_front_page() ) ? get_queried_object_id() : 0;
		$hidden  = $page_id ? (array) get_post_meta( $page_id, HIDE_META, true ) : array();
		$hidden  = array_unique( array_filter( apply_filters( 'bizbase_hidden_parts', $hidden ) ) );
	}

	return $hidden;
}

/**
 * Is a part hidden on the current page?
 *
 * @param string $part Key from hideable_parts().
 */
function is_part_hidden( $part ) {
	return in_array( $part, hidden_parts(), true );
}

add_action( 'wp', __NAMESPACE__ . '\apply_hidden_parts', 50 );
/**
 * Unhook the hidden parts. Runs after elements add their own headers and footers
 * (priority 20), so hiding the header also hides a header built with blocks.
 */
function apply_hidden_parts() {
	if ( is_admin() ) {
		return;
	}

	if ( is_part_hidden( 'top_bar' ) ) {
		remove_action( 'generate_before_header', 'generate_top_bar', 5 );
	}

	if ( is_part_hidden( 'header' ) ) {
		remove_all_actions( 'generate_header' );
	}

	if ( is_part_hidden( 'nav' ) || is_part_hidden( 'header' ) ) {
		remove_primary_navigation();
	}

	if ( is_part_hidden( 'title' ) ) {
		add_filter( 'generate_show_title', '__return_false', 20 );
		remove_all_actions( 'generate_archive_title' );
		remove_action( 'generate_before_loop', 'generate_do_search_results_title' );
	}

	if ( is_part_hidden( 'featured_image' ) ) {
		remove_action( 'generate_after_entry_header', 'generate_post_image' );
		remove_action( 'generate_after_header', 'generate_featured_page_header', 10 );
		remove_action( 'generate_before_content', 'generate_featured_page_header_inside_single', 10 );
	}

	if ( is_part_hidden( 'sidebars' ) ) {
		add_filter(
			'generate_sidebar_layout',
			function () {
				return 'no-sidebar';
			},
			99
		);
	}

	if ( is_part_hidden( 'footer_widgets' ) ) {
		add_filter( 'generate_footer_widgets', '__return_zero', 99 );
	}

	if ( is_part_hidden( 'footer' ) ) {
		remove_all_actions( 'generate_footer' );
	}
}

/**
 * Remove the GeneratePress primary menu from every place it can appear.
 */
function remove_primary_navigation() {
	remove_action( 'generate_after_header', 'generate_add_navigation_after_header', 5 );
	remove_action( 'generate_before_header', 'generate_add_navigation_before_header', 5 );
	remove_action( 'generate_after_header_content', 'generate_add_navigation_float_right', 5 );
	remove_action( 'generate_before_right_sidebar_content', 'generate_add_navigation_before_right_sidebar', 5 );
	remove_action( 'generate_before_left_sidebar_content', 'generate_add_navigation_before_left_sidebar', 5 );
}

add_filter( 'body_class', __NAMESPACE__ . '\hidden_part_classes' );
/**
 * Add a class such as "bb-no-header" for custom CSS.
 *
 * @param string[] $classes Body classes.
 */
function hidden_part_classes( $classes ) {
	foreach ( hidden_parts() as $part ) {
		$classes[] = 'bb-no-' . sanitize_html_class( str_replace( '_', '-', $part ) );
	}

	return $classes;
}

/* -------------------------------------------------------------------------
 * Checkboxes in the GeneratePress Layout box. The parent theme checks the nonce
 * and permissions before it fires generate_layout_meta_box_save.
 * ---------------------------------------------------------------------- */

add_action( 'generate_layout_disable_elements_section', __NAMESPACE__ . '\page_option_checkboxes' );
/**
 * Print the checkboxes.
 */
function page_option_checkboxes() {
	$hidden = (array) get_post_meta( get_the_ID(), HIDE_META, true );
	$parts  = hideable_parts();

	// The parent theme already has a title checkbox here.
	unset( $parts['title'] );

	echo '<div class="bizbase-hide-parts"><input type="hidden" name="bizbase_hide_present" value="1">';

	foreach ( $parts as $key => $label ) {
		printf(
			'<label style="display:block;margin:0 0 1em"><input type="checkbox" name="bizbase_hide[]" value="%1$s"%3$s> %2$s</label>',
			esc_attr( $key ),
			esc_html( $label ),
			checked( in_array( $key, $hidden, true ), true, false )
		);
	}

	// The parent prints a link to its paid add-on that these checkboxes replace.
	echo '</div><style>.generate_disable_elements>span{display:none!important}</style>';
}

add_action( 'generate_layout_meta_box_save', __NAMESPACE__ . '\save_page_options' );
/**
 * Save the checkboxes.
 *
 * @param int $post_id Post ID.
 */
function save_page_options( $post_id ) {
	// phpcs:disable WordPress.Security.NonceVerification.Missing -- Checked by the parent theme.
	if ( empty( $_POST['bizbase_hide_present'] ) || wp_is_post_revision( $post_id ) ) {
		return;
	}

	$hidden = isset( $_POST['bizbase_hide'] ) ? array_map( 'sanitize_key', (array) wp_unslash( $_POST['bizbase_hide'] ) ) : array();
	$hidden = array_values( array_intersect( $hidden, array_keys( hideable_parts() ) ) );
	// phpcs:enable

	if ( $hidden ) {
		update_post_meta( $post_id, HIDE_META, $hidden );
	} else {
		delete_post_meta( $post_id, HIDE_META );
	}
}
