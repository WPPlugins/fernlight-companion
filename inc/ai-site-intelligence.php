<?php
/**
 * AI site intelligence, prompt guidance, and read-only maintenance exports.
 *
 * @package fernlight-companion
 */

defined( 'ABSPATH' ) || exit;

/**
 * Enqueue styles only on the surface that uses them.
 *
 * @param string $hook_suffix Current admin screen.
 */
function fernlight_enqueue_admin_ai( $hook_suffix ) {
	if ( 'tools_page_fernlight-ai-intelligence' !== $hook_suffix ) {
		return;
	}
	wp_enqueue_style( 'fernlight-companion-admin-ai', FERNLIGHT_COMPANION_URL . 'assets/css/admin-ai.css', array(), FERNLIGHT_COMPANION_VERSION );
}
add_action( 'admin_enqueue_scripts', 'fernlight_enqueue_admin_ai' );


/**
 * Return the option name used for the public llms.txt toggle.
 *
 * @return string
 */
function fernlight_companion_ai_llms_option_name() {
	return 'fernlight_companion_public_llms_enabled';
}

/**
 * Return the REST path used in public discovery payloads.
 *
 * @param string $path Namespace-relative route path.
 * @return string
 */
function fernlight_companion_ai_rest_path( $path ) {
	$path = '/' . ltrim( (string) $path, '/' );

	return '/wp-json' . $path;
}

/**
 * Return the base Companion-owned discovery registry.
 *
 * Pro can append its own entries with the fernlight_stack_manifest_features
 * filter. The theme stays passive: Companion reads its metadata and declares it.
 *
 * @return array<int,array<string,mixed>>
 */
function fernlight_companion_ai_base_feature_registry() {
	return array(
		array(
			'feature'    => 'stack-manifest',
			'edition'    => 'companion',
			'access'     => 'public-read',
			'rest_route' => fernlight_companion_ai_rest_path( '/fernlight/v1/manifest' ),
			'methods'    => array( 'GET' ),
			'note'       => __( 'Canonical first-contact map for editions, surfaces, features, and write workflows.', 'fernlight-companion' ),
		),
		array(
			'feature'    => 'capability-manifest',
			'edition'    => 'companion',
			'access'     => 'public-read',
			'rest_route' => fernlight_companion_ai_rest_path( '/fernlight/v1/capabilities' ),
			'methods'    => array( 'GET' ),
			'note'       => __( 'Backward-compatible discovery payload for blocks, patterns, abilities, and stack identity.', 'fernlight-companion' ),
		),
		array(
			'feature'    => 'pattern-discovery',
			'edition'    => 'companion',
			'access'     => 'public-read',
			'ability'    => 'fernlight/list-patterns',
			'rest_route' => fernlight_companion_ai_rest_path( '/fernlight/v1/patterns' ),
			'methods'    => array( 'GET' ),
		),
		array(
			'feature' => 'page-composition',
			'edition' => 'companion',
			'access'  => 'editor-read',
			'ability' => 'fernlight/compose-page',
			'methods' => array( 'POST' ),
			'note'    => __( 'Returns markup/recipes only; Pro owns draft creation.', 'fernlight-companion' ),
		),
		array(
			'feature'    => 'performance-report',
			'edition'    => 'companion',
			'access'     => 'public-read',
			'ability'    => 'fernlight/get-performance-report',
			'rest_route' => fernlight_companion_ai_rest_path( '/fernlight/v1/perf' ),
			'methods'    => array( 'GET' ),
		),
		array(
			'feature'    => 'agent-brief',
			'edition'    => 'companion',
			'access'     => 'editor-read',
			'ability'    => 'fernlight/get-agent-brief',
			'rest_route' => fernlight_companion_ai_rest_path( '/fernlight/v1/ai/agent-brief' ),
			'methods'    => array( 'GET' ),
		),
		array(
			'feature'    => 'site-context',
			'edition'    => 'companion',
			'access'     => 'editor-read',
			'ability'    => 'fernlight/get-site-context',
			'rest_route' => fernlight_companion_ai_rest_path( '/fernlight/v1/ai/context' ),
			'methods'    => array( 'GET' ),
		),
		array(
			'feature'    => 'ai-readiness',
			'edition'    => 'companion',
			'access'     => 'editor-read',
			'rest_route' => fernlight_companion_ai_rest_path( '/fernlight/v1/ai/readiness' ),
			'methods'    => array( 'GET' ),
		),
		array(
			'feature'    => 'pattern-recommendations',
			'edition'    => 'companion',
			'access'     => 'public-read',
			'ability'    => 'fernlight/recommend-patterns',
			'rest_route' => fernlight_companion_ai_rest_path( '/fernlight/v1/recommend-patterns' ),
			'methods'    => array( 'GET' ),
		),
		array(
			'feature'    => 'content-inventory',
			'edition'    => 'companion',
			'access'     => 'editor-read',
			'ability'    => 'fernlight/get-content-inventory',
			'rest_route' => fernlight_companion_ai_rest_path( '/fernlight/v1/ai/content-inventory' ),
			'methods'    => array( 'GET' ),
		),
		array(
			'feature'    => 'prompt-recipes',
			'edition'    => 'companion',
			'access'     => 'editor-read',
			'rest_route' => fernlight_companion_ai_rest_path( '/fernlight/v1/ai/prompt-recipes' ),
			'methods'    => array( 'GET' ),
		),
		array(
			'feature'    => 'maintenance-report',
			'edition'    => 'companion',
			'access'     => 'editor-read',
			'ability'    => 'fernlight/get-site-maintenance-report',
			'rest_route' => fernlight_companion_ai_rest_path( '/fernlight/v1/ai/maintenance' ),
			'methods'    => array( 'GET' ),
		),
		array(
			'feature'    => 'llms-guidance',
			'edition'    => 'companion',
			'access'     => 'editor-read',
			'rest_route' => fernlight_companion_ai_rest_path( '/fernlight/v1/ai/llms' ),
			'methods'    => array( 'GET' ),
			'note'       => __( 'Private preview of the text that will be served at /llms.txt only when the owner enables the public toggle.', 'fernlight-companion' ),
		),
		array(
			'feature'    => 'content-recommendations',
			'edition'    => 'companion',
			'access'     => 'editor-read',
			'ability'    => 'fernlight/get-content-recommendations',
			'rest_route' => fernlight_companion_ai_rest_path( '/fernlight/v1/ai/content-recommendations' ),
			'methods'    => array( 'GET' ),
		),
		array(
			'feature'    => 'slot-copy-scaffolds',
			'edition'    => 'companion',
			'access'     => 'editor-read',
			'ability'    => 'fernlight/draft-slot-copy',
			'rest_route' => fernlight_companion_ai_rest_path( '/fernlight/v1/ai/draft-slot-copy' ),
			'methods'    => array( 'GET' ),
			'note'       => __( 'Returns placeholder scaffolds and voice guardrails only; it does not write copy.', 'fernlight-companion' ),
		),
		array(
			'feature'    => 'page-validation',
			'edition'    => 'companion',
			'access'     => 'editor-read',
			'ability'    => 'fernlight/validate-page',
			'rest_route' => fernlight_companion_ai_rest_path( '/fernlight/v1/ai/validate-page' ),
			'methods'    => array( 'GET' ),
		),
		array(
			'feature'    => 'internal-link-suggestions',
			'edition'    => 'companion',
			'access'     => 'editor-read',
			'ability'    => 'fernlight/suggest-internal-links',
			'rest_route' => fernlight_companion_ai_rest_path( '/fernlight/v1/ai/internal-links' ),
			'methods'    => array( 'GET' ),
		),
		array(
			'feature'    => 'cta-wiring',
			'edition'    => 'companion',
			'access'     => 'editor-read',
			'ability'    => 'fernlight/wire-cta',
			'rest_route' => fernlight_companion_ai_rest_path( '/fernlight/v1/ai/wire-cta' ),
			'methods'    => array( 'GET' ),
		),
		array(
			'feature'    => 'content-performance',
			'edition'    => 'companion',
			'access'     => 'admin-read',
			'ability'    => 'fernlight/get-content-performance',
			'rest_route' => fernlight_companion_ai_rest_path( '/fernlight/v1/ai/content-performance' ),
			'methods'    => array( 'GET' ),
		),
		array(
			'feature'    => 'style-variation-discovery',
			'edition'    => 'companion',
			'access'     => 'public-read',
			'ability'    => 'fernlight/list-style-variations',
			'rest_route' => fernlight_companion_ai_rest_path( '/fernlight/v1/ai/style-variations' ),
			'methods'    => array( 'GET' ),
		),
		array(
			'feature'    => 'style-recommendation',
			'edition'    => 'companion',
			'access'     => 'public-read',
			'ability'    => 'fernlight/recommend-style',
			'rest_route' => fernlight_companion_ai_rest_path( '/fernlight/v1/ai/recommend-style' ),
			'methods'    => array( 'GET' ),
		),
	);
}

/**
 * Normalize one feature entry for manifest output.
 *
 * @param array<string,mixed> $feature Feature entry.
 * @return array<string,mixed>
 */
function fernlight_companion_ai_normalize_feature( $feature ) {
	$feature = is_array( $feature ) ? $feature : array();
	$methods = isset( $feature['methods'] ) ? (array) $feature['methods'] : array( 'GET' );
	$methods = array_values( array_filter( array_map( 'sanitize_key', $methods ) ) );
	$methods = array_map( 'strtoupper', $methods );

	return array_filter(
		array(
			'feature'    => isset( $feature['feature'] ) ? sanitize_key( $feature['feature'] ) : '',
			'edition'    => isset( $feature['edition'] ) ? sanitize_key( $feature['edition'] ) : 'companion',
			'access'     => isset( $feature['access'] ) ? sanitize_key( $feature['access'] ) : 'public-read',
			'ability'    => isset( $feature['ability'] ) ? sanitize_text_field( $feature['ability'] ) : null,
			'rest_route' => isset( $feature['rest_route'] ) ? esc_url_raw( $feature['rest_route'] ) : null,
			'methods'    => $methods,
			'admin_url'  => isset( $feature['admin_url'] ) ? esc_url_raw( $feature['admin_url'] ) : null,
			'note'       => isset( $feature['note'] ) ? wp_strip_all_tags( $feature['note'] ) : null,
		),
		static function ( $value ) {
			return null !== $value && '' !== $value && array() !== $value;
		}
	);
}

/**
 * Return all manifest features after Pro or site-specific contributions.
 *
 * @return array<int,array<string,mixed>>
 */
function fernlight_companion_ai_stack_features() {
	$features = (array) apply_filters( 'fernlight_stack_manifest_features', fernlight_companion_ai_base_feature_registry() );
	$out      = array();

	foreach ( $features as $feature ) {
		$normalized = fernlight_companion_ai_normalize_feature( $feature );
		if ( ! empty( $normalized['feature'] ) ) {
			$out[] = $normalized;
		}
	}

	return $out;
}

/**
 * Find a feature entry by ability name.
 *
 * @param string $ability Ability name.
 * @return array<string,mixed>
 */
function fernlight_companion_ai_feature_by_ability( $ability ) {
	foreach ( fernlight_companion_ai_stack_features() as $feature ) {
		if ( ! empty( $feature['ability'] ) && $ability === $feature['ability'] ) {
			return $feature;
		}
	}

	return array();
}

/**
 * Return Abilities API metadata that cross-links to the REST equivalent.
 *
 * @param string $ability Ability name.
 * @return array<string,mixed>
 */
function fernlight_companion_ai_ability_meta( $ability ) {
	$meta = array(
		'show_in_rest'           => true,
		'expected_input_wrapper' => array( 'input' => array() ),
	);

	$feature = fernlight_companion_ai_feature_by_ability( $ability );
	if ( empty( $feature ) ) {
		return $meta;
	}

	$meta['edition'] = $feature['edition'];
	$meta['access']  = $feature['access'];

	if ( 'public-read' === $feature['access'] ) {
		$meta['mcp']          = array( 'public' => true );
		$meta['mcp.public']   = true;
		$meta['mcp_boundary'] = __( 'Public read-only Fernlight metadata. Does not create, edit, or publish content.', 'fernlight-companion' );
	}

	if ( ! empty( $feature['rest_route'] ) ) {
		$meta['rest_equivalent'] = $feature['rest_route'];
		$meta['rest_methods']    = $feature['methods'];
	}

	return $meta;
}

/**
 * Add REST/Ability cross-links to a route response.
 *
 * @param array<string,mixed> $data    Response data.
 * @param string              $ability Ability name.
 * @return array<string,mixed>
 */
function fernlight_companion_ai_with_route_meta( $data, $ability ) {
	if ( ! is_array( $data ) ) {
		return $data;
	}

	$feature = fernlight_companion_ai_feature_by_ability( $ability );
	if ( empty( $feature ) ) {
		return $data;
	}

	$data['surface_equivalents'] = array_filter(
		array(
			'ability'    => $ability,
			'rest_route' => isset( $feature['rest_route'] ) ? $feature['rest_route'] : null,
			'methods'    => isset( $feature['methods'] ) ? $feature['methods'] : array(),
			'edition'    => isset( $feature['edition'] ) ? $feature['edition'] : 'companion',
		),
		static function ( $value ) {
			return null !== $value && '' !== $value && array() !== $value;
		}
	);

	$data['ability_equivalent'] = $ability;

	return $data;
}

/**
 * Enrich human-readable ability descriptor groups with cross-links.
 *
 * @param array<string,mixed> $groups Ability groups.
 * @return array<string,mixed>
 */
function fernlight_companion_ai_enrich_ability_groups( $groups ) {
	foreach ( $groups as $group_key => $items ) {
		if ( ! is_array( $items ) || isset( $items['abilities_api'] ) ) {
			continue;
		}

		foreach ( $items as $item_key => $item ) {
			if ( ! is_array( $item ) || empty( $item['ability'] ) ) {
				continue;
			}

			$feature = fernlight_companion_ai_feature_by_ability( $item['ability'] );
			if ( empty( $feature ) ) {
				continue;
			}

			$groups[ $group_key ][ $item_key ]['edition'] = $feature['edition'];
			$groups[ $group_key ][ $item_key ]['access']  = $feature['access'];

			if ( ! empty( $feature['rest_route'] ) ) {
				$groups[ $group_key ][ $item_key ]['rest_equivalent'] = $feature['rest_route'];
				$groups[ $group_key ][ $item_key ]['methods']         = $feature['methods'];
			}
		}
	}

	return $groups;
}

/**
 * Return edition identity for the full Fernlight stack.
 *
 * @return array<string,array<string,mixed>>
 */
function fernlight_companion_ai_stack_editions() {
	$theme_version = defined( 'FERNLIGHT_VERSION' ) ? FERNLIGHT_VERSION : null;
	$theme_active  = function_exists( 'fernlight_companion_is_fernlight_theme' ) ? fernlight_companion_is_fernlight_theme() : defined( 'FERNLIGHT_VERSION' );

	if ( null === $theme_version && function_exists( 'wp_get_theme' ) ) {
		$theme = wp_get_theme();
		if ( 'fernlight' === $theme->get_template() && $theme->parent() ) {
			$theme_version = (string) $theme->parent()->get( 'Version' );
		} elseif ( 'fernlight' === $theme->get_stylesheet() || 'fernlight' === $theme->get_template() ) {
			$theme_version = (string) $theme->get( 'Version' );
		}
	}

	$pro_active  = defined( 'FERNLIGHT_PRO_VERSION' ) || (bool) apply_filters( 'fernlight_pro_active', false );
	$pro_tier    = apply_filters( 'fernlight_pro_tier', '' );
	$pro_tier    = is_string( $pro_tier ) ? sanitize_key( $pro_tier ) : '';
	$pro_license = $pro_active ? ( 'free' === $pro_tier || '' === $pro_tier ? 'inactive' : 'valid' ) : 'not_installed';

	if ( class_exists( 'Fernlight_Pro_License' ) ) {
		$pro_tier    = Fernlight_Pro_License::get_tier();
		$pro_license = 'free' === $pro_tier ? 'inactive' : 'valid';
	}

	$editions = array(
		'theme'     => array(
			'name'    => 'Fernlight',
			'version' => $theme_version,
			'active'  => (bool) $theme_active,
			'role'    => __( 'Passive theme metadata, design tokens, patterns, templates, and editorial intent.', 'fernlight-companion' ),
		),
		'companion' => array(
			'name'    => 'Fernlight Companion',
			'version' => FERNLIGHT_COMPANION_VERSION,
			'active'  => true,
			'role'    => __( 'Read-only site intelligence, REST/Abilities discovery, prompts, audits, and exports.', 'fernlight-companion' ),
		),
		'pro'       => array(
			'name'    => 'Fernlight Companion Pro',
			'version' => defined( 'FERNLIGHT_PRO_VERSION' ) ? FERNLIGHT_PRO_VERSION : null,
			'active'  => (bool) $pro_active,
			'tier'    => $pro_tier,
			'license' => $pro_license,
			'role'    => __( 'Gated, reviewable, draft-first write workflows with provenance.', 'fernlight-companion' ),
		),
	);

	return (array) apply_filters( 'fernlight_stack_manifest_editions', $editions );
}

/**
 * Return first-contact surfaces for the stack.
 *
 * @return array<string,string>
 */
function fernlight_companion_ai_stack_surfaces() {
	$surfaces = array(
		'manifest'      => fernlight_companion_ai_rest_path( '/fernlight/v1/manifest' ),
		'capabilities'  => fernlight_companion_ai_rest_path( '/fernlight/v1/capabilities' ),
		'abilities_api' => fernlight_companion_ai_rest_path( '/wp-abilities/v1/abilities' ),
		'rest'          => fernlight_companion_ai_rest_path( '/fernlight/v1' ),
		'mcp'           => fernlight_companion_ai_rest_path( '/mcp/mcp-adapter-default-server' ),
	);

	return (array) apply_filters( 'fernlight_stack_manifest_surfaces', $surfaces );
}

