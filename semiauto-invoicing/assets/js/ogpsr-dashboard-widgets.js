/* Widgets on the WordPress dashboard: each one loads its figures when it is first seen. A hidden or closed widget loads nothing. */
( function () {
	'use strict';

	function load( box, isRefresh ) {
		var data = new URLSearchParams( {
			action: 'ogpsr_dashboard_widget',
			widget: box.dataset.widget,
			nonce: box.dataset.nonce
		} );
		if ( box.classList.contains( 'is-loading' ) ) {
			return;
		}
		if ( isRefresh ) {
			data.set( 'refresh', '1' );
		}
		box.classList.add( 'is-loading' );
		box.setAttribute( 'aria-busy', 'true' );
		window.fetch( window.ajaxurl, { method: 'POST', credentials: 'same-origin', body: data } )
			.then( function ( answer ) {
				return answer.json();
			} )
			.then( function ( answer ) {
				if ( ! answer || ! answer.success ) {
					throw new Error();
				}
				box.innerHTML = answer.data.html;
				if ( isRefresh ) {
					box.querySelector( '.ogpsr-dw-refresh' ).focus();
				}
			} )
			.catch( function () {
				var text = document.createElement( 'p' );
				var button = document.createElement( 'button' );
				text.className = 'ogpsr-dw-wait';
				text.textContent = box.dataset.error + ' ';
				button.type = 'button';
				button.className = 'button-link ogpsr-dw-refresh';
				button.textContent = box.dataset.retry;
				text.appendChild( button );
				box.replaceChildren( text );
			} )
			.finally( function () {
				box.classList.remove( 'is-loading' );
				box.removeAttribute( 'aria-busy' );
			} );
	}

	var watcher = new window.IntersectionObserver( function ( entries ) {
		entries.forEach( function ( entry ) {
			if ( entry.isIntersecting ) {
				watcher.unobserve( entry.target );
				load( entry.target, false );
			}
		} );
	} );

	document.querySelectorAll( '.ogpsr-dw' ).forEach( function ( box ) {
		watcher.observe( box );
		box.addEventListener( 'click', function ( event ) {
			if ( event.target.closest( '.ogpsr-dw-refresh' ) ) {
				load( box, true );
			}
		} );
	} );
}() );
