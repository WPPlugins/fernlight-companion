( function () {
	'use strict';

	/**
	 * Initialise one tabs widget.
	 *
	 * @param {HTMLElement} root Element with [data-fern-tabs].
	 */
	function initTabs( root ) {
		var buttons = Array.prototype.slice.call( root.querySelectorAll( '.fern-tabs__btn' ) );
		var panels  = Array.prototype.slice.call( root.querySelectorAll( '.fern-tabs__panel' ) );

		if ( ! buttons.length || buttons.length !== panels.length ) return;
		panels.forEach( function ( panel ) {
			panel.setAttribute( 'role', 'tabpanel' );
			var label = panel.getAttribute( 'data-tab-label' );
			if ( label ) panel.setAttribute( 'aria-labelledby', label );
			panel.setAttribute( 'tabindex', '0' );
			var heading = panel.querySelector( '.fern-tabs__fallback-label' );
			if ( heading ) heading.hidden = true;
		} );
		root.querySelector( '.fern-tabs__nav' ).hidden = false;

		function activate( index ) {
			buttons.forEach( function ( btn, i ) {
				var active = ( i === index );
				btn.classList.toggle( 'is-active', active );
				btn.setAttribute( 'aria-selected', active ? 'true' : 'false' );
				btn.setAttribute( 'tabindex', active ? '0' : '-1' );
			} );
			panels.forEach( function ( panel, i ) {
				var active = ( i === index );
				panel.classList.toggle( 'is-active', active );
				if ( active ) {
					panel.removeAttribute( 'hidden' );
				} else {
					panel.setAttribute( 'hidden', '' );
				}
			} );
		}

		activate( Math.max( 0, Math.min( Number( root.getAttribute( 'data-fern-tabs' ) ) || 0, buttons.length - 1 ) ) );

		buttons.forEach( function ( btn, i ) {
			btn.addEventListener( 'click', function () {
				activate( i );
				btn.focus();
			} );

			// Arrow-key navigation (ARIA tabs pattern).
			btn.addEventListener( 'keydown', function ( e ) {
				var dir = 0;
				if ( e.key === 'ArrowRight' || e.key === 'ArrowDown' ) dir = 1;
				if ( e.key === 'ArrowLeft'  || e.key === 'ArrowUp'   ) dir = -1;
				if ( e.key === 'Home' ) { e.preventDefault(); activate( 0 ); buttons[0].focus(); return; }
				if ( e.key === 'End'  ) {
					e.preventDefault();
					var last = buttons.length - 1;
					activate( last );
					buttons[ last ].focus();
					return;
				}
				if ( ! dir ) return;
				e.preventDefault();
				var next = ( i + dir + buttons.length ) % buttons.length;
				activate( next );
				buttons[ next ].focus();
			} );
		} );
	}

	document.querySelectorAll( '[data-fern-tabs]' ).forEach( initTabs );
} )();
