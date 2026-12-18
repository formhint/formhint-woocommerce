/**
 * Attaches the formhint widget to WooCommerce's address forms: the classic checkout, the block checkout
 * and the address forms in My account.
 *
 * The widget (window.FormHint) is the plugin's own copy, assets/js/formhint-widget.js; it sends its requests
 * to the formhint API named in window.formhintWooCommerce.api.
 *
 * The forms come from the plugin's settings (window.formhintWooCommerce.forms): CSS selectors of each
 * form's fields. A form is attached once its street field is on the page, and attached again when
 * WooCommerce redraws its fields: the block checkout renders them with React, and the classic checkout
 * swaps the state field when the country changes. When the country changes, the form follows it.
 *
 * @package FormHint
 */
( function () {
	'use strict';

	var settings = window.formhintWooCommerce;
	if ( ! settings || ! window.FormHint || typeof window.FormHint.attach !== 'function' ) {
		return;
	}

	var ADDRESS_FIELDS = [ 'number', 'zip', 'city' ];
	var CHECKED_FIELDS = [ 'name', 'firstName', 'lastName', 'company', 'email', 'phone' ];
	var COUNTRY_CODE = /^[a-z]{2}$/i;
	var SCAN_DELAY_MS = 100;

	// The attached forms by id: { attachment, elements, country }.
	var attached = {};
	var timer = null;

	function find( selector ) {
		if ( ! selector ) {
			return null;
		}
		try {
			return document.querySelector( selector );
		} catch ( error ) {
			return null;
		}
	}

	// The block checkout keeps the country in its data store; its country field may be a list whose value is
	// the code or, in older versions, a text box with the country's name.
	function storeCountry( form ) {
		var data = window.wp && window.wp.data;
		if ( ! form.store || ! data || typeof data.select !== 'function' ) {
			return '';
		}
		try {
			var cart = data.select( 'wc/store/cart' );
			var customer = cart && cart.getCustomerData ? cart.getCustomerData() : null;
			var address = customer && ( form.store === 'billing' ? customer.billingAddress : customer.shippingAddress );
			return address && COUNTRY_CODE.test( address.country ) ? address.country.toLowerCase() : '';
		} catch ( error ) {
			return '';
		}
	}

	function countryOf( form ) {
		var field = find( form.country );
		if ( field && COUNTRY_CODE.test( field.value ) ) {
			return field.value.toLowerCase();
		}
		return storeCountry( form ) || settings.country || '';
	}

	// The form's elements on the page now: the street (or, without one, the first checked field) first.
	function elementsOf( form ) {
		var elements = {};
		var names = [ 'street' ].concat( ADDRESS_FIELDS, CHECKED_FIELDS );
		for ( var i = 0; i < names.length; i++ ) {
			var element = find( form[ names[ i ] ] );
			if ( element && element.tagName === 'INPUT' ) {
				elements[ names[ i ] ] = element;
			}
		}
		return elements;
	}

	function sameElements( a, b ) {
		var keys = Object.keys( a );
		if ( keys.length !== Object.keys( b ).length ) {
			return false;
		}
		for ( var i = 0; i < keys.length; i++ ) {
			if ( a[ keys[ i ] ] !== b[ keys[ i ] ] ) {
				return false;
			}
		}
		return true;
	}

	function detach( id ) {
		try {
			attached[ id ].attachment.destroy();
		} catch ( error ) {
			// Already gone with its fields.
		}
		delete attached[ id ];
	}

	function attach( form, elements ) {
		var country = countryOf( form );
		// The widget comes with the plugin, so it is told where the API is; the link under the suggestions
		// shows only when the shop turned it on.
		var options = {
			api: settings.api,
			country: country,
			messages: settings.messages,
			credit: settings.credit === true,
		};
		if ( settings.key ) {
			options.key = settings.key;
		}
		Object.keys( elements ).forEach( function ( name ) {
			options[ name ] = elements[ name ];
		} );
		if ( elements.street && form.state ) {
			// A selector, not an element: it is looked up at each fill, so it follows the swapped field.
			options.state = form.state;
		}
		try {
			attached[ form.id ] = {
				attachment: window.FormHint.attach( options ),
				elements: elements,
				country: country,
			};
		} catch ( error ) {
			window.console.warn( 'formhint: could not attach to ' + form.id, error );
		}
	}

	function scan() {
		timer = null;
		var forms = settings.forms || [];
		for ( var i = 0; i < forms.length; i++ ) {
			var form = forms[ i ];
			var elements = elementsOf( form );
			var entry = attached[ form.id ];
			if ( entry && ! sameElements( entry.elements, elements ) ) {
				detach( form.id );
				entry = null;
			}
			if ( ! Object.keys( elements ).length ) {
				continue;
			}
			if ( ! entry ) {
				attach( form, elements );
				continue;
			}
			var country = countryOf( form );
			if ( country && country !== entry.country ) {
				entry.country = country;
				entry.attachment.setCountry( country );
			}
		}
	}

	function scheduleScan() {
		if ( timer === null ) {
			timer = window.setTimeout( scan, SCAN_DELAY_MS );
		}
	}

	scan();
	new window.MutationObserver( scheduleScan ).observe( document.body, { childList: true, subtree: true } );
	document.addEventListener( 'change', scheduleScan, true );
	// The classic checkout's country list (selectWoo) reports a change through jQuery only.
	if ( window.jQuery ) {
		window.jQuery( document.body ).on( 'change country_to_state_changed', scheduleScan );
	}
}() );
