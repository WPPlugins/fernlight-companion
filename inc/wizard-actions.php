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

	foreach ( array_keys( fernlight_post_extra_labels() ) as $extra ) {
		update_option( 'fernlight_show_' . $extra, isset( $_POST[ 'fernlight_show_' . $extra ] ) ? 1 : 0 );
	}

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
							<?php esc_html_e( 'This is on by default. Clear the box to switch to dark colors for visitors whose device is set to dark mode. You can also choose the Dark style for everyone in Appearance → Editor → Styles.', 'fernlight-companion' ); ?>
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
			<tr>
				<th scope="row" style="width:220px">
					<?php esc_html_e( 'Single posts', 'fernlight-companion' ); ?>
				</th>
				<td>
					<fieldset>
						<legend class="screen-reader-text"><?php esc_html_e( 'Extras shown on single posts', 'fernlight-companion' ); ?></legend>
						<?php foreach ( fernlight_post_extra_labels() as $extra => $label ) : ?>
						<label style="display:block; margin:0 0 6px">
							<input type="checkbox"
								name="<?php echo esc_attr( 'fernlight_show_' . $extra ); ?>"
								value="1"
								<?php checked( fernlight_show_post_extra( $extra ) ); ?>>
							<?php echo esc_html( $label ); ?>
						</label>
						<?php endforeach; ?>
						<p class="description" style="margin-top:6px">
							<?php esc_html_e( 'Previous and next links are added only when your post template has none of its own.', 'fernlight-companion' ); ?>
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
 * List the whole-site styles the active theme ships, starting with its default.
 *
 * Read from the theme's own files, so names, colors and choices always match
 * Appearance, Editor, Styles.
 *
 * @return array<int,array{name:string,slug:string,dot:string}>
 */
function fernlight_wizard_style_choices() {
	$choices = array(
		array(
			'name' => __( 'Theme default', 'fernlight-companion' ),
			'slug' => 'default',
			'dot'  => fernlight_wizard_palette_color( wp_get_global_settings( array( 'color', 'palette', 'theme' ), array( 'origin' => 'base' ) ), 'contrast' ),
		),
	);

	foreach ( fernlight_wizard_variation_files() as $slug => $file ) {
		$data    = wp_json_file_decode( $file, array( 'associative' => true ) );
		$palette = $data['settings']['color']['palette'] ?? array();
		if ( empty( $palette ) ) {
			continue;
		}
		$choices[] = array(
			'name' => isset( $data['title'] ) ? preg_replace( '/^Fernlight\s+/', '', (string) $data['title'] ) : $slug,
			'slug' => $slug,
			'dot'  => fernlight_wizard_palette_color( $palette, 'muted' ),
		);
	}

	return $choices;
}

/**
 * Map style slugs to files, letting a child theme override its parent.
 *
 * @return array<string,string>
 */
function fernlight_wizard_variation_files() {
	$files = array();
	foreach ( array_unique( array( get_template_directory(), get_stylesheet_directory() ) ) as $directory ) {
		foreach ( (array) glob( $directory . '/styles/*.json' ) as $file ) {
			$files[ basename( $file, '.json' ) ] = $file;
		}
	}
	ksort( $files );

	return $files;
}

/**
 * Read one color from a palette list.
 *
 * @param mixed  $palette Palette entries.
 * @param string $slug    Color slug.
 * @return string
 */
function fernlight_wizard_palette_color( $palette, $slug ) {
	foreach ( is_array( $palette ) ? $palette : array() as $entry ) {
		if ( is_array( $entry ) && ( $entry['slug'] ?? '' ) === $slug ) {
			return (string) sanitize_hex_color( $entry['color'] ?? '' );
		}
	}

	return '#4a7589';
}

/**
 * Render the one-click style-variation switcher on Companion's admin screen.
 */
