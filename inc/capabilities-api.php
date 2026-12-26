<?php
/**
 * REST endpoint: GET /wp-json/fernlight/v1/capabilities
 *
 * Returns machine-readable metadata about every Fernlight block and pattern
 * so AI assistants and MCP clients can discover what the theme can render
 * without browsing WordPress admin.
 *
 * @package fernlight-companion
 */

defined( 'ABSPATH' ) || exit;

/**
 * Register the REST route on rest_api_init.
 */
function fernlight_register_capabilities_route() {
	register_rest_route(
		'fernlight/v1',
		'/capabilities',
		array(
			'methods'             => WP_REST_Server::READABLE,
			'callback'            => 'fernlight_capabilities_response',
			'permission_callback' => '__return_true',
		)
	);

	register_rest_route(
		'fernlight/v1',
		'/perf',
		array(
			'methods'             => WP_REST_Server::READABLE,
			'callback'            => 'fernlight_perf_rest_response',
			'permission_callback' => '__return_true',
		)
	);

	register_rest_route(
		'fernlight/v1',
		'/patterns',
		array(
			'methods'             => WP_REST_Server::READABLE,
			'callback'            => 'fernlight_patterns_rest_response',
			'permission_callback' => '__return_true',
			'args'                => array(
				'intent'  => array(
					'type'              => 'string',
					'sanitize_callback' => 'sanitize_text_field',
				),
				'purpose' => array(
					'type'              => 'string',
					'sanitize_callback' => 'sanitize_text_field',
				),
				'limit'   => array(
					'type'              => 'integer',
					'sanitize_callback' => 'absint',
				),
			),
		)
	);

	register_rest_route(
		'fernlight/v1',
		'/tokens',
		array(
			'methods'             => WP_REST_Server::READABLE,
			'callback'            => 'fernlight_tokens_rest_response',
			'permission_callback' => '__return_true',
		)
	);

	register_rest_route(
		'fernlight/v1',
		'/type',
		array(
			'methods'             => WP_REST_Server::READABLE,
			'callback'            => 'fernlight_type_rest_response',
			'permission_callback' => '__return_true',
		)
	);

	register_rest_route(
		'fernlight/v1',
		'/design-system',
		array(
			'methods'             => WP_REST_Server::READABLE,
			'callback'            => 'fernlight_design_system_rest_response',
			'permission_callback' => '__return_true',
		)
	);
}
add_action( 'rest_api_init', 'fernlight_register_capabilities_route' );

/**
 * Register Fernlight's Abilities API category when available.
 *
 * Sites without the Abilities API keep using the REST discovery endpoint above.
 */
function fernlight_register_ability_category() {
	if ( ! function_exists( 'wp_register_ability_category' ) ) {
		return;
	}

	wp_register_ability_category(
		'fernlight-content',
		array(
			'label'       => __( 'Fernlight Content', 'fernlight-companion' ),
			'description' => __( 'Abilities for discovering Fernlight patterns, composing editorial page recipes, and reading Fernlight diagnostics.', 'fernlight-companion' ),
		)
	);
}
add_action( 'wp_abilities_api_categories_init', 'fernlight_register_ability_category' );

/**
 * Register Fernlight abilities when WordPress exposes the Abilities API.
 */
function fernlight_register_abilities() {
	if ( ! function_exists( 'wp_register_ability' ) ) {
		return;
	}

	wp_register_ability(
		'fernlight/list-patterns',
		array(
			'label'               => __( 'List Fernlight Patterns', 'fernlight-companion' ),
			'description'         => __( 'Returns Fernlight block patterns, optionally filtered by editorial intent, purpose, or keyword.', 'fernlight-companion' ),
			'category'            => 'fernlight-content',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'intent'  => array(
						'type'        => 'string',
						'description' => __( 'Natural-language intent, such as newsletter signup, about page, featured posts, or topic tiles.', 'fernlight-companion' ),
					),
					'purpose' => array(
						'type'        => 'string',
						'description' => __( 'Optional page purpose or section type to match against pattern titles, descriptions, keywords, and categories.', 'fernlight-companion' ),
					),
					'limit'   => array(
						'type'        => 'integer',
						'description' => __( 'Maximum number of patterns to return.', 'fernlight-companion' ),
						'minimum'     => 1,
						'maximum'     => 25,
						'default'     => 12,
					),
				),
				'additionalProperties' => false,
			),
			'output_schema'       => fernlight_ability_patterns_output_schema(),
			'execute_callback'    => 'fernlight_ability_list_patterns',
			'permission_callback' => '__return_true',
			'meta'                => function_exists( 'fernlight_companion_ai_ability_meta' ) ? fernlight_companion_ai_ability_meta( 'fernlight/list-patterns' ) : array( 'show_in_rest' => true ),
		)
	);

	wp_register_ability(
		'fernlight/compose-page',
		array(
			'label'               => __( 'Compose Fernlight Page', 'fernlight-companion' ),
			'description'         => __( 'Returns a page assembly recipe made from Fernlight patterns and core pattern references. It does not create or modify content.', 'fernlight-companion' ),
			'category'            => 'fernlight-content',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'page_type' => array(
						'type'        => 'string',
						'description' => __( 'The editorial page type to compose.', 'fernlight-companion' ),
						'enum'        => array( 'home', 'about', 'resources', 'start-here', 'essay-index', 'newsletter', 'landing' ),
						'default'     => 'home',
					),
					'audience'  => array(
						'type'        => 'string',
						'description' => __( 'Optional audience description for the page.', 'fernlight-companion' ),
					),
					'goal'      => array(
						'type'        => 'string',
						'description' => __( 'Optional page goal, such as introduce the writer, grow subscribers, or surface essays.', 'fernlight-companion' ),
					),
					'tone'      => array(
						'type'        => 'string',
						'description' => __( 'Optional tone guidance.', 'fernlight-companion' ),
					),
					'slot_copy' => array(
						'type'                 => 'object',
						'description'          => __( 'Optional slot-key to copy map. Returned as reviewable block markup; not saved.', 'fernlight-companion' ),
						'additionalProperties' => array( 'type' => 'string' ),
					),
				),
				'additionalProperties' => false,
			),
			'output_schema'       => fernlight_ability_compose_output_schema(),
			'execute_callback'    => 'fernlight_ability_compose_page',
			'permission_callback' => function () {
				return current_user_can( 'edit_posts' );
			},
			'meta'                => function_exists( 'fernlight_companion_ai_ability_meta' ) ? fernlight_companion_ai_ability_meta( 'fernlight/compose-page' ) : array( 'show_in_rest' => true ),
		)
	);

	wp_register_ability(
		'fernlight/get-performance-report',
		array(
			'label'               => __( 'Get Fernlight Performance Report', 'fernlight-companion' ),
			'description'         => __( 'Returns Fernlight theme, companion, asset-size, typography, and dark-mode diagnostics.', 'fernlight-companion' ),
			'category'            => 'fernlight-content',
			'input_schema'        => function_exists( 'fernlight_companion_ai_empty_input_schema' ) ? fernlight_companion_ai_empty_input_schema() : array(
				'type'                 => 'object',
				'properties'           => array(),
				'additionalProperties' => false,
			),
			'output_schema'       => fernlight_ability_perf_output_schema(),
			'execute_callback'    => 'fernlight_get_perf_data',
			'permission_callback' => '__return_true',
			'meta'                => function_exists( 'fernlight_companion_ai_ability_meta' ) ? fernlight_companion_ai_ability_meta( 'fernlight/get-performance-report' ) : array( 'show_in_rest' => true ),
		)
	);

	do_action( 'fernlight_register_pro_abilities' );
}
add_action( 'wp_abilities_api_init', 'fernlight_register_abilities' );

/**
 * Build a lightweight performance snapshot for AI/MCP clients.
 *
 * @return array
 */
