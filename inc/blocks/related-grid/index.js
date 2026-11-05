/**
 * Fernlight Related Grid — editor.
 *
 * Static React edit() — no ServerSideRender. Uses wp.data.useSelect to
 * fetch the full list of published posts and offers three ComboboxControl
 * dropdowns (autocomplete-by-title) so writers don't have to look up IDs.
 *
 * Front-end render.php is the source of truth — this just gives writers
 * a clean way to pick which 3 posts and a static preview of the result.
 */
( function ( wp ) {
	const { registerBlockType } = wp.blocks;
	const { InspectorControls, useBlockProps } = wp.blockEditor;
	const { PanelBody, ComboboxControl, TextControl } = wp.components;
	const { createElement: el, Fragment } = wp.element;
	const { useSelect } = wp.data;
	const { __, sprintf } = wp.i18n;

	registerBlockType( 'fernlight/related-grid', {
		edit: function ( props ) {
			const { attributes, setAttributes } = props;
			const blockProps = useBlockProps();

			// Fetch ALL published posts (capped at 100 to keep the dropdown
			// usable). For an a mid-sized blog this is plenty.
			const posts = useSelect( function ( select ) {
				const records = select( 'core' ).getEntityRecords( 'postType', 'post', {
					per_page: 100,
					status:   'publish',
					_fields:  [ 'id', 'title' ],
					orderby:  'date',
					order:    'desc'
				} );
				return records || [];
			}, [] );

			const defaultHeading = __( 'More from the blog', 'fernlight-companion' );
			const untitledLabel  = __( '(untitled)', 'fernlight-companion' );
			const fallbackTitle  = __( '(pick a post in the sidebar)', 'fernlight-companion' );
			const minReadLabel   = __( '— min read', 'fernlight-companion' );

				const options = ( posts || [] ).map( function ( p ) {
					const t = ( p.title && p.title.rendered ) ? p.title.rendered : untitledLabel;
					return { label: t, value: p.id };
				} );

			const findTitle = function ( id ) {
				const m = options.find( ( o ) => o.value === id );
				return m ? m.label : '';
			};

			const slots = [ 'A', 'B', 'C' ];

			return el(
				Fragment,
				null,
				el(
					InspectorControls,
					null,
					el(
					PanelBody,
					{ title: __( 'Pick 3 posts', 'fernlight-companion' ), initialOpen: true },
							el( TextControl, {
								label: __( 'Heading text', 'fernlight-companion' ),
								value: attributes.headingText || defaultHeading,
								onChange: ( v ) => setAttributes( { headingText: v } )
							} ),
						slots.map( function ( slot ) {
							const key = 'postId' + slot;
							return el( ComboboxControl, {
								key: slot,
								// translators: %s: related-post slot number.
								label: sprintf( __( 'Post %s', 'fernlight-companion' ), slot ),
								value: attributes[ key ] || 0,
								options: options,
								onChange: ( v ) => setAttributes( { [ key ]: parseInt( v, 10 ) || 0 } ),
								onFilterValueChange: function () {} // built-in filter handles it
							} );
						} )
					)
				),
				el( 'section', Object.assign( {}, blockProps, { className: ( ( blockProps && blockProps.className ) || '' ) + ' fern-related' } ),
						el( 'div', { className: 'fern-related-inner' },
							el( 'h2', { className: 'fern-related-h2' }, attributes.headingText || defaultHeading ),
							el( 'div', { className: 'fern-related-grid' },
								slots.map( function ( slot, i ) {
									const id = attributes[ 'postId' + slot ] || 0;
									const title = id ? findTitle( id ) : fallbackTitle;
									const imgClass = 'fern-related-img' + ( 1 === i ? ' sage' : '' );
									return el( 'a', { key: slot, className: 'fern-related-card', href: '#' },
										el( 'div', { className: imgClass } ),
										el( 'div', { className: 'fern-related-body' },
											el( 'div', { className: 'fern-related-card-title' }, title ),
											el( 'div', { className: 'fern-related-meta' }, id ? minReadLabel : '' )
										)
									);
								} )
							)
					)
				)
			);
		},
		save: function () {
			return null;
		}
	} );
} )( window.wp );