function fernlight_render_style_switcher_panel() {
	// Last variation applied via this wizard (the Site Editor does not set this option).
	$active_slug = get_option( 'fernlight_active_variation', '' );

	$variations  = fernlight_wizard_style_choices();
	$active_slug = '' === $active_slug ? 'default' : $active_slug;
	?>
	<p style="font-size:13px;color:#646970;max-width:580px;margin-top:0">
		<?php esc_html_e( 'Click a swatch to apply it instantly. This calls the same WordPress global styles API as Appearance → Editor → Styles — the change is permanent and takes effect site-wide. Your custom CSS, fonts and other style edits are kept; only the colors that belong to the style change.', 'fernlight-companion' ); ?>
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
 * File preset lists under the "theme" origin, as the Site Editor saves them.
 *
 * Style files list presets directly. Saved that way in user styles, WordPress
 * would treat them as the owner's own custom presets.
 *
 * @param array $config Style configuration.
 * @return array
 */
function fernlight_variation_with_preset_origins( $config ) {
	$paths = array( array( 'color', 'palette' ), array( 'color', 'gradients' ), array( 'color', 'duotone' ), array( 'typography', 'fontFamilies' ), array( 'typography', 'fontSizes' ), array( 'spacing', 'spacingSizes' ), array( 'shadow', 'presets' ), array( 'dimensions', 'aspectRatios' ) );

	foreach ( $paths as $path ) {
		$list = $config['settings'][ $path[0] ][ $path[1] ] ?? null;
		if ( is_array( $list ) && ! empty( $list ) && wp_is_numeric_array( $list ) ) {
			$config['settings'][ $path[0] ][ $path[1] ] = array( 'theme' => $list );
		}
	}

	return $config;
}

/**
 * Remove values that an earlier style put there, leaving the owner's edits.
 *
 * @param array $current  Saved values.
 * @param array $previous Values the earlier style set.
 * @return array
 */
function fernlight_remove_variation_values( $current, $previous ) {
	foreach ( $previous as $key => $value ) {
		if ( ! array_key_exists( $key, $current ) ) {
			continue;
		}
		if ( is_array( $value ) && is_array( $current[ $key ] ) && ! wp_is_numeric_array( $value ) ) {
			$current[ $key ] = fernlight_remove_variation_values( $current[ $key ], $value );
			if ( empty( $current[ $key ] ) ) {
				unset( $current[ $key ] );
			}
		} elseif ( $value == $current[ $key ] ) { // phpcs:ignore Universal.Operators.StrictComparisons.LooseEqual -- Key order may differ after a save.
			unset( $current[ $key ] );
		}
	}

	return $current;
}

/**
 * Lay a style over saved values. Lists are replaced whole, never interleaved.
 *
 * @param array $current   Saved values.
 * @param array $variation Values from the new style.
 * @return array
 */
function fernlight_merge_variation_values( $current, $variation ) {
	foreach ( $variation as $key => $value ) {
		$is_map          = is_array( $value ) && ! empty( $value ) && ! wp_is_numeric_array( $value );
		$current[ $key ] = $is_map
			? fernlight_merge_variation_values( isset( $current[ $key ] ) && is_array( $current[ $key ] ) ? $current[ $key ] : array(), $value )
			: $value;
	}

	return $current;
}

/**
 * Switch the saved global styles to a style, keeping everything else.
 *
 * Custom CSS, uploaded fonts, custom colors and block styles stay as they are.
 *
 * @param array $existing  Saved global styles.
 * @param array $variation Decoded style file; empty restores the theme default.
 * @return array{settings:array,styles:array}
 */
function fernlight_merge_variation( $existing, $variation ) {
	$parts  = array_flip( array( 'settings', 'styles' ) );
	$result = array_filter( array_intersect_key( $existing, $parts ), 'is_array' );

	foreach ( fernlight_wizard_variation_files() as $file ) {
		$raw = wp_json_file_decode( $file, array( 'associative' => true ) );
		if ( ! is_array( $raw ) ) {
			continue;
		}
		$raw     = array_intersect_key( $raw, $parts );
		$palette = $raw['settings']['color']['palette'] ?? array();
		$saved   = $result['settings']['color']['palette'] ?? array();
		// Version 1.3.13 and older saved the style's palette without an origin.
		foreach ( array( $raw, fernlight_variation_with_preset_origins( $raw ) ) as $previous ) {
			$previous_palette = $previous['settings']['color']['palette'] ?? array();
			if ( ! empty( $palette ) && ( $saved == $previous_palette || ( isset( $previous_palette['theme'], $saved['theme'] ) && $saved['theme'] == $previous_palette['theme'] ) ) ) { // phpcs:ignore Universal.Operators.StrictComparisons.LooseEqual -- Key order may differ after a save.
				$result = fernlight_remove_variation_values( $result, $previous );
				break 2;
			}
		}
	}

	// Colors still listed without an origin are the owner's own.
	$own = $result['settings']['color']['palette'] ?? array();
	if ( ! empty( $own ) && wp_is_numeric_array( $own ) ) {
		$result['settings']['color']['palette'] = array( 'custom' => $own );
	}

	if ( empty( $variation ) ) {
		unset( $result['settings']['color']['palette']['theme'] );
	}

	$result = fernlight_merge_variation_values( $result, array_intersect_key( fernlight_variation_with_preset_origins( $variation ), $parts ) );

	return array(
		'settings' => $result['settings'] ?? array(),
		'styles'   => $result['styles'] ?? array(),
	);
}

/**
 * Write a variation's settings/styles directly into the wp_global_styles
 * post content, bypassing the REST controller's dispatch/permission stack.
 *
 * Some managed hosts (WordPress.com Business/Commerce among them) layer
 * extra restrictions or stale object-cache reads onto the internal
 * `/wp/v2/global-styles/{id}` route beyond the base `edit_theme_options`
 * capability this handler already checked, which can make
 * `rest_do_request()` fail even though the underlying write is perfectly
 * legitimate. This fallback saves the same merged values with
 * `wp_update_post()`, so applying a variation doesn't depend on how a given
 * host's REST layer behaves.
 *
 * @param int   $global_styles_id Editable global styles post ID.
 * @param array $variation        Merged values from fernlight_merge_variation().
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
			'post_content' => wp_slash( wp_json_encode( $existing ) ),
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

	$slug = isset( $_POST['variation'] ) ? sanitize_key( wp_unslash( $_POST['variation'] ) ) : '';

	$files     = fernlight_wizard_variation_files();
	$variation = array();
	if ( 'default' !== $slug ) {
		if ( ! isset( $files[ $slug ] ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid variation requested.', 'fernlight-companion' ) ) );
		}

		$variation = wp_json_file_decode( $files[ $slug ], array( 'associative' => true ) );
		if ( ! is_array( $variation ) || ( empty( $variation['settings'] ) && empty( $variation['styles'] ) ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid variation file.', 'fernlight-companion' ) ) );
		}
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

	$existing  = json_decode( (string) get_post_field( 'post_content', $global_styles_id, 'raw' ), true );
	$variation = fernlight_merge_variation( is_array( $existing ) ? $existing : array(), $variation );

	$put_request = new WP_REST_Request( 'PUT', '/wp/v2/global-styles/' . $global_styles_id );
	$put_request->set_param( 'settings', $variation['settings'] );
	$put_request->set_param( 'styles', $variation['styles'] );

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

	update_option( 'fernlight_active_variation', 'default' === $slug ? '' : $slug );

	wp_send_json_success();
}
add_action( 'wp_ajax_fernlight_apply_variation', 'fernlight_ajax_apply_variation' );
