<?php
/**
 * Term accent helpers — one source of truth for assigning site taxonomies
 * (categories by default, tags when opted in) to the theme's four visual
 * accent classes.
 *
 * Used by:
 *   - body_class filter on singular posts (cascade-styled accents)
 *   - fernlight/post-hero render.php (hero band background)
 *   - fernlight/post-callout render.php (callout border)
 *   - fernlight/related-grid render.php (per-card pillar)
 *   - fernlight_blog_grid shortcode (per-card accent)
 *   - fernlight_auto_related_grid filter (per-card accent)
 *
 * @package fernlight-companion
 */

defined( 'ABSPATH' ) || exit;

/**
 * Build a stable term slug → accent modifier class map.
 *
 * Terms are ordered by term ID, so adding posts cannot reshuffle a
 * site's established colors. Child and empty terms are included so the
 * same term always receives the same accent wherever it appears.
 *
 * The source taxonomy is controlled by `fernlight_pillar_term_source`
 * (`category` by default, `tag` optional).
 *
 * @return array<string,string>
 */
function fernlight_pillar_slug_class_map() {
	static $map = null;

	if ( null !== $map ) {
		return $map;
	}

	$accent_classes = array(
		'is-accent-1',
		'is-accent-2',
		'is-accent-3',
		'is-accent-4',
	);
	$accent_classes = apply_filters( 'fernlight_pillar_accent_classes', $accent_classes );

	$source = fernlight_pillar_accent_term_source();
	$terms  = get_terms(
		array(
			'taxonomy'   => $source,
			'orderby'    => 'term_id',
			'order'      => 'ASC',
			'hide_empty' => false,
		)
	);
	$map    = array();

	if ( empty( $accent_classes ) || is_wp_error( $terms ) ) {
		return $map;
	}

	foreach ( array_values( $terms ) as $index => $term ) {
		$map[ $term->slug ] = $accent_classes[ $index % count( $accent_classes ) ];
	}

	/**
	 * Filter the complete pillar term map.
	 *
	 * @param array<string,string> $map    Term slug to class map.
	 * @param WP_Term[]            $terms  Terms ordered by term ID.
	 */
	$map = apply_filters( 'fernlight_pillar_slug_class_map', $map, $terms, $source );
	return $map;
}

/**
 * Resolve configured pillar term source safely.
 *
 * @return string `category` or `tag`.
 */
function fernlight_pillar_accent_term_source() {
	$source = get_option( 'fernlight_pillar_term_source', 'category' );
	$source = in_array( $source, array( 'category', 'tag' ), true ) ? $source : 'category';

	$source = apply_filters( 'fernlight_pillar_term_source', $source );
	return in_array( $source, array( 'category', 'tag' ), true ) ? $source : 'category';
}

/**
 * Resolve a post's configured pillar terms.
 *
 * @param int|WP_Post|null $post_or_id  Post ID or object; null = current post in loop.
 * @return WP_Term[]
 */
function fernlight_pillar_terms_for_post( $post_or_id = null ) {
	$post_id = 0;
	if ( null === $post_or_id ) {
		$post_id = get_the_ID();
	} elseif ( is_object( $post_or_id ) && isset( $post_or_id->ID ) ) {
		$post_id = (int) $post_or_id->ID;
	} else {
		$post_id = (int) $post_or_id;
	}
	if ( $post_id <= 0 ) {
		return array();
	}

	$source = fernlight_pillar_accent_term_source();
	$terms  = ( 'tag' === $source ) ? get_the_terms( $post_id, 'post_tag' ) : get_the_category( $post_id );
	if ( ! is_array( $terms ) || empty( $terms ) ) {
		return array();
	}

	usort(
		$terms,
		function ( $a, $b ) {
			$a_id = isset( $a->term_id ) ? (int) $a->term_id : 0;
			$b_id = isset( $b->term_id ) ? (int) $b->term_id : 0;
			if ( $a_id === $b_id ) {
				return 0;
			}
			return ( $a_id < $b_id ) ? -1 : 1;
		}
	);

	return $terms;
}

