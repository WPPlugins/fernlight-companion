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
 * Extras Companion can add to single posts, with their settings labels.
 *
 * @return array<string,string>
 */
function fernlight_post_extra_labels() {
	return array(
		'reading_progress' => __( 'Show the reading progress bar', 'fernlight-companion' ),
		'post_nav'         => __( 'Show previous and next post links', 'fernlight-companion' ),
		'related_posts'    => __( 'Show related posts', 'fernlight-companion' ),
	);
}

/**
 * Whether a single-post extra is on. All are on until the owner changes them.
 *
 * @param string $extra Key from fernlight_post_extra_labels().
 * @return bool
 */
function fernlight_show_post_extra( $extra ) {
	return (bool) get_option( 'fernlight_show_' . $extra, 1 );
}

/**
 * Whether the current template already prints previous/next post links.
 *
 * Follows patterns and template parts, because Fernlight keeps its links in a
 * pattern.
 *
 * @return bool
 */
function fernlight_template_has_post_nav() {
	global $_wp_current_template_content;

	return is_string( $_wp_current_template_content ) && fernlight_markup_has_post_nav( $_wp_current_template_content );
}

/**
 * Search block markup, and the patterns and parts it names, for post links.
 *
 * @param string $markup Block markup.
 * @param int    $depth  Nesting level, to stop on circular references.
 * @return bool
 */
function fernlight_markup_has_post_nav( $markup, $depth = 0 ) {
	if ( has_block( 'core/post-navigation-link', $markup ) ) {
		return true;
	}
	if ( $depth > 4 || ! preg_match_all( '/<!--\s+wp:(pattern|template-part)\s+(\{.*?\})\s+\/?-->/s', $markup, $references, PREG_SET_ORDER ) ) {
		return false;
	}

	foreach ( $references as $reference ) {
		$attributes = json_decode( $reference[2], true );
		$slug       = is_array( $attributes ) && isset( $attributes['slug'] ) ? (string) $attributes['slug'] : '';
		$nested     = '';
		if ( '' === $slug || in_array( $slug, array( 'header', 'footer' ), true ) ) {
			continue;
		}
		if ( 'pattern' === $reference[1] ) {
			$pattern = WP_Block_Patterns_Registry::get_instance()->get_registered( $slug );
			$nested  = $pattern['content'] ?? '';
		} else {
			$part   = get_block_template( get_stylesheet() . '//' . $slug, 'wp_template_part' );
			$nested = $part->content ?? '';
		}
		if ( '' !== $nested && fernlight_markup_has_post_nav( $nested, $depth + 1 ) ) {
			return true;
		}
	}

	return false;
}

/**
 * Enqueue styles only on the surface that uses them.
 */
function fernlight_enqueue_reading_progress() {
	if ( ! is_singular( 'post' ) || ! fernlight_show_post_extra( 'reading_progress' ) ) {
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
	if ( ! is_singular( 'post' ) || ! fernlight_show_post_extra( 'reading_progress' ) ) {
		return;
	}
	?>
<div class="fern-reading-progress" aria-hidden="true"><span class="fern-reading-progress-fill"></span></div>
	<?php
}
add_action( 'wp_body_open', 'fernlight_reading_progress_bar' );

/**
 * Append "← Previous post / Next post →" nav to single post content, unless
 * the template has its own.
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

	if ( ! fernlight_show_post_extra( 'post_nav' ) || fernlight_template_has_post_nav() || false !== strpos( $content, 'wp-block-post-navigation-link' ) ) {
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
