( function () {
	var added = 0;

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

	// Pictures, and the list of slides.
	document.addEventListener( 'click', function ( event ) {
		var button = event.target.closest( 'button' );
		if ( ! button ) {
			return;
		}
		var data = button.dataset;
		var item = button.closest( '[data-hck-item]' );

		if ( 'hckChoose' in data ) {
			choosePicture( button );
		} else if ( 'hckClear' in data ) {
			showPicture( button.closest( '[data-hck-image]' ), '', '' );
		} else if ( 'hckAdd' in data ) {
			addItem( button );
		} else if ( 'hckRemove' in data ) {
			var add = item.closest( 'td' ).querySelector( '[data-hck-add]' );
			item.remove();
			add.disabled = false;
			add.focus();
		} else if ( 'hckUp' in data && item.previousElementSibling ) {
			// The page saves the slides in the order in which they stand here.
			item.parentNode.insertBefore( item, item.previousElementSibling );
			button.focus();
		}
	} );

	function choosePicture( button ) {
		var frame = window.wp.media( {
			title: button.textContent,
			button: { text: button.dataset.hckChoose },
			library: { type: 'image' },
			multiple: false
		} );
		frame.on( 'select', function () {
			var picture = frame.state().get( 'selection' ).first().toJSON();
			var sizes = picture.sizes || {};
			showPicture( button.closest( '[data-hck-image]' ), picture.id, ( sizes.medium || picture ).url );
		} );
		frame.open();
	}

	function showPicture( field, id, url ) {
		var image = field.querySelector( 'img' );
		field.querySelector( 'input' ).value = id;
		image.src = url;
		image.hidden = ! url;
		field.querySelector( '[data-hck-clear]' ).hidden = ! url;
	}

	function addItem( button ) {
		var list = button.closest( 'td' ).querySelector( '[data-hck-list]' );
		added++;
		list.insertAdjacentHTML( 'beforeend', document.getElementById( button.dataset.hckAdd ).innerHTML.replace( /__number__/g, 'new' + added ) );
		button.disabled = list.children.length >= Number( list.dataset.hckMost );
		list.lastElementChild.querySelector( 'button' ).focus();
	}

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
