/**
 * Load-more / infinite scroll for fern-blog-grid query blocks.
 *
 * Progressive enhancement: if the block lacks pagination the script does
 * nothing and the native experience is unchanged.
 */
( function () {
	'use strict';

	const i18n = window.fernLoadMore || {};

	function init() {
		document.querySelectorAll( '[data-fern-loadmore]' ).forEach( setupBlock );
	}

	function setupBlock( block ) {
		if ( block.classList.contains( 'no-fern-loadmore' ) ) {
			return;
		}

		const pagination = block.querySelector( '.wp-block-query-pagination' );
		if ( ! pagination ) {
			return;
		}

		const nextLink = pagination.querySelector( '.wp-block-query-pagination-next' );
		if ( ! nextLink ) {
			return; // Already on the last page — nothing to load.
		}

		// Hide native pagination when JS is active; it remains in the DOM as a
		// no-JS fallback (the theme's .fern-loadmore-active rule hides it via CSS).
		block.classList.add( 'fern-loadmore-active' );

		const btn = document.createElement( 'button' );
		btn.type = 'button';
		btn.className = 'fern-loadmore-btn';
		btn.textContent = i18n.loadMoreText;
		btn.dataset.nextUrl = nextLink.href;
		block.appendChild( btn );

		const status = document.createElement( 'p' );
		status.className = 'screen-reader-text';
		status.setAttribute( 'role', 'status' );
		block.appendChild( status );
		btn._fernStatus = status;

		btn.addEventListener( 'click', function () {
			loadMore( block, btn );
		} );

		// Infinite scroll via IntersectionObserver (200 px look-ahead).
		if ( 'IntersectionObserver' in window ) {
			const observer = new IntersectionObserver(
				function ( entries ) {
					entries.forEach( function ( entry ) {
						if ( entry.isIntersecting ) {
							loadMore( block, btn );
						}
					} );
				},
				{ rootMargin: '0px 0px 200px 0px' }
			);
			observer.observe( btn );
			btn._fernObserver = observer;
		}
	}

	function loadMore( block, btn ) {
		const nextUrl = btn.dataset.nextUrl;
		if ( ! nextUrl || 'true' === btn.getAttribute( 'aria-disabled' ) ) {
			return;
		}

		// aria-disabled keeps keyboard focus on the button; disabled would drop it.
		btn.setAttribute( 'aria-disabled', 'true' );
		btn.textContent = i18n.loadingText;

		fetch( nextUrl )
			.then( function ( res ) {
				if ( ! res.ok ) {
					throw new Error( 'Network response was not ok' );
				}
				return res.text();
			} )
			.then( function ( html ) {
				const doc = new DOMParser().parseFromString( html, 'text/html' );

				// Append new post cards into the existing post template list.
				const newPosts = doc.querySelectorAll( '[data-fern-loadmore] .wp-block-post' );
				const postList = block.querySelector(
					'ul.wp-block-post-template, ol.wp-block-post-template'
				);
				if ( postList && newPosts.length ) {
					newPosts.forEach( function ( post ) {
						postList.appendChild( document.importNode( post, true ) );
					} );
				}

				// Update the next-page URL from the fetched page's pagination.
				const newNextLink = doc.querySelector( '.wp-block-query-pagination-next' );
				if ( newNextLink ) {
					btn.dataset.nextUrl = newNextLink.href;
					btn.removeAttribute( 'aria-disabled' );
					btn.textContent = i18n.loadMoreText;
					btn._fernStatus.textContent = i18n.loadedText.replace( '%d', newPosts.length );
				} else {
					btn.dataset.nextUrl = '';
					btn.textContent = i18n.noMoreText;
					btn._fernStatus.textContent = i18n.noMoreText;
					if ( btn._fernObserver ) {
						btn._fernObserver.disconnect();
					}
				}
			} )
			.catch( function () {
				btn.removeAttribute( 'aria-disabled' );
				btn.textContent = i18n.loadMoreText;
			} );
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
} )();
