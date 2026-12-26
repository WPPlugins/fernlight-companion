<?php
/**
 * Fernlight Companion — auto "Keep reading" related grid + read-time helper.
 *
 * @package fernlight-companion
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Append an auto-generated "Keep reading" related grid after single post content.
 *
 * @param string $content Post content.
 * @return string
 */
function fernlight_auto_related_grid( $content ) {
	if ( ! is_singular( 'post' ) || ! in_the_loop() || ! is_main_query() ) {
		return $content;
	}

	if ( ! fernlight_show_post_extra( 'related_posts' ) || false !== strpos( $content, 'fern-no-related' ) ) {
		return $content;
	}

	if ( false !== strpos( $content, 'class="fern-related"' ) ) {
		return $content;
	}

	$post_id = get_the_ID();
	$cats    = get_the_category( $post_id );
	if ( empty( $cats ) ) {
		return $content;
	}
	$primary_cat_id = $cats[0]->term_id;

	$related_query = new WP_Query(
		array(
			'cat'                 => $primary_cat_id,
			'posts_per_page'      => 4,
			'orderby'             => 'date',
			'order'               => 'DESC',
			'ignore_sticky_posts' => true,
			'no_found_rows'       => true,
		)
	);

	// Reuse the category query cache across articles; exclude self after fetching.
	$related_query->posts      = array_slice(
		array_values(
			array_filter(
				$related_query->posts,
				static function ( $related_post ) use ( $post_id ) {
					return (int) $related_post->ID !== (int) $post_id;
				}
			)
		),
		0,
		3
	);
	$related_query->post_count = count( $related_query->posts );

	if ( ! $related_query->have_posts() ) {
		return $content;
	}

	ob_start();
	?>
<section class="fern-related">
	<div class="fern-related-inner">
	<span class="fern-eyebrow fern-eyebrow--lined"><?php esc_html_e( 'Keep reading', 'fernlight-companion' ); ?></span>
	<h2 class="fern-related-title"><?php esc_html_e( 'More from the blog', 'fernlight-companion' ); ?></h2>
	<div class="fern-related-grid">
		<?php
		$idx = 0;
		while ( $related_query->have_posts() ) :
			$related_query->the_post();
			$rel_cats = get_the_category();
			$rel_cat  = $rel_cats ? $rel_cats[0]->name : '';
			$bg_class = ( 1 === $idx % 3 ) ? ' sage' : '';
			$rt       = fernlight_estimate_read_time( get_the_content() );

			// Per-card pillar class — each related card derives from ITS OWN
			// post's primary category, not the parent post's. Cards in a grid
			// can therefore display three different pillar tints.
			$rel_pillar     = fernlight_pillar_class_for_post( get_the_ID() );
			$rel_card_class = 'fern-related-card' . ( '' !== $rel_pillar ? ' ' . $rel_pillar : '' );
			?>
		<a href="<?php the_permalink(); ?>" class="<?php echo esc_attr( $rel_card_class ); ?>">
		<div class="fern-related-img<?php echo esc_attr( $bg_class ); ?>">
			<span class="fern-post-cat"><?php echo esc_html( $rel_cat ); ?></span>
		</div>
		<div class="fern-related-body">
			<div class="fern-related-card-title"><?php the_title(); ?></div>
			<div class="fern-related-meta"><?php /* translators: %s: reading time in minutes. */ printf( esc_html__( '%s min read', 'fernlight-companion' ), esc_html( $rt ) ); ?></div>
		</div>
		</a>
			<?php
			++$idx;
		endwhile;
		wp_reset_postdata();
		?>
	</div>
	</div>
</section>
	<?php
	$related_html = ob_get_clean();

	return $content . $related_html;
}
add_filter( 'the_content', 'fernlight_auto_related_grid', 25 );

/**
 * Estimate reading time for a block of post content.
 *
 * @param string $content Post content (HTML allowed; tags are stripped before counting).
 * @return int Estimated minutes to read, minimum 1.
 */
function fernlight_estimate_read_time( $content ) {
	$words = str_word_count( wp_strip_all_tags( $content ) );
	$mins  = max( 1, (int) ceil( $words / 220 ) );
	return $mins;
}
