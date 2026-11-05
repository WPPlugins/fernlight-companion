<?php
/**
 * Fernlight Companion Pro upgrade panel for the Site Editor.
 *
 * Registers a quiet, dismissible PluginSidebar in the Site Editor that points
 * to Fernlight Companion Pro. This lives in Companion (not the theme) on purpose:
 * WordPress.org theme reviewers treat extending the block-editor / Site Editor
 * UI as plugin-only functionality. With Companion active the panel appears;
 * with Companion inactive the theme stays clean and review-safe.
 *
 * Only loaded when a supported Fernlight theme is active (see the require guard
 * in fernlight-companion.php). Companion provides the Pro bridge; the
 * function_exists() checks retain compatibility with older releases.
 *
 * @package Fernlight_Companion
 */

defined( 'ABSPATH' ) || exit;

/**
 * Load the quiet Pro panel inside the Site Editor.
 *
 * @param string $hook Current admin page hook.
 */
function fernlight_companion_enqueue_pro_panel_assets( $hook ) {
	// Site Editor only, and only when Fernlight Companion Pro is not already active.
	if ( 'site-editor.php' !== $hook ) {
		return;
	}

	if ( ! function_exists( 'fernlight_pro_active' ) || fernlight_pro_active() ) {
		return;
	}

	$current_tier = function_exists( 'fernlight_pro_tier' ) ? strtolower( fernlight_pro_tier() ) : 'free';
	if ( function_exists( 'fernlight_pro_tier_normalized' ) ) {
		$current_tier = fernlight_pro_tier_normalized( $current_tier );
	}
	$tier_label      = function_exists( 'fernlight_pro_tier_label' ) ? fernlight_pro_tier_label( $current_tier ) : ucfirst( $current_tier );
	$pro_pricing_url = function_exists( 'fernlight_pro_pricing_url' ) ? fernlight_pro_pricing_url() : 'https://fernlighttheme.com/pricing?source=admin-controlboard';
	$pro_support_url = function_exists( 'fernlight_pro_support_url' ) ? fernlight_pro_support_url() : 'https://fernlighttheme.com/support?source=admin-controlboard';

	// The upgrade CTA (label, URL, icon, support link) comes from Companion's Pro
	// bridge so this panel holds no tier names of its own. The free
	// fallback is tier-agnostic; the optional Pro plugin supplies tier-specific
	// copy via the fernlight_pro_upgrade_cta filter.
	if ( function_exists( 'fernlight_pro_upgrade_cta' ) ) {
		$cta = fernlight_pro_upgrade_cta( $current_tier );
	} else {
		$cta = array(
			'label'        => __( 'Explore Fernlight Companion Pro', 'fernlight-companion' ),
			'url'          => $pro_pricing_url,
			'class'        => 'button-primary',
			'icon'         => 'dashicons-arrow-up-alt2',
			'show_support' => true,
		);
	}

	$pro_cta = array(
		'label'       => $cta['label'],
		'url'         => esc_url_raw( $cta['url'] ),
		'variant'     => ( false !== strpos( (string) $cta['class'], 'primary' ) ) ? 'primary' : 'secondary',
		'icon'        => $cta['icon'],
		'showSupport' => ! empty( $cta['show_support'] ),
	);

	$pro_panel_i18n = array(
		'panelTitle'          => __( 'Fernlight Companion Pro', 'fernlight-companion' ),
		/* translators: %s: current Fernlight Companion Pro tier label. */
		'chipCurrent'         => __( 'Current tier: %s', 'fernlight-companion' ),
		'panelIntro'          => __( 'Unlock advanced block patterns, starter sites, and premium workflow tools when your site needs more control.', 'fernlight-companion' ),
		'featureDisplayRules' => __( 'Conditional display rules', 'fernlight-companion' ),
		'featureHeaderFooter' => __( 'Header and footer builder tools', 'fernlight-companion' ),
		'featurePatterns'     => __( 'Premium patterns and starter sites', 'fernlight-companion' ),
		'featureAbilities'    => __( 'Reviewable draft workflows', 'fernlight-companion' ),
		'hidePanel'           => __( 'Hide this panel', 'fernlight-companion' ),
		'getSupport'          => __( 'Get support', 'fernlight-companion' ),
	);

	wp_enqueue_script(
		'fernlight-companion-pro-panel',
		FERNLIGHT_COMPANION_URL . 'assets/js/pro-panel.js',
		array( 'wp-components', 'wp-edit-site', 'wp-element', 'wp-plugins' ),
		FERNLIGHT_COMPANION_VERSION,
		true
	);

	wp_localize_script(
		'fernlight-companion-pro-panel',
		'fernlightProPanel',
		array(
			'currentLabel' => $tier_label,
			'cta'          => $pro_cta,
			'supportUrl'   => esc_url_raw( $pro_support_url ),
			'i18n'         => $pro_panel_i18n,
		)
	);

	wp_add_inline_style(
		'wp-edit-site',
		'.fernlight-pro-panel-list{margin-left:1em;list-style:disc}.fernlight-pro-panel-list li{margin-bottom:6px}'
		. '.fernlight-pro-panel-actions{display:flex;flex-wrap:wrap;gap:8px;margin-top:14px}'
		. '.fernlight-pro-panel-button{display:inline-flex;align-items:center;gap:6px}'
		. '.fernlight-pro-panel-button .dashicons{margin-top:1px;font-size:14px;line-height:1}'
		. '.fernlight-pro-panel-chip-row{display:flex;flex-wrap:wrap;gap:8px;margin:2px 0 14px}'
		. '.fernlight-pro-panel-chip{display:inline-flex;align-items:center;gap:6px;padding:3px 10px;border-radius:999px;font-size:11px;line-height:1.2;font-weight:600;letter-spacing:.03em}'
		. '.fernlight-pro-panel-chip--ok{background:#f3f7fa;color:#1c2a32}'
		. '.fernlight-pro-panel-chip--upgrade{background:#e6f0f7;color:#1c4f7a}'
		. '.fernlight-pro-panel-chip--warn{background:#fff7e0;color:#5f4f2a}'
		. '.fernlight-pro-panel-chip .dashicons{font-size:12px;opacity:.8}'
	);
}
add_action( 'admin_enqueue_scripts', 'fernlight_companion_enqueue_pro_panel_assets' );