function fernlight_get_perf_data() {
	$css_files = defined( 'FERNLIGHT_VERSION' ) ? array(
		'base'       => get_theme_file_path( 'assets/css/post-styles.min.css' ),
		'components' => get_theme_file_path( 'assets/css/components.min.css' ),
		'archive'    => get_theme_file_path( 'assets/css/archive.min.css' ),
		'single'     => get_theme_file_path( 'assets/css/single.min.css' ),
	) : array();
	$css_sizes = array();
	foreach ( $css_files as $key => $path ) {
		$css_sizes[ $key ] = file_exists( $path ) ? filesize( $path ) : 0;
	}
	$css_kb = ! empty( $css_sizes['base'] ) ? round( $css_sizes['base'] / 1024, 1 ) : null;

	$font_files = defined( 'FERNLIGHT_VERSION' ) ? glob( get_theme_file_path( 'assets/fonts/*.woff2' ) ) : array();
	$font_kb    = 0;
	if ( $font_files ) {
		foreach ( $font_files as $f ) {
			$font_kb += filesize( $f );
		}
		$font_kb = round( $font_kb / 1024, 1 );
	}

	return array(
		'theme_version'     => defined( 'FERNLIGHT_VERSION' ) ? FERNLIGHT_VERSION : null,
		'companion_version' => FERNLIGHT_COMPANION_VERSION,
		'wp_meets_minimum'  => version_compare( get_bloginfo( 'version' ), '6.7', '>=' ),
		'php_meets_minimum' => version_compare( PHP_VERSION, '8.0', '>=' ),
		'css_min_kb'        => $css_kb,
		'css_split_kb'      => array(
			'base'        => $css_kb,
			'page'        => ! empty( $css_sizes ) ? round( ( $css_sizes['base'] + $css_sizes['components'] ) / 1024, 1 ) : null,
			'archive'     => ! empty( $css_sizes ) ? round( ( $css_sizes['base'] + $css_sizes['archive'] ) / 1024, 1 ) : null,
			'single_post' => ! empty( $css_sizes ) ? round( ( $css_sizes['base'] + $css_sizes['components'] + $css_sizes['single'] ) / 1024, 1 ) : null,
		),
		'js_front_kb'       => 0,
		'fonts_kb'          => $font_kb > 0 ? $font_kb : null,
		'font_count'        => $font_files ? count( $font_files ) : 0,
		'dark_mode_auto'    => ! (bool) get_option( 'fernlight_disable_dark_mode', 1 ),
	);
}

/**
 * Return a lightweight performance snapshot for AI/MCP clients.
 *
 * @return WP_REST_Response
 */
function fernlight_perf_rest_response() {
	$data = fernlight_get_perf_data();
	if ( function_exists( 'fernlight_companion_ai_with_route_meta' ) ) {
		$data = fernlight_companion_ai_with_route_meta( $data, 'fernlight/get-performance-report' );
	}

	return new WP_REST_Response( $data, 200 );
}

/**
 * Return patterns as a focused headless endpoint.
 *
 * @param WP_REST_Request $request REST request.
 * @return WP_REST_Response
 */
function fernlight_patterns_rest_response( $request ) {
	$data = fernlight_ability_list_patterns(
		array(
			'intent'  => $request->get_param( 'intent' ),
			'purpose' => $request->get_param( 'purpose' ),
			'limit'   => $request->get_param( 'limit' ),
		)
	);
	if ( function_exists( 'fernlight_companion_ai_with_route_meta' ) ) {
		$data = fernlight_companion_ai_with_route_meta( $data, 'fernlight/list-patterns' );
	}

	return new WP_REST_Response( $data, 200 );
}

/**
 * Return live palette and semantic design tokens for headless clients.
 *
 * @return WP_REST_Response
 */
function fernlight_tokens_rest_response() {
	return new WP_REST_Response( fernlight_headless_tokens(), 200 );
}

/**
 * Return typography and layout settings for headless clients.
 *
 * @return WP_REST_Response
 */
function fernlight_type_rest_response() {
	return new WP_REST_Response( fernlight_headless_type(), 200 );
}

/**
 * Build and return the capabilities payload.
 *
 * @return WP_REST_Response
 */
function fernlight_capabilities_response() {
	$blocks    = fernlight_capabilities_blocks();
	$patterns  = fernlight_capabilities_patterns();
	$abilities = fernlight_capabilities_abilities();

	$data = array(
		'version'         => FERNLIGHT_COMPANION_VERSION,
		'theme'           => defined( 'FERNLIGHT_VERSION' ) ? FERNLIGHT_VERSION : null,
		'edition'         => function_exists( 'fernlight_companion_ai_stack_editions' ) ? fernlight_companion_ai_stack_editions() : array(),
		'active_features' => function_exists( 'fernlight_companion_ai_active_features' ) ? fernlight_companion_ai_active_features() : array(),
		'surfaces'        => function_exists( 'fernlight_companion_ai_stack_surfaces' ) ? fernlight_companion_ai_stack_surfaces() : array(),
		'features'        => function_exists( 'fernlight_companion_ai_stack_features' ) ? fernlight_companion_ai_stack_features() : array(),
		'write_workflows' => function_exists( 'fernlight_companion_ai_write_workflows' ) ? fernlight_companion_ai_write_workflows() : array(),
		'blocks'          => $blocks,
		'patterns'        => $patterns,
		'headless'        => array(
			'manifest'                => '/wp-json/fernlight/v1/manifest',
			'patterns'                => '/wp-json/fernlight/v1/patterns',
			'tokens'                  => '/wp-json/fernlight/v1/tokens',
			'type'                    => '/wp-json/fernlight/v1/type',
			'perf'                    => '/wp-json/fernlight/v1/perf',
			'ai_context'              => '/wp-json/fernlight/v1/ai/context',
			'ai_readiness'            => '/wp-json/fernlight/v1/ai/readiness',
			'recommend_patterns'      => '/wp-json/fernlight/v1/recommend-patterns',
			'content_inventory'       => '/wp-json/fernlight/v1/ai/content-inventory',
			'prompt_recipes'          => '/wp-json/fernlight/v1/ai/prompt-recipes',
			'maintenance'             => '/wp-json/fernlight/v1/ai/maintenance',
			'content_recommendations' => '/wp-json/fernlight/v1/ai/content-recommendations',
			'draft_slot_copy'         => '/wp-json/fernlight/v1/ai/draft-slot-copy',
			'validate_page'           => '/wp-json/fernlight/v1/ai/validate-page',
			'internal_links'          => '/wp-json/fernlight/v1/ai/internal-links',
			'wire_cta'                => '/wp-json/fernlight/v1/ai/wire-cta',
			'content_performance'     => '/wp-json/fernlight/v1/ai/content-performance',
			'style_variations'        => '/wp-json/fernlight/v1/ai/style-variations',
			'recommend_style'         => '/wp-json/fernlight/v1/ai/recommend-style',
		),
		'abilities'       => $abilities,
	);

	return new WP_REST_Response( $data, 200 );
}

/**
 * Expose the theme's AI/MCP Abilities surface.
 *
 * Returns a structured description of what this theme/plugin combination
 * can do: content creation abilities, layout abilities, and available tools.
 * Follows the Abilities API shape when available so AI clients can invoke site
 * capabilities without needing to understand the block internals.
 *
 * @return array
 */
