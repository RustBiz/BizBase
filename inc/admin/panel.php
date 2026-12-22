<?php
/**
 * The BizBase control panel (its own item in the admin menu).
 *
 * Tabs that list theme settings are built from /inc/config/settings.php, so a new
 * setting shows up here and in the Customizer at the same time. To add a tab, add
 * a row to panel_tabs().
 *
 * @package BizBase
 */

namespace BizBase;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Tabs. The keys of each row:
 *
 * - sections: Setting sections to show (keys from the settings config).
 * - print: Function that prints extra content.
 * - save: Function that saves it. Receives the unslashed form data.
 * - form: False when the tab has its own forms.
 *
 * @return array
 */
function panel_tabs(): array {
	return apply_filters(
		'bizbase_panel_tabs',
		array(
			'overview' => array(
				'label' => __( 'Overview', 'bizbase' ),
				'print' => __NAMESPACE__ . '\print_overview_tab',
				'form'  => false,
			),
			'menus'    => array(
				'label'    => __( 'Header and menus', 'bizbase' ),
				'sections' => array( 'phone', 'sticky', 'mobile', 'offcanvas', 'secondary' ),
			),
			'blog'     => array(
				'label'    => __( 'Blog', 'bizbase' ),
				'sections' => array( 'blog' ),
			),
			'design'   => array(
				'label'    => __( 'Backgrounds and footer', 'bizbase' ),
				'sections' => array( 'copyright', 'backgrounds' ),
			),
			'spacing'  => array(
				'label' => __( 'Spacing', 'bizbase' ),
				'print' => __NAMESPACE__ . '\print_spacing_tab',
				'save'  => __NAMESPACE__ . '\save_spacing_tab',
			),
			'roles'    => array(
				'label' => __( 'Role limits', 'bizbase' ),
				'print' => __NAMESPACE__ . '\print_roles_tab',
				'save'  => __NAMESPACE__ . '\save_roles_tab',
			),
			'tags'     => array(
				'label' => __( 'Dynamic tags', 'bizbase' ),
				'print' => __NAMESPACE__ . '\print_tags_tab',
				'save'  => __NAMESPACE__ . '\save_tags_tab',
			),
			'tools'    => array(
				'label' => __( 'Export and import', 'bizbase' ),
				'print' => __NAMESPACE__ . '\print_tools_tab',
				'form'  => false,
			),
		)
	);
}

add_action( 'admin_menu', __NAMESPACE__ . '\add_panel_menu', 9 );
/**
 * Add the menu item. Elements are listed under it (see register_element_type()).
 */
function add_panel_menu(): void {
	add_menu_page( __( 'BizBase', 'bizbase' ), __( 'BizBase', 'bizbase' ), 'manage_options', 'bizbase', __NAMESPACE__ . '\print_panel', 'dashicons-layout', 59 );
	add_submenu_page( 'bizbase', __( 'BizBase control panel', 'bizbase' ), __( 'Control panel', 'bizbase' ), 'manage_options', 'bizbase' );
}

add_action(
	'admin_enqueue_scripts',
	function ( $screen ) {
		if ( 'toplevel_page_bizbase' !== $screen ) {
			return;
		}

		wp_enqueue_media();
		list( $url, $version ) = asset( 'assets/css/panel.css' );
		wp_enqueue_style( 'bizbase-panel', $url, array( 'wp-color-picker' ), $version );
		list( $url, $version ) = asset( 'assets/js/panel.js' );
		wp_enqueue_script( 'bizbase-panel', $url, array( 'jquery', 'wp-color-picker' ), $version, true );
		wp_localize_script(
			'bizbase-panel',
			'bizbasePanel',
			array(
				'choose' => __( 'Choose image', 'bizbase' ),
				'use'    => __( 'Use this image', 'bizbase' ),
			)
		);
	}
);

/**
 * Address of a tab.
 *
 * @param string $tab Tab key.
 */
function panel_url( string $tab = 'overview' ): string {
	return admin_url( 'admin.php?page=bizbase&tab=' . $tab );
}

