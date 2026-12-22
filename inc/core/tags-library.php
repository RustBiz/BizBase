<?php
/**
 * The built-in dynamic tags.
 *
 * To add one from a plugin or another file:
 *
 *     add_action( 'init', function () {
 *         BizBase\register_tag( 'store_phone', array( 'label' => 'Store phone', 'group' => 'site' ), function ( $options ) {
 *             return get_option( 'store_phone' );
 *         } );
 *     } );
 *
 * @package BizBase
 */

namespace BizBase;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/*
-------------------------------------------------------------------------
 * Data access. Every read of an option or meta value goes through here, so
 * people who can only write posts cannot use a tag to read private data.
 */

/**
 * Options that tags and rules may read.
 *
 * Admins can add names on BizBase > Control panel.
 *
 * @return string[]
 */
function allowed_options(): array {
	$defaults = array( 'blogname', 'blogdescription', 'siteurl', 'home', 'date_format', 'time_format', 'timezone_string', 'posts_per_page', 'show_on_front' );

	return apply_filters( 'bizbase_allowed_options', array_merge( $defaults, admin_name_list( 'allowed_options' ) ) );
}

/**
 * User fields that tags and rules may read, besides ACF fields.
 *
 * @return string[]
 */
function allowed_user_fields(): array {
	$defaults = array( 'display_name', 'first_name', 'last_name', 'nickname', 'description', 'user_url', 'user_nicename' );
	$blocked  = array( 'user_pass', 'user_activation_key', 'session_tokens', 'user_email', 'user_login' );

	return array_diff( apply_filters( 'bizbase_allowed_user_fields', array_merge( $defaults, admin_name_list( 'allowed_user_fields' ) ) ), $blocked );
}

/**
 * A list of names typed by an admin on BizBase > Control panel.
 *
 * @param string $key Key inside the bizbase_admin option.
 * @return string[]
 */
function admin_name_list( string $key ): array {
	$admin = get_option( 'bizbase_admin', array() );

	return isset( $admin[ $key ] ) ? array_filter( array_map( 'trim', preg_split( '/[\s,]+/', (string) $admin[ $key ] ) ) ) : array();
}

/**
 * Read an allowed option. Dot paths work: "my_option.phone".
 *
 * @param string $key Option name.
 */
function option_value( string $key ): mixed {
	$parts = explode( '.', (string) $key, 2 );

	if ( ! in_array( $parts[0], allowed_options(), true ) ) {
		return null;
	}

	$value = get_option( $parts[0] );

	return isset( $parts[1] ) ? array_path( $value, $parts[1] ) : $value;
}

/**
 * Read post or term meta. Tries ACF first. Private keys (starting with "_") are refused.
 *
 * @param string $type      post or term.
 * @param int    $object_id Object ID.
 * @param string $key       Meta key. Dot paths work: "photo.url".
 */
function meta_value( string $type, int $object_id, string $key ): mixed {
	$parts = explode( '.', (string) $key, 2 );
	$name  = $parts[0];

	$source = 'term' === $type ? "term_{$object_id}" : $object_id;

	if ( ! $object_id || ! is_meta_allowed( $name, $type, $source ) ) {
		return null;
	}

	if ( 'post' === $type && ! can_read_post( $object_id ) ) {
		return null;
	}

	$value = acf_value( $name, $source );

	if ( null === $value ) {
		$value = get_metadata( $type, $object_id, $name, true );
	}

	return isset( $parts[1] ) ? array_path( $value, $parts[1] ) : $value;
}

/**
 * Read an allowed user field.
 *
 * @param int    $user_id User ID.
 * @param string $key     Field name.
 */
function user_value( int $user_id, string $key ): mixed {
	$parts = explode( '.', (string) $key, 2 );

	if ( ! $user_id || ! $parts[0] ) {
		return null;
	}

	if ( in_array( $parts[0], allowed_user_fields(), true ) ) {
		return get_the_author_meta( $parts[0], $user_id );
	}

	$value = acf_value( $parts[0], "user_{$user_id}" );

	return isset( $parts[1] ) ? array_path( $value, $parts[1] ) : $value;
}

/**
 * Which user a tag refers to.
 *
 * @param string $from author (of the current post or author page) or current (logged in).
 * @return int
 */
