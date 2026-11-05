/**
 * Fernlight Post Hero — editor.
 *
 * Pure-JS edit() with no ServerSideRender, no useSelect/data-store reads.
 * Renders a brand-styled placeholder so:
 *   - Pattern previews work (no REST round-trip, no editor-store lookup)
 *   - Editor preview renders instantly with no loading flash
 *   - Front-end render.php is the source of truth — unchanged
 *
 * The editor placeholder shows "{eyebrow} / Post title / 1 min read" using
 * the block's attributes for eyebrow override (or "(category)" if empty).
 * Title in the editor is just static "Post title" because the actual
 * h1 comes from get_the_title() at front-end render time.
 */
( function ( wp ) {
	const { registerBlockType } = wp.blocks;
	const { InspectorControls, useBlockProps } = wp.blockEditor;
	const { PanelBody, TextControl, SelectControl, ToggleControl } = wp.components;
	const { createElement: el, Fragment } = wp.element;
	const { __ } = wp.i18n;

	registerBlockType( 'fernlight/post-hero', {
		edit: function ( props ) {
			const { attributes, setAttributes } = props;
			const blockProps = useBlockProps();

			const heroClass   = 'fern-post-hero' + ( attributes.variant === 'sage' ? ' fern-post-hero--sage' : '' );
			const eyebrowText = attributes.eyebrow || __( '(category eyebrow auto-derived from post)', 'fernlight-companion' );

			return el(
				Fragment,
				null,
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: __( 'Hero settings', 'fernlight-companion' ), initialOpen: true },
						el( TextControl, {
							label: __( 'Eyebrow text', 'fernlight-companion' ),
							help: __( 'Leave empty to auto-derive from the primary category.', 'fernlight-companion' ),
							value: attributes.eyebrow || '',
							onChange: ( v ) => setAttributes( { eyebrow: v } )
						} ),
						el( TextControl, {
							label: __( 'Eyebrow link', 'fernlight-companion' ),
							help: __( 'Path to category, e.g. /category/essays/', 'fernlight-companion' ),
							value: attributes.eyebrowLink || '',
							onChange: ( v ) => setAttributes( { eyebrowLink: v } )
						} ),
						el( SelectControl, {
							label: __( 'Variant', 'fernlight-companion' ),
							value: attributes.variant || 'default',
							options: [
								{ label: __( 'Default (cool mist)', 'fernlight-companion' ), value: 'default' },
								{ label: __( 'Sage', 'fernlight-companion' ), value: 'sage' }
							],
							onChange: ( v ) => setAttributes( { variant: v } )
						} ),
						el( ToggleControl, {
							label: __( 'Show second decorative circle', 'fernlight-companion' ),
							checked: attributes.showSecondCircle !== false,
							onChange: ( v ) => setAttributes( { showSecondCircle: !! v } )
						} )
					)
				),
				el(
					'section',
					Object.assign( {}, blockProps, { className: ( ( blockProps && blockProps.className ) || '' ) + ' ' + heroClass } ),
					el( 'div', { className: 'fern-hero-circle fern-hero-circle-1' } ),
					( attributes.showSecondCircle !== false ) ? el( 'div', { className: 'fern-hero-circle fern-hero-circle-2' } ) : null,
					el( 'div', { className: 'fern-post-hero-inner' },
						el( 'span', { className: 'fern-post-hero-eyebrow' }, eyebrowText ),
						el( 'h1', null, __( 'Post title', 'fernlight-companion' ) ),
						el( 'div', { className: 'fern-post-meta' }, __( '— min read · (date)', 'fernlight-companion' ) )
					)
				)
			);
		},
		save: function () {
			return null;
		}
	} );
} )( window.wp );
