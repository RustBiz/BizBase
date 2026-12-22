<?php
/**
 * REST access to elements, for administrators only.
 *
 * @package BizBase
 */

namespace BizBase;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * WordPress lets anyone read published posts of a type that is in the REST API.
 * The editor needs elements there, but visitors must not see unreleased popups or
 * templates, so reading needs the same permission as editing.
 */
final class Elements_Controller extends \WP_REST_Posts_Controller {

	/**
	 * Refuse everyone who cannot manage elements.
	 */
	private function check(): true|\WP_Error {
		if ( current_user_can( 'edit_theme_options' ) ) {
			return true;
		}

		return new \WP_Error( 'rest_forbidden', __( 'You are not allowed to see elements.', 'bizbase' ), array( 'status' => rest_authorization_required_code() ) );
	}

	/**
	 * List elements.
	 *
	 * @param \WP_REST_Request $request Request.
	 */
	#[\Override]
	public function get_items_permissions_check( $request ): bool|\WP_Error {
		$allowed = $this->check();

		return true === $allowed ? parent::get_items_permissions_check( $request ) : $allowed;
	}

	/**
	 * Read one element.
	 *
	 * @param \WP_REST_Request $request Request.
	 */
	#[\Override]
	public function get_item_permissions_check( $request ): bool|\WP_Error {
		$allowed = $this->check();

		return true === $allowed ? parent::get_item_permissions_check( $request ) : $allowed;
	}
}
