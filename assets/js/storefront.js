/**
 * Bangla Fashion storefront: menu drawer, hero slider, product tabs,
 * promo countdown and copy-code button. No dependencies.
 */
( function () {
	'use strict';

	var reduceMotion = window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;
	var banglaDigits = [ '০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯' ];

	/* Menu drawer ------------------------------------------------------ */
	var toggle = document.querySelector( '.bf-menu-toggle' );
	var drawer = document.getElementById( 'bf-drawer' );
	if ( toggle && drawer ) {
		var lastFocus = null;
		var open = function () {
			lastFocus = document.activeElement;
			drawer.hidden = false;
			document.documentElement.classList.add( 'bf-drawer-open' );
			toggle.setAttribute( 'aria-expanded', 'true' );
			requestAnimationFrame( function () {
				drawer.classList.add( 'is-open' );
				var first = drawer.querySelector( 'input, a, button' );
				if ( first ) {
					first.focus();
				}
			} );
		};
		var close = function () {
			drawer.classList.remove( 'is-open' );
			document.documentElement.classList.remove( 'bf-drawer-open' );
			toggle.setAttribute( 'aria-expanded', 'false' );
			window.setTimeout( function () {
				drawer.hidden = true;
			}, reduceMotion ? 0 : 250 );
			if ( lastFocus ) {
				lastFocus.focus();
			}
		};
		toggle.addEventListener( 'click', open );
		drawer.addEventListener( 'click', function ( e ) {
			if ( e.target.closest( '[data-bf-close]' ) ) {
				close();
			}
		} );
		document.addEventListener( 'keydown', function ( e ) {
			if ( 'Escape' === e.key && ! drawer.hidden ) {
				close();
			}
		} );
	}

	/* Hero slider ------------------------------------------------------ */
	document.querySelectorAll( '[data-bf-slider]' ).forEach( function ( slider ) {
		var track = slider.querySelector( '[data-bf-track]' );
		var slides = track ? track.children : [];
		var dots = slider.querySelectorAll( '[data-bf-dot]' );
		if ( slides.length < 2 ) {
			return;
		}
		var current = 0;
		var timer = null;

		var go = function ( index ) {
			current = ( index + slides.length ) % slides.length;
			track.scrollTo( { left: slides[ current ].offsetLeft, behavior: reduceMotion ? 'auto' : 'smooth' } );
		};
		var mark = function () {
			var index = Math.round( track.scrollLeft / Math.max( 1, track.clientWidth ) );
			current = Math.max( 0, Math.min( slides.length - 1, index ) );
			dots.forEach( function ( dot, i ) {
				dot.setAttribute( 'aria-current', i === current ? 'true' : 'false' );
			} );
		};
		var stop = function () {
			window.clearInterval( timer );
			timer = null;
		};
		var start = function () {
			if ( reduceMotion || timer ) {
				return;
			}
			timer = window.setInterval( function () {
				go( current + 1 );
			}, 6000 );
		};

		track.addEventListener( 'scroll', function () {
			window.requestAnimationFrame( mark );
		}, { passive: true } );
		slider.addEventListener( 'click', function ( e ) {
			if ( e.target.closest( '[data-bf-prev]' ) ) {
				stop();
				go( current - 1 );
			} else if ( e.target.closest( '[data-bf-next]' ) ) {
				stop();
				go( current + 1 );
			} else if ( e.target.closest( '[data-bf-dot]' ) ) {
				stop();
				go( parseInt( e.target.closest( '[data-bf-dot]' ).getAttribute( 'data-bf-dot' ), 10 ) );
			}
		} );
		slider.addEventListener( 'mouseenter', stop );
		slider.addEventListener( 'focusin', stop );
		slider.addEventListener( 'touchstart', stop, { passive: true } );
		start();
	} );

	/* Product tabs ----------------------------------------------------- */
	document.querySelectorAll( '[data-bf-tabs]' ).forEach( function ( list ) {
		var tabs = Array.prototype.slice.call( list.querySelectorAll( '[role="tab"]' ) );
		var select = function ( tab ) {
			tabs.forEach( function ( t ) {
				var on = t === tab;
				t.setAttribute( 'aria-selected', on ? 'true' : 'false' );
				t.tabIndex = on ? 0 : -1;
				var panel = document.getElementById( t.getAttribute( 'aria-controls' ) );
				if ( panel ) {
					panel.hidden = ! on;
				}
			} );
		};
		list.addEventListener( 'click', function ( e ) {
			var tab = e.target.closest( '[role="tab"]' );
			if ( tab ) {
				select( tab );
			}
		} );
		list.addEventListener( 'keydown', function ( e ) {
			var i = tabs.indexOf( document.activeElement );
			if ( i < 0 ) {
				return;
			}
			var next = null;
			if ( 'ArrowRight' === e.key ) {
				next = tabs[ ( i + 1 ) % tabs.length ];
			} else if ( 'ArrowLeft' === e.key ) {
				next = tabs[ ( i - 1 + tabs.length ) % tabs.length ];
			} else if ( 'Home' === e.key ) {
				next = tabs[ 0 ];
			} else if ( 'End' === e.key ) {
				next = tabs[ tabs.length - 1 ];
			}
			if ( next ) {
				e.preventDefault();
				select( next );
				next.focus();
			}
		} );
	} );

	/* Promo countdown -------------------------------------------------- */
	document.querySelectorAll( '[data-bf-countdown]' ).forEach( function ( box ) {
		var end = parseInt( box.getAttribute( 'data-bf-countdown' ), 10 ) * 1000;
		var bangla = '1' === box.getAttribute( 'data-bf-bangla' );
		var nums = {};
		box.querySelectorAll( '[data-bf-unit]' ).forEach( function ( el ) {
			nums[ el.getAttribute( 'data-bf-unit' ) ] = el;
		} );
		var pad = function ( n ) {
			var s = ( n < 10 ? '0' : '' ) + n;
			return bangla ? s.replace( /\d/g, function ( d ) {
				return banglaDigits[ d ];
			} ) : s;
		};
		var tick = function () {
			var left = Math.max( 0, Math.floor( ( end - Date.now() ) / 1000 ) );
			nums.d.textContent = pad( Math.floor( left / 86400 ) );
			nums.h.textContent = pad( Math.floor( ( left % 86400 ) / 3600 ) );
			nums.m.textContent = pad( Math.floor( ( left % 3600 ) / 60 ) );
			nums.s.textContent = pad( left % 60 );
			if ( ! left ) {
				window.clearInterval( timer );
			}
		};
		var timer = window.setInterval( tick, 1000 );
		tick();
	} );

	/* Copy promo code -------------------------------------------------- */
	document.querySelectorAll( '[data-bf-copy]' ).forEach( function ( button ) {
		button.addEventListener( 'click', function () {
			var code = button.getAttribute( 'data-bf-copy' );
			var status = button.querySelector( '.bf-code__status' );
			var done = function () {
				if ( status ) {
					status.textContent = ( window.bfStorefront && window.bfStorefront.copied ) || 'Copied';
					window.setTimeout( function () {
						status.textContent = '';
					}, 2000 );
				}
			};
			if ( navigator.clipboard && navigator.clipboard.writeText ) {
				navigator.clipboard.writeText( code ).then( done );
			}
		} );
	} );
}() );
