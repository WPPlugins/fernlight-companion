<?php
/**
 * Server-render: fernlight/related-grid (manual override)
 *
 * Emits the standard fern-related grid markup using 3 explicitly-chosen
 * post IDs. The auto-related filter in functions.php already detects
 * `class="fern-related"` in the content and skips its auto-injection,
 * so dropping this block into a post body suppresses the auto grid
 * cleanly.
 *
 * Variables in scope:
 *   $attributes — postIdA, postIdB, postIdC, headingText
 *
 * @package fernlight-companion
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$fernlight_ids = array();
foreach ( array( 'postIdA', 'postIdB', 'postIdC' ) as $fernlight_attr ) {
	$fernlight_id = isset( $attributes[ $fernlight_attr ] ) ? (int) $attributes[ $fernlight_attr ] : 0;
	if ( $fernlight_id > 0 ) {
		$fernlight_ids[] = $fernlight_id;
	}
}

if ( empty( $fernlight_ids ) ) {
	// Nothing chosen — render a small admin-only hint so the editor knows
	// to fill it in. On the front-end we just emit nothing rather than
	// breaking the post.
	if ( current_user_can( 'edit_posts' ) ) {
		echo '<div class="fern-related" style="padding:24px;background:var(--cloud);border:1px dashed var(--mid);border-radius:12px;text-align:center;color:var(--mid-ink);font-family:DM Sans,sans-serif;font-size:13px;">';
		echo esc_html__( 'Related Grid: pick three post IDs in the block sidebar.', 'fernlight-companion' );
		echo '</div>';
	}
	return;
}

$fernlight_heading = isset( $attributes['headingText'] ) ? trim( (string) $attributes['headingText'] ) : __( 'More from the blog', 'fernlight-companion' );

ob_start();
?>
<section class="fern-related">
	<div class="fern-related-inner">
<?php if ( '' !== $fernlight_heading ) : ?>
	<h2 class="fern-related-h2"><?php echo esc_html( $fernlight_heading ); ?></h2>
<?php endif; ?>
	<div class="fern-related-grid">
<?php
foreach ( $fernlight_ids as $fernlight_i => $fernlight_rid ) {
	$fernlight_rp = get_post( $fernlight_rid );
	if ( ! $fernlight_rp || 'publish' !== $fernlight_rp->post_status ) {
		continue;
	}
	$fernlight_rp_url   = get_permalink( $fernlight_rp );
	$fernlight_rp_title = get_the_title( $fernlight_rp );
	$fernlight_rp_cats  = get_the_category( $fernlight_rp->ID );
	$fernlight_primary  = ! empty( $fernlight_rp_cats ) ? $fernlight_rp_cats[0] : null;
	$fernlight_cat_lab  = $fernlight_primary ? $fernlight_primary->name : '';

	// Read time (mirrors render.php / fern-post-hero approach).
	$fernlight_word_count = str_word_count( wp_strip_all_tags( (string) $fernlight_rp->post_content ) );
	$fernlight_read_time  = max( 1, (int) ceil( $fernlight_word_count / 220 ) );

	// Alternate the visual variant — sage on the middle card, default on the others.
	$fernlight_img_class = 'fern-related-img';
	if ( 1 === $fernlight_i ) {
		$fernlight_img_class .= ' sage';
	}

	// Per-card pillar class — derived from THIS card's post, not the parent.
	$fernlight_card_pillar = fernlight_pillar_class_for_post( $fernlight_rp );
	$fernlight_card_class  = 'fern-related-card' . ( '' !== $fernlight_card_pillar ? ' ' . $fernlight_card_pillar : '' );
	?>
		<a href="<?php echo esc_url( $fernlight_rp_url ); ?>" class="<?php echo esc_attr( $fernlight_card_class ); ?>">
		<div class="<?php echo esc_attr( $fernlight_img_class ); ?>">
	<?php if ( '' !== $fernlight_cat_lab ) : ?>
			<span class="fern-post-cat"><?php echo esc_html( $fernlight_cat_lab ); ?></span>
	<?php endif; ?>
		</div>
		<div class="fern-related-body">
			<div class="fern-related-card-title"><?php echo esc_html( $fernlight_rp_title ); ?></div>
			<div class="fern-related-meta"><?php /* translators: %s: reading time in minutes. */ printf( esc_html__( '%s min read', 'fernlight-companion' ), esc_html( $fernlight_read_time ) ); ?></div>
		</div>
		</a>
	<?php
}
?>
	</div>
	</div>
</section>
<?php
echo ob_get_clean(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