function fernlight_capabilities_abilities() {
	$is_fernlight     = function_exists( 'fernlight_companion_has_supported_fernlight_theme' ) && fernlight_companion_has_supported_fernlight_theme();
	$raw_variations   = ( $is_fernlight && function_exists( 'fernlight_style_variations' ) ) ? fernlight_style_variations() : array();
	$style_variations = array_filter( array_map( 'sanitize_key', (array) $raw_variations ) );
	$variation_help   = ! empty( $style_variations )
		? sprintf(
			/* translators: %s: comma-separated style variation slugs */
			__( 'One of: %s.', 'fernlight-companion' ),
			implode( ', ', $style_variations )
		)
		: __( 'No style variations found.', 'fernlight-companion' );

	$abilities = array(
		'schemaVersion' => '1.0',
		'wordpress'     => array(
			'abilities_api' => function_exists( 'wp_register_ability' ),
			'note'          => __( 'When the WordPress Abilities API is available, Fernlight also registers real entries under the fernlight/* namespace.', 'fernlight-companion' ),
		),
		'content'       => array(
			array(
				'ability'     => 'fernlight/list-patterns',
				'description' => __( 'Return registered Fernlight block patterns by editorial intent or purpose.', 'fernlight-companion' ),
				'parameters'  => array(
					'intent'  => __( 'Optional natural-language pattern intent.', 'fernlight-companion' ),
					'purpose' => __( 'Optional section or page purpose.', 'fernlight-companion' ),
					'limit'   => __( 'Maximum results, 1-25.', 'fernlight-companion' ),
				),
			),
			array(
				'ability'     => 'fernlight/compose-page',
				'description' => __( 'Return a page recipe assembled from Fernlight pattern references. Does not create content.', 'fernlight-companion' ),
				'parameters'  => array(
					'page_type' => __( 'home, about, resources, start-here, essay-index, newsletter, or landing.', 'fernlight-companion' ),
					'audience'  => __( 'Optional audience description.', 'fernlight-companion' ),
					'goal'      => __( 'Optional page goal.', 'fernlight-companion' ),
					'tone'      => __( 'Optional tone guidance.', 'fernlight-companion' ),
					'slot_copy' => __( 'Optional slot-key to copy map. Returned in markup only; not saved.', 'fernlight-companion' ),
				),
			),
			array(
				'ability'     => 'fernlight/get-site-context',
				'description' => __( 'Return a local read-only site context pack with theme metadata, patterns, tokens, navigation, public content shape, and AI boundaries.', 'fernlight-companion' ),
				'parameters'  => array(),
			),
			array(
				'ability'     => 'fernlight/recommend-patterns',
				'description' => __( 'Return pattern recommendations for a page type, audience, intent, or goal. Does not create content.', 'fernlight-companion' ),
				'parameters'  => array(
					'intent'    => __( 'Optional natural-language intent.', 'fernlight-companion' ),
					'page_type' => __( 'Optional page type.', 'fernlight-companion' ),
					'audience'  => __( 'Optional audience description.', 'fernlight-companion' ),
					'goal'      => __( 'Optional page goal.', 'fernlight-companion' ),
				),
			),
			array(
				'ability'     => 'fernlight/get-content-recommendations',
				'description' => __( 'Return a prioritized worklist that turns content-inventory flags into recommended actions. Does not create content.', 'fernlight-companion' ),
				'parameters'  => array(
					'post_id' => __( 'Optional target post/page ID.', 'fernlight-companion' ),
					'scope'   => __( 'all or flagged.', 'fernlight-companion' ),
				),
			),
			array(
				'ability'     => 'fernlight/draft-slot-copy',
				'description' => __( 'Return placeholder/scaffold copy for a named slot. Does not insert or save content.', 'fernlight-companion' ),
				'parameters'  => array(
					'page_type' => __( 'Optional page type.', 'fernlight-companion' ),
					'slot'      => __( 'Required slot key.', 'fernlight-companion' ),
					'notes'     => __( 'Optional source notes.', 'fernlight-companion' ),
					'tone'      => __( 'Optional tone guidance.', 'fernlight-companion' ),
				),
			),
			array(
				'ability'     => 'fernlight/validate-page',
				'description' => __( 'Preflight block markup or an existing post for pattern refs, token usage, CTA presence, and simple accessibility flags.', 'fernlight-companion' ),
				'parameters'  => array(
					'post_id'      => __( 'Optional post/page ID.', 'fernlight-companion' ),
					'block_markup' => __( 'Optional block markup to inspect.', 'fernlight-companion' ),
				),
			),
			array(
				'ability'     => 'fernlight/suggest-internal-links',
				'description' => __( 'Suggest source posts/pages that could link to a target item. Does not edit content.', 'fernlight-companion' ),
				'parameters'  => array(
					'post_id' => __( 'Target post/page ID.', 'fernlight-companion' ),
				),
			),
			array(
				'ability'     => 'fernlight/wire-cta',
				'description' => __( 'Recommend newsletter/form references and CTA markup for review. Does not save content.', 'fernlight-companion' ),
				'parameters'  => array(
					'post_id'  => __( 'Optional post/page ID.', 'fernlight-companion' ),
					'cta_slot' => __( 'Optional CTA slot key.', 'fernlight-companion' ),
				),
			),
			array(
				'ability'     => 'insert_pattern',
				'description' => __( 'Legacy descriptor: insert any of the registered Fernlight block patterns by slug.', 'fernlight-companion' ),
				'parameters'  => array(
					'slug' => __( 'A fernlight/* pattern slug from the patterns array in this response.', 'fernlight-companion' ),
				),
			),
		),
		'appearance'    => array(
			array(
				'ability'     => 'fernlight/list-style-variations',
				'description' => __( 'List detected Fernlight style variations and token context. Does not apply a style.', 'fernlight-companion' ),
				'endpoint'    => array(
					'method' => 'GET',
					'path'   => '/wp-json/fernlight/v1/ai/style-variations',
					'note'   => __( 'Public read-only endpoint.', 'fernlight-companion' ),
				),
			),
			array(
				'ability'     => 'fernlight/recommend-style',
				'description' => __( 'Recommend a style variation for a goal, audience, or tone. Does not apply a style.', 'fernlight-companion' ),
				'endpoint'    => array(
					'method' => 'GET',
					'path'   => '/wp-json/fernlight/v1/ai/recommend-style',
					'note'   => __( 'Public read-only endpoint.', 'fernlight-companion' ),
				),
			),
			array(
				'ability'     => 'apply_style_variation',
				'description' => __( 'Switch the active global style variation for the whole site.', 'fernlight-companion' ),
				'parameters'  => array(
					'variation' => $variation_help,
				),
				'endpoint'    => array(
					'method' => 'POST',
					'path'   => '/wp-json/fernlight/v1/style-variation',
					'note'   => __( 'Requires authentication (manage_options). Also available via the one-click swatch UI in Appearance → Fernlight.', 'fernlight-companion' ),
				),
			),
		),
		'diagnostics'   => array(
			array(
				'ability'     => 'fernlight/get-performance-report',
				'description' => __( 'Retrieve live asset sizes, environment versions, and cache status.', 'fernlight-companion' ),
				'endpoint'    => array(
					'method' => 'GET',
					'path'   => '/wp-json/fernlight/v1/perf',
					'note'   => __( 'Public endpoint — no authentication required.', 'fernlight-companion' ),
				),
			),
			array(
				'ability'     => 'fernlight/get-site-maintenance-report',
				'description' => __( 'Retrieve local setup, performance, content inventory, pattern usage, and AI-readiness signals. Does not edit content.', 'fernlight-companion' ),
				'endpoint'    => array(
					'method' => 'GET',
					'path'   => '/wp-json/fernlight/v1/ai/maintenance',
					'note'   => __( 'Requires an authenticated editor.', 'fernlight-companion' ),
				),
			),
			array(
				'ability'     => 'fernlight/get-content-performance',
				'description' => __( 'Retrieve content inventory ranked by local analytics signals when available. Does not call external analytics APIs.', 'fernlight-companion' ),
				'endpoint'    => array(
					'method' => 'GET',
					'path'   => '/wp-json/fernlight/v1/ai/content-performance',
					'note'   => __( 'Requires manage_options (site administration).', 'fernlight-companion' ),
				),
			),
		),
	);

	return function_exists( 'fernlight_companion_ai_enrich_ability_groups' ) ? fernlight_companion_ai_enrich_ability_groups( $abilities ) : $abilities;
}