/**
 * Return safe bootstrap instructions for agents and API clients.
 *
 * @return string[]
 */
function fernlight_companion_ai_bootstrap_sequence() {
	return array(
		'Start with authenticated GET /wp-json/fernlight/v1/ai/agent-brief or the exposed fernlight/get-agent-brief MCP ability.',
		'GET /wp-json/fernlight/v1/manifest for the detailed tool reference.',
		'GET /wp-json/wp-abilities/v1/abilities',
	);
}

/**
 * Return active feature slugs.
 *
 * @return string[]
 */
function fernlight_companion_ai_active_features() {
	$features = array();

	foreach ( fernlight_companion_ai_stack_features() as $feature ) {
		$features[] = $feature['feature'];
	}

	return array_values( array_unique( $features ) );
}

/**
 * Return write workflow declarations.
 *
 * @return array<int,array<string,mixed>>
 */
function fernlight_companion_ai_write_workflows() {
	$editions   = fernlight_companion_ai_stack_editions();
	$pro_active = ! empty( $editions['pro']['active'] );

	$workflows = array(
		array(
			'name'    => 'pro-draft-workflows',
			'edition' => 'pro',
			'active'  => $pro_active,
			'access'  => $pro_active ? 'capability-and-license-checked' : 'pro-required',
			'note'    => $pro_active
				? __( 'Pro write workflows are gated, draft-first, and human-reviewed.', 'fernlight-companion' )
				: __( 'Install and activate Fernlight Companion Pro to add gated, reviewable write workflows.', 'fernlight-companion' ),
		),
	);

	return array_values( (array) apply_filters( 'fernlight_stack_manifest_write_workflows', $workflows ) );
}

/**
 * Build the canonical Fernlight stack manifest.
 *
 * @return array<string,mixed>
 */
function fernlight_companion_ai_stack_manifest() {
	$manifest = array(
		'schema_version'  => '1.0',
		'generated_at'    => current_time( 'mysql' ),
		'editions'        => fernlight_companion_ai_stack_editions(),
		'surfaces'        => fernlight_companion_ai_stack_surfaces(),
		'bootstrap'       => fernlight_companion_ai_bootstrap_sequence(),
		'active_features' => fernlight_companion_ai_active_features(),
		'features'        => fernlight_companion_ai_stack_features(),
		'write_workflows' => fernlight_companion_ai_write_workflows(),
	);

	return (array) apply_filters( 'fernlight_stack_manifest', $manifest );
}

/**
 * Admin URL for the AI intelligence screen.
 *
 * @return string
 */
function fernlight_companion_ai_admin_url() {
	return admin_url( 'tools.php?page=fernlight-ai-intelligence' );
}

/**
 * Register the AI intelligence admin page.
 */
function fernlight_companion_ai_register_admin_page() {
	add_management_page(
		__( 'Fernlight AI Connections', 'fernlight-companion' ),
		__( 'Fernlight AI Connections', 'fernlight-companion' ),
		'edit_posts',
		'fernlight-ai-intelligence',
		'fernlight_companion_ai_render_admin_page'
	);
}
add_action( 'admin_menu', 'fernlight_companion_ai_register_admin_page' );

/**
 * Save AI intelligence settings.
 */
function fernlight_companion_ai_save_settings() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You do not have permission to save these settings.', 'fernlight-companion' ) );
	}

	check_admin_referer( 'fernlight_ai_save_settings', 'fernlight_ai_nonce' );

	$enabled = isset( $_POST['fernlight_public_llms'] ) ? 1 : 0;
	update_option( fernlight_companion_ai_llms_option_name(), $enabled );

	wp_safe_redirect(
		add_query_arg(
			array(
				'page'  => 'fernlight-ai-intelligence',
				'saved' => '1',
			),
			admin_url( 'tools.php' )
		)
	);
	exit;
}
add_action( 'admin_post_fernlight_ai_save_settings', 'fernlight_companion_ai_save_settings' );

/**
 * Export the AI context pack as JSON or Markdown.
 */
