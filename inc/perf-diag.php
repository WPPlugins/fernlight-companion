<?php
/**
 * Performance diagnostic panel — Appearance > Fernlight > Performance tab.
 *
 * Reads live data from the server: asset sizes, font inventory, dark-mode
 * status, environment versions, companion state, and pattern/block counts.
 * No external requests. All checks run server-side on page load.
 *
 * @package fernlight-companion
 */

defined( 'ABSPATH' ) || exit;

/**
 * Enqueue styles only on the surface that uses them.
 *
 * @param string $hook_suffix Current admin screen.
 */
function fernlight_enqueue_admin_performance( $hook_suffix ) {
	if ( 'appearance_page_fernlight-companion' !== $hook_suffix ) {
		return;
	}
	wp_enqueue_style( 'fernlight-companion-admin-performance', FERNLIGHT_COMPANION_URL . 'assets/css/admin-performance.css', array(), FERNLIGHT_COMPANION_VERSION );
}
add_action( 'admin_enqueue_scripts', 'fernlight_enqueue_admin_performance' );


/**
 * Render the Performance tab inside the Getting Started wizard.
 */
function fernlight_perf_diag_tab_html() {
	$checks          = fernlight_perf_collect_checks();
	$current_tier    = function_exists( 'fernlight_pro_tier_normalized' )
		? fernlight_pro_tier_normalized( fernlight_pro_tier() )
		: ( function_exists( 'fernlight_pro_tier' ) ? sanitize_key( fernlight_pro_tier() ) : 'free' );
	$support_url     = function_exists( 'fernlight_pro_support_url' ) ? fernlight_pro_support_url() : 'https://fernlighttheme.com/support?source=admin-controlboard';
	$secondary_label = __( 'Get support', 'fernlight-companion' );
	$tier_label      = function_exists( 'fernlight_pro_tier_label' ) ? fernlight_pro_tier_label( $current_tier ) : ucfirst( $current_tier );

	// Tier label + upgrade CTA come from Companion's shared Pro bridge. The free
	// fallback is tier-agnostic; the optional Pro plugin supplies tier-specific
	// copy through the bridge filters.
	if ( function_exists( 'fernlight_pro_upgrade_cta' ) ) {
		$cta = fernlight_pro_upgrade_cta( $current_tier );
	} else {
		$cta = array(
			'label'        => __( 'Explore Fernlight Companion Pro', 'fernlight-companion' ),
			'url'          => function_exists( 'fernlight_pro_pricing_url' ) ? fernlight_pro_pricing_url() : 'https://fernlighttheme.com/pricing?source=admin-controlboard',
			'class'        => 'button-primary',
			'icon'         => 'dashicons-arrow-up-alt2',
			'show_support' => true,
		);
	}

	$upgrade_label = $cta['label'];
	$upgrade_url   = $cta['url'];
	$upgrade_class = $cta['class'];
	$upgrade_icon  = $cta['icon'];
	$show_support  = ! empty( $cta['show_support'] );
	?>
	<div class="fern-gs-section fern-perf-diag">
		<h2><?php esc_html_e( 'Performance Diagnostics', 'fernlight-companion' ); ?></h2>
		<p style="max-width:640px;font-size:14px;line-height:1.7;margin-bottom:20px">
			<?php esc_html_e( 'Live checks against this installation. Green = good. Yellow = worth reviewing. Red = action recommended.', 'fernlight-companion' ); ?>
		</p>
		<p style="font-size:13px;max-width:640px;color:#50575e;margin-top:-10px;margin-bottom:18px;">
			<?php
			printf(
				/* translators: %s: pro tier */
				esc_html__( 'Your current tier is %s.', 'fernlight-companion' ),
				esc_html( $tier_label )
			);
			?>
		</p>
		<div class="fern-pro-admin-actions" style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:18px">
			<a href="<?php echo esc_url( $upgrade_url ); ?>" class="button <?php echo esc_attr( $upgrade_class ); ?>">
				<span class="dashicons <?php echo esc_attr( $upgrade_icon ); ?>" style="vertical-align:text-top;margin-right:4px"></span>
				<?php echo esc_html( $upgrade_label ); ?>
			</a>
			<?php if ( $show_support ) : ?>
				<a href="<?php echo esc_url( $support_url ); ?>" class="button">
					<span class="dashicons dashicons-sos" style="vertical-align:text-top;margin-right:4px"></span>
					<?php echo esc_html( $secondary_label ); ?>
				</a>
			<?php endif; ?>
		</div>

		<table class="fern-diag-table">
			<thead>
				<tr>
					<th><?php esc_html_e( 'Check', 'fernlight-companion' ); ?></th>
					<th><?php esc_html_e( 'Value', 'fernlight-companion' ); ?></th>
					<th><?php esc_html_e( 'Status', 'fernlight-companion' ); ?></th>
				</tr>
			</thead>
			<tbody>
			<?php foreach ( $checks as $check ) : ?>
				<?php if ( 'section' === $check['type'] ) : ?>
					<tr class="fern-diag-section-head">
						<td colspan="3"><?php echo esc_html( $check['label'] ); ?></td>
					</tr>
				<?php else : ?>
					<tr>
						<td class="fern-diag-label"><?php echo esc_html( $check['label'] ); ?></td>
						<td class="fern-diag-value">
							<?php echo esc_html( $check['value'] ); ?>
							<?php if ( ! empty( $check['note'] ) ) : ?>
								<div class="fern-diag-note"><?php echo esc_html( $check['note'] ); ?></div>
							<?php endif; ?>
						</td>
						<td>
							<span class="fern-diag-pill fern-pill-<?php echo esc_attr( $check['status'] ); ?>">
								<?php echo esc_html( fernlight_perf_status_label( $check['status'] ) ); ?>
							</span>
						</td>
					</tr>
				<?php endif; ?>
			<?php endforeach; ?>
			</tbody>
		</table>

		<p style="margin-top:20px;font-size:13px;color:#787c82">
			<?php
			printf(
				/* translators: %s: PageSpeed Insights URL */
				esc_html__( 'For Lighthouse scores on real content, run %s (use your homepage URL).', 'fernlight-companion' ),
				'<a href="https://pagespeed.web.dev/" target="_blank" rel="noopener">PageSpeed Insights</a>'
			);
			?>
		</p>
	</div>
	<?php
}