/**
 * Collect registered Fernlight blocks from the block registry.
 *
 * @return array[]
 */
function fernlight_capabilities_blocks() {
	$registry = WP_Block_Type_Registry::get_instance();
	$out      = array();

	foreach ( $registry->get_all_registered() as $name => $block ) {
		if ( 0 !== strpos( $name, 'fernlight/' ) ) {
			continue;
		}

		$out[] = array(
			'name'        => $name,
			'title'       => isset( $block->title ) ? $block->title : '',
			'description' => isset( $block->description ) ? $block->description : '',
			'keywords'    => isset( $block->keywords ) ? $block->keywords : array(),
			'category'    => isset( $block->category ) ? $block->category : '',
			'attributes'  => isset( $block->attributes ) ? array_keys( (array) $block->attributes ) : array(),
			'example'     => isset( $block->example ) ? $block->example : null,
		);
	}

	return $out;
}

/**
 * Collect registered block patterns whose slug starts with fernlight/.
 * Falls back to WP_Block_Patterns_Registry if available.
 *
 * @return array[]
 */
function fernlight_capabilities_patterns() {
	if ( ! class_exists( 'WP_Block_Patterns_Registry' ) ) {
		return array();
	}

	$registry = WP_Block_Patterns_Registry::get_instance();
	$out      = array();

	foreach ( $registry->get_all_registered() as $pattern ) {
		$slug = isset( $pattern['slug'] ) ? $pattern['slug'] : '';

		if ( 0 !== strpos( $slug, 'fernlight/' ) ) {
			continue;
		}

		$item = array(
			'slug'        => $slug,
			'title'       => isset( $pattern['title'] ) ? $pattern['title'] : '',
			'description' => isset( $pattern['description'] ) ? $pattern['description'] : '',
			'keywords'    => isset( $pattern['keywords'] ) ? $pattern['keywords'] : array(),
			'categories'  => isset( $pattern['categories'] ) ? $pattern['categories'] : array(),
		);

		$theme_ai = function_exists( 'fernlight_companion_ai_theme_pattern_metadata' ) ? fernlight_companion_ai_theme_pattern_metadata( $slug ) : array();
		if ( ! empty( $theme_ai ) ) {
			$item['ai'] = $theme_ai;
		}

		$ai_intent = fernlight_pattern_ai_intent( $slug );
		if ( ! empty( $ai_intent ) ) {
			if ( empty( $item['ai'] ) ) {
				$item['ai'] = array();
			}

			$item['ai'] = array_merge( $ai_intent, $item['ai'] );
		}

		$ai_slots = fernlight_pattern_ai_slots( $slug );
		if ( ! empty( $ai_slots ) ) {
			if ( empty( $item['ai'] ) ) {
				$item['ai'] = array();
			}

			$item['ai']['binding_intent'] = 'slot_metadata_only';
			$item['ai']['slot_details']   = $ai_slots;
			if ( empty( $item['ai']['slots'] ) ) {
				$item['ai']['slots'] = $ai_slots;
			}
		}

		$out[] = $item;
	}

	return $out;
}

/**
 * Return non-steering AI hints for selected Fernlight patterns.
 *
 * @param string $slug Pattern slug.
 * @return array
 */
function fernlight_pattern_ai_intent( $slug ) {
	$map = array(
		'fernlight/section-authoring-prompts' => array(
			'role'               => 'imagination_support',
			'use_when'           => __( 'The author needs questions that open the page without writing the page for them.', 'fernlight-companion' ),
			'human_input_needed' => __( 'The lived detail, central question, and what the author wants to leave unresolved.', 'fernlight-companion' ),
			'avoid'              => __( 'Do not convert the prompts into generic marketing copy or productivity advice.', 'fernlight-companion' ),
			'pairs_well_with'    => array( 'fernlight/field-notes-page', 'fernlight/section-open-questions', 'fernlight/section-reading-paths' ),
		),
		'fernlight/section-open-questions'    => array(
			'role'               => 'inquiry',
			'use_when'           => __( 'A page should make room for unfinished thought, research threads, or questions in public.', 'fernlight-companion' ),
			'human_input_needed' => __( 'The questions the author is actually carrying.', 'fernlight-companion' ),
			'avoid'              => __( 'Do not force closure, answers, or a single recommendation.', 'fernlight-companion' ),
			'pairs_well_with'    => array( 'fernlight/section-authoring-prompts', 'fernlight/project-index-page', 'fernlight/post-reflection-prompts' ),
		),
		'fernlight/field-notes-page'          => array(
			'role'               => 'notebook_page',
			'use_when'           => __( 'The author wants a place for observations, fragments, and source material before they become polished essays.', 'fernlight-companion' ),
			'human_input_needed' => __( 'Specific observations, readings, places, and phrases from the author.', 'fernlight-companion' ),
			'avoid'              => __( 'Do not make the notes sound finished or overly framed.', 'fernlight-companion' ),
			'pairs_well_with'    => array( 'fernlight/section-open-questions', 'fernlight/post-aside-note', 'fernlight/section-reading-paths' ),
		),
		'fernlight/project-index-page'        => array(
			'role'               => 'orientation',
			'use_when'           => __( 'A site needs a gentle index for projects, series, bodies of work, or recurring research threads.', 'fernlight-companion' ),
			'human_input_needed' => __( 'The author’s own project names, statuses, and why each thread matters.', 'fernlight-companion' ),
			'avoid'              => __( 'Do not turn the index into a sales portfolio unless the author asks for that.', 'fernlight-companion' ),
			'pairs_well_with'    => array( 'fernlight/section-featured-series', 'fernlight/section-resource-cards', 'fernlight/section-open-questions' ),
		),
		'fernlight/post-reflection-prompts'   => array(
			'role'               => 'reader_reflection',
			'use_when'           => __( 'A long post should end by inviting reflection rather than demanding action.', 'fernlight-companion' ),
			'human_input_needed' => __( 'The emotional or practical question the essay leaves behind.', 'fernlight-companion' ),
			'avoid'              => __( 'Do not make the prompts feel like homework or a hard CTA.', 'fernlight-companion' ),
			'pairs_well_with'    => array( 'fernlight/post-aside-note', 'fernlight/wow-key-takeaways', 'fernlight/post-continue-cta' ),
		),
		'fernlight/section-reading-paths'     => array(
			'role'               => 'reader_choice',
			'use_when'           => __( 'A page should offer several ways in without deciding the reader’s route for them.', 'fernlight-companion' ),
			'human_input_needed' => __( 'The real paths readers might choose, named in the author’s language.', 'fernlight-companion' ),
			'avoid'              => __( 'Do not rank the paths as better or more correct unless the author chooses to.', 'fernlight-companion' ),
			'pairs_well_with'    => array( 'fernlight/wow-topic-tiles', 'fernlight/reading-list-page', 'fernlight/project-index-page' ),
		),
	);

	return isset( $map[ $slug ] ) ? $map[ $slug ] : array();
}

/**
 * Return editable human-input slots for selected Fernlight patterns.
 *
 * These are metadata hints for AI/headless clients. They do not bind or
 * generate content automatically; they name the places where the user should
 * bring their own language, evidence, and taste.
 *
 * @param string $slug Pattern slug.
 * @return array
 */
