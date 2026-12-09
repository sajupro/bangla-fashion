/**
 * Bangla Fashion storefront: menu drawer, hero slider, product tabs,
 * promo countdown and copy-code button. No dependencies.
 */
( function () {
	'use strict';

	var reduceMotion = window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;
	var banglaDigits = [ '০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯' ];

	/* Sticky header: compact main row after scrolling past the header.
	 * A bottom margin makes up the lost height, so the page never jumps. */
	var header = document.querySelector( '.bf-header' );
	var stickyRoot = document.documentElement;
	var fullHeight = 0;
	var fitHeader = function () {
		if ( header ) {
			header.style.marginBottom = stickyRoot.classList.contains( 'bf-stuck' ) ? Math.max( 0, fullHeight - header.offsetHeight ) + 'px' : '';
		}
	};
	if ( header ) {
		var topbar = document.querySelector( '.bf-topbar' );
		var limit = 0;
		var measure = function () {
			if ( stickyRoot.classList.contains( 'bf-stuck' ) ) {
				return;
			}
			fullHeight = header.offsetHeight;
			limit = ( topbar ? topbar.offsetHeight : 0 ) + fullHeight;
		};
		var update = function () {
			var y = window.pageYOffset;
			var stuck = stickyRoot.classList.contains( 'bf-stuck' );
			if ( ! stuck && y > limit + 120 ) {
				stickyRoot.classList.add( 'bf-stuck' );
				fitHeader();
			} else if ( stuck && y < limit ) {
				stickyRoot.classList.remove( 'bf-stuck', 'bf-nav-open' );
				fitHeader();
				var btn = document.querySelector( '.bf-menu-toggle' );
				if ( btn ) {
					btn.setAttribute( 'aria-expanded', 'false' );
				}
			}
		};
		measure();
		window.addEventListener( 'resize', measure );
		window.addEventListener( 'scroll', update, { passive: true } );
		update();
	}

	/* Search panel: opens when the header search is focused. */
	var searchPanel = document.getElementById( 'bf-search-panel' );
	var searchBox = document.querySelector( '.bf-header__search' );
	if ( searchPanel && searchBox && window.matchMedia ) {
		var searchClose = searchBox.querySelector( '[data-bf-search-close]' );
		var desktop = window.matchMedia( '(min-width: 901px)' );
		var showSearch = function () {
			if ( ! desktop.matches ) {
				var head = document.querySelector( '.bf-header' );
				if ( head ) {
					document.documentElement.style.setProperty( '--bf-sp-top', Math.max( 0, head.getBoundingClientRect().bottom ) + 'px' );
				}
			}
			searchPanel.hidden = false;
			if ( searchClose ) {
				searchClose.hidden = false;
			}
			document.documentElement.classList.add( 'bf-search-open' );
		};
		var hideSearch = function () {
			searchPanel.hidden = true;
			if ( searchClose ) {
				searchClose.hidden = true;
			}
			document.documentElement.classList.remove( 'bf-search-open' );
		};
		searchBox.addEventListener( 'focusin', showSearch );

		/* Live results while typing. */
		var input = searchBox.querySelector( 'input[type="search"]' );
		var catSelect = searchBox.querySelector( 'select[name="product_cat"]' );
		var clearBtn = searchBox.querySelector( '[data-bf-search-clear]' );
		var live = searchPanel.querySelector( '.bf-search-panel__live' );
		var fallback = searchPanel.querySelector( '.bf-search-panel__default' );
		var endpoint = searchPanel.getAttribute( 'data-bf-endpoint' );
		var timer = null;
		var lastQuery = '';
		var showDefault = function () {
			lastQuery = '';
			if ( live ) {
				live.hidden = true;
				live.innerHTML = '';
			}
			if ( fallback ) {
				fallback.hidden = false;
			}
		};
		var runSearch = function () {
			var q = input.value.trim();
			var key = q + '|' + ( catSelect ? catSelect.value : '' );
			if ( clearBtn ) {
				clearBtn.hidden = '' === input.value;
			}
			if ( q.length < 2 ) {
				showDefault();
				return;
			}
			if ( key === lastQuery || ! endpoint || ! live ) {
				return;
			}
			lastQuery = key;
			var url = endpoint + ( endpoint.indexOf( '?' ) > -1 ? '&' : '?' ) + 'q=' + encodeURIComponent( q ) + ( catSelect && catSelect.value ? '&cat=' + encodeURIComponent( catSelect.value ) : '' );
			searchPanel.classList.add( 'is-loading' );
			fetch( url, { credentials: 'same-origin' } )
				.then( function ( r ) {
					return r.json();
				} )
				.then( function ( data ) {
					if ( key !== lastQuery || ! data || ! data.html ) {
						return;
					}
					live.innerHTML = data.html;
					live.hidden = false;
					if ( fallback ) {
						fallback.hidden = true;
					}
				} )
				.catch( function () {} )
				.then( function () {
					searchPanel.classList.remove( 'is-loading' );
				} );
		};
		if ( input ) {
			input.addEventListener( 'input', function () {
				window.clearTimeout( timer );
				timer = window.setTimeout( runSearch, 250 );
			} );
			if ( catSelect ) {
				catSelect.addEventListener( 'change', runSearch );
			}
			if ( clearBtn ) {
				clearBtn.hidden = '' === input.value;
				clearBtn.addEventListener( 'click', function () {
					input.value = '';
					clearBtn.hidden = true;
					showDefault();
					input.focus();
				} );
			}
		}
		if ( searchClose ) {
			searchClose.addEventListener( 'click', hideSearch );
		}
		document.addEventListener( 'keydown', function ( e ) {
			if ( 'Escape' === e.key && ! searchPanel.hidden ) {
				hideSearch();
			}
		} );
		document.addEventListener( 'click', function ( e ) {
			if ( ! searchPanel.hidden && ! searchPanel.contains( e.target ) && ! searchBox.contains( e.target ) ) {
				hideSearch();
			}
		} );
	}

	/* Other drawers (shop filter): [data-bf-open="id"] opens #id. */
	document.querySelectorAll( '[data-bf-open]' ).forEach( function ( button ) {
		var panel = document.getElementById( button.getAttribute( 'data-bf-open' ) );
		if ( ! panel ) {
			return;
		}
		var shut = function () {
			panel.classList.remove( 'is-open' );
			document.documentElement.classList.remove( 'bf-drawer-open' );
			button.setAttribute( 'aria-expanded', 'false' );
			window.setTimeout( function () {
				panel.hidden = true;
			}, reduceMotion ? 0 : 250 );
			button.focus();
		};
		button.addEventListener( 'click', function () {
			panel.hidden = false;
			document.documentElement.classList.add( 'bf-drawer-open' );
			button.setAttribute( 'aria-expanded', 'true' );
			requestAnimationFrame( function () {
				panel.classList.add( 'is-open' );
				var first = panel.querySelector( 'input, a, button' );
				if ( first ) {
					first.focus();
				}
			} );
		} );
		panel.addEventListener( 'click', function ( e ) {
			if ( e.target.closest( '[data-bf-close]' ) ) {
				shut();
			}
		} );
		document.addEventListener( 'keydown', function ( e ) {
			if ( 'Escape' === e.key && ! panel.hidden ) {
				shut();
			}
		} );
	} );

	/* Price slider: two thumbs kept in step with the number fields. */
	document.querySelectorAll( '[data-bf-price]' ).forEach( function ( box ) {
		var max = parseInt( box.getAttribute( 'data-max' ), 10 ) || 1;
		var range = box.querySelector( '.bf-price__range' );
		var lo = box.querySelector( '[data-bf-range="min"]' );
		var hi = box.querySelector( '[data-bf-range="max"]' );
		var loField = box.querySelector( '[data-bf-field="min"]' );
		var hiField = box.querySelector( '[data-bf-field="max"]' );
		var paint = function () {
			range.style.setProperty( '--bf-lo', ( lo.value / max * 100 ) + '%' );
			range.style.setProperty( '--bf-hi', ( hi.value / max * 100 ) + '%' );
		};
		lo.addEventListener( 'input', function () {
			if ( +lo.value > +hi.value ) {
				lo.value = hi.value;
			}
			loField.value = lo.value;
			paint();
		} );
		hi.addEventListener( 'input', function () {
			if ( +hi.value < +lo.value ) {
				hi.value = lo.value;
			}
			hiField.value = hi.value;
			paint();
		} );
		loField.addEventListener( 'change', function () {
			lo.value = Math.min( +loField.value || 0, +hi.value );
			paint();
		} );
		hiField.addEventListener( 'change', function () {
			hi.value = Math.max( +hiField.value || max, +lo.value );
			paint();
		} );
		paint();
	} );

	/* Filter form: join ticked values into WooCommerce's filter_x=a,b. */
	document.querySelectorAll( '.bf-filter__form' ).forEach( function ( form ) {
		form.addEventListener( 'submit', function () {
			form.querySelectorAll( '[data-bf-join]' ).forEach( function ( group ) {
				var values = [];
				group.querySelectorAll( 'input[type="checkbox"]:checked' ).forEach( function ( box ) {
					values.push( box.value );
				} );
				var field = group.querySelector( 'input[type="hidden"]' );
				field.value = values.join( ',' );
				field.disabled = ! values.length;
			} );
			// Leave out the price range when it covers every price.
			var box = form.querySelector( '[data-bf-price]' );
			if ( box ) {
				var top = box.getAttribute( 'data-max' );
				var loF = box.querySelector( '[data-bf-field="min"]' );
				var hiF = box.querySelector( '[data-bf-field="max"]' );
				loF.disabled = '' === loF.value || '0' === loF.value;
				hiF.disabled = '' === hiF.value || +hiF.value >= +top;
			}
			form.querySelectorAll( 'input[type="range"]' ).forEach( function ( input ) {
				input.disabled = true;
			} );
		} );
	} );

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
		toggle.addEventListener( 'click', function () {
			var root = document.documentElement;
			// Desktop sticky header: show or hide the nav row in place.
			if ( root.classList.contains( 'bf-stuck' ) && window.matchMedia( '(min-width: 901px)' ).matches ) {
				var shown = root.classList.toggle( 'bf-nav-open' );
				toggle.setAttribute( 'aria-expanded', shown ? 'true' : 'false' );
				fitHeader();
				return;
			}
			open();
		} );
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
