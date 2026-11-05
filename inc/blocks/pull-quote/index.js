/**
 * Fernlight Pull Quote — editor.
 * Uses RichText for inline editing of the quote text. Renders identically
 * to the front-end (.pull-quote > p in Cormorant italic) by virtue of the
 * post-styles.css editor stylesheet being registered via add_editor_style.
 */
( function ( wp ) {
	const { registerBlockType } = wp.blocks;
	const { useBlockProps, RichText } = wp.blockEditor;
	const { createElement: el } = wp.element;
	const { __ } = wp.i18n;

	registerBlockType( 'fernlight/pull-quote', {
		edit: function ( props ) {
			const { attributes, setAttributes } = props;
			const blockProps = useBlockProps( { className: 'pull-quote' } );

			return el(
				'div',
				blockProps,
				el( RichText, {
					tagName: 'p',
					value: attributes.text,
					placeholder: __( 'Quote text…', 'fernlight-companion' ),
					allowedFormats: [ 'core/italic', 'core/bold', 'core/link' ],
					onChange: ( v ) => setAttributes( { text: v } )
				} )
			);
		},
		deprecated: [ {
			attributes: {
				"text": {
					"type": "string",
					"default": ""
				}
			},
			save: function () { return null; }
		} ],
		save: function ( props ) {
			return el( 'blockquote', useBlockProps.save( { className: 'pull-quote' } ),
				el( RichText.Content, { tagName: 'p', value: props.attributes.text } ) );
		}
	} );
} )( window.wp );
