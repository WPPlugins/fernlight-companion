<?php
/**
 * Archive layout switcher — grid / list / masonry toggle.
 *
 * Opt in with fern-layout-switcher-enabled on a fern-blog-grid Query block.
 * Injects a three-button toolbar into the `.fern-blog-grid` query block on
 * archive, home, and search pages. Buttons add `is-switcher-list` or
 * `is-switcher-masonry` to the block wrapper; Companion CSS responds to those
 * classes. Default (no extra class) is the standard 3-column grid. The selected
 * layout is stored in localStorage so it persists across page loads.
 *
 * JS/CSS only loads on pages that contain the `.fern-blog-grid` query block.
 * Presentation classes live in Companion. This file handles the behavioral
 * wiring.
 *
 * @package fernlight-companion
 */

defined( 'ABSPATH' ) || exit;

/**
 * Inject the switcher toolbar into the rendered `core/query` block when it
 * carries the `fern-blog-grid` class (set on the archive/home/search templates).
 *
 * @param string $block_content Rendered block HTML.
 * @param array  $block         Block data.
 * @return string
 */
function fernlight_inject_layout_switcher( $block_content, $block ) {
	if ( is_admin() || is_feed() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || 'core/query' !== $block['blockName'] ) {
		return $block_content;
	}

	// Only inject on pages that carry the archive/home query class.
	$classes = isset( $block['attrs']['className'] ) ? $block['attrs']['className'] : '';
	if ( false === strpos( $classes, 'fern-blog-grid' ) || ! in_array( 'fern-layout-switcher-enabled', preg_split( '/\s+/', $classes ), true ) ) {
		return $block_content;
	}

	// Only on list-style pages (archive, home, search) — not single or page.
	if ( ! is_home() && ! is_archive() && ! is_search() ) {
		return $block_content;
	}

	$toolbar = fernlight_layout_switcher_html();

	// Insert after the opening `<div class="wp-block-query ...">` tag.
	$block_content = preg_replace(
		'#(<div[^>]+class="[^"]*wp-block-query[^"]*"[^>]*>)#i',
		'$1' . $toolbar,
		$block_content,
		1
	);

	if ( false !== strpos( $block_content, 'fern-layout-switcher' ) ) {
		fernlight_enqueue_archive_switcher();
	}
	return $block_content;
}
add_filter( 'render_block', 'fernlight_inject_layout_switcher', 10, 2 );

/**
 * Build the switcher toolbar HTML.
 *
 * @return string
 */
function fernlight_layout_switcher_html() {
	$labels = array(
		'grid'    => __( 'Grid view', 'fernlight-companion' ),
		'list'    => __( 'List view', 'fernlight-companion' ),
		'masonry' => __( 'Masonry view', 'fernlight-companion' ),
	);

	$icons = array(
		'grid'    => '<svg width="16" height="16" viewBox="0 0 16 16" fill="none" aria-hidden="true" focusable="false"><rect x="1" y="1" width="6" height="6" rx="1" fill="currentColor"/><rect x="9" y="1" width="6" height="6" rx="1" fill="currentColor"/><rect x="1" y="9" width="6" height="6" rx="1" fill="currentColor"/><rect x="9" y="9" width="6" height="6" rx="1" fill="currentColor"/></svg>',
		'list'    => '<svg width="16" height="16" viewBox="0 0 16 16" fill="none" aria-hidden="true" focusable="false"><rect x="1" y="2" width="14" height="3" rx="1" fill="currentColor"/><rect x="1" y="7" width="14" height="3" rx="1" fill="currentColor"/><rect x="1" y="12" width="14" height="3" rx="1" fill="currentColor" opacity=".6"/></svg>',
		'masonry' => '<svg width="16" height="16" viewBox="0 0 16 16" fill="none" aria-hidden="true" focusable="false"><rect x="1" y="1" width="6" height="9" rx="1" fill="currentColor"/><rect x="9" y="1" width="6" height="6" rx="1" fill="currentColor"/><rect x="1" y="12" width="6" height="3" rx="1" fill="currentColor" opacity=".6"/><rect x="9" y="9" width="6" height="6" rx="1" fill="currentColor"/></svg>',
	);

	$out = '<div class="fern-layout-switcher" hidden role="group" aria-label="' . esc_attr__( 'Archive layout', 'fernlight-companion' ) . '">';
	foreach ( $labels as $layout => $label ) {
		$out .= sprintf(
			'<button type="button" class="fern-layout-btn" data-layout="%s" aria-pressed="false" title="%s">%s<span class="screen-reader-text">%s</span></button>',
			esc_attr( $layout ),
			esc_attr( $label ),
			$icons[ $layout ], // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped — hardcoded SVG
			esc_html( $label )
		);
	}
	$out .= '</div>';
	return $out;
}

/**
 * Enqueue the switcher script on applicable pages.
 */
function fernlight_enqueue_archive_switcher() {
	if ( ! is_home() && ! is_archive() && ! is_search() ) {
		return;
	}
	wp_enqueue_script(
		'fernlight-companion-archive-switcher',
		FERNLIGHT_COMPANION_URL . 'assets/js/archive-switcher.js',
		array(),
		FERNLIGHT_COMPANION_VERSION,
		array(
			'strategy'  => 'defer',
			'in_footer' => true,
		)
	);
}
