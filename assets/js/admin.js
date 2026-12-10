/**
 * Asks for confirmation before revoking application passwords.
 *
 * @package AppPasswordsOverview
 */
( function () {
	'use strict';

	var l10n = window.appPasswordsOverview || {};

	document.addEventListener( 'click', function ( event ) {
		var link = event.target.closest( 'a.app-passwords-overview-revoke' );

		if ( link && ! window.confirm( l10n.confirmOne ) ) {
			event.preventDefault();
		}
	} );

	document.addEventListener( 'submit', function ( event ) {
		var form = event.target;
		var top = form.querySelector( 'select[name="action"]' );
		var bottom = form.querySelector( 'select[name="action2"]' );
		var submitter = event.submitter;
		var select = submitter && 'doaction2' === submitter.id ? bottom : top;

		if ( select && 'revoke' === select.value && ! window.confirm( l10n.confirmBulk ) ) {
			event.preventDefault();
		}
	} );
}() );
