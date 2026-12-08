/**
 * Baltoro20 GTag: data-attribute event tracking.
 *
 *   <a href="/contact" data-gtag-event="generate_lead" data-gtag-form-name="footer">
 *   <form data-gtag-event="conversion" data-gtag-send-to="AW-123456789/AbCdEf">
 *
 * Links and buttons fire on click, forms fire on submit. Every other
 * data-gtag-* attribute is sent as a parameter (kebab-case becomes snake_case).
 */
( function () {
	'use strict';

	function params( el ) {
		var out = {};
		Object.keys( el.dataset ).forEach( function ( key ) {
			if ( key === 'gtagEvent' || key.indexOf( 'gtag' ) !== 0 || key.length <= 4 ) {
				return;
			}
			var name = key.slice( 4 ).replace( /[A-Z]/g, function ( c ) {
				return '_' + c.toLowerCase();
			} ).replace( /^_/, '' );
			var value = el.dataset[ key ];
			out[ name ] = value !== '' && ! isNaN( value ) ? Number( value ) : value;
		} );
		return out;
	}

	function send( el ) {
		if ( typeof window.gtag !== 'function' ) {
			return;
		}
		window.gtag( 'event', el.dataset.gtagEvent, params( el ) );
	}

	document.addEventListener( 'click', function ( e ) {
		var el = e.target.closest && e.target.closest( '[data-gtag-event]' );
		if ( el && el.tagName !== 'FORM' ) {
			send( el );
		}
	}, true );

	document.addEventListener( 'submit', function ( e ) {
		var form = e.target;
		if ( form && form.matches && form.matches( 'form[data-gtag-event]' ) ) {
			send( form );
		}
	}, true );
}() );