function fernlight_pattern_ai_slots( $slug ) {
	$map = array(
		'fernlight/wow-hero-cover'            => array(
			fernlight_pattern_ai_slot( 'site_promise', __( 'Site promise', 'fernlight-companion' ), __( 'The short, specific reason this site exists for the reader.', 'fernlight-companion' ), 'core/heading', true, __( 'Generic positioning or borrowed tagline language.', 'fernlight-companion' ) ),
			fernlight_pattern_ai_slot( 'reader_invitation', __( 'Reader invitation', 'fernlight-companion' ), __( 'A gentle invitation that helps the reader decide whether to keep going.', 'fernlight-companion' ), 'core/paragraph', true, __( 'Urgency, hype, or funnel copy.', 'fernlight-companion' ) ),
			fernlight_pattern_ai_slot( 'primary_path', __( 'Primary path', 'fernlight-companion' ), __( 'The first route the author wants to offer, such as essays, notes, projects, or newsletter.', 'fernlight-companion' ), 'core/buttons', false, __( 'Too many equal calls to action.', 'fernlight-companion' ) ),
		),
		'fernlight/newsletter-hub-page'       => array(
			fernlight_pattern_ai_slot( 'reader_promise', __( 'Reader promise', 'fernlight-companion' ), __( 'The real value a subscriber receives, written in the author’s language.', 'fernlight-companion' ), 'core/heading', true, __( 'Generic newsletter growth copy.', 'fernlight-companion' ) ),
			fernlight_pattern_ai_slot( 'cadence', __( 'Cadence', 'fernlight-companion' ), __( 'How often the author expects to send, including uncertainty if the rhythm is intentionally loose.', 'fernlight-companion' ), 'core/paragraph', false, __( 'Overpromising a schedule the author will not keep.', 'fernlight-companion' ) ),
			fernlight_pattern_ai_slot( 'sample_value', __( 'Sample value', 'fernlight-companion' ), __( 'A concrete example of what may appear in the letter.', 'fernlight-companion' ), 'core/list', false, __( 'Vague benefits that could describe any newsletter.', 'fernlight-companion' ) ),
			fernlight_pattern_ai_slot( 'signup_method', __( 'Signup method', 'fernlight-companion' ), __( 'The actual form, shortcode, embed, or link the site owner wants to use.', 'fernlight-companion' ), 'core/group', true, __( 'Invented provider names or placeholder forms.', 'fernlight-companion' ) ),
		),
		'fernlight/field-notes-page'          => array(
			fernlight_pattern_ai_slot( 'observed_detail', __( 'Observed detail', 'fernlight-companion' ), __( 'Specific observations, phrases, scenes, or fragments gathered by the author.', 'fernlight-companion' ), 'core/paragraph', true, __( 'Polished conclusions before the author has reached them.', 'fernlight-companion' ) ),
			fernlight_pattern_ai_slot( 'source_material', __( 'Source material', 'fernlight-companion' ), __( 'Books, links, artifacts, conversations, or places that shaped the note.', 'fernlight-companion' ), 'core/list', false, __( 'Unsourced authority or invented references.', 'fernlight-companion' ) ),
			fernlight_pattern_ai_slot( 'open_question', __( 'Open question', 'fernlight-companion' ), __( 'The unresolved question that keeps the note alive.', 'fernlight-companion' ), 'core/heading', false, __( 'Premature advice or a forced takeaway.', 'fernlight-companion' ) ),
		),
		'fernlight/project-index-page'        => array(
			fernlight_pattern_ai_slot( 'project_names', __( 'Project names', 'fernlight-companion' ), __( 'The author’s own names for projects, series, or research threads.', 'fernlight-companion' ), 'core/heading', true, __( 'Portfolio categories that flatten the work.', 'fernlight-companion' ) ),
			fernlight_pattern_ai_slot( 'project_status', __( 'Project status', 'fernlight-companion' ), __( 'A clear status such as active, paused, archive, draft, or returning soon.', 'fernlight-companion' ), 'core/paragraph', false, __( 'False certainty about unfinished work.', 'fernlight-companion' ) ),
			fernlight_pattern_ai_slot( 'why_it_matters', __( 'Why it matters', 'fernlight-companion' ), __( 'A short reason this thread matters to the author or reader.', 'fernlight-companion' ), 'core/paragraph', true, __( 'Sales-case language unless the author asks for it.', 'fernlight-companion' ) ),
		),
		'fernlight/section-authoring-prompts' => array(
			fernlight_pattern_ai_slot( 'central_question', __( 'Central question', 'fernlight-companion' ), __( 'The question the author wants to sit with, not necessarily answer.', 'fernlight-companion' ), 'core/heading', true, __( 'A tidy thesis disguised as a question.', 'fernlight-companion' ) ),
			fernlight_pattern_ai_slot( 'lived_detail', __( 'Lived detail', 'fernlight-companion' ), __( 'The real scene, memory, phrase, or tension that makes the prompt personal.', 'fernlight-companion' ), 'core/paragraph', true, __( 'Abstract prompts with no texture.', 'fernlight-companion' ) ),
			fernlight_pattern_ai_slot( 'open_decision', __( 'Open decision', 'fernlight-companion' ), __( 'What the author has not decided yet and wants to leave possible.', 'fernlight-companion' ), 'core/list', false, __( 'Closing the inquiry too soon.', 'fernlight-companion' ) ),
		),
		'fernlight/section-reading-paths'     => array(
			fernlight_pattern_ai_slot( 'path_names', __( 'Path names', 'fernlight-companion' ), __( 'Reader-facing names for the available routes through the site.', 'fernlight-companion' ), 'core/heading', true, __( 'Ranking routes as better or more correct.', 'fernlight-companion' ) ),
			fernlight_pattern_ai_slot( 'reader_needs', __( 'Reader needs', 'fernlight-companion' ), __( 'The situation, curiosity, or problem each path serves.', 'fernlight-companion' ), 'core/paragraph', true, __( 'Prescribing a single path for every reader.', 'fernlight-companion' ) ),
			fernlight_pattern_ai_slot( 'next_steps', __( 'Next steps', 'fernlight-companion' ), __( 'The actual page, archive, post, or topic each path should lead toward.', 'fernlight-companion' ), 'core/buttons', false, __( 'Dead-end labels with no destination.', 'fernlight-companion' ) ),
		),
	);

	return isset( $map[ $slug ] ) ? $map[ $slug ] : array();
}

/**
 * Build one AI slot descriptor.
 *
 * @param string $name Slot key.
 * @param string $label Human label.
 * @param string $purpose Human-input purpose.
 * @param string $block_hint Suggested block family.
 * @param bool   $required Whether the slot should be filled.
 * @param string $avoid What assistants should avoid.
 * @return array
 */
function fernlight_pattern_ai_slot( $name, $label, $purpose, $block_hint, $required, $avoid ) {
	return array(
		'name'       => $name,
		'label'      => $label,
		'purpose'    => $purpose,
		'block_hint' => $block_hint,
		'required'   => (bool) $required,
		'avoid'      => $avoid,
	);
}

/**
 * Build live token data from merged Global Styles.
 *
 * @return array
 */
function fernlight_headless_tokens() {
	$palette = wp_get_global_settings( array( 'color', 'palette' ) );
	$colors  = fernlight_flatten_global_styles_list( $palette );

	$out = array(
		'theme_version' => defined( 'FERNLIGHT_VERSION' ) ? FERNLIGHT_VERSION : null,
		'palette'       => array(),
		'semantic'      => array(
			'text'    => array(
				'primary'   => 'var(--wp--preset--color--contrast)',
				'secondary' => 'var(--text-secondary)',
				'muted'     => 'var(--text-muted)',
				'invert'    => 'var(--wp--preset--color--on-invert)',
			),
			'surface' => array(
				'page'    => 'var(--surface-page)',
				'card'    => 'var(--surface-card)',
				'section' => 'var(--surface-section)',
				'subtle'  => 'var(--surface-subtle)',
				'invert'  => 'var(--wp--preset--color--invert)',
			),
			'border'  => array(
				'subtle' => 'var(--border-subtle)',
				'strong' => 'var(--border-strong)',
			),
		),
		'intent'        => fernlight_theme_json_custom_value( array( 'designIntent', 'semanticTokens' ) ),
	);

	foreach ( $colors as $swatch ) {
		if ( empty( $swatch['slug'] ) || empty( $swatch['color'] ) ) {
			continue;
		}

		$out['palette'][ $swatch['slug'] ] = array(
			'name'  => isset( $swatch['name'] ) ? $swatch['name'] : $swatch['slug'],
			'value' => $swatch['color'],
			'css'   => 'var(--wp--preset--color--' . $swatch['slug'] . ')',
		);
	}

	return $out;
}