/**
 * Print the page.
 */
function print_panel(): void {
	$tabs = panel_tabs();
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Only picks what to show.
	$current = one_of( isset( $_GET['tab'] ) ? sanitize_key( $_GET['tab'] ) : '', array_keys( $tabs ) );
	$notice  = isset( $_GET['notice'] ) ? sanitize_key( $_GET['notice'] ) : '';
	// phpcs:enable
	$tab = $tabs[ $current ];

	$notices = array(
		'saved'    => array( 'success', __( 'Settings saved.', 'bizbase' ) ),
		'imported' => array( 'success', __( 'Settings imported.', 'bizbase' ) ),
		'invalid'  => array( 'error', __( 'That file is not a BizBase export. Nothing was changed.', 'bizbase' ) ),
	);
	?>
	<div class="wrap bizbase-panel">
		<h1><?php esc_html_e( 'BizBase', 'bizbase' ); ?></h1>

		<?php if ( isset( $notices[ $notice ] ) ) : ?>
			<div class="notice notice-<?php echo esc_attr( $notices[ $notice ][0] ); ?> is-dismissible"><p><?php echo esc_html( $notices[ $notice ][1] ); ?></p></div>
		<?php endif; ?>

		<nav class="nav-tab-wrapper" aria-label="<?php esc_attr_e( 'Control panel', 'bizbase' ); ?>">
			<?php foreach ( $tabs as $key => $item ) : ?>
				<a class="nav-tab<?php echo $key === $current ? ' nav-tab-active' : ''; ?>"<?php echo $key === $current ? ' aria-current="page"' : ''; ?> href="<?php echo esc_url( panel_url( $key ) ); ?>"><?php echo esc_html( $item['label'] ); ?></a>
			<?php endforeach; ?>
		</nav>

		<?php if ( isset( $tab['form'] ) && ! $tab['form'] ) : ?>
			<?php call_user_func( $tab['print'] ); ?>
		<?php else : ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="bizbase_save">
				<input type="hidden" name="tab" value="<?php echo esc_attr( $current ); ?>">
				<?php
				wp_nonce_field( 'bizbase_save' );

				foreach ( $tab['sections'] ?? array() as $section ) {
					print_settings_section( $section );
				}

				if ( isset( $tab['print'] ) ) {
					call_user_func( $tab['print'] );
				}

				submit_button();
				?>
			</form>
		<?php endif; ?>
	</div>
	<?php
}

/**
 * Print one section from the settings config.
 *
 * @param string $section_id Section key.
 */
function print_settings_section( string $section_id ): void {
	$section = config( 'settings' )[ $section_id ];
	?>
	<h2><?php echo esc_html( $section['title'] ); ?></h2>
	<?php if ( ! empty( $section['description'] ) ) : ?>
		<p><?php echo esc_html( $section['description'] ); ?></p>
	<?php endif; ?>
	<table class="form-table" role="presentation">
		<?php foreach ( $section['fields'] as $key => $field ) : ?>
			<tr>
				<th scope="row"><label for="bb-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $field['label'] ); ?></label></th>
				<td>
					<?php print_field( "bb-{$key}", "settings[{$key}]", $field, setting( $key ) ); ?>
					<?php if ( ! empty( $field['description'] ) ) : ?>
						<p class="description"><?php echo esc_html( $field['description'] ); ?></p>
					<?php endif; ?>
				</td>
			</tr>
		<?php endforeach; ?>
	</table>
	<?php
}

/**
 * Print one form control.
 *
 * @param string $id    HTML id.
 * @param string $name  Form name.
 * @param array  $field Config row.
 * @param mixed  $value Current value.
 */
