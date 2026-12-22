<?php
/**
 * Popups. A popup is an element (see elements.php) printed in a <dialog>.
 *
 * Open one from any link or button that points to #popup-{ID}. The trigger and
 * "show again" settings run in /assets/js/front/popups.js.
 *
 * @package BizBase
 */

namespace BizBase;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'wp_footer', __NAMESPACE__ . '\print_popups', 5 );
/**
 * Print every popup whose rules match this page.
 */
function print_popups() {
	foreach ( active_elements( 'popup' ) as $post ) {
		$settings = element_settings( $post->ID );
		$html     = render_element( $post );

		if ( '' === trim( $html ) ) {
			continue;
		}

		wp_enqueue_script( 'bizbase-popups' );

		// Center and side popups block the page. Corner and bar popups do not.
		$is_modal = in_array( $settings['popupPosition'], array( 'center', 'left', 'right' ), true );

		$attributes = html_attributes(
			array(
				'id'              => 'popup-' . $post->ID,
				'class'           => 'bb-popup bb-popup--' . $settings['popupPosition'],
				'aria-label'      => $settings['popupLabel'] ? $settings['popupLabel'] : get_the_title( $post ),
				'data-modal'      => $is_modal ? '1' : '0',
				'data-trigger'    => $settings['trigger'],
				'data-delay'      => $settings['delay'],
				'data-scroll'     => $settings['scroll'],
				'data-frequency'  => $settings['frequency'],
				'data-outside'    => $settings['closeOutside'] ? '1' : '0',
				'style'           => '--bb-popup-width:' . (int) $settings['popupWidth'] . 'px',
			)
		);

		printf(
			'<dialog%1$s><button type="button" class="bb-close" data-bb-close aria-label="%2$s">%3$s</button><div class="bb-popup__content">%4$s</div></dialog>',
			$attributes, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in html_attributes().
			esc_attr__( 'Close', 'bizbase' ),
			'<svg viewBox="0 0 24 24" aria-hidden="true" width="1em" height="1em" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M5 5l14 14M19 5L5 19"/></svg>',
			$html // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Rendered blocks.
		);
	}
}
