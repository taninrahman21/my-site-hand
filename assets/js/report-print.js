/**
 * The printable report: its button, and the print dialog when asked for.
 */
( function () {
	'use strict';

	var button = document.getElementById( 'msh-print' );

	if ( button ) {
		button.addEventListener( 'click', function () {
			window.print();
		} );
	}

	if ( document.body.getAttribute( 'data-print' ) ) {
		// Wait for layout before opening the dialog, or the preview can be
		// made from a half-finished page.
		window.addEventListener( 'load', function () {
			window.setTimeout( function () {
				window.print();
			}, 250 );
		} );
	}
}() );
