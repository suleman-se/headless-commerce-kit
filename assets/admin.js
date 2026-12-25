( function () {
	document.addEventListener( 'click', function ( event ) {
		var button = event.target.closest( '[data-hck-copy], [data-hck-confirm]' );
		if ( ! button ) {
			return;
		}

		if ( button.dataset.hckConfirm && ! window.confirm( button.dataset.hckConfirm ) ) {
			event.preventDefault();
			return;
		}

		if ( button.dataset.hckCopy ) {
			copy( button, document.getElementById( button.dataset.hckCopy ) );
		}
	} );

	function copy( button, source ) {
		var text = 'value' in source ? source.value : source.textContent;
		var label = button.textContent;

		function done() {
			button.textContent = button.dataset.hckCopied;
			setTimeout( function () {
				button.textContent = label;
			}, 2000 );
		}

		// Browsers offer the clipboard on https and localhost only.
		if ( navigator.clipboard ) {
			navigator.clipboard.writeText( text ).then( done );
			return;
		}
		var helper = document.createElement( 'textarea' );
		helper.value = text;
		document.body.appendChild( helper );
		helper.select();
		if ( document.execCommand( 'copy' ) ) {
			done();
		}
		helper.remove();
	}
}() );