function source_user_id( string $from = 'author' ): int {
	if ( 'current' === $from || 'user' === $from ) {
		return get_current_user_id();
	}

	if ( current_post_id() ) {
		return (int) get_post_field( 'post_author', current_post_id() );
	}

	return is_author() ? (int) get_queried_object_id() : 0;
}

/**
 * The post a tag refers to: its "id" option, or the current post.
 *
 * @param array $options Tag options.
 * @return \WP_Post|null
 */
function tag_post( array $options ): ?\WP_Post {
	$post_id = ! empty( $options['id'] ) ? absint( $options['id'] ) : current_post_id();

	if ( ! $post_id ) {
		return null;
	}

	// The current post is already being shown. Any other post needs a permission check.
	if ( current_post_id() !== $post_id && ! can_read_post( $post_id ) ) {
		return null;
	}

	return get_post( $post_id );
}

/**
 * The term a tag refers to: its "id" option, or the current term.
 *
 * @param array $options Tag options.
 * @return \WP_Term|null
 */
function tag_term( array $options ): ?\WP_Term {
	$term = ! empty( $options['id'] ) ? get_term( absint( $options['id'] ) ) : current_term();

	return $term instanceof \WP_Term && is_taxonomy_viewable( $term->taxonomy ) ? $term : null;
}

/**
 * The text option $name, or a default.
 *
 * @param array  $options Tag options.
 * @param string $name    Option name.
 * @param string $fallback Returned when the option is missing.
 */
function tag_option( array $options, string $name, string $fallback = '' ): string {
	return isset( $options[ $name ] ) && is_string( $options[ $name ] ) && '' !== $options[ $name ] ? $options[ $name ] : $fallback;
}

/*
-------------------------------------------------------------------------
 * Definitions.
 */

add_action( 'init', __NAMESPACE__ . '\register_built_in_tags', 5 );
/**
 * Register the built-in tags.
 */
