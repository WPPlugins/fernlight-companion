/**
 * Instant search for Fernlight — live post results via WP REST API.
 *
 * Attaches to opted-in .fern-instant-search inputs on the page. Results appear in a
 * floating panel with keyboard navigation (↑ ↓ Enter Escape). Only public
 * posts are searched, so no REST nonce is sent: on a cached page an expired
 * nonce would make WordPress reject the request.
 */
( function () {
	'use strict';

	const cfg = window.fernInstantSearch || {
		restUrl:   '/wp-json/wp/v2/posts',
		noResults: '',
		searching: '',
		searchAria: '',
		searchFailed: '',
	};

	const DEBOUNCE_MS = 280;
	const MIN_CHARS   = 2;
	const MAX_RESULTS = 6;

	function init() {
		document.querySelectorAll( '.fern-instant-search .wp-block-search__input' ).forEach( attachSearch );
	}

	function attachSearch( input ) {
		if ( input.dataset.fernSearch ) {
			return;
		}
		input.dataset.fernSearch = '1';

		const wrapper =
			input.closest( '.wp-block-search__inside-wrapper' ) ||
			input.parentElement;
		wrapper.style.position = 'relative';

		const panel = document.createElement( 'ul' );
		panel.className = 'fern-search-results';
		panel.setAttribute( 'role', 'listbox' );
		panel.setAttribute(
			'aria-label',
			input.getAttribute( 'aria-label' ) || cfg.searchAria
		);
		panel.hidden = true;
		wrapper.appendChild( panel );

		input.setAttribute( 'aria-autocomplete', 'list' );
		input.setAttribute( 'aria-haspopup', 'listbox' );
		input.setAttribute( 'autocomplete', 'off' );

		let timer      = null;
		let activeIdx  = -1;

		input.addEventListener( 'input', function () {
			clearTimeout( timer );
			activeIdx = -1;
			const q = input.value.trim();
			if ( q.length < MIN_CHARS ) {
				closePanel( panel );
				return;
			}
			timer = setTimeout( function () {
				fetchResults( q, panel, input, function () {
					activeIdx = -1;
				} );
			}, DEBOUNCE_MS );
		} );

		input.addEventListener( 'keydown', function ( e ) {
			if ( panel.hidden ) {
				return;
			}
			const items = panel.querySelectorAll( '[role="option"]' );
			if ( 'ArrowDown' === e.key ) {
				e.preventDefault();
				activeIdx = Math.min( activeIdx + 1, items.length - 1 );
				setActive( items, activeIdx, input );
			} else if ( 'ArrowUp' === e.key ) {
				e.preventDefault();
				activeIdx = Math.max( activeIdx - 1, -1 );
				setActive( items, activeIdx, input );
			} else if ( 'Escape' === e.key ) {
				closePanel( panel );
				activeIdx = -1;
			} else if ( 'Enter' === e.key && activeIdx >= 0 && items[ activeIdx ] ) {
				e.preventDefault();
				const link = items[ activeIdx ].querySelector( 'a' );
				if ( link ) {
					window.location.href = link.href;
				}
			}
		} );

		// Close when focus moves outside the widget.
		document.addEventListener( 'click', function ( e ) {
			if ( ! wrapper.contains( e.target ) ) {
				closePanel( panel );
				activeIdx = -1;
			}
		} );
	}

	/**
	 * Turn a rendered title into plain text ("Tom &#038; Jo" becomes "Tom & Jo").
	 *
	 * @param {string} html Rendered title.
	 * @return {string} Plain text.
	 */
	function plainText( html ) {
		return new DOMParser().parseFromString( html, 'text/html' ).body.textContent;
	}

	function fetchResults( q, panel, input, onDone ) {
		panel.innerHTML =
			'<li class="fern-search-status" role="status">' + cfg.searching + '</li>';
		panel.hidden = false;

		// Without pretty permalinks the REST address already has a query string.
		const url = new URL( cfg.restUrl, window.location.href );
		url.searchParams.set( 'search', q );
		url.searchParams.set( 'per_page', MAX_RESULTS );
		url.searchParams.set( '_fields', 'id,link,title' );
		url.searchParams.set( 'orderby', 'relevance' );

		fetch( url, { credentials: 'omit' } )
			.then( function ( res ) {
				if ( ! res.ok ) {
					throw new Error( cfg.searchFailed );
				}
				return res.json();
			} )
			.then( function ( posts ) {
				panel.innerHTML = '';
				if ( ! posts.length ) {
					panel.innerHTML =
						'<li class="fern-search-status fern-search-empty" role="status">' +
						cfg.noResults +
						'</li>';
					if ( onDone ) {
						onDone();
					}
					return;
				}
				posts.forEach( function ( post ) {
					const li = document.createElement( 'li' );
					li.className = 'fern-search-result';
					li.setAttribute( 'role', 'option' );
					li.setAttribute( 'aria-selected', 'false' );
					li.id = 'fern-sr-' + post.id;
					const a = document.createElement( 'a' );
					a.href = post.link;
					a.textContent = plainText( post.title.rendered || '' );
					li.appendChild( a );
					panel.appendChild( li );
				} );
				if ( onDone ) {
					onDone();
				}
			} )
			.catch( function () {
				panel.innerHTML = '';
				panel.hidden = true;
			} );
	}

	function setActive( items, index, input ) {
		items.forEach( function ( item ) {
			item.setAttribute( 'aria-selected', 'false' );
			item.classList.remove( 'is-active' );
		} );
		if ( index >= 0 && items[ index ] ) {
			items[ index ].setAttribute( 'aria-selected', 'true' );
			items[ index ].classList.add( 'is-active' );
			input.setAttribute( 'aria-activedescendant', items[ index ].id );
			items[ index ].scrollIntoView( { block: 'nearest' } );
		} else {
			input.removeAttribute( 'aria-activedescendant' );
		}
	}

	function closePanel( panel ) {
		panel.hidden = true;
		panel.innerHTML = '';
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
} )();
