<?php
/**
 * Show or hide menu items with rules.
 *
 * The rules button is on Appearance > Menus, inside each item. Items in the
 * WordPress Navigation block are blocks, so they use block-rules.php instead.
 *
 * @package BizBase
 */

namespace BizBase;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const MENU_RULES_META = '_bizbase_rules';

add_filter( 'wp_get_nav_menu_items', __NAMESPACE__ . '\filter_menu_items', 20 );
/**
 * Remove items whose rules fail, and everything below them.
 *
 * @param \WP_Post[] $items Menu items in menu order.
 */
function filter_menu_items( $items ): mixed {
	if ( is_admin() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || ! is_array( $items ) ) {
		return $items;
	}

	$removed = array();

	foreach ( $items as $index => $item ) {
		$rules         = get_post_meta( $item->ID, MENU_RULES_META, true );
		$parent_hidden = $item->menu_item_parent && isset( $removed[ (int) $item->menu_item_parent ] );

		if ( $parent_hidden || ( $rules && ! rules_pass( $rules ) ) ) {
			$removed[ $item->ID ] = true;
			unset( $items[ $index ] );
		}
	}

	return array_values( $items );
}

add_action( 'wp_nav_menu_item_custom_fields', __NAMESPACE__ . '\menu_item_field', 10, 2 );
/**
 * Hidden input that holds the rules. The editor script draws the controls.
 *
 * @param int    $item_id Menu item ID.
 * @param object $item    Menu item.
 */
function menu_item_field( $item_id, object $item ): void {
	$rules = get_post_meta( (int) $item_id, MENU_RULES_META, true );

	printf(
		'<div class="bizbase-menu-rules description-wide" style="clear:both"><input type="hidden" name="bizbase_rules[%1$d]" value="%2$s"></div>',
		(int) $item_id,
		esc_attr( wp_json_encode( $rules ? $rules : (object) array() ) )
	);
}

add_action( 'wp_update_nav_menu_item', __NAMESPACE__ . '\save_menu_item_rules', 10, 2 );
/**
 * Save the rules. WordPress checks the nonce and permissions on this screen; the
 * capability is checked again because other code can call this action.
 *
 * @param int $menu_id Menu ID.
 * @param int $item_id Menu item ID.
 */
function save_menu_item_rules( $menu_id, int $item_id ): void {
	// phpcs:disable WordPress.Security.NonceVerification.Missing -- Checked by nav-menus.php.
	if ( ! isset( $_POST['bizbase_rules'][ $item_id ] ) || ! is_string( $_POST['bizbase_rules'][ $item_id ] ) || ! current_user_can( 'edit_theme_options' ) ) {
		return;
	}

	$rules = sanitize_rules( json_decode( wp_unslash( $_POST['bizbase_rules'][ $item_id ] ), true ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- sanitize_rules().
	// phpcs:enable

	if ( $rules['groups'] ) {
		update_post_meta( $item_id, MENU_RULES_META, wp_slash( $rules ) );
	} else {
		delete_post_meta( $item_id, MENU_RULES_META );
	}
}

add_action( 'admin_enqueue_scripts', __NAMESPACE__ . '\menu_screen_scripts' );
/**
 * Load the rules builder on Appearance > Menus.
 *
 * @param string|null $screen Admin page. Null in pop-up windows that plugins open.
 */
function menu_screen_scripts( ?string $screen ): void {
	if ( 'nav-menus.php' !== $screen ) {
		return;
	}

	register_editor_scripts();
	wp_enqueue_script( 'bizbase-menu-rules' );
	wp_enqueue_style( 'wp-components' );
	wp_enqueue_style( 'bizbase-editor' );
}
