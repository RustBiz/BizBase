<?php
/**
 * Site phone number.
 *
 * One number for the whole site, saved with the other theme settings. It can be
 * changed on the control panel, in the Customizer, or in the block editor from
 * any Phone block that has no number of its own.
 *
 * Shown by: the Phone block, the GeneratePress header (print_header_phone), and
 * the {{site_phone}} tag.
 *
 * @package BizBase
 */

namespace BizBase;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Link address for a phone number: "(503) 555-0100 ext. 12" becomes
 * "tel:5035550100;ext=12". Letters become keypad digits.
 *
 * @param string $number Number as typed.
 * @return string '' when there are no digits.
 */
function phone_link( string $number ): string {
	$parts  = preg_split( '/\s*(?:;ext=|\bextension\b|\bext\b\.?|(?<=\d)\s*x)\s*/i', trim( (string) $number ), 2 );
	$digits = strtr( strtolower( $parts[0] ), 'abcdefghijklmnopqrstuvwxyz', '22233344455566677778889999' );
	$plus   = str_starts_with( $digits, '+' ) ? '+' : '';
	$digits = preg_replace( '/\D/', '', $digits );
	$ext    = isset( $parts[1] ) ? preg_replace( '/\D/', '', $parts[1] ) : '';

	return $digits ? 'tel:' . $plus . $digits . ( $ext ? ';ext=' . $ext : '' ) : '';
}

/**
 * The phone link.
 *
 * @param array $args number, label, icon (bool), compact (icon only on phones),
 *                    attributes (full attribute string for the link).
 * @return string '' without a number.
 */
function render_phone( array $args ): string {
	$number = trim( tags_to_text( $args['number'] ) );
	$link   = phone_link( $number );

	if ( ! $link ) {
		return '';
	}

	$label = trim( tags_to_text( $args['label'] ) );
	/* translators: %s: phone number */
	$name = $label ? "{$label} {$number}" : sprintf( __( 'Call %s', 'bizbase' ), $number );

	return sprintf(
		'<a href="%1$s" aria-label="%2$s" %3$s>%4$s<span class="bb-phone__text">%5$s<span class="bb-phone__number">%6$s</span></span></a>',
		esc_attr( $link ),
		neutralize_shortcodes( esc_attr( $name ) ),
		$args['attributes'],
		// Icon-only on phones needs an icon.
		$args['icon'] || $args['compact'] ? icon( 'phone' ) : '',
		$label ? '<span class="bb-phone__label">' . neutralize_shortcodes( esc_html( $label ) ) . '</span>' : '',
		neutralize_shortcodes( esc_html( $number ) )
	);
}

add_action( 'generate_after_header_content', __NAMESPACE__ . '\print_header_phone', 4 );
/**
 * Show the number in the GeneratePress header. Printed before the menu; CSS moves
 * it after the menu on large screens.
 */
function print_header_phone(): void {
	if ( ! setting( 'phone_header' ) || ! setting( 'phone' ) ) {
		return;
	}

	wp_enqueue_style( 'bizbase-phone' );

	echo render_phone( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in render_phone().
		array(
			'number'     => setting( 'phone' ),
			'label'      => setting( 'phone_label' ),
			'icon'       => true,
			'compact'    => true,
			'attributes' => 'class="bb-phone bb-phone--compact bb-header-phone"',
		)
	);
}

/*
-------------------------------------------------------------------------
 * Editing the site number in the block editor. The editor reads and saves it
 * through the WordPress settings API, which only administrators can use. The
 * value itself stays in our settings option.
 */

add_action(
	'init',
	function () {
		register_setting(
			'bizbase',
			'bizbase_phone',
			array(
				'type'              => 'string',
				'label'             => __( 'Phone number', 'bizbase' ),
				'show_in_rest'      => true,
				'sanitize_callback' => 'sanitize_text_field',
				'default'           => '',
			)
		);
	}
);

add_filter(
	'rest_pre_get_setting',
	function ( $value, $name ) {
		return 'bizbase_phone' === $name ? (string) setting( 'phone' ) : $value;
	},
	10,
	2
);

add_filter(
	'rest_pre_update_setting',
	function ( $done, $name, $value ) {
		if ( 'bizbase_phone' !== $name ) {
			return $done;
		}

		$saved          = (array) get_option( SETTINGS_OPTION, array() );
		$saved['phone'] = sanitize_text_field( (string) $value );
		update_option( SETTINGS_OPTION, $saved );

		return true;
	},
	10,
	3
);
