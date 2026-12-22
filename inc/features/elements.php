<?php
/**
 * Elements: headers, footers, templates, hooks, page layouts and popups that are
 * built with blocks and shown by rules.
 *
 * An element is a private post type (BizBase > Elements). Its settings are in
 * one meta row, ELEMENT_META. When several headers, footers or templates match a
 * page, the one with the highest priority number wins.
 *
 * To add an element type, add it to element_types() and handle it in
 * place_elements().
 *
 * @package BizBase
 */

namespace BizBase;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const ELEMENT_TYPE = 'bizbase_element';
const ELEMENT_META = '_bizbase_element';

/**
 * Element types and what they do.
 *
 * @return array
 */
function element_types(): array {
	return array(
		'header'  => array(
			'label' => __( 'Header', 'bizbase' ),
			'help'  => __( 'Replaces the site header and primary menu.', 'bizbase' ),
		),
		'footer'  => array(
			'label' => __( 'Footer', 'bizbase' ),
			'help'  => __( 'Replaces the footer widgets and footer bar.', 'bizbase' ),
		),
		'single'  => array(
			'label' => __( 'Content template', 'bizbase' ),
			'help'  => __( 'Replaces the layout of single posts, pages or the 404 page. Put {{post_content}} or the Content block where the content belongs.', 'bizbase' ),
		),
		'archive' => array(
			'label' => __( 'Archive template', 'bizbase' ),
			'help'  => __( 'Replaces the whole list on the blog, archives and search. Use a Query block set to "Current page".', 'bizbase' ),
		),
		'card'    => array(
			'label' => __( 'Post card', 'bizbase' ),
			'help'  => __( 'Replaces how each post looks in the blog and archives. Keeps the column and scroll settings from the Blog tab.', 'bizbase' ),
		),
		'hook'    => array(
			'label' => __( 'Block area', 'bizbase' ),
			'help'  => __( 'Adds blocks at any theme hook, such as after the header.', 'bizbase' ),
		),
		'popup'   => array(
			'label' => __( 'Popup', 'bizbase' ),
			'help'  => __( 'A window that opens on click, after a delay, on scroll or on exit.', 'bizbase' ),
		),
		'layout'  => array(
			'label' => __( 'Page layout', 'bizbase' ),
			'help'  => __( 'Hides the header, title, footer and more wherever the rules match. Its blocks are not shown.', 'bizbase' ),
		),
	);
}

/**
 * Hooks offered for the "Block area" type.
 *
 * @return array Hook => label.
 */
function element_hooks(): array {
	return apply_filters(
		'bizbase_element_hooks',
		array(
			'wp_body_open'                          => __( 'Start of the page', 'bizbase' ),
			'generate_before_header'                => __( 'Before the header', 'bizbase' ),
			'generate_after_header'                 => __( 'After the header', 'bizbase' ),
			'generate_inside_container'             => __( 'Start of the content area', 'bizbase' ),
			'generate_before_main_content'          => __( 'Before the main content', 'bizbase' ),
			'generate_before_content'               => __( 'Before each post', 'bizbase' ),
			'generate_after_entry_header'           => __( 'After the post title', 'bizbase' ),
			'generate_after_entry_content'          => __( 'After the post content', 'bizbase' ),
			'generate_after_content'                => __( 'After each post', 'bizbase' ),
			'generate_after_main_content'           => __( 'After the main content', 'bizbase' ),
			'generate_before_right_sidebar_content' => __( 'Top of the right sidebar', 'bizbase' ),
			'generate_after_right_sidebar_content'  => __( 'Bottom of the right sidebar', 'bizbase' ),
			'generate_before_footer'                => __( 'Before the footer', 'bizbase' ),
			'generate_before_footer_content'        => __( 'Start of the footer', 'bizbase' ),
			'generate_after_footer_content'         => __( 'End of the footer', 'bizbase' ),
			'generate_after_footer'                 => __( 'After the footer', 'bizbase' ),
		)
	);
}

