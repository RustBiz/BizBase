<?php
/**
 * Site Header block.
 *
 * @var array     $attributes Block attributes.
 * @var string    $content    Rendered inner blocks.
 * @var \WP_Block $block      Block instance.
 *
 * @package BizBase
 */

namespace BizBase;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- Values are escaped by the helper that makes them.
$bizbase_sticky = one_of( $attributes['sticky'], array( 'off', 'all', 'desktop', 'mobile' ) );
$bizbase_class  = array_filter(
	array(
		'bb-site-header',
		$attributes['contained'] ? 'bb-contained' : '',
		'off' === $bizbase_sticky ? '' : 'bb-site-header--sticky bb-sticky-' . $bizbase_sticky,
		$attributes['shrink'] ? 'bb-site-header--shrink' : '',
		$attributes['overlay'] ? 'bb-site-header--overlay' : '',
	)
);

if ( 'off' !== $bizbase_sticky ) {
	wp_enqueue_script( 'bizbase-menus' );
}

printf(
	'<header %1$s>%2$s</header>',
	wrapper_attributes(
		$block,
		implode( ' ', $bizbase_class ),
		array(
			'style'     => background_style( $attributes ),
			'data-hide' => $attributes['hideOnScroll'] ? '1' : null,
		)
	),
	$content
);
