<?php
/**
 * Limit which blocks and settings each role can use in the editor.
 *
 * Set on BizBase > Control panel and saved in the bizbase_admin option:
 *     roles => array( role => array( blocks => string[], settings => string[] ) )
 * Both lists hold what the role can NOT use.
 *
 * Administrators are never limited, so nobody can lock themselves out. A user
 * with several roles gets the least strict result.
 *
 * This shapes the editor. It is not a security barrier: content that already uses
 * a limited block or setting stays as it is.
 *
 * @package BizBase
 */

namespace BizBase;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Settings that can be switched off for a role.
 *
 * @return array Key => label. The style group keys match /inc/config/styles.php.
 */
function limitable_settings(): array {
	$settings = array();

	foreach ( config( 'styles' ) as $key => $group ) {
		$settings[ $key ] = $group['label'];
	}

	return $settings + array(
		'rules'       => __( 'Display rules', 'bizbase' ),
		'attributes'  => __( 'HTML attributes', 'bizbase' ),
		'tags'        => __( 'Dynamic tags', 'bizbase' ),
		'code_editor' => __( 'Code editor', 'bizbase' ),
		'locking'     => __( 'Locking blocks', 'bizbase' ),
	);
}

/**
 * What the current user can not use.
 *
 * @param string $kind blocks or settings.
 * @return string[]
 */
function user_limits( string $kind ): array {
	$user = wp_get_current_user();

	if ( ! $user->exists() || current_user_can( 'manage_options' ) ) {
		return array();
	}

	$admin  = get_option( 'bizbase_admin', array() );
	$limits = null;

	foreach ( $user->roles as $role ) {
		$role_limits = isset( $admin['roles'][ $role ][ $kind ] ) ? (array) $admin['roles'][ $role ][ $kind ] : array();
		$limits      = null === $limits ? $role_limits : array_intersect( $limits, $role_limits );
	}

	return array_values( (array) $limits );
}

add_filter( 'allowed_block_types_all', __NAMESPACE__ . '\limit_blocks', 20 );
/**
 * Remove the limited blocks from the inserter.
 *
 * @param bool|string[] $allowed All blocks (true) or a list of names.
 */
function limit_blocks( bool|array $allowed ): bool|array {
	$limits = user_limits( 'blocks' );

	if ( ! $limits || false === $allowed ) {
		return $allowed;
	}

	if ( ! is_array( $allowed ) ) {
		$allowed = array_keys( \WP_Block_Type_Registry::get_instance()->get_all_registered() );
	}

	return array_values( array_diff( $allowed, $limits ) );
}

add_filter( 'block_editor_settings_all', __NAMESPACE__ . '\limit_editor_settings', 99 );
/**
 * Switch off the matching controls of WordPress blocks. BizBase blocks read the
 * same limits in the editor script.
 *
 * @param array $settings Editor settings.
 */
function limit_editor_settings( array $settings ): array {
	$limits = user_limits( 'settings' );

	if ( in_array( 'code_editor', $limits, true ) ) {
		$settings['codeEditingEnabled'] = false;
	}

	if ( in_array( 'locking', $limits, true ) ) {
		$settings['canLockBlocks'] = false;
	}

	$features = array(
		'colors'     => array(
			'color' => array( 'custom', 'customGradient', 'customDuotone', 'defaultPalette', 'defaultGradients', 'defaultDuotone', 'background', 'text', 'link', 'heading', 'button', 'caption' ),
		),
		'typography' => array(
			'typography' => array( 'customFontSize', 'defaultFontSizes', 'dropCap', 'fontStyle', 'fontWeight', 'letterSpacing', 'lineHeight', 'textAlign', 'textDecoration', 'textTransform', 'writingMode' ),
		),
		'spacing'    => array(
			'spacing' => array( 'blockGap', 'margin', 'padding', 'customSpacingSize', 'defaultSpacingSizes' ),
		),
		'borders'    => array(
			'border' => array( 'color', 'radius', 'style', 'width' ),
		),
		'sizing'     => array(
			'dimensions' => array( 'aspectRatio', 'minHeight', 'height', 'width' ),
		),
		'effects'    => array(
			'shadow' => array( 'defaultPresets' ),
		),
		'position'   => array(
			'position' => array( 'fixed', 'sticky' ),
		),
	);

	foreach ( array_intersect_key( $features, array_flip( $limits ) ) as $groups ) {
		foreach ( $groups as $group => $keys ) {
			foreach ( $keys as $key ) {
				$settings['__experimentalFeatures'][ $group ][ $key ] = false;
			}
		}
	}

	if ( in_array( 'colors', $limits, true ) ) {
		$settings['disableCustomColors']    = true;
		$settings['disableCustomGradients'] = true;
		$settings['colors']                 = array();
		$settings['gradients']              = array();

		foreach ( array( 'theme', 'default', 'custom' ) as $origin ) {
			$settings['__experimentalFeatures']['color']['palette'][ $origin ]   = array();
			$settings['__experimentalFeatures']['color']['gradients'][ $origin ] = array();
		}
	}

	if ( in_array( 'typography', $limits, true ) ) {
		$settings['disableCustomFontSizes'] = true;
		$settings['enableCustomLineHeight'] = false;
		$settings['fontSizes']              = array();
	}

	return $settings;
}
