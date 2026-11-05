<?php
/**
 * Per-term accent color override via term meta.
 *
 * Adds a "Fernlight accent colour" field on category and tag Add / Edit screens.
 * When set (1–4), that term is pinned to the chosen accent class regardless
 * of its position in the auto round-robin assigned by pillar.php.
 *
 * Hooking onto the `fernlight_pillar_slug_class_map` filter means pillar.php
 * requires no changes and the static cache is populated once then patched here.
 *
 * @package fernlight-companion
 */

defined( 'ABSPATH' ) || exit;

// -------------------------------------------------------------------------
// Term meta registration
// -------------------------------------------------------------------------

/**
 * Register `fernlight_accent` on category and tag taxonomies.
 */
function fernlight_register_accent_meta() {
	$taxonomies = array( 'category', 'post_tag' );
	foreach ( $taxonomies as $taxonomy ) {
		register_term_meta(
			$taxonomy,
			'fernlight_accent',
			array(
				'type'              => 'integer',
				'description'       => 'Fernlight accent number (1–4). 0 = auto.',
				'single'            => true,
				'default'           => 0,
				'sanitize_callback' => 'fernlight_sanitize_accent_meta',
				'show_in_rest'      => false,
			)
		);
	}
}
add_action( 'init', 'fernlight_register_accent_meta' );

/**
 * Clamp to 0–4; anything outside is treated as auto (0).
 *
 * @param mixed $value Raw input.
 * @return int
 */
function fernlight_sanitize_accent_meta( $value ) {
	$int = (int) $value;
	return ( $int >= 1 && $int <= 4 ) ? $int : 0;
}

// -------------------------------------------------------------------------
// Shared helpers
// -------------------------------------------------------------------------

/**
 * Return accent selector labels.
 *
 * @return array<int,string>
 */
function fernlight_accent_option_labels() {
	return array(
		0 => __( 'Auto', 'fernlight-companion' ),
		1 => __( 'Accent 1 (Deep / Forest)', 'fernlight-companion' ),
		2 => __( 'Accent 2 (Sage / Green)', 'fernlight-companion' ),
		3 => __( 'Accent 3 (Mid / Warm)', 'fernlight-companion' ),
		4 => __( 'Accent 4 (Cool Mist)', 'fernlight-companion' ),
	);
}

/**
 * Render the accent selector options.
 *
 * @param int $selected Currently-stored value.
 */
function fernlight_accent_options( $selected ) {
	foreach ( fernlight_accent_option_labels() as $value => $label ) {
		printf(
			'<option value="%d"%s>%s</option>',
			(int) $value,
			selected( $selected, $value, false ),
			esc_html( $label )
		);
	}
}

/**
 * Render the Add Term accent field.
 *
 * @param string $taxonomy Taxonomy name (`category` or `post_tag`).
 */
function fernlight_accent_term_add_form_field( $taxonomy ) {
	$term_type = ( 'post_tag' === $taxonomy ) ? __( 'tag', 'fernlight-companion' ) : __( 'category', 'fernlight-companion' );
	?>
	<div class="form-field">
		<label for="fernlight-accent"><?php esc_html_e( 'Fernlight accent colour', 'fernlight-companion' ); ?></label>
		<select name="fernlight_accent" id="fernlight-accent">
			<?php fernlight_accent_options( 0 ); ?>
		</select>
		<p class="description">
			<?php
			echo esc_html(
				sprintf(
					/* translators: %s: term type. */
					__( 'Pin this %s to a specific accent colour. "Auto" assigns the colour based on term order.', 'fernlight-companion' ),
					$term_type
				)
			);
			?>
		</p>
	</div>
	<?php wp_nonce_field( 'fernlight_accent_meta', 'fernlight_accent_nonce' ); ?>
	<?php
}

/**
 * Render the Edit Term accent field.
 *
 * @param WP_Term $term Current term.
 */
function fernlight_accent_term_edit_form_field( $term ) {
	$current   = (int) get_term_meta( $term->term_id, 'fernlight_accent', true );
	$term_type = ( 'post_tag' === $term->taxonomy ) ? __( 'tag', 'fernlight-companion' ) : __( 'category', 'fernlight-companion' );
	?>
	<tr class="form-field">
		<th scope="row">
			<label for="fernlight-accent"><?php esc_html_e( 'Fernlight accent colour', 'fernlight-companion' ); ?></label>
		</th>
		<td>
			<select name="fernlight_accent" id="fernlight-accent">
				<?php fernlight_accent_options( $current ); ?>
			</select>
			<p class="description">
				<?php
				echo esc_html(
					sprintf(
						/* translators: %s: term type. */
						__( 'Pin this %s to a specific accent colour. "Auto" assigns the colour based on term order.', 'fernlight-companion' ),
						$term_type
					)
				);
				?>
			</p>
		</td>
	</tr>
	<?php wp_nonce_field( 'fernlight_accent_meta', 'fernlight_accent_nonce' ); ?>
	<?php
}

