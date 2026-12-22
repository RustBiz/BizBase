<?php
/**
 * Control panel tab: export and import.
 *
 * @package BizBase
 */

namespace BizBase;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Tools tab. It has its own forms, so it is printed outside the settings form.
 */
function print_tools_tab(): void {
	$action = admin_url( 'admin-post.php' );
	?>
	<h2><?php esc_html_e( 'Version', 'bizbase' ); ?></h2>
	<p>
		<?php
		/* translators: %s: version number */
		echo esc_html( sprintf( __( 'BizBase %s', 'bizbase' ), BIZBASE_VERSION ) );
		?>
		<?php if ( current_user_can( 'update_themes' ) ) : ?>
			&middot; <a href="<?php echo esc_url( self_admin_url( 'update-core.php?force-check=1' ) ); ?>"><?php esc_html_e( 'Check for updates', 'bizbase' ); ?></a>
		<?php endif; ?>
	</p>

	<h2><?php esc_html_e( 'Export', 'bizbase' ); ?></h2>
	<p><?php esc_html_e( 'Move a setup to another site: menu, blog and design settings, colors, type, spacing, role limits and elements. The phone number, image files, menus and pages are not included, so set those on the new site.', 'bizbase' ); ?></p>
	<form method="post" action="<?php echo esc_url( $action ); ?>">
		<input type="hidden" name="action" value="bizbase_export">
		<?php wp_nonce_field( 'bizbase_export' ); ?>
		<?php submit_button( __( 'Download export file', 'bizbase' ), 'secondary', 'submit', false ); ?>
	</form>

	<h2><?php esc_html_e( 'Import', 'bizbase' ); ?></h2>
	<p><?php esc_html_e( 'This replaces the BizBase and GeneratePress settings on this site. Imported elements are added as drafts next to the ones you have.', 'bizbase' ); ?></p>
	<form method="post" enctype="multipart/form-data" action="<?php echo esc_url( $action ); ?>">
		<input type="hidden" name="action" value="bizbase_import">
		<?php wp_nonce_field( 'bizbase_import' ); ?>
		<label for="bizbase-file" class="screen-reader-text"><?php esc_html_e( 'Export file', 'bizbase' ); ?></label>
		<input type="file" id="bizbase-file" name="file" accept=".json,application/json" required>
		<?php submit_button( __( 'Import file', 'bizbase' ), 'secondary', 'submit', false ); ?>
	</form>
	<?php
}

add_action( 'admin_post_bizbase_export', __NAMESPACE__ . '\send_export' );
/**
 * Send the export file.
 */
function send_export(): never {
	check_panel_request( 'bizbase_export' );

	nocache_headers();
	header( 'Content-Type: application/json; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename="bizbase-export-' . wp_date( 'Y-m-d' ) . '.json"' );
	echo wp_json_encode( export_data(), JSON_PRETTY_PRINT );
	exit;
}

/**
 * Data in an export file.
 *
 * @return array
 */
function export_data(): array {
	$elements = array();

	foreach ( get_posts(
		array(
			'post_type'      => ELEMENT_TYPE,
			'post_status'    => array( 'publish', 'draft' ),
			'posts_per_page' => 500,
		)
	) as $post ) {
		$elements[] = array(
			'title'    => $post->post_title,
			'content'  => $post->post_content,
			'settings' => element_settings( $post->ID ),
		);
	}

	// One client's number must not end up on another client's site.
	$settings = array_diff_key( (array) get_option( SETTINGS_OPTION, array() ), array( 'phone' => 1 ) );

	return array(
		'bizbase'  => BIZBASE_VERSION,
		'settings' => (object) $settings,
		'parent'   => (object) get_option( 'generate_settings', array() ),
		'spacing'  => (object) get_option( 'generate_spacing_settings', array() ),
		'admin'    => (object) get_option( 'bizbase_admin', array() ),
		'elements' => $elements,
	);
}

add_action( 'admin_post_bizbase_import', __NAMESPACE__ . '\receive_import' );
/**
 * Read an uploaded export file.
 */
function receive_import(): never {
	check_panel_request( 'bizbase_import' );

	// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput -- Checked above. The path is made by PHP.
	$path = $_FILES['file']['tmp_name'] ?? '';
	// phpcs:ignore WordPress.WP.AlternativeFunctions -- Uploaded file.
	$data = $path && is_uploaded_file( $path ) ? json_decode( file_get_contents( $path ), true ) : null;

	panel_redirect( 'tools', import_data( $data ) ? 'imported' : 'invalid' );
}

/**
 * Apply an export. Every value is cleaned as if it had been typed in.
 *
 * @param mixed $data Decoded file.
 * @return bool False when the data is not a BizBase export.
 */
function import_data( mixed $data ): bool {
	if ( ! is_array( $data ) || empty( $data['bizbase'] ) ) {
		return false;
	}

	$list = function ( $key ) use ( $data ) {
		return isset( $data[ $key ] ) && is_array( $data[ $key ] ) ? $data[ $key ] : array();
	};

	$settings = array();

	foreach ( array_intersect_key( $list( 'settings' ), setting_fields() ) as $key => $value ) {
		$settings[ $key ] = sanitize_setting( $value, setting_fields()[ $key ] );
	}

	update_option( SETTINGS_OPTION, $settings );

	// Parent theme settings: known keys only, plain text only.
	$clean = function ( $value ) use ( &$clean ) {
		if ( is_array( $value ) ) {
			return array_map( $clean, $value );
		}
		return is_string( $value ) ? sanitize_text_field( $value ) : $value;
	};

	$parent = array_intersect_key( $list( 'parent' ), generate_get_defaults() + generate_get_color_defaults() );
	update_option( 'generate_settings', $clean( $parent ) );
	update_option( 'generate_spacing_settings', array_map( __NAMESPACE__ . '\sanitize_spacing', array_intersect_key( $list( 'spacing' ), generate_spacing_get_defaults() ) ) );

	$admin       = $list( 'admin' );
	$clean_admin = array(
		'allowed_options'     => isset( $admin['allowed_options'] ) ? sanitize_textarea_field( $admin['allowed_options'] ) : '',
		'allowed_user_fields' => isset( $admin['allowed_user_fields'] ) ? sanitize_textarea_field( $admin['allowed_user_fields'] ) : '',
		'roles'               => array(),
	);

	foreach ( isset( $admin['roles'] ) ? (array) $admin['roles'] : array() as $role => $limits ) {
		foreach ( array( 'blocks', 'settings' ) as $kind ) {
			$clean_admin['roles'][ sanitize_key( $role ) ][ $kind ] = isset( $limits[ $kind ] ) ? array_values( array_map( 'sanitize_text_field', (array) $limits[ $kind ] ) ) : array();
		}
	}

	update_option( 'bizbase_admin', $clean_admin );

	foreach ( $list( 'elements' ) as $element ) {
		if ( ! isset( $element['title'], $element['content'], $element['settings'] ) || ! is_string( $element['content'] ) ) {
			continue;
		}

		$post_id = wp_insert_post(
			wp_slash(
				array(
					'post_type'    => ELEMENT_TYPE,
					'post_status'  => 'draft',
					'post_title'   => sanitize_text_field( $element['title'] ),
					'post_content' => $element['content'],
				)
			)
		);

		if ( $post_id ) {
			update_post_meta( $post_id, ELEMENT_META, wp_slash( sanitize_element( $element['settings'] ) ) );
		}
	}

	clear_css_cache();

	return true;
}
