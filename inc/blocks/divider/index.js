/**
 * Fernlight Divider — editor.
 * Renders the same hr.fern-divider in editor and front-end (post-styles.css
 * is registered as editor stylesheet via add_editor_style).
 */
( function ( wp ) {
	const { registerBlockType } = wp.blocks;
	const { useBlockProps } = wp.blockEditor;
	const { createElement: el } = wp.element;

	registerBlockType( 'fernlight/divider', {
		edit: function () {
			const blockProps = useBlockProps();
			return el( 'hr', { ...blockProps, className: 'fern-divider' } );
		},
		save: function () {
			return null;
		}
	} );
} )( window.wp );
