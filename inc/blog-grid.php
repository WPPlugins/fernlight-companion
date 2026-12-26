<?php
/**
 * Fernlight Companion — [fernlight_blog_grid] shortcode + wpautop fixups.
 *
 * A term-filterable post-card grid. The theme ships a core Query Loop
 * fallback in its archive template; this shortcode is an enhancement.
 *
 * @package fernlight-companion
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Render the [fernlight_blog_grid] shortcode.
 *
 * @param array $atts Shortcode attributes.
 * @return string
 */
function fernlight_blog_grid_shortcode( $atts ) {
	$atts = shortcode_atts(
		array(
			'per_page'     => 12,
			'show_filters' => 'true',  // pass "false" to hide filter pills (use on category archives).
		),
		$atts,
		'fernlight_blog_grid'
	);

	$per_page = absint( $atts['per_page'] );
	if ( $per_page < 1 ) {
		$per_page = 12;
	}

	$per_page = min( 100, $per_page );

	$show_filters = ( 'false' !== strtolower( sanitize_text_field( $atts['show_filters'] ) ) );

	// Build the filter config from the configured pillar term source (`category` or
	// `tag`). `rule` is the colored bar above the card title; `class` is a
	// per-term modifier on .fern-blog-card. Rule colors rotate through the palette
	// so any number of terms gets a consistent, theme-coherent treatment.
	// Filter `fernlight_blog_grid_categories` to customize the set.
	$pillar_source = fernlight_pillar_accent_term_source();
	$rule_cycle    = array( 'sage', 'cool', 'mid', 'pale' );
	$pillars       = array();

	if ( 'tag' === $pillar_source ) {
		$terms = get_tags(
			array(
				'orderby'    => 'count',
				'order'      => 'DESC',
				'hide_empty' => true,
			)
		);
		if ( is_wp_error( $terms ) ) {
			$terms = array();
		}
	} else {
		$terms = get_categories(
			array(
				'orderby'    => 'count',
				'order'      => 'DESC',
				'hide_empty' => true,
				'parent'     => 0,
			)
		);
		if ( is_wp_error( $terms ) ) {
			$terms = array();
		}
	}

	if ( 'tag' !== $pillar_source ) {
		$default_category = (int) get_option( 'default_category' );
		// Omit the default filter button without an exclusion in the term query.
		$terms = array_filter(
			(array) $terms,
			static function ( $term ) use ( $default_category ) {
				return (int) $term->term_id !== $default_category;
			}
		);
	}

	foreach ( array_values( (array) $terms ) as $i => $term ) {
		$pillars[ $term->slug ] = array(
			'slug'  => $term->slug,
			'label' => $term->name,
			'rule'  => $rule_cycle[ $i % count( $rule_cycle ) ],
			'class' => fernlight_pillar_class_for_slug( $term->slug ),
		);
	}
	/** Allow themes/child themes to override the filter set entirely. */
	$pillars = apply_filters( 'fernlight_blog_grid_categories', $pillars );

	// Auto-detect the current term from the archive context so the shortcode
	// filters posts to that same term.
	$current = isset( $_GET['pillar'] ) ? sanitize_key( wp_unslash( $_GET['pillar'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public read-only GET filter, no nonce required.
	if ( ! array_key_exists( $current, $pillars ) ) {
		$current = '';
	}
	if ( '' === $current ) {
		$queried_term = ( is_category() || is_tag() ) ? get_queried_object() : null;
		$queried_slug = $queried_term ? $queried_term->slug : '';
		foreach ( $pillars as $key => $p ) {
			if ( $queried_slug === $p['slug'] ) {
				$current = $key;
				break;
			}
		}
	}

	$paged = isset( $_GET['paged'] ) ? max( 1, absint( wp_unslash( $_GET['paged'] ) ) ) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public read-only GET parameter, no nonce required.
	if ( is_paged() ) {
		$paged = max( $paged, get_query_var( 'paged', 1 ) );
	}

	$query_args = array(
		'post_type'      => 'post',
		'post_status'    => 'publish',
		'posts_per_page' => $per_page,
		'paged'          => $paged,
		'orderby'        => 'date',
		'order'          => 'DESC',
	);

	if ( $current ) {
		if ( 'tag' === $pillar_source ) {
			$query_args['tag'] = $pillars[ $current ]['slug'];
		} else {
			$query_args['category_name'] = $pillars[ $current ]['slug'];
		}
	}

	$query    = new WP_Query( $query_args );
	$base_url = fernlight_posts_index_url();
	$base_url = apply_filters( 'fernlight_blog_grid_base_url', $base_url );

	wp_enqueue_style( 'fernlight-companion-blocks', FERNLIGHT_COMPANION_URL . 'assets/css/blocks.min.css', array(), FERNLIGHT_COMPANION_VERSION );

	ob_start();
	?>

	<section class="fern-blog-section">
		<div class="fern-blog-inner">

		<?php if ( $show_filters ) : ?>
		<div class="fern-blog-filter">
			<a href="<?php echo esc_url( $base_url ); ?>" class="fern-blog-filter-pill <?php echo '' === $current ? 'is-active' : ''; ?>"><?php esc_html_e( 'All', 'fernlight-companion' ); ?></a>
			<?php foreach ( $pillars as $key => $p ) : ?>
			<a href="<?php echo esc_url( add_query_arg( 'pillar', $key, $base_url ) ); ?>"
				class="fern-blog-filter-pill <?php echo $current === $key ? 'is-active' : ''; ?>">
				<?php echo esc_html( $p['label'] ); ?>
			</a>
			<?php endforeach; ?>
		</div>
		<?php endif; ?>

		<?php if ( $query->have_posts() ) : ?>

			<div class="fern-blog-grid">
			<?php
			while ( $query->have_posts() ) :
				$query->the_post();
				$post_terms  = fernlight_pillar_terms_for_post( get_the_ID() );
				$card_pillar = null;
				foreach ( $post_terms as $post_term ) {
					foreach ( $pillars as $k => $p ) {
						if ( $post_term->slug === $p['slug'] ) {
							$card_pillar = $p;
							break 2;
						}
					}
				}
				if ( ! $card_pillar ) {
					// Fall back to the post's first configured term, or the site name.
					$first_term  = ! empty( $post_terms ) ? $post_terms[0]->name : get_bloginfo( 'name' );
					$card_pillar = array(
						'label' => $first_term,
						'rule'  => 'sage',
						'class' => '',
					);
				}
				$card_class = 'fern-blog-card' . ( ! empty( $card_pillar['class'] ) ? ' ' . $card_pillar['class'] : '' );

				if ( has_excerpt() ) {
					$excerpt = get_the_excerpt();
				} else {
					// Strip the post hero section (eyebrow + h1 + meta) before
					// computing the excerpt — otherwise wp_trim_words grabs the
					// title and read-time as the first 24 words and they appear
					// duplicated inside the card. Also strip the trailing
					// `fern-related` and `fern-post-callout` blocks for cleanliness.
					$body    = get_the_content();
					$body    = preg_replace( '#<section[^>]*class="[^"]*fern-post-hero[^"]*"[^>]*>.*?</section>#s', '', $body );
					$body    = preg_replace( '#<section[^>]*class="[^"]*fern-related[^"]*"[^>]*>.*?</section>#s', '', $body );
					$body    = preg_replace( '#<div[^>]*class="[^"]*fern-post-callout[^"]*"[^>]*>.*?</div>#s', '', $body );
					$excerpt = wp_trim_words( $body, 24, '&hellip;' );
				}
				$date_short = get_the_date( 'M j' );
				// Compute read time — same 220 wpm formula used in fernlight/post-hero render.
				$card_word_count = str_word_count( wp_strip_all_tags( get_the_content() ) );
				$card_read_time  = max( 1, (int) ceil( $card_word_count / 220 ) );
				?>
				<a href="<?php the_permalink(); ?>" class="<?php echo esc_attr( $card_class ); ?>">
				<div class="fern-blog-meta">
					<span class="fern-blog-cat"><?php echo esc_html( $card_pillar['label'] ); ?></span>
					<span class="fern-blog-meta-sep">&middot;</span>
					<span class="fern-blog-readtime"><?php /* translators: %s: reading time in minutes. */ printf( esc_html__( '%s min read', 'fernlight-companion' ), esc_html( $card_read_time ) ); ?></span>
					<span class="fern-blog-meta-sep">&middot;</span>
					<span class="fern-blog-date"><?php echo esc_html( $date_short ); ?></span>
				</div>
				<div class="fern-blog-rule fern-blog-rule--<?php echo esc_attr( $card_pillar['rule'] ); ?>"></div>
				<h3 class="fern-blog-title"><?php the_title(); ?></h3>
				<p class="fern-blog-excerpt"><?php echo esc_html( $excerpt ); ?></p>
				<span class="fern-blog-link"><?php esc_html_e( 'Read more', 'fernlight-companion' ); ?> &rarr;</span>
				</a>
			<?php endwhile; ?>
			</div>

			<?php
			$total_pages = $query->max_num_pages;
			if ( $total_pages > 1 ) :
				$base_query = array();
				if ( $current ) {
					$base_query['pillar'] = $current;
				}
				?>
			<nav class="fern-blog-pagination" aria-label="<?php esc_attr_e( 'Posts pagination', 'fernlight-companion' ); ?>">
				<?php
				if ( $paged > 1 ) :
					$prev_query = array_merge( $base_query, array( 'paged' => $paged - 1 ) );
					if ( 1 === $prev_query['paged'] ) {
						unset( $prev_query['paged'] );
					}
					$prev_url = add_query_arg( $prev_query, $base_url );
					?>
				<a href="<?php echo esc_url( $prev_url ); ?>" class="fern-blog-pagination-link">&larr; <?php esc_html_e( 'Newer', 'fernlight-companion' ); ?></a>
				<?php endif; ?>

				<span class="fern-blog-pagination-current">
				<?php
				/* translators: 1: current page number, 2: total number of pages. */
				printf( esc_html__( 'Page %1$d of %2$d', 'fernlight-companion' ), intval( $paged ), intval( $total_pages ) );
				?>
				</span>

				<?php
				if ( $paged < $total_pages ) :
					$next_query = array_merge( $base_query, array( 'paged' => $paged + 1 ) );
					$next_url   = add_query_arg( $next_query, $base_url );
					?>
				<a href="<?php echo esc_url( $next_url ); ?>" class="fern-blog-pagination-link"><?php esc_html_e( 'Older', 'fernlight-companion' ); ?> &rarr;</a>
				<?php endif; ?>
			</nav>
			<?php endif; ?>

		<?php else : ?>
			<div class="fern-blog-empty">
			<p><?php esc_html_e( 'No posts found for this filter yet.', 'fernlight-companion' ); ?> <a href="<?php echo esc_url( $base_url ); ?>"><?php esc_html_e( 'Show all posts', 'fernlight-companion' ); ?></a>.</p>
			</div>
			<?php
		endif;
		wp_reset_postdata();
		?>

		</div>
	</section>

	<?php
	$output = ob_get_clean();
	// Strip whitespace BETWEEN tags so WP's `wpautop` filter doesn't see
	// double-newlines and inject stray <p>, </p>, <br /> into the markup
	// (which was breaking card nesting and causing the cards to render
	// as huge / overlapping when the shortcode runs through the_content).
	$output = preg_replace( '/>\s+</', '><', $output );
	return $output;
}
add_shortcode( 'fernlight_blog_grid', 'fernlight_blog_grid_shortcode' );

/**
 * Defeat wpautop mangling our [fernlight_blog_grid] shortcode output.
 *
 * In a block theme, the `core/shortcode` block's render callback is
 * `render_block_core_shortcode()` which calls `do_shortcode( wpautop( $content ) )`.
 * wpautop wraps the shortcode tag in <p>...</p> before do_shortcode runs,
 * leaving stray <p>/</p> tags around our <section> and around each
 * inline <a class="fern-blog-card"> when the wpautop logic encounters block
 * elements inside what it thinks is a paragraph. The_content filters don't
 * help because the block render happens in a separate path. Hook into
 * `render_block` instead and clean up the post-shortcode block output.
 */
add_filter(
	'render_block',
	function ( $block_content, $block ) {
		if ( ! isset( $block['blockName'] ) || 'core/shortcode' !== $block['blockName'] ) {
			return $block_content;
		}
		if ( false === strpos( $block_content, 'fern-blog-section' ) ) {
			return $block_content;
		}
		// Targeted strikes against the specific wpautop artifacts. Don't use a
		// blanket `</?p>` regex — it eats the legit </p> of <p class="fern-blog-excerpt">
		// and leaves it unclosed, which causes the entire card to nest inside the
		// excerpt and adjacent cards to overlap.
		//
		// 1. </p> right after <a class="fern-blog-card">.
		$block_content = preg_replace( '#(<a[^>]+class="fern-blog-card"[^>]*>)\s*</p>#', '$1', $block_content );
		// 2. <p> right before <span class="fern-blog-link">
		$block_content = preg_replace( '#<p>\s*(<span[^>]+class="fern-blog-link")#', '$1', $block_content );
		// 3. </p> right after the read-more </span>, before </a>
		$block_content = preg_replace( '#(<span[^>]+class="fern-blog-link"[^>]*>[^<]*</span>)\s*</p>#', '$1', $block_content );
		// 4. <p> right before <section>, <div>, or <a> (block-level after wrap)
		$block_content = preg_replace( '#<p>\s*(<(?:section|div|a)\s)#', '$1', $block_content );
		// 5. </p> right after </section> or </div> wrappers
		$block_content = preg_replace( '#(</(?:section|div)>)\s*</p>#', '$1', $block_content );
		// 6. Stray <br /> tags
		$block_content = preg_replace( '#<br\s*/?>#i', '', $block_content );
		return $block_content;
	},
	10,
	2
);
