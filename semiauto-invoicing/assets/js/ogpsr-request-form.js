/**
 * Form "Request a quote": robot check, products, problems next to their fields, sending without a new page.
 *
 * Other scripts can listen: document.addEventListener( 'ogpsr_request_sent', function ( event ) { event.detail.form } ).
 */
( function () {
	'use strict';

	/* SHA-256 of a short text (FIPS 180-4). The one of the browser is missing on pages without https. */
	var K = [];
	var H = [];
	( function () {
		for ( var n = 2; K.length < 64; n++ ) {
			var isPrime = true;
			for ( var i = 2; i * i <= n; i++ ) {
				isPrime = isPrime && 0 !== n % i;
			}
			if ( isPrime ) {
				if ( H.length < 8 ) {
					H.push( ( Math.pow( n, 1 / 2 ) % 1 ) * 4294967296 | 0 );
				}
				K.push( ( Math.pow( n, 1 / 3 ) % 1 ) * 4294967296 | 0 );
			}
		}
	}() );
	function sha256( text ) {
		var words = [];
		var h     = H.slice();
		var w     = [];
		var bits  = text.length * 8;
		for ( var i = 0; i <= text.length; i++ ) {
			words[ i >> 2 ] |= ( i < text.length ? text.charCodeAt( i ) : 128 ) << ( 24 - ( i % 4 ) * 8 );
		}
		words[ ( ( text.length + 8 >> 6 ) << 4 ) + 15 ] = bits;
		for ( var block = 0; block < words.length; block += 16 ) {
			var s = h.slice();
			for ( var t = 0; t < 64; t++ ) {
				if ( t < 16 ) {
					w[ t ] = words[ block + t ] | 0;
				} else {
					var x  = w[ t - 15 ];
					var y  = w[ t - 2 ];
					w[ t ] = w[ t - 16 ] + ( ( x >>> 7 | x << 25 ) ^ ( x >>> 18 | x << 14 ) ^ x >>> 3 ) + w[ t - 7 ] + ( ( y >>> 17 | y << 15 ) ^ ( y >>> 19 | y << 13 ) ^ y >>> 10 ) | 0;
				}
				var e  = s[ 4 ];
				var a  = s[ 0 ];
				var t1 = s[ 7 ] + ( ( e >>> 6 | e << 26 ) ^ ( e >>> 11 | e << 21 ) ^ ( e >>> 25 | e << 7 ) ) + ( ( e & s[ 5 ] ) ^ ( ~e & s[ 6 ] ) ) + K[ t ] + w[ t ] | 0;
				var t2 = ( ( a >>> 2 | a << 30 ) ^ ( a >>> 13 | a << 19 ) ^ ( a >>> 22 | a << 10 ) ) + ( ( a & s[ 1 ] ) ^ ( a & s[ 2 ] ) ^ ( s[ 1 ] & s[ 2 ] ) ) | 0;
				s      = [ t1 + t2 | 0, a, s[ 1 ], s[ 2 ], s[ 3 ] + t1 | 0, e, s[ 5 ], s[ 6 ] ];
			}
			for ( var j = 0; j < 8; j++ ) {
				h[ j ] = h[ j ] + s[ j ] | 0;
			}
		}
		return h.map( function ( part ) {
			return ( '00000000' + ( part >>> 0 ).toString( 16 ) ).slice( -8 );
		} ).join( '' );
	}

	/* Counts up until the hash fits, in small parts, so that typing stays smooth. */
	function solve( task ) {
		return new Promise( function ( resolve, reject ) {
			var number = 0;
			( function next() {
				var until = Date.now() + 12;
				while ( Date.now() < until ) {
					for ( var i = 0; i < 50; i++, number++ ) {
						if ( number > task.most ) {
							reject( new Error( 'unsolved' ) );
							return;
						}
						if ( sha256( task.salt + '.' + number ) === task.hash ) {
							resolve( number );
							return;
						}
					}
				}
				window.setTimeout( next, 0 );
			}() );
		} );
	}

	function post( form, action, data ) {
		data.append( 'action', 'ogpsr_request_' + action );
		data.append( 'form', form.dataset.form );
		return window.fetch( form.dataset.ajax, { method: 'POST', body: data, credentials: 'same-origin' } ).then( function ( response ) {
			return response.json();
		} );
	}

	/* Fetches and solves a task once; a new one only when the old one was refused or is old. */
	function prepare( form, isNew ) {
		var state = form.ogpsr;
		if ( ! form.dataset.ajax ) {
			return Promise.reject( new Error( 'preview' ) );
		}
		if ( ! state.task || isNew || Date.now() - state.since > 6000000 ) {
			state.since = Date.now();
			state.task  = post( form, 'start', new FormData() ).then( function ( answer ) {
				var ready = Date.now() + ( answer.data.wait + 1 ) * 1000;
				return solve( answer.data ).then( function ( number ) {
					return { salt: answer.data.salt, hash: answer.data.hash, sign: answer.data.sign, number: number, ready: ready };
				} );
			} );
			state.task.catch( function () {
				state.task = null;
			} );
		}
		return state.task;
	}

	function getField( form, id ) {
		return Array.prototype.filter.call( form.querySelectorAll( '[data-field]' ), function ( field ) {
			return field.dataset.field === id;
		} )[ 0 ];
	}

	function setError( field, text ) {
		var place = field.querySelector( '.ogpsr-rf__error' );
		field.classList.toggle( 'has-error', '' !== text );
		Array.prototype.forEach.call( field.querySelectorAll( 'input, select, textarea' ), function ( input ) {
			if ( '' !== text ) {
				input.setAttribute( 'aria-invalid', 'true' );
			} else {
				input.removeAttribute( 'aria-invalid' );
			}
		} );
		if ( place ) {
			place.textContent = text;
		}
	}

	function showProblem( form, text ) {
		var place         = form.querySelector( '.ogpsr-rf__problem' );
		place.textContent = text;
		place.hidden      = '' === text;
	}

	function focusFirst( form ) {
		var input = form.querySelector( '.has-error input:not([type="hidden"]), .has-error select, .has-error textarea' );
		if ( input ) {
			input.focus();
		} else {
			form.querySelector( '.ogpsr-rf__problem' ).focus();
		}
	}

	/* What the browser can check at once: required fields. Everything else is checked by the shop. */
	function check( form ) {
		var isComplete = true;
		Array.prototype.forEach.call( form.querySelectorAll( '[data-field]' ), function ( field ) {
			var inputs = field.querySelectorAll( '[required]' );
			var isFine = field.hidden || 0 === inputs.length || Array.prototype.some.call( inputs, function ( input ) {
				return 'checkbox' === input.type || 'radio' === input.type ? input.checked : '' !== input.value.trim();
			} );
			setError( field, isFine ? '' : form.dataset.empty );
			isComplete = isComplete && isFine;
		} );
		return isComplete;
	}

	function transmit( form, isAgain ) {
		return prepare( form, isAgain ).then( function ( task ) {
			return new Promise( function ( resolve ) {
				window.setTimeout( function () {
					resolve( task );
				}, Math.max( 0, task.ready - Date.now() ) );
			} );
		} ).then( function ( task ) {
			var data = new FormData( form );
			[ 'salt', 'hash', 'sign', 'number' ].forEach( function ( key ) {
				data.append( 'check[' + key + ']', task[ key ] );
			} );
			return post( form, 'send', data );
		} ).then( function ( answer ) {
			return ! answer.success && answer.data && 'again' === answer.data.code && ! isAgain ? transmit( form, true ) : answer;
		} );
	}

	function send( form ) {
		var button = form.querySelector( '.ogpsr-rf__send' );
		var label  = button.textContent;
		if ( form.ogpsr.isBusy || ! form.dataset.ajax ) {
			return; // Being sent, or only a preview.
		}
		showProblem( form, '' );
		if ( ! check( form ) ) {
			showProblem( form, form.dataset.check );
			focusFirst( form );
			return;
		}
		form.ogpsr.isBusy  = true;
		button.textContent = form.dataset.sending;
		button.setAttribute( 'aria-disabled', 'true' );
		transmit( form, false ).then( function ( answer ) {
			var done = form.parentNode.querySelector( '.ogpsr-rf__done' );
			if ( answer.success ) {
				done.textContent = answer.data.text;
				done.hidden      = false;
				form.hidden      = true;
				done.focus();
				document.dispatchEvent( new CustomEvent( 'ogpsr_request_sent', { detail: { form: form.dataset.form } } ) );
				return;
			}
			Object.keys( answer.data.fields ).forEach( function ( id ) {
				var field = getField( form, id );
				if ( field ) {
					setError( field, answer.data.fields[ id ] );
				}
			} );
			showProblem( form, answer.data.text );
			focusFirst( form );
		} ).catch( function () {
			showProblem( form, form.dataset.failed );
			focusFirst( form );
		} ).then( function () {
			form.ogpsr.isBusy  = false;
			button.textContent = label;
			button.removeAttribute( 'aria-disabled' );
		} );
	}

	/* Products: suggestions while typing, more lines, and the variation chosen on a product page. */
	function connectProducts( box, form ) {
		var known = {};
		var next  = box.querySelectorAll( '.ogpsr-rf__product' ).length;
		var timer = 0;

		function suggest( text ) {
			var data = new FormData();
			data.append( 'text', text );
			post( form, 'products', data ).then( function ( answer ) {
				var list         = box.querySelector( 'datalist' );
				list.textContent = '';
				answer.data.forEach( function ( product ) {
					var option           = document.createElement( 'option' );
					option.value         = product.name;
					known[ product.name ] = product.id;
					list.appendChild( option );
				} );
				Array.prototype.forEach.call( box.querySelectorAll( '.ogpsr-rf__pick' ), match );
			} ).catch( function () {} ); // Without suggestions the name is sent as text.
		}

		function match( input ) {
			var id = input.parentNode.querySelector( '[type="hidden"]' );
			if ( input.value !== input.defaultValue || '0' === id.defaultValue ) {
				id.value = known[ input.value ] || 0;
			} else {
				id.value = id.dataset.variation || id.defaultValue;
			}
		}

		box.addEventListener( 'input', function ( event ) {
			if ( ! event.target.classList.contains( 'ogpsr-rf__pick' ) ) {
				return;
			}
			match( event.target );
			window.clearTimeout( timer );
			if ( form.dataset.ajax && event.target.value.trim().length > 1 && ! known[ event.target.value ] ) {
				timer = window.setTimeout( suggest, 300, event.target.value.trim() );
			}
		} );
		box.addEventListener( 'click', function ( event ) {
			var lines = box.querySelectorAll( '.ogpsr-rf__product' );
			var line  = null;
			if ( event.target.closest( '.ogpsr-rf__add' ) && lines.length < parseInt( box.dataset.max, 10 ) ) {
				line = box.querySelector( 'template' ).content.firstElementChild.cloneNode( true );
				Array.prototype.forEach.call( line.querySelectorAll( '[name], [id]' ), function ( input ) {
					input.name = input.name.replace( '__row__', next );
					input.id   = input.id.replace( '__row__', next );
				} );
				next++;
				lines[ lines.length - 1 ].after( line );
				line.querySelector( '.ogpsr-rf__pick' ).focus();
			} else if ( event.target.closest( '.ogpsr-rf__remove' ) && lines.length > 1 ) {
				event.target.closest( '.ogpsr-rf__product' ).remove();
				box.querySelector( '.ogpsr-rf__pick' ).focus();
			}
		} );
		if ( window.jQuery && form.elements.about ) {
			var setVariation = function ( id ) {
				var input = box.querySelector( '.ogpsr-rf__pick' );
				input.parentNode.querySelector( '[type="hidden"]' ).dataset.variation = id;
				match( input );
			};
			window.jQuery( document.body ).on( 'found_variation', '.variations_form', function ( event, variation ) {
				setVariation( variation.variation_id );
			} ).on( 'reset_data', '.variations_form', function () {
				setVariation( '' );
			} );
		}
	}

	function start( form ) {
		if ( form.ogpsr ) {
			return;
		}
		form.ogpsr = { task: null, isBusy: false, since: 0 };
		form.addEventListener( 'focusin', function () {
			prepare( form, false ).catch( function () {} ); // Tried again when the form is sent.
		} );
		form.addEventListener( 'submit', function ( event ) {
			event.preventDefault();
			send( form );
		} );
		form.addEventListener( 'input', function ( event ) {
			var field = event.target.closest( '.has-error' );
			if ( field ) {
				setError( field, '' );
			}
		} );
		Array.prototype.forEach.call( form.querySelectorAll( '.ogpsr-rf__products' ), function ( box ) {
			connectProducts( box, form );
		} );
	}

	function startAll() {
		Array.prototype.forEach.call( document.querySelectorAll( '.ogpsr-rf__form' ), start );
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', startAll );
	} else {
		startAll();
	}
	// Forms that arrive later, for example in a pop-up of a page builder.
	document.addEventListener( 'focusin', function ( event ) {
		var form = event.target.closest( '.ogpsr-rf__form' );
		if ( form && ! form.ogpsr ) {
			start( form );
			prepare( form, false ).catch( function () {} );
		}
	} );
}() );