function fernlight_companion_ai_export_context() {
	if ( ! current_user_can( 'edit_posts' ) ) {
		wp_die( esc_html__( 'You do not have permission to export site context.', 'fernlight-companion' ) );
	}

	check_admin_referer( 'fernlight_ai_export_context' );

	$format   = isset( $_GET['format'] ) ? sanitize_key( wp_unslash( $_GET['format'] ) ) : 'json';
	$filename = sanitize_title( get_bloginfo( 'name' ) );
	$filename = $filename ? $filename : 'fernlight-site-context';

	if ( 'md' === $format ) {
		nocache_headers();
		header( 'Content-Type: text/markdown; charset=' . get_option( 'blog_charset' ) );
		header( 'Content-Disposition: attachment; filename="' . $filename . '-ai-assistant-export.md"' );
		echo fernlight_companion_ai_context_markdown(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Markdown file download; all fields are escaped during construction.
		exit;
	}

	nocache_headers();
	header( 'Content-Type: application/json; charset=' . get_option( 'blog_charset' ) );
	header( 'Content-Disposition: attachment; filename="' . $filename . '-ai-assistant-export.json"' );
	echo wp_json_encode( fernlight_companion_ai_assistant_export_pack(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES );
	exit;
}
add_action( 'admin_post_fernlight_ai_export_context', 'fernlight_companion_ai_export_context' );

/**
 * Render the AI Site Intelligence admin page.
 */
function fernlight_companion_ai_render_context_report() {
	if ( ! current_user_can( 'edit_posts' ) ) {
		return;
	}

	$readiness     = fernlight_companion_ai_readiness_report();
	$inventory     = fernlight_companion_ai_content_inventory();
	$maintenance   = fernlight_companion_ai_maintenance_report();
	$llms_enabled  = (bool) get_option( fernlight_companion_ai_llms_option_name(), 0 );
	$json_export   = wp_nonce_url(
		add_query_arg(
			array(
				'action' => 'fernlight_ai_export_context',
				'format' => 'json',
			),
			admin_url( 'admin-post.php' )
		),
		'fernlight_ai_export_context'
	);
	$md_export     = wp_nonce_url(
		add_query_arg(
			array(
				'action' => 'fernlight_ai_export_context',
				'format' => 'md',
			),
			admin_url( 'admin-post.php' )
		),
		'fernlight_ai_export_context'
	);
	$llms_preview  = fernlight_companion_ai_llms_text();
	$site_context  = fernlight_companion_ai_site_context();
	$pattern_count = isset( $site_context['patterns']['count'] ) ? (int) $site_context['patterns']['count'] : 0;
	?>
	<div class="wrap fern-ai-wrap">

		<h2><?php esc_html_e( 'Site Intelligence', 'fernlight-companion' ); ?></h2>
		<?php if ( isset( $_GET['saved'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- status flag only. ?>
			<div class="notice notice-success inline"><p><?php esc_html_e( 'AI settings saved.', 'fernlight-companion' ); ?></p></div>
		<?php endif; ?>
		<p class="fern-ai-muted">
			<?php esc_html_e( 'Everything here is local and read-only unless you explicitly enable the public llms.txt text output. No AI provider is called from this plugin.', 'fernlight-companion' ); ?>
		</p>

		<div class="fern-ai-grid">
			<div class="fern-ai-card">
				<h2><?php esc_html_e( 'Readiness', 'fernlight-companion' ); ?></h2>
				<p>
					<span class="fern-ai-pill fern-ai-green">
						<?php
						printf(
							/* translators: 1: green check count, 2: total check count. */
							esc_html__( '%1$d/%2$d ready', 'fernlight-companion' ),
							(int) $readiness['summary']['green'],
							(int) $readiness['summary']['total']
						);
						?>
					</span>
				</p>
				<ul class="fern-ai-list">
					<?php foreach ( $readiness['checks'] as $check ) : ?>
						<li>
							<strong><?php echo esc_html( $check['label'] ); ?>:</strong>
							<?php echo esc_html( $check['message'] ); ?>
						</li>
					<?php endforeach; ?>
				</ul>
			</div>

			<div class="fern-ai-card">
				<h2><?php esc_html_e( 'Context Pack', 'fernlight-companion' ); ?></h2>
				<p class="fern-ai-muted">
					<?php
					printf(
							/* translators: %d: pattern count. */
						esc_html__( 'Includes context, readiness, %d patterns, guardrails, recommendations, prompt recipes, abilities, and safe-use instructions.', 'fernlight-companion' ),
						(int) $pattern_count
					);
					?>
				</p>
				<p>
					<a class="button button-primary" href="<?php echo esc_url( $json_export ); ?>"><?php esc_html_e( 'Export for AI assistant — JSON', 'fernlight-companion' ); ?></a>
					<a class="button" href="<?php echo esc_url( $md_export ); ?>"><?php esc_html_e( 'Export for AI assistant — Markdown', 'fernlight-companion' ); ?></a>
				</p>
			</div>

			<div class="fern-ai-card">
				<h2><?php esc_html_e( 'Public llms.txt', 'fernlight-companion' ); ?></h2>
				<p class="fern-ai-muted">
					<?php esc_html_e( 'Default is private. Enable only when you want a public AI guidance text at /llms.txt.', 'fernlight-companion' ); ?>
				</p>
				<?php if ( current_user_can( 'manage_options' ) ) : ?>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<?php wp_nonce_field( 'fernlight_ai_save_settings', 'fernlight_ai_nonce' ); ?>
						<input type="hidden" name="action" value="fernlight_ai_save_settings">
						<label>
							<input type="checkbox" name="fernlight_public_llms" value="1" <?php checked( $llms_enabled ); ?>>
							<?php esc_html_e( 'Publish /llms.txt', 'fernlight-companion' ); ?>
						</label>
						<?php submit_button( __( 'Save', 'fernlight-companion' ), 'secondary', 'submit', false ); ?>
					</form>
				<?php endif; ?>
				<textarea class="fern-ai-textarea" readonly><?php echo esc_textarea( $llms_preview ); ?></textarea>
			</div>
		</div>

		<div class="fern-ai-card">
			<h2><?php esc_html_e( 'Content Inventory', 'fernlight-companion' ); ?></h2>
			<p class="fern-ai-muted">
				<?php
				printf(
					/* translators: 1: total public content count, 2: flagged content count. */
					esc_html__( '%1$d public items scanned, %2$d flagged for review.', 'fernlight-companion' ),
					(int) $inventory['summary']['total_items'],
					(int) $inventory['summary']['flagged_items']
				);
				?>
			</p>
			<table class="fern-ai-table">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Item', 'fernlight-companion' ); ?></th>
						<th><?php esc_html_e( 'Signals', 'fernlight-companion' ); ?></th>
						<th><?php esc_html_e( 'Updated', 'fernlight-companion' ); ?></th>
					</tr>
				</thead>
				<tbody>
				<?php foreach ( array_slice( $inventory['items'], 0, 12 ) as $item ) : ?>
					<tr>
						<td>
							<a href="<?php echo esc_url( $item['url'] ); ?>"><?php echo esc_html( $item['title'] ); ?></a>
							<div class="fern-ai-muted"><?php echo esc_html( $item['type'] ); ?></div>
						</td>
						<td><?php echo esc_html( implode( ', ', $item['flags'] ) ); ?></td>
						<td><?php echo esc_html( $item['modified'] ); ?></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</div>

		<div class="fern-ai-grid">
			<div class="fern-ai-card">
				<h2><?php esc_html_e( 'Maintenance Report', 'fernlight-companion' ); ?></h2>
				<ul class="fern-ai-list">
					<?php foreach ( $maintenance['risks'] as $risk ) : ?>
						<li><?php echo esc_html( $risk ); ?></li>
					<?php endforeach; ?>
				</ul>
			</div>

		</div>
	</div>
	<?php
}

/**
 * Register Companion AI REST routes.
 */
function fernlight_companion_ai_register_rest_routes() {
	register_rest_route(
		'fernlight/v1',
		'/manifest',
		array(
			'methods'             => WP_REST_Server::READABLE,
			'callback'            => 'fernlight_companion_ai_rest_manifest',
			'permission_callback' => '__return_true',
		)
	);

	register_rest_route(
		'fernlight/v1',
		'/ai/context',
		array(
			'methods'             => WP_REST_Server::READABLE,
			'callback'            => 'fernlight_companion_ai_rest_context',
			'permission_callback' => 'fernlight_companion_ai_can_read_private_reports',
		)
	);

	register_rest_route(
		'fernlight/v1',
		'/ai/readiness',
		array(
			'methods'             => WP_REST_Server::READABLE,
			'callback'            => 'fernlight_companion_ai_rest_readiness',
			'permission_callback' => 'fernlight_companion_ai_can_read_private_reports',
		)
	);

	register_rest_route(
		'fernlight/v1',
		'/recommend-patterns',
		array(
			'methods'             => WP_REST_Server::READABLE,
			'callback'            => 'fernlight_companion_ai_rest_recommend_patterns',
			'permission_callback' => '__return_true',
			'args'                => fernlight_companion_ai_recommendation_args(),
		)
	);

	register_rest_route(
		'fernlight/v1',
		'/ai/content-inventory',
		array(
			'methods'             => WP_REST_Server::READABLE,
			'callback'            => 'fernlight_companion_ai_rest_content_inventory',
			'permission_callback' => 'fernlight_companion_ai_can_read_private_reports',
		)
	);

	register_rest_route(
		'fernlight/v1',
		'/ai/prompt-recipes',
		array(
			'methods'             => WP_REST_Server::READABLE,
			'callback'            => 'fernlight_companion_ai_rest_prompt_recipes',
			'permission_callback' => 'fernlight_companion_ai_can_read_private_reports',
		)
	);

	register_rest_route(
		'fernlight/v1',
		'/ai/maintenance',
		array(
			'methods'             => WP_REST_Server::READABLE,
			'callback'            => 'fernlight_companion_ai_rest_maintenance',
			'permission_callback' => 'fernlight_companion_ai_can_read_private_reports',
		)
	);

	register_rest_route(
		'fernlight/v1',
		'/ai/llms',
		array(
			'methods'             => WP_REST_Server::READABLE,
			'callback'            => 'fernlight_companion_ai_rest_llms',
			'permission_callback' => 'fernlight_companion_ai_can_read_private_reports',
		)
	);

	register_rest_route(
		'fernlight/v1',
		'/ai/content-recommendations',
		array(
			'methods'             => WP_REST_Server::READABLE,
			'callback'            => 'fernlight_companion_ai_rest_content_recommendations',
			'permission_callback' => 'fernlight_companion_ai_can_read_private_reports',
			'args'                => fernlight_companion_ai_content_recommendation_args(),
		)
	);

	register_rest_route(
		'fernlight/v1',
		'/ai/draft-slot-copy',
		array(
			'methods'             => WP_REST_Server::READABLE,
			'callback'            => 'fernlight_companion_ai_rest_draft_slot_copy',
			'permission_callback' => 'fernlight_companion_ai_can_read_private_reports',
			'args'                => fernlight_companion_ai_slot_copy_args(),
		)
	);

	register_rest_route(
		'fernlight/v1',
		'/ai/validate-page',
		array(
			'methods'             => WP_REST_Server::READABLE,
			'callback'            => 'fernlight_companion_ai_rest_validate_page',
			'permission_callback' => 'fernlight_companion_ai_can_read_private_reports',
			'args'                => fernlight_companion_ai_validate_page_args(),
		)
	);

	register_rest_route(
		'fernlight/v1',
		'/ai/internal-links',
		array(
			'methods'             => WP_REST_Server::READABLE,
			'callback'            => 'fernlight_companion_ai_rest_internal_links',
			'permission_callback' => 'fernlight_companion_ai_can_read_private_reports',
			'args'                => fernlight_companion_ai_post_id_args(),
		)
	);

	register_rest_route(
		'fernlight/v1',
		'/ai/wire-cta',
		array(
			'methods'             => WP_REST_Server::READABLE,
			'callback'            => 'fernlight_companion_ai_rest_wire_cta',
			'permission_callback' => 'fernlight_companion_ai_can_read_private_reports',
			'args'                => fernlight_companion_ai_wire_cta_args(),
		)
	);

	register_rest_route(
		'fernlight/v1',
		'/ai/content-performance',
		array(
			'methods'             => WP_REST_Server::READABLE,
			'callback'            => 'fernlight_companion_ai_rest_content_performance',
			'permission_callback' => 'fernlight_companion_ai_can_read_content_performance',
		)
	);

	register_rest_route(
		'fernlight/v1',
		'/ai/style-variations',
		array(
			'methods'             => WP_REST_Server::READABLE,
			'callback'            => 'fernlight_companion_ai_rest_style_variations',
			'permission_callback' => '__return_true',
		)
	);

	register_rest_route(
		'fernlight/v1',
		'/ai/recommend-style',
		array(
			'methods'             => WP_REST_Server::READABLE,
			'callback'            => 'fernlight_companion_ai_rest_recommend_style',
			'permission_callback' => '__return_true',
			'args'                => fernlight_companion_ai_recommend_style_args(),
		)
	);
}
add_action( 'rest_api_init', 'fernlight_companion_ai_register_rest_routes' );

/**
 * Return REST args for the recommendation route.
 *
 * @return array
 */
function fernlight_companion_ai_recommendation_args() {
	return array(
		'intent'    => array(
			'type'              => 'string',
			'sanitize_callback' => 'sanitize_text_field',
		),
		'page_type' => array(
			'type'              => 'string',
			'sanitize_callback' => 'sanitize_key',
		),
		'audience'  => array(
			'type'              => 'string',
			'sanitize_callback' => 'sanitize_text_field',
		),
		'goal'      => array(
			'type'              => 'string',
			'sanitize_callback' => 'sanitize_text_field',
		),
		'limit'     => array(
			'type'              => 'integer',
			'sanitize_callback' => 'absint',
		),
	);
}

/**
 * Return REST args for content recommendations.
 *
 * @return array
 */
function fernlight_companion_ai_content_recommendation_args() {
	return array(
		'post_id' => array(
			'type'              => 'integer',
			'sanitize_callback' => 'absint',
		),
		'scope'   => array(
			'type'              => 'string',
			'sanitize_callback' => 'sanitize_key',
			'enum'              => array( 'all', 'flagged' ),
			'default'           => 'flagged',
		),
	);
}

/**
 * Return REST args for draft slot-copy suggestions.
 *
 * @return array
 */
function fernlight_companion_ai_slot_copy_args() {
	return array(
		'page_type' => array(
			'type'              => 'string',
			'sanitize_callback' => 'sanitize_key',
		),
		'slot'      => array(
			'type'              => 'string',
			'sanitize_callback' => 'sanitize_key',
			'required'          => true,
		),
		'notes'     => array(
			'type'              => 'string',
			'sanitize_callback' => 'sanitize_textarea_field',
		),
		'tone'      => array(
			'type'              => 'string',
			'sanitize_callback' => 'sanitize_text_field',
		),
	);
}

/**
 * Return REST args for page validation.
 *
 * @return array
 */
function fernlight_companion_ai_validate_page_args() {
	return array(
		'post_id'      => array(
			'type'              => 'integer',
			'sanitize_callback' => 'absint',
		),
		'block_markup' => array(
			'type'              => 'string',
			'sanitize_callback' => 'fernlight_companion_ai_sanitize_block_markup',
		),
	);
}

/**
 * Preserve block comments for read-only validation.
 *
 * The value is inspected for pattern refs and simple compliance checks; it is
 * never rendered back to a browser.
 *
 * @param mixed $value Raw value.
 * @return string
 */
function fernlight_companion_ai_sanitize_block_markup( $value ) {
	if ( ! is_scalar( $value ) ) {
		return '';
	}

	return (string) wp_unslash( $value );
}

/**
 * Return REST args for routes that only need a post ID.
 *
 * @return array
 */
function fernlight_companion_ai_post_id_args() {
	return array(
		'post_id' => array(
			'type'              => 'integer',
			'sanitize_callback' => 'absint',
			'required'          => true,
		),
	);
}

/**
 * Return REST args for CTA wiring recommendations.
 *
 * @return array
 */
function fernlight_companion_ai_wire_cta_args() {
	return array(
		'post_id'  => array(
			'type'              => 'integer',
			'sanitize_callback' => 'absint',
		),
		'cta_slot' => array(
			'type'              => 'string',
			'sanitize_callback' => 'sanitize_key',
		),
	);
}

/**
 * Return REST args for style recommendations.
 *
 * @return array
 */
function fernlight_companion_ai_recommend_style_args() {
	return array(
		'goal'     => array(
			'type'              => 'string',
			'sanitize_callback' => 'sanitize_text_field',
		),
		'tone'     => array(
			'type'              => 'string',
			'sanitize_callback' => 'sanitize_text_field',
		),
		'audience' => array(
			'type'              => 'string',
			'sanitize_callback' => 'sanitize_text_field',
		),
	);
}

/** Permission callback for site-wide analytics. @return bool */
function fernlight_companion_ai_can_read_content_performance() {
	return current_user_can( 'manage_options' );
}

/** Permission callback for editorial read-only reports. @return bool */
function fernlight_companion_ai_can_read_private_reports() {
	return current_user_can( 'edit_posts' );
}

/**
 * REST callback for the canonical stack manifest.
 *
 * @return WP_REST_Response
 */
function fernlight_companion_ai_rest_manifest() {
	return new WP_REST_Response( fernlight_companion_ai_stack_manifest(), 200 );
}

/**
 * REST callback for the site context pack.
 *
 * @return WP_REST_Response
 */
function fernlight_companion_ai_rest_context() {
	return new WP_REST_Response( fernlight_companion_ai_with_route_meta( fernlight_companion_ai_site_context(), 'fernlight/get-site-context' ), 200 );
}

/**
 * REST callback for the readiness report.
 *
 * @return WP_REST_Response
 */
function fernlight_companion_ai_rest_readiness() {
	return new WP_REST_Response( fernlight_companion_ai_readiness_report(), 200 );
}

/**
 * REST callback for pattern recommendations.
 *
 * @param WP_REST_Request $request REST request.
 * @return WP_REST_Response
 */
function fernlight_companion_ai_rest_recommend_patterns( $request ) {
	return new WP_REST_Response(
		fernlight_companion_ai_with_route_meta(
			fernlight_companion_ai_recommend_patterns(
				array(
					'intent'    => $request->get_param( 'intent' ),
					'page_type' => $request->get_param( 'page_type' ),
					'audience'  => $request->get_param( 'audience' ),
					'goal'      => $request->get_param( 'goal' ),
					'limit'     => $request->get_param( 'limit' ),
				)
			),
			'fernlight/recommend-patterns'
		),
		200
	);
}

/**
 * REST callback for the content inventory.
 *
 * @return WP_REST_Response
 */
function fernlight_companion_ai_rest_content_inventory() {
	return new WP_REST_Response( fernlight_companion_ai_with_route_meta( fernlight_companion_ai_content_inventory(), 'fernlight/get-content-inventory' ), 200 );
}

/**
 * REST callback for prompt recipes.
 *
 * @return WP_REST_Response
 */
function fernlight_companion_ai_rest_prompt_recipes() {
	return new WP_REST_Response( fernlight_companion_ai_prompt_recipes(), 200 );
}

/**
 * REST callback for the maintenance report.
 *
 * @return WP_REST_Response
 */
function fernlight_companion_ai_rest_maintenance() {
	return new WP_REST_Response( fernlight_companion_ai_with_route_meta( fernlight_companion_ai_maintenance_report(), 'fernlight/get-site-maintenance-report' ), 200 );
}

/**
 * REST callback for private llms.txt preview text.
 *
 * @return WP_REST_Response
 */
function fernlight_companion_ai_rest_llms() {
	$public_enabled = (bool) get_option( fernlight_companion_ai_llms_option_name(), 0 );

	return new WP_REST_Response(
		array(
			'public_llms_enabled' => $public_enabled,
			'mode'                => $public_enabled ? 'public' : 'private-preview',
			'preview_only'        => ! $public_enabled,
			'enabled'             => $public_enabled,
			'text'                => fernlight_companion_ai_llms_text(),
		),
		200
	);
}

/**
 * REST callback for actionable content recommendations.
 *
 * @param WP_REST_Request $request REST request.
 * @return WP_REST_Response
 */
function fernlight_companion_ai_rest_content_recommendations( $request ) {
	return new WP_REST_Response(
		fernlight_companion_ai_with_route_meta(
			fernlight_companion_ai_content_recommendations(
				array(
					'post_id' => $request->get_param( 'post_id' ),
					'scope'   => $request->get_param( 'scope' ),
				)
			),
			'fernlight/get-content-recommendations'
		),
		200
	);
}

/**
 * REST callback for placeholder slot-copy suggestions.
 *
 * @param WP_REST_Request $request REST request.
 * @return WP_REST_Response
 */
function fernlight_companion_ai_rest_draft_slot_copy( $request ) {
	return new WP_REST_Response(
		fernlight_companion_ai_with_route_meta(
			fernlight_companion_ai_draft_slot_copy(
				array(
					'page_type' => $request->get_param( 'page_type' ),
					'slot'      => $request->get_param( 'slot' ),
					'notes'     => $request->get_param( 'notes' ),
					'tone'      => $request->get_param( 'tone' ),
				)
			),
			'fernlight/draft-slot-copy'
		),
		200
	);
}

/**
 * REST callback for page preflight validation.
 *
 * @param WP_REST_Request $request REST request.
 * @return WP_REST_Response|WP_Error
 */
function fernlight_companion_ai_rest_validate_page( $request ) {
	return rest_ensure_response(
		fernlight_companion_ai_with_route_meta(
			fernlight_companion_ai_validate_page(
				array(
					'post_id'      => $request->get_param( 'post_id' ),
					'block_markup' => $request->get_param( 'block_markup' ),
				)
			),
			'fernlight/validate-page'
		)
	);
}

/**
 * REST callback for internal-link suggestions.
 *
 * @param WP_REST_Request $request REST request.
 * @return WP_REST_Response|WP_Error
 */
function fernlight_companion_ai_rest_internal_links( $request ) {
	return rest_ensure_response(
		fernlight_companion_ai_with_route_meta(
			fernlight_companion_ai_suggest_internal_links(
				array(
					'post_id' => $request->get_param( 'post_id' ),
				)
			),
			'fernlight/suggest-internal-links'
		)
	);
}

/**
 * REST callback for CTA wiring recommendations.
 *
 * @param WP_REST_Request $request REST request.
 * @return WP_REST_Response
 */
function fernlight_companion_ai_rest_wire_cta( $request ) {
	return new WP_REST_Response(
		fernlight_companion_ai_with_route_meta(
			fernlight_companion_ai_wire_cta(
				array(
					'post_id'  => $request->get_param( 'post_id' ),
					'cta_slot' => $request->get_param( 'cta_slot' ),
				)
			),
			'fernlight/wire-cta'
		),
		200
	);
}

/**
 * REST callback for traffic-aware content performance.
 *
 * @return WP_REST_Response
 */
function fernlight_companion_ai_rest_content_performance() {
	$report = fernlight_companion_ai_content_performance();
	if ( is_wp_error( $report ) ) {
		return $report;
	}
	return new WP_REST_Response( fernlight_companion_ai_with_route_meta( $report, 'fernlight/get-content-performance' ), 200 );
}

/**
 * REST callback for style variation discovery.
 *
 * @return WP_REST_Response
 */
function fernlight_companion_ai_rest_style_variations() {
	return new WP_REST_Response( fernlight_companion_ai_with_route_meta( fernlight_companion_ai_list_style_variations(), 'fernlight/list-style-variations' ), 200 );
}

/**
 * REST callback for style recommendations.
 *
 * @param WP_REST_Request $request REST request.
 * @return WP_REST_Response
 */
function fernlight_companion_ai_rest_recommend_style( $request ) {
	return new WP_REST_Response(
		fernlight_companion_ai_with_route_meta(
			fernlight_companion_ai_recommend_style(
				array(
					'goal'     => $request->get_param( 'goal' ),
					'tone'     => $request->get_param( 'tone' ),
					'audience' => $request->get_param( 'audience' ),
				)
			),
			'fernlight/recommend-style'
		),
		200
	);
}

/**
 * Register Companion AI abilities when WordPress exposes the Abilities API.
 */
function fernlight_companion_ai_register_abilities() {
	if ( ! function_exists( 'wp_register_ability' ) ) {
		return;
	}

	$schema = fernlight_companion_ai_open_output_schema();

	wp_register_ability(
		'fernlight/get-site-context',
		array(
			'label'               => __( 'Get Fernlight Site Context', 'fernlight-companion' ),
			'description'         => __( 'Returns a local read-only context pack with site structure, theme metadata, patterns, tokens, and safe AI instructions.', 'fernlight-companion' ),
			'category'            => 'fernlight-content',
			'input_schema'        => fernlight_companion_ai_empty_input_schema(),
			'output_schema'       => $schema,
			'execute_callback'    => 'fernlight_companion_ai_site_context',
			'permission_callback' => 'fernlight_companion_ai_can_read_private_reports',
			'meta'                => fernlight_companion_ai_ability_meta( 'fernlight/get-site-context' ),
		)
	);

	wp_register_ability(
		'fernlight/recommend-patterns',
		array(
			'label'               => __( 'Recommend Fernlight Patterns', 'fernlight-companion' ),
			'description'         => __( 'Returns Fernlight pattern recommendations for a page type, audience, intent, or goal. It does not modify content.', 'fernlight-companion' ),
			'category'            => 'fernlight-content',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'intent'    => array( 'type' => 'string' ),
					'page_type' => array( 'type' => 'string' ),
					'audience'  => array( 'type' => 'string' ),
					'goal'      => array( 'type' => 'string' ),
					'limit'     => array( 'type' => 'integer' ),
				),
				'additionalProperties' => false,
			),
			'output_schema'       => $schema,
			'execute_callback'    => 'fernlight_companion_ai_recommend_patterns',
			'permission_callback' => '__return_true',
			'meta'                => fernlight_companion_ai_ability_meta( 'fernlight/recommend-patterns' ),
		)
	);

	wp_register_ability(
		'fernlight/get-content-inventory',
		array(
			'label'               => __( 'Get Fernlight Content Inventory', 'fernlight-companion' ),
			'description'         => __( 'Returns a read-only report of public pages and posts that may need excerpts, headings, images, CTAs, links, or freshness review.', 'fernlight-companion' ),
			'category'            => 'fernlight-content',
			'input_schema'        => fernlight_companion_ai_empty_input_schema(),
			'output_schema'       => $schema,
			'execute_callback'    => 'fernlight_companion_ai_content_inventory',
			'permission_callback' => 'fernlight_companion_ai_can_read_private_reports',
			'meta'                => fernlight_companion_ai_ability_meta( 'fernlight/get-content-inventory' ),
		)
	);

	wp_register_ability(
		'fernlight/get-site-maintenance-report',
		array(
			'label'               => __( 'Get Fernlight Site Maintenance Report', 'fernlight-companion' ),
			'description'         => __( 'Returns a read-only maintenance report combining performance, setup, content inventory, pattern usage, and AI readiness signals.', 'fernlight-companion' ),
			'category'            => 'fernlight-content',
			'input_schema'        => fernlight_companion_ai_empty_input_schema(),
			'output_schema'       => $schema,
			'execute_callback'    => 'fernlight_companion_ai_maintenance_report',
			'permission_callback' => 'fernlight_companion_ai_can_read_private_reports',
			'meta'                => fernlight_companion_ai_ability_meta( 'fernlight/get-site-maintenance-report' ),
		)
	);

	wp_register_ability(
		'fernlight/get-content-recommendations',
		array(
			'label'               => __( 'Get Fernlight Content Recommendations', 'fernlight-companion' ),
			'description'         => __( 'Turns content-inventory flags into a prioritized, read-only worklist with recommended actions and suggested Fernlight patterns.', 'fernlight-companion' ),
			'category'            => 'fernlight-content',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'post_id' => array( 'type' => 'integer' ),
					'scope'   => array(
						'type' => 'string',
						'enum' => array( 'all', 'flagged' ),
					),
				),
				'additionalProperties' => false,
			),
			'output_schema'       => $schema,
			'execute_callback'    => 'fernlight_companion_ai_content_recommendations',
			'permission_callback' => 'fernlight_companion_ai_can_read_private_reports',
			'meta'                => fernlight_companion_ai_ability_meta( 'fernlight/get-content-recommendations' ),
		)
	);

	wp_register_ability(
		'fernlight/draft-slot-copy',
		array(
			'label'               => __( 'Draft Fernlight Slot Copy', 'fernlight-companion' ),
			'description'         => __( 'Returns clearly marked placeholder copy scaffolds for a Fernlight pattern slot. It does not insert or save content.', 'fernlight-companion' ),
			'category'            => 'fernlight-content',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'page_type' => array( 'type' => 'string' ),
					'slot'      => array( 'type' => 'string' ),
					'notes'     => array( 'type' => 'string' ),
					'tone'      => array( 'type' => 'string' ),
				),
				'required'             => array( 'slot' ),
				'additionalProperties' => false,
			),
			'output_schema'       => $schema,
			'execute_callback'    => 'fernlight_companion_ai_draft_slot_copy',
			'permission_callback' => 'fernlight_companion_ai_can_read_private_reports',
			'meta'                => fernlight_companion_ai_ability_meta( 'fernlight/draft-slot-copy' ),
		)
	);

	wp_register_ability(
		'fernlight/validate-page',
		array(
			'label'               => __( 'Validate Fernlight Page Markup', 'fernlight-companion' ),
			'description'         => __( 'Preflights a draft page or block markup for pattern resolution, token usage, missing CTAs, and simple accessibility flags. It does not edit content.', 'fernlight-companion' ),
			'category'            => 'fernlight-content',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'post_id'      => array( 'type' => 'integer' ),
					'block_markup' => array( 'type' => 'string' ),
				),
				'additionalProperties' => false,
			),
			'output_schema'       => $schema,
			'execute_callback'    => 'fernlight_companion_ai_validate_page',
			'permission_callback' => 'fernlight_companion_ai_can_read_private_reports',
			'meta'                => fernlight_companion_ai_ability_meta( 'fernlight/validate-page' ),
		)
	);

	wp_register_ability(
		'fernlight/suggest-internal-links',
		array(
			'label'               => __( 'Suggest Fernlight Internal Links', 'fernlight-companion' ),
			'description'         => __( 'Suggests source posts/pages that could link to a target item, with anchor text and editorial reasoning. It does not edit content.', 'fernlight-companion' ),
			'category'            => 'fernlight-content',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'post_id' => array( 'type' => 'integer' ),
				),
				'required'             => array( 'post_id' ),
				'additionalProperties' => false,
			),
			'output_schema'       => $schema,
			'execute_callback'    => 'fernlight_companion_ai_suggest_internal_links',
			'permission_callback' => 'fernlight_companion_ai_can_read_private_reports',
			'meta'                => fernlight_companion_ai_ability_meta( 'fernlight/suggest-internal-links' ),
		)
	);

	wp_register_ability(
		'fernlight/wire-cta',
		array(
			'label'               => __( 'Recommend Fernlight CTA Wiring', 'fernlight-companion' ),
			'description'         => __( 'Returns available local newsletter/form references and suggested markup for a CTA slot. It does not save content or configure providers.', 'fernlight-companion' ),
			'category'            => 'fernlight-content',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'post_id'  => array( 'type' => 'integer' ),
					'cta_slot' => array( 'type' => 'string' ),
				),
				'additionalProperties' => false,
			),
			'output_schema'       => $schema,
			'execute_callback'    => 'fernlight_companion_ai_wire_cta',
			'permission_callback' => 'fernlight_companion_ai_can_read_private_reports',
			'meta'                => fernlight_companion_ai_ability_meta( 'fernlight/wire-cta' ),
		)
	);

	wp_register_ability(
		'fernlight/get-content-performance',
		array(
			'label'               => __( 'Get Fernlight Content Performance', 'fernlight-companion' ),
			'description'         => __( 'Joins content inventory to local analytics signals when available, and degrades gracefully when no analytics source is connected.', 'fernlight-companion' ),
			'category'            => 'fernlight-content',
			'input_schema'        => fernlight_companion_ai_empty_input_schema(),
			'output_schema'       => $schema,
			'execute_callback'    => 'fernlight_companion_ai_content_performance',
			'permission_callback' => 'fernlight_companion_ai_can_read_content_performance',
			'meta'                => fernlight_companion_ai_ability_meta( 'fernlight/get-content-performance' ),
		)
	);

	wp_register_ability(
		'fernlight/list-style-variations',
		array(
			'label'               => __( 'List Fernlight Style Variations', 'fernlight-companion' ),
			'description'         => __( 'Lists detected Fernlight style variations, active style, and local token context.', 'fernlight-companion' ),
			'category'            => 'fernlight-content',
			'input_schema'        => fernlight_companion_ai_empty_input_schema(),
			'output_schema'       => $schema,
			'execute_callback'    => 'fernlight_companion_ai_list_style_variations',
			'permission_callback' => '__return_true',
			'meta'                => fernlight_companion_ai_ability_meta( 'fernlight/list-style-variations' ),
		)
	);

	wp_register_ability(
		'fernlight/recommend-style',
		array(
			'label'               => __( 'Recommend Fernlight Style', 'fernlight-companion' ),
			'description'         => __( 'Returns read-only style-variation recommendations for an audience, goal, or tone. It does not apply the style.', 'fernlight-companion' ),
			'category'            => 'fernlight-content',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'goal'     => array( 'type' => 'string' ),
					'tone'     => array( 'type' => 'string' ),
					'audience' => array( 'type' => 'string' ),
				),
				'additionalProperties' => false,
			),
			'output_schema'       => $schema,
			'execute_callback'    => 'fernlight_companion_ai_recommend_style',
			'permission_callback' => '__return_true',
			'meta'                => fernlight_companion_ai_ability_meta( 'fernlight/recommend-style' ),
		)
	);
}
add_action( 'wp_abilities_api_init', 'fernlight_companion_ai_register_abilities', 20 );