/**
 * Default element settings. Also the list of allowed settings.
 *
 * @return array
 */
function element_defaults(): array {
	return array(
		'type'          => 'header',
		'priority'      => 10,
		'rules'         => array(
			'mode'   => 'show',
			'groups' => array(),
		),
		// Block area.
		'hook'          => 'generate_after_header',
		// Page layout.
		'hide'          => array(),
		// Content and archive templates.
		'noSidebar'     => true,
		'fullWidth'     => false,
		// Popup.
		'trigger'       => 'click',
		'delay'         => 5,
		'scroll'        => 50,
		'frequency'     => 'session',
		'popupPosition' => 'center',
		'popupWidth'    => 560,
		'popupLabel'    => '',
		'closeOutside'  => true,
	);
}

/**
 * Settings of one element, merged with the defaults.
 *
 * @param int $post_id Element ID.
 * @return array
 */
function element_settings( int $post_id ): array {
	return wp_parse_args( (array) get_post_meta( $post_id, ELEMENT_META, true ), element_defaults() );
}

/**
 * Clean element settings before saving.
 *
 * @param mixed $value Raw settings.
 * @return array
 */
function sanitize_element( mixed $value ): array {
	$value = wp_parse_args( is_array( $value ) ? $value : array(), element_defaults() );
	$hook  = is_string( $value['hook'] ) ? preg_replace( '/[^A-Za-z0-9_\-\/.]/', '', $value['hook'] ) : '';

	return array(
		'type'          => one_of( $value['type'], array_keys( element_types() ) ),
		'priority'      => (int) $value['priority'],
		'rules'         => sanitize_rules( $value['rules'] ),
		'hook'          => $hook,
		'hide'          => array_values( array_intersect( array_keys( hideable_parts() ), (array) $value['hide'] ) ),
		'noSidebar'     => (bool) $value['noSidebar'],
		'fullWidth'     => (bool) $value['fullWidth'],
		'trigger'       => one_of( $value['trigger'], array( 'click', 'load', 'scroll', 'exit' ) ),
		'delay'         => max( 0, (float) $value['delay'] ),
		'scroll'        => min( 100, max( 1, (int) $value['scroll'] ) ),
		'frequency'     => one_of( $value['frequency'], array( 'always', 'session', 'day', 'week', 'month', 'once' ), 'session' ),
		'popupPosition' => one_of( $value['popupPosition'], array( 'center', 'top', 'bottom', 'bottom-left', 'bottom-right', 'left', 'right' ) ),
		'popupWidth'    => min( 2000, max( 200, (int) $value['popupWidth'] ) ),
		'popupLabel'    => sanitize_text_field( $value['popupLabel'] ),
		'closeOutside'  => (bool) $value['closeOutside'],
	);
}

add_action( 'init', __NAMESPACE__ . '\register_element_type' );
/**
 * Register the post type and its settings. Only people who can edit theme
 * options (administrators) can manage elements.
 */
