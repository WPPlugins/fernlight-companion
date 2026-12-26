( function ( blocks, element, blockEditor, components, i18n ) {
	'use strict';

	var el            = element.createElement;
	var registerBlockType = blocks.registerBlockType;
	var useBlockProps = blockEditor.useBlockProps;
	var SelectControl = components.SelectControl;
	var __            = i18n.__;

	var ICONS = [
		{ label: __( 'Leaf',        'fernlight-companion' ), value: 'leaf' },
		{ label: __( 'Arrow Right', 'fernlight-companion' ), value: 'arrow-right' },
		{ label: __( 'Star',        'fernlight-companion' ), value: 'star' },
		{ label: __( 'Heart',       'fernlight-companion' ), value: 'heart' },
		{ label: __( 'Book',        'fernlight-companion' ), value: 'book' },
		{ label: __( 'Pen',         'fernlight-companion' ), value: 'pen' },
		{ label: __( 'Mail',        'fernlight-companion' ), value: 'mail' },
		{ label: __( 'Check',       'fernlight-companion' ), value: 'check' },
		{ label: __( 'Quote',       'fernlight-companion' ), value: 'quote' },
		{ label: __( 'Sun',         'fernlight-companion' ), value: 'sun' },
		{ label: __( 'Moon',        'fernlight-companion' ), value: 'moon' },
		{ label: __( 'Feather',     'fernlight-companion' ), value: 'feather' },
	];

	var SVGS = {
		'leaf':        '<path d="M11 20A7 7 0 0 1 9.8 6.1C15.5 5 17 4.48 19 2c1 2 2 4.18 2 8 0 5.5-4.78 10-10 10Z"/><path d="M2 21c0-3 1.85-5.36 5.08-6C9.5 14.52 12 13 13 12"/>',
		'arrow-right': '<path d="M5 12h14"/><path d="m12 5 7 7-7 7"/>',
		'star':        '<polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>',
		'heart':       '<path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/>',
		'book':        '<path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/>',
		'pen':         '<path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/>',
		'mail':        '<path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/>',
		'check':       '<polyline points="20 6 9 17 4 12"/>',
		'quote':       '<path d="M3 21c3 0 7-1 7-8V5c0-1.25-.756-2.017-2-2H4c-1.25 0-2 .75-2 1.972V11c0 1.25.75 2 2 2 1 0 1 0 1 1v1c0 1-1 2-2 2s-1 .008-1 1.031V20c0 1 0 1 1 1z"/><path d="M15 21c3 0 7-1 7-8V5c0-1.25-.757-2.017-2-2h-4c-1.25 0-2 .75-2 1.972V11c0 1.25.75 2 2 2h.75c0 2.25.25 4-2.75 4v3c0 1 0 1 1 1z"/>',
		'sun':         '<circle cx="12" cy="12" r="5"/><line x1="12" y1="1" x2="12" y2="3"/><line x1="12" y1="21" x2="12" y2="23"/><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"/><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"/><line x1="1" y1="12" x2="3" y2="12"/><line x1="21" y1="12" x2="23" y2="12"/><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"/><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"/>',
		'moon':        '<path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/>',
		'feather':     '<path d="M20.24 12.24a6 6 0 0 0-8.49-8.49L5 10.5V19h8.5z"/><line x1="16" y1="8" x2="2" y2="22"/><line x1="17.5" y1="15" x2="9" y2="15"/>',
	};

	function IconPreview( props ) {
		var icon  = props.icon  || 'leaf';
		var size  = props.size  || 'md';
		var color = props.color || 'inherit';
		var paths = SVGS[ icon ] || SVGS['leaf'];

		return el(
			'span',
			{
				className:   'fern-icon is-size-' + size + ' is-color-' + color,
				'aria-hidden': 'true',
				dangerouslySetInnerHTML: {
					__html: '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="24" height="24">' + paths + '</svg>',
				},
			}
		);
	}

	registerBlockType( 'fernlight/icon', {
		edit: function ( props ) {
			var attributes = props.attributes;
			var setAttributes = props.setAttributes;
			var blockProps = useBlockProps( { style: { display: 'inline-flex', alignItems: 'center', gap: '8px' } } );

			return el(
				'span',
				blockProps,
				el( IconPreview, { icon: attributes.icon, size: attributes.size, color: attributes.color } ),
				el(
					'span',
					{ style: { display: 'inline-flex', flexDirection: 'column', gap: '4px' } },
					el( SelectControl, {
						label:    __( 'Icon', 'fernlight-companion' ),
						value:    attributes.icon,
						options:  ICONS,
						onChange: function ( val ) { setAttributes( { icon: val } ); },
						__nextHasNoMarginBottom: true,
					} ),
					el( SelectControl, {
						label:    __( 'Size', 'fernlight-companion' ),
						value:    attributes.size,
						options:  [
							{ label: __( 'Small', 'fernlight-companion' ), value: 'sm' },
							{ label: __( 'Medium', 'fernlight-companion' ), value: 'md' },
							{ label: __( 'Large', 'fernlight-companion' ), value: 'lg' }
						],
						onChange: function ( val ) { setAttributes( { size: val } ); },
						__nextHasNoMarginBottom: true,
					} ),
					el( SelectControl, {
						label:    __( 'Color', 'fernlight-companion' ),
						value:    attributes.color,
						options:  [
							{ label: __( 'Inherit', 'fernlight-companion' ), value: 'inherit' },
							{ label: __( 'Accent (Sage)', 'fernlight-companion' ), value: 'accent' },
							{ label: __( 'Muted', 'fernlight-companion' ), value: 'muted' }
						],
						onChange: function ( val ) { setAttributes( { color: val } ); },
						__nextHasNoMarginBottom: true,
					} )
				)
			);
		},
		save: function () {
			return null; // server-side render
		},
	} );

} )( window.wp.blocks, window.wp.element, window.wp.blockEditor, window.wp.components, window.wp.i18n );