/**
 * Build live typography and layout data from merged Global Styles.
 *
 * @return array
 */
function fernlight_headless_type() {
	return array(
		'theme_version'  => defined( 'FERNLIGHT_VERSION' ) ? FERNLIGHT_VERSION : null,
		'font_families'  => fernlight_flatten_global_styles_list( wp_get_global_settings( array( 'typography', 'fontFamilies' ) ) ),
		'font_sizes'     => fernlight_flatten_global_styles_list( wp_get_global_settings( array( 'typography', 'fontSizes' ) ) ),
		'spacing'        => fernlight_flatten_global_styles_list( wp_get_global_settings( array( 'spacing', 'spacingSizes' ) ) ),
		'layout'         => wp_get_global_settings( array( 'layout' ) ),
		'spacing_intent' => fernlight_theme_json_custom_value( array( 'designIntent', 'spacingSystem' ) ),
		'sections'       => fernlight_theme_json_custom_value( array( 'designIntent', 'sectionConventions' ) ),
		'intent'         => fernlight_theme_json_custom_value( array( 'designIntent', 'typographyPrinciples' ) ),
		'system'         => fernlight_theme_json_custom_value( array( 'designIntent', 'typographySystem' ) ),
		'heading_policy' => array(
			'theme_owns_h1'      => true,
			'author_start_level' => 2,
			'note'               => __( 'Fernlight templates own the page/post H1; body content should usually begin at H2 unless the template has been customized.', 'fernlight-companion' ),
		),
	);
}

/**
 * Return a single design-system reference for agents and headless clients.
 *
 * @return array
 */
function fernlight_headless_design_system() {
	$type         = fernlight_headless_type();
	$tokens       = fernlight_headless_tokens();
	$descriptions = function_exists( 'fernlight_design_token_descriptions' ) ? fernlight_design_token_descriptions() : array();

	return array(
		'theme_version'       => defined( 'FERNLIGHT_VERSION' ) ? FERNLIGHT_VERSION : null,
		'tokens'              => $tokens,
		'type'                => $type,
		'token_descriptions'  => $descriptions,
		'button_styles'       => array(
			'fern-primary'       => __( 'Filled pill button for primary actions.', 'fernlight-companion' ),
			'fern-outline-light' => __( 'Light outline button for dark or inverted surfaces.', 'fernlight-companion' ),
			'fern-outline-dark'  => __( 'Dark outline button for light surfaces.', 'fernlight-companion' ),
			'fern-ghost'         => __( 'Text-link button for quieter navigation and secondary actions.', 'fernlight-companion' ),
		),
		'group_styles'        => array(
			'fern-invert-section' => __( 'Dark editorial band with safe on-invert text pairing.', 'fernlight-companion' ),
			'fern-wide-section'   => __( 'Wide editorial section for 1140px layouts beyond the default reading measure.', 'fernlight-companion' ),
		),
		'section_conventions' => ! empty( $type['sections'] ) ? $type['sections'] : array(
			'defaultContentSize' => '720px',
			'wideContentSize'    => '1140px',
			'fullWidthBand'      => __( 'Use alignfull groups with generous vertical spacing and constrained inner content.', 'fernlight-companion' ),
		),
		'heading_policy'      => $type['heading_policy'],
		'review_policy'       => __( 'Read-only design reference. Use native block editor controls, tokens, and registered block styles for implementation.', 'fernlight-companion' ),
	);
}

/**
 * REST callback for the design-system reference.
 *
 * @return WP_REST_Response
 */
function fernlight_design_system_rest_response() {
	return new WP_REST_Response( fernlight_headless_design_system(), 200 );
}

/**
 * Return a flat theme/custom/default list from a Global Styles setting.
 *
 * @param array $setting Global Styles setting.
 * @return array
 */
function fernlight_flatten_global_styles_list( $setting ) {
	if ( ! is_array( $setting ) ) {
		return array();
	}

	foreach ( array( 'custom', 'theme', 'default' ) as $key ) {
		if ( ! empty( $setting[ $key ] ) && is_array( $setting[ $key ] ) ) {
			return array_values( $setting[ $key ] );
		}
	}

	return array();
}

/**
 * Read a custom value from the active theme.json file.
 *
 * @param string[] $path Path inside settings.custom.
 * @return mixed|null
 */
function fernlight_theme_json_custom_value( $path ) {
	$file = defined( 'FERNLIGHT_VERSION' ) ? get_theme_file_path( 'theme.json' ) : '';
	if ( ! $file || ! file_exists( $file ) ) {
		return null;
	}

	$data = wp_json_file_decode( $file, array( 'associative' => true ) );
	if ( ! is_array( $data ) || empty( $data['settings']['custom'] ) ) {
		return null;
	}

	$value = $data['settings']['custom'];
	foreach ( $path as $key ) {
		if ( ! is_array( $value ) || ! array_key_exists( $key, $value ) ) {
			return null;
		}
		$value = $value[ $key ];
	}

	return $value;
}

/**
 * Execute the list-patterns ability.
 *
 * @param array $input Ability input.
 * @return array
 */
function fernlight_ability_list_patterns( $input = array() ) {
	$input    = is_array( $input ) ? $input : array();
	$intent   = isset( $input['intent'] ) ? sanitize_text_field( $input['intent'] ) : '';
	$purpose  = isset( $input['purpose'] ) ? sanitize_text_field( $input['purpose'] ) : '';
	$limit    = isset( $input['limit'] ) ? absint( $input['limit'] ) : 12;
	$limit    = max( 1, min( 25, $limit ) );
	$query    = trim( $intent . ' ' . $purpose );
	$patterns = fernlight_capabilities_patterns();

	if ( '' !== $query ) {
		$patterns = fernlight_filter_patterns_by_query( $patterns, $query );
	}

	return array(
		'query'    => $query,
		'count'    => count( $patterns ),
		'patterns' => array_slice( $patterns, 0, $limit ),
	);
}

/**
 * Execute the compose-page ability.
 *
 * @param array $input Ability input.
 * @return array
 */
