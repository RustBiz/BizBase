<?php
/**
 * Carousel block. Uses CSS scroll snap; view.js adds arrows, dots and autoplay.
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
if ( '' === trim( $content ) ) {
	return;
}

$bizbase_arrow = function ( $modifier, $label, $path ) {
	return sprintf(
		'<button type="button" class="bb-carousel__arrow %1$s" aria-label="%2$s" hidden><svg viewBox="0 0 24 24" aria-hidden="true" width="1em" height="1em" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="%3$s"/></svg></button>',
		$modifier,
		esc_attr( $label ),
		$path
	);
};

$bizbase_style = sprintf(
	'--bb-slides:%d;--bb-slides-tablet:%d;--bb-slides-mobile:%d;--bb-gap:%dpx',
	max( 1, (int) $attributes['slides'] ),
	max( 1, (int) $attributes['slidesTablet'] ),
	max( 1, (int) $attributes['slidesMobile'] ),
	max( 0, (int) $attributes['gap'] )
);

$bizbase_autoplay = max( 0, (float) $attributes['autoplay'] );

printf(
	'<div %1$s><div class="bb-carousel__track" tabindex="0">%2$s</div>%3$s%4$s%5$s</div>',
	wrapper_attributes(
		$block,
		'bb-carousel',
		array(
			'role'                 => 'region',
			'aria-roledescription' => __( 'carousel', 'bizbase' ),
			'aria-label'           => ! empty( $attributes['label'] ) ? $attributes['label'] : __( 'Slides', 'bizbase' ),
			'style'                => $bizbase_style,
			'data-loop'            => $attributes['loop'] ? '1' : '0',
			'data-autoplay'        => (string) $bizbase_autoplay,
			/* translators: %d: slide number */
			'data-dot-label'       => __( 'Go to slide %d', 'bizbase' ),
		)
	),
	$content,
	$attributes['arrows'] ? $bizbase_arrow( 'bb-carousel__arrow--prev', __( 'Previous slide', 'bizbase' ), 'M15 5l-7 7 7 7' ) . $bizbase_arrow( 'bb-carousel__arrow--next', __( 'Next slide', 'bizbase' ), 'M9 5l7 7-7 7' ) : '',
	$attributes['dots'] ? '<div class="bb-carousel__dots" hidden></div>' : '',
	// Moving content needs a pause button (WCAG 2.2.2).
	$bizbase_autoplay ? sprintf( '<button type="button" class="bb-carousel__pause" aria-pressed="false">%s</button>', esc_html__( 'Pause', 'bizbase' ) ) : ''
);
