/**
 * The review request: remember the answer.
 */
( function () {
	'use strict';

	var notice = document.getElementById( 'msh-review-notice' );

	if ( ! notice ) {
		return;
	}

	notice.addEventListener( 'click', function ( event ) {
		var button = event.target.closest( '[data-choice], .notice-dismiss' );

		if ( ! button ) {
			return;
		}

		var body = new URLSearchParams();
		body.append( 'action', 'my_site_hand_review_action' );
		body.append( 'nonce', notice.getAttribute( 'data-nonce' ) );
		// The X only hides the notice for now, like "Maybe later".
		body.append( 'choice', button.getAttribute( 'data-choice' ) || 'later' );

		notice.style.display = 'none';

		window.fetch( notice.getAttribute( 'data-url' ), {
			method: 'POST',
			credentials: 'same-origin',
			keepalive: true,
			headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
			body: body.toString()
		} );
	} );
}() );