function register_built_in_tags(): void {
	$id      = array( 'id' => __( 'Post ID (empty for the current post)', 'bizbase' ) );
	$term_id = array( 'id' => __( 'Term ID (empty for the current term)', 'bizbase' ) );
	$format  = array( 'format' => __( 'Date format, such as F j, Y', 'bizbase' ) );
	$key     = array( 'key' => __( 'Field name', 'bizbase' ) );

	/* ---------- Site ---------- */

	$site = array(
		'site_title'    => array(
			__( 'Site title', 'bizbase' ),
			function () {
					return get_bloginfo( 'name' );
			},
		),
		'site_tagline'  => array(
			__( 'Site tagline', 'bizbase' ),
			function () {
					return get_bloginfo( 'description' );
			},
		),
		'site_url'      => array(
			__( 'Site address', 'bizbase' ),
			function () {
					return home_url( '/' );
			},
		),
		'site_logo_url' => array(
			__( 'Site logo address', 'bizbase' ),
			function () {
					return (string) wp_get_attachment_image_url( (int) get_theme_mod( 'custom_logo' ), 'full' );
			},
		),
		'site_phone'    => array(
			__( 'Site phone number', 'bizbase' ),
			function () {
					return setting( 'phone' );
			},
		),
		'current_year'  => array(
			__( 'Current year', 'bizbase' ),
			function () {
					return wp_date( 'Y' );
			},
		),
		'search_query'  => array(
			__( 'Search words', 'bizbase' ),
			function () {
					return esc_html( get_search_query( false ) );
			},
		),
		'login_url'     => array(
			__( 'Log in address', 'bizbase' ),
			function () {
					return wp_login_url();
			},
		),
		'logout_url'    => array(
			__( 'Log out address', 'bizbase' ),
			function () {
					return wp_logout_url( home_url( '/' ) );
			},
		),
	);

	foreach ( $site as $name => $tag ) {
		register_tag(
			$name,
			array(
				'label' => $tag[0],
				'group' => 'site',
			),
			$tag[1]
		);
	}

	register_tag(
		'current_date',
		array(
			'label'   => __( 'Current date', 'bizbase' ),
			'group'   => 'site',
			'options' => $format,
		),
		function ( $o ) {
			return wp_date( tag_option( $o, 'format', get_option( 'date_format' ) ) );
		}
	);

	register_tag(
		'option',
		array(
			'label'   => __( 'Site option', 'bizbase' ),
			'group'   => 'site',
			'options' => array( 'key' => __( 'Option name', 'bizbase' ) ),
		),
		function ( $o ) {
			return option_value( tag_option( $o, 'key' ) );
		}
	);

	/* ---------- Post ---------- */

	$post_tags = array(
		'post_title'         => array(
			__( 'Title', 'bizbase' ),
			$id,
			function ( $post ) {
					return get_the_title( $post );
			},
		),
		'post_permalink'     => array(
			__( 'Link address', 'bizbase' ),
			$id,
			function ( $post ) {
					return get_permalink( $post );
			},
		),
		'post_id'            => array(
			__( 'ID', 'bizbase' ),
			array(),
			function ( $post ) {
					return $post->ID;
			},
		),
		'post_type'          => array(
			__( 'Content type name', 'bizbase' ),
			$id,
			function ( $post ) {
					$type = get_post_type_object( $post->post_type );
					return $type ? $type->labels->singular_name : '';
			},
		),
		'post_excerpt'       => array(
			__( 'Excerpt', 'bizbase' ),
			$id + array( 'trim' => __( 'Number of words', 'bizbase' ) ),
			function ( $post ) {
					return tag_post_excerpt( $post );
			},
		),
		'post_date'          => array(
			__( 'Published date', 'bizbase' ),
			$id + $format,
			function ( $post, $o ) {
					return get_the_date( tag_option( $o, 'format' ), $post );
			},
		),
		'post_modified'      => array(
			__( 'Updated date', 'bizbase' ),
			$id + $format,
			function ( $post, $o ) {
					return get_the_modified_date( tag_option( $o, 'format' ), $post );
			},
		),
		'post_meta'          => array(
			__( 'Post meta or ACF field', 'bizbase' ),
			$key + $id,
			function ( $post, $o ) {
					return meta_value( 'post', $post->ID, tag_option( $o, 'key' ) );
			},
		),
		'post_author'        => array(
			__( 'Author name', 'bizbase' ),
			$id,
			function ( $post ) {
					return get_the_author_meta( 'display_name', $post->post_author );
			},
		),
		'post_author_url'    => array(
			__( 'Author page address', 'bizbase' ),
			$id,
			function ( $post ) {
					return get_author_posts_url( $post->post_author );
			},
		),
		'post_author_avatar' => array(
			__( 'Author photo address', 'bizbase' ),
			$id,
			function ( $post ) {
					return get_avatar_url( $post->post_author, array( 'size' => 192 ) );
			},
		),
		'comments_count'     => array(
			__( 'Number of comments', 'bizbase' ),
			$id,
			function ( $post ) {
					return get_comments_number( $post );
			},
		),
		'reading_time'       => array(
			__( 'Reading time in minutes', 'bizbase' ),
			$id,
			function ( $post ) {
					$words = count( preg_split( '/\s+/u', wp_strip_all_tags( $post->post_content ), -1, PREG_SPLIT_NO_EMPTY ) );
					return max( 1, (int) ceil( $words / 225 ) );
			},
		),
		'featured_image'     => array(
			__( 'Featured image address', 'bizbase' ),
			$id + array( 'size' => __( 'Image size, such as large', 'bizbase' ) ),
			function ( $post, $o ) {
					return (string) get_the_post_thumbnail_url( $post, tag_option( $o, 'size', 'full' ) );
			},
		),
		'featured_image_alt' => array(
			__( 'Featured image alt text', 'bizbase' ),
			$id,
			function ( $post ) {
					return get_post_meta( get_post_thumbnail_id( $post ), '_wp_attachment_image_alt', true );
			},
		),
	);

	foreach ( $post_tags as $name => $tag ) {
		register_tag(
			$name,
			array(
				'label'   => $tag[0],
				'group'   => 'post',
				'options' => $tag[1],
			),
			function ( $o ) use ( $tag ) {
				$post = tag_post( $o );
				return $post ? call_user_func( $tag[2], $post, $o ) : '';
			}
		);
	}

	register_tag(
		'post_content',
		array(
			'label' => __( 'Full content (use in templates)', 'bizbase' ),
			'group' => 'post',
			'html'  => true,
		),
		__NAMESPACE__ . '\tag_post_content'
	);

	register_tag(
		'post_terms',
		array(
			'label'   => __( 'Categories, tags or other terms', 'bizbase' ),
			'group'   => 'post',
			'html'    => true,
			'options' => array(
				'taxonomy'  => __( 'Taxonomy, such as category or post_tag', 'bizbase' ),
				'separator' => __( 'Separator', 'bizbase' ),
				'links'     => array( 'yes', 'no' ),
			) + $id,
		),
		function ( $o ) {
			$post  = tag_post( $o );
			$terms = $post ? get_the_terms( $post, tag_option( $o, 'taxonomy', 'category' ) ) : false;

			if ( ! $terms || is_wp_error( $terms ) ) {
				return '';
			}

			$items = array_map(
				function ( $term ) use ( $o ) {
					return 'no' === tag_option( $o, 'links' ) ? esc_html( $term->name ) : sprintf( '<a href="%s">%s</a>', esc_url( get_term_link( $term ) ), esc_html( $term->name ) );
				},
				$terms
			);

			$separator = isset( $o['separator'] ) ? $o['separator'] . ' ' : ', ';

			return implode( esc_html( $separator ), $items );
		}
	);

	foreach ( array( 'previous', 'next' ) as $direction ) {
		foreach ( array( 'title', 'url' ) as $part ) {
			$labels = array(
				'previous_title' => __( 'Previous post title', 'bizbase' ),
				'previous_url'   => __( 'Previous post address', 'bizbase' ),
				'next_title'     => __( 'Next post title', 'bizbase' ),
				'next_url'       => __( 'Next post address', 'bizbase' ),
			);

			register_tag(
				"{$direction}_post_{$part}",
				array(
					'label' => $labels[ "{$direction}_{$part}" ],
					'group' => 'post',
				),
				function () use ( $direction, $part ) {
					$post = is_singular() ? get_adjacent_post( false, '', 'previous' === $direction ) : null;

					if ( ! $post ) {
						return '';
					}

					return 'url' === $part ? get_permalink( $post ) : get_the_title( $post );
				}
			);
		}
	}

	/* ---------- Archive and term ---------- */

	register_tag(
		'archive_title',
		array(
			'label'   => __( 'Archive title', 'bizbase' ),
			'group'   => 'archive',
			'options' => array( 'prefix' => array( 'no', 'yes' ) ),
		),
		function ( $o ) {
			if ( is_search() ) {
				/* translators: %s: search words */
				return sprintf( __( 'Search results for: %s', 'bizbase' ), esc_html( get_search_query( false ) ) );
			}

			if ( is_home() ) {
				$page = (int) get_option( 'page_for_posts' );
				return $page ? get_the_title( $page ) : get_bloginfo( 'name' );
			}

			if ( ! is_archive() ) {
				return '';
			}

			if ( 'yes' === tag_option( $o, 'prefix' ) ) {
				return get_the_archive_title();
			}

			add_filter( 'get_the_archive_title_prefix', '__return_empty_string', 99 );
			$title = get_the_archive_title();
			remove_filter( 'get_the_archive_title_prefix', '__return_empty_string', 99 );

			return $title;
		}
	);

	register_tag(
		'archive_description',
		array(
			'label' => __( 'Archive description', 'bizbase' ),
			'group' => 'archive',
			'html'  => true,
		),
		function () {
			return is_archive() ? get_the_archive_description() : '';
		}
	);

	$term_tags = array(
		'term_title'       => array(
			__( 'Term name', 'bizbase' ),
			$term_id,
			function ( $term ) {
					return $term->name;
			},
		),
		'term_description' => array(
			__( 'Term description', 'bizbase' ),
			$term_id,
			function ( $term ) {
					return $term->description;
			},
		),
		'term_url'         => array(
			__( 'Term address', 'bizbase' ),
			$term_id,
			function ( $term ) {
					$url = get_term_link( $term );
					return is_string( $url ) ? $url : '';
			},
		),
		'term_count'       => array(
			__( 'Number of posts in the term', 'bizbase' ),
			$term_id,
			function ( $term ) {
					return $term->count;
			},
		),
		'term_meta'        => array(
			__( 'Term meta or ACF field', 'bizbase' ),
			$key + $term_id,
			function ( $term, $o ) {
					return meta_value( 'term', $term->term_id, tag_option( $o, 'key' ) );
			},
		),
	);

	foreach ( $term_tags as $name => $tag ) {
		register_tag(
			$name,
			array(
				'label'   => $tag[0],
				'group'   => 'archive',
				'options' => $tag[1],
			),
			function ( $o ) use ( $tag ) {
				$term = tag_term( $o );
				return $term ? call_user_func( $tag[2], $term, $o ) : '';
			}
		);
	}

	/* ---------- User ---------- */

	register_tag(
		'user_meta',
		array(
			'label'   => __( 'User meta or ACF field', 'bizbase' ),
			'group'   => 'user',
			'options' => $key + array( 'from' => array( 'author', 'current' ) ),
		),
		function ( $o ) {
			return user_value( source_user_id( tag_option( $o, 'from', 'author' ) ), tag_option( $o, 'key', 'display_name' ) );
		}
	);

	register_tag(
		'user_name',
		array(
			'label' => __( 'Name of the logged-in visitor', 'bizbase' ),
			'group' => 'user',
		),
		function () {
			return is_user_logged_in() ? wp_get_current_user()->display_name : '';
		}
	);

	register_tag(
		'user_email',
		array(
			'label' => __( 'Email of the logged-in visitor', 'bizbase' ),
			'group' => 'user',
		),
		function () {
			return is_user_logged_in() ? wp_get_current_user()->user_email : '';
		}
	);

	/* ---------- ACF and loops ---------- */

	register_tag(
		'acf',
		array(
			'label'   => __( 'ACF field', 'bizbase' ),
			'group'   => 'acf',
			'options' => array(
				'key'  => __( 'Field name (use a dot for a part of it, such as photo.url)', 'bizbase' ),
				'from' => array( 'post', 'option', 'term', 'author', 'user' ),
				'id'   => __( 'Post or term ID (optional)', 'bizbase' ),
			),
		),
		function ( $o ) {
			$parts = explode( '.', tag_option( $o, 'key' ), 2 );
			$id    = isset( $o['id'] ) ? absint( $o['id'] ) : 0;
			$value = acf_value( $parts[0], acf_object( tag_option( $o, 'from', 'post' ), $id ) );

			return isset( $parts[1] ) ? array_path( $value, $parts[1] ) : $value;
		}
	);

	register_tag(
		'loop_item',
		array(
			'label'   => __( 'Sub-field of the current repeater row', 'bizbase' ),
			'group'   => 'acf',
			'options' => array( 'key' => __( 'Sub-field name (use a dot for a part of it, such as photo.url)', 'bizbase' ) ),
		),
		function ( $o ) {
			$loop = Loop::current( 'row' );
			return $loop ? array_path( $loop['item'], tag_option( $o, 'key', 'value' ) ) : '';
		}
	);

	register_tag(
		'loop_index',
		array(
			'label' => __( 'Position in the loop', 'bizbase' ),
			'group' => 'acf',
		),
		function () {
			$loop = Loop::current();
			return $loop ? $loop['index'] : '';
		}
	);

	register_tag(
		'loop_count',
		array(
			'label' => __( 'Number of items in the loop', 'bizbase' ),
			'group' => 'acf',
		),
		function () {
			$loop = Loop::current();
			return $loop ? $loop['count'] : '';
		}
	);
}

