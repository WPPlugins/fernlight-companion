<?php
/**
 * Companion-owned Fernlight administration.
 *
 * Site-data writes, starter-content installation, diagnostics, and interactive
 * controls belong to this plugin rather than the WordPress.org theme package.
 *
 * @package fernlight-companion
 */

defined( 'ABSPATH' ) || exit;

/**
 * Enqueue styles only on the surface that uses them.
 *
 * @param string $hook_suffix Current admin screen.
 */
function fernlight_enqueue_admin_companion( $hook_suffix ) {
	if ( 'appearance_page_fernlight-companion' !== $hook_suffix ) {
		return;
	}
	wp_enqueue_style( 'fernlight-companion-admin-companion', FERNLIGHT_COMPANION_URL . 'assets/css/admin-companion.css', array(), FERNLIGHT_COMPANION_VERSION );
}
add_action( 'admin_enqueue_scripts', 'fernlight_enqueue_admin_companion' );


/**
 * Register the Companion screen under Appearance.
 */
function fernlight_companion_register_admin_page() {
	add_theme_page(
		__( 'Fernlight Companion', 'fernlight-companion' ),
		__( 'Fernlight Companion', 'fernlight-companion' ),
		'edit_theme_options',
		'fernlight-companion',
		'fernlight_companion_render_admin_page'
	);
}
add_action( 'admin_menu', 'fernlight_companion_register_admin_page' );

/**
 * Return the Companion admin URL.
 *
 * @param string $tab Optional tab slug.
 * @return string
 */
function fernlight_companion_admin_url( $tab = 'overview' ) {
	return add_query_arg(
		array(
			'page' => 'fernlight-companion',
			'tab'  => sanitize_key( $tab ),
		),
		admin_url( 'themes.php' )
	);
}

/**
 * Render the Companion administration page.
 */
function fernlight_companion_render_admin_page() {
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		return;
	}

	$tabs = array(
		'overview'    => __( 'Overview', 'fernlight-companion' ),
		'style'       => __( 'Theme Variations', 'fernlight-companion' ),
		'starter'     => __( 'Starter Content', 'fernlight-companion' ),
		'performance' => __( 'Performance', 'fernlight-companion' ),
		'settings'    => __( 'Settings', 'fernlight-companion' ),
		'ai-tools'    => __( 'AI Connections', 'fernlight-companion' ),
		'license'     => __( 'License & Pro', 'fernlight-companion' ),
	);

	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only navigation state.
	$current_tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'overview';
	if ( ! isset( $tabs[ $current_tab ] ) ) {
		$current_tab = 'overview';
	}
	?>
	<div class="wrap fernlight-companion-admin">

		<h1><?php esc_html_e( 'Fernlight Companion', 'fernlight-companion' ); ?></h1>
		<p><?php esc_html_e( 'Manage Fernlight behavior, starter content, and site tools from the plugin that owns those features.', 'fernlight-companion' ); ?></p>

		<nav class="nav-tab-wrapper" aria-label="<?php esc_attr_e( 'Fernlight Companion sections', 'fernlight-companion' ); ?>">
			<?php foreach ( $tabs as $slug => $label ) : ?>
				<a
					class="nav-tab <?php echo $current_tab === $slug ? 'nav-tab-active' : ''; ?>"
					href="<?php echo esc_url( fernlight_companion_admin_url( $slug ) ); ?>"
				>
					<?php echo esc_html( $label ); ?>
				</a>
			<?php endforeach; ?>
		</nav>

		<div style="padding-top:20px">
			<?php fernlight_companion_render_admin_tab( $current_tab ); ?>
		</div>
	</div>
	<?php
}

/**
 * Render one Companion admin tab.
 *
 * @param string $tab Tab slug.
 */