function print_field( string $id, string $name, array $field, mixed $value ): void {
	switch ( $field['type'] ) {
		case 'checkbox':
			printf( '<input type="checkbox" id="%s" name="%s" value="1"%s>', esc_attr( $id ), esc_attr( $name ), checked( $value, true, false ) );
			break;

		case 'select':
			printf( '<select id="%s" name="%s">', esc_attr( $id ), esc_attr( $name ) );
			foreach ( $field['choices'] as $choice => $label ) {
				printf( '<option value="%s"%s>%s</option>', esc_attr( $choice ), selected( (string) $value, (string) $choice, false ), esc_html( $label ) );
			}
			echo '</select>';
			break;

		case 'textarea':
			printf( '<textarea id="%s" name="%s" rows="4" class="large-text">%s</textarea>', esc_attr( $id ), esc_attr( $name ), esc_textarea( $value ) );
			break;

		case 'number':
			printf( '<input type="number" id="%s" name="%s" value="%s" min="%s" max="%s" class="small-text">', esc_attr( $id ), esc_attr( $name ), esc_attr( $value ), esc_attr( $field['min'] ), esc_attr( $field['max'] ) );
			break;

		case 'color':
			printf( '<input type="text" id="%s" name="%s" value="%s" class="bizbase-color">', esc_attr( $id ), esc_attr( $name ), esc_attr( $value ) );
			break;

		case 'image':
			printf(
				'<span class="bizbase-image"><input type="url" id="%1$s" name="%2$s" value="%3$s" class="regular-text"> <button type="button" class="button" data-bizbase-image="%1$s">%4$s</button></span>',
				esc_attr( $id ),
				esc_attr( $name ),
				esc_attr( $value ),
				esc_html__( 'Choose image', 'bizbase' )
			);
			break;

		default:
			printf( '<input type="text" id="%s" name="%s" value="%s" class="regular-text">', esc_attr( $id ), esc_attr( $name ), esc_attr( $value ) );
	}
}

/**
 * Overview tab: what is live on the site, and where to change it.
 */
function print_overview_tab(): void {
	$counts = array_fill_keys( array_keys( element_types() ), 0 );

	foreach ( all_elements() as $post ) {
		++$counts[ element_settings( $post->ID )['type'] ];
	}

	$locations = get_nav_menu_locations();
	?>
	<h2><?php esc_html_e( 'Build with blocks', 'bizbase' ); ?></h2>
	<p><?php esc_html_e( 'Elements are headers, footers, templates and popups made in the block editor. Each one shows only where its rules match.', 'bizbase' ); ?></p>
	<ul class="bizbase-cards">
		<?php foreach ( element_types() as $type => $info ) : ?>
			<li>
				<h3><?php echo esc_html( $info['label'] ); ?></h3>
				<p><?php echo esc_html( $info['help'] ); ?></p>
				<p class="bizbase-cards__actions">
					<a class="button" href="<?php echo esc_url( admin_url( 'post-new.php?post_type=' . ELEMENT_TYPE . '&bizbase_type=' . $type ) ); ?>"><?php esc_html_e( 'Add', 'bizbase' ); ?></a>
					<?php if ( $counts[ $type ] ) : ?>
						<a href="<?php echo esc_url( admin_url( 'edit.php?post_type=' . ELEMENT_TYPE ) ); ?>">
							<?php
							/* translators: %d: number of published elements */
							echo esc_html( sprintf( _n( '%d live', '%d live', $counts[ $type ], 'bizbase' ), $counts[ $type ] ) );
							?>
						</a>
					<?php endif; ?>
				</p>
			</li>
		<?php endforeach; ?>
	</ul>

	<h2><?php esc_html_e( 'Menus', 'bizbase' ); ?></h2>
	<table class="widefat striped" style="max-width:700px">
		<tbody>
			<?php foreach ( get_registered_nav_menus() as $location => $label ) : ?>
				<?php $menu = ! empty( $locations[ $location ] ) ? wp_get_nav_menu_object( $locations[ $location ] ) : false; ?>
				<tr>
					<td><?php echo esc_html( $label ); ?></td>
					<td><?php echo esc_html( $menu ? $menu->name : __( 'No menu assigned', 'bizbase' ) ); ?></td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>

	<p class="bizbase-links">
		<a class="button" href="<?php echo esc_url( admin_url( 'nav-menus.php' ) ); ?>"><?php esc_html_e( 'Edit menus', 'bizbase' ); ?></a>
		<a class="button" href="<?php echo esc_url( admin_url( 'customize.php?autofocus[section]=generate_colors_section' ) ); ?>"><?php esc_html_e( 'Colors', 'bizbase' ); ?></a>
		<a class="button" href="<?php echo esc_url( admin_url( 'customize.php?autofocus[section]=generate_typography_section' ) ); ?>"><?php esc_html_e( 'Typography', 'bizbase' ); ?></a>
		<a class="button" href="<?php echo esc_url( admin_url( 'customize.php?autofocus[panel]=bizbase' ) ); ?>"><?php esc_html_e( 'Change settings with a live preview', 'bizbase' ); ?></a>
	</p>
	<?php
}