/**
 * Resolve a term slug to its pillar modifier class.
 * Returns empty string for unknown slugs.
 *
 * @param string $slug Term slug to resolve.
 * @return string
 */
function fernlight_pillar_class_for_slug( $slug ) {
	$map = fernlight_pillar_slug_class_map();
	return isset( $map[ $slug ] ) ? $map[ $slug ] : '';
}

/**
 * Resolve a post's configured pillar term to its pillar modifier class.
 * Returns empty string when no term resolves.
 *
 * @param int|WP_Post|null $post_or_id  Post ID or object; null = current post in loop.
 * @return string
 */
function fernlight_pillar_class_for_post( $post_or_id = null ) {
	$post_id = 0;
	if ( null === $post_or_id ) {
		$post_id = get_the_ID();
	} elseif ( is_object( $post_or_id ) && isset( $post_or_id->ID ) ) {
		$post_id = (int) $post_or_id->ID;
	} else {
		$post_id = (int) $post_or_id;
	}
	if ( $post_id <= 0 ) {
		return '';
	}

	$terms = fernlight_pillar_terms_for_post( $post_id );
	if ( empty( $terms ) ) {
		return '';
	}

	return fernlight_pillar_class_for_slug( $terms[0]->slug );
}

/**
 * Body_class filter — adds the post's pillar class to <body> on singular posts
 * so accent rules (.fern-divider, .pull-quote) can scope via cascade without
 * needing each block to know its post's pillar.
 *
 * Example resulting rule: `body.is-accent-1 .fern-divider { background:var(--deep) }`.
 *
 * @param string[] $classes Current body classes.
 * @return string[]
 */
function fernlight_pillar_body_class( $classes ) {
	if ( ! is_singular( 'post' ) ) {
		return $classes;
	}
	$pillar = fernlight_pillar_class_for_post( get_queried_object_id() );
	if ( '' !== $pillar ) {
		$classes[] = $pillar;
		$classes[] = 'has-pillar-color';
	}
	return $classes;
}
add_filter( 'body_class', 'fernlight_pillar_body_class' );

/**
 * Resolve a permalink-style URL on this site to a post object by extracting
 * the slug and looking it up. Host-independent (works whether the URL points
 * at prod or dev). Used by the content filter to attach per-card pillar
 * classes to legacy raw-HTML related-grid cards.
 *
 * @param string $url Site URL to resolve to a post object.
 * @return WP_Post|null
 */
function fernlight_pillar_post_from_url( $url ) {
	$path = wp_parse_url( $url, PHP_URL_PATH );
	if ( ! $path ) {
		return null;
	}
	$slug = trim( $path, '/' );
	if ( '' === $slug ) {
		return null;
	}
	$found_post = get_page_by_path( $slug, OBJECT, 'post' );
	return $found_post ? $found_post : null;
}

/**
 * The_content filter — inject pillar modifier classes into legacy raw-HTML
 * markup used by posts and pages authored before the fernlight/* blocks shipped.
 *
 * Five transformations, each idempotent (skips elements already classed):
 *   1. `<section class="fern-post-hero...">`     ← add the parent's pillar class (post-only)
 *   2. `<div class="fern-post-callout...">`      ← add the parent's pillar class (post-only)
 *   3. `<a class="fern-related-card" href=...>`  ← add the LINKED post's pillar class
 *   4. `<a class="fern-path-card" href=...>`     ← add the LINKED post's pillar class
 *   5. `<a class="fern-topic-browse-card" href=/category|tag/{slug}/...>` ← add the
 *      category or tag pillar class.
 *
 * Runs at priority 30 so it sees the post body plus output appended by the
 * post-navigation and related-grid filters.
 * Idempotency means it's safe even when the fernlight/* blocks already emitted the class.
 *
 * Guard is `is_singular()` (post OR page) since transformations 3-5 also fire
 * inside page content. Transformations 1-2 are bounded to
 * posts because pages don't carry a single dominant pillar.
 *
 * @param string $content Post content.
 * @return string
 */
