/* Geshmak Typefaces: ask before removing, and stop a second click while an action runs. */
document.querySelectorAll( '.geshmak-typefaces-form' ).forEach( function ( form ) {
	form.addEventListener( 'submit', function ( event ) {
		if ( form.dataset.confirm && ! window.confirm( form.dataset.confirm ) ) {
			event.preventDefault();
			return;
		}
		var button = form.querySelector( 'button' );
		button.disabled = true;
		button.textContent = window.geshmakTypefaces.busy;
	} );
} );
