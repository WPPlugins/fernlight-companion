<?php
/**
 * Server-render: fernlight/post-callout
 *
 * Outputs:
 *   <div class="fern-post-callout">
 *     <p>Browse all <a href="{cat link}">{cat label}</a> or return to the posts index.</p>
 *   </div>
 *
 * If categoryLabel and categoryLink attributes are empty, auto-derives from
 * the post's primary category. Label is the category name lowercased plus
 * the site's real category name.
 *
 * @package fernlight-companion
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$fernlight_label = isset( $attributes['categoryLabel'] ) ? trim( (string) $attributes['categoryLabel'] ) : '';
$fernlight_link  = isset( $attributes['categoryLink'] ) ? trim( (string) $attributes['categoryLink'] ) : '';

if ( '' === $fernlight_label || '' === $fernlight_link ) {
	$fernlight_cats = get_the_category();
	if ( ! empty( $fernlight_cats ) ) {
		$fernlight_primary = $fernlight_cats[0];
		if ( '' === $fernlight_link ) {
			$fernlight_link = get_category_link( $fernlight_primary->term_id );
		}
		if ( '' === $fernlight_label ) {
			$fernlight_label = $fernlight_primary->name;
		}
	}
}

$fernlight_has_label = '' !== $fernlight_label;
if ( '' === $fernlight_link ) {
	$fernlight_link = fernlight_posts_index_url();
}

$fernlight_posts_index_url = fernlight_posts_index_url();

// Pillar modifier — derived from the current post's primary category so the
// callout's left border picks up the post's pillar color (or stays neutral
// when no pillar is resolved).
$fernlight_callout_pillar = fernlight_pillar_class_for_post( get_the_ID() );
$fernlight_callout_class  = 'fern-post-callout' . ( '' !== $fernlight_callout_pillar ? ' ' . $fernlight_callout_pillar : '' );

ob_start();
?>
<div class="<?php echo esc_attr( $fernlight_callout_class ); ?>">
	<p>
	<?php
	if ( ! $fernlight_has_label ) {
		printf(
			/* translators: %s: link to the blog index. */
			wp_kses_post( __( 'Go back to %s.', 'fernlight-companion' ) ),
			'<a href="' . esc_url( $fernlight_posts_index_url ) . '">' . esc_html__( 'all posts', 'fernlight-companion' ) . '</a>'
		);
	} else {
		printf(
		/* translators: 1: link to the current category, 2: link to the blog index. */
			wp_kses_post( __( 'Browse all %1$s or go back to %2$s.', 'fernlight-companion' ) ),
			'<a href="' . esc_url( $fernlight_link ) . '">' . esc_html( $fernlight_label ) . '</a>',
			'<a href="' . esc_url( $fernlight_posts_index_url ) . '">' . esc_html__( 'all posts', 'fernlight-companion' ) . '</a>'
		);
	}
	?>
	</p>
</div>
<?php
echo ob_get_clean(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
