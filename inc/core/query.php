<?php
/**
 * The loop behind the Query block.
 *
 * A source returns a list of items and the number of pages. render_query() then
 * renders the inner blocks once per item, with Loop telling tags and rules what
 * the current item is.
 *
 * Sources: posts, current (the page's own query), terms, repeater.
 * To add a source, use the bizbase_query_items filter.
 *
 * @package BizBase
 */

namespace BizBase;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Render a Query block.
 *
 * @param array     $attributes Attributes with defaults.
 * @param \WP_Block $block      Block instance.
 * @return string
 */
function render_query( array $attributes, \WP_Block $block ): string {
	static $count = 0;

	$number = ++$count;
	$param  = "bb-page-{$number}";
	$paged  = 'none' !== $attributes['pagination'];
	// The limit keeps the sums below within what PHP and the database can count.
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Page number.
	$page = $paged && isset( $_GET[ $param ] ) ? min( 1000000, max( 1, absint( $_GET[ $param ] ) ) ) : 1;

	$result = query_items( $attributes, $page );

	/**
	 * Change or replace the items of a Query block.
	 *
	 * @param array $result     type (post, term or row), items, pages.
	 * @param array $attributes Block attributes.
	 * @param int   $page       Page number.
	 */
	$result = apply_filters( 'bizbase_query_items', $result, $attributes, $page );

	if ( ! $result['items'] ) {
		$empty = tags_to_html( $attributes['emptyText'] );

		return $empty ? sprintf( '<div %s><p class="bb-query__empty">%s</p></div>', wrapper_attributes( $block, 'bb-query' ), $empty ) : '';
	}

	$is_current = 'current' === $attributes['source'];
	$page_url   = function ( $target ) use ( $is_current, $param ) {
		if ( $is_current ) {
			return html_entity_decode( get_pagenum_link( $target ), ENT_QUOTES, 'UTF-8' );
		}
		// One leading slash: "//other.site" would be a different website.
		return '/' . ltrim( add_query_arg( $param, $target > 1 ? $target : false ), '/\\' );
	};

	if ( $is_current ) {
		$page = max( 1, (int) get_query_var( 'paged' ) );
	}

	// Items.
	$tag   = one_of( $attributes['itemTag'], array( 'div', 'article', 'li', 'section' ) );
	$items = '';
	$total = count( $result['items'] );

	foreach ( array_values( $result['items'] ) as $i => $item ) {
		$items .= sprintf( '<%1$s class="bb-query__item">%2$s</%1$s>', $tag, render_query_item( $result['type'], $item, $i + 1, $total, $block->parsed_block['innerBlocks'] ) );
	}

	// List.
	$list = array(
		'id'    => "bb-query-{$number}",
		'class' => 'bb-query__items' . ( $attributes['masonry'] ? ' bb-masonry' : '' ),
		'style' => column_style( $attributes ),
	);
	$nav  = '';

	if ( $attributes['masonry'] ) {
		wp_enqueue_script( 'bizbase-load-more' );
	}

	if ( $paged && $result['pages'] > 1 ) {
		$nav = query_pagination( $page, $result['pages'], $page_url, "bb-query-{$number}-pages" );

		if ( 'numbers' !== $attributes['pagination'] && $page < $result['pages'] ) {
			wp_enqueue_script( 'bizbase-load-more' );
			$list['data-bb-more']  = one_of( $attributes['pagination'], array( 'button', 'infinite' ) );
			$list['data-bb-next']  = $page_url( $page + 1 );
			$list['data-bb-label'] = ! empty( $attributes['moreLabel'] ) ? $attributes['moreLabel'] : __( 'Load more', 'bizbase' );
			$list['data-bb-hide']  = "#bb-query-{$number}-pages";
		}
	}

	return sprintf(
		'<div %1$s><%2$s%3$s>%4$s</%2$s>%5$s</div>',
		wrapper_attributes( $block, 'bb-query' ),
		'li' === $tag ? 'ul' : 'div',
		html_attributes( $list ),
		$items,
		$nav
	);
}

/**
 * Render the inner blocks for one item.
 *
 * @param string $type   post, term or row.
 * @param mixed  $item   Item.
 * @param int    $index  Position from 1.
 * @param int    $total  Number of items.
 * @param array  $blocks Parsed inner blocks.
 */
