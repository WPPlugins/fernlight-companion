<?php
/**
 * Fernlight — block registration bootstrapper.
 *
 * Scans inc/blocks/ for any directory containing a block.json and registers
 * each as a block type. New blocks dropped into inc/blocks/<slug>/ with a
 * valid block.json + render.php + index.js are picked up automatically.
 *
 * @package fernlight-companion
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Register every fernlight/* block declared under inc/blocks/.
 */
function fernlight_register_blocks() {
	$blocks_dir = trailingslashit( FERNLIGHT_COMPANION_DIR . 'inc/blocks' );

	if ( ! is_dir( $blocks_dir ) ) {
		return;
	}

	$entries = scandir( $blocks_dir );
	if ( ! $entries ) {
		return;
	}

	foreach ( $entries as $entry ) {
		if ( '.' === $entry || '..' === $entry || ! is_dir( $blocks_dir . $entry ) ) {
			continue;
		}
		$block_json = $blocks_dir . $entry . '/block.json';
		if ( file_exists( $block_json ) ) {
			register_block_type( $blocks_dir . $entry );
		}
	}
}
add_action( 'init', 'fernlight_register_blocks' );

/**
 * Filter block category so Fernlight blocks land under a consistent group in the
 * inserter. Optional — purely UX in the editor sidebar.
 *
 * @param array[] $categories Registered block categories.
 * @return array[]
 */
function fernlight_add_block_category( $categories ) {
	$found = false;
	foreach ( $categories as $block_cat ) {
		if ( isset( $block_cat['slug'] ) && 'fernlight' === $block_cat['slug'] ) {
			$found = true;
			break;
		}
	}
	if ( ! $found ) {
		$categories[] = array(
			'slug'  => 'fernlight',
			'title' => __( 'Fernlight', 'fernlight-companion' ),
			'icon'  => null,
		);
	}
	return $categories;
}
add_filter( 'block_categories_all', 'fernlight_add_block_category' );