// -------------------------------------------------------------------------
// Category edit UI
// -------------------------------------------------------------------------

/**
 * Category Add screen.
 */
function fernlight_category_add_form_field() {
	fernlight_accent_term_add_form_field( 'category' );
}
add_action( 'category_add_form_fields', 'fernlight_category_add_form_field' );

/**
 * Tag Add screen.
 */
function fernlight_tag_add_form_field() {
	fernlight_accent_term_add_form_field( 'post_tag' );
}
add_action( 'post_tag_add_form_fields', 'fernlight_tag_add_form_field' );

/**
 * Category Edit screen.
 *
 * @param WP_Term $term Current term.
 */
function fernlight_category_edit_form_field( $term ) {
	fernlight_accent_term_edit_form_field( $term );
}
add_action( 'category_edit_form_fields', 'fernlight_category_edit_form_field' );

/**
 * Tag Edit screen.
 *
 * @param WP_Term $term Current term.
 */
function fernlight_tag_edit_form_field( $term ) {
	fernlight_accent_term_edit_form_field( $term );
}
add_action( 'post_tag_edit_form_fields', 'fernlight_tag_edit_form_field' );

// -------------------------------------------------------------------------
// Save
// -------------------------------------------------------------------------

/**
 * Persist the meta on both add and edit.
 *
 * @param int $term_id Term being saved.
 */