function register_element_type(): void {
	$capability = 'edit_theme_options';

	register_post_type(
		ELEMENT_TYPE,
		array(
			'labels'                => array(
				'name'               => __( 'Elements', 'bizbase' ),
				'singular_name'      => __( 'Element', 'bizbase' ),
				'add_new'            => __( 'Add element', 'bizbase' ),
				'add_new_item'       => __( 'Add element', 'bizbase' ),
				'edit_item'          => __( 'Edit element', 'bizbase' ),
				'new_item'           => __( 'New element', 'bizbase' ),
				'search_items'       => __( 'Search elements', 'bizbase' ),
				'not_found'          => __( 'No elements yet. Add one to build a header, footer, template or popup with blocks.', 'bizbase' ),
				'not_found_in_trash' => __( 'No elements in the trash.', 'bizbase' ),
				'all_items'          => __( 'Elements', 'bizbase' ),
			),
			'public'                => false,
			'show_ui'               => true,
			'show_in_menu'          => 'bizbase',
			'show_in_rest'          => true,
			'rest_base'             => 'bizbase-elements',
			'rest_controller_class' => Elements_Controller::class,
			'supports'              => array( 'title', 'editor', 'custom-fields', 'revisions' ),
			'map_meta_cap'          => false,
			'capabilities'          => array(
				'edit_post'              => $capability,
				'read_post'              => $capability,
				'delete_post'            => $capability,
				'edit_posts'             => $capability,
				'edit_others_posts'      => $capability,
				'publish_posts'          => $capability,
				'read_private_posts'     => $capability,
				'read'                   => 'read',
				'create_posts'           => $capability,
				'delete_posts'           => $capability,
				'delete_others_posts'    => $capability,
				'delete_published_posts' => $capability,
				'delete_private_posts'   => $capability,
				'edit_published_posts'   => $capability,
				'edit_private_posts'     => $capability,
			),
		)
	);

	register_post_meta(
		ELEMENT_TYPE,
		ELEMENT_META,
		array(
			'type'              => 'object',
			'single'            => true,
			'sanitize_callback' => __NAMESPACE__ . '\sanitize_element',
			'auth_callback'     => function () use ( $capability ) {
				return current_user_can( $capability );
			},
			'show_in_rest'      => array(
				'schema' => array(
					'type'                 => 'object',
					'additionalProperties' => true,
				),
			),
		)
	);
}

add_action( 'save_post_' . ELEMENT_TYPE, __NAMESPACE__ . '\flush_elements' );
add_action( 'deleted_post', __NAMESPACE__ . '\flush_elements' );
add_action( 'trashed_post', __NAMESPACE__ . '\flush_elements' );
add_action( 'untrashed_post', __NAMESPACE__ . '\flush_elements' );
/**
 * Forget the saved list of elements.
 */
function flush_elements(): void {
	wp_cache_delete( 'elements', 'bizbase' );
}

/**
 * All published elements, highest priority first.
 *
 * @return \WP_Post[]
 */
function all_elements(): array {
	$ids = wp_cache_get( 'elements', 'bizbase' );

	if ( ! is_array( $ids ) ) {
		$ids = get_posts(
			array(
				'post_type'        => ELEMENT_TYPE,
				'post_status'      => 'publish',
				'posts_per_page'   => 500,
				'fields'           => 'ids',
				'orderby'          => 'date',
				'order'            => 'DESC',
				'suppress_filters' => false,
			)
		);
		wp_cache_set( 'elements', $ids, 'bizbase' );
	}

	_prime_post_caches( $ids, false, true );

	$posts = array_filter( array_map( 'get_post', $ids ) );

	usort(
		$posts,
		function ( $a, $b ) {
			return element_settings( $b->ID )['priority'] <=> element_settings( $a->ID )['priority'];
		}
	);

	return $posts;
}

/**
 * Elements whose rules match the current page, grouped by type.
 *
 * @param string $type Optional type.
 * @return array Type => WP_Post[]; or WP_Post[] when a type is given.
 */
function active_elements( string $type = '' ): array {
	static $active = null;

	if ( null === $active ) {
		// No results before the main query has run. Do not cache that.
		if ( ! did_action( 'wp' ) ) {
			return array();
		}

		$active = array();

		foreach ( all_elements() as $post ) {
			$settings = element_settings( $post->ID );

			if ( rules_pass( $settings['rules'] ) ) {
				$active[ $settings['type'] ][] = $post;
			}
		}
	}

	if ( ! $type ) {
		return $active;
	}

	return $active[ $type ] ?? array();
}

/**
 * The template for the current page: a content, archive or card element.
 *
 * @return \WP_Post|null
 */
function active_template(): ?\WP_Post {
	$type = is_singular() || is_404() ? 'single' : 'archive';

	foreach ( active_elements( $type ) as $post ) {
		// A template without rules covers all content, but not the 404 page.
		if ( is_404() && empty( element_settings( $post->ID )['rules']['groups'] ) ) {
			continue;
		}

		return $post;
	}

	return null;
}

/**
 * Render an element's blocks.
 *
 * @param \WP_Post $post Element.
 * @return string
 */
