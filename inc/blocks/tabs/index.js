( function ( blocks, element, blockEditor, components, i18n ) {
	'use strict';

	var el             = element.createElement;
	var registerBlock  = blocks.registerBlockType;
	var useBlockProps  = blockEditor.useBlockProps;
	var RichText       = blockEditor.RichText;
	var Button         = components.Button;
	var TextControl    = components.TextControl;
	var __             = i18n.__;
	var sprintf        = i18n.sprintf;

	registerBlock( 'fernlight/tabs', {
		edit: function ( props ) {
			var attributes    = props.attributes;
			var setAttributes = props.setAttributes;
			var tabs          = Array.isArray( attributes.tabs ) ? attributes.tabs.slice() : [];
			var activeTab     = 'number' === typeof attributes.activeTab ? attributes.activeTab : 0;
			var blockProps    = useBlockProps( { className: 'fern-tabs fern-tabs--editor' } );

			if ( 0 === tabs.length ) {
				tabs = [ { label: __( 'Tab 1', 'fernlight-companion' ), content: '' } ];
			}

			activeTab = Math.max( 0, Math.min( activeTab, tabs.length - 1 ) );

			function setTab( i ) {
				setAttributes( { activeTab: i } );
			}

			function updateLabel( i, val ) {
				var next  = tabs.slice();
				next[ i ] = Object.assign( {}, next[ i ], { label: val } );
				setAttributes( { tabs: next } );
			}

			function updateContent( i, val ) {
				var next  = tabs.slice();
				next[ i ] = Object.assign( {}, next[ i ], { content: val } );
				setAttributes( { tabs: next } );
			}

			function addTab() {
				var next = tabs.concat( [ { label: __( 'New tab', 'fernlight-companion' ), content: '' } ] );
				setAttributes( { tabs: next, activeTab: next.length - 1 } );
			}

			function removeTab( i ) {
				if ( tabs.length <= 1 ) {
					return;
				}

				var next      = tabs.filter( function ( _, idx ) { return idx !== i; } );
				var newActive = activeTab >= next.length ? next.length - 1 : activeTab;
				setAttributes( { tabs: next, activeTab: newActive } );
			}

			return el(
				'div',
				blockProps,
				// Tab bar
				el(
					'div',
					{ className: 'fern-tabs__nav' },
					tabs.map( function ( tab, i ) {
						return el(
							'span',
							{ key: i, style: { display: 'inline-flex', alignItems: 'center', gap: '4px' } },
							el(
								'button',
								{
									type: 'button',
									className: 'fern-tabs__btn' + ( i === activeTab ? ' is-active' : '' ),
									onClick: function () { setTab( i ); },
								},
								// translators: %d: tab number.
								tab.label || sprintf( __( 'Tab %d', 'fernlight-companion' ), ( i + 1 ) )
							),
							i === activeTab && tabs.length > 1 && el(
								'button',
								{
									type: 'button',
									className: 'fern-tabs__remove',
									onClick: function () { removeTab( i ); },
									title: __( 'Remove tab', 'fernlight-companion' ),
									style: { background: 'none', border: 'none', cursor: 'pointer', color: '#787c82', fontSize: '12px', padding: '0 2px', lineHeight: 1 },
								},
								'×'
							)
						);
					} ),
					el(
						Button,
						{
							variant: 'tertiary',
							isSmall: true,
							onClick: addTab,
							style: { marginLeft: '8px' },
						},
						__( '+ Add tab', 'fernlight-companion' )
					)
				),
				// Active tab editor
				el(
					'div',
					{ className: 'fern-tabs__panel is-active', style: { display: 'block' } },
					el(
						TextControl,
						{
							label: __( 'Tab label', 'fernlight-companion' ),
							value: tabs[ activeTab ] ? tabs[ activeTab ].label : '',
							onChange: function ( val ) { updateLabel( activeTab, val ); },
							__nextHasNoMarginBottom: true,
							style: { marginBottom: '12px' },
						}
					),
					el(
						RichText,
						{
							tagName: 'div',
							placeholder: __( 'Tab content…', 'fernlight-companion' ),
							value: tabs[ activeTab ] ? tabs[ activeTab ].content : '',
							onChange: function ( val ) { updateContent( activeTab, val ); },
							allowedFormats: [ 'core/bold', 'core/italic', 'core/link', 'core/code' ],
						}
					)
				)
			);
		},
		deprecated: [ {
			attributes: {
				"tabs": {
					"type": "array",
					"default": [
						{
							"label": "Tab one",
							"content": ""
						},
						{
							"label": "Tab two",
							"content": ""
						},
						{
							"label": "Tab three",
							"content": ""
						}
					]
				},
				"activeTab": {
					"type": "number",
					"default": 0
				}
			},
			save: function () { return null; }
		} ],
		save: function ( props ) {
			var tabs = Array.isArray( props.attributes.tabs ) ? props.attributes.tabs : [];
			return el( 'div', useBlockProps.save(), tabs.map( function ( tab, i ) {
				return el( 'section', { key: i },
					el( 'h3', null, tab.label ),
					el( RichText.Content, { tagName: 'div', value: tab.content } ) );
			} ) );
		},
	} );

} )( window.wp.blocks, window.wp.element, window.wp.blockEditor, window.wp.components, window.wp.i18n );
