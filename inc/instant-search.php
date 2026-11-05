<?php
/**
 * Instant search — live post results as the user types.
 *
 * Enhances any core/search block on the site. Results are fetched from the
 * WP REST API (`/wp/v2/posts`) with a 280 ms debounce. A floating results
 * panel appears below the input with full keyboard navigation (arrow keys,
 * Escape, Enter) and ARIA attributes for screen readers.
 *
 * Companion provides the instant-search results CSS.
 *
 * @package fernlight-companion
 */

defined( 'ABSPATH' ) || exit;

/**
 * Enhance only opted-in core/search blocks, including FSE template parts.
 *
 * @param string $block_content Rendered search markup.
 * @param array  $block Parsed block.
 * @return string
 */
function fernlight_enqueue_instant_search( $block_content, $block ) {
	$classes = isset( $block['attrs']['className'] ) ? preg_split( '/\s+/', $block['attrs']['className'] ) : array();
	if ( ! in_array( 'fern-instant-search', $classes, true ) ) {
		return $block_content;
	}
	if ( is_admin() || is_feed() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || '' === trim( $block_content ) ) {
		return $block_content;
	}

	wp_enqueue_script(
		'fernlight-companion-instant-search',
		FERNLIGHT_COMPANION_URL . 'assets/js/instant-search.js',
		array(),
		FERNLIGHT_COMPANION_VERSION,
		array(
			'strategy'  => 'defer',
			'in_footer' => true,
		)
	);

	wp_localize_script(
		'fernlight-companion-instant-search',
		'fernInstantSearch',
		array(
			'restUrl'      => esc_url_raw( rest_url( 'wp/v2/posts' ) ),
			'nonce'        => wp_create_nonce( 'wp_rest' ),
			'noResults'    => __( 'No results found.', 'fernlight-companion' ),
			'searching'    => __( 'Searching…', 'fernlight-companion' ),
			'searchAria'   => __( 'Search results', 'fernlight-companion' ),
			'searchFailed' => __( 'Search failed', 'fernlight-companion' ),
		)
	);
	wp_enqueue_style( 'fernlight-companion-features', FERNLIGHT_COMPANION_URL . 'assets/css/features.min.css', array(), FERNLIGHT_COMPANION_VERSION );
	return $block_content;
}
add_filter( 'render_block_core/search', 'fernlight_enqueue_instant_search', 10, 2 );
