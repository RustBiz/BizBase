<?php
/**
 * Blog layouts: columns, masonry, load more, infinite scroll and post parts.
 *
 * Works on the GeneratePress blog loop. The Query block has the same layouts for
 * use inside pages; both share /assets/js/front/load-more.js.
 *
 * @package BizBase
 */

namespace BizBase;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Is the main query a list of blog posts? Shops and other plugin archives are left alone.
 */
function is_blog_list(): bool {
	$is_list = is_home() || is_category() || is_tag() || is_author() || is_date() || is_search();

	return (bool) apply_filters( 'bizbase_is_blog_list', $is_list );
}

add_action( 'generate_before_loop', __NAMESPACE__ . '\open_blog_grid', 90 );
/**
 * Open the wrapper around the posts.
 */
function open_blog_grid(): void {
	if ( ! is_blog_list() ) {
		return;
	}

	$columns = (int) setting( 'blog_columns' );
	$more    = setting( 'blog_more' );
	$classes = array( 'bb-blog' );

	if ( $columns > 1 ) {
		$classes[] = 'bb-blog--grid';

		if ( setting( 'blog_masonry' ) ) {
			$classes[] = 'bb-masonry';
			wp_enqueue_script( 'bizbase-load-more' );
		}

		if ( setting( 'blog_featured_first' ) && ! is_paged() ) {
			$classes[] = 'bb-blog--feature-first';
		}
	}

	$attributes = array(
		'id'    => 'bb-blog',
		'class' => implode( ' ', $classes ),
		'style' => sprintf( '--bb-cols:%d;--bb-cols-tablet:%d;--bb-gap:%dpx', $columns, min( $columns, (int) setting( 'blog_columns_tablet' ) ), (int) setting( 'blog_gap' ) ),
	);

	$next = 'pages' === $more ? '' : next_page_url();

	if ( $next ) {
		wp_enqueue_script( 'bizbase-load-more' );
		$attributes['data-bb-more']  = $more;
		$attributes['data-bb-next']  = $next;
		$attributes['data-bb-label'] = setting( 'blog_more_label' );
		$attributes['data-bb-hide']  = '#nav-below';
	}

	echo '<div' . html_attributes( $attributes ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in html_attributes().
}

add_action( 'generate_after_loop', __NAMESPACE__ . '\close_blog_grid', 1 );
/**
 * Close the wrapper before the page numbers.
 */
function close_blog_grid(): void {
	if ( is_blog_list() ) {
		echo '</div>';
	}
}

/**
 * Address of the next page of the main query, or ''.
 */
function next_page_url(): string {
	global $wp_query;

	$page = max( 1, (int) get_query_var( 'paged' ) );

	return $page < (int) $wp_query->max_num_pages ? html_entity_decode( get_pagenum_link( $page + 1 ), ENT_QUOTES, 'UTF-8' ) : '';
}

add_action( 'wp', __NAMESPACE__ . '\place_blog_parts', 30 );
/**
 * Featured image position and size, and which post details show.
 */
function place_blog_parts(): void {
	if ( is_admin() || ! is_blog_list() ) {
		return;
	}

	$position = setting( 'blog_image' );

	if ( 'below' !== $position ) {
		remove_action( 'generate_after_entry_header', 'generate_post_image' );
	}

	if ( 'above' === $position ) {
		add_action( 'generate_before_content', 'generate_post_image' );
	}

	add_filter(
		'generate_page_header_default_size',
		function () {
			return setting( 'blog_image_size' );
		}
	);

	$filters = array(
		'blog_date'       => 'generate_post_date',
		'blog_author'     => 'generate_post_author',
		'blog_categories' => 'generate_show_categories',
		'blog_tags'       => 'generate_show_tags',
		'blog_comments'   => 'generate_show_comments',
	);

	foreach ( $filters as $key => $filter ) {
		if ( ! setting( $key ) ) {
			add_filter( $filter, '__return_false' );
		}
	}
}

add_filter( 'excerpt_length', __NAMESPACE__ . '\blog_excerpt_length', 20 );
/**
 * Excerpt length on blog lists.
 *
 * @param int $length Words.
 */
function blog_excerpt_length( $length ): int {
	return ! is_admin() && is_blog_list() && '' !== setting( 'blog_excerpt' ) ? (int) setting( 'blog_excerpt' ) : $length;
}
