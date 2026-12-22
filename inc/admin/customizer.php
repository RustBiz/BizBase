<?php
/**
 * Customizer controls. Built from /inc/config/settings.php and /inc/config/spacing.php.
 *
 * @package BizBase
 */

namespace BizBase;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'customize_register', __NAMESPACE__ . '\register_customizer', 1001 );
/**
 * Add the BizBase panel.
 *
 * @param \WP_Customize_Manager $manager Customizer.
 */
function register_customizer( \WP_Customize_Manager $manager ): void {
	$manager->add_panel(
		'bizbase',
		array(
			'title'       => __( 'BizBase', 'bizbase' ),
			'description' => __( 'Menus, blog layout, backgrounds, spacing and the footer. Headers, footers, templates and popups are under BizBase > Elements.', 'bizbase' ),
			'priority'    => 20,
		)
	);

	foreach ( config( 'settings' ) as $section_id => $section ) {
		$manager->add_section(
			"bizbase_{$section_id}",
			array(
				'title'       => $section['title'],
				'description' => $section['description'] ?? '',
				'panel'       => 'bizbase',
			)
		);

		foreach ( $section['fields'] as $key => $field ) {
			add_customizer_field( $manager, "bizbase_{$section_id}", $key, $field );
		}
	}

	register_spacing_controls( $manager );

	// The parent theme's advert for its paid add-on.
	$manager->remove_section( 'generatepress_upsell_section' );
	$manager->remove_control( 'blog_get_addon_desc' );
}

/**
 * Add one setting and its control.
 *
 * @param \WP_Customize_Manager $manager Customizer.
 * @param string                $section Section ID.
 * @param string                $key     Setting key.
 * @param array                 $field   Config row.
 */
function add_customizer_field( \WP_Customize_Manager $manager, string $section, string $key, array $field ): void {
	$id = SETTINGS_OPTION . "[{$key}]";

	$manager->add_setting(
		$id,
		array(
			'type'              => 'option',
			'default'           => $field['default'],
			'capability'        => 'edit_theme_options',
			'sanitize_callback' => function ( $value ) use ( $field ) {
				return sanitize_setting( $value, $field );
			},
		)
	);

	$args = array(
		'label'       => $field['label'],
		'description' => isset( $field['description'] ) ? esc_html( $field['description'] ) : '',
		'section'     => $section,
		'settings'    => $id,
	);

	if ( 'color' === $field['type'] ) {
		$manager->add_control( new \WP_Customize_Color_Control( $manager, $id, $args ) );
		return;
	}

	if ( 'image' === $field['type'] ) {
		$manager->add_control( new \WP_Customize_Image_Control( $manager, $id, $args ) );
		return;
	}

	$args['type'] = $field['type'];

	if ( 'select' === $field['type'] ) {
		$args['choices'] = $field['choices'];
	}

	if ( 'number' === $field['type'] ) {
		$args['input_attrs'] = array_intersect_key( $field, array_flip( array( 'min', 'max' ) ) );
	}

	$manager->add_control( $id, $args );
}

/**
 * Spacing controls. They save to the parent theme's own option, which already has
 * the CSS for them.
 *
 * @param \WP_Customize_Manager $manager Customizer.
 */
function register_spacing_controls( \WP_Customize_Manager $manager ): void {
	$defaults = generate_spacing_get_defaults();

	$manager->add_section(
		'bizbase_spacing',
		array(
			'title'       => __( 'Spacing', 'bizbase' ),
			'description' => __( 'All values are in pixels unless marked with %.', 'bizbase' ),
			'panel'       => 'bizbase',
		)
	);

	foreach ( config( 'spacing' ) as $key => $label ) {
		$id = "generate_spacing_settings[{$key}]";

		if ( ! isset( $defaults[ $key ] ) ) {
			continue;
		}

		$manager->add_setting(
			$id,
			array(
				'type'              => 'option',
				'default'           => $defaults[ $key ],
				'capability'        => 'edit_theme_options',
				'sanitize_callback' => __NAMESPACE__ . '\sanitize_spacing',
			)
		);

		$manager->add_control(
			$id,
			array(
				'label'       => $label,
				'section'     => 'bizbase_spacing',
				'type'        => 'number',
				'input_attrs' => array(
					'min' => 0,
					'max' => 1000,
				),
			)
		);
	}
}

/**
 * A positive whole number, or '' for "use the default".
 *
 * @param mixed $value Raw value.
 */
function sanitize_spacing( mixed $value ): string {
	return is_numeric( $value ) ? (string) absint( $value ) : '';
}

// Use the sidebar widths from the Spacing section. The parent theme reads them
// from filters rather than from its option.
foreach ( array( 'left', 'right' ) as $bizbase_side ) {
	add_filter(
		"generate_{$bizbase_side}_sidebar_width",
		function ( $width ) use ( $bizbase_side ) {
			$saved = get_option( 'generate_spacing_settings', array() );
			$key   = "{$bizbase_side}_sidebar_width";

			return ! empty( $saved[ $key ] ) ? $saved[ $key ] : $width;
		}
	);
}
unset( $bizbase_side );
