<?php
/**
 * Optional fallback search metadata.
 *
 * SEO is site functionality, so it belongs in Companion rather than the
 * Fernlight theme. WordPress core and dedicated SEO plugins retain ownership
 * of the document title; Companion only supplies a meta description when no
 * recognized SEO plugin is active.
 *
 * @package fernlight-companion
 */

defined( 'ABSPATH' ) || exit;

/**
 * Detect whether a dedicated SEO plugin should own metadata output.
 *
 * @return bool
 */
function fernlight_companion_has_seo_plugin_output() {
	$has_seo_plugin = defined( 'RANK_MATH_VERSION' )
		|| defined( 'WPSEO_VERSION' )
		|| defined( 'AIOSEO_VERSION' )
		|| defined( 'SEOPRESS_VERSION' )
		|| defined( 'THE_SEO_FRAMEWORK_VERSION' )
		|| function_exists( 'rank_math' )
		|| function_exists( 'YoastSEO' )
		|| function_exists( 'aioseo' )
		|| function_exists( 'seopress_init' )
		|| function_exists( 'the_seo_framework' )
		|| class_exists( 'RankMath' )
		|| class_exists( 'WPSEO_Frontend' )
		|| class_exists( 'AIOSEO\\Plugin\\AIOSEO' )
		|| class_exists( 'The_SEO_Framework\\Load' );

	return (bool) apply_filters( 'fernlight_companion_has_seo_plugin_output', $has_seo_plugin );
}

/**
 * Output a conservative fallback meta description.
 */
function fernlight_companion_output_meta_description() {
	if ( is_admin() || fernlight_companion_has_seo_plugin_output() ) {
		return;
	}

	$description = '';

	if ( is_singular() ) {
		$post = get_post();

		if ( $post instanceof WP_Post ) {
			$description = has_excerpt( $post )
				? get_the_excerpt( $post )
				: wp_trim_words( wp_strip_all_tags( strip_shortcodes( $post->post_content ) ), 28, '' );
		}
	} elseif ( is_archive() ) {
		$description = wp_strip_all_tags( get_the_archive_description() );
	} elseif ( is_search() ) {
		$description = sprintf(
			/* translators: %s: search query. */
			__( 'Search results for %s.', 'fernlight-companion' ),
			get_search_query()
		);
	}

	if ( '' === trim( $description ) ) {
		$description = get_bloginfo( 'description' );
	}

	if ( '' === trim( $description ) ) {
		$description = sprintf(
			/* translators: %s: site name. */
			__( 'Editorial writing, notes, and resources from %s.', 'fernlight-companion' ),
			get_bloginfo( 'name' )
		);
	}

	printf(
		'<meta name="description" content="%s">' . "\n",
		esc_attr( wp_trim_words( wp_strip_all_tags( $description ), 32, '' ) )
	);
}
add_action( 'wp_head', 'fernlight_companion_output_meta_description', 3 );
