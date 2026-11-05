( function () {
	'use strict';

	const STORAGE_KEY = 'fernlight_archive_layout';
	const LAYOUTS = [ 'grid', 'list', 'masonry' ];

	function applyLayout( container, layout ) {
		LAYOUTS.forEach( function ( l ) {
			container.classList.remove( 'is-switcher-' + l );
		} );
		if ( layout !== 'grid' ) {
			container.classList.add( 'is-switcher-' + layout );
		}
	}

	function updateButtons( toolbar, layout ) {
		toolbar.querySelectorAll( '[data-layout]' ).forEach( function ( btn ) {
			const active = btn.dataset.layout === layout;
			btn.setAttribute( 'aria-pressed', active ? 'true' : 'false' );
			btn.classList.toggle( 'is-active', active );
		} );
	}

	function init() {
		document.querySelectorAll( '.fern-blog-grid' ).forEach( function ( container ) {
			const toolbar = container.querySelector( '.fern-layout-switcher' );
			if ( ! toolbar ) { return; }

			let saved = 'grid';
			try { saved = localStorage.getItem( STORAGE_KEY ) || 'grid'; } catch { /* Storage may be blocked. */ }
			if ( ! LAYOUTS.includes( saved ) ) { saved = 'grid'; }

			applyLayout( container, saved );
			updateButtons( toolbar, saved );
			toolbar.hidden = false;

			toolbar.addEventListener( 'click', function ( e ) {
				const btn = e.target.closest( '[data-layout]' );
				if ( ! btn ) { return; }
				const layout = btn.dataset.layout;
				applyLayout( container, layout );
				updateButtons( toolbar, layout );
				try { localStorage.setItem( STORAGE_KEY, layout ); } catch { /* ignore private-browsing quota errors */ }
			} );
		} );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
}() );
