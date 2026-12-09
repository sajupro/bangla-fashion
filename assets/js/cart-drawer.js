/**
 * Bangla Fashion cart drawer: the header cart icon opens the drawer;
 * quantity, remove, coupon and order note update it in place.
 */
( function () {
	'use strict';

	var drawer = document.getElementById( 'bf-cart' );
	if ( ! drawer || ! window.bfCart ) {
		return;
	}
	var reduceMotion = window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;
	var root = document.documentElement;
	var lastFocus = null;
	var openTab = '';

	var open = function () {
		if ( ! drawer.hidden ) {
			return;
		}
		lastFocus = document.activeElement;
		drawer.hidden = false;
		root.classList.add( 'bf-drawer-open' );
		requestAnimationFrame( function () {
			drawer.classList.add( 'is-open' );
			var close = drawer.querySelector( '[data-bf-cart-close].bf-icon-button' );
			if ( close ) {
				close.focus();
			}
		} );
	};
	var close = function () {
		drawer.classList.remove( 'is-open' );
		root.classList.remove( 'bf-drawer-open' );
		window.setTimeout( function () {
			drawer.hidden = true;
		}, reduceMotion ? 0 : 250 );
		if ( lastFocus ) {
			lastFocus.focus();
		}
	};

	document.addEventListener( 'click', function ( e ) {
		var cartLink = e.target.closest( '.bf-header .bf-cart' );
		if ( cartLink ) {
			e.preventDefault();
			open();
		}
	} );
	document.addEventListener( 'keydown', function ( e ) {
		if ( 'Escape' === e.key && ! drawer.hidden ) {
			close();
		}
	} );
	if ( window.jQuery ) {
		window.jQuery( document.body ).on( 'added_to_cart', open );
		window.jQuery( document.body ).on( 'wc_fragments_loaded wc_fragments_refreshed', restoreTab );
	}

	function restoreTab() {
		if ( ! openTab ) {
			return;
		}
		var tab = drawer.querySelector( '[data-bf-tab="' + openTab + '"]' );
		var pane = drawer.querySelector( '[data-bf-pane="' + openTab + '"]' );
		if ( tab && pane ) {
			tab.setAttribute( 'aria-expanded', 'true' );
			pane.hidden = false;
		}
	}

	var applyFragments = function ( data ) {
		if ( ! data || ! data.fragments ) {
			return;
		}
		Object.keys( data.fragments ).forEach( function ( selector ) {
			document.querySelectorAll( selector ).forEach( function ( el ) {
				var wrap = document.createElement( 'div' );
				wrap.innerHTML = data.fragments[ selector ];
				if ( wrap.firstElementChild ) {
					el.replaceWith( wrap.firstElementChild );
				}
			} );
		} );
		restoreTab();
		if ( window.jQuery ) {
			window.jQuery( document.body ).trigger( 'wc_fragments_refreshed' );
		}
	};

	var send = function ( action, fields ) {
		var body = new FormData();
		body.append( 'action', action );
		body.append( 'nonce', window.bfCart.nonce );
		Object.keys( fields ).forEach( function ( key ) {
			body.append( key, fields[ key ] );
		} );
		drawer.classList.add( 'is-busy' );
		return fetch( window.bfCart.ajax, { method: 'POST', credentials: 'same-origin', body: body } )
			.then( function ( r ) {
				return r.json();
			} )
			.then( applyFragments )
			.catch( function () {} )
			.then( function () {
				drawer.classList.remove( 'is-busy' );
			} );
	};

	drawer.addEventListener( 'click', function ( e ) {
		var t = e.target;
		if ( t.closest( '[data-bf-cart-close]' ) ) {
			close();
			return;
		}
		var item = t.closest( '.bf-cart__item' );
		var step = t.closest( '[data-bf-qty]' );
		if ( item && step ) {
			var qty = parseInt( item.getAttribute( 'data-qty' ), 10 ) + parseInt( step.getAttribute( 'data-bf-qty' ), 10 );
			send( 'bf_cart_qty', { key: item.getAttribute( 'data-key' ), qty: Math.max( 0, qty ) } );
			return;
		}
		if ( item && t.closest( '[data-bf-remove]' ) ) {
			send( 'bf_cart_qty', { key: item.getAttribute( 'data-key' ), qty: 0 } );
			return;
		}
		var tab = t.closest( '[data-bf-tab]' );
		if ( tab ) {
			var name = tab.getAttribute( 'data-bf-tab' );
			var wasOpen = 'true' === tab.getAttribute( 'aria-expanded' );
			drawer.querySelectorAll( '[data-bf-tab]' ).forEach( function ( b ) {
				b.setAttribute( 'aria-expanded', 'false' );
			} );
			drawer.querySelectorAll( '[data-bf-pane]' ).forEach( function ( p ) {
				p.hidden = true;
			} );
			openTab = wasOpen ? '' : name;
			restoreTab();
			return;
		}
		if ( t.closest( '[data-bf-note]' ) ) {
			var note = drawer.querySelector( '#bf-cart-note' );
			send( 'bf_cart_note', { note: note ? note.value : '' } );
			return;
		}
		if ( t.closest( '[data-bf-coupon]' ) ) {
			var code = drawer.querySelector( '#bf-cart-coupon' );
			if ( code && code.value.trim() ) {
				send( 'bf_cart_coupon', { code: code.value.trim() } );
			}
			return;
		}
		var removeCoupon = t.closest( '[data-bf-coupon-remove]' );
		if ( removeCoupon ) {
			send( 'bf_cart_coupon', { code: removeCoupon.getAttribute( 'data-bf-coupon-remove' ), remove: 1 } );
		}
	} );
}() );