function fernlight_save_accent_meta( $term_id ) {
	if ( ! is_numeric( $term_id ) || ! current_user_can( 'manage_categories' ) ) {
		return;
	}

	$term_id = (int) $term_id;
	if ( ! $term_id ) {
		return;
	}

	if ( ! isset( $_POST['fernlight_accent_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['fernlight_accent_nonce'] ) ), 'fernlight_accent_meta' ) ) {
		return;
	}

	if ( ! isset( $_POST['fernlight_accent'] ) ) {
		return;
	}

	$value = fernlight_sanitize_accent_meta( absint( wp_unslash( $_POST['fernlight_accent'] ) ) );
	update_term_meta( $term_id, 'fernlight_accent', $value );
}
add_action( 'created_category', 'fernlight_save_accent_meta' );
add_action( 'edited_category', 'fernlight_save_accent_meta' );
add_action( 'created_post_tag', 'fernlight_save_accent_meta' );
add_action( 'edited_post_tag', 'fernlight_save_accent_meta' );

// -------------------------------------------------------------------------
// Central category accent menu
// -------------------------------------------------------------------------

/**
 * Register the central category-accent management page.
 */
function fernlight_register_category_accent_menu() {
	add_theme_page(
		__( 'Fernlight Category Accents', 'fernlight-companion' ),
		__( 'Fernlight Accents', 'fernlight-companion' ),
		'manage_categories',
		'fernlight-category-accents',
		'fernlight_render_category_accent_page'
	);
}
add_action( 'admin_menu', 'fernlight_register_category_accent_menu' );

/**
 * Save category accent assignments from the central menu.
 */
function fernlight_save_category_accent_page() {
	if ( ! current_user_can( 'manage_categories' ) ) {
		wp_die( esc_html__( 'You are not allowed to manage Fernlight category accents.', 'fernlight-companion' ) );
	}

	check_admin_referer( 'fernlight_save_category_accents', 'fernlight_category_accents_nonce' );

	$terms = get_terms(
		array(
			'taxonomy'   => 'category',
			'hide_empty' => false,
			'fields'     => 'ids',
		)
	);

	if ( ! is_wp_error( $terms ) ) {
		$submitted = isset( $_POST['fernlight_category_accents'] ) && is_array( $_POST['fernlight_category_accents'] )
			? array_map( 'fernlight_sanitize_accent_meta', array_map( 'absint', wp_unslash( $_POST['fernlight_category_accents'] ) ) )
			: array();

		foreach ( $terms as $term_id ) {
			$term_id = absint( $term_id );
			$value   = isset( $submitted[ $term_id ] ) ? (int) $submitted[ $term_id ] : 0;
			update_term_meta( $term_id, 'fernlight_accent', $value );
		}
	}

	if ( ! empty( $_POST['fernlight_use_category_source'] ) ) {
		update_option( 'fernlight_pillar_term_source', 'category' );
	}

	wp_safe_redirect(
		add_query_arg(
			array(
				'page'  => 'fernlight-category-accents',
				'saved' => '1',
			),
			admin_url( 'themes.php' )
		)
	);
	exit;
}
add_action( 'admin_post_fernlight_save_category_accents', 'fernlight_save_category_accent_page' );

/**
 * Render the central category-accent management page.
 */
function fernlight_render_category_accent_page() {
	if ( ! current_user_can( 'manage_categories' ) ) {
		wp_die( esc_html__( 'You are not allowed to manage Fernlight category accents.', 'fernlight-companion' ) );
	}

	$terms  = get_terms(
		array(
			'taxonomy'   => 'category',
			'hide_empty' => false,
			'orderby'    => 'name',
			'order'      => 'ASC',
		)
	);
	$source = get_option( 'fernlight_pillar_term_source', 'category' );
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Fernlight Category Accents', 'fernlight-companion' ); ?></h1>
		<p>
			<?php esc_html_e( 'Assign each category to a Fernlight accent color. Blog cards, related cards, post heroes, and native category cards use these assignments when category coloring is active.', 'fernlight-companion' ); ?>
		</p>

		<?php // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only confirmation flag set by this page's post handler redirect. ?>
		<?php if ( isset( $_GET['saved'] ) ) : ?>
			<div class="notice notice-success is-dismissible">
				<p><?php esc_html_e( 'Category accents saved.', 'fernlight-companion' ); ?></p>
			</div>
		<?php endif; ?>

		<?php if ( 'category' !== $source ) : ?>
			<div class="notice notice-warning">
				<p><?php esc_html_e( 'Fernlight is currently coloring cards by tags. Check "Use categories for card colors" below to make these category assignments active.', 'fernlight-companion' ); ?></p>
			</div>
		<?php endif; ?>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="fernlight_save_category_accents">
			<?php wp_nonce_field( 'fernlight_save_category_accents', 'fernlight_category_accents_nonce' ); ?>

			<p>
				<label>
					<input type="checkbox" name="fernlight_use_category_source" value="1" <?php checked( 'category', $source ); ?>>
					<?php esc_html_e( 'Use categories for card colors', 'fernlight-companion' ); ?>
				</label>
			</p>

			<?php if ( is_wp_error( $terms ) ) : ?>
				<div class="notice notice-error">
					<p><?php echo esc_html( $terms->get_error_message() ); ?></p>
				</div>
			<?php elseif ( empty( $terms ) ) : ?>
				<p><?php esc_html_e( 'No categories found yet.', 'fernlight-companion' ); ?></p>
			<?php else : ?>
				<table class="widefat striped" style="max-width:860px">
					<thead>
						<tr>
							<th scope="col"><?php esc_html_e( 'Category', 'fernlight-companion' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Slug', 'fernlight-companion' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Posts', 'fernlight-companion' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Accent color', 'fernlight-companion' ); ?></th>
						</tr>
					</thead>
					<tbody>
					<?php foreach ( $terms as $term ) : ?>
						<?php $current = (int) get_term_meta( $term->term_id, 'fernlight_accent', true ); ?>
						<tr>
							<th scope="row">
								<a href="<?php echo esc_url( get_edit_term_link( $term, 'category' ) ); ?>">
									<?php echo esc_html( $term->name ); ?>
								</a>
							</th>
							<td><code><?php echo esc_html( $term->slug ); ?></code></td>
							<td><?php echo esc_html( number_format_i18n( (int) $term->count ) ); ?></td>
							<td>
								<label class="screen-reader-text" for="fernlight-category-accent-<?php echo esc_attr( $term->term_id ); ?>">
									<?php
									printf(
										/* translators: %s: category name. */
										esc_html__( 'Accent color for %s', 'fernlight-companion' ),
										esc_html( $term->name )
									);
									?>
								</label>
								<select id="fernlight-category-accent-<?php echo esc_attr( $term->term_id ); ?>" name="fernlight_category_accents[<?php echo esc_attr( $term->term_id ); ?>]">
									<?php fernlight_accent_options( $current ); ?>
								</select>
							</td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
				<?php submit_button( __( 'Save Category Accents', 'fernlight-companion' ) ); ?>
			<?php endif; ?>
		</form>
	</div>
	<?php
}

// -------------------------------------------------------------------------
// Wire into pillar map
// -------------------------------------------------------------------------

/**
 * Patch any term that has a pinned accent into the map produced by
 * fernlight_pillar_slug_class_map() before it is returned to callers.
 *
 * Runs after the auto-assign loop so pinned terms override the default.
 *
 * @param array<string,string> $map   Slug → class map (auto-assigned).
 * @param WP_Term[]            $terms Terms ordered by term ID.
 * @return array<string,string>
 */
function fernlight_apply_accent_meta_overrides( $map, $terms ) {
	foreach ( $terms as $term ) {
		$pinned = (int) get_term_meta( $term->term_id, 'fernlight_accent', true );
		if ( $pinned >= 1 && $pinned <= 4 ) {
			$map[ $term->slug ] = 'is-accent-' . $pinned;
		}
	}
	return $map;
}
add_filter( 'fernlight_pillar_slug_class_map', 'fernlight_apply_accent_meta_overrides', 10, 2 );