/**
 * Return a permissive object schema for AI reports.
 *
 * @return array
 */
function fernlight_companion_ai_open_output_schema() {
	return array(
		'type'                 => 'object',
		'additionalProperties' => true,
	);
}

/**
 * Return an explicit empty object schema for no-input abilities.
 *
 * @return array
 */
function fernlight_companion_ai_empty_input_schema() {
	return array(
		'type'                 => 'object',
		'properties'           => array(),
		'additionalProperties' => false,
	);
}

/**
 * Serve /llms.txt when explicitly enabled.
 */
function fernlight_companion_ai_maybe_render_llms_txt() {
	$request_uri = isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
	$path        = $request_uri ? wp_parse_url( $request_uri, PHP_URL_PATH ) : '';

	if ( '/llms.txt' !== $path || ! (bool) get_option( fernlight_companion_ai_llms_option_name(), 0 ) ) {
		return;
	}

	nocache_headers();
	header( 'Content-Type: text/plain; charset=' . get_option( 'blog_charset' ) );
	echo fernlight_companion_ai_llms_text(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Plain text endpoint assembled from escaped/sanitized site data.
	exit;
}
add_action( 'template_redirect', 'fernlight_companion_ai_maybe_render_llms_txt', 0 );

/**
 * Build the AI Site Context Pack.
 *
 * @return array
 */
function fernlight_companion_ai_site_context() {
	$patterns = function_exists( 'fernlight_capabilities_patterns' ) ? fernlight_capabilities_patterns() : array();

	return array(
		'schema_version'  => '1.0',
		'generated_at'    => current_time( 'mysql' ),
		'site'            => array(
			'name'        => get_bloginfo( 'name' ),
			'description' => get_bloginfo( 'description' ),
			'url'         => home_url( '/' ),
			'language'    => get_bloginfo( 'language' ),
			'timezone'    => wp_timezone_string(),
		),
		'versions'        => array(
			'wordpress' => get_bloginfo( 'version' ),
			'php'       => PHP_VERSION,
			'theme'     => defined( 'FERNLIGHT_VERSION' ) ? FERNLIGHT_VERSION : null,
			'companion' => FERNLIGHT_COMPANION_VERSION,
			'pro'       => defined( 'FERNLIGHT_PRO_VERSION' ) ? FERNLIGHT_PRO_VERSION : null,
		),
		'edition'         => fernlight_companion_ai_stack_editions(),
		'manifest'        => fernlight_companion_ai_rest_path( '/fernlight/v1/manifest' ),
		'active_features' => fernlight_companion_ai_active_features(),
		'privacy'         => fernlight_companion_ai_privacy_manifest(),
		'design'          => array(
			'active_style'       => get_option( 'fernlight_active_variation', '' ),
			'tokens'             => function_exists( 'fernlight_headless_tokens' ) ? fernlight_headless_tokens() : array(),
			'type'               => function_exists( 'fernlight_headless_type' ) ? fernlight_headless_type() : array(),
			'design_system'      => function_exists( 'fernlight_headless_design_system' ) ? fernlight_headless_design_system() : array(),
			'token_descriptions' => function_exists( 'fernlight_companion_theme_design_token_descriptions' ) ? fernlight_companion_theme_design_token_descriptions() : array(),
			'editorial_system'   => function_exists( 'fernlight_companion_theme_editorial_system_manifest' ) ? fernlight_companion_theme_editorial_system_manifest() : array(),
			'templates'          => function_exists( 'fernlight_companion_theme_template_intent_metadata' ) ? fernlight_companion_theme_template_intent_metadata() : array(),
		),
		'patterns'        => array(
			'count' => count( $patterns ),
			'items' => $patterns,
		),
		'starter_sites'   => fernlight_companion_ai_starter_manifests(),
		'navigation'      => fernlight_companion_ai_navigation_summary(),
		'public_content'  => array(
			'pages'      => fernlight_companion_ai_public_items( 'page', 20 ),
			'recent'     => fernlight_companion_ai_public_items( 'post', 20 ),
			'post_types' => fernlight_companion_ai_public_post_types(),
			'categories' => fernlight_companion_ai_categories(),
		),
		'abilities'       => fernlight_companion_ai_ability_manifest(),
		'instructions'    => fernlight_companion_ai_instruction_manifest(),
	);
}

/**
 * Return the Companion privacy manifest.
 *
 * @return array
 */
function fernlight_companion_ai_privacy_manifest() {
	$editions   = fernlight_companion_ai_stack_editions();
	$pro_active = ! empty( $editions['pro']['active'] );
	$note       = $pro_active
		? __( 'Companion AI reports are local WordPress reads. Write workflows are available in WordPress admin; see write_workflows in the manifest. They are gated and human-reviewed, and are intentionally not exposed as unauthenticated agent-callable endpoints.', 'fernlight-companion' )
		: __( 'Companion AI reports are local WordPress reads. Pro owns gated, reviewable write workflows when installed and licensed.', 'fernlight-companion' );

	return array(
		'scope'               => 'local_ai_reports',
		'external_ai_calls'   => false,
		'external_requests'   => false,
		'tracking_cookies'    => false,
		'content_writes'      => false,
		'public_llms_enabled' => (bool) get_option( fernlight_companion_ai_llms_option_name(), 0 ),
		'note'                => $note,
	);
}

/**
 * Return starter manifests from Companion-owned Fernlight metadata or fallback.
 *
 * @return array
 */
function fernlight_companion_ai_starter_manifests() {
	if ( function_exists( 'fernlight_companion_theme_starter_site_manifests' ) ) {
		return fernlight_companion_theme_starter_site_manifests();
	}

	return function_exists( 'fernlight_starter_sites' ) ? fernlight_starter_sites() : array();
}

/**
 * Return Companion-owned Fernlight pattern metadata for one pattern.
 *
 * @param string $slug Pattern slug.
 * @return array
 */
function fernlight_companion_ai_theme_pattern_metadata( $slug ) {
	if ( function_exists( 'fernlight_companion_theme_pattern_ai_metadata_for' ) ) {
		return fernlight_companion_theme_pattern_ai_metadata_for( $slug );
	}

	if ( function_exists( 'fernlight_companion_theme_pattern_ai_metadata' ) ) {
		$metadata = fernlight_companion_theme_pattern_ai_metadata();
		return isset( $metadata[ $slug ] ) ? $metadata[ $slug ] : array();
	}

	return array();
}

/**
 * Return public post/page summaries.
 *
 * @param string $post_type Post type.
 * @param int    $limit Number of items.
 * @return array
 */
function fernlight_companion_ai_public_items( $post_type, $limit ) {
	$items = get_posts(
		array(
			'post_type'              => $post_type,
			'post_status'            => 'publish',
			'has_password'           => false,
			'numberposts'            => absint( $limit ),
			'orderby'                => 'modified',
			'order'                  => 'DESC',
			'no_found_rows'          => true,
			'update_post_meta_cache' => false,
			'update_post_term_cache' => false,
		)
	);
	$out   = array();

	foreach ( $items as $item ) {
		$out[] = array(
			'id'       => (int) $item->ID,
			'type'     => $item->post_type,
			'title'    => get_the_title( $item ),
			'slug'     => $item->post_name,
			'url'      => get_permalink( $item ),
			'modified' => get_post_modified_time( 'c', true, $item ),
		);
	}

	return $out;
}

/**
 * Return public post type metadata.
 *
 * @return array
 */
function fernlight_companion_ai_public_post_types() {
	$post_types = get_post_types( array( 'public' => true ), 'objects' );
	$out        = array();

	foreach ( $post_types as $name => $post_type ) {
		if ( 'attachment' === $name ) {
			continue;
		}

		$out[] = array(
			'name'      => $name,
			'label'     => $post_type->label,
			'rest_base' => ! empty( $post_type->rest_base ) ? $post_type->rest_base : $name,
		);
	}

	return $out;
}

/**
 * Return category summaries.
 *
 * @return array
 */
function fernlight_companion_ai_categories() {
	$categories = get_categories(
		array(
			'hide_empty' => false,
			'number'     => 50,
		)
	);
	$out        = array();

	foreach ( $categories as $category ) {
		$out[] = array(
			'name'  => $category->name,
			'slug'  => $category->slug,
			'count' => (int) $category->count,
			'url'   => get_category_link( $category ),
		);
	}

	return $out;
}

/**
 * Build navigation summary from classic and block navigation.
 *
 * @return array
 */
function fernlight_companion_ai_navigation_summary() {
	$links = array();

	foreach ( wp_get_nav_menus() as $menu ) {
		$items = wp_get_nav_menu_items( $menu->term_id );
		if ( ! $items ) {
			continue;
		}

		foreach ( $items as $item ) {
			$links[] = array(
				'label'  => $item->title,
				'url'    => $item->url,
				'source' => 'classic-menu',
			);
		}
	}

	$navigation_posts = get_posts(
		array(
			'post_type'              => 'wp_navigation',
			'post_status'            => 'publish',
			'has_password'           => false,
			'numberposts'            => 10,
			'no_found_rows'          => true,
			'update_post_meta_cache' => false,
			'update_post_term_cache' => false,
		)
	);

	foreach ( $navigation_posts as $navigation ) {
		if ( preg_match_all( '/<a\s[^>]*href=["\']([^"\']+)["\'][^>]*>(.*?)<\/a>/i', $navigation->post_content, $matches, PREG_SET_ORDER ) ) {
			foreach ( $matches as $match ) {
				$links[] = array(
					'label'  => trim( wp_strip_all_tags( $match[2] ) ),
					'url'    => esc_url_raw( $match[1] ),
					'source' => 'block-navigation',
				);
			}
		}
	}

	return array(
		'count' => count( $links ),
		'links' => array_values( $links ),
	);
}

/**
 * Return a manifest of safe abilities/endpoints.
 *
 * @return array
 */
function fernlight_companion_ai_ability_manifest() {
	$manifest = function_exists( 'fernlight_capabilities_abilities' ) ? fernlight_capabilities_abilities() : array();

	$manifest['ai_site_intelligence'] = array(
		array(
			'ability'     => 'fernlight/get-site-context',
			'description' => __( 'Authenticated read-only site context pack.', 'fernlight-companion' ),
			'endpoint'    => '/wp-json/fernlight/v1/ai/context',
		),
		array(
			'ability'     => 'fernlight/recommend-patterns',
			'description' => __( 'Public read-only pattern recommendations from local metadata.', 'fernlight-companion' ),
			'endpoint'    => '/wp-json/fernlight/v1/recommend-patterns',
		),
		array(
			'ability'     => 'fernlight/get-content-inventory',
			'description' => __( 'Authenticated read-only content inventory.', 'fernlight-companion' ),
			'endpoint'    => '/wp-json/fernlight/v1/ai/content-inventory',
		),
		array(
			'ability'     => 'fernlight/get-site-maintenance-report',
			'description' => __( 'Authenticated read-only maintenance report.', 'fernlight-companion' ),
			'endpoint'    => '/wp-json/fernlight/v1/ai/maintenance',
		),
		array(
			'ability'     => 'fernlight/get-content-recommendations',
			'description' => __( 'Authenticated read-only worklist that turns inventory flags into recommended actions.', 'fernlight-companion' ),
			'endpoint'    => '/wp-json/fernlight/v1/ai/content-recommendations',
		),
		array(
			'ability'     => 'fernlight/draft-slot-copy',
			'description' => __( 'Authenticated read-only placeholder/scaffold copy for a pattern slot; never inserted automatically.', 'fernlight-companion' ),
			'endpoint'    => '/wp-json/fernlight/v1/ai/draft-slot-copy',
		),
		array(
			'ability'     => 'fernlight/validate-page',
			'description' => __( 'Authenticated read-only page preflight for pattern refs, tokens, CTA presence, and simple accessibility signals.', 'fernlight-companion' ),
			'endpoint'    => '/wp-json/fernlight/v1/ai/validate-page',
		),
		array(
			'ability'     => 'fernlight/suggest-internal-links',
			'description' => __( 'Authenticated read-only internal-link suggestions for a target post or page.', 'fernlight-companion' ),
			'endpoint'    => '/wp-json/fernlight/v1/ai/internal-links',
		),
		array(
			'ability'     => 'fernlight/wire-cta',
			'description' => __( 'Authenticated read-only CTA/form wiring recommendations.', 'fernlight-companion' ),
			'endpoint'    => '/wp-json/fernlight/v1/ai/wire-cta',
		),
		array(
			'ability'     => 'fernlight/get-content-performance',
			'description' => __( 'Read-only site-wide content analytics; requires manage_options.', 'fernlight-companion' ),
			'endpoint'    => '/wp-json/fernlight/v1/ai/content-performance',
		),
		array(
			'ability'     => 'fernlight/list-style-variations',
			'description' => __( 'Public read-only style variation discovery.', 'fernlight-companion' ),
			'endpoint'    => '/wp-json/fernlight/v1/ai/style-variations',
		),
		array(
			'ability'     => 'fernlight/recommend-style',
			'description' => __( 'Public read-only style recommendation for a goal, audience, or tone.', 'fernlight-companion' ),
			'endpoint'    => '/wp-json/fernlight/v1/ai/recommend-style',
		),
	);

	return fernlight_companion_ai_enrich_ability_groups( $manifest );
}

/**
 * Return the safe instruction manifest.
 *
 * @return array
 */
function fernlight_companion_ai_instruction_manifest() {
	$guidance = function_exists( 'fernlight_prompt_guidance' ) ? fernlight_prompt_guidance() : array();
	$editions = fernlight_companion_ai_stack_editions();
	$pro_note = ! empty( $editions['pro']['active'] )
		? __( 'Prefer draft pages or draft revisions for generated output; use the Pro write workflows listed in the manifest.', 'fernlight-companion' )
		: __( 'Prefer draft pages or draft revisions for generated output; install Pro for gated write workflows.', 'fernlight-companion' );

	return array(
		'editing'         => fernlight_companion_ai_editing_instructions(),
		'bootstrap'       => fernlight_companion_ai_bootstrap_sequence(),
		'prompt_guidance' => $guidance,
		'boundaries'      => array(
			__( 'Use Companion reports to understand the site; do not treat them as permission to publish.', 'fernlight-companion' ),
			__( 'Ask before changing personal writing, biography, testimonials, claims, prices, or credentials.', 'fernlight-companion' ),
			$pro_note,
		),
		'safe_reads'      => array(
			__( 'Theme version, Companion version, design tokens, pattern metadata, public pages, public posts, categories, navigation, setup status, and local diagnostics.', 'fernlight-companion' ),
		),
	);
}

/**
 * Build readiness checks.
 *
 * @return array
 */
function fernlight_companion_ai_readiness_report() {
	$patterns        = function_exists( 'fernlight_capabilities_patterns' ) ? fernlight_capabilities_patterns() : array();
	$with_ai         = 0;
	$tokens          = function_exists( 'fernlight_headless_tokens' ) ? fernlight_headless_tokens() : array();
	$starter         = fernlight_companion_ai_starter_manifests();
	$inventory       = fernlight_companion_ai_content_inventory();
	$migration       = isset( $inventory['migration_readiness'] ) && is_array( $inventory['migration_readiness'] ) ? $inventory['migration_readiness'] : array();
	$abilities_ready = function_exists( 'wp_register_ability' );
	$checks          = array();

	foreach ( $patterns as $pattern ) {
		if ( ! empty( $pattern['ai'] ) ) {
			++$with_ai;
		}
	}

	$checks[] = fernlight_companion_ai_check(
		'green',
		__( 'REST endpoints', 'fernlight-companion' ),
		__( 'Companion registers local read-only AI endpoints.', 'fernlight-companion' )
	);
	$checks[] = fernlight_companion_ai_check(
		$abilities_ready ? 'green' : 'yellow',
		__( 'Abilities API', 'fernlight-companion' ),
		$abilities_ready ? __( 'WordPress Abilities API is available.', 'fernlight-companion' ) : __( 'REST fallback is active because the Abilities API is unavailable.', 'fernlight-companion' )
	);
	$checks[] = fernlight_companion_ai_check(
		( $with_ai > 0 && count( $patterns ) > 0 ) ? 'green' : 'yellow',
		__( 'Pattern metadata', 'fernlight-companion' ),
		sprintf(
			/* translators: 1: patterns with AI metadata, 2: total pattern count. */
			__( '%1$d of %2$d patterns include AI metadata.', 'fernlight-companion' ),
			$with_ai,
			count( $patterns )
		)
	);
	$checks[] = fernlight_companion_ai_check(
		! empty( $tokens['palette'] ) ? 'green' : 'yellow',
		__( 'Design tokens', 'fernlight-companion' ),
		! empty( $tokens['palette'] ) ? __( 'Live token endpoint is populated.', 'fernlight-companion' ) : __( 'No live palette tokens were detected.', 'fernlight-companion' )
	);
	$checks[] = fernlight_companion_ai_check(
		! empty( $starter ) ? 'green' : 'yellow',
		__( 'Starter manifest', 'fernlight-companion' ),
		! empty( $starter ) ? __( 'Starter-site manifest is available.', 'fernlight-companion' ) : __( 'Starter-site manifest is missing.', 'fernlight-companion' )
	);
	$checks[] = fernlight_companion_ai_check(
		empty( $inventory['summary']['missing_core_pages'] ) ? 'green' : 'yellow',
		__( 'Core pages', 'fernlight-companion' ),
		empty( $inventory['summary']['missing_core_pages'] ) ? __( 'Core reader-orientation pages are present.', 'fernlight-companion' ) : sprintf(
			/* translators: %s: missing page labels. */
			__( 'Missing: %s.', 'fernlight-companion' ),
			implode( ', ', $inventory['summary']['missing_core_pages'] )
		)
	);
	$checks[]     = fernlight_companion_ai_check(
		get_option( 'blog_public' ) ? 'green' : 'yellow',
		__( 'Search visibility', 'fernlight-companion' ),
		get_option( 'blog_public' ) ? __( 'Search engines are not discouraged.', 'fernlight-companion' ) : __( 'Search engines are discouraged in Settings → Reading.', 'fernlight-companion' )
	);
	$legacy_items = isset( $migration['legacy_items'] ) ? (int) $migration['legacy_items'] : 0;
	$coverage     = isset( $migration['native_block_coverage'] ) ? (float) $migration['native_block_coverage'] : 100;
	$checks[]     = fernlight_companion_ai_check(
		( 0 === $legacy_items && $coverage >= 90 ) ? 'green' : 'yellow',
		__( 'Migration readiness', 'fernlight-companion' ),
		sprintf(
			/* translators: 1: native block coverage percent, 2: legacy item count. */
			__( '%1$s%% native-block coverage; %2$d items still show legacy/freeform HTML signals.', 'fernlight-companion' ),
			number_format_i18n( $coverage, 1 ),
			$legacy_items
		)
	);

	$green = 0;
	foreach ( $checks as $check ) {
		if ( 'green' === $check['status'] ) {
			++$green;
		}
	}

	return array(
		'summary'             => array(
			'total'  => count( $checks ),
			'green'  => $green,
			'review' => count( $checks ) - $green,
		),
		'checks'              => $checks,
		'migration_readiness' => $migration,
		'privacy'             => fernlight_companion_ai_privacy_manifest(),
	);
}

/**
 * Build one readiness check.
 *
 * @param string $status Status key.
 * @param string $label Label.
 * @param string $message Message.
 * @return array
 */
function fernlight_companion_ai_check( $status, $label, $message ) {
	return array(
		'status'  => $status,
		'label'   => $label,
		'message' => $message,
	);
}

/**
 * Recommend patterns by intent, page type, audience, and goal.
 *
 * @param array $input Ability or REST input.
 * @return array
 */
function fernlight_companion_ai_recommend_patterns( $input = array() ) {
	$input     = is_array( $input ) ? $input : array();
	$page_type = isset( $input['page_type'] ) ? sanitize_key( $input['page_type'] ) : '';
	$query     = trim(
		implode(
			' ',
			array_filter(
				array(
					isset( $input['intent'] ) ? sanitize_text_field( $input['intent'] ) : '',
					$page_type,
					isset( $input['audience'] ) ? sanitize_text_field( $input['audience'] ) : '',
					isset( $input['goal'] ) ? sanitize_text_field( $input['goal'] ) : '',
				)
			)
		)
	);
	$limit     = isset( $input['limit'] ) ? absint( $input['limit'] ) : 8;
	$limit     = max( 1, min( 20, $limit ) );
	$patterns  = function_exists( 'fernlight_capabilities_patterns' ) ? fernlight_capabilities_patterns() : array();
	$recipes   = function_exists( 'fernlight_page_recipes' ) ? fernlight_page_recipes() : array();
	$ranked    = array();

	foreach ( $patterns as $pattern ) {
		$score    = fernlight_companion_ai_pattern_score( $pattern, $query, $page_type );
		$slug     = isset( $pattern['slug'] ) ? $pattern['slug'] : '';
		$recipe   = ( $page_type && isset( $recipes[ $page_type ]['pattern_slugs'] ) ) ? $recipes[ $page_type ]['pattern_slugs'] : array();
		$score   += in_array( $slug, $recipe, true ) ? 8 : 0;
		$ranked[] = array(
			'score'   => $score,
			'pattern' => fernlight_companion_ai_pattern_recommendation_item( $pattern, $score ),
		);
	}

	usort(
		$ranked,
		static function ( $a, $b ) {
			return $b['score'] <=> $a['score'];
		}
	);

	$ranked = array_filter(
		$ranked,
		static function ( $item ) {
			return $item['score'] > 0;
		}
	);

	return array(
		'query'           => $query,
		'page_type'       => $page_type,
		'count'           => count( $ranked ),
		'recommendations' => array_values( array_slice( wp_list_pluck( $ranked, 'pattern' ), 0, $limit ) ),
		'guidance'        => __( 'These are structure recommendations only. Replace placeholder copy with human language before publishing.', 'fernlight-companion' ),
	);
}

/**
 * Score one pattern against a query.
 *
 * @param array  $pattern Pattern data.
 * @param string $query Query text.
 * @param string $page_type Page type.
 * @return int
 */
function fernlight_companion_ai_pattern_score( $pattern, $query, $page_type ) {
	$ai       = isset( $pattern['ai'] ) && is_array( $pattern['ai'] ) ? $pattern['ai'] : array();
	$haystack = strtolower( wp_json_encode( $pattern ) );
	$terms    = preg_split( '/\s+/', strtolower( $query ) );
	$score    = 0;

	foreach ( (array) $terms as $term ) {
		$term = trim( $term );
		if ( strlen( $term ) < 3 ) {
			continue;
		}

		if ( false !== strpos( $haystack, $term ) ) {
			$score += 2;
		}
	}

	if ( $page_type && ! empty( $ai['page_role'] ) && false !== strpos( sanitize_key( $ai['page_role'] ), $page_type ) ) {
		$score += 6;
	}

	if ( $page_type && ! empty( $ai['family'] ) && false !== strpos( sanitize_key( $ai['family'] ), $page_type ) ) {
		$score += 4;
	}

	if ( empty( $query ) && ! empty( $ai ) ) {
		$score = 1;
	}

	return $score;
}

/**
 * Normalize one pattern recommendation item.
 *
 * @param array $pattern Pattern data.
 * @param int   $score Score.
 * @return array
 */
function fernlight_companion_ai_pattern_recommendation_item( $pattern, $score ) {
	$ai = isset( $pattern['ai'] ) && is_array( $pattern['ai'] ) ? $pattern['ai'] : array();

	return array(
		'slug'                 => isset( $pattern['slug'] ) ? $pattern['slug'] : '',
		'title'                => isset( $pattern['title'] ) ? $pattern['title'] : '',
		'score'                => (int) $score,
		'family'               => isset( $ai['family'] ) ? $ai['family'] : '',
		'page_role'            => isset( $ai['page_role'] ) ? $ai['page_role'] : ( isset( $ai['role'] ) ? $ai['role'] : '' ),
		'purpose'              => isset( $ai['purpose'] ) ? $ai['purpose'] : ( isset( $pattern['description'] ) ? $pattern['description'] : '' ),
		'use_when'             => isset( $ai['use_when'] ) ? $ai['use_when'] : '',
		'required_human_input' => isset( $ai['human_input_needed'] ) ? (array) $ai['human_input_needed'] : array(),
		'slots'                => isset( $ai['slots'] ) ? $ai['slots'] : array(),
		'avoid'                => isset( $ai['avoid'] ) ? $ai['avoid'] : '',
		'pairs_well_with'      => isset( $ai['pairs_well_with'] ) ? (array) $ai['pairs_well_with'] : array(),
	);
}

/**
 * Build a read-only content inventory report.
 *
 * @return array
 */
function fernlight_companion_ai_content_inventory() {
	$items        = array();
	$core_pages   = array(
		'about'      => __( 'About', 'fernlight-companion' ),
		'start-here' => __( 'Start Here', 'fernlight-companion' ),
		'newsletter' => __( 'Newsletter', 'fernlight-companion' ),
	);
	$found_pages  = array();
	$nav_urls     = wp_list_pluck( fernlight_companion_ai_navigation_summary()['links'], 'url' );
	$public_posts = get_posts(
		array(
			'post_type'              => array( 'page', 'post' ),
			'post_status'            => 'publish',
			'has_password'           => false,
			'numberposts'            => 81,
			'orderby'                => 'modified',
			'order'                  => 'DESC',
			'no_found_rows'          => true,
			'update_post_meta_cache' => false,
			'update_post_term_cache' => false,
		)
	);

	foreach ( $public_posts as $post ) {
		$analysis = fernlight_companion_ai_analyze_post( $post, $nav_urls );
		if ( 'page' === $post->post_type ) {
			$slug = sanitize_title( $post->post_name );
			if ( isset( $core_pages[ $slug ] ) ) {
				$found_pages[ $slug ] = true;
			}
		}
		$items[] = $analysis;
	}

	$missing_core_pages = array();
	foreach ( $core_pages as $slug => $label ) {
		if ( empty( $found_pages[ $slug ] ) ) {
			$missing_core_pages[] = $label;
		}
	}

	$flagged = 0;
	$high    = 0;
	$medium  = 0;
	$legacy  = 0;
	$native  = 0;
	$total   = 0;
	foreach ( $items as $item ) {
		if ( ! empty( $item['flags'] ) ) {
			++$flagged;
		}

		if ( 'high' === $item['priority'] ) {
			++$high;
		}

		if ( 'medium' === $item['priority'] ) {
			++$medium;
		}

		if ( ! empty( $item['migration_signals']['legacy_html_detected'] ) ) {
			++$legacy;
		}

		if ( isset( $item['migration_signals']['native_blocks'] ) ) {
			$native += (int) $item['migration_signals']['native_blocks'];
		}

		if ( isset( $item['migration_signals']['total_blocks'] ) ) {
			$total += (int) $item['migration_signals']['total_blocks'];
		}
	}

	$native_coverage = $total > 0 ? round( ( $native / $total ) * 100, 1 ) : 0;

	return array(
		'summary'             => array(
			'total_items'        => count( $items ),
			'flagged_items'      => $flagged,
			'high_priority'      => $high,
			'medium_priority'    => $medium,
			'missing_core_pages' => $missing_core_pages,
		),
		'migration_readiness' => array(
			'total_items'           => count( $items ),
			'legacy_items'          => $legacy,
			'native_blocks'         => $native,
			'total_blocks'          => $total,
			'native_block_coverage' => $native_coverage,
			'review_policy'         => __( 'Migration readiness measures block-system coverage separately from editorial recommendations.', 'fernlight-companion' ),
		),
		'items'               => $items,
	);
}

/**
 * Analyze one public post or page.
 *
 * @param WP_Post $post Post object.
 * @param array   $nav_urls Navigation URLs.
 * @return array
 */
function fernlight_companion_ai_analyze_post( $post, $nav_urls ) {
	$content      = (string) $post->post_content;
	$plain        = trim( wp_strip_all_tags( strip_shortcodes( $content ) ) );
	$word_count   = str_word_count( $plain );
	$flag_keys    = array();
	$modified     = get_post_modified_time( 'U', true, $post );
	$days_old     = $modified ? floor( ( time() - $modified ) / DAY_IN_SECONDS ) : 0;
	$has_h2       = ( false !== strpos( $content, '<h2' ) || false !== strpos( $content, '"level":2' ) );
	$has_cta      = preg_match( '/newsletter|subscribe|wp:fernlight\/newsletter|email/i', $content );
	$internal_url = untrailingslashit( home_url() );
	$link_count   = substr_count( $content, $internal_url );
	$url          = get_permalink( $post );
	$structure    = fernlight_companion_ai_block_structure( $content );

	if ( $days_old > 180 ) {
		$flag_keys[] = 'stale';
	}

	if ( 'post' === $post->post_type && ! has_excerpt( $post ) ) {
		$flag_keys[] = 'missing_excerpt';
	}

	if ( 'post' === $post->post_type && ! has_post_thumbnail( $post ) ) {
		$flag_keys[] = 'missing_image';
	}

	if ( $word_count < 250 ) {
		$flag_keys[] = 'thin_content';
	}

	if ( $word_count > 450 && ! $has_h2 ) {
		$flag_keys[] = 'weak_heading_structure';
	}

	if ( ! $has_cta ) {
		$flag_keys[] = 'no_newsletter_cta';
	}

	if ( $link_count < 1 && 'post' === $post->post_type ) {
		$flag_keys[] = 'thin_internal_linking';
	}

	if ( 'page' === $post->post_type && ! in_array( untrailingslashit( $url ), array_map( 'untrailingslashit', $nav_urls ), true ) && (int) get_option( 'page_on_front' ) !== (int) $post->ID ) {
		$flag_keys[] = 'possible_orphan_page';
	}

	if ( ! empty( $structure['legacy_html_detected'] ) ) {
		$flag_keys[] = 'legacy_html';
	}

	$flag_keys          = array_values( array_unique( $flag_keys ) );
	$flags              = array_map( 'fernlight_companion_ai_flag_label', $flag_keys );
	$actions            = fernlight_companion_ai_recommended_actions_for_flags( $flag_keys, $post );
	$priority_score     = fernlight_companion_ai_priority_score( $actions );
	$suggested_patterns = fernlight_companion_ai_suggested_patterns_from_actions( $actions );

	return array(
		'id'                  => (int) $post->ID,
		'type'                => $post->post_type,
		'title'               => get_the_title( $post ),
		'url'                 => $url,
		'modified'            => get_post_modified_time( 'Y-m-d', true, $post ),
		'word_count'          => $word_count,
		'flags'               => $flags,
		'flag_keys'           => $flag_keys,
		'recommended_action'  => fernlight_companion_ai_primary_recommended_action( $actions ),
		'recommended_actions' => $actions,
		'suggested_patterns'  => $suggested_patterns,
		'priority'            => fernlight_companion_ai_priority_label( $priority_score ),
		'priority_score'      => $priority_score,
		'migration_signals'   => array(
			'native_blocks'         => $structure['native_blocks'],
			'total_blocks'          => $structure['total_blocks'],
			'native_block_coverage' => $structure['native_block_coverage'],
			'legacy_html_detected'  => $structure['legacy_html_detected'],
			'legacy_classes'        => $structure['legacy_classes'],
			'html_block_count'      => $structure['html_block_count'],
			'freeform_block_count'  => $structure['freeform_block_count'],
		),
	);
}

/**
 * Return a human label for one content-inventory flag key.
 *
 * @param string $flag_key Flag key.
 * @return string
 */
function fernlight_companion_ai_flag_label( $flag_key ) {
	$labels = array(
		'stale'                  => __( 'stale', 'fernlight-companion' ),
		'missing_excerpt'        => __( 'missing excerpt', 'fernlight-companion' ),
		'missing_image'          => __( 'missing image', 'fernlight-companion' ),
		'thin_content'           => __( 'thin content', 'fernlight-companion' ),
		'weak_heading_structure' => __( 'weak heading structure', 'fernlight-companion' ),
		'no_newsletter_cta'      => __( 'no newsletter CTA', 'fernlight-companion' ),
		'thin_internal_linking'  => __( 'thin internal linking', 'fernlight-companion' ),
		'possible_orphan_page'   => __( 'possible orphan page', 'fernlight-companion' ),
		'legacy_html'            => __( 'legacy HTML/freeform content', 'fernlight-companion' ),
	);

	return isset( $labels[ $flag_key ] ) ? $labels[ $flag_key ] : $flag_key;
}

/**
 * Build recommended actions for inventory flags.
 *
 * @param string[] $flag_keys Flag keys.
 * @param WP_Post  $post Post object.
 * @return array[]
 */
function fernlight_companion_ai_recommended_actions_for_flags( $flag_keys, $post ) {
	$actions = array();

	foreach ( $flag_keys as $flag_key ) {
		$actions[] = fernlight_companion_ai_recommended_action_for_flag( $flag_key, $post );
	}

	return array_values( array_filter( $actions ) );
}

/**
 * Build one recommended action for an inventory flag.
 *
 * @param string  $flag_key Flag key.
 * @param WP_Post $post Post object.
 * @return array
 */
function fernlight_companion_ai_recommended_action_for_flag( $flag_key, $post ) {
	$type = isset( $post->post_type ) ? $post->post_type : 'post';

	$map = array(
		'stale'                  => array(
			'action'             => __( 'Review the piece for accuracy, update dated references, refresh the excerpt, and add one current internal link.', 'fernlight-companion' ),
			'suggested_patterns' => array( 'fernlight/post-continue-cta', 'fernlight/section-open-questions' ),
			'priority_weight'    => 12,
		),
		'missing_excerpt'        => array(
			'action'             => __( 'Add a 1-2 sentence excerpt that names the reader promise without summarizing the whole piece.', 'fernlight-companion' ),
			'suggested_patterns' => array(),
			'priority_weight'    => 6,
		),
		'missing_image'          => array(
			'action'             => __( 'Add a featured image only if it clarifies the essay or strengthens archive scanning; avoid decorative stock imagery.', 'fernlight-companion' ),
			'suggested_patterns' => array( 'fernlight/hero-type' ),
			'priority_weight'    => 5,
		),
		'thin_content'           => array(
			'action'             => __( 'Expand the page toward at least 300 words with lived detail, useful context, or a clearer next step.', 'fernlight-companion' ),
			'suggested_patterns' => array( 'fernlight/section-authoring-prompts', 'fernlight/section-open-questions' ),
			'priority_weight'    => 14,
		),
		'weak_heading_structure' => array(
			'action'             => __( 'Add two or more descriptive H2 sections so readers and assistive technology can scan the structure.', 'fernlight-companion' ),
			'suggested_patterns' => array( 'fernlight/section-authoring-prompts', 'fernlight/section-process-steps' ),
			'priority_weight'    => 8,
		),
		'no_newsletter_cta'      => array(
			'action'             => __( 'Add a calm newsletter or next-step CTA near the end, connected to the real signup form when available.', 'fernlight-companion' ),
			'suggested_patterns' => array( 'fernlight/closing-cta', 'fernlight/newsletter-callout', 'fernlight/wow-newsletter-framed' ),
			'priority_weight'    => 18,
		),
		'thin_internal_linking'  => array(
			'action'             => __( 'Add at least two contextual internal links to related posts, topic pages, or a Start Here path.', 'fernlight-companion' ),
			'suggested_patterns' => array( 'fernlight/section-reading-paths', 'fernlight/post-continue-cta' ),
			'priority_weight'    => 10,
		),
		'possible_orphan_page'   => array(
			'action'             => __( 'Add this page to navigation or link to it from a related hub, Start Here page, or reading path.', 'fernlight-companion' ),
			'suggested_patterns' => array( 'fernlight/section-reading-paths', 'fernlight/wow-topic-tiles' ),
			'priority_weight'    => 16,
		),
		'legacy_html'            => array(
			'action'             => __( 'Convert legacy HTML/freeform sections into native WordPress blocks before treating editorial recommendations as complete.', 'fernlight-companion' ),
			'suggested_patterns' => array( 'fernlight/hero-type', 'fernlight/section-reading-paths', 'fernlight/closing-cta' ),
			'priority_weight'    => 24,
		),
	);

	if ( ! isset( $map[ $flag_key ] ) ) {
		return array();
	}

	return array(
		'flag'               => fernlight_companion_ai_flag_label( $flag_key ),
		'flag_key'           => $flag_key,
		'recommended_action' => $map[ $flag_key ]['action'],
		'suggested_patterns' => $map[ $flag_key ]['suggested_patterns'],
		'priority_weight'    => (int) $map[ $flag_key ]['priority_weight'],
		'editorial_note'     => 'page' === $type ? __( 'Keep the page useful and navigable before adding decorative sections.', 'fernlight-companion' ) : __( 'Preserve the author voice; add structure around the writing, not over it.', 'fernlight-companion' ),
	);
}

/**
 * Sum priority weights.
 *
 * @param array[] $actions Recommended actions.
 * @return int
 */
function fernlight_companion_ai_priority_score( $actions ) {
	$score = 0;
	foreach ( $actions as $action ) {
		$score += isset( $action['priority_weight'] ) ? (int) $action['priority_weight'] : 0;
	}

	return $score;
}

/**
 * Return priority label from score.
 *
 * @param int $score Priority score.
 * @return string
 */
function fernlight_companion_ai_priority_label( $score ) {
	if ( $score >= 32 ) {
		return 'high';
	}

	if ( $score >= 16 ) {
		return 'medium';
	}

	if ( $score > 0 ) {
		return 'low';
	}

	return 'none';
}

/**
 * Return the primary recommended action sentence.
 *
 * @param array[] $actions Recommended actions.
 * @return string
 */
function fernlight_companion_ai_primary_recommended_action( $actions ) {
	if ( empty( $actions ) ) {
		return __( 'No action recommended by the local inventory scan.', 'fernlight-companion' );
	}

	usort(
		$actions,
		static function ( $a, $b ) {
			return (int) $b['priority_weight'] <=> (int) $a['priority_weight'];
		}
	);

	return isset( $actions[0]['recommended_action'] ) ? $actions[0]['recommended_action'] : '';
}

/**
 * Collect unique pattern slugs from recommended actions.
 *
 * @param array[] $actions Recommended actions.
 * @return string[]
 */
function fernlight_companion_ai_suggested_patterns_from_actions( $actions ) {
	$patterns = array();

	foreach ( $actions as $action ) {
		if ( empty( $action['suggested_patterns'] ) ) {
			continue;
		}

		$patterns = array_merge( $patterns, (array) $action['suggested_patterns'] );
	}

	return array_values( array_unique( array_filter( $patterns ) ) );
}

/**
 * Build an actionable content recommendation worklist.
 *
 * @param array $input Ability or REST input.
 * @return array
 */
function fernlight_companion_ai_content_recommendations( $input = array() ) {
	$input     = is_array( $input ) ? $input : array();
	$post_id   = isset( $input['post_id'] ) ? absint( $input['post_id'] ) : 0;
	$scope     = isset( $input['scope'] ) ? sanitize_key( $input['scope'] ) : 'flagged';
	$scope     = in_array( $scope, array( 'all', 'flagged' ), true ) ? $scope : 'flagged';
	$inventory = fernlight_companion_ai_content_inventory();
	$items     = array();

	foreach ( $inventory['items'] as $item ) {
		if ( $post_id && (int) $item['id'] !== $post_id ) {
			continue;
		}

		if ( 'flagged' === $scope && empty( $item['flags'] ) ) {
			continue;
		}

		$items[] = $item;
	}

	usort(
		$items,
		static function ( $a, $b ) {
			return (int) $b['priority_score'] <=> (int) $a['priority_score'];
		}
	);

	return array(
		'schema_version' => '1.1',
		'generated_at'   => current_time( 'mysql' ),
		'scope'          => $post_id ? 'post' : $scope,
		'post_id'        => $post_id,
		'summary'        => array(
			'total_items'       => count( $items ),
			'high_priority'     => count(
				array_filter(
					$items,
					static function ( $item ) {
						return 'high' === $item['priority'];
					}
				)
			),
			'medium_priority'   => count(
				array_filter(
					$items,
					static function ( $item ) {
						return 'medium' === $item['priority'];
					}
				)
			),
			'available_actions' => __( 'Review, expand, add CTA, add internal links, connect orphan pages, refresh stale posts, and improve excerpts/headings/images.', 'fernlight-companion' ),
		),
		'items'          => $items,
		'review_policy'  => __( 'Recommendations only. Companion does not create, edit, or publish content.', 'fernlight-companion' ),
	);
}

/**
 * Build placeholder copy guidance for a named Fernlight slot.
 *
 * @param array $input Ability or REST input.
 * @return array
 */
function fernlight_companion_ai_draft_slot_copy( $input = array() ) {
	$input     = is_array( $input ) ? $input : array();
	$page_type = isset( $input['page_type'] ) ? sanitize_key( $input['page_type'] ) : '';
	$slot      = isset( $input['slot'] ) ? sanitize_key( $input['slot'] ) : '';
	$notes     = isset( $input['notes'] ) ? sanitize_textarea_field( $input['notes'] ) : '';
	$tone      = isset( $input['tone'] ) ? sanitize_text_field( $input['tone'] ) : __( 'calm, editorial, specific', 'fernlight-companion' );
	$match     = fernlight_companion_ai_find_slot_definition( $page_type, $slot );
	$purpose   = ! empty( $match['definition']['purpose'] ) ? $match['definition']['purpose'] : __( 'Name the real human input this section needs.', 'fernlight-companion' );
	$avoid     = ! empty( $match['definition']['avoid'] ) ? $match['definition']['avoid'] : __( 'Do not invent facts, credentials, testimonials, prices, or personal history.', 'fernlight-companion' );
	$label     = ! empty( $match['definition']['label'] ) ? $match['definition']['label'] : ucwords( str_replace( '_', ' ', $slot ) );

	if ( '' === $slot ) {
		$label = __( 'Unnamed slot', 'fernlight-companion' );
	}

	$suggested = sprintf(
		/* translators: 1: slot label, 2: purpose, 3: notes. */
		__( '[Placeholder for %1$s] Write one specific, human-reviewed passage that serves this purpose: %2$s%3$s', 'fernlight-companion' ),
		$label,
		$purpose,
		$notes ? ' ' . sprintf(
			/* translators: %s: user notes. */
			__( 'Use these notes as source material only: %s.', 'fernlight-companion' ),
			$notes
		) : ''
	);

	return array(
		'schema_version'  => '1.1',
		'generated_at'    => current_time( 'mysql' ),
		'page_type'       => $page_type,
		'slot'            => $slot,
		'slot_definition' => $match,
		'suggested_copy'  => $suggested,
		'is_placeholder'  => true,
		'voice_notes'     => sprintf(
			/* translators: 1: tone, 2: avoid guidance. */
			__( 'Use a %1$s voice. Avoid: %2$s', 'fernlight-companion' ),
			$tone,
			$avoid
		),
		'review_policy'   => __( 'Placeholder suggestion only. Companion does not insert or save this copy.', 'fernlight-companion' ),
	);
}

/**
 * Find a slot definition by page type and slot key.
 *
 * @param string $page_type Page type.
 * @param string $slot Slot key.
 * @return array
 */
function fernlight_companion_ai_find_slot_definition( $page_type, $slot ) {
	$recipes = function_exists( 'fernlight_page_recipes' ) ? fernlight_page_recipes() : array();
	$slugs   = array();

	if ( $page_type && isset( $recipes[ $page_type ]['pattern_slugs'] ) ) {
		$slugs = (array) $recipes[ $page_type ]['pattern_slugs'];
	}

	if ( empty( $slugs ) ) {
		$patterns = function_exists( 'fernlight_capabilities_patterns' ) ? fernlight_capabilities_patterns() : array();
		$slugs    = wp_list_pluck( $patterns, 'slug' );
	}

	foreach ( $slugs as $slug ) {
		$slots = fernlight_companion_ai_slots_for_pattern( $slug );
		foreach ( $slots as $definition ) {
			if ( isset( $definition['name'] ) && sanitize_key( $definition['name'] ) === $slot ) {
				return array(
					'pattern_slug' => $slug,
					'definition'   => $definition,
					'resolved'     => true,
				);
			}
		}
	}

	return array(
		'pattern_slug' => '',
		'definition'   => array(),
		'resolved'     => false,
	);
}

/**
 * Return slot metadata for one pattern.
 *
 * @param string $slug Pattern slug.
 * @return array
 */
function fernlight_companion_ai_slots_for_pattern( $slug ) {
	if ( function_exists( 'fernlight_companion_theme_pattern_slot_definitions_for' ) ) {
		$slots = fernlight_companion_theme_pattern_slot_definitions_for( $slug );
		if ( ! empty( $slots ) ) {
			return $slots;
		}
	}

	$metadata = fernlight_companion_ai_theme_pattern_metadata( $slug );
	if ( ! empty( $metadata['slot_details'] ) ) {
		return (array) $metadata['slot_details'];
	}

	if ( ! empty( $metadata['slots'] ) ) {
		return (array) $metadata['slots'];
	}

	return array();
}

/**
 * Load an editorial report's post only when the caller can edit that object.
 *
 * Keep authorization in the worker shared by REST and Abilities callers.
 *
 * @param int $post_id Requested post ID.
 * @return WP_Post|WP_Error
 */
function fernlight_companion_ai_get_report_post( $post_id ) {
	$post = get_post( absint( $post_id ) );
	if ( ! $post_id || ! $post ) {
		return new WP_Error( 'fernlight_report_not_found', __( 'Post not found.', 'fernlight-companion' ), array( 'status' => 404 ) );
	}
	if ( ! current_user_can( 'edit_post', $post->ID ) ) {
		return new WP_Error( 'fernlight_report_forbidden', __( 'You do not have permission to analyze this post.', 'fernlight-companion' ), array( 'status' => rest_authorization_required_code() ) );
	}
	return $post;
}

/**
 * Validate block markup or an existing post for AI/page readiness.
 *
 * @param array $input Ability or REST input.
 * @return array|WP_Error
 */
function fernlight_companion_ai_validate_page( $input = array() ) {
	$input   = is_array( $input ) ? $input : array();
	$post_id = isset( $input['post_id'] ) ? absint( $input['post_id'] ) : 0;
	$markup  = isset( $input['block_markup'] ) ? (string) $input['block_markup'] : '';

	if ( $post_id ) {
		$post = fernlight_companion_ai_get_report_post( $post_id );
		if ( is_wp_error( $post ) ) {
			return $post;
		}
		$markup = (string) $post->post_content;
	}

	$pattern_refs = fernlight_companion_ai_pattern_refs_from_markup( $markup );
	$missing_cta  = ! preg_match( '/newsletter|subscribe|wp:fernlight\/newsletter|email|closing-cta|newsletter-callout/i', $markup );
	$structure    = fernlight_companion_ai_block_structure( $markup );
	$headings     = fernlight_companion_ai_heading_outline( $markup );

	return array(
		'schema_version'      => '1.1',
		'generated_at'        => current_time( 'mysql' ),
		'post_id'             => $post_id,
		'pattern_refs'        => $pattern_refs,
		'token_compliance'    => fernlight_companion_ai_token_compliance( $markup ),
		'block_structure'     => $structure,
		'heading_outline'     => $headings,
		'missing_cta'         => (bool) $missing_cta,
		'accessibility_flags' => fernlight_companion_ai_accessibility_flags( $markup ),
		'readiness_delta'     => array(
			'all_pattern_refs_resolve' => empty(
				array_filter(
					$pattern_refs,
					static function ( $ref ) {
						return empty( $ref['resolves'] );
					}
				)
			),
			'needs_cta_review'         => (bool) $missing_cta,
			'needs_migration_review'   => ! empty( $structure['legacy_html_detected'] ),
			'needs_heading_review'     => ! empty( $headings['duplicate_h1'] ) || ! empty( $headings['skipped_levels'] ),
			'human_review_required'    => true,
		),
		'review_policy'       => __( 'Validation only. Companion does not create, edit, or publish content.', 'fernlight-companion' ),
	);
}

/**
 * Return block-system coverage and legacy HTML signals.
 *
 * @param string $markup Block markup.
 * @return array
 */
function fernlight_companion_ai_block_structure( $markup ) {
	$blocks = function_exists( 'parse_blocks' ) ? parse_blocks( $markup ) : array();
	$stats  = array(
		'total_blocks'          => 0,
		'native_blocks'         => 0,
		'html_block_count'      => 0,
		'freeform_block_count'  => 0,
		'missing_block_count'   => 0,
		'invalid_block_count'   => 0,
		'legacy_classes'        => array(),
		'blocks'                => array(),
		'native_block_coverage' => 0,
		'legacy_html_detected'  => false,
		'validity_check'        => array(
			'server_parse_complete'        => function_exists( 'parse_blocks' ),
			'editor_save_mismatch_checked' => false,
			'editor_save_mismatch_note'    => __( 'Server-side validation reports block structure and legacy/freeform signals. Exact editor save/parse mismatch detection requires the block editor parser in a browser or build step.', 'fernlight-companion' ),
		),
		'notes'                 => array(),
	);

	fernlight_companion_ai_collect_block_structure( $blocks, $stats );

	if ( empty( $blocks ) && '' !== trim( wp_strip_all_tags( $markup ) ) ) {
		$stats['total_blocks']         = 1;
		$stats['freeform_block_count'] = 1;
	}

	if ( preg_match_all( '/\bclass=(["\'])([^"\']*\b(?:mb-|minimalist-|kadence|kt-|stk-|coblocks)[^"\']*)\1/i', $markup, $matches ) ) {
		foreach ( $matches[2] as $class_attr ) {
			foreach ( preg_split( '/\s+/', $class_attr ) as $class_name ) {
				if ( preg_match( '/^(mb-|minimalist-|kadence|kt-|stk-|coblocks)/i', $class_name ) ) {
					$stats['legacy_classes'][] = sanitize_html_class( $class_name );
				}
			}
		}
	}

	$stats['legacy_classes']        = array_values( array_unique( array_filter( $stats['legacy_classes'] ) ) );
	$stats['native_block_coverage'] = $stats['total_blocks'] > 0 ? round( ( $stats['native_blocks'] / $stats['total_blocks'] ) * 100, 1 ) : 0;
	$stats['legacy_html_detected']  = $stats['html_block_count'] > 0 || $stats['freeform_block_count'] > 0 || $stats['missing_block_count'] > 0 || ! empty( $stats['legacy_classes'] );

	if ( $stats['legacy_html_detected'] ) {
		$stats['notes'][] = __( 'Legacy/freeform HTML or old theme/plugin classes are present; migrate this content before treating editorial readiness as complete.', 'fernlight-companion' );
	}

	if ( 0 === $stats['total_blocks'] ) {
		$stats['notes'][] = __( 'No parseable block content detected.', 'fernlight-companion' );
	}

	return $stats;
}

/**
 * Walk parsed blocks and collect migration-readiness counters.
 *
 * @param array $blocks Parsed blocks.
 * @param array $stats Mutable stats.
 * @return void
 */
function fernlight_companion_ai_collect_block_structure( $blocks, &$stats ) {
	foreach ( (array) $blocks as $block ) {
		$name    = isset( $block['blockName'] ) ? (string) $block['blockName'] : '';
		$content = isset( $block['innerHTML'] ) ? (string) $block['innerHTML'] : '';

		if ( '' === $name ) {
			if ( '' !== trim( wp_strip_all_tags( $content ) ) || preg_match( '/<\w+[^>]*>/', $content ) ) {
				++$stats['total_blocks'];
				++$stats['freeform_block_count'];
				$stats['blocks'][] = array(
					'name'          => 'freeform',
					'type'          => 'freeform',
					'native'        => false,
					'review_needed' => true,
					'text_excerpt'  => wp_html_excerpt( trim( wp_strip_all_tags( $content ) ), 120, '&hellip;' ),
				);
			}
		} else {
			++$stats['total_blocks'];
			if ( 'core/html' === $name ) {
				++$stats['html_block_count'];
				$stats['blocks'][] = array(
					'name'          => $name,
					'type'          => 'html',
					'native'        => false,
					'review_needed' => true,
					'text_excerpt'  => wp_html_excerpt( trim( wp_strip_all_tags( $content ) ), 120, '&hellip;' ),
				);
			} elseif ( 'core/missing' === $name ) {
				++$stats['missing_block_count'];
				++$stats['invalid_block_count'];
				$stats['blocks'][] = array(
					'name'          => $name,
					'type'          => 'missing',
					'native'        => false,
					'review_needed' => true,
					'text_excerpt'  => wp_html_excerpt( trim( wp_strip_all_tags( $content ) ), 120, '&hellip;' ),
				);
			} else {
				++$stats['native_blocks'];
				$stats['blocks'][] = array(
					'name'          => $name,
					'type'          => 'native',
					'native'        => true,
					'review_needed' => false,
					'text_excerpt'  => wp_html_excerpt( trim( wp_strip_all_tags( $content ) ), 120, '&hellip;' ),
				);
			}
		}

		if ( ! empty( $block['innerBlocks'] ) ) {
			fernlight_companion_ai_collect_block_structure( $block['innerBlocks'], $stats );
		}
	}
}

/**
 * Return a simple heading outline report.
 *
 * @param string $markup Block markup.
 * @return array
 */
function fernlight_companion_ai_heading_outline( $markup ) {
	$headings = array();
	if ( preg_match_all( '/<h([1-6])\b[^>]*>(.*?)<\/h\1>/is', $markup, $matches, PREG_SET_ORDER ) ) {
		foreach ( $matches as $match ) {
			$headings[] = array(
				'level' => (int) $match[1],
				'text'  => trim( wp_strip_all_tags( $match[2] ) ),
			);
		}
	}

	if ( preg_match_all( '/<!--\s*wp:heading\s+({.*?})\s*-->/s', $markup, $matches ) ) {
		foreach ( $matches[1] as $json ) {
			$data = json_decode( $json, true );
			if ( isset( $data['level'] ) ) {
				$headings[] = array(
					'level' => absint( $data['level'] ),
					'text'  => '',
				);
			}
		}
	}

	$h1_count = 0;
	$previous = 0;
	$skipped  = array();
	foreach ( $headings as $heading ) {
		if ( 1 === (int) $heading['level'] ) {
			++$h1_count;
		}

		if ( $previous > 0 && (int) $heading['level'] > $previous + 1 ) {
			$skipped[] = array(
				'from' => $previous,
				'to'   => (int) $heading['level'],
			);
		}
		$previous = (int) $heading['level'];
	}

	return array(
		'headings'            => $headings,
		'h1_count'            => $h1_count,
		'duplicate_h1'        => $h1_count > 1,
		'skipped_levels'      => $skipped,
		'front_page_guidance' => __( 'Fernlight templates own the page H1; author content should usually start at H2 unless the template has been customized.', 'fernlight-companion' ),
	);
}

/**
 * Extract pattern references from block markup.
 *
 * @param string $markup Block markup.
 * @return array[]
 */
function fernlight_companion_ai_pattern_refs_from_markup( $markup ) {
	$registered = fernlight_companion_ai_registered_pattern_slugs();
	$refs       = array();

	if ( preg_match_all( '/<!--\s*wp:pattern\s+({.*?})\s*\/?-->/s', $markup, $matches ) ) {
		foreach ( $matches[1] as $json ) {
			$data = json_decode( $json, true );
			$slug = ! empty( $data['slug'] ) ? sanitize_text_field( $data['slug'] ) : '';
			if ( '' === $slug ) {
				continue;
			}

			$refs[] = array(
				'slug'     => $slug,
				'resolves' => in_array( $slug, $registered, true ),
			);
		}
	}

	return $refs;
}

/**
 * Return registered pattern slugs.
 *
 * @return string[]
 */
function fernlight_companion_ai_registered_pattern_slugs() {
	if ( ! class_exists( 'WP_Block_Patterns_Registry' ) ) {
		return array();
	}

	$patterns = WP_Block_Patterns_Registry::get_instance()->get_all_registered();
	$slugs    = array();

	foreach ( $patterns as $pattern ) {
		if ( ! empty( $pattern['slug'] ) ) {
			$slugs[] = $pattern['slug'];
		}
	}

	return array_values( array_unique( $slugs ) );
}

/**
 * Return basic token compliance signals.
 *
 * @param string $markup Block markup.
 * @return array
 */
function fernlight_companion_ai_token_compliance( $markup ) {
	preg_match_all( '/#[0-9a-f]{3,8}\b/i', $markup, $hex_matches );
	preg_match_all( '/var\(--wp--preset--[^)]+\)/i', $markup, $preset_matches );
	preg_match_all( '/\bhas-[a-z0-9-]+-(?:color|background-color|border-color)\b/i', $markup, $class_matches );
	preg_match_all( '/"(?:textColor|backgroundColor|borderColor)"\s*:\s*"[a-z0-9-]+"/i', $markup, $attribute_matches );
	preg_match_all( '/"color"\s*:\s*{[^}]*"[^"]+"\s*:\s*"var:preset\|color\|[a-z0-9-]+"/is', $markup, $style_matches );

	$tokenized_count = count( $preset_matches[0] ) + count( $class_matches[0] ) + count( $attribute_matches[0] ) + count( $style_matches[0] );

	return array(
		'hardcoded_hex_count'          => count( $hex_matches[0] ),
		'wp_preset_var_count'          => count( $preset_matches[0] ),
		'wp_preset_class_count'        => count( $class_matches[0] ),
		'wp_named_color_attr_count'    => count( $attribute_matches[0] ),
		'wp_style_preset_attr_count'   => count( $style_matches[0] ),
		'tokenized_color_signal_count' => $tokenized_count,
		'uses_tokenized_colors'        => $tokenized_count > 0,
		'needs_manual_color_scan'      => count( $hex_matches[0] ) > 0,
	);
}

/**
 * Return simple accessibility flags for markup.
 *
 * @param string $markup Block markup.
 * @return array
 */
function fernlight_companion_ai_accessibility_flags( $markup ) {
	$flags = array();

	if ( preg_match_all( '/<img\b(?![^>]*\balt=)[^>]*>/i', $markup, $matches ) && ! empty( $matches[0] ) ) {
		$flags[] = __( 'Image markup without alt text detected.', 'fernlight-companion' );
	}

	if ( substr_count( strtolower( $markup ), '<h1' ) > 1 ) {
		$flags[] = __( 'Multiple H1 headings detected; verify page hierarchy.', 'fernlight-companion' );
	}

	if ( preg_match( '/<a\b[^>]*>\s*<\/a>/i', $markup ) ) {
		$flags[] = __( 'Empty link text detected.', 'fernlight-companion' );
	}

	if ( empty( $flags ) ) {
		$flags[] = __( 'No simple accessibility flags detected by this local scan.', 'fernlight-companion' );
	}

	return $flags;
}

/**
 * Suggest internal links to a target post or page.
 *
 * @param array $input Ability or REST input.
 * @return array|WP_Error
 */
function fernlight_companion_ai_suggest_internal_links( $input = array() ) {
	$input   = is_array( $input ) ? $input : array();
	$post_id = isset( $input['post_id'] ) ? absint( $input['post_id'] ) : 0;
	$target  = fernlight_companion_ai_get_report_post( $post_id );

	if ( is_wp_error( $target ) ) {
		return $target;
	}

	$target_url   = untrailingslashit( get_permalink( $target ) );
	$target_terms = fernlight_companion_ai_post_terms_for_matching( $target );
	$candidates   = get_posts(
		array(
			'post_type'              => array( 'page', 'post' ),
			'post_status'            => 'publish',
			'has_password'           => false,
			'numberposts'            => 81,
			'no_found_rows'          => true,
			'update_post_meta_cache' => false,
			'update_post_term_cache' => true,
		)
	);
	// Keep one shared candidate query while retaining the 80 non-self item limit.
	$candidates    = array_slice(
		array_values(
			array_filter(
				$candidates,
				static function ( $candidate ) use ( $post_id ) {
					return (int) $candidate->ID !== $post_id;
				}
			)
		),
		0,
		80
	);
	$incoming      = array();
	$suggestions   = array();
	$nav_urls      = array_map( 'untrailingslashit', wp_list_pluck( fernlight_companion_ai_navigation_summary()['links'], 'url' ) );
	$target_in_nav = in_array( $target_url, $nav_urls, true );

	foreach ( $candidates as $candidate ) {
		if ( false !== strpos( untrailingslashit( (string) $candidate->post_content ), $target_url ) ) {
			$incoming[] = (int) $candidate->ID;
			continue;
		}

		$score = fernlight_companion_ai_relatedness_score( $target_terms, fernlight_companion_ai_post_terms_for_matching( $candidate ) );
		if ( $score < 1 ) {
			continue;
		}

		$suggestions[] = array(
			'post_id'     => (int) $candidate->ID,
			'title'       => get_the_title( $candidate ),
			'url'         => get_permalink( $candidate ),
			'anchor_text' => get_the_title( $target ),
			'reason'      => sprintf(
				/* translators: %s: target title. */
				__( 'Related language and topic overlap; this item could naturally point readers toward "%s".', 'fernlight-companion' ),
				get_the_title( $target )
			),
			'score'       => $score,
		);
	}

	usort(
		$suggestions,
		static function ( $a, $b ) {
			return (int) $b['score'] <=> (int) $a['score'];
		}
	);

	return array(
		'schema_version'    => '1.1',
		'generated_at'      => current_time( 'mysql' ),
		'post_id'           => $post_id,
		'target'            => array(
			'title' => get_the_title( $target ),
			'url'   => get_permalink( $target ),
			'type'  => $target->post_type,
		),
		'orphan'            => empty( $incoming ) && ! $target_in_nav,
		'incoming_count'    => count( $incoming ),
		'in_navigation'     => $target_in_nav,
		'suggested_sources' => array_slice( $suggestions, 0, 8 ),
		'review_policy'     => __( 'Suggestions only. Add links manually or through Pro draft workflows.', 'fernlight-companion' ),
	);
}

/**
 * Build rough matching terms for one post.
 *
 * @param WP_Post $post Post object.
 * @return string[]
 */
function fernlight_companion_ai_post_terms_for_matching( $post ) {
	$text  = strtolower( get_the_title( $post ) . ' ' . wp_strip_all_tags( get_the_excerpt( $post ) ) );
	$terms = wp_get_post_terms( $post->ID, 'category', array( 'fields' => 'names' ) );
	if ( ! is_wp_error( $terms ) ) {
		foreach ( $terms as $term_name ) {
			$text .= ' ' . strtolower( $term_name );
		}
	}

	$words = preg_split( '/[^a-z0-9]+/', $text );
	$words = array_filter(
		$words,
		static function ( $word ) {
			return strlen( $word ) > 3;
		}
	);

	return array_values( array_unique( $words ) );
}

/**
 * Score overlap between two term sets.
 *
 * @param string[] $target_terms Target terms.
 * @param string[] $candidate_terms Candidate terms.
 * @return int
 */
function fernlight_companion_ai_relatedness_score( $target_terms, $candidate_terms ) {
	return count( array_intersect( $target_terms, $candidate_terms ) );
}

/**
 * Recommend CTA wiring from local forms, shortcodes, and the newsletter block.
 *
 * @param array $input Ability or REST input.
 * @return array
 */
function fernlight_companion_ai_wire_cta( $input = array() ) {
	$input     = is_array( $input ) ? $input : array();
	$post_id   = isset( $input['post_id'] ) ? absint( $input['post_id'] ) : 0;
	$cta_slot  = isset( $input['cta_slot'] ) ? sanitize_key( $input['cta_slot'] ) : 'newsletter';
	$forms     = fernlight_companion_ai_available_form_references();
	$shortcode = ! empty( $forms['shortcodes'][0]['example'] ) ? $forms['shortcodes'][0]['example'] : '';
	$attrs     = array(
		'heading'       => __( 'Stay close to the work', 'fernlight-companion' ),
		'intro'         => __( 'A calm note when there is something useful to send.', 'fernlight-companion' ),
		'formShortcode' => $shortcode,
		'variant'       => 'default',
	);
	$markup    = '<!-- wp:fernlight/newsletter ' . wp_json_encode( $attrs ) . ' /-->';

	return array(
		'schema_version'            => '1.1',
		'generated_at'              => current_time( 'mysql' ),
		'post_id'                   => $post_id,
		'cta_slot'                  => $cta_slot,
		'available_form_references' => $forms,
		'recommended_embed_markup'  => $markup,
		'suggested_patterns'        => array( 'fernlight/newsletter-callout', 'fernlight/closing-cta', 'fernlight/wow-newsletter-framed' ),
		'review_policy'             => __( 'Recommendation only. Confirm the provider form or shortcode before inserting the CTA.', 'fernlight-companion' ),
	);
}

/**
 * Find local form references without calling external services.
 *
 * @return array
 */
function fernlight_companion_ai_available_form_references() {
	global $shortcode_tags;

	$registered_shortcodes = is_array( $shortcode_tags ) ? array_keys( $shortcode_tags ) : array();
	$form_shortcodes       = array();
	$keywords              = array( 'mailpoet', 'convertkit', 'kit', 'mailchimp', 'mailerlite', 'newsletter', 'form', 'gravityform', 'wpforms' );

	foreach ( $registered_shortcodes as $shortcode ) {
		foreach ( $keywords as $keyword ) {
			if ( false !== stripos( $shortcode, $keyword ) ) {
				$form_shortcodes[] = array(
					'shortcode' => $shortcode,
					'example'   => '[' . $shortcode . ']',
				);
				break;
			}
		}
	}

	return array(
		'newsletter_block' => array(
			'available' => function_exists( 'register_block_type' ) && WP_Block_Type_Registry::get_instance()->is_registered( 'fernlight/newsletter' ),
			'block'     => 'fernlight/newsletter',
			'note'      => __( 'Provider-neutral Fernlight newsletter block. It accepts a form action URL or provider shortcode.', 'fernlight-companion' ),
		),
		'shortcodes'       => $form_shortcodes,
		'provider_notes'   => array(
			__( 'Mailpoet commonly uses [mailpoet_form id="1"].', 'fernlight-companion' ),
			__( 'Kit commonly uses [convertkit_form id="..."].', 'fernlight-companion' ),
			__( 'Mailchimp and MailerLite can use the newsletter block form action URL when no shortcode is available.', 'fernlight-companion' ),
		),
	);
}

/**
 * Build traffic-aware content performance for site administrators.
 *
 * @return array|WP_Error
 */
function fernlight_companion_ai_content_performance() {
	if ( ! fernlight_companion_ai_can_read_content_performance() ) {
		return new WP_Error( 'fernlight_analytics_forbidden', __( 'Site-wide content analytics requires manage_options.', 'fernlight-companion' ), array( 'status' => rest_authorization_required_code() ) );
	}

	$inventory = fernlight_companion_ai_content_inventory();
	$sources   = fernlight_companion_ai_detect_analytics_sources();
	$items     = array();

	foreach ( $inventory['items'] as $item ) {
		$metrics                         = fernlight_companion_ai_local_content_metrics( (int) $item['id'], $item );
		$traffic_score                   = (int) $metrics['pageviews_30d'] + ( 3 * (int) $metrics['search_clicks_30d'] );
		$item['metrics']                 = $metrics;
		$item['traffic_score']           = $traffic_score;
		$item['combined_priority_score'] = (int) $item['priority_score'] + $traffic_score;
		$items[]                         = $item;
	}

	usort(
		$items,
		static function ( $a, $b ) {
			return (int) $b['combined_priority_score'] <=> (int) $a['combined_priority_score'];
		}
	);

	return array(
		'schema_version' => '1.1',
		'generated_at'   => current_time( 'mysql' ),
		'analytics'      => $sources,
		'prioritization' => $sources['has_local_metrics'] ? __( 'Flagged and trafficked items are ranked first.', 'fernlight-companion' ) : __( 'No local analytics metrics found; ranked by editorial flag priority only.', 'fernlight-companion' ),
		'items'          => $items,
		'review_policy'  => __( 'Read-only report. Companion does not call analytics APIs or edit content.', 'fernlight-companion' ),
	);
}

/**
 * Detect analytics sources and local metric availability.
 *
 * @return array
 */
function fernlight_companion_ai_detect_analytics_sources() {
	$detected = array(
		'site_kit'  => defined( 'GOOGLESITEKIT_VERSION' ) || class_exists( 'Google\\Site_Kit\\Plugin' ),
		'jetpack'   => defined( 'JETPACK__VERSION' ) || class_exists( 'Jetpack' ),
		'rank_math' => defined( 'RANK_MATH_VERSION' ) || class_exists( 'RankMath' ),
	);

	return array(
		'detected_sources'  => $detected,
		'has_local_metrics' => fernlight_companion_ai_has_local_content_metrics(),
		'note'              => __( 'Companion only reads local/cached metrics. It does not authenticate to or query external analytics APIs.', 'fernlight-companion' ),
	);
}

/**
 * Determine whether any known local metric meta exists.
 *
 * @return bool
 */
function fernlight_companion_ai_has_local_content_metrics() {
	$sample = get_posts(
		array(
			'post_type'              => array( 'page', 'post' ),
			'post_status'            => 'publish',
			'has_password'           => false,
			'numberposts'            => 20,
			'no_found_rows'          => true,
			'update_post_meta_cache' => true,
			'update_post_term_cache' => false,
		)
	);

	foreach ( $sample as $post ) {
		$metrics = fernlight_companion_ai_local_content_metrics( (int) $post->ID, array() );
		if ( $metrics['pageviews_30d'] || $metrics['search_clicks_30d'] ) {
			return true;
		}
	}

	return false;
}

/**
 * Read local per-content metrics through known meta keys or filters.
 *
 * @param int   $post_id Post ID.
 * @param array $item Inventory item.
 * @return array
 */
function fernlight_companion_ai_local_content_metrics( $post_id, $item ) {
	$metrics = array(
		'pageviews_30d'     => absint( get_post_meta( $post_id, '_fernlight_pageviews_30d', true ) ),
		'search_clicks_30d' => absint( get_post_meta( $post_id, '_fernlight_search_clicks_30d', true ) ),
		'source'            => 'local-post-meta',
	);

	/**
	 * Let local analytics integrations provide cached per-content metrics.
	 *
	 * @param array $metrics Metrics array.
	 * @param int   $post_id Post ID.
	 * @param array $item Inventory item.
	 */
	$metrics = apply_filters( 'fernlight_companion_ai_content_metrics', $metrics, $post_id, $item );

	return array(
		'pageviews_30d'     => isset( $metrics['pageviews_30d'] ) ? absint( $metrics['pageviews_30d'] ) : 0,
		'search_clicks_30d' => isset( $metrics['search_clicks_30d'] ) ? absint( $metrics['search_clicks_30d'] ) : 0,
		'source'            => isset( $metrics['source'] ) ? sanitize_text_field( $metrics['source'] ) : 'local-post-meta',
	);
}

/**
 * List detected Fernlight style variations.
 *
 * @return array
 */
function fernlight_companion_ai_list_style_variations() {
	$variations = fernlight_companion_ai_style_variation_items();

	return array(
		'schema_version' => '1.1',
		'generated_at'   => current_time( 'mysql' ),
		'active_style'   => get_option( 'fernlight_active_variation', '' ),
		'count'          => count( $variations ),
		'variations'     => $variations,
		'tokens'         => function_exists( 'fernlight_headless_tokens' ) ? fernlight_headless_tokens() : array(),
		'review_policy'  => __( 'Read-only style discovery. Use the existing authenticated style switcher to apply a style.', 'fernlight-companion' ),
	);
}

/**
 * Recommend a style variation without applying it.
 *
 * @param array $input Ability or REST input.
 * @return array
 */
function fernlight_companion_ai_recommend_style( $input = array() ) {
	$input      = is_array( $input ) ? $input : array();
	$query      = strtolower(
		trim(
			implode(
				' ',
				array_filter(
					array(
						isset( $input['goal'] ) ? sanitize_text_field( $input['goal'] ) : '',
						isset( $input['tone'] ) ? sanitize_text_field( $input['tone'] ) : '',
						isset( $input['audience'] ) ? sanitize_text_field( $input['audience'] ) : '',
					)
				)
			)
		)
	);
	$variations = fernlight_companion_ai_style_variation_items();
	$ranked     = array();

	foreach ( $variations as $variation ) {
		$haystack = strtolower( wp_json_encode( $variation ) );
		$score    = 0;
		foreach ( preg_split( '/\s+/', $query ) as $term ) {
			if ( strlen( $term ) > 3 && false !== strpos( $haystack, $term ) ) {
				$score += 2;
			}
		}

		if ( ! $score && ! empty( $variation['slug'] ) && 'default' === $variation['slug'] ) {
			$score = 1;
		}

		$variation['score']  = $score;
		$variation['reason'] = $score > 1 ? __( 'Matches the requested tone, goal, or audience language.', 'fernlight-companion' ) : __( 'Safe default when no stronger local style match is detected.', 'fernlight-companion' );
		$ranked[]            = $variation;
	}

	usort(
		$ranked,
		static function ( $a, $b ) {
			return (int) $b['score'] <=> (int) $a['score'];
		}
	);

	return array(
		'schema_version'  => '1.1',
		'generated_at'    => current_time( 'mysql' ),
		'query'           => $query,
		'active_style'    => get_option( 'fernlight_active_variation', '' ),
		'recommendations' => array_slice( $ranked, 0, 5 ),
		'review_policy'   => __( 'Recommendation only. Companion does not apply style variations through this ability.', 'fernlight-companion' ),
	);
}

/**
 * Return style variation items from theme styles.
 *
 * @return array[]
 */
function fernlight_companion_ai_style_variation_items() {
	$items = array(
		array(
			'slug'        => 'default',
			'title'       => __( 'Default', 'fernlight-companion' ),
			'description' => __( 'The base Fernlight editorial design system.', 'fernlight-companion' ),
			'source'      => 'theme',
		),
	);

	$styles_dir = defined( 'FERNLIGHT_VERSION' ) ? get_theme_file_path( 'styles' ) : '';
	if ( $styles_dir && is_dir( $styles_dir ) ) {
		foreach ( glob( trailingslashit( $styles_dir ) . '*.json' ) as $file ) {
			$data = wp_json_file_decode( $file, array( 'associative' => true ) );
			$slug = sanitize_key( basename( $file, '.json' ) );
			if ( ! is_array( $data ) || ! $slug ) {
				continue;
			}

			$items[] = array(
				'slug'        => $slug,
				'title'       => ! empty( $data['title'] ) ? sanitize_text_field( $data['title'] ) : ucwords( str_replace( '-', ' ', $slug ) ),
				'description' => ! empty( $data['description'] ) ? sanitize_text_field( $data['description'] ) : '',
				'source'      => 'styles/' . basename( $file ),
				'tokens'      => array(
					'palette' => ! empty( $data['settings']['color']['palette'] ) ? $data['settings']['color']['palette'] : array(),
				),
			);
		}
	}

	return $items;
}

/**
 * Build local prompt recipes.
 *
 * @return array
 */
function fernlight_companion_ai_prompt_recipes() {
	$context = fernlight_companion_ai_prompt_context_line();

	return array(
		array(
			'key'    => 'plan_page',
			'title'  => __( 'Plan a page', 'fernlight-companion' ),
			'prompt' => $context . "\n\n" . __( 'Plan a Fernlight page for this goal. Recommend a page title, audience, primary CTA, pattern order, required human inputs, and what not to invent. Return a draft outline only.', 'fernlight-companion' ),
		),
		array(
			'key'    => 'improve_navigation',
			'title'  => __( 'Improve navigation', 'fernlight-companion' ),
			'prompt' => $context . "\n\n" . __( 'Review the navigation for clarity. Suggest labels, ordering, missing reader paths, and any pages that should be moved or removed. Do not rewrite content.', 'fernlight-companion' ),
		),
		array(
			'key'    => 'reading_paths',
			'title'  => __( 'Build reading paths', 'fernlight-companion' ),
			'prompt' => $context . "\n\n" . __( 'Create three reader paths through the existing public content. Each path should name the reader need, include recommended posts/pages, and end with a gentle next step.', 'fernlight-companion' ),
		),
		array(
			'key'    => 'audit_posts',
			'title'  => __( 'Audit posts', 'fernlight-companion' ),
			'prompt' => $context . "\n\n" . __( 'Audit public posts for stale content, weak headings, missing excerpts, missing images, thin internal links, and missing newsletter CTAs. Return prioritized recommendations only.', 'fernlight-companion' ),
		),
		array(
			'key'    => 'newsletter_ideas',
			'title'  => __( 'Newsletter ideas', 'fernlight-companion' ),
			'prompt' => $context . "\n\n" . __( 'Suggest newsletter issue ideas based on the site topics and public content. Preserve the writer voice, avoid invented claims, and include a clear reader promise for each idea.', 'fernlight-companion' ),
		),
		array(
			'key'    => 'launch_page',
			'title'  => __( 'Plan a launch page', 'fernlight-companion' ),
			'prompt' => $context . "\n\n" . __( 'Plan a calm editorial launch page. Recommend Fernlight patterns, proof needed from the human, CTA language direction, and review checklist. Do not generate final copy.', 'fernlight-companion' ),
		),
	);
}

/**
 * Return a compact context line for prompt recipes.
 *
 * @return string
 */
function fernlight_companion_ai_prompt_context_line() {
	return sprintf(
		/* translators: 1: site name, 2: site URL, 3: site description. */
		__( 'Site context: %1$s (%2$s). Description: %3$s. Use Fernlight patterns as structure, preserve the writer voice, and prefer draft/reviewable changes.', 'fernlight-companion' ),
		get_bloginfo( 'name' ),
		home_url( '/' ),
		get_bloginfo( 'description' )
	);
}

/**
 * Build a maintenance report.
 *
 * @return array
 */
function fernlight_companion_ai_maintenance_report() {
	$inventory     = fernlight_companion_ai_content_inventory();
	$readiness     = fernlight_companion_ai_readiness_report();
	$perf          = function_exists( 'fernlight_get_perf_data' ) ? fernlight_get_perf_data() : array();
	$pattern_usage = fernlight_companion_ai_pattern_usage_report();
	$risks         = array();

	if ( ! empty( $inventory['summary']['missing_core_pages'] ) ) {
		$risks[] = sprintf(
			/* translators: %s: comma-separated page labels. */
			__( 'Missing core reader pages: %s.', 'fernlight-companion' ),
			implode( ', ', $inventory['summary']['missing_core_pages'] )
		);
	}

	if ( ! empty( $inventory['summary']['flagged_items'] ) ) {
		$risks[] = sprintf(
			/* translators: %d: flagged item count. */
			__( '%d public content items need review.', 'fernlight-companion' ),
			(int) $inventory['summary']['flagged_items']
		);
	}

	if ( empty( $pattern_usage['patterns_used'] ) ) {
		$risks[] = __( 'No reusable Fernlight pattern references were detected in public content.', 'fernlight-companion' );
	}

	if ( empty( $risks ) ) {
		$risks[] = __( 'No urgent maintenance risks detected by the local report.', 'fernlight-companion' );
	}

	return array(
		'generated_at'            => current_time( 'mysql' ),
		'performance'             => $perf,
		'readiness'               => $readiness['summary'],
		'inventory'               => $inventory['summary'],
		'pattern_usage'           => $pattern_usage,
		'risks'                   => $risks,
		'recommended_next_action' => empty( $pattern_usage['patterns_used'] ) ? __( 'Compose three core pages from Fernlight patterns first: Home, About, and Newsletter or Start Here.', 'fernlight-companion' ) : __( 'Work through the highest-priority content recommendations first, then re-run the report.', 'fernlight-companion' ),
		'review_policy'           => __( 'Report only. Companion does not automatically edit, rewrite, or publish content.', 'fernlight-companion' ),
	);
}

/**
 * Count pattern references in public content.
 *
 * @return array
 */
function fernlight_companion_ai_pattern_usage_report() {
	$posts = get_posts(
		array(
			'post_type'              => array( 'page', 'post' ),
			'post_status'            => 'publish',
			'has_password'           => false,
			'numberposts'            => 81,
			'no_found_rows'          => true,
			'update_post_meta_cache' => false,
			'update_post_term_cache' => false,
		)
	);
	$usage = array();

	foreach ( $posts as $post ) {
		if ( preg_match_all( '/wp:pattern\s+({[^}]+})/i', $post->post_content, $matches ) ) {
			foreach ( $matches[1] as $json ) {
				$data = json_decode( $json, true );
				if ( ! empty( $data['slug'] ) ) {
					$slug           = sanitize_text_field( $data['slug'] );
					$usage[ $slug ] = isset( $usage[ $slug ] ) ? $usage[ $slug ] + 1 : 1;
				}
			}
		}
	}

	arsort( $usage );

	return array(
		'patterns_used' => $usage,
		'total_refs'    => array_sum( $usage ),
	);
}

/**
 * Build private or public llms.txt text.
 *
 * @return string
 */
function fernlight_companion_ai_llms_text() {
	$context      = fernlight_companion_ai_site_context();
	$instructions = $context['instructions'];
	$lines        = array(
		'# ' . $context['site']['name'],
		'',
		'> ' . $context['site']['description'],
		'',
		'URL: ' . $context['site']['url'],
		'Theme: Fernlight ' . ( $context['versions']['theme'] ? $context['versions']['theme'] : 'not active' ),
		'Companion: ' . $context['versions']['companion'],
		'',
		'## Preferred AI Guidance',
	);

	foreach ( (array) $instructions['prompt_guidance'] as $guidance ) {
		$lines[] = '- ' . $guidance;
	}

	$lines[] = '';
	$lines[] = '## Boundaries';
	foreach ( (array) $instructions['boundaries'] as $boundary ) {
		$lines[] = '- ' . $boundary;
	}

	$lines[] = '';
	$lines[] = '## Useful Public URLs';
	foreach ( array_slice( $context['public_content']['pages'], 0, 10 ) as $page ) {
		$lines[] = '- ' . $page['title'] . ': ' . $page['url'];
	}

	$lines[] = '';
	$lines[] = '## Safe Reads';
	foreach ( (array) $instructions['safe_reads'] as $safe_read ) {
		$lines[] = '- ' . $safe_read;
	}

	return implode( "\n", array_map( 'wp_strip_all_tags', $lines ) ) . "\n";
}

/**
 * Build the downloadable AI assistant export pack.
 *
 * @return array<string,mixed>
 */
function fernlight_companion_ai_assistant_export_pack() {
	$context        = fernlight_companion_ai_site_context();
	$recommendation = fernlight_companion_ai_content_recommendations();

	return array(
		'schema_version'  => '1.0',
		'generated_at'    => current_time( 'mysql' ),
		'product_ladder'  => array(
			'theme'     => __( 'Theme describes the site.', 'fernlight-companion' ),
			'companion' => __( 'Companion reads and recommends.', 'fernlight-companion' ),
			'migration' => __( 'Migration audits and hands off.', 'fernlight-companion' ),
			'pro'       => __( 'Pro creates reviewable drafts.', 'fernlight-companion' ),
		),
		'context'         => $context,
		'readiness'       => fernlight_companion_ai_readiness_report(),
		'patterns'        => isset( $context['patterns'] ) ? $context['patterns'] : array(),
		'guardrails'      => array(
			'boundaries'      => isset( $context['instructions']['boundaries'] ) ? $context['instructions']['boundaries'] : array(),
			'prompt_guidance' => isset( $context['instructions']['prompt_guidance'] ) ? $context['instructions']['prompt_guidance'] : array(),
			'safe_reads'      => isset( $context['instructions']['safe_reads'] ) ? $context['instructions']['safe_reads'] : array(),
			'privacy_posture' => isset( $context['privacy'] ) ? $context['privacy'] : array(),
			'review_policy'   => __( 'Companion is read-only site intelligence. It recommends, validates, and exports context; Pro owns reviewable draft workflows.', 'fernlight-companion' ),
		),
		'recommendations' => $recommendation,
		'maintenance'     => fernlight_companion_ai_maintenance_report(),
		'prompt_recipes'  => fernlight_companion_ai_prompt_recipes(),
	);
}

/**
 * Build Markdown for the downloadable AI context pack.
 *
 * @return string
 */
function fernlight_companion_ai_context_markdown() {
	$pack    = fernlight_companion_ai_assistant_export_pack();
	$context = $pack['context'];
	$lines   = array(
		'# ' . $context['site']['name'] . ' AI Assistant Export',
		'',
		'Generated: ' . $pack['generated_at'],
		'URL: ' . $context['site']['url'],
		'Description: ' . $context['site']['description'],
		'',
		'## Product Ladder',
	);

	foreach ( $pack['product_ladder'] as $line ) {
		$lines[] = '- ' . $line;
	}

	$lines[] = '';
	$lines[] = '## Versions';
	$lines   = array_merge(
		$lines,
		array(
			'- WordPress: ' . $context['versions']['wordpress'],
			'- PHP: ' . $context['versions']['php'],
			'- Theme: ' . ( $context['versions']['theme'] ? $context['versions']['theme'] : 'not active' ),
			'- Companion: ' . $context['versions']['companion'],
		)
	);

	$lines[] = '';
	$lines[] = '## AI Guardrails';
	foreach ( $pack['guardrails']['boundaries'] as $boundary ) {
		$lines[] = '- ' . $boundary;
	}

	$lines[] = '';
	$lines[] = '## Readiness';
	$lines[] = '- Ready checks: ' . (int) $pack['readiness']['summary']['green'] . '/' . (int) $pack['readiness']['summary']['total'];
	foreach ( $pack['readiness']['checks'] as $check ) {
		$lines[] = '- ' . $check['label'] . ': ' . $check['message'];
	}

	$lines[] = '';
	$lines[] = '## Recommendations';
	if ( ! empty( $pack['recommendations']['recommendations'] ) ) {
		foreach ( array_slice( $pack['recommendations']['recommendations'], 0, 12 ) as $recommendation ) {
			$title   = isset( $recommendation['title'] ) ? $recommendation['title'] : '';
			$action  = isset( $recommendation['action'] ) ? $recommendation['action'] : '';
			$lines[] = '- ' . trim( $title . ': ' . $action, ': ' );
		}
	} elseif ( ! empty( $pack['maintenance']['recommended_next_action'] ) ) {
		$lines[] = '- ' . $pack['maintenance']['recommended_next_action'];
	}

	$lines[] = '';
	$lines[] = '## Patterns';
	$lines[] = 'Pattern count: ' . $context['patterns']['count'];

	foreach ( array_slice( $context['patterns']['items'], 0, 30 ) as $pattern ) {
		$lines[] = '- ' . $pattern['slug'] . ' — ' . $pattern['title'];
	}

	$lines[] = '';
	$lines[] = '## Prompt Recipes';
	foreach ( array_slice( $pack['prompt_recipes'], 0, 8 ) as $recipe ) {
		$lines[] = '- ' . $recipe['title'] . ': ' . $recipe['prompt'];
	}

	$lines[] = '';
	$lines[] = '## Public Pages';
	foreach ( $context['public_content']['pages'] as $page ) {
		$lines[] = '- ' . $page['title'] . ': ' . $page['url'];
	}

	return implode( "\n", array_map( 'wp_strip_all_tags', $lines ) ) . "\n";
}
