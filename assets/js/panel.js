/**
 * BizBase control panel: color and image pickers.
 */
( function ( $ ) {
	'use strict';

	$( '.bizbase-color' ).wpColorPicker();

	$( '[data-bizbase-image]' ).on( 'click', function () {
		var input = document.getElementById( this.getAttribute( 'data-bizbase-image' ) );
		var frame = window.wp.media( {
			title: window.bizbasePanel.choose,
			button: { text: window.bizbasePanel.use },
			library: { type: 'image' },
			multiple: false,
		} );

		frame.on( 'select', function () {
			input.value = frame.state().get( 'selection' ).first().toJSON().url;
		} );

		frame.open();
	} );
}( window.jQuery ) );
