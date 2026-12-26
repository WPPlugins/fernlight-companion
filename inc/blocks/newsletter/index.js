/**
 * Fernlight Newsletter signup — editor.
 *
 * Static React edit() — no ServerSideRender. Renders a faithful preview
 * of the newsletter signup form using the same markup/classes as render.php so
 * the editor and front-end look identical.
 */
( function ( wp ) {
	const { registerBlockType } = wp.blocks;
	const { InspectorControls, useBlockProps } = wp.blockEditor;
	const { PanelBody, TextControl, TextareaControl, SelectControl, Notice } = wp.components;
	const { createElement: el, Fragment } = wp.element;
	const { __ } = wp.i18n;

	registerBlockType( 'fernlight/newsletter', {
		edit: function ( props ) {
			const { attributes, setAttributes } = props;
			const blockProps = useBlockProps();

			const heading    = attributes.heading    || '';
			const intro      = attributes.intro      || '';
			const buttonText = attributes.buttonText || __( 'Send it', 'fernlight-companion' );
			const variant    = attributes.variant    || 'default';
			const fineprint  = undefined === attributes.fineprint
				? __( 'No spam. No selling your address. Unsubscribe in one click.', 'fernlight-companion' )
				: attributes.fineprint;
			const formAction = attributes.formAction || '';
			const fieldName  = attributes.emailFieldName || 'email';
			const shortcode  = attributes.formShortcode || '';

			const wrapClass = 'fern-newsletter' + ( variant === 'compact' ? ' fern-newsletter--compact' : '' );

			return el(
				Fragment,
				null,
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: __( 'Form copy', 'fernlight-companion' ), initialOpen: true },
						el( TextControl, {
							label: __( 'Heading', 'fernlight-companion' ),
							value: heading,
							onChange: ( v ) => setAttributes( { heading: v } )
						} ),
						el( TextareaControl, {
							label: __( 'Intro paragraph', 'fernlight-companion' ),
							value: intro,
							onChange: ( v ) => setAttributes( { intro: v } )
						} ),
						el( TextControl, {
							label: __( 'Button text', 'fernlight-companion' ),
							value: buttonText,
							onChange: ( v ) => setAttributes( { buttonText: v } )
						} ),
						el( TextControl, {
							label: __( 'Small print', 'fernlight-companion' ),
							help: __( 'Say only what is true for your list. Clear it to show nothing.', 'fernlight-companion' ),
							value: fineprint,
							onChange: ( v ) => setAttributes( { fineprint: v } )
						} ),
						el( SelectControl, {
							label: __( 'Variant', 'fernlight-companion' ),
							value: variant,
							options: [
								{ label: __( 'Default (full)', 'fernlight-companion' ), value: 'default' },
								{ label: __( 'Compact (inline)', 'fernlight-companion' ), value: 'compact' }
							],
							onChange: ( v ) => setAttributes( { variant: v } )
						} ),
						el( TextControl, {
							label: __( 'Form action URL', 'fernlight-companion' ),
							help: __( 'Use the submission URL supplied by your email provider.', 'fernlight-companion' ),
							value: formAction,
							onChange: ( v ) => setAttributes( { formAction: v } )
						} ),
						el( TextControl, {
							label: __( 'Email field name', 'fernlight-companion' ),
							help: __( 'Usually email or EMAIL. Check your provider’s form instructions.', 'fernlight-companion' ),
							value: fieldName,
							onChange: ( v ) => setAttributes( { emailFieldName: v } )
						} ),
						el( TextareaControl, {
							label: __( 'Provider shortcode', 'fernlight-companion' ),
							help: __( 'Optional. A newsletter plugin shortcode takes priority over the form action URL.', 'fernlight-companion' ),
							value: shortcode,
							onChange: ( v ) => setAttributes( { formShortcode: v } )
						} )
					)
				),
				el( 'section', Object.assign( {}, blockProps, { className: ( ( blockProps && blockProps.className ) || '' ) + ' ' + wrapClass } ),
					el( 'div', { className: 'fern-newsletter-inner' },
						( ! formAction && ! shortcode ) ? el(
							Notice,
							{ status: 'warning', isDismissible: false },
							__( 'Add a Form action URL or Provider shortcode in the sidebar to activate the signup form on the front end.', 'fernlight-companion' )
						) : null,
						heading ? el( 'h2', { className: 'fern-newsletter-heading' }, heading ) : null,
						intro ? el( 'p', { className: 'fern-newsletter-intro' }, intro ) : null,
						el( 'div', { className: 'fern-newsletter-row' },
							el( 'input', {
								type: 'email',
								className: 'fern-newsletter-input',
								placeholder: __( 'Email address', 'fernlight-companion' ),
								disabled: true
							} ),
							el( 'button', { type: 'button', className: 'fern-newsletter-button', disabled: true }, buttonText )
						),
						fineprint ? el( 'p', { className: 'fern-newsletter-fineprint' }, fineprint ) : null
					)
				)
			);
		},
		deprecated: [ {
			attributes: {
				"heading": {
					"type": "string",
					"default": "Less clutter. More clarity."
				},
				"intro": {
					"type": "string",
					"default": "One or two short emails a week. Practical, never preachy. Unsubscribe whenever."
				},
				"formAction": {
					"type": "string",
					"default": ""
				},
				"emailFieldName": {
					"type": "string",
					"default": "email"
				},
				"formShortcode": {
					"type": "string",
					"default": ""
				},
				"buttonText": {
					"type": "string",
					"default": "Send it"
				},
				"variant": {
					"type": "string",
					"enum": [
						"default",
						"compact"
					],
					"default": "default"
				}
			},
			save: function () { return null; }
		} ],
		save: function ( props ) {
			return el( 'section', useBlockProps.save(),
				props.attributes.heading ? el( 'h2', null, props.attributes.heading ) : null,
				props.attributes.intro ? el( 'p', null, props.attributes.intro ) : null );
		}
	} );
} )( window.wp );
