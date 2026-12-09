/**
 * Bangla Fashion: add the chosen size/colour of a variable product to the
 * "Order on WhatsApp" message when the button is clicked.
 */
( function () {
	'use strict';

	document.addEventListener( 'click', function ( event ) {
		var button = event.target.closest( '.bf-wa-button' );
		if ( ! button ) {
			return;
		}

		var form = document.querySelector( 'form.variations_form' );
		var message = button.getAttribute( 'data-bf-message' ) || '';
		if ( ! form ) {
			return;
		}

		var choices = [];
		form.querySelectorAll( 'select[name^="attribute_"]' ).forEach( function ( select ) {
			if ( ! select.value ) {
				return;
			}
			var row = select.closest( 'tr' );
			var label = row ? row.querySelector( 'th label, .label label' ) : null;
			var option = select.options[ select.selectedIndex ];
			var name = label ? label.textContent.trim() : select.name.replace( /^attribute_(pa_)?/, '' );
			choices.push( name + ': ' + ( option ? option.textContent.trim() : select.value ) );
		} );

		if ( ! choices.length ) {
			return;
		}

		var href = button.getAttribute( 'href' ) || '';
		var base = href.split( '?' )[ 0 ];
		button.setAttribute( 'href', base + '?text=' + encodeURIComponent( message + '\n' + choices.join( ', ' ) ) );
	} );
} )();