function fernlight_ability_compose_page( $input = array() ) {
	$input     = is_array( $input ) ? $input : array();
	$page_type = isset( $input['page_type'] ) ? sanitize_key( $input['page_type'] ) : 'home';
	$recipes   = fernlight_page_recipes();

	if ( ! isset( $recipes[ $page_type ] ) ) {
		$page_type = 'home';
	}

	$recipe        = $recipes[ $page_type ];
	$pattern_slugs = array_values(
		array_filter(
			$recipe['pattern_slugs'],
			static function ( $slug ) {
				return is_string( $slug ) && '' !== $slug;
			}
		)
	);
	$slot_copy     = fernlight_sanitize_slot_copy_input( isset( $input['slot_copy'] ) ? $input['slot_copy'] : array() );
	$block_markup  = fernlight_pattern_reference_markup( $pattern_slugs );
	if ( ! empty( $slot_copy ) ) {
		$block_markup .= "\n\n" . fernlight_slot_copy_block_markup( $slot_copy );
	}

	return array(
		'page_type'        => $page_type,
		'title'            => $recipe['title'],
		'summary'          => $recipe['summary'],
		'pattern_slugs'    => $pattern_slugs,
		'pattern_refs'     => function_exists( 'fernlight_companion_ai_pattern_refs_from_markup' ) ? fernlight_companion_ai_pattern_refs_from_markup( fernlight_pattern_reference_markup( $pattern_slugs ) ) : array(),
		'block_markup'     => $block_markup,
		'slot_copy'        => $slot_copy,
		'existing_matches' => fernlight_existing_page_recipe_matches( $pattern_slugs ),
		'guidance'         => array(
			'audience' => isset( $input['audience'] ) ? sanitize_text_field( $input['audience'] ) : '',
			'goal'     => isset( $input['goal'] ) ? sanitize_text_field( $input['goal'] ) : '',
			'tone'     => isset( $input['tone'] ) ? sanitize_text_field( $input['tone'] ) : '',
			'notes'    => $recipe['notes'],
		),
		'review_policy'    => __( 'Recipe only. Companion does not create, edit, or publish pages; use Pro for draft-first write workflows.', 'fernlight-companion' ),
	);
}

/**
 * Sanitize slot-copy input for compose-page.
 *
 * @param mixed $slot_copy Raw slot copy.
 * @return array
 */
function fernlight_sanitize_slot_copy_input( $slot_copy ) {
	if ( ! is_array( $slot_copy ) ) {
		return array();
	}

	$clean = array();
	foreach ( $slot_copy as $slot => $copy ) {
		$slot = sanitize_key( $slot );
		$copy = is_scalar( $copy ) ? trim( wp_strip_all_tags( (string) $copy ) ) : '';
		if ( '' === $slot || '' === $copy ) {
			continue;
		}

		$clean[ $slot ] = $copy;
	}

	return $clean;
}

/**
 * Convert slot copy into reviewable block markup.
 *
 * @param array $slot_copy Slot-copy map.
 * @return string
 */
function fernlight_slot_copy_block_markup( $slot_copy ) {
	if ( empty( $slot_copy ) ) {
		return '';
	}

	$blocks = array(
		'<!-- wp:group {"metadata":{"name":"Fernlight slot copy for review"},"layout":{"type":"constrained"}} -->',
		'<div class="wp-block-group">',
		'<!-- wp:heading {"level":2} -->',
		'<h2>' . esc_html__( 'Slot copy for review', 'fernlight-companion' ) . '</h2>',
		'<!-- /wp:heading -->',
	);

	foreach ( $slot_copy as $slot => $copy ) {
		$blocks[] = '<!-- wp:paragraph -->';
		$blocks[] = '<p><strong>' . esc_html( ucwords( str_replace( '_', ' ', $slot ) ) ) . ':</strong> ' . esc_html( $copy ) . '</p>';
		$blocks[] = '<!-- /wp:paragraph -->';
	}

	$blocks[] = '</div>';
	$blocks[] = '<!-- /wp:group -->';

	return implode( "\n", $blocks );
}

/**
 * Find existing pages that appear to match a recipe.
 *
 * @param string[] $pattern_slugs Pattern slugs.
 * @return array[]
 */
function fernlight_existing_page_recipe_matches( $pattern_slugs ) {
	$pages = get_posts(
		array(
			'post_type'              => 'page',
			'post_status'            => array( 'publish', 'draft', 'pending', 'private' ),
			'numberposts'            => 40,
			'no_found_rows'          => true,
			'update_post_meta_cache' => false,
			'update_post_term_cache' => false,
		)
	);
	$out   = array();

	foreach ( $pages as $page ) {
		if ( ! current_user_can( 'edit_post', $page->ID ) ) {
			continue;
		}
		$matches = 0;
		foreach ( $pattern_slugs as $slug ) {
			$encoded_slug = str_replace( '/', '\\/', $slug );
			if ( false !== strpos( $page->post_content, '"slug":"' . $slug . '"' ) || false !== strpos( $page->post_content, '"slug":"' . $encoded_slug . '"' ) ) {
				++$matches;
			}
		}

		if ( $matches < 1 ) {
			continue;
		}

		$out[] = array(
			'post_id'       => (int) $page->ID,
			'title'         => get_the_title( $page ),
			'status'        => $page->post_status,
			'matching_refs' => $matches,
			'edit_url'      => get_edit_post_link( $page->ID, 'raw' ),
		);
	}

	return $out;
}

/**
 * Rank pattern metadata by a natural-language query.
 *
 * @param array[] $patterns Registered patterns.
 * @param string  $query Search query.
 * @return array[]
 */
function fernlight_filter_patterns_by_query( $patterns, $query ) {
	$terms  = preg_split( '/\s+/', strtolower( $query ) );
	$ranked = array();

	foreach ( $patterns as $pattern ) {
		$haystack = strtolower(
			implode(
				' ',
				array(
					isset( $pattern['slug'] ) ? $pattern['slug'] : '',
					isset( $pattern['title'] ) ? $pattern['title'] : '',
					isset( $pattern['description'] ) ? $pattern['description'] : '',
					isset( $pattern['keywords'] ) ? implode( ' ', (array) $pattern['keywords'] ) : '',
					isset( $pattern['categories'] ) ? implode( ' ', (array) $pattern['categories'] ) : '',
				)
			)
		);
		$score    = 0;

		foreach ( $terms as $term ) {
			$term = trim( $term );
			if ( '' === $term || strlen( $term ) < 3 ) {
				continue;
			}

			if ( false !== strpos( $haystack, $term ) ) {
				++$score;
			}
		}

		if ( $score > 0 ) {
			$ranked[] = array(
				'score'   => $score,
				'pattern' => $pattern,
			);
		}
	}

	usort(
		$ranked,
		static function ( $a, $b ) {
			return $b['score'] <=> $a['score'];
		}
	);

	return wp_list_pluck( $ranked, 'pattern' );
}

/**
 * Return deterministic page recipes for the compose-page ability.
 *
 * @return array
 */