/**
 * The full content of the current post, for content templates.
 *
 * A post cannot include its own content, so the same post is never rendered
 * inside itself.
 *
 * @return string
 */
function tag_post_content(): string {
	static $rendering = array();

	$post_id = current_post_id();

	// Two levels are enough for a template that lists posts. Posts that list each
	// other could otherwise multiply without end.
	if ( ! $post_id || isset( $rendering[ $post_id ] ) || count( $rendering ) >= 2 ) {
		return '';
	}

	// {{post_content}} written inside the content itself.
	if ( doing_filter( 'the_content' ) && ! Loop::current( 'post' ) ) {
		return '';
	}

	$rendering[ $post_id ] = true;

	$content = apply_filters( 'the_content', get_the_content( null, false, $post_id ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals -- Core filter.
	$content = str_replace( ']]>', ']]&gt;', $content );

	unset( $rendering[ $post_id ] );

	return $content;
}

/**
 * The excerpt of a post. WordPress builds a missing excerpt from the content, so
 * a post that shows its own excerpt would otherwise render itself forever.
 *
 * @param \WP_Post $post Post.
 */
function tag_post_excerpt( \WP_Post $post ): string {
	static $rendering = array();

	if ( isset( $rendering[ $post->ID ] ) || post_password_required( $post ) ) {
		return '';
	}

	$rendering[ $post->ID ] = true;

	try {
		return get_the_excerpt( $post );
	} finally {
		unset( $rendering[ $post->ID ] );
	}
}
