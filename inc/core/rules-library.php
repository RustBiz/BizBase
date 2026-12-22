<?php
/**
 * The built-in display rules.
 *
 * To add one:
 *
 *     add_action( 'init', function () {
 *         BizBase\register_rule( 'store_open', array( 'label' => 'Store is open', 'input' => 'none' ), function ( $op ) {
 *             return BizBase\compare( my_store_is_open(), $op, '1' );
 *         } );
 *     } );
 *
 * PAGE CACHING: rules run in PHP. If a page cache serves saved HTML, rules about
 * the visitor or the time (user, cookie, date, device) need that page left out of
 * the cache.
 *
 * @package BizBase
 */

namespace BizBase;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'init', __NAMESPACE__ . '\register_built_in_rules', 5 );
/**
 * Register the built-in rules.
 */
function register_built_in_rules(): void {
	$page    = __( 'Page', 'bizbase' );
	$user    = __( 'Visitor', 'bizbase' );
	$content = __( 'Content', 'bizbase' );
	$time    = __( 'Date and time', 'bizbase' );
	$request = __( 'Request', 'bizbase' );

	$text_ops = array( 'is', 'is_not', 'contains', 'not_contains', 'more', 'less', 'exists', 'not_exists' );

	// "is" / "is not" for a yes-or-no answer.
	$answer = function ( $truth, $op ) {
		return 'is_not' === $op ? ! $truth : (bool) $truth;
	};

	/* ---------- Page ---------- */

	register_rule(
		'location',
		array(
			'label'   => __( 'Current page', 'bizbase' ),
			'group'   => $page,
			'input'   => 'select',
			'choices' => array(
				'everywhere' => __( 'Any page', 'bizbase' ),
				'front_page' => __( 'Front page', 'bizbase' ),
				'blog'       => __( 'Blog page', 'bizbase' ),
				'singular'   => __( 'Any single post or page', 'bizbase' ),
				'archive'    => __( 'Any archive', 'bizbase' ),
				'category'   => __( 'Category archive', 'bizbase' ),
				'tag'        => __( 'Tag archive', 'bizbase' ),
				'author'     => __( 'Author archive', 'bizbase' ),
				'date'       => __( 'Date archive', 'bizbase' ),
				'search'     => __( 'Search results', 'bizbase' ),
				'not_found'  => __( '404 page', 'bizbase' ),
			),
		),
		function ( $op, $value ) use ( $answer ) {
			$checks = array(
				'everywhere' => '__return_true',
				'front_page' => 'is_front_page',
				'blog'       => 'is_home',
				'singular'   => 'is_singular',
				'archive'    => 'is_archive',
				'category'   => 'is_category',
				'tag'        => 'is_tag',
				'author'     => 'is_author',
				'date'       => 'is_date',
				'search'     => 'is_search',
				'not_found'  => 'is_404',
			);

			return isset( $checks[ $value ] ) && $answer( call_user_func( $checks[ $value ] ), $op );
		}
	);

	register_rule(
		'single',
		array(
			'label'   => __( 'Viewing a single', 'bizbase' ),
			'group'   => $page,
			'input'   => 'select',
			'choices' => __NAMESPACE__ . '\post_type_choices',
		),
		function ( $op, $value ) use ( $answer ) {
			return $answer( $value && is_singular( $value ), $op );
		}
	);

	register_rule(
		'post_type_archive',
		array(
			'label'   => __( 'Viewing the archive of', 'bizbase' ),
			'group'   => $page,
			'input'   => 'select',
			'choices' => __NAMESPACE__ . '\post_type_choices',
		),
		function ( $op, $value ) use ( $answer ) {
			$match = 'post' === $value ? is_home() || is_category() || is_tag() || is_author() || is_date() : $value && is_post_type_archive( $value );
			return $answer( $match, $op );
		}
	);

	register_rule(
		'taxonomy_archive',
		array(
			'label'   => __( 'Viewing a term archive of', 'bizbase' ),
			'group'   => $page,
			'input'   => 'select',
			'choices' => __NAMESPACE__ . '\taxonomy_choices',
		),
		function ( $op, $value ) use ( $answer ) {
			$object = get_queried_object();
			return $answer( $object instanceof \WP_Term && $object->taxonomy === $value, $op );
		}
	);

	register_rule(
		'post',
		array(
			'label' => __( 'Specific post or page', 'bizbase' ),
			'group' => $page,
			'input' => 'posts',
		),
		function ( $op, $value ) use ( $answer ) {
			return $answer( in_array( current_post_id(), parse_ids( $value ), true ), $op );
		}
	);

	register_rule(
		'page_parent',
		array(
			'label' => __( 'Is under the page', 'bizbase' ),
			'group' => $page,
			'input' => 'posts',
		),
		function ( $op, $value ) use ( $answer ) {
			$ancestors = current_post_id() ? get_post_ancestors( current_post_id() ) : array();
			return $answer( array_intersect( $ancestors, parse_ids( $value ) ), $op );
		}
	);

	register_rule(
		'term_archive',
		array(
			'label' => __( 'Specific term archive', 'bizbase' ),
			'group' => $page,
			'input' => 'terms',
		),
		function ( $op, $value ) use ( $answer ) {
			$term = current_term();
			return $answer( $term && in_array( $term->term_id, parse_ids( $value ), true ), $op );
		}
	);

	/* ---------- Content ---------- */

	register_rule(
		'has_term',
		array(
			'label' => __( 'Post has the term', 'bizbase' ),
			'group' => $content,
			'input' => 'terms',
		),
		function ( $op, $value ) use ( $answer ) {
			$match = false;

			foreach ( parse_ids( $value ) as $term_id ) {
				$term  = get_term( $term_id );
				$match = $match || ( $term instanceof \WP_Term && current_post_id() && has_term( $term_id, $term->taxonomy, current_post_id() ) );
			}

			return $answer( $match, $op );
		}
	);

	register_rule(
		'featured_image',
		array(
			'label' => __( 'Post has a featured image', 'bizbase' ),
			'group' => $content,
			'input' => 'none',
		),
		function ( $op ) use ( $answer ) {
			return $answer( current_post_id() && has_post_thumbnail( current_post_id() ), $op );
		}
	);

	register_rule(
		'post_meta',
		array(
			'label' => __( 'Post meta or ACF field', 'bizbase' ),
			'group' => $content,
			'key'   => __( 'Field name', 'bizbase' ),
			'ops'   => $text_ops,
		),
		function ( $op, $value, $key ) {
			return compare( meta_value( 'post', current_post_id(), $key ), $op, $value );
		}
	);

	register_rule(
		'term_meta',
		array(
			'label' => __( 'Term meta or ACF field', 'bizbase' ),
			'group' => $content,
			'key'   => __( 'Field name', 'bizbase' ),
			'ops'   => $text_ops,
		),
		function ( $op, $value, $key ) {
			$term = current_term();
			return compare( $term ? meta_value( 'term', $term->term_id, $key ) : null, $op, $value );
		}
	);

	register_rule(
		'acf_option',
		array(
			'label' => __( 'ACF options page field', 'bizbase' ),
			'group' => $content,
			'key'   => __( 'Field name', 'bizbase' ),
			'ops'   => $text_ops,
		),
		function ( $op, $value, $key ) {
			return compare( acf_value( $key, 'option' ), $op, $value );
		}
	);

	register_rule(
		'option',
		array(
			'label' => __( 'Site option', 'bizbase' ),
			'group' => $content,
			'key'   => __( 'Option name', 'bizbase' ),
			'ops'   => $text_ops,
		),
		function ( $op, $value, $key ) {
			return compare( option_value( $key ), $op, $value );
		}
	);

	register_rule(
		'loop_item',
		array(
			'label' => __( 'Repeater row sub-field', 'bizbase' ),
			'group' => $content,
			'key'   => __( 'Sub-field name', 'bizbase' ),
			'ops'   => $text_ops,
		),
		function ( $op, $value, $key ) {
			$loop = Loop::current( 'row' );
			return compare( $loop ? array_path( $loop['item'], $key ? $key : 'value' ) : null, $op, $value );
		}
	);

	register_rule(
		'loop_index',
		array(
			'label' => __( 'Position in the loop', 'bizbase' ),
			'group' => $content,
			'ops'   => array( 'is', 'is_not', 'more', 'less' ),
		),
		function ( $op, $value ) {
			$loop = Loop::current();
			return compare( $loop ? $loop['index'] : 0, $op, $value );
		}
	);

	/* ---------- Visitor ---------- */

	register_rule(
		'logged_in',
		array(
			'label' => __( 'Logged in', 'bizbase' ),
			'group' => $user,
			'input' => 'none',
		),
		function ( $op ) use ( $answer ) {
			return $answer( is_user_logged_in(), $op );
		}
	);

	register_rule(
		'user_role',
		array(
			'label'   => __( 'Role', 'bizbase' ),
			'group'   => $user,
			'input'   => 'select',
			'choices' => __NAMESPACE__ . '\role_choices',
		),
		function ( $op, $value ) use ( $answer ) {
			return $answer( in_array( $value, wp_get_current_user()->roles, true ), $op );
		}
	);

	register_rule(
		'user_meta',
		array(
			'label' => __( 'User meta or ACF field', 'bizbase' ),
			'group' => $user,
			'key'   => __( 'Field name', 'bizbase' ),
			'ops'   => $text_ops,
		),
		function ( $op, $value, $key ) {
			return compare( user_value( get_current_user_id(), $key ), $op, $value );
		}
	);

	register_rule(
		'device',
		array(
			'label'   => __( 'Device', 'bizbase' ),
			'group'   => $user,
			'input'   => 'select',
			'choices' => array(
				'mobile'  => __( 'Phone or tablet', 'bizbase' ),
				'desktop' => __( 'Computer', 'bizbase' ),
			),
		),
		function ( $op, $value ) use ( $answer ) {
			return $answer( ( 'mobile' === $value ) === wp_is_mobile(), $op );
		}
	);

	/* ---------- Date and time (site time zone) ---------- */

	register_rule(
		'date',
		array(
			'label' => __( 'Date', 'bizbase' ),
			'group' => $time,
			'input' => 'date',
			'ops'   => array( 'after', 'before' ),
		),
		function ( $op, $value ) {
			$date = date_create( (string) $value, wp_timezone() );

			if ( ! $value || ! $date ) {
				return false;
			}

			return 'after' === $op ? time() >= $date->getTimestamp() : time() < $date->getTimestamp();
		}
	);

	register_rule(
		'time',
		array(
			'label' => __( 'Time of day', 'bizbase' ),
			'group' => $time,
			'input' => 'time',
			'ops'   => array( 'after', 'before' ),
		),
		function ( $op, $value ) {
			if ( ! preg_match( '/^\d\d:\d\d$/', (string) $value ) ) {
				return false;
			}

			return 'after' === $op ? wp_date( 'H:i' ) >= $value : wp_date( 'H:i' ) < $value;
		}
	);

	register_rule(
		'weekday',
		array(
			'label'   => __( 'Day of the week', 'bizbase' ),
			'group'   => $time,
			'input'   => 'select',
			'choices' => array(
				'1' => __( 'Monday', 'bizbase' ),
				'2' => __( 'Tuesday', 'bizbase' ),
				'3' => __( 'Wednesday', 'bizbase' ),
				'4' => __( 'Thursday', 'bizbase' ),
				'5' => __( 'Friday', 'bizbase' ),
				'6' => __( 'Saturday', 'bizbase' ),
				'7' => __( 'Sunday', 'bizbase' ),
			),
		),
		function ( $op, $value ) use ( $answer ) {
			return $answer( wp_date( 'N' ) === (string) $value, $op );
		}
	);

	/* ---------- Request ---------- */

	register_rule(
		'query_arg',
		array(
			'label' => __( 'Address parameter', 'bizbase' ),
			'group' => $request,
			'key'   => __( 'Name, such as utm_source', 'bizbase' ),
			'ops'   => $text_ops,
		),
		function ( $op, $value, $key ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput -- Only compared, never printed or saved.
			$actual = isset( $_GET[ $key ] ) && is_scalar( $_GET[ $key ] ) ? wp_unslash( $_GET[ $key ] ) : null;
			return compare( $actual, $op, $value );
		}
	);

	register_rule(
		'cookie',
		array(
			'label' => __( 'Cookie', 'bizbase' ),
			'group' => $request,
			'key'   => __( 'Cookie name', 'bizbase' ),
			'ops'   => $text_ops,
		),
		function ( $op, $value, $key ) {
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- Only compared, never printed or saved.
			$actual = isset( $_COOKIE[ $key ] ) && is_scalar( $_COOKIE[ $key ] ) ? wp_unslash( $_COOKIE[ $key ] ) : null;
			return compare( $actual, $op, $value );
		}
	);

	register_rule(
		'referrer',
		array(
			'label' => __( 'Came from (address)', 'bizbase' ),
			'group' => $request,
			'ops'   => array( 'contains', 'not_contains', 'exists', 'not_exists' ),
		),
		function ( $op, $value ) {
			return compare( (string) wp_get_raw_referer(), $op, $value );
		}
	);
}

/**
 * Public post types as name => label.
 */
function post_type_choices(): array {
	$types = get_post_types( array( 'public' => true ), 'objects' );
	unset( $types['attachment'] );

	return wp_list_pluck( wp_list_pluck( $types, 'labels' ), 'singular_name' );
}

/**
 * Public taxonomies as name => label.
 */
function taxonomy_choices(): array {
	return wp_list_pluck( get_taxonomies( array( 'public' => true ), 'objects' ), 'label' );
}

/**
 * Roles as name => label.
 */
function role_choices(): array {
	return array_map( 'translate_user_role', wp_roles()->get_names() );
}
