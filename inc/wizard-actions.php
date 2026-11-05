<?php
/**
 * Companion-owned settings and style-variation actions.
 *
 * @package fernlight-companion
 */

defined( 'ABSPATH' ) || exit;

/**
 * Handle the Fernlight Settings form POST.
 */
function fernlight_save_settings() {
	if (
		! isset( $_POST['fernlight_settings_nonce'] ) ||
		! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['fernlight_settings_nonce'] ) ), 'fernlight_save_settings' ) ||
		! current_user_can( 'edit_theme_options' )
	) {
		return;
	}

	update_option( 'fernlight_disable_dark_mode', isset( $_POST['fernlight_disable_dark_mode'] ) ? 1 : 0 );
	$pillar_source = isset( $_POST['fernlight_pillar_term_source'] ) ? sanitize_key( wp_unslash( $_POST['fernlight_pillar_term_source'] ) ) : 'category';
	if ( ! in_array( $pillar_source, array( 'category', 'tag' ), true ) ) {
		$pillar_source = 'category';
	}
	update_option( 'fernlight_pillar_term_source', $pillar_source );

	wp_safe_redirect(
		add_query_arg(
			array(
				'saved' => '1',
			),
			fernlight_companion_admin_url( 'settings' )
		)
	);
	exit;
}
add_action( 'admin_post_fernlight_save_settings', 'fernlight_save_settings' );

/**
 * Render Companion's theme-behavior settings.
 */
function fernlight_render_settings_panel() {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only confirmation flag set by the post handler redirect.
	if ( isset( $_GET['saved'] ) ) {
		echo '<div class="notice notice-success inline" style="margin:0 0 12px"><p>' . esc_html__( 'Settings saved.', 'fernlight-companion' ) . '</p></div>';
	}
	?>
	<p style="max-width:640px;font-size:14px;line-height:1.7">
		<?php esc_html_e( 'Theme appearance options are stored as WordPress settings and apply site-wide.', 'fernlight-companion' ); ?>
	</p>

	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="max-width:640px">
		<?php wp_nonce_field( 'fernlight_save_settings', 'fernlight_settings_nonce' ); ?>
		<input type="hidden" name="action" value="fernlight_save_settings">

		<table class="form-table" role="presentation">
			<tr>
				<th scope="row" style="width:220px">
					<label for="fernlight_disable_dark_mode">
						<?php esc_html_e( 'Dark mode', 'fernlight-companion' ); ?>
					</label>
				</th>
				<td>
					<fieldset>
						<label>
							<input type="checkbox"
								id="fernlight_disable_dark_mode"
								name="fernlight_disable_dark_mode"
								value="1"
								<?php checked( get_option( 'fernlight_disable_dark_mode', 1 ) ); ?>>
							<?php esc_html_e( 'Always use the light palette', 'fernlight-companion' ); ?>
						</label>
						<p class="description" style="margin-top:6px">
							<?php esc_html_e( 'By default, Fernlight follows the visitor\'s OS dark-mode preference and applies palette changes automatically. Check this box to keep the light palette active by default, while editors can still choose the Dark style variation in Appearance → Editor → Styles.', 'fernlight-companion' ); ?>
						</p>
					</fieldset>
				</td>
			</tr>
			<tr>
				<th scope="row" style="width:220px">
					<?php esc_html_e( 'Pillar color source', 'fernlight-companion' ); ?>
				</th>
				<td>
					<fieldset>
						<label style="display:block; margin:0 0 6px">
							<input type="radio"
								name="fernlight_pillar_term_source"
								value="category"
								<?php checked( get_option( 'fernlight_pillar_term_source', 'category' ), 'category' ); ?>>
							<?php esc_html_e( 'Color by categories (existing behavior)', 'fernlight-companion' ); ?>
						</label>
						<label style="display:block">
							<input type="radio"
								name="fernlight_pillar_term_source"
								value="tag"
								<?php checked( get_option( 'fernlight_pillar_term_source', 'category' ), 'tag' ); ?>>
							<?php esc_html_e( 'Color by tags (if available)', 'fernlight-companion' ); ?>
						</label>
						<p class="description" style="margin-top:6px">
							<?php esc_html_e( 'Choose one source for all color-class assignment across theme and Companion card surfaces.', 'fernlight-companion' ); ?>
						</p>
					</fieldset>
				</td>
			</tr>
		</table>

		<?php submit_button( __( 'Save Settings', 'fernlight-companion' ), 'primary', 'submit', false ); ?>
	</form>
	<?php
}

