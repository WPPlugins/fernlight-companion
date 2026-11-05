( function () {
	'use strict';

	document.addEventListener( 'DOMContentLoaded', function () {
		const status = document.getElementById( 'fern-variation-status' );
		const config = window.fernlightWizard || {};

		function setActiveSwatch( activeBtnOrNull ) {
			document.querySelectorAll( '#fern-variation-swatches .fern-gs-swatch' ).forEach( function ( btn ) {
				const isActive = btn === activeBtnOrNull;
				let checkEl = btn.querySelector( '.fern-gs-swatch-check' );

				btn.classList.toggle( 'fern-gs-swatch--active', isActive );
				btn.setAttribute( 'aria-pressed', isActive ? 'true' : 'false' );

				if ( isActive && ! checkEl ) {
					checkEl = document.createElement( 'span' );
					checkEl.className = 'fern-gs-swatch-check';
					checkEl.setAttribute( 'aria-label', config.activeLabel || '' );
					checkEl.innerHTML = '&#10003;';
					btn.appendChild( checkEl );
				} else if ( ! isActive && checkEl ) {
					checkEl.remove();
				}
			} );
		}

		document.querySelectorAll( '#fern-variation-swatches .fern-gs-swatch' ).forEach( function ( btn ) {
			btn.addEventListener( 'click', function () {
				if ( ! status || ! config.ajaxUrl || ! config.nonce ) {
					return;
				}

				const data = new FormData();

				status.style.color = '#50575e';
				status.textContent = config.applyingText || '';

				document.querySelectorAll( '#fern-variation-swatches .fern-gs-swatch' ).forEach( function ( swatch ) {
					swatch.disabled = true;
				} );

				data.append( 'action', 'fernlight_apply_variation' );
				data.append( 'nonce', config.nonce );
				data.append( 'variation', btn.dataset.variation );

				fetch( config.ajaxUrl, { method: 'POST', body: data } )
					.then( function ( response ) {
						return response.json();
					} )
					.then( function ( result ) {
						if ( result.success ) {
							status.style.color = '#2c4a5a';
							status.textContent = config.successText || '';
							setActiveSwatch( btn );
						} else {
							status.style.color = '#d63638';
							status.textContent = ( result.data && result.data.message ) ? result.data.message : ( config.errorText || '' );
							if ( result.data && result.data.detail ) {
								console.error( 'Fernlight style apply failed:', result.data.detail );
							}
						}
					} )
					.catch( function ( err ) {
						status.style.color = '#d63638';
						status.textContent = config.requestFailedText || '';
						console.error( 'Fernlight style apply request failed:', err );
					} )
					.finally( function () {
						document.querySelectorAll( '#fern-variation-swatches .fern-gs-swatch' ).forEach( function ( swatch ) {
							swatch.disabled = false;
						} );
					} );
			} );
		} );
	} );
}() );
