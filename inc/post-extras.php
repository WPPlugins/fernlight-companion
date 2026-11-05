<?php
/**
 * Single-post extras:
 *   - Reading progress bar (theme-token 3px bar at top of viewport, CSS scroll timeline)
 *   - Previous / Next post navigation appended to single post content
 *
 * @package fernlight-companion
 */

defined( 'ABSPATH' ) || exit;

/**
 * Enqueue styles only on the surface that uses them.
 */
function fernlight_enqueue_reading_progress() {
	if ( ! is_singular( 'post' ) ) {
		return;
	}
	wp_enqueue_style( 'fernlight-companion-reading-progress', FERNLIGHT_COMPANION_URL . 'assets/css/reading-progress.css', array(), FERNLIGHT_COMPANION_VERSION );
}
add_action( 'wp_enqueue_scripts', 'fernlight_enqueue_reading_progress' );


/**
 * Inject the reading progress bar element + CSS into the top of
 * the body on single posts only. Unsupported browsers and reduced-motion preferences omit the decorative bar.
 */
function fernlight_reading_progress_bar() {
	if ( ! is_singular( 'post' ) ) {
		return;
	}
	?>
<div class="fern-reading-progress" aria-hidden="true"><span class="fern-reading-progress-fill"></span></div>
	<?php
}
add_action( 'wp_body_open', 'fernlight_reading_progress_bar' );

/**
 * Append "← Previous post / Next post →" nav to single post content.
 * Hooked at priority 13 so it runs after heading-anchors (12) and
 * before the auto-related-grid (default).
 *
 * Sourced from the same primary category so the next/prev feels
 * thematically connected rather than chronologically arbitrary.
 *
 * @param string $content Post content.
 * @return string
 */
function fernlight_post_prev_next_nav( $content ) {
	if ( ! is_singular( 'post' ) || ! in_the_loop() || ! is_main_query() ) {
		return $content;
	}

	// Use $in_same_term=true to bias to the primary category.
	$prev = get_previous_post( true );
	$next = get_next_post( true );

	// Bail if neither exists — nothing to render.
	if ( ! $prev && ! $next ) {
		return $content;
	}

	ob_start();
	?>
	<nav class="fern-post-nav" aria-label="<?php esc_attr_e( 'Post navigation', 'fernlight-companion' ); ?>">
		<div class="fern-post-nav-inner">
	<?php if ( $prev ) : ?>
			<a class="fern-post-nav-prev" href="<?php echo esc_url( get_permalink( $prev ) ); ?>" rel="prev">
				<span class="fern-post-nav-label">&larr; <?php esc_html_e( 'Previous', 'fernlight-companion' ); ?></span>
				<span class="fern-post-nav-title"><?php echo esc_html( get_the_title( $prev ) ); ?></span>
			</a>
	<?php else : ?>
			<span class="fern-post-nav-empty"></span>
	<?php endif; ?>
	<?php if ( $next ) : ?>
			<a class="fern-post-nav-next" href="<?php echo esc_url( get_permalink( $next ) ); ?>" rel="next">
				<span class="fern-post-nav-label"><?php esc_html_e( 'Next', 'fernlight-companion' ); ?> &rarr;</span>
				<span class="fern-post-nav-title"><?php echo esc_html( get_the_title( $next ) ); ?></span>
			</a>
	<?php else : ?>
			<span class="fern-post-nav-empty"></span>
	<?php endif; ?>
		</div>
	</nav>
	<?php
	$nav = ob_get_clean();

	return $content . $nav;
}
add_filter( 'the_content', 'fernlight_post_prev_next_nav', 13 );
