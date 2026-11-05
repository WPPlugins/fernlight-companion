<?php
/**
 * Native AI tools and connection administration.
 *
 * @package fernlight-companion
 */

defined( 'ABSPATH' ) || exit;

/** Build the canonical section URL.
 *
 * @param string $section Section slug.
 * @return string
 */
function fernlight_companion_ai_tools_url( $section = 'connections' ) {
	return add_query_arg(
		array(
			'page'    => 'fernlight-ai-intelligence',
			'section' => sanitize_key( $section ),
		),
		admin_url( 'tools.php' )
	);
}

/** Return the actual default MCP server route, or an unavailable state. @return string */
function fernlight_companion_ai_mcp_route() {
	if ( ! class_exists( '\WP\MCP\Core\McpAdapter' ) ) {
		return ''; }
	// The adapter registers HTTP servers lazily during REST initialization.
	rest_get_server();
	$server = \WP\MCP\Core\McpAdapter::instance()->get_server( 'mcp-adapter-default-server' );
	return $server ? '/' . trim( $server->get_server_route_namespace(), '/' ) . '/' . trim( $server->get_server_route(), '/' ) : '';
}

/** Verify the local authenticated MCP server without collecting client credentials.
 *
 * @return array|WP_Error
 */
function fernlight_companion_ai_mcp_check() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return new WP_Error( 'fernlight_mcp_forbidden', __( 'Only administrators can test connections.', 'fernlight-companion' ) ); }
	$route = fernlight_companion_ai_mcp_route();
	if ( ! $route || ! function_exists( 'wp_get_ability' ) ) {
		return new WP_Error( 'fernlight_mcp_missing', __( 'An active MCP Adapter with a default server and the WordPress Abilities API is required.', 'fernlight-companion' ) ); }
	if ( ! fernlight_companion_ai_mcp_exposed( 'fernlight/recommend-patterns' ) ) {
		return new WP_Error( 'fernlight_mcp_disabled', __( 'Enable Fernlight MCP access before running this check.', 'fernlight-companion' ) ); }
	$session = '';
	$send    = static function ( $method, $params, $id = 1 ) use ( $route, &$session ) {
		$request = new WP_REST_Request( 'POST', $route );
		$request->set_header( 'Content-Type', 'application/json' );
		$request->set_header( 'MCP-Protocol-Version', '2025-11-25' );
		if ( $session ) {
			$request->set_header( 'Mcp-Session-Id', $session ); }
		$body = array(
			'jsonrpc' => '2.0',
			'method'  => $method,
			'params'  => (object) $params,
		);
		if ( null !== $id ) {
			$body['id'] = $id; }
		$request->set_body( wp_json_encode( $body ) );
		$response = rest_do_request( $request );
		$headers  = $response->get_headers();
		foreach ( $headers as $key => $value ) {
			if ( 'mcp-session-id' === strtolower( $key ) ) {
				$session = $value; }
		}
		$data = json_decode( wp_json_encode( $response->get_data() ), true );
		$data = is_array( $data ) ? $data : array();
		if ( $response->get_status() >= 400 || isset( $data['error'] ) || ! empty( $data['result']['isError'] ) || ( isset( $data['result']['structuredContent']['success'] ) && ! $data['result']['structuredContent']['success'] ) ) {
			return new WP_Error( 'fernlight_mcp_check_failed', __( 'The MCP check failed. Check adapter availability, user permissions and enabled Fernlight tool groups.', 'fernlight-companion' ) );
		}
		return $data;
	};
	try {
		$response = $send(
			'initialize',
			array(
				'protocolVersion' => '2025-11-25',
				'capabilities'    => (object) array(),
				'clientInfo'      => array(
					'name'    => 'fernlight-server-check',
					'version' => FERNLIGHT_COMPANION_VERSION,
				),
			)
		);
		if ( is_wp_error( $response ) ) {
			return $response; }
		$response = $send( 'notifications/initialized', array(), null );
		if ( is_wp_error( $response ) ) {
			return $response; }
		$response = $send(
			'tools/call',
			array(
				'name'      => 'mcp-adapter-discover-abilities',
				'arguments' => (object) array(),
			),
			2
		);
		if ( is_wp_error( $response ) ) {
			return $response; }
		$response = $send(
			'tools/call',
			array(
				'name'      => 'mcp-adapter-execute-ability',
				'arguments' => array(
					'ability_name' => 'fernlight/recommend-patterns',
					'parameters'   => array(
						'page_type' => 'about',
						'limit'     => 1,
					),
				),
			),
			3
		);
		if ( is_wp_error( $response ) ) {
			return $response; }
		return array( 'summary' => __( 'Server-side MCP handshake, discovery and read execution passed for your current WordPress account. External authentication and an actual AI client connection have not been tested by this check.', 'fernlight-companion' ) );
	} finally {
		if ( $session ) {
			$request = new WP_REST_Request( 'DELETE', $route );
			$request->set_header( 'Mcp-Session-Id', $session );
			rest_do_request( $request );
		}
	}
}