/**
 * Map a status key to a human label.
 *
 * @param string $status green|yellow|red|blue.
 * @return string
 */
function fernlight_perf_status_label( $status ) {
	$map = array(
		'green'  => __( 'Good', 'fernlight-companion' ),
		'yellow' => __( 'Review', 'fernlight-companion' ),
		'red'    => __( 'Action needed', 'fernlight-companion' ),
		'blue'   => __( 'Info', 'fernlight-companion' ),
	);
	return isset( $map[ $status ] ) ? $map[ $status ] : $status;
}

/**
 * Collect all diagnostic checks and return an ordered array.
 *
 * Each item: [ type=>'check'|'section', label, value, note, status ]
 *
 * @return array[]
 */
function fernlight_perf_collect_checks() {
	$checks = array();

	// ---- Assets -----------------------------------------------------------
	$checks[] = array(
		'type'  => 'section',
		'label' => __( 'Assets', 'fernlight-companion' ),
	);

	$css_files = array(
		'base'       => get_theme_file_path( 'assets/css/post-styles.min.css' ),
		'components' => get_theme_file_path( 'assets/css/components.min.css' ),
		'archive'    => get_theme_file_path( 'assets/css/archive.min.css' ),
		'single'     => get_theme_file_path( 'assets/css/single.min.css' ),
	);
	$css_sizes = array();
	foreach ( $css_files as $key => $path ) {
		$css_sizes[ $key ] = file_exists( $path ) ? filesize( $path ) : 0;
	}
	$css_kb        = round( $css_sizes['base'] / 1024, 1 );
	$components_kb = round( ( $css_sizes['base'] + $css_sizes['components'] ) / 1024, 1 );
	$archive_kb    = round( ( $css_sizes['base'] + $css_sizes['archive'] ) / 1024, 1 );
	$single_kb     = round( ( $css_sizes['base'] + $css_sizes['components'] + $css_sizes['single'] ) / 1024, 1 );
	$checks[]      = array(
		'type'   => 'check',
		'label'  => __( 'Base CSS', 'fernlight-companion' ),
		'value'  => $css_kb . ' KB',
		'note'   => __( 'Always loaded: tokens, accessibility, header, and footer chrome.', 'fernlight-companion' ),
		'status' => $css_kb <= 10 ? 'green' : ( $css_kb < 50 ? 'yellow' : 'red' ),
	);
	$checks[]      = array(
		'type'   => 'check',
		'label'  => __( 'Conditional CSS paths', 'fernlight-companion' ),
		'value'  => sprintf(
			/* translators: 1: normal page KB, 2: archive KB, 3: single post KB. */
			__( 'Page %1$s KB · Archive %2$s KB · Single %3$s KB', 'fernlight-companion' ),
			$components_kb,
			$archive_kb,
			$single_kb
		),
		'note'   => __( 'Pattern, archive, single-post, newsletter, mega-menu, dark-mode, and WooCommerce CSS are split into conditional files.', 'fernlight-companion' ),
		'status' => ( $components_kb < 50 && $archive_kb < 50 && $single_kb < 50 ) ? 'green' : 'yellow',
	);

	$editor_path = get_theme_file_path( 'assets/css/editor.css' );
	$editor_kb   = file_exists( $editor_path ) ? round( filesize( $editor_path ) / 1024, 1 ) : 0;
	$checks[]    = array(
		'type'   => 'check',
		'label'  => __( 'Editor CSS', 'fernlight-companion' ),
		'value'  => $editor_kb . ' KB',
		'note'   => __( 'Admin-only; not loaded on the front end', 'fernlight-companion' ),
		'status' => 'blue',
	);

	// JavaScript.
	$js_total = 0;
	$js_files = glob( get_theme_file_path( 'assets/js/*.js' ) );
	if ( $js_files ) {
		foreach ( $js_files as $f ) {
			$js_total += filesize( $f );
		}
	}
	$js_kb    = round( $js_total / 1024, 1 );
	$checks[] = array(
		'type'   => 'check',
		'label'  => __( 'Theme JavaScript', 'fernlight-companion' ),
		'value'  => $js_kb > 0 ? $js_kb . ' KB' : '0 KB',
		'note'   => __( 'The theme loads no front-end JavaScript; optional interactive enhancements live in Fernlight Companion.', 'fernlight-companion' ),
		'status' => 'green',
	);

	// Fonts.
	$font_files = glob( get_theme_file_path( 'assets/fonts/*.woff2' ) );
	$font_count = $font_files ? count( $font_files ) : 0;
	$font_total = 0;
	if ( $font_files ) {
		foreach ( $font_files as $f ) {
			$font_total += filesize( $f );
		}
	}
	$font_kb  = round( $font_total / 1024, 1 );
	$checks[] = array(
		'type'   => 'check',
		'label'  => __( 'Self-hosted fonts', 'fernlight-companion' ),
		'value'  => $font_count . ' WOFF2 files · ' . $font_kb . ' KB total',
		'note'   => __( 'Preloaded. No third-party font CDN requests.', 'fernlight-companion' ),
		'status' => $font_count > 0 ? 'green' : 'yellow',
	);

	// ---- Environment ------------------------------------------------------
	$checks[] = array(
		'type'  => 'section',
		'label' => __( 'Environment', 'fernlight-companion' ),
	);

	$wp_version = get_bloginfo( 'version' );
	$wp_ok      = version_compare( $wp_version, '6.7', '>=' );
	$checks[]   = array(
		'type'   => 'check',
		'label'  => __( 'WordPress version', 'fernlight-companion' ),
		'value'  => $wp_version,
		'note'   => __( 'Minimum: 6.7', 'fernlight-companion' ),
		'status' => $wp_ok ? 'green' : 'red',
	);

	$php_version = PHP_VERSION;
	$php_ok      = version_compare( $php_version, '8.0', '>=' );
	$checks[]    = array(
		'type'   => 'check',
		'label'  => __( 'PHP version', 'fernlight-companion' ),
		'value'  => $php_version,
		'note'   => __( 'Minimum: 8.0', 'fernlight-companion' ),
		'status' => $php_ok ? 'green' : 'red',
	);

	// Page caching.
	$cache_active = fernlight_perf_detect_cache();
	$checks[]     = array(
		'type'   => 'check',
		'label'  => __( 'Page caching', 'fernlight-companion' ),
		'value'  => $cache_active ? $cache_active : __( 'None detected', 'fernlight-companion' ),
		'note'   => $cache_active
			? __( 'Cache plugin active — good for TTFB', 'fernlight-companion' )
			: __( 'Consider a caching plugin (WP Super Cache, W3TC, LiteSpeed Cache) for better TTFB', 'fernlight-companion' ),
		'status' => $cache_active ? 'green' : 'yellow',
	);

	// ---- Theme features ---------------------------------------------------
	$checks[] = array(
		'type'  => 'section',
		'label' => __( 'Theme features', 'fernlight-companion' ),
	);

	$dark_disabled = (bool) get_option( 'fernlight_disable_dark_mode', 1 );
	$checks[]      = array(
		'type'   => 'check',
		'label'  => __( 'Auto dark mode', 'fernlight-companion' ),
		'value'  => $dark_disabled ? __( 'Disabled (light-only)', 'fernlight-companion' ) : __( 'Enabled (follows OS preference)', 'fernlight-companion' ),
		'note'   => __( 'Toggle in Settings tab', 'fernlight-companion' ),
		'status' => 'blue',
	);

	$companion_active = defined( 'FERNLIGHT_COMPANION_VERSION' );
	$checks[]         = array(
		'type'   => 'check',
		'label'  => __( 'Fernlight Companion', 'fernlight-companion' ),
		'value'  => $companion_active
			? sprintf( /* translators: %s: plugin version number */ __( 'Active (v%s)', 'fernlight-companion' ), FERNLIGHT_COMPANION_VERSION )
			: __( 'Not active', 'fernlight-companion' ),
		'note'   => $companion_active
			? __( 'Icon block, accordion, capabilities API, and editorial blocks available', 'fernlight-companion' )
			: __( 'Install for icon block, accordion, and editorial content blocks', 'fernlight-companion' ),
		'status' => $companion_active ? 'green' : 'blue',
	);

	// Pattern count.
	$pattern_count = 0;
	if ( class_exists( 'WP_Block_Patterns_Registry' ) ) {
		$all_patterns = WP_Block_Patterns_Registry::get_instance()->get_all_registered();
		foreach ( $all_patterns as $p ) {
			if ( isset( $p['slug'] ) && 0 === strpos( $p['slug'], 'fernlight/' ) ) {
				++$pattern_count;
			}
		}
	}
	$checks[] = array(
		'type'   => 'check',
		'label'  => __( 'Registered patterns', 'fernlight-companion' ),
		'value'  => $pattern_count . ' ' . __( 'Fernlight patterns', 'fernlight-companion' ),
		'note'   => __( 'Browse via Design → Patterns in the Site Editor', 'fernlight-companion' ),
		'status' => $pattern_count >= 20 ? 'green' : ( $pattern_count > 0 ? 'yellow' : 'red' ),
	);

	// Style variation count.
	$var_files = glob( get_theme_file_path( 'styles/*.json' ) );
	$var_count = $var_files ? count( $var_files ) : 0;
	$checks[]  = array(
		'type'   => 'check',
		'label'  => __( 'Style variations', 'fernlight-companion' ),
		'value'  => $var_count . ' ' . __( 'variations available', 'fernlight-companion' ),
		'note'   => __( 'Switch in Appearance → Editor → Styles', 'fernlight-companion' ),
		'status' => $var_count >= 5 ? 'green' : 'yellow',
	);

	return $checks;
}

/**
 * Detect common page-cache plugins by checking active plugins list.
 *
 * @return string|false Plugin name if found, false otherwise.
 */
function fernlight_perf_detect_cache() {
	$known = array(
		'wp-super-cache/wp-cache.php'                => 'WP Super Cache',
		'w3-total-cache/w3-total-cache.php'          => 'W3 Total Cache',
		'wp-fastest-cache/wpFastestCache.php'        => 'WP Fastest Cache',
		'litespeed-cache/litespeed-cache.php'        => 'LiteSpeed Cache',
		'sg-cachepress/sg-cachepress.php'            => 'SiteGround Optimizer',
		'comet-cache/comet-cache.php'                => 'Comet Cache',
		'hummingbird-performance/wp-hummingbird.php' => 'Hummingbird',
		'wp-rocket/wp-rocket.php'                    => 'WP Rocket',
	);

	$active = (array) get_option( 'active_plugins', array() );

	foreach ( $known as $file => $name ) {
		if ( in_array( $file, $active, true ) ) {
			return $name;
		}
	}

	// Also check object cache drop-in.
	if ( file_exists( WP_CONTENT_DIR . '/object-cache.php' ) ) {
		return __( 'Object cache drop-in active', 'fernlight-companion' );
	}

	return false;
}