function fernlight_pillar_inject_inpost_classes( $content ) {
	if ( ! is_singular() || ! in_the_loop() || ! is_main_query() ) {
		return $content;
	}

	$is_post     = ( 'post' === get_post_type( get_the_ID() ) );
	$post_pillar = $is_post ? fernlight_pillar_class_for_post( get_the_ID() ) : '';

	$known_pillar_re = '#\bis-accent-[1-4]\b#';

	// 1) Hero — single occurrence per post (skipped on pages: no dominant pillar).
	if ( '' !== $post_pillar ) {
		$content = preg_replace_callback(
			'#(<section\b[^>]*\bclass=")([^"]*\bfern-post-hero\b[^"]*)("[^>]*>)#i',
			function ( $m ) use ( $post_pillar, $known_pillar_re ) {
				if ( preg_match( $known_pillar_re, $m[2] ) ) {
					return $m[0];
				}
				return $m[1] . $m[2] . ' ' . $post_pillar . $m[3];
			},
			$content
		);

		// 2) Callout — single occurrence per post.
		$content = preg_replace_callback(
			'#(<div\b[^>]*\bclass=")([^"]*\bfern-post-callout\b[^"]*)("[^>]*>)#i',
			function ( $m ) use ( $post_pillar, $known_pillar_re ) {
				if ( preg_match( $known_pillar_re, $m[2] ) ) {
					return $m[0];
				}
				return $m[1] . $m[2] . ' ' . $post_pillar . $m[3];
			},
			$content
		);
	}

	// 3-6) Card links — walk every <a> tag once and dispatch by class.
	// .fern-related-card     → pillar from LINKED post (href = permalink)
	// .fern-path-card        → pillar from LINKED post (href = permalink)  [start-here]
	// .fern-post-card        → pillar from LINKED post (href = permalink)  [homepage Latest Reads]
	// .fern-topic-browse-card → pillar from term slug embedded in href
	// (href = /category/{slug}/ or /tag/{slug}/)
	$content = preg_replace_callback(
		'#<a\b([^>]+)>#i',
		function ( $m ) use ( $known_pillar_re ) {
			$attrs = $m[1];

			// Quick reject: is this one of the card types we care about?
			$is_related = ( false !== strpos( $attrs, 'fern-related-card' ) );
			$is_path    = ( false !== strpos( $attrs, 'fern-path-card' ) );
			$is_post    = ( false !== strpos( $attrs, 'fern-post-card' ) );
			$is_topic   = ( false !== strpos( $attrs, 'fern-topic-browse-card' ) );
			if ( ! ( $is_related || $is_path || $is_post || $is_topic ) ) {
				return $m[0];
			}

			// Idempotent — skip if already pillar-classed.
			if ( preg_match( $known_pillar_re, $attrs ) ) {
				return $m[0];
			}

			if ( ! preg_match( '#\bhref="([^"]+)"#', $attrs, $hm ) ) {
				return $m[0];
			}
			$href = $hm[1];

			$card_pillar = '';
			if ( $is_topic ) {
				// /category/{slug}/ or /tag/{slug}/ — extract slug after taxonomy segment.
				$path = wp_parse_url( $href, PHP_URL_PATH );
				if ( $path && preg_match( '#/(?:category|tag)/([^/]+)/?#', $path, $cm ) ) {
					$card_pillar = fernlight_pillar_class_for_slug( $cm[1] );
				}
			} else {
				// related-card, path-card, or post-card — resolve href to a post.
				$linked = fernlight_pillar_post_from_url( $href );
				if ( $linked ) {
					$card_pillar = fernlight_pillar_class_for_post( $linked );
				}
			}

			if ( '' === $card_pillar ) {
				return $m[0];
			}

			$new_attrs = preg_replace(
				'#\bclass="([^"]*)"#',
				'class="$1 ' . $card_pillar . '"',
				$attrs,
				1
			);
			return '<a' . $new_attrs . '>';
		},
		$content
	);

	return $content;
}
add_filter( 'the_content', 'fernlight_pillar_inject_inpost_classes', 30 );