/**
 * Render the one-click style-variation switcher on Companion's admin screen.
 */
function fernlight_render_style_switcher_panel() {
	// Last variation applied via this wizard (the Site Editor does not set this option).
	$active_slug = get_option( 'fernlight_active_variation', '' );

	$variations = array(
		array(
			'name' => __( 'Sage (default)', 'fernlight-companion' ),
			'slug' => 'sage',
			'dot'  => '#4A7589',
		),
		array(
			'name' => __( 'Ink', 'fernlight-companion' ),
			'slug' => 'ink',
			'dot'  => '#1a1a2e',
		),
		array(
			'name' => __( 'Warm Sand', 'fernlight-companion' ),
			'slug' => 'warm-sand',
			'dot'  => '#b5845a',
		),
		array(
			'name' => __( 'Clay', 'fernlight-companion' ),
			'slug' => 'clay',
			'dot'  => '#8b5e52',
		),
		array(
			'name' => __( 'Sky', 'fernlight-companion' ),
			'slug' => 'sky',
			'dot'  => '#4e8abf',
		),
		array(
			'name' => __( 'Dusk', 'fernlight-companion' ),
			'slug' => 'dusk',
			'dot'  => '#7b6fa0',
		),
		array(
			'name' => __( 'Dark', 'fernlight-companion' ),
			'slug' => 'dark',
			'dot'  => '#252525',
		),
	);
	?>
	<p style="font-size:13px;color:#646970;max-width:580px;margin-top:0">
		<?php esc_html_e( 'Click a swatch to apply it instantly. This calls the same WordPress global styles API as Appearance → Editor → Styles — the change is permanent and takes effect site-wide. Use the Site Editor to fine-tune further or reset to defaults.', 'fernlight-companion' ); ?>
	</p>
	<div class="fern-gs-variations" id="fern-variation-swatches">
		<?php
		foreach ( $variations as $v ) :
			$is_active = ( $active_slug === $v['slug'] );
			$btn_class = 'fern-gs-swatch' . ( $is_active ? ' fern-gs-swatch--active' : '' );
			?>
		<button class="<?php echo esc_attr( $btn_class ); ?>"
			data-variation="<?php echo esc_attr( $v['slug'] ); ?>"
			type="button"
			aria-pressed="<?php echo $is_active ? 'true' : 'false'; ?>">
			<span class="fern-gs-swatch-dot" style="background:<?php echo esc_attr( $v['dot'] ); ?>"></span>
			<?php echo esc_html( $v['name'] ); ?>
			<?php if ( $is_active ) : ?>
			<span class="fern-gs-swatch-check" aria-label="<?php esc_attr_e( 'active', 'fernlight-companion' ); ?>">&#10003;</span>
			<?php endif; ?>
		</button>
		<?php endforeach; ?>
	</div>
	<p id="fern-variation-status" style="font-size:13px;min-height:20px;margin-top:8px"></p>
	<?php
}

/**
 * Load Companion-owned style variation switching on the Fernlight wizard page.
 *
 * @param string $hook Current admin page hook.
 */
function fernlight_enqueue_wizard_style_switcher( $hook ) {
	if ( 'appearance_page_fernlight-companion' !== $hook ) {
		return;
	}

	wp_enqueue_script(
		'fernlight-companion-wizard-style-switcher',
		FERNLIGHT_COMPANION_URL . 'assets/js/wizard-style-switcher.js',
		array(),
		FERNLIGHT_COMPANION_VERSION,
		true
	);

	wp_localize_script(
		'fernlight-companion-wizard-style-switcher',
		'fernlightWizard',
		array(
			'ajaxUrl'           => admin_url( 'admin-ajax.php' ),
			'nonce'             => wp_create_nonce( 'fernlight_apply_variation' ),
			'activeLabel'       => __( 'active', 'fernlight-companion' ),
			'applyingText'      => __( 'Applying…', 'fernlight-companion' ),
			'successText'       => __( '✓ Style applied. Reload the front end to see it.', 'fernlight-companion' ),
			'errorText'         => __( 'Could not apply — try Appearance → Editor → Styles instead.', 'fernlight-companion' ),
			'requestFailedText' => __( 'Request failed.', 'fernlight-companion' ),
		)
	);
}
add_action( 'admin_enqueue_scripts', 'fernlight_enqueue_wizard_style_switcher' );