function render_query_item( string $type, mixed $item, int $index, int $total, array $blocks ): string {
	Loop::push( $type, $item, $index, $total );

	$previous = $GLOBALS['post'] ?? null;

	if ( 'post' === $type ) {
		// WordPress blocks and template functions read the global post.
		$GLOBALS['post'] = $item; // phpcs:ignore WordPress.WP.GlobalVariablesOverride -- Restored below.
		setup_postdata( $item );
	}

	$html = render_blocks( $blocks );

	if ( 'post' === $type ) {
		$GLOBALS['post'] = $previous; // phpcs:ignore WordPress.WP.GlobalVariablesOverride -- Restoring.
		if ( $previous ) {
			setup_postdata( $previous );
		}
	}

	Loop::pop();

	return $html;
}

/**
 * Get the items of a source.
 *
 * @param array $attributes Block attributes.
 * @param int   $page       Page number.
 * @return array type, items, pages.
 */
function query_items( array $attributes, int $page ): array {
	global $wp_query;

	$per_page = min( 1000, (int) $attributes['perPage'] );

	switch ( $attributes['source'] ) {
		case 'current':
			return array(
				'type'  => 'post',
				'items' => is_singular() ? array() : (array) $wp_query->posts,
				'pages' => (int) $wp_query->max_num_pages,
			);

		case 'terms':
			$items = query_terms( $attributes );
			$type  = 'term';
			break;

		case 'repeater':
			$items = array_filter( repeater_rows( $attributes['repeaterKey'] ?? '', $attributes['repeaterFrom'], isset( $attributes['repeaterId'] ) ? (int) $attributes['repeaterId'] : 0 ) );
			$type  = 'row';
			break;

		default:
			$args = query_post_args( $attributes, $page );

			if ( ! $args ) {
				return array(
					'type'  => 'post',
					'items' => array(),
					'pages' => 0,
				);
			}

			$query  = new \WP_Query( $args );
			$offset = max( 0, (int) $attributes['offset'] );
			$pages  = $per_page > 0 ? (int) ceil( max( 0, $query->found_posts - $offset ) / $per_page ) : 1;

			return array(
				'type'  => 'post',
				'items' => $query->posts,
				'pages' => $pages,
			);
	}

	// Terms and rows are read in full, then cut into pages here.
	$items = array_slice( array_values( $items ), max( 0, (int) $attributes['offset'] ) );

	return array(
		'type'  => $type,
		'items' => $per_page > 0 ? array_slice( $items, ( $page - 1 ) * $per_page, $per_page ) : $items,
		'pages' => $per_page > 0 ? (int) ceil( count( $items ) / $per_page ) : 1,
	);
}

/**
 * WP_Query arguments for the posts source.
 *
 * @param array $attributes Block attributes.
 * @param int   $page       Page number.
 * @return array|null Null when there is nothing to query.
 */