/**
 * Spacing tab. Saves to the parent theme's option, like the Customizer section.
 */
function print_spacing_tab(): void {
	$values = wp_parse_args( get_option( 'generate_spacing_settings', array() ), generate_spacing_get_defaults() );
	?>
	<p><?php esc_html_e( 'All values are in pixels unless marked with %.', 'bizbase' ); ?></p>
	<div class="bizbase-spacing">
		<?php foreach ( config( 'spacing' ) as $key => $label ) : ?>
			<?php if ( isset( $values[ $key ] ) ) : ?>
				<label><?php echo esc_html( $label ); ?> <input type="number" min="0" max="1000" class="small-text" name="spacing[<?php echo esc_attr( $key ); ?>]" value="<?php echo esc_attr( $values[ $key ] ); ?>"></label>
			<?php endif; ?>
		<?php endforeach; ?>
	</div>
	<?php
}

/**
 * Save the spacing tab.
 *
 * @param array $posted Unslashed form data.
 */
function save_spacing_tab( array $posted ): void {
	$saved = (array) get_option( 'generate_spacing_settings', array() );

	foreach ( array_keys( config( 'spacing' ) ) as $key ) {
		if ( isset( $posted['spacing'][ $key ] ) ) {
			$saved[ $key ] = sanitize_spacing( $posted['spacing'][ $key ] );
		}
	}

	update_option( 'generate_spacing_settings', $saved );
}

/**
 * Stop unless the form came from an administrator.
 *
 * @param string $action Nonce action.
 */
function check_panel_request( string $action ): void {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You are not allowed to do that.', 'bizbase' ), 403 );
	}

	check_admin_referer( $action );
}

/**
 * Go back to a tab with a message.
 *
 * @param string $tab    Tab key.
 * @param string $notice Key from print_panel().
 */
function panel_redirect( string $tab, string $notice ): never {
	wp_safe_redirect( panel_url( $tab ) . '&notice=' . $notice );
	exit;
}

add_action( 'admin_post_bizbase_save', __NAMESPACE__ . '\save_panel' );
/**
 * Save the tab that was submitted.
 */
function save_panel(): never {
	check_panel_request( 'bizbase_save' );

	$posted = wp_unslash( $_POST ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Checked above.
	$tabs   = panel_tabs();
	$key    = one_of( $posted['tab'] ?? '', array_keys( $tabs ) );
	$tab    = $tabs[ $key ];

	if ( ! empty( $tab['sections'] ) ) {
		$saved = (array) get_option( SETTINGS_OPTION, array() );

		foreach ( $tab['sections'] as $section ) {
			foreach ( config( 'settings' )[ $section ]['fields'] as $name => $field ) {
				// An unticked checkbox is not in the form data.
				$value          = $posted['settings'][ $name ] ?? '';
				$saved[ $name ] = sanitize_setting( $value, $field );
			}
		}

		update_option( SETTINGS_OPTION, $saved );
	}

	if ( isset( $tab['save'] ) ) {
		call_user_func( $tab['save'], $posted );
	}

	clear_css_cache();
	panel_redirect( $key, 'saved' );
}
