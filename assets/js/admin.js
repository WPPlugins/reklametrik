/**
 * Refreshes the plugin screen when the state of the application changes on the service.
 * Runs only while the application is waiting for something (e-mail, access or the audit).
 */
( function () {
	'use strict';

	var root = document.querySelector( '.goadsaudit[data-live="1"]' );
	if ( ! root || ! window.goAdsAudit || ! window.fetch ) {
		return;
	}
	var current = root.getAttribute( 'data-hash' );
	var bar = root.querySelector( '.goadsaudit-bar[role="progressbar"] i' );
	var note = root.querySelector( '.goadsaudit-progress-note strong' );

	function check() {
		if ( document.hidden ) {
			return;
		}
		var body = new URLSearchParams();
		body.append( 'action', 'goadsaudit_state' );
		body.append( 'nonce', window.goAdsAudit.nonce );
		window
			.fetch( window.goAdsAudit.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: body } )
			.then( function ( response ) {
				return response.ok ? response.json() : null;
			} )
			.then( function ( answer ) {
				if ( ! answer || ! answer.success ) {
					return;
				}
				if ( answer.data.hash && answer.data.hash !== current ) {
					window.location.reload();
					return;
				}
				if ( bar && typeof answer.data.progress === 'number' ) {
					bar.style.width = answer.data.progress + '%';
				}
				if ( note && typeof answer.data.note === 'string' ) {
					note.textContent = answer.data.note;
				}
			} )
			.catch( function () {} );
	}

	window.setInterval( check, 30000 );
} )();