/** Save an administrator's exposure choices.
 *
 * @param array $input Checkbox values.
 * @return true|WP_Error
 */
function fernlight_companion_ai_save_mcp_access( $input ) {
	if ( ! current_user_can( 'manage_options' ) ) {
		return new WP_Error( 'fernlight_mcp_forbidden', __( 'Only administrators can change MCP access.', 'fernlight-companion' ) ); }
	update_option(
		'fernlight_companion_mcp_access',
		array(
			'enabled' => ! empty( $input['enabled'] ),
			'context' => ! empty( $input['context'] ),
			'drafts'  => ! empty( $input['drafts'] ),
		)
	);
	return true;
}

/** Handle nonce-protected connection settings and server checks. */
function fernlight_companion_ai_tools_command() {
	if ( ! current_user_can( 'edit_posts' ) ) {
		wp_die( esc_html__( 'You cannot use these tools.', 'fernlight-companion' ) ); }
	check_admin_referer( 'fernlight_ai_tools_command' );
	$command = isset( $_POST['command'] ) && is_string( $_POST['command'] ) ? sanitize_key( wp_unslash( $_POST['command'] ) ) : '';
	$section = 'connections';
	if ( 'save-brief' === $command ) {
		$input   = isset( $_POST['brief'] ) && is_array( $_POST['brief'] ) ? map_deep( wp_unslash( $_POST['brief'] ), 'sanitize_textarea_field' ) : array();
		$result  = fernlight_companion_ai_save_site_brief( $input );
		$result  = true === $result ? array( 'summary' => __( 'Site Brief saved.', 'fernlight-companion' ) ) : $result;
		$section = 'context';
	} elseif ( 'save-mcp' === $command ) {
		$input   = isset( $_POST['mcp'] ) && is_array( $_POST['mcp'] ) ? array_map( 'sanitize_text_field', wp_unslash( $_POST['mcp'] ) ) : array();
		$result  = fernlight_companion_ai_save_mcp_access( $input );
		$result  = true === $result ? array( 'summary' => __( 'Fernlight MCP access saved.', 'fernlight-companion' ) ) : $result;
		$section = 'connections';
	} elseif ( 'check-mcp' === $command ) {
		$result  = fernlight_companion_ai_mcp_check();
		$section = 'connections';
	} else {
		$result  = new WP_Error( 'fernlight_ai_command', __( 'Run AI tasks in your connected AI client. WordPress is for connection setup and draft review.', 'fernlight-companion' ) );
		$section = 'connections';
	}
	set_transient( 'fernlight_ai_result_' . get_current_user_id(), $result, MINUTE_IN_SECONDS );
	wp_safe_redirect( fernlight_companion_ai_tools_url( $section ) );
	exit;
}
add_action( 'admin_post_fernlight_ai_tools_command', 'fernlight_companion_ai_tools_command' );

