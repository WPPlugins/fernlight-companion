<?php
/**
 * Auto-anchor post H2 headings.
 *
 * Two parts:
 *   1) the_content filter — for every <h2> in the rendered post body,
 *      derive a slug from its text and add `id="..."`. Then append a
 *      small <a class="fern-h2-anchor" href="#slug">#</a> inside the h2
 *      so writers/readers can hover to grab a permalink to that section.
 *
 * Native fragment links work without JavaScript.
 *
 * @package fernlight-companion
 */

defined( 'ABSPATH' ) || exit;

/**
 * Convert heading text to a URL-safe slug.
 *
 * @param string $text Raw heading text.
 * @return string
 */
function fernlight_slugify_heading( $text ) {
	$slug = strtolower( wp_strip_all_tags( $text ) );
	$slug = preg_replace( '/[^a-z0-9\s-]/', '', $slug );
	$slug = preg_replace( '/[\s_-]+/', '-', $slug );
	$slug = trim( $slug, '-' );
	if ( '' === $slug ) {
		$slug = 'section-' . substr( md5( $text ), 0, 6 );
	}
	return $slug;
}

/**
 * Inject id + anchor link into every <h2> in singular post content.
 *
 * Skips:
 *   - Headings inside the hero band (.fern-post-hero-inner h1 / h2)
 *   - Non-singular contexts (archive, search, etc.)
 *   - Headings that already have an id (so manual anchors win)
 *
 * @param string $content Post content.
 * @return string
 */
function fernlight_inject_heading_anchors( $content ) {
	if ( ! is_singular( 'post' ) || ! in_the_loop() || ! is_main_query() ) {
		return $content;
	}
	if ( false === stripos( $content, '<h2' ) ) {
		return $content;
	}

	// Track used slugs to dedupe across one post.
	$used = array();

	$content = preg_replace_callback(
		'#<h2(\b[^>]*)>(.*?)</h2>#is',
		function ( $m ) use ( &$used ) {
			$attrs_raw = $m[1];
			$inner     = $m[2];

			// Skip if the h2 already has an id attribute.
			if ( preg_match( '/\bid=["\']/i', $attrs_raw ) ) {
				return $m[0];
			}

			$text_only = wp_strip_all_tags( $inner );
			$slug      = fernlight_slugify_heading( $text_only );

			// Dedupe within the post by suffixing -2, -3, etc.
			$base = $slug;
			$n    = 2;
			while ( in_array( $slug, $used, true ) ) {
				$slug = $base . '-' . $n;
				$n++;
			}
			$used[] = $slug;

			$anchor_link = '<a href="#' . esc_attr( $slug ) . '" class="fern-h2-anchor" aria-label="' . esc_attr__( 'Link to this section', 'fernlight-companion' ) . '">#</a>';

			return '<h2 id="' . esc_attr( $slug ) . '"' . $attrs_raw . '>' . $inner . $anchor_link . '</h2>';
		},
		$content
	);

	return $content;
}
add_filter( 'the_content', 'fernlight_inject_heading_anchors', 12 );
