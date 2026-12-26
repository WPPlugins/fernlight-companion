<?php
/**
 * Load-more / infinite scroll for archive query blocks.
 *
 * Progressive enhancement: native WP pagination remains in the DOM and works
 * without JS. When JS is available the pagination is hidden, a "Load more"
 * button is injected, and subsequent pages are fetched via the Fetch API so
 * new post cards append without a full-page reload. An IntersectionObserver
 * on the button enables automatic infinite-scroll behaviour.
 *
 * Opt in with fern-loadmore on a fern-blog-grid Query block.
 * Add the class `no-fern-loadmore` to the query block to opt out per-block.
 * Companion provides the load-more button CSS.
 *
 * @package fernlight-companion
 */

defined( 'ABSPATH' ) || exit;

/**
 * Add data-fern-loadmore attribute to eligible query blocks so the JS can
 * find them without re-running a class check in JS.
 *
 * @param string $block_content Rendered block HTML.
 * @param array  $block         Block data array.
 * @return string
 */
function fernlight_loadmore_render_block( $block_content, $block ) {
	if ( is_admin() || is_feed() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || 'core/query' !== $block['blockName'] ) {
		return $block_content;
	}

	$classes = isset( $block['attrs']['className'] ) ? $block['attrs']['className'] : '';
	if ( false === strpos( $classes, 'fern-blog-grid' ) || ! in_array( 'fern-loadmore', preg_split( '/\s+/', $classes ), true ) || in_array( 'no-fern-loadmore', preg_split( '/\s+/', $classes ), true ) ) {
		return $block_content;
	}

	if ( ! is_home() && ! is_archive() && ! is_search() ) {
		return $block_content;
	}

	// Only enhance blocks that actually rendered a pagination element.
	if ( false === strpos( $block_content, 'wp-block-query-pagination' ) ) {
		return $block_content;
	}

	// Inject the data attribute on the outermost query wrapper div.
	$block_content = preg_replace(
		'#(<div[^>]+class="[^"]*wp-block-query[^"]*"[^>]*)>#i',
		'$1 data-fern-loadmore="1">',
		$block_content,
		1
	);

	if ( false !== strpos( $block_content, 'data-fern-loadmore=' ) ) {
		fernlight_enqueue_loadmore();
	}
	return $block_content;
}
add_filter( 'render_block', 'fernlight_loadmore_render_block', 10, 2 );

/**
 * Enqueue the load-more script on pages that show the archive query block.
 */
function fernlight_enqueue_loadmore() {
	if ( ! is_home() && ! is_archive() && ! is_search() ) {
		return;
	}

	wp_enqueue_script(
		'fernlight-companion-load-more',
		FERNLIGHT_COMPANION_URL . 'assets/js/load-more.js',
		array(),
		FERNLIGHT_COMPANION_VERSION,
		array(
			'strategy'  => 'defer',
			'in_footer' => true,
		)
	);

	wp_localize_script(
		'fernlight-companion-load-more',
		'fernLoadMore',
		array(
			'loadMoreText' => __( 'Load more', 'fernlight-companion' ),
			'loadingText'  => __( 'Loading…', 'fernlight-companion' ),
			'noMoreText'   => __( 'All posts loaded', 'fernlight-companion' ),
			/* translators: %d: number of posts just added to the list. */
			'loadedText'   => __( '%d more posts loaded', 'fernlight-companion' ),
		)
	);
}
