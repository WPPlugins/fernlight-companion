<?php
/**
 * Server-render: fernlight/pull-quote
 *
 * Variables in scope (provided by WP):
 *   $attributes — array of block attributes (`text`)
 *   $content    — innerHTML (used as fallback when `text` attribute is empty,
 *                 for patterns that pass quote markup as inner content rather
 *                 than via the attribute)
 *   $block      — WP_Block instance
 *
 * @package fernlight-companion
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$fernlight_text = isset( $attributes['text'] ) ? trim( (string) $attributes['text'] ) : '';

// Fallback: if text attribute is empty, salvage inner content. Patterns and
// older blocks may pass quote markup as inner HTML between the block markers
// instead of in the attribute. Strip outer .pull-quote wrapper if present so
// we don't double-wrap when re-emitting.
if ( '' === $fernlight_text && ! empty( $content ) ) {
	$fernlight_inner = trim( (string) $content );
	// Pull <p>...</p> out of <div class="pull-quote"><p>...</p></div> if that's how it was passed.
	if ( preg_match( '#<p[^>]*>(.*?)</p>#is', $fernlight_inner, $fernlight_m ) ) {
		$fernlight_text = trim( $fernlight_m[1] );
	} else {
		$fernlight_text = wp_strip_all_tags( $fernlight_inner );
	}
}

// If still empty (e.g. block dropped from inserter with no content yet),
// render a small placeholder so the editor preview shows the block boundary
// instead of "block has encountered an error". The placeholder is invisible
// in the editor's "Preview" view because of font-size:0 on the text wrapper.
if ( '' === $fernlight_text ) {
	echo '<div class="pull-quote"><p><em>' . esc_html__( 'Add quote text in the block — RichText panel', 'fernlight-companion' ) . '</em></p></div>';
	return;
}

ob_start();
?>
<div class="pull-quote">
	<p>
	<?php
	echo wp_kses(
		$fernlight_text,
		array(
			'em'     => array(),
			'strong' => array(),
			'a'      => array(
				'href'   => true,
				'rel'    => true,
				'target' => true,
			),
		)
	);
	?>
	</p>
</div>
<?php
echo ob_get_clean(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