/**
 * Consolidate duplicate wp_global_styles posts for the current theme.
 *
 * @return int Surviving post ID, or 0 if none exist.
 */
function fernlight_consolidate_global_style_posts() {
	$all = get_posts(
		array(
			'post_type'      => 'wp_global_styles',
			'post_status'    => array( 'publish', 'auto-draft' ),
			'posts_per_page' => -1,
			'orderby'        => 'date',
			'order'          => 'DESC',
			'tax_query'      => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
				array(
					'taxonomy' => 'wp_theme',
					'field'    => 'name',
					'terms'    => get_stylesheet(),
				),
			),
		)
	);

	if ( empty( $all ) ) {
		return 0;
	}

	if ( 1 === count( $all ) ) {
		return $all[0]->ID;
	}

	$keeper = null;
	foreach ( $all as $post ) {
		if ( 'auto-draft' === $post->post_status ) {
			$keeper = $post;
			break;
		}
	}

	if ( ! $keeper ) {
		$keeper = $all[0];
	}

	foreach ( $all as $post ) {
		if ( $post->ID !== $keeper->ID ) {
			wp_trash_post( $post->ID );
		}
	}

	return $keeper->ID;
}

/**
 * Return the editable global styles post ID for the active theme.
 *
 * WordPress can return merged theme/global style data without exposing the
 * underlying user global-styles post ID, so the wizard resolves the post
 * directly before sending the REST update.
 *
 * @return int Global styles post ID, or 0 when unavailable.
 */
function fernlight_get_global_styles_post_id() {
	$post_id = fernlight_consolidate_global_style_posts();
	if ( $post_id ) {
		return $post_id;
	}

	if ( class_exists( 'WP_Theme_JSON_Resolver' ) ) {
		WP_Theme_JSON_Resolver::get_user_data_from_wp_global_styles( wp_get_theme() );
		$post_id = fernlight_consolidate_global_style_posts();
		if ( $post_id ) {
			return $post_id;
		}
	}

	$post_id = wp_insert_post(
		array(
			'post_content' => wp_json_encode(
				array(
					'version'  => 3,
					'settings' => array(),
					'styles'   => array(),
				)
			),
			'post_name'    => 'wp-global-styles-' . sanitize_title( get_stylesheet() ),
			'post_status'  => 'publish',
			'post_title'   => __( 'Custom Styles', 'fernlight-companion' ),
			'post_type'    => 'wp_global_styles',
		),
		true
	);

	if ( is_wp_error( $post_id ) ) {
		return 0;
	}

	wp_set_object_terms( $post_id, get_stylesheet(), 'wp_theme' );

	return (int) $post_id;
}

/**
 * Run duplicate global-style cleanup once for sites affected by older wizard builds.
 */
function fernlight_maybe_cleanup_global_styles() {
	if ( get_option( 'fernlight_gs_cleanup_done' ) ) {
		return;
	}

	if ( ! current_user_can( 'edit_theme_options' ) ) {
		return;
	}

	fernlight_consolidate_global_style_posts();
	update_option( 'fernlight_gs_cleanup_done', '1.0.27' );
}
add_action( 'admin_init', 'fernlight_maybe_cleanup_global_styles' );

/**
 * Write a variation's settings/styles directly into the wp_global_styles
 * post content, bypassing the REST controller's dispatch/permission stack.
 *
 * Some managed hosts (WordPress.com Business/Commerce among them) layer
 * extra restrictions or stale object-cache reads onto the internal
 * `/wp/v2/global-styles/{id}` route beyond the base `edit_theme_options`
 * capability this handler already checked, which can make
 * `rest_do_request()` fail even though the underlying write is perfectly
 * legitimate. This fallback performs the same merge the REST controller
 * would, via `wp_update_post()`, so applying a variation doesn't depend on
 * how a given host's REST layer behaves.
 *
 * @param int   $global_styles_id Editable global styles post ID.
 * @param array $variation        Decoded variation file (settings/styles).
 * @return true|WP_Error True on success, WP_Error on failure.
 */