/** Render connections, tool availability and administrator exposure controls. */
function fernlight_companion_ai_tools_connections() {
	$route    = fernlight_companion_ai_mcp_route();
	$settings = fernlight_companion_ai_mcp_settings();
	?>
<h2><?php esc_html_e( 'Connect AI Client', 'fernlight-companion' ); ?></h2>
<p><?php esc_html_e( 'Work in your connected AI client: ask it to inspect the site, discuss changes and prepare a separate draft. Return to WordPress to review and publish. Companion supplies tools and editing guidance; your client supplies the AI model.', 'fernlight-companion' ); ?></p>
<p><?php echo esc_html( $route ? __( 'MCP server: detected. Run the server-side check to test it.', 'fernlight-companion' ) : __( 'MCP server: not detected. Install or activate the optional MCP Adapter and check its configuration.', 'fernlight-companion' ) ); ?></p>
<p><?php echo esc_html( function_exists( 'wp_get_ability' ) ? __( 'WordPress Abilities API is available.', 'fernlight-companion' ) : __( 'Abilities API is unavailable on this WordPress version. Clients can use authenticated REST where supported.', 'fernlight-companion' ) ); ?></p>
	<?php if ( $route ) : ?>
	<p><label for="fernlight-mcp-endpoint"><?php esc_html_e( 'MCP endpoint', 'fernlight-companion' ); ?></label><br><input id="fernlight-mcp-endpoint" class="large-text" readonly value="<?php echo esc_attr( rest_url( ltrim( $route, '/' ) ) ); ?>"></p>
<?php endif; ?>
<p><label for="fernlight-rest-brief"><?php esc_html_e( 'REST agent brief endpoint', 'fernlight-companion' ); ?></label><br><input id="fernlight-rest-brief" class="large-text" readonly value="<?php echo esc_attr( rest_url( 'fernlight/v1/ai/agent-brief' ) ); ?>"></p>
<p><a href="<?php echo esc_url( rest_url( 'fernlight/v1/manifest' ) ); ?>"><?php esc_html_e( 'REST tool reference', 'fernlight-companion' ); ?></a> · <a href="https://fernlighttheme.com/companion-reference/"><?php esc_html_e( 'Connection and editing reference', 'fernlight-companion' ); ?></a></p>
	<?php if ( current_user_can( 'manage_options' ) ) : ?>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<?php wp_nonce_field( 'fernlight_ai_tools_command' ); ?>
	<input type="hidden" name="action" value="fernlight_ai_tools_command"><input type="hidden" name="command" value="save-mcp">
		<?php
		foreach ( array(
			'enabled' => __( 'Allow Fernlight MCP access (uncheck to disable all Fernlight MCP tools)', 'fernlight-companion' ),
			'context' => __( 'Expose agent brief, site context, page inspection, validation and draft queue reads', 'fernlight-companion' ),
			'drafts'  => __( 'Expose licensed Pro draft-page, refactor and refresh tools', 'fernlight-companion' ),
		) as $key => $label ) :
			?>
	<p><label><input type="checkbox" name="mcp[<?php echo esc_attr( $key ); ?>]" value="1" <?php checked( ! empty( $settings[ $key ] ) ); ?>> <?php echo esc_html( $label ); ?></label></p>
	<?php endforeach; ?>
		<?php submit_button( __( 'Save MCP access', 'fernlight-companion' ) ); ?>
	</form>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<?php wp_nonce_field( 'fernlight_ai_tools_command' ); ?>
	<input type="hidden" name="action" value="fernlight_ai_tools_command"><input type="hidden" name="command" value="check-mcp">
		<?php submit_button( __( 'Run server-side MCP check', 'fernlight-companion' ), 'secondary' ); ?>
	</form>
	<p><?php esc_html_e( 'This harmless check uses your current WordPress identity. It does not verify external credentials or a Codex/Claude connection.', 'fernlight-companion' ); ?></p>
	<h3><?php esc_html_e( 'Connect your AI assistant', 'fernlight-companion' ); ?></h3>
	<ol>
	<li><?php esc_html_e( 'Choose a dedicated WordPress account with only the permissions needed for the selected tasks.', 'fernlight-companion' ); ?></li>
	<li><a href="<?php echo esc_url( admin_url( 'profile.php#application-passwords-section' ) ); ?>"><?php esc_html_e( 'Create a revocable Application Password in WordPress', 'fernlight-companion' ); ?></a></li>
	<li><?php esc_html_e( 'Configure your MCP client for this HTTPS endpoint and the account credentials using its secure configuration. If it cannot authenticate directly, use a supported local proxy. Never paste credentials into prompts or exported guides.', 'fernlight-companion' ); ?></li>
	<li><?php esc_html_e( 'Verify discovery and a read-only task in the actual client before enabling draft tools. Application Passwords inherit the account permissions; they are not restricted to the selected Fernlight tools.', 'fernlight-companion' ); ?></li>
	</ol>
<?php endif; ?>
<p><strong><?php esc_html_e( 'External AI client: not verified by this screen.', 'fernlight-companion' ); ?></strong> <?php esc_html_e( 'A detected server, enabled tool or successful server-side check does not establish a Codex or Claude connection. Confirm discovery and a read in the actual client.', 'fernlight-companion' ); ?></p>
<h3><?php esc_html_e( 'First connection checklist', 'fernlight-companion' ); ?></h3>
<ol><li><?php esc_html_e( 'For MCP, enable the agent brief and context reads before starting; page inspection is needed for source-based drafts.', 'fernlight-companion' ); ?></li><li><?php esc_html_e( 'Read Get Agent Brief over MCP, or GET /wp-json/fernlight/v1/ai/agent-brief over authenticated REST. Confirm site identity, environment and owner intent.', 'fernlight-companion' ); ?></li>
<li><?php esc_html_e( 'Inspect the page with Get Page Brief, discuss the changes and ask your AI client to prepare a separate draft.', 'fernlight-companion' ); ?></li>
<li><?php esc_html_e( 'Open the Pro draft review link, check the proposed content and verify the source remains unchanged. Revoke test credentials and remove test drafts when finished.', 'fernlight-companion' ); ?></li></ol>
<p><?php esc_html_e( 'REST works without MCP Adapter. Configure your client to send authenticated HTTPS requests; a client with only MCP support needs an MCP connection. Codex and Claude setup differs by client/version; use a transport and authentication method supported by your client. This checklist does not mark either client verified.', 'fernlight-companion' ); ?></p>
<h3><?php esc_html_e( 'How the workflow works', 'fernlight-companion' ); ?></h3>
<ol><li><?php esc_html_e( 'Connect your AI client and verify a read-only request.', 'fernlight-companion' ); ?></li>
<li><?php esc_html_e( 'Ask the client to inspect a page and discuss the changes you want. It should preserve protected facts and your voice.', 'fernlight-companion' ); ?></li>
<li><?php esc_html_e( 'With an eligible Pro plan and draft access enabled, ask the client to create a separate review draft. The source stays unchanged.', 'fernlight-companion' ); ?></li>
<li><?php esc_html_e( 'Follow the review link or open Draft Review. Check the content in WordPress and decide whether to publish or apply changes.', 'fernlight-companion' ); ?></li></ol>
<p><?php esc_html_e( 'Without MCP, a client can use authenticated REST or WordPress abilities if it supports that connection. The WordPress screens provide setup, guidance and review; they do not provide an AI chat or manual AI task forms.', 'fernlight-companion' ); ?></p>
<details><summary><?php esc_html_e( 'Advanced: tool access and API identifiers', 'fernlight-companion' ); ?></summary>
<p><?php esc_html_e( 'These are separate checks: plan eligibility, this account’s WordPress permission and owner-selected MCP exposure. Target-page permissions are checked again on every request. An external client may use a different account.', 'fernlight-companion' ); ?></p>
<table class="widefat striped"><thead><tr><th><?php esc_html_e( 'Tool', 'fernlight-companion' ); ?></th><th><?php esc_html_e( 'Plan eligibility', 'fernlight-companion' ); ?></th><th><?php esc_html_e( 'Account permission', 'fernlight-companion' ); ?></th><th><?php esc_html_e( 'MCP exposure', 'fernlight-companion' ); ?></th></tr></thead><tbody>
	<?php foreach ( fernlight_companion_ai_tool_catalog() as $tool ) : ?>
	<tr><td><?php echo esc_html( $tool['label'] ); ?><br><code><?php echo esc_html( $tool['name'] ); ?></code></td>
	<td><?php echo esc_html( 'pro' !== $tool['edition'] ? __( 'Included in free', 'fernlight-companion' ) : ( $tool['license_eligible'] ? __( 'Eligible Pro plan active', 'fernlight-companion' ) : __( 'Requires an eligible active Pro plan', 'fernlight-companion' ) ) ); ?></td>
	<td><?php echo esc_html( $tool['permission_allowed'] ? __( 'General permission granted; target checked per request', 'fernlight-companion' ) : __( 'Required WordPress permission missing', 'fernlight-companion' ) ); ?></td>
	<td><?php echo esc_html( $tool['mcp_exposed'] ? __( 'Enabled by owner; plan, permissions and server also required', 'fernlight-companion' ) : __( 'Disabled or outside the selected MCP tool set', 'fernlight-companion' ) ); ?></td></tr>
<?php endforeach; ?>
</tbody></table></details>
	<?php
}

