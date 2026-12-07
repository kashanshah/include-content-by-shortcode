( function () {
	'use strict';

	// Copy buttons next to shortcodes.
	document.addEventListener( 'click', function ( event ) {
		var button = event.target.closest( '.icbscbks-copy__btn' );
		if ( ! button ) {
			return;
		}
		var input = button.parentNode.querySelector( '.icbscbks-copy__input' );
		var label = button.textContent;
		var done = function () {
			button.textContent = button.getAttribute( 'data-copied' ) || label;
			setTimeout( function () {
				button.textContent = label;
			}, 1500 );
		};

		if ( navigator.clipboard && window.isSecureContext ) {
			navigator.clipboard.writeText( input.value ).then( done );
		} else {
			input.select();
			document.execCommand( 'copy' );
			done();
		}
	} );

	document.addEventListener( 'focusin', function ( event ) {
		if ( event.target.classList && event.target.classList.contains( 'icbscbks-copy__input' ) ) {
			event.target.select();
		}
	} );

	// Syntax highlighting for the CSS and JS boxes. Waits for the page so wp.codeEditor has loaded.
	function initCodeEditors() {
		var settings = window.icbscbksCodeEditor;
		if ( ! settings || ! window.wp || ! wp.codeEditor ) {
			return;
		}
		var boxes = { icbscbks_mb_css_field: settings.css, icbscbks_mb_js_field: settings.js };
		Object.keys( boxes ).forEach( function ( id ) {
			var textarea = document.getElementById( id );
			if ( textarea && boxes[ id ] && ! textarea.readOnly ) {
				wp.codeEditor.initialize( textarea, boxes[ id ] );
			}
		} );
	}
	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', initCodeEditors );
	} else {
		initCodeEditors();
	}
} )();