function fernlight_apply_variation_directly( $global_styles_id, $variation ) {
	$post = get_post( $global_styles_id );
	if ( ! $post ) {
		return new WP_Error( 'fernlight_no_global_styles_post', __( 'Global styles post not found.', 'fernlight-companion' ) );
	}

	$existing = json_decode( $post->post_content, true );
	if ( ! is_array( $existing ) ) {
		$existing = array();
	}

	$existing['version']                     = isset( $existing['version'] ) ? $existing['version'] : 3;
	$existing['isGlobalStylesUserThemeJSON'] = true;
	$existing['settings']                    = $variation['settings'] ?? array();
	$existing['styles']                      = $variation['styles'] ?? array();

	$updated = wp_update_post(
		array(
			'ID'           => $global_styles_id,
			'post_content' => wp_json_encode( $existing ),
			'post_status'  => 'publish',
		),
		true
	);

	return is_wp_error( $updated ) ? $updated : true;
}

/**
 * AJAX: apply a style variation by slug from the wizard Style tab.
 */
function fernlight_ajax_apply_variation() {
	check_ajax_referer( 'fernlight_apply_variation', 'nonce' );
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		wp_send_json_error( array( 'message' => __( 'Forbidden', 'fernlight-companion' ) ) );
	}

	$slug           = isset( $_POST['variation'] ) ? sanitize_key( wp_unslash( $_POST['variation'] ) ) : '';
	$variation_file = '';

	$allowed_variations = function_exists( 'fernlight_style_variations' ) ? (array) fernlight_style_variations() : array();
	if ( ! empty( $allowed_variations ) && ! in_array( $slug, $allowed_variations, true ) ) {
		wp_send_json_error( array( 'message' => __( 'Invalid variation requested.', 'fernlight-companion' ) ) );
	}

	$file = $slug ? get_theme_file_path( "styles/{$slug}.json" ) : '';
	if ( '' !== $file && file_exists( $file ) ) {
		$variation_file = $file;
	}

	$variation = $variation_file ? wp_json_file_decode( $variation_file, array( 'associative' => true ) ) : array();
	if ( ! is_array( $variation ) ) {
		wp_send_json_error( array( 'message' => __( 'Invalid variation file.', 'fernlight-companion' ) ) );
	}

	// Flush first: a stale cached global-styles post ID (more likely to
	// linger on hosts with persistent object caching, e.g. WordPress.com)
	// can point the REST update at the wrong/duplicate post.
	if ( function_exists( 'wp_clean_theme_json_cache' ) ) {
		wp_clean_theme_json_cache();
	}

	$global_styles_id = fernlight_get_global_styles_post_id();

	if ( ! $global_styles_id ) {
		wp_send_json_error(
			array(
				'message' => __( 'Could not fetch global styles.', 'fernlight-companion' ),
				'detail'  => __( 'No editable global styles post was found or created.', 'fernlight-companion' ),
			)
		);
	}

	$put_request = new WP_REST_Request( 'PUT', '/wp/v2/global-styles/' . $global_styles_id );
	$put_request->set_param( 'settings', $variation['settings'] ?? array() );
	$put_request->set_param( 'styles', $variation['styles'] ?? array() );

	$put_response = rest_do_request( $put_request );

	if ( $put_response->is_error() ) {
		$rest_error    = $put_response->as_error()->get_error_message();
		$direct_result = fernlight_apply_variation_directly( $global_styles_id, $variation );

		if ( is_wp_error( $direct_result ) ) {
			wp_send_json_error(
				array(
					'message' => __( 'Could not update global styles.', 'fernlight-companion' ),
					/* translators: 1: REST API error message, 2: fallback write error message. */
					'detail'  => sprintf( __( 'REST update failed (%1$s); direct fallback also failed (%2$s).', 'fernlight-companion' ), $rest_error, $direct_result->get_error_message() ),
				)
			);
		}
	}

	if ( function_exists( 'wp_clean_theme_json_cache' ) ) {
		wp_clean_theme_json_cache();
	}

	update_option( 'fernlight_active_variation', $slug );

	wp_send_json_success();
}
add_action( 'wp_ajax_fernlight_apply_variation', 'fernlight_ajax_apply_variation' );
