<?php
/**
 * Cache purge integrations for Fernlight global style changes.
 *
 * @package fernlight-companion
 */

defined( 'ABSPATH' ) || exit;

/**
 * Purge page caches when the global styles post is saved.
 *
 * WordPress outputs the active palette's --wp--preset--color--* CSS variables
 * as an inline <style> block inside cached HTML. Full-page caches need clearing
 * after Site Editor or wizard style changes so visitors see the current tokens.
 */
function fernlight_purge_cache_on_global_styles_save() {
	do_action( 'litespeed_purge_all' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Third-party LiteSpeed hook.

	if ( function_exists( 'rocket_clean_domain' ) ) {
		rocket_clean_domain();
	}

	if ( function_exists( 'w3tc_flush_all' ) ) {
		w3tc_flush_all();
	}

	if ( function_exists( 'wp_cache_clear_cache' ) ) {
		wp_cache_clear_cache();
	}

	if ( function_exists( 'sg_cachepress_purge_cache' ) ) {
		sg_cachepress_purge_cache();
	}

	if ( function_exists( 'breeze_clear_all_cache' ) ) {
		breeze_clear_all_cache();
	}

	if ( method_exists( 'autoptimizeCache', 'clearall' ) ) {
		autoptimizeCache::clearall();
	}

	if ( function_exists( 'wp_clean_theme_json_cache' ) ) {
		wp_clean_theme_json_cache();
	}
}
add_action( 'save_post_wp_global_styles', 'fernlight_purge_cache_on_global_styles_save' );
add_action( 'rest_after_insert_wp_global_styles', 'fernlight_purge_cache_on_global_styles_save' );