function render_element( \WP_Post $post ): string {
	static $rendering = array();

	if ( isset( $rendering[ $post->ID ] ) ) {
		return '';
	}

	$rendering[ $post->ID ] = true;

	$html = $post->post_content;

	if ( isset( $GLOBALS['wp_embed'] ) ) {
		$html = $GLOBALS['wp_embed']->autoembed( $html );
	}

	$html = do_shortcode( do_blocks( $html ) );
	$html = wp_filter_content_tags( $html, 'bizbase_element' );

	unset( $rendering[ $post->ID ] );

	/**
	 * Filter the HTML of an element.
	 *
	 * @param string   $html HTML.
	 * @param \WP_Post $post Element.
	 */
	return apply_filters( 'bizbase_element_html', $html, $post );
}

add_action( 'wp', __NAMESPACE__ . '\place_elements', 20 );
/**
 * Put the matching elements into the page.
 */
function place_elements(): void {
	if ( is_admin() || is_feed() ) {
		return;
	}

	$print = function ( $post ) {
		return function () use ( $post ) {
			echo render_element( $post ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Rendered blocks.
		};
	};

	/* ---------- Header ---------- */
	$header = active_elements( 'header' );

	if ( $header ) {
		remove_action( 'generate_header', 'generate_construct_header' );
		remove_primary_navigation();
		add_action( 'generate_header', $print( $header[0] ) );
	}

	/* ---------- Footer ---------- */
	$footer = active_elements( 'footer' );

	if ( $footer ) {
		remove_action( 'generate_footer', 'generate_construct_footer_widgets', 5 );
		remove_action( 'generate_footer', 'generate_construct_footer' );
		add_action( 'generate_footer', $print( $footer[0] ) );
	}

	/* ---------- Block areas ---------- */
	foreach ( active_elements( 'hook' ) as $post ) {
		$settings = element_settings( $post->ID );

		if ( $settings['hook'] ) {
			add_action( $settings['hook'], $print( $post ), $settings['priority'] );
		}
	}

	/* ---------- Page layouts ---------- */
	add_filter(
		'bizbase_hidden_parts',
		function ( $hidden ) {
			foreach ( active_elements( 'layout' ) as $post ) {
				$hidden = array_merge( $hidden, element_settings( $post->ID )['hide'] );
			}
			return $hidden;
		}
	);

	/* ---------- Templates ---------- */
	$template = active_template();
	$card     = active_elements( 'card' );

	if ( $template ) {
		$settings = element_settings( $template->ID );

		if ( $settings['noSidebar'] ) {
			add_filter(
				'generate_sidebar_layout',
				function () {
					return 'no-sidebar';
				},
				50
			);
		}

		if ( $settings['fullWidth'] ) {
			add_filter(
				'body_class',
				function ( $classes ) {
					$classes[] = 'full-width-content';
					return $classes;
				}
			);
		}
	}

	if ( $template && ! is_singular() && ! is_404() ) {
		// The archive template takes the place of the whole loop.
		add_filter( 'generate_has_default_loop', '__return_false' );
		add_action( 'generate_before_main_content', $print( $template ), 20 );
	} elseif ( $template || $card ) {
		replace_template_parts( $template, $card ? $card[0] : null );
	}
}

/**
 * Swap the parent theme's content files for an element.
 *
 * @param \WP_Post|null $single Content template.
 * @param \WP_Post|null $card   Post card.
 */
function replace_template_parts( ?\WP_Post $single, ?\WP_Post $card ): void {
	$pick = function ( $part ) use ( $single, $card ) {
		if ( in_array( $part, array( 'index', 'archive', 'search' ), true ) ) {
			return $card;
		}
		return 'none' === $part ? null : $single;
	};

	add_filter(
		'generate_do_template_part',
		function ( $show, $part ) use ( $pick ) {
			return $pick( $part ) ? false : $show;
		},
		10,
		2
	);

	add_action(
		'generate_before_do_template_part',
		function ( $part ) use ( $pick ) {
			$element = $pick( $part );

			if ( ! $element ) {
				return;
			}

			if ( '404' === $part ) {
				echo '<div class="bb-template">' . render_element( $element ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Rendered blocks.
				return;
			}

			printf(
				'<article id="post-%1$d" class="%2$s">%3$s</article>',
				(int) get_the_ID(),
				esc_attr( implode( ' ', get_post_class( 'bb-template' ) ) ),
				render_element( $element ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Rendered blocks.
			);
		}
	);
}

add_filter( 'bizbase_css_sources', __NAMESPACE__ . '\element_css_sources' );
/**
 * Print the CSS of active elements in <head>.
 *
 * @param string[] $sources Block markup.
 */
function element_css_sources( array $sources ): array {
	$active   = active_elements();
	$template = active_template();

	foreach ( array( 'header', 'footer', 'card' ) as $type ) {
		if ( ! empty( $active[ $type ] ) ) {
			$sources[] = $active[ $type ][0]->post_content;
		}
	}

	foreach ( array( 'hook', 'popup' ) as $type ) {
		foreach ( $active[ $type ] ?? array() as $post ) {
			$sources[] = $post->post_content;
		}
	}

	if ( $template ) {
		$sources[] = $template->post_content;
	}

	return $sources;
}

/*
-------------------------------------------------------------------------
 * Element list columns.
 */

add_filter(
	'manage_' . ELEMENT_TYPE . '_posts_columns',
	function ( $columns ) {
		$date = $columns['date'] ?? '';
		unset( $columns['date'] );

		return $columns + array(
			'bizbase_type'  => __( 'Type', 'bizbase' ),
			'bizbase_rules' => __( 'Where', 'bizbase' ),
			'date'          => $date,
		);
	}
);

add_action(
	'manage_' . ELEMENT_TYPE . '_posts_custom_column',
	function ( $column, $post_id ) {
		$settings = element_settings( $post_id );

		if ( 'bizbase_type' === $column ) {
			$types = element_types();
			echo esc_html( isset( $types[ $settings['type'] ] ) ? $types[ $settings['type'] ]['label'] : '' );

			if ( 'popup' === $settings['type'] ) {
				/* translators: %s: link address such as #popup-12 */
				echo '<br>' . esc_html( sprintf( __( 'Open with a link to %s', 'bizbase' ), "#popup-{$post_id}" ) );
			}
		}

		if ( 'bizbase_rules' === $column ) {
			echo esc_html( rules_summary( $settings['rules'] ) );
		}
	},
	10,
	2
);

/**
 * A short description of a rule set for admin screens.
 *
 * @param array $rules Rule set.
 */
function rules_summary( array $rules ): string {
	if ( empty( $rules['groups'] ) ) {
		return __( 'Entire site', 'bizbase' );
	}

	$operators = rule_operators();
	$groups    = array();

	foreach ( $rules['groups'] as $group ) {
		$parts = array();

		foreach ( $group as $rule ) {
			$definition = isset( Rules::$all[ $rule['type'] ] ) ? Rules::$all[ $rule['type'] ] : array(
				'label'   => $rule['type'],
				'choices' => array(),
			);
			$choices    = is_callable( $definition['choices'] ) ? call_user_func( $definition['choices'] ) : $definition['choices'];
			$value      = is_array( $rule['value'] ) ? implode( ', ', $rule['value'] ) : $rule['value'];
			$value      = $choices[ $value ] ?? $value;
			$operator   = isset( $operators[ $rule['op'] ] ) ? $operators[ $rule['op'] ] : '';
			$parts[]    = trim( preg_replace( '/\s+/', ' ', "{$definition['label']} {$rule['key']} {$operator} {$value}" ) );
		}

		$groups[] = implode( __( ' and ', 'bizbase' ), $parts );
	}

	$prefix = 'hide' === $rules['mode'] ? __( 'Hidden when: ', 'bizbase' ) : '';

	return $prefix . implode( __( ' or ', 'bizbase' ), $groups );
}
