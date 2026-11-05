<?php
/**
 * Styled RSS/Atom feed support.
 *
 * Adds an XML stylesheet processing instruction for browsers while preserving
 * feed-reader compatibility. Feed readers ignore the instruction; browsers can
 * render a quiet Fernlight-branded feed page.
 *
 * @package fernlight-companion
 */

defined( 'ABSPATH' ) || exit;

/**
 * Return the public feed XSL URL.
 *
 * @return string
 */
function fernlight_feed_stylesheet_url() {
	return FERNLIGHT_COMPANION_URL . 'assets/feed/fernlight-feed.xsl';
}

/**
 * Print an XML stylesheet processing instruction.
 */
function fernlight_print_feed_stylesheet_pi() {
	printf(
		'<?xml-stylesheet type="text/xsl" href="%s" ?>' . "\n",
		esc_url( fernlight_feed_stylesheet_url() )
	);
}
add_action( 'rss_tag_pre', 'fernlight_print_feed_stylesheet_pi' );

/**
 * Wrap the core Atom renderer with a bounded buffer for the stylesheet PI.
 *
 * @param bool $for_comments Whether to render the comments feed.
 */
function fernlight_render_styled_atom_feed( $for_comments ) {
	ob_start();
	try {
		do_feed_atom( $for_comments );
		$feed = ob_get_contents();
	} finally {
		ob_end_clean();
	}
	// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core-generated XML; only the escaped stylesheet PI is inserted.
	echo fernlight_inject_feed_stylesheet_pi( $feed );
}

/**
 * Replace only the standard core Atom callback, preserving other feed hooks.
 */
function fernlight_register_styled_atom_feed() {
	$priority = has_action( 'do_feed_atom', 'do_feed_atom' );
	if ( false !== $priority ) {
		remove_action( 'do_feed_atom', 'do_feed_atom', $priority );
		add_action( 'do_feed_atom', 'fernlight_render_styled_atom_feed', $priority, 1 );
	}
}
add_action( 'init', 'fernlight_register_styled_atom_feed' );

/**
 * Inject the stylesheet PI after an XML declaration.
 *
 * @param string $buffer Feed XML.
 * @return string
 */
function fernlight_inject_feed_stylesheet_pi( $buffer ) {
	if ( false !== strpos( $buffer, 'xml-stylesheet' ) ) {
		return $buffer;
	}

	return preg_replace(
		'/^(<\?xml[^>]+>\s*)/',
		sprintf( '$1<?xml-stylesheet type="text/xsl" href="%s" ?>' . "\n", esc_url( fernlight_feed_stylesheet_url() ) ),
		$buffer,
		1
	);
}