function fernlight_companion_render_admin_tab( $tab ) {
	if ( 'ai-tools' === $tab ) {
		echo '<p>' . esc_html__( 'AI Connections is under Tools → Fernlight AI Connections. This shortcut opens the same client setup and draft review screen.', 'fernlight-companion' ) . '</p>';
		echo '<p><a class="button button-primary" href="' . esc_url( fernlight_companion_ai_tools_url() ) . '">' . esc_html__( 'Connect your AI client', 'fernlight-companion' ) . '</a></p>';
		return;
	}
	if ( 'license' === $tab && function_exists( 'fernlight_companion_render_license_tab' ) ) {
		fernlight_companion_render_license_tab();
		return;
	}

	if ( 'style' === $tab ) {
		?>
		<h2><?php esc_html_e( 'Style variations', 'fernlight-companion' ); ?></h2>
		<p><?php esc_html_e( 'Theme Variations choose a bundled Fernlight appearance. Pro Brand Presets replace the Brand Kit color values; Brand Kit stores custom colors and logo assets. Use Site Editor Styles for WordPress global and block styling.', 'fernlight-companion' ); ?></p>
		<?php
		fernlight_render_style_switcher_panel();
		printf(
			'<p><a class="button" href="%1$s">%2$s</a></p>',
			esc_url( admin_url( 'site-editor.php?path=%2Fwp_global_styles' ) ),
			esc_html__( 'Open Site Editor styles', 'fernlight-companion' )
		);
		return;
	}

	if ( 'starter' === $tab ) {
		?>
		<h2><?php esc_html_e( 'Starter content', 'fernlight-companion' ); ?></h2>
		<?php
		fernlight_render_starter_site_panel();
		return;
	}

	if ( 'performance' === $tab ) {
		fernlight_perf_diag_tab_html();
		return;
	}

	if ( 'settings' === $tab ) {
		?>
		<h2><?php esc_html_e( 'Settings', 'fernlight-companion' ); ?></h2>
		<?php
		fernlight_render_settings_panel();
		if ( function_exists( 'fernlight_is_sticky_header_enabled' ) ) {
			// Only older Fernlight releases read these; newer ones use block styles.
			fernlight_companion_render_header_settings();
		}
		fernlight_render_child_theme_panel();
		return;
	}

	?>
	<div class="fernlight-companion-grid">
		<div class="fern-gs-card">
			<h2><?php esc_html_e( 'Edit the site', 'fernlight-companion' ); ?></h2>
			<p><?php esc_html_e( 'Use WordPress core tools to edit templates, navigation, styles, and patterns.', 'fernlight-companion' ); ?></p>
			<a class="button button-primary" href="<?php echo esc_url( admin_url( 'site-editor.php' ) ); ?>"><?php esc_html_e( 'Open Site Editor', 'fernlight-companion' ); ?></a>
		</div>
		<div class="fern-gs-card">
			<h2><?php esc_html_e( 'Build a starting point', 'fernlight-companion' ); ?></h2>
			<p><?php esc_html_e( 'Create a small set of editable pages from Fernlight patterns.', 'fernlight-companion' ); ?></p>
			<a class="button" href="<?php echo esc_url( fernlight_companion_admin_url( 'starter' ) ); ?>"><?php esc_html_e( 'Open Starter Content', 'fernlight-companion' ); ?></a>
		</div>
		<div class="fern-gs-card">
			<h2><?php esc_html_e( 'Inspect the site', 'fernlight-companion' ); ?></h2>
			<p><?php esc_html_e( 'Review local performance checks or open the read-only AI site intelligence report.', 'fernlight-companion' ); ?></p>
			<a class="button" href="<?php echo esc_url( fernlight_companion_admin_url( 'performance' ) ); ?>"><?php esc_html_e( 'View diagnostics', 'fernlight-companion' ); ?></a>
			<a class="button" href="<?php echo esc_url( fernlight_companion_ai_tools_url( 'context' ) ); ?>"><?php esc_html_e( 'View Site Context', 'fernlight-companion' ); ?></a>
		</div>
	</div>
	<?php
}

/**
 * Render Companion-owned header behavior controls.
 */
function fernlight_companion_render_header_settings() {
	$sticky    = function_exists( 'fernlight_is_sticky_header_enabled' )
		? fernlight_is_sticky_header_enabled()
		: (bool) get_theme_mod( 'fernlight_sticky_header', false );
	$alignment = function_exists( 'fernlight_get_submenu_alignment' )
		? fernlight_get_submenu_alignment()
		: get_theme_mod( 'fernlight_nav_alignment', 'right' );
	?>
	<div class="fern-gs-card">
		<h3><?php esc_html_e( 'Header behavior', 'fernlight-companion' ); ?></h3>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<?php wp_nonce_field( 'fernlight_companion_header_settings', 'fernlight_companion_header_nonce' ); ?>
			<input type="hidden" name="action" value="fernlight_companion_save_header_settings">
			<p>
				<label>
					<input name="fernlight_sticky_header" type="checkbox" value="1" <?php checked( $sticky ); ?>>
					<?php esc_html_e( 'Pin navigation to the top while scrolling', 'fernlight-companion' ); ?>
				</label>
			</p>
			<p>
				<label for="fernlight_nav_alignment"><?php esc_html_e( 'Submenu alignment', 'fernlight-companion' ); ?></label><br>
				<select id="fernlight_nav_alignment" name="fernlight_nav_alignment">
					<option value="left" <?php selected( $alignment, 'left' ); ?>><?php esc_html_e( 'Left', 'fernlight-companion' ); ?></option>
					<option value="center" <?php selected( $alignment, 'center' ); ?>><?php esc_html_e( 'Center', 'fernlight-companion' ); ?></option>
					<option value="right" <?php selected( $alignment, 'right' ); ?>><?php esc_html_e( 'Right', 'fernlight-companion' ); ?></option>
				</select>
			</p>
			<?php submit_button( __( 'Save header behavior', 'fernlight-companion' ), 'secondary', 'submit', false ); ?>
		</form>
	</div>
	<?php
}

/**
 * Save Companion-owned header behavior controls.
 */
function fernlight_companion_save_header_settings() {
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		wp_die( esc_html__( 'You do not have permission to manage theme settings.', 'fernlight-companion' ) );
	}

	check_admin_referer( 'fernlight_companion_header_settings', 'fernlight_companion_header_nonce' );

	$alignment = isset( $_POST['fernlight_nav_alignment'] ) ? sanitize_key( wp_unslash( $_POST['fernlight_nav_alignment'] ) ) : 'right';
	if ( ! in_array( $alignment, array( 'left', 'center', 'right' ), true ) ) {
		$alignment = 'right';
	}

	set_theme_mod( 'fernlight_sticky_header', ! empty( $_POST['fernlight_sticky_header'] ) );
	set_theme_mod( 'fernlight_nav_alignment', $alignment );

	wp_safe_redirect( add_query_arg( 'header-saved', '1', fernlight_companion_admin_url( 'settings' ) ) );
	exit;
}
add_action( 'admin_post_fernlight_companion_save_header_settings', 'fernlight_companion_save_header_settings' );
