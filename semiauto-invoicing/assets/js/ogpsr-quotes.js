/* Form of a quote: items, customer and the live preview. The server calculates; this file only shows the result. */
( function ( $ ) {
	'use strict';

	var form = document.getElementById( 'ogpsr-quote-form' );
	if ( ! form ) {
		return;
	}

	var lines = document.getElementById( 'ogpsr-quote-lines' );
	var blank = document.getElementById( 'ogpsr-quote-line' );
	var paper = document.getElementById( 'ogpsr-quote-paper' );
	var open = document.getElementById( 'ogpsr-quote-open' );
	var state = document.getElementById( 'ogpsr-quote-state' );
	var frames = paper.querySelectorAll( 'iframe' );
	var empty = paper.querySelector( '.ogpsr-quote-paper__empty' );
	var next = lines.children.length;
	var shown = 0;
	var timer = 0;
	var isRunning = false;
	var isWaiting = false;
	var isSending = false;
	var lastSent = '';
	var lastUrl = '';

	function read() {
		return new URLSearchParams( new FormData( form ) ).toString();
	}

	var saved = read();

	function post( action, data ) {
		data.set( 'action', action );
		return window.fetch( form.dataset.ajax, { method: 'POST', body: data, credentials: 'same-origin' } ).then( function ( answer ) {
			return answer.json();
		} );
	}

	function getSecurityCode() {
		var data = new FormData();
		data.set( '_wpnonce', form.elements._wpnonce.value );
		return data;
	}

	/* Preview */
	function showPaper( pdf ) {
		var bytes = window.atob( pdf );
		var array = new Uint8Array( bytes.length );
		for ( var i = 0; i < bytes.length; i++ ) {
			array[ i ] = bytes.charCodeAt( i );
		}
		var url = URL.createObjectURL( new Blob( [ array ], { type: 'application/pdf' } ) );
		var old = lastUrl;
		var from = frames[ shown ];
		var to = frames[ 1 - shown ];
		var isDone = false;
		lastUrl = url;
		open.href = url;
		open.hidden = false;
		empty.hidden = true;

		// The new page replaces the old one when it is loaded, so the preview does not flicker.
		function swap() {
			if ( isDone ) {
				return;
			}
			isDone = true;
			to.classList.remove( 'is-next' );
			from.hidden = true;
			if ( old ) {
				URL.revokeObjectURL( old );
			}
		}
		shown = 1 - shown;
		to.classList.add( 'is-next' );
		to.hidden = false;
		to.onload = function () {
			window.setTimeout( swap, 150 );
		};
		to.src = url + '#toolbar=0&navpanes=0&view=FitH';
		window.setTimeout( swap, 1500 );
	}

	function showResult( data ) {
		var rows = document.getElementById( 'ogpsr-quote-rows' );
		var errors = document.getElementById( 'ogpsr-quote-errors' );
		rows.textContent = '';
		( data.rows || [] ).forEach( function ( row ) {
			var name = document.createElement( 'dt' );
			var amount = document.createElement( 'dd' );
			name.textContent = row.label;
			amount.textContent = row.amount;
			rows.append( name, amount );
		} );
		document.getElementById( 'ogpsr-quote-total' ).textContent = data.total || '–';
		errors.textContent = '';
		( data.errors || [] ).forEach( function ( text ) {
			var item = document.createElement( 'li' );
			item.textContent = text;
			errors.append( item );
		} );
		errors.hidden = ! ( data.errors || [] ).length;
		if ( data.pdf ) {
			showPaper( data.pdf );
		} else {
			frames[ 0 ].hidden = true;
			frames[ 1 ].hidden = true;
			open.hidden = true;
			empty.hidden = false;
		}
	}

	function update() {
		var now = read();
		if ( now === lastSent ) {
			return;
		}
		if ( isRunning ) {
			isWaiting = true;
			return;
		}
		isRunning = true;
		lastSent = now;
		state.textContent = form.dataset.working;
		post( 'ogpsr_quote_preview', new FormData( form ) ).then( function ( answer ) {
			if ( ! answer || ! answer.success ) {
				throw new Error( answer && 'string' === typeof answer.data ? answer.data : form.dataset.failed );
			}
			showResult( answer.data );
			state.textContent = form.dataset.ready;
		} ).catch( function ( error ) {
			lastSent = '';
			state.textContent = error instanceof SyntaxError || error instanceof TypeError ? form.dataset.failed : error.message;
		} ).then( function () {
			isRunning = false;
			if ( isWaiting ) {
				isWaiting = false;
				update();
			}
		} );
	}

	function plan() {
		window.clearTimeout( timer );
		timer = window.setTimeout( update, 700 );
	}

	/* Items */
	function addLine( values ) {
		var holder = document.createElement( 'div' );
		holder.innerHTML = blank.innerHTML.replace( /__i__/g, String( next++ ) );
		var line = holder.firstElementChild;
		Object.keys( values ).forEach( function ( key ) {
			var field = line.querySelector( '[data-field="' + key + '"]' );
			if ( field ) {
				field.value = values[ key ];
			}
		} );
		line.classList.toggle( 'is-product', !! values.product );
		line.querySelector( '[data-hint]' ).textContent = values.hint || '';

		// An untouched empty row is used up by the first product.
		var first = lines.children[ 0 ];
		if ( values.product && 1 === lines.children.length && ! first.querySelector( '[data-field="name"]' ).value && ! first.querySelector( '[data-field="price"]' ).value ) {
			first.remove();
		}
		lines.append( line );
		return line;
	}

	document.getElementById( 'ogpsr-quote-own' ).addEventListener( 'click', function () {
		addLine( {} ).querySelector( '[data-field="name"]' ).focus();
	} );

	lines.addEventListener( 'click', function ( event ) {
		var button = event.target.closest( '[data-remove]' );
		if ( button ) {
			button.closest( '.ogpsr-quote-line' ).remove();
			document.getElementById( 'ogpsr-quote-own' ).focus();
			plan();
		}
	} );

	$( '#ogpsr-quote-product' ).on( 'change', function () {
		var select = $( this );
		var id = select.val();
		var message = document.getElementById( 'ogpsr-quote-product-message' );
		if ( ! id ) {
			return;
		}
		message.hidden = true;
		var data = getSecurityCode();
		data.set( 'product', id );
		post( 'ogpsr_quote_product', data ).then( function ( answer ) {
			if ( ! answer.success ) {
				throw new Error( answer.data );
			}
			addLine( answer.data );
			plan();
		} ).catch( function ( error ) {
			message.textContent = error instanceof SyntaxError || error instanceof TypeError ? form.dataset.failed : error.message;
			message.hidden = false;
		} );
		select.val( null ).trigger( 'change.select2' );
	} );

	/* Customer: the search and the details are those of WooCommerce. */
	$( '#ogpsr-quote-customer' ).on( 'change', function () {
		var id = $( this ).val();
		plan();
		if ( ! id ) {
			return;
		}
		var data = new FormData();
		data.set( 'user_id', id );
		data.set( 'security', form.dataset.customer );
		post( 'woocommerce_get_customer_details', data ).then( function ( details ) {
			[ 'billing', 'shipping' ].forEach( function ( group ) {
				var values = details && details[ group ] ? details[ group ] : {};
				if ( 'shipping' === group && ! values.address_1 ) {
					values = {};
				}
				form.querySelectorAll( '[name^="' + group + '["]' ).forEach( function ( field ) {
					var key = field.name.slice( group.length + 1, -1 );
					field.value = values[ key ] || ( 'billing' === group && 'email' === key && details ? details.email || '' : '' );
				} );
			} );
			plan();
		} ).catch( function () {
			state.textContent = form.dataset.failed;
		} );
	} );

	/* Whole form */
	form.addEventListener( 'input', plan );
	form.addEventListener( 'change', plan );
	form.addEventListener( 'keydown', function ( event ) {
		if ( 'Enter' === event.key && 'INPUT' === event.target.tagName ) {
			event.preventDefault();
			update();
		}
	} );
	form.addEventListener( 'submit', function ( event ) {
		if ( isSending ) {
			event.preventDefault(); // Second click.
			return;
		}
		isSending = true;
	} );
	window.addEventListener( 'pageshow', function () {
		isSending = false;
	} );
	window.addEventListener( 'beforeunload', function ( event ) {
		if ( ! isSending && read() !== saved ) {
			event.preventDefault();
			event.returnValue = form.dataset.leave;
		}
	} );

	// A new form is still empty: nothing to show and nothing to complain about.
	if ( form.elements[ 'order' ].value !== '0' || form.querySelector( '[data-field="name"]' ).value ) {
		update();
	}
}( jQuery ) );