function query_post_args( array $attributes, int $page ): ?array {
	$post_type = $attributes['postType'];
	$current   = current_post_id();
	$per_page  = min( 200, (int) $attributes['perPage'] );

	// Never list a private post type.
	if ( 'any' !== $post_type && ! is_post_type_viewable( $post_type ) ) {
		return null;
	}

	$args = array(
		'post_type'           => $post_type,
		'post_status'         => 'publish',
		'has_password'        => false,
		'posts_per_page'      => $per_page > 0 ? min( $per_page, 200 ) : 200,
		'offset'              => max( 0, (int) $attributes['offset'] ) + ( $page - 1 ) * max( 0, $per_page ),
		'orderby'             => one_of( $attributes['orderby'], array( 'date', 'modified', 'title', 'menu_order', 'rand', 'comment_count', 'post__in', 'meta_value', 'meta_value_num' ) ),
		'order'               => 'asc' === $attributes['order'] ? 'ASC' : 'DESC',
		'ignore_sticky_posts' => 'first' !== $attributes['sticky'],
		'no_found_rows'       => 'none' === $attributes['pagination'],
	);

	$include = isset( $attributes['include'] ) ? parse_ids( $attributes['include'] ) : array();
	$exclude = isset( $attributes['exclude'] ) ? parse_ids( $attributes['exclude'] ) : array();

	if ( $attributes['excludeCurrent'] && $current ) {
		$exclude[] = $current;
	}

	if ( 'only' === $attributes['sticky'] ) {
		$sticky  = array_map( 'intval', (array) get_option( 'sticky_posts', array() ) );
		$include = $include ? array_intersect( $include, $sticky ) : $sticky;

		if ( ! $include ) {
			return null;
		}
	} elseif ( 'exclude' === $attributes['sticky'] ) {
		$exclude = array_merge( $exclude, (array) get_option( 'sticky_posts', array() ) );
	}

	// WP_Query ignores post__not_in when post__in is set, so combine them here.
	if ( $include ) {
		$args['post__in'] = array_values( array_diff( $include, $exclude ) );

		if ( ! $args['post__in'] ) {
			return null;
		}
	} elseif ( $exclude ) {
		$args['post__not_in'] = array_values( array_unique( array_map( 'intval', $exclude ) ) ); // phpcs:ignore WordPressVIPMinimum -- Short list.
	}

	// Order by a field.
	$meta_key = $attributes['metaKey'] ?? '';

	if ( str_starts_with( $args['orderby'], 'meta_value' ) ) {
		if ( ! is_meta_allowed( $meta_key, 'post' ) ) {
			$args['orderby'] = 'date';
		} else {
			$args['meta_key'] = $meta_key; // phpcs:ignore WordPress.DB.SlowDBQuery -- Chosen by the editor.
		}
	}

	// Author: "current" (author of this post) or IDs.
	$author = isset( $attributes['author'] ) ? trim( $attributes['author'] ) : '';

	if ( '' !== $author ) {
		$args['author__in'] = 'current' === $author ? array( source_user_id( 'author' ) ) : parse_ids( $author );
	}

	// Pages below a page: "current" or an ID.
	$parent = isset( $attributes['childrenOf'] ) ? trim( $attributes['childrenOf'] ) : '';

	if ( '' !== $parent ) {
		$args['post_parent'] = 'current' === $parent ? $current : absint( $parent );

		if ( ! $args['post_parent'] ) {
			return null;
		}
	}

	$tax_query = query_tax_args( $attributes, $current );

	if ( null === $tax_query ) {
		return null;
	}

	if ( $tax_query ) {
		$args['tax_query'] = $tax_query; // phpcs:ignore WordPress.DB.SlowDBQuery -- Chosen by the editor.
	}

	$meta_query = query_meta_args( (array) ( $attributes['metaRules'] ?? array() ) );

	if ( $meta_query ) {
		$args['meta_query'] = $meta_query; // phpcs:ignore WordPress.DB.SlowDBQuery -- Chosen by the editor.
	}

	return apply_filters( 'bizbase_query_post_args', $args, $attributes );
}

/**
 * Taxonomy part of the query. Terms in one taxonomy are joined with OR, and
 * different taxonomies with AND.
 *
 * @param array $attributes Block attributes.
 * @param int   $current    Current post ID.
 * @return array|null Null when "related" finds no shared terms.
 */
function query_tax_args( array $attributes, int $current ): ?array {
	$query = array();

	foreach ( array(
		'terms'        => 'IN',
		'excludeTerms' => 'NOT IN',
	) as $attribute => $operator ) {
		$groups = array();

		foreach ( isset( $attributes[ $attribute ] ) ? parse_ids( $attributes[ $attribute ] ) : array() as $term_id ) {
			$term = get_term( $term_id );

			if ( $term instanceof \WP_Term ) {
				$groups[ $term->taxonomy ][] = $term_id;
			}
		}

		foreach ( $groups as $taxonomy => $terms ) {
			$query[] = compact( 'taxonomy', 'terms', 'operator' );
		}
	}

	if ( ! empty( $attributes['relatedTaxonomy'] ) ) {
		$terms = $current ? wp_get_object_terms( $current, $attributes['relatedTaxonomy'], array( 'fields' => 'ids' ) ) : array();

		if ( ! $terms || is_wp_error( $terms ) ) {
			return null;
		}

		$query[] = array(
			'taxonomy' => $attributes['relatedTaxonomy'],
			'terms'    => $terms,
		);
	}

	return $query;
}

