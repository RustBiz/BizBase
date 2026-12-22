<?php
/**
 * Theme updates from GitHub releases, shown under Dashboard > Updates.
 *
 * WordPress does the checking, downloading and installing. This file only tells
 * it which version is newest, through the filter core provides for themes with an
 * "Update URI" header. If GitHub cannot be reached, nothing changes on the site.
 *
 * To release a version:
 * 1. Change the version in style.css and in functions.php.
 * 2. Push, then publish a GitHub release with a tag such as "v1.2.0". Sites offer
 *    a version only once its release is published. Drafts and pre-releases are
 *    ignored, and so is a tag that does not match the version in style.css.
 *
 * @package BizBase
 */

namespace BizBase;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// The repository that updates come from. Keep in step with "Update URI" in style.css.
const UPDATE_REPOSITORY = 'RustBiz/BizBase';

/**
 * Ask the GitHub API for something in the repository.
 *
 * @param string $path   Path after the repository name.
 * @param string $accept Response format.
 * @return string Response body, or '' when it failed.
 */
function github_get( string $path, string $accept ): string {
	$response = wp_safe_remote_get(
		'https://api.github.com/repos/' . UPDATE_REPOSITORY . '/' . $path,
		array(
			'timeout'    => 8,
			// The WordPress default would send the site's address to GitHub.
			'user-agent' => 'BizBase/' . BIZBASE_VERSION,
			'headers'    => array( 'Accept' => $accept ),
		)
	);

	return 200 === wp_remote_retrieve_response_code( $response ) ? wp_remote_retrieve_body( $response ) : '';
}

/**
 * The newest published release.
 *
 * @return array{version: string, notes: string}|null Null when there is none.
 */
function latest_release(): ?array {
	$release = json_decode( github_get( 'releases/latest', 'application/vnd.github+json' ), true );
	$tag     = is_array( $release ) && is_string( $release['tag_name'] ?? null ) ? $release['tag_name'] : '';

	// The version becomes part of the download address, so accept nothing but numbers.
	if ( ! preg_match( '/^v(\d+\.\d+\.\d+)$/D', $tag, $match ) ) {
		return null;
	}

	return array(
		'version' => $match[1],
		'notes'   => is_string( $release['body'] ?? null ) ? $release['body'] : '',
	);
}

/**
 * Read headers from the style.css of a release.
 *
 * @param string $version Version number.
 * @return array{version: string, requires: string, requires_php: string} Empty strings when missing.
 */
function release_headers( string $version ): array {
	$css     = github_get( 'contents/style.css?ref=v' . $version, 'application/vnd.github.raw+json' );
	$headers = array(
		'version'      => 'Version',
		'requires'     => 'Requires at least',
		'requires_php' => 'Requires PHP',
	);

	foreach ( $headers as $key => $label ) {
		$headers[ $key ] = preg_match( '/^' . $label . ':[ \t]*([\d.]+)/m', $css, $match ) ? $match[1] : '';
	}

	return $headers;
}

add_filter( 'update_themes_github.com', __NAMESPACE__ . '\find_update', 10, 3 );
/**
 * Tell WordPress about the newest version. Core compares it with the installed one.
 *
 * @param mixed  $update     Answer from an earlier filter, or false.
 * @param array  $theme      Headers of the theme being checked.
 * @param string $stylesheet Folder of the theme being checked.
 * @return mixed
 */
function find_update( mixed $update, array $theme, string $stylesheet ): mixed {
	// Other themes on GitHub use this filter too.
	if ( get_stylesheet() !== $stylesheet || 'https://github.com/' . UPDATE_REPOSITORY !== $theme['UpdateURI'] ) {
		return $update;
	}

	$release = latest_release();

	if ( ! $release ) {
		return $update;
	}

	$found = array(
		'theme'   => $stylesheet,
		'version' => $release['version'],
		'url'     => admin_url( 'admin-post.php?action=bizbase_release' ),
		'package' => 'https://github.com/' . UPDATE_REPOSITORY . '/archive/refs/tags/v' . $release['version'] . '.zip',
		'notes'   => $release['notes'],
	);

	if ( version_compare( $release['version'], BIZBASE_VERSION, '<=' ) ) {
		return $found;
	}

	$headers = release_headers( $release['version'] );

	// A mismatch would be offered again and again after every update.
	if ( $headers['version'] !== $release['version'] ) {
		return $update;
	}

	// WordPress refuses the update when the site does not meet these.
	return $found + array(
		'requires'     => $headers['requires'],
		'requires_php' => $headers['requires_php'],
	);
}

add_filter( 'upgrader_source_selection', __NAMESPACE__ . '\rename_download', 10, 4 );
/**
 * GitHub names the folder in its zip "BizBase-1.2.0". Give it the name of the
 * installed theme, or WordPress would add a second theme beside this one.
 *
 * @param mixed        $source        Unpacked theme folder, or a WP_Error.
 * @param string       $remote_source Folder that holds it.
 * @param \WP_Upgrader $upgrader      Upgrader.
 * @param array        $extra         What is being updated.
 * @return mixed
 */
function rename_download( mixed $source, string $remote_source, \WP_Upgrader $upgrader, array $extra ): mixed {
	global $wp_filesystem;

	if ( ! is_string( $source ) || ( $extra['theme'] ?? '' ) !== get_stylesheet() ) {
		return $source;
	}

	$target = trailingslashit( $remote_source ) . get_stylesheet() . '/';

	if ( trailingslashit( $source ) === $target ) {
		return $source;
	}

	if ( ! $wp_filesystem->move( untrailingslashit( $source ), untrailingslashit( $target ) ) ) {
		return new \WP_Error( 'bizbase_rename', __( 'The downloaded theme folder could not be renamed.', 'bizbase' ) );
	}

	return $target;
}

add_action( 'admin_post_bizbase_release', __NAMESPACE__ . '\print_release_notes' );
/**
 * Release notes for the "View details" window. GitHub pages refuse to open there.
 */
function print_release_notes(): never {
	if ( ! current_user_can( 'update_themes' ) ) {
		wp_die( esc_html__( 'You are not allowed to do that.', 'bizbase' ), 403 );
	}

	$updates = get_site_transient( 'update_themes' );
	$update  = $updates->response[ get_stylesheet() ] ?? $updates->no_update[ get_stylesheet() ] ?? array();
	$notes   = trim( $update['notes'] ?? '' );

	/* translators: %s: version number */
	$title = sprintf( __( 'BizBase %s', 'bizbase' ), $update['new_version'] ?? BIZBASE_VERSION );
	$notes = $notes ? $notes : __( 'There are no notes for this version.', 'bizbase' );

	// The plain WordPress message page, which needs no admin screen around it.
	wp_die( '<h1>' . esc_html( $title ) . '</h1>' . wp_kses_post( wpautop( esc_html( $notes ) ) ), esc_html( $title ), 200 );
}
