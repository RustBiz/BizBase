<?php
/**
 * Theme settings: one option row, defaults from /inc/config/settings.php.
 *
 * @package BizBase
 */

namespace BizBase;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const SETTINGS_OPTION = 'bizbase_settings';

/**
 * Get one setting, or its default.
 *
 * @param string $key Setting key from /inc/config/settings.php.
 * @return mixed
 */
function setting( string $key ): mixed {
	$saved = get_option( SETTINGS_OPTION, array() );

	if ( is_array( $saved ) && isset( $saved[ $key ] ) ) {
		return $saved[ $key ];
	}

	$fields = setting_fields();

	return isset( $fields[ $key ]['default'] ) ? $fields[ $key ]['default'] : null;
}

/**
 * All setting rows as key => row, without the section level.
 *
 * @return array
 */
function setting_fields(): array {
	$fields = array();

	foreach ( config( 'settings' ) as $section ) {
		$fields += $section['fields'];
	}

	return $fields;
}

/**
 * Sanitize a value using its config row. Used by the Customizer and the importer.
 *
 * @param mixed $value Raw value.
 * @param array $field Config row.
 */
function sanitize_setting( mixed $value, array $field ): mixed {
	if ( ! is_scalar( $value ) && null !== $value ) {
		return $field['default'];
	}

	switch ( $field['type'] ) {
		case 'checkbox':
			return (bool) $value;

		case 'number':
			if ( '' === $value || null === $value ) {
				return '';
			}
			$value = (int) $value;
			$value = isset( $field['min'] ) ? max( $field['min'], $value ) : $value;
			return isset( $field['max'] ) ? min( $field['max'], $value ) : $value;

		case 'select':
			// Array keys that look like numbers become integers in PHP, so compare as strings.
			return one_of( (string) $value, array_map( 'strval', array_keys( $field['choices'] ) ), (string) $field['default'] );

		case 'color':
			return (string) sanitize_hex_color( (string) $value );

		case 'image':
			return esc_url_raw( (string) $value );

		case 'textarea':
			return wp_kses_post( (string) $value );

		default:
			return sanitize_text_field( (string) $value );
	}
}