/**
 * Meta part of the query. Values may hold dynamic tags.
 *
 * @param array $rules Rows of key, compare, value and type.
 * @return array
 */
function query_meta_args( array $rules ): array {
	$query = array();

	foreach ( $rules as $rule ) {
		$key = is_array( $rule ) && isset( $rule['key'] ) ? trim( $rule['key'] ) : '';

		if ( ! is_meta_allowed( $key, 'post' ) ) {
			continue;
		}

		$compare = one_of( $rule['compare'] ?? '=', array( '=', '!=', '>', '>=', '<', '<=', 'LIKE', 'NOT LIKE', 'EXISTS', 'NOT EXISTS' ) );
		$row     = array(
			'key'     => $key,
			'compare' => $compare,
			'type'    => one_of( $rule['type'] ?? 'CHAR', array( 'CHAR', 'NUMERIC', 'DATE', 'DATETIME' ) ),
		);

		if ( ! str_contains( $compare, 'EXISTS' ) ) {
			$row['value'] = tags_to_text( $rule['value'] ?? '' );
		}

		$query[] = $row;
	}

	return $query;
}

/**
 * Terms for the terms source.
 *
 * @param array $attributes Block attributes.
 * @return \WP_Term[]
 */
function query_terms( array $attributes ): array {
	$taxonomy = $attributes['taxonomy'];

	if ( ! is_taxonomy_viewable( $taxonomy ) ) {
		return array();
	}

	$args = array(
		'taxonomy'   => $taxonomy,
		'hide_empty' => (bool) $attributes['hideEmpty'],
		'orderby'    => 'title' === $attributes['orderby'] || 'date' === $attributes['orderby'] ? 'name' : one_of( $attributes['orderby'], array( 'name', 'count', 'menu_order' ) ),
		'order'      => 'asc' === $attributes['order'] ? 'ASC' : 'DESC',
		'include'    => isset( $attributes['terms'] ) ? parse_ids( $attributes['terms'] ) : array(),
		'exclude'    => isset( $attributes['excludeTerms'] ) ? parse_ids( $attributes['excludeTerms'] ) : array(), // phpcs:ignore WordPressVIPMinimum -- Short list.
	);

	if ( $attributes['termsOfPost'] ) {
		$args['object_ids'] = current_post_id();

		if ( ! $args['object_ids'] ) {
			return array();
		}
	}

	$terms = get_terms( $args );

	return is_wp_error( $terms ) ? array() : $terms;
}

/**
 * Page numbers.
 *
 * @param int      $page  Current page.
 * @param int      $pages Number of pages.
 * @param callable $url   Gets the address of a page.
 * @param string   $id    HTML id.
 */
function query_pagination( int $page, int $pages, callable $url, string $id ): string {
	$links = array();
	$gap   = false;

	if ( $page > 1 ) {
		$links[] = sprintf( '<a class="prev page-numbers" href="%s">%s</a>', esc_url( $url( $page - 1 ) ), esc_html__( 'Previous', 'bizbase' ) );
	}

	for ( $i = 1; $i <= $pages; $i++ ) {
		if ( 1 !== $i && $pages !== $i && abs( $i - $page ) > 1 ) {
			if ( ! $gap ) {
				$links[] = '<span class="page-numbers dots">&hellip;</span>';
				$gap     = true;
			}
			continue;
		}

		$gap     = false;
		$links[] = $i === $page
			? sprintf( '<span class="page-numbers current" aria-current="page">%d</span>', $i )
			: sprintf( '<a class="page-numbers" href="%s">%d</a>', esc_url( $url( $i ) ), $i );
	}

	if ( $page < $pages ) {
		$links[] = sprintf( '<a class="next page-numbers" href="%s">%s</a>', esc_url( $url( $page + 1 ) ), esc_html__( 'Next', 'bizbase' ) );
	}

	return sprintf( '<nav id="%s" class="bb-pagination" aria-label="%s">%s</nav>', esc_attr( $id ), esc_attr__( 'Pages', 'bizbase' ), implode( ' ', $links ) );
}