/**
 * Add pillared color classes to archive card wrappers rendered by core block
 * queries (specifically `.fern-blog-card` from the theme templates).
 *
 * This keeps the same term-source switching (`category` or `tag`) and accent
 * assignment used by single-post surfaces, while ensuring theme query-loop
 * cards also receive per-card color classes.
 *
 * @param string[] $classes CSS classes applied by `post_class()`.
 * @param string[] $extra   Extra classes passed to `post_class()`.
 * @param int      $post_id Optional post ID.
 * @return string[]
 */
function fernlight_inject_pillar_class_on_blog_cards( $classes, $extra, $post_id ) {
	$post = get_post( $post_id );
	if ( ! $post || 'post' !== $post->post_type ) {
		return $classes;
	}

	if ( ! in_array( 'fern-blog-card', (array) $classes, true ) ) {
		return $classes;
	}

	$pillar_class = fernlight_pillar_class_for_post( $post );
	if ( '' === $pillar_class || in_array( $pillar_class, $classes, true ) ) {
		return $classes;
	}

	$classes[] = $pillar_class;

	return array_values( array_unique( $classes ) );
}
add_filter( 'post_class', 'fernlight_inject_pillar_class_on_blog_cards', 10, 3 );

/**
 * Class core query-loop card wrappers (`fern-blog-card`) by URL-resolved
 * linked post so the theme's archive surfaces inherit the same pillar source
 * rule.
 *
 * This is a post-class backstop for non-block templates where `post_class()`
 * is not used (for example: legacy block-template markup that hard-codes
 * `className` on `<article>` wrappers).
 *
 * @param string $block_content Full rendered block HTML.
 * @param array  $block         Block metadata.
 * @return string
 */
function fernlight_query_cards_add_pillar_classes( $block_content, $block ) {
	if ( 'core/query' !== $block['blockName'] ) {
		return $block_content;
	}

	if (
		false === strpos( $block_content, 'fern-blog-card' ) &&
		false === strpos( $block_content, 'fern-post-card' ) &&
		false === strpos( $block_content, 'fern-path-card' ) &&
		false === strpos( $block_content, 'fern-topic-browse-card' )
	) {
		return $block_content;
	}

	$updated = preg_replace_callback(
		'#<article\b(?=[^>]*\bclass="[^"]*\b(fern-blog-card|fern-post-card|fern-path-card|fern-topic-browse-card)\b[^"]*")[^>]*>.*?</article>#is',
		function ( $matches ) {
			$article = $matches[0];

			if ( preg_match( '/\bis-accent-[1-4]\b/i', $article ) ) {
				return $article;
			}

			if ( ! preg_match( '#<a\b[^>]*\bhref="([^"]+)"#i', $article, $href_m ) ) {
				return $article;
			}
			$href = $href_m[1];

			$classes = '';
			if ( preg_match( '/\bclass="([^"]*)"/i', $article, $class_m ) ) {
				$classes = $class_m[1];
			}

			$pillar = '';

			if ( preg_match( '/\bfern-topic-browse-card\b/i', $classes ) ) {
				$path = wp_parse_url( $href, PHP_URL_PATH );
				if ( $path && preg_match( '#/(?:category|tag)/([^/]+)/?#', $path, $cm ) ) {
					$pillar = fernlight_pillar_class_for_slug( $cm[1] );
				}
			} else {
				// path-card, post-card, and blog-card map from linked posts.
				$post = fernlight_pillar_post_from_url( $href );
				if ( $post ) {
					$pillar = fernlight_pillar_class_for_post( $post );
				}
			}

			if ( '' === $pillar ) {
				return $article;
			}

			if ( '' === $classes ) {
				return $article;
			}

			$class_list = preg_split( '/\s+/', trim( $classes ) );
			if ( in_array( $pillar, $class_list, true ) ) {
				return $article;
			}
			$class_list[] = $pillar;
			$replacement  = implode( ' ', array_values( array_unique( $class_list ) ) );

			return preg_replace(
				'/class="[^"]*"/i',
				'class="' . esc_attr( $replacement ) . '"',
				$article,
				1
			);
		},
		$block_content
	);

	return ( is_string( $updated ) ? $updated : $block_content );
}
add_filter( 'render_block', 'fernlight_query_cards_add_pillar_classes', 20, 2 );
