/**
 * Copies the customer link of a quote.
 */
( function () {
	document.addEventListener( 'click', function ( event ) {
		var button = event.target.closest( '.ogpsr-qo-copy' );
		var field  = button ? document.getElementById( button.getAttribute( 'data-field' ) ) : null;
		if ( ! field ) {
			return;
		}
		var done = function () {
			button.textContent = button.getAttribute( 'data-done' );
		};
		field.focus();
		field.select();
		if ( navigator.clipboard && window.isSecureContext ) {
			navigator.clipboard.writeText( field.value ).then( done, function () {} );
		} else if ( document.execCommand( 'copy' ) ) {
			done();
		}
	} );
}() );
