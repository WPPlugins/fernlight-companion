/**
 * Fernlight Post Callout — editor.
 *
 * Pure-JS edit() — no ServerSideRender, no editor-store read. Static
 * placeholder. Front-end render.php still auto-derives the category at
 * render time; this just shows what's coming.
 */
( function ( wp ) {
	const { registerBlockType } = wp.blocks;
	const { InspectorControls, useBlockProps } = wp.blockEditor;
	const { PanelBody, TextControl } = wp.components;
	const { createElement: el, Fragment } = wp.element;
	const { __ } = wp.i18n;

	registerBlockType( 'fernlight/post-callout', {
		edit: function ( props ) {
			const { attributes, setAttributes } = props;
			const blockProps = useBlockProps();

			const labelFallback = __( '(category posts)', 'fernlight-companion' );
			const backToAllText = __( 'all posts', 'fernlight-companion' );
			const browsePrefix  = __( 'Browse all', 'fernlight-companion' ) + ' ';
			const backSuffix   = __( 'or go back to', 'fernlight-companion' );
			const label = ( attributes.categoryLabel || '' ).trim() || labelFallback;
			const link  = ( attributes.categoryLink  || '' ).trim() || '#';

			return el(
				Fragment,
				null,
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: __( 'Override category', 'fernlight-companion' ), initialOpen: false },
						el( 'p', { style: { fontSize: '12px', color: 'var(--mid-ink)' } },
							__( 'Leave empty to auto-derive from the post’s primary category.', 'fernlight-companion' ) ),
						el( TextControl, {
							label: __( 'Category label', 'fernlight-companion' ),
								help: __( 'e.g. "essays" or "field notes"', 'fernlight-companion' ),
							value: attributes.categoryLabel || '',
							onChange: ( v ) => setAttributes( { categoryLabel: v } )
						} ),
						el( TextControl, {
							label: __( 'Category link', 'fernlight-companion' ),
							help: __( 'e.g. /category/essays/', 'fernlight-companion' ),
							value: attributes.categoryLink || '',
							onChange: ( v ) => setAttributes( { categoryLink: v } )
						} )
					)
				),
				el(
					'div',
					Object.assign( {}, blockProps, { className: ( ( blockProps && blockProps.className ) || '' ) + ' fern-post-callout' } ),
					el( 'p', null,
						browsePrefix,
						el( 'a', { href: link }, label ),
						' ' + backSuffix + ' ',
						el( 'a', { href: '#' }, backToAllText ),
						'.'
					)
				)
			);
		},
		save: function () {
			return null;
		}
	} );
} )( window.wp );