function fernlight_page_recipes() {
	return array(
		'home'        => array(
			'title'         => __( 'Editorial Home Page', 'fernlight-companion' ),
			'summary'       => __( 'A calm homepage that introduces the publication, surfaces featured writing, and routes readers toward topics and newsletter signup.', 'fernlight-companion' ),
			'pattern_slugs' => array( 'fernlight/wow-hero-cover', 'fernlight/homepage-lead-list', 'fernlight/section-featured-series', 'fernlight/wow-topic-tiles', 'fernlight/wow-newsletter-framed' ),
			'notes'         => __( 'Replace hero copy first, then tune featured post selection and newsletter language.', 'fernlight-companion' ),
		),
		'about'       => array(
			'title'         => __( 'About Page', 'fernlight-companion' ),
			'summary'       => __( 'A personal editorial about page with writer context, values, proof, and a gentle next step.', 'fernlight-companion' ),
			'pattern_slugs' => array( 'fernlight/about-page', 'fernlight/section-values', 'fernlight/section-testimonials', 'fernlight/closing-cta' ),
			'notes'         => __( 'Keep the page writer-led; use testimonials as proof only when they are specific and calm.', 'fernlight-companion' ),
		),
		'resources'   => array(
			'title'         => __( 'Resources Page', 'fernlight-companion' ),
			'summary'       => __( 'A scannable resources page for recommended reading, tools, links, or guides.', 'fernlight-companion' ),
			'pattern_slugs' => array( 'fernlight/reading-list-page', 'fernlight/section-reading-paths', 'fernlight/section-resource-cards', 'fernlight/newsletter-callout' ),
			'notes'         => __( 'Group resources by reader need rather than by internal content type.', 'fernlight-companion' ),
		),
		'start-here'  => array(
			'title'         => __( 'Start Here Page', 'fernlight-companion' ),
			'summary'       => __( 'A newcomer path that explains what the site is for and points readers to the best first essays or topics.', 'fernlight-companion' ),
			'pattern_slugs' => array( 'fernlight/wow-page-start-here', 'fernlight/section-reading-paths', 'fernlight/wow-key-takeaways', 'fernlight/wow-topic-tiles', 'fernlight/post-continue-cta' ),
			'notes'         => __( 'Make the first decision easy: one reading path, one topic path, and one subscription path.', 'fernlight-companion' ),
		),
		'essay-index' => array(
			'title'         => __( 'Essay Index', 'fernlight-companion' ),
			'summary'       => __( 'An editorial index that frames recent or featured essays without turning the page into a generic blog archive.', 'fernlight-companion' ),
			'pattern_slugs' => array( 'fernlight/hero-type', 'fernlight/field-notes-page', 'fernlight/section-open-questions', 'fernlight/section-latest-mixed', 'fernlight/query-grid', 'fernlight/posts-pagination-archive' ),
			'notes'         => __( 'Use a short introduction, then let post cards and archive controls do the work.', 'fernlight-companion' ),
		),
		'newsletter'  => array(
			'title'         => __( 'Newsletter Page', 'fernlight-companion' ),
			'summary'       => __( 'A dedicated signup page with a clear promise, sample value, and quiet conversion path.', 'fernlight-companion' ),
			'pattern_slugs' => array( 'fernlight/newsletter-hub-page', 'fernlight/section-values', 'fernlight/section-faq' ),
			'notes'         => __( 'Promise cadence and reader benefit; avoid urgency language.', 'fernlight-companion' ),
		),
		'landing'     => array(
			'title'         => __( 'Editorial Landing Page', 'fernlight-companion' ),
			'summary'       => __( 'A restrained landing page for an offer, course, guide, or editorial service.', 'fernlight-companion' ),
			'pattern_slugs' => array( 'fernlight/hero-editorial', 'fernlight/image-text-feature', 'fernlight/section-authoring-prompts', 'fernlight/section-process-steps', 'fernlight/section-support-tiers', 'fernlight/section-faq', 'fernlight/closing-cta' ),
			'notes'         => __( 'Keep the page useful and writerly; make the offer clear without switching into aggressive sales styling.', 'fernlight-companion' ),
		),
	);
}

/**
 * Convert pattern slugs to core pattern-reference comments.
 *
 * @param string[] $pattern_slugs Pattern slugs.
 * @return string
 */
function fernlight_pattern_reference_markup( $pattern_slugs ) {
	$markup = array();

	foreach ( $pattern_slugs as $slug ) {
		$slug_text = is_string( $slug ) ? trim( $slug ) : '';
		if ( '' === $slug_text ) {
			continue;
		}

		$json = wp_json_encode( array( 'slug' => $slug_text ) );
		if ( false !== $json ) {
			$markup[] = '<!-- wp:pattern ' . $json . ' /-->';
		}
	}

	return implode( "\n\n", $markup );
}

/**
 * Schema for the list-patterns ability output.
 *
 * @return array
 */
function fernlight_ability_patterns_output_schema() {
	return array(
		'type'       => 'object',
		'properties' => array(
			'query'    => array( 'type' => 'string' ),
			'count'    => array( 'type' => 'integer' ),
			'patterns' => array(
				'type'  => 'array',
				'items' => array(
					'type'       => 'object',
					'properties' => array(
						'slug'        => array( 'type' => 'string' ),
						'title'       => array( 'type' => 'string' ),
						'description' => array( 'type' => 'string' ),
						'keywords'    => array(
							'type'  => 'array',
							'items' => array( 'type' => 'string' ),
						),
						'categories'  => array(
							'type'  => 'array',
							'items' => array( 'type' => 'string' ),
						),
						'ai'          => array(
							'type'                 => 'object',
							'properties'           => array(
								'role'               => array( 'type' => 'string' ),
								'use_when'           => array( 'type' => 'string' ),
								'human_input_needed' => array(
									'type'        => array( 'string', 'array' ),
									'description' => __( 'Human input required before this pattern should be treated as complete. Theme metadata may expose this as a list; older Companion hints may expose it as a sentence.', 'fernlight-companion' ),
									'items'       => array( 'type' => 'string' ),
								),
								'avoid'              => array( 'type' => 'string' ),
								'pairs_well_with'    => array(
									'type'  => 'array',
									'items' => array( 'type' => 'string' ),
								),
								'binding_intent'     => array( 'type' => 'string' ),
								'slots'              => array(
									'type'  => 'array',
									'items' => array(
										'type'       => array( 'string', 'object' ),
										'properties' => array(
											'name'       => array( 'type' => 'string' ),
											'label'      => array( 'type' => 'string' ),
											'purpose'    => array( 'type' => 'string' ),
											'block_hint' => array( 'type' => 'string' ),
											'required'   => array( 'type' => 'boolean' ),
											'avoid'      => array( 'type' => 'string' ),
										),
									),
								),
								'slot_details'       => array(
									'type'  => 'array',
									'items' => array(
										'type'       => 'object',
										'properties' => array(
											'name'       => array( 'type' => 'string' ),
											'label'      => array( 'type' => 'string' ),
											'purpose'    => array( 'type' => 'string' ),
											'block_hint' => array( 'type' => 'string' ),
											'required'   => array( 'type' => 'boolean' ),
											'avoid'      => array( 'type' => 'string' ),
										),
									),
								),
							),
							'additionalProperties' => true,
						),
					),
				),
			),
		),
	);
}

/**
 * Schema for the compose-page ability output.
 *
 * @return array
 */
function fernlight_ability_compose_output_schema() {
	return array(
		'type'       => 'object',
		'properties' => array(
			'page_type'        => array( 'type' => 'string' ),
			'title'            => array( 'type' => 'string' ),
			'summary'          => array( 'type' => 'string' ),
			'pattern_slugs'    => array(
				'type'  => 'array',
				'items' => array( 'type' => 'string' ),
			),
			'pattern_refs'     => array(
				'type'  => 'array',
				'items' => array(
					'type'                 => 'object',
					'additionalProperties' => true,
				),
			),
			'block_markup'     => array( 'type' => 'string' ),
			'slot_copy'        => array(
				'type'                 => 'object',
				'additionalProperties' => array( 'type' => 'string' ),
			),
			'existing_matches' => array(
				'type'  => 'array',
				'items' => array(
					'type'                 => 'object',
					'additionalProperties' => true,
				),
			),
			'guidance'         => array(
				'type'       => 'object',
				'properties' => array(
					'audience' => array( 'type' => 'string' ),
					'goal'     => array( 'type' => 'string' ),
					'tone'     => array( 'type' => 'string' ),
					'notes'    => array( 'type' => 'string' ),
				),
			),
			'review_policy'    => array( 'type' => 'string' ),
		),
	);
}

/**
 * Schema for the performance ability output.
 *
 * @return array
 */
function fernlight_ability_perf_output_schema() {
	return array(
		'type'       => 'object',
		'properties' => array(
			'theme_version'     => array( 'type' => array( 'string', 'null' ) ),
			'companion_version' => array( 'type' => 'string' ),
			'wp_meets_minimum'  => array( 'type' => 'boolean' ),
			'php_meets_minimum' => array( 'type' => 'boolean' ),
			'css_min_kb'        => array( 'type' => array( 'number', 'null' ) ),
			'js_front_kb'       => array( 'type' => 'number' ),
			'fonts_kb'          => array( 'type' => array( 'number', 'null' ) ),
			'font_count'        => array( 'type' => 'integer' ),
			'dark_mode_auto'    => array( 'type' => 'boolean' ),
		),
	);
}