/** Render the unified AI destination; old URLs continue to reach this function.
 *
 * @param string $requested_section Default section for legacy menu callbacks.
 */
function fernlight_companion_ai_render_admin_page( $requested_section = '' ) {
	if ( ! current_user_can( 'edit_posts' ) ) {
		return; }
 // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only section navigation.
	$section = isset( $_GET['section'] ) ? sanitize_key( wp_unslash( $_GET['section'] ) ) : ( $requested_section ? $requested_section : 'connections' );
	// Preserve old bookmarks while retiring manual task screens.
	if ( 'drafts' === $section ) {
		$section = 'connections';
	}
	$sections = array(
		'connections' => __( 'Connect AI Client', 'fernlight-companion' ),
		'queue'       => __( 'Draft Review', 'fernlight-companion' ),
		'guidelines'  => __( 'Editing Guidelines', 'fernlight-companion' ),
		'context'     => __( 'Site Context', 'fernlight-companion' ),
		'handoff'     => __( 'Client Handoff Guide', 'fernlight-companion' ),
	);
	if ( ! isset( $sections[ $section ] ) ) {
		$section = 'connections'; }
	?>
<div class="wrap fern-ai-wrap"><h1><?php esc_html_e( 'Fernlight Companion — AI Connections', 'fernlight-companion' ); ?></h1>
<nav class="nav-tab-wrapper" aria-label="<?php esc_attr_e( 'AI tool sections', 'fernlight-companion' ); ?>">
	<?php foreach ( $sections as $key => $label ) : ?>
	<a class="nav-tab <?php echo $key === $section ? 'nav-tab-active' : ''; ?>" href="<?php echo esc_url( fernlight_companion_ai_tools_url( $key ) ); ?>" 
		<?php
		if ( $key === $section ) :
			?>
		aria-current="page"<?php endif; ?>><?php echo esc_html( $label ); ?></a>
<?php endforeach; ?></nav>
	<?php
	$result = get_transient( 'fernlight_ai_result_' . get_current_user_id() );
	delete_transient( 'fernlight_ai_result_' . get_current_user_id() );
	if ( false !== $result ) {
		if ( is_wp_error( $result ) ) {
			echo '<div class="notice notice-error"><p>' . esc_html( $result->get_error_message() ) . '</p></div>';
		} else {
			echo '<div class="notice notice-success"><p>' . esc_html( isset( $result['summary'] ) ? $result['summary'] : '' ) . '</p></div>';
		}
	}
	if ( 'context' === $section ) {
		fernlight_companion_ai_render_site_brief();
		fernlight_companion_ai_render_context_report();
	} elseif ( 'connections' === $section ) {
		fernlight_companion_ai_tools_connections();
	} elseif ( 'guidelines' === $section ) {
		$instructions = fernlight_companion_ai_editing_instructions();
		echo '<h2>' . esc_html__( 'Editing Guidelines', 'fernlight-companion' ) . '</h2><ul>';
		foreach ( $instructions['policy'] as $rule ) {
			echo '<li>' . esc_html( $rule ) . '</li>'; }
		echo '</ul><p>' . esc_html( $instructions['guidance_note'] ) . '</p>';
		if ( current_user_can( 'manage_options' ) && function_exists( 'fernlight_pro_ai_guardrail_fields' ) && Fernlight_Pro_Feature_Gate::can( 'ai_guardrails' ) ) {
			?>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<?php wp_nonce_field( 'fernlight_pro_ai_guardrails', 'fernlight_pro_ai_guardrails_nonce' ); ?>
	<input type="hidden" name="action" value="fernlight_pro_ai_save_guardrails">
			<?php foreach ( fernlight_pro_ai_guardrail_fields() as $key => $label ) : ?>
	<p><label for="fernlight-guideline-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?> — <?php echo esc_html( 'site-saved' === $instructions['guardrail_sources'][ $key ] ? __( 'Saved site setting', 'fernlight-companion' ) : __( 'Product default', 'fernlight-companion' ) ); ?></label><br><textarea id="fernlight-guideline-<?php echo esc_attr( $key ); ?>" name="guardrails[<?php echo esc_attr( $key ); ?>]" class="large-text" rows="2"><?php echo esc_textarea( $instructions['guardrails'][ $key ] ); ?></textarea></p>
	<?php endforeach; ?>
			<?php submit_button( __( 'Save editing guidelines', 'fernlight-companion' ) ); ?>
	</form>
			<?php
		} else {
			echo '<pre class="fern-ai-code">' . esc_html(
				wp_json_encode(
					array(
						'guidelines' => $instructions['guardrails'],
						'sources'    => $instructions['guardrail_sources'],
					),
					JSON_PRETTY_PRINT
				)
			) . '</pre>';
		}
	} elseif ( 'handoff' === $section ) {
		if ( function_exists( 'fernlight_pro_ai_client_handoff_pack' ) && true === fernlight_companion_ai_tool_permission( 'fernlight-pro/get-client-handoff-pack' ) ) {
			$guide = fernlight_pro_ai_client_handoff_pack();
			echo '<h2>' . esc_html__( 'Client Handoff Guide', 'fernlight-companion' ) . '</h2><p>' . esc_html__( 'Written editing guidance for clients and AI assistants. This guide does not change WordPress permissions. Client Admin Restrictions is a separate Agency setting.', 'fernlight-companion' ) . '</p><textarea class="large-text" rows="24" readonly aria-label="' . esc_attr__( 'Client Handoff Guide', 'fernlight-companion' ) . '">' . esc_textarea( $guide['markdown'] ) . '</textarea>';
		} else {
			echo '<p>' . esc_html__( 'Client Handoff Guide requires the appropriate Pro plan and page-editing permissions.', 'fernlight-companion' ) . '</p>'; }
	} elseif ( 'queue' === $section ) {
		if ( function_exists( 'fernlight_pro_ai_draft_queue' ) && true === fernlight_companion_ai_tool_permission( 'fernlight-pro/get-draft-queue' ) ) {
			$queue = fernlight_pro_ai_draft_queue();
			echo '<h2>' . esc_html__( 'Draft Review', 'fernlight-companion' ) . '</h2>';
			if ( empty( $queue['items'] ) ) {
				echo '<p>' . esc_html__( 'No accessible tracked drafts.', 'fernlight-companion' ) . '</p>'; }
			foreach ( $queue['items'] as $item ) {
				$tools     = fernlight_companion_ai_tool_definitions();
				$workflow  = $tools[ $item['source_ability'] ]['label'] ?? __( 'AI draft', 'fernlight-companion' );
				$actor     = get_userdata( absint( $item['provenance']['actor_user_id'] ?? 0 ) );
				$source_id = absint( $item['provenance']['source_post_id'] ?? 0 );
				echo '<article class="fern-ai-card"><h3><a href="' . esc_url( $item['edit_url'] ) . '">' . esc_html( $item['title'] ) . '</a></h3><p>' . esc_html( $workflow . ' · ' . $item['created_at'] . ' · ' . str_replace( '_', ' ', $item['review_status'] ) ) . '</p>';
				echo '<p>' . esc_html__( 'Requested by:', 'fernlight-companion' ) . ' ' . esc_html( $actor ? $actor->display_name : __( 'Unknown account', 'fernlight-companion' ) ) . '</p>';
				if ( $source_id && current_user_can( 'edit_post', $source_id ) && get_post( $source_id ) ) {
					echo '<p>' . esc_html__( 'Source:', 'fernlight-companion' ) . ' <a href="' . esc_url( get_edit_post_link( $source_id, 'raw' ) ) . '">' . esc_html( get_the_title( $source_id ) ) . '</a></p>';
				}
				$fields = (array) ( $item['provenance']['fields_changed'] ?? array() );
				echo '<p>' . esc_html__( 'Changed fields:', 'fernlight-companion' ) . ' ' . esc_html(
					$fields ? implode(
						', ',
						array_map(
							static function ( $field ) {
								return str_replace( '_', ' ', $field );
							},
							$fields
						)
					) : __(
						'Not recorded',
						'fernlight-companion'
					)
				) . '</p>';
				if ( ! empty( $item['goal'] ) ) {
					echo '<p>' . esc_html__( 'Goal:', 'fernlight-companion' ) . ' ' . esc_html( $item['goal'] ) . '</p>';
				}
				echo '</article>';
			}
		} else {
			echo '<p>' . esc_html__( 'Draft Review requires an active Pro plan and page-editing permissions.', 'fernlight-companion' ) . '</p>'; }
	}
	echo '</div>';
}
