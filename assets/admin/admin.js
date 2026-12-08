/* Baltoro20 Analytics: settings page behavior. */
( function () {
	'use strict';

	var i18n = window.baltoro20Gtag || { types: {} };
	var VALID = /^(G|AW|DC|GT)-[A-Z0-9-]{4,}$/;

	function updateBadge( item ) {
		var badge = item.querySelector( '.b20gt-badge' );
		if ( ! badge ) {
			return;
		}
		var value = item.querySelector( 'input' ).value.trim().toUpperCase();
		var match = value.match( VALID );
		var text = '';
		var error = false;

		if ( match ) {
			text = i18n.types[ match[ 1 ] ] || '';
		} else if ( /^GTM-/.test( value ) ) {
			text = i18n.gtm;
			error = true;
		} else if ( value.length > 3 ) {
			text = i18n.unknown;
			error = true;
		}

		badge.textContent = text;
		badge.classList.toggle( 'is-visible', text !== '' );
		badge.classList.toggle( 'is-error', error );
	}

	document.querySelectorAll( '.b20gt-repeater' ).forEach( function ( repeater ) {
		var list = repeater.querySelector( '.b20gt-items' );
		var template = repeater.querySelector( 'template' );

		list.querySelectorAll( '.b20gt-item' ).forEach( updateBadge );

		repeater.querySelector( '.b20gt-add' ).addEventListener( 'click', function () {
			var item = template.content.firstElementChild.cloneNode( true );
			list.appendChild( item );
			item.querySelector( 'input' ).focus();
		} );

		list.addEventListener( 'input', function ( e ) {
			updateBadge( e.target.closest( '.b20gt-item' ) );
		} );

		// Enter in a field adds a new row instead of submitting the form.
		list.addEventListener( 'keydown', function ( e ) {
			if ( e.key === 'Enter' && e.target.matches( 'input' ) ) {
				e.preventDefault();
				repeater.querySelector( '.b20gt-add' ).click();
			}
		} );

		list.addEventListener( 'click', function ( e ) {
			var button = e.target.closest( '.b20gt-remove' );
			if ( ! button ) {
				return;
			}
			var item = button.closest( '.b20gt-item' );
			if ( list.children.length > 1 ) {
				var next = item.nextElementSibling || item.previousElementSibling;
				item.remove();
				next.querySelector( 'input' ).focus();
			} else {
				// Keep one empty field so there is always somewhere to type.
				var input = item.querySelector( 'input' );
				input.value = '';
				updateBadge( item );
				input.focus();
			}
		} );
	} );

	// Only show the "before a visitor accepts" options when consent is in use.
	var extras = document.querySelector( '.b20gt-row-consent_extras' );
	var radios = document.querySelectorAll( 'input[name$="[consent_mode]"]' );

	function toggleExtras() {
		var checked = document.querySelector( 'input[name$="[consent_mode]"]:checked' );
		if ( extras ) {
			extras.hidden = ! checked || checked.value === 'off';
		}
	}

	radios.forEach( function ( radio ) {
		radio.addEventListener( 'change', toggleExtras );
	} );
	toggleExtras();
}() );
