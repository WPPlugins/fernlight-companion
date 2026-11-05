<?php
/**
 * Server-render: fernlight/post-hero
 *
 * Variables in scope (provided by WP):
 *   $attributes — array of block attributes
 *   $content    — innerBlocks rendered HTML (unused here)
 *   $block      — the WP_Block instance
 *
 * @package fernlight-companion
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$fernlight_eyebrow            = isset( $attributes['eyebrow'] ) ? trim( (string) $attributes['eyebrow'] ) : '';
$fernlight_eyebrow_link       = isset( $attributes['eyebrowLink'] ) ? trim( (string) $attributes['eyebrowLink'] ) : '';
$fernlight_variant            = isset( $attributes['variant'] ) && 'sage' === $attributes['variant'] ? 'sage' : 'default';
$fernlight_show_second_circle = ! isset( $attributes['showSecondCircle'] ) || (bool) $attributes['showSecondCircle'];

// Auto-derive the eyebrow from the post's primary category if attribute is empty.
// Use get_the_category() directly — it returns categories for whatever post is
// currently in scope, which works in singular front-end renders, in CLI eval
// contexts, and in editor previews via ServerSideRender.
if ( '' === $fernlight_eyebrow ) {
	$fernlight_cats = get_the_category();
	if ( ! empty( $fernlight_cats ) ) {
		$fernlight_primary = $fernlight_cats[0];
		// Eyebrow defaults to the post's primary category name.
		$fernlight_eyebrow      = $fernlight_primary->name;
		$fernlight_eyebrow_link = '' !== $fernlight_eyebrow_link ? $fernlight_eyebrow_link : get_category_link( $fernlight_primary->term_id );
	}
}

// Compute meta line: "X min read · Month D, YYYY".
$fernlight_post_id           = get_the_ID();
$fernlight_content_for_count = get_post_field( 'post_content', $fernlight_post_id );
$fernlight_word_count        = str_word_count( wp_strip_all_tags( (string) $fernlight_content_for_count ) );
$fernlight_read_time         = max( 1, (int) ceil( $fernlight_word_count / 220 ) );

$fernlight_display_date = get_the_date( 'F j, Y', $fernlight_post_id );
if ( ! $fernlight_display_date ) {
	$fernlight_display_date = '';
}

$fernlight_hero_class = 'fern-post-hero';
if ( 'sage' === $fernlight_variant ) {
	$fernlight_hero_class .= ' fern-post-hero--sage';
}

// Pillar tint — appended after the variant class so the pillar background
// wins over `--sage` (existing posts that explicitly chose the sage variant
// still see it; the pillar treatment overrides via specificity below).
$fernlight_hero_pillar = fernlight_pillar_class_for_post( $fernlight_post_id );
if ( '' !== $fernlight_hero_pillar ) {
	$fernlight_hero_class .= ' ' . $fernlight_hero_pillar;
}

ob_start();
?>
<section class="<?php echo esc_attr( $fernlight_hero_class ); ?>">
	<div class="fern-hero-circle fern-hero-circle-1"></div>
<?php if ( $fernlight_show_second_circle ) : ?>
	<div class="fern-hero-circle fern-hero-circle-2"></div>
<?php endif; ?>
	<div class="fern-post-hero-inner">
<?php if ( $fernlight_eyebrow ) : ?>
	<?php if ( $fernlight_eyebrow_link ) : ?>
	<a href="<?php echo esc_url( $fernlight_eyebrow_link ); ?>" class="fern-post-hero-eyebrow"><?php echo esc_html( $fernlight_eyebrow ); ?></a>
<?php else : ?>
	<span class="fern-post-hero-eyebrow"><?php echo esc_html( $fernlight_eyebrow ); ?></span>
<?php endif; ?>
<?php endif; ?>
	<h1><?php echo wp_kses_post( get_the_title( $fernlight_post_id ) ); ?></h1>
<?php if ( $fernlight_display_date ) : ?>
	<div class="fern-post-meta"><?php /* translators: %s: reading time in minutes. */ printf( esc_html__( '%s min read', 'fernlight-companion' ), esc_html( $fernlight_read_time ) ); ?> &middot; <?php echo esc_html( $fernlight_display_date ); ?></div>
<?php else : ?>
	<div class="fern-post-meta"><?php /* translators: %s: reading time in minutes. */ printf( esc_html__( '%s min read', 'fernlight-companion' ), esc_html( $fernlight_read_time ) ); ?></div>
<?php endif; ?>
	</div>
</section>
<?php
$fernlight_out = ob_get_clean();
echo $fernlight_out; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
