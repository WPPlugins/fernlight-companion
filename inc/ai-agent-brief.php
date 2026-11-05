<?php
/**
 * Agent orientation and owner-defined site intent.
 *
 * @package fernlight-companion
 */

defined( 'ABSPATH' ) || exit;

/**
 * Return owner fields without substituting inferred facts.
 *
 * @return array
 */
function fernlight_companion_ai_site_brief_settings() {
	$saved = get_option( 'fernlight_companion_ai_site_brief', array() );
	return wp_parse_args(
		is_array( $saved ) ? $saved : array(),
		array(
			'purpose'                  => '',
			'primary_action'           => '',
			'protected_material'       => '',
			'reference_ids'            => '',
			'environment_confirmation' => '',
		)
	);
}

/**
 * Save administrator-owned orientation.
 *
 * @param array $input Settings.
 *
 * @return true|WP_Error
 */
function fernlight_companion_ai_save_site_brief( $input ) {
	if ( ! current_user_can( 'manage_options' ) ) {
		return new WP_Error( 'fernlight_brief_forbidden', __( 'Only administrators can save the Site Brief.', 'fernlight-companion' ), array( 'status' => 403 ) );
	}
	$output = array();
	foreach ( fernlight_companion_ai_site_brief_settings() as $key => $unused ) {
		$output[ $key ] = isset( $input[ $key ] ) && is_string( $input[ $key ] ) ? sanitize_textarea_field( $input[ $key ] ) : '';
	}
	$raw_ids = $input['reference_ids'] ?? '';
	$ids     = wp_parse_id_list( is_array( $raw_ids ) || is_string( $raw_ids ) ? $raw_ids : '' );
	if ( count( $ids ) > 20 ) {
		return new WP_Error( 'fernlight_brief_reference_limit', __( 'Choose at most 20 reference pages or posts.', 'fernlight-companion' ), array( 'status' => 400 ) ); }
	foreach ( $ids as $id ) {
		if ( ! get_post( $id ) || ! current_user_can( 'edit_post', $id ) ) {
			return new WP_Error( 'fernlight_brief_reference', __( 'Reference IDs must identify content you can edit.', 'fernlight-companion' ), array( 'status' => 400 ) );
		}
	}
	$output['reference_ids'] = implode( ',', $ids );
	if ( ! in_array( $output['environment_confirmation'], array( '', 'production', 'staging', 'development', 'local' ), true ) ) {
		return new WP_Error( 'fernlight_brief_environment', __( 'Choose a valid environment confirmation.', 'fernlight-companion' ), array( 'status' => 400 ) );
	}
	$guidelines = get_option( 'fernlight_pro_ai_guardrails', array() );
	$guidelines = is_array( $guidelines ) ? $guidelines : array();
	foreach ( array( 'audience', 'voice' ) as $key ) {
		if ( isset( $input[ $key ] ) && is_string( $input[ $key ] ) ) {
			$guidelines[ $key ] = sanitize_textarea_field( $input[ $key ] ); }
	}
	update_option( 'fernlight_pro_ai_guardrails', $guidelines, false );
	update_option( 'fernlight_companion_ai_site_brief', $output, false );
	return true;
}

/**
 * Return compact authenticated orientation; never load the full pattern/content pack.
 *
 * @return array|WP_Error
 */
function fernlight_companion_ai_agent_brief() {
	if ( ! current_user_can( 'edit_posts' ) ) {
		return new WP_Error( 'fernlight_brief_forbidden', __( 'Editing permission is required to read the agent brief.', 'fernlight-companion' ), array( 'status' => 403 ) );
	}
	$settings     = fernlight_companion_ai_site_brief_settings();
	$instructions = fernlight_companion_ai_editing_instructions();
	$references   = array();
	foreach ( wp_parse_id_list( $settings['reference_ids'] ) as $id ) {
		if ( current_user_can( 'edit_post', $id ) && get_post( $id ) ) {
			$references[] = array(
				'id'      => $id,
				'title'   => get_the_title( $id ),
				'inspect' => add_query_arg( 'post_id', $id, rest_url( 'fernlight/v1/ai/page-brief' ) ),
			);
		}
	}
	$intent = array();
	foreach ( array( 'purpose', 'primary_action', 'protected_material' ) as $key ) {
		$intent[ $key ] = array(
			'value'  => '' !== $settings[ $key ] ? $settings[ $key ] : null,
			'source' => '' !== $settings[ $key ] ? 'site-saved' : 'unset',
		);
	}
	foreach ( array( 'audience', 'voice' ) as $key ) {
		$known          = 'site-saved' === $instructions['guardrail_sources'][ $key ] && '' !== $instructions['guardrails'][ $key ];
		$intent[ $key ] = array(
			'value'  => $known ? $instructions['guardrails'][ $key ] : null,
			'source' => $known ? 'site-saved' : 'unset',
		);
	}
	return array(
		'schema_version' => '1.0',
		'site'           => array(
			'name'     => get_bloginfo( 'name' ),
			'url'      => home_url( '/' ),
			'language' => get_bloginfo( 'language' ),
			'timezone' => wp_timezone_string(),
		),
		'environment'    => array(
			'wordpress'                   => wp_get_environment_type(),
			'source'                      => 'wp_get_environment_type',
			'owner_confirmation'          => $settings['environment_confirmation'] ? $settings['environment_confirmation'] : null,
			'confirmed_matches_wordpress' => $settings['environment_confirmation'] ? wp_get_environment_type() === $settings['environment_confirmation'] : null,
		),
		'owner_intent'   => $intent,
		'references'     => $references,
		'structure'      => array(
			'homepage_id'     => (int) get_option( 'page_on_front' ),
			'posts_page_id'   => (int) get_option( 'page_for_posts' ),
			'show_on_front'   => get_option( 'show_on_front' ),
			'content_listing' => 'on-demand; this brief is not a complete inventory',
		),
		'design'         => array(
			'theme'     => wp_get_theme()->get( 'Name' ),
			'variation' => get_option( 'fernlight_active_variation', '' ),
			'guidance'  => __( 'Inspect the current page blocks and templates. Theme Variations, Brand Presets, Fonts & Brand Kit and Site Editor Styles control different aspects of appearance.', 'fernlight-companion' ),
		),
		'instructions'   => $instructions,
		'next_reads'     => array(
			'manifest'     => rest_url( 'fernlight/v1/manifest' ),
			'site_context' => rest_url( 'fernlight/v1/ai/context' ),
			'page_brief'   => rest_url( 'fernlight/v1/ai/page-brief' ),
		),

	);
}

/**
 * Render the existing context destination with administrator intent settings.
 */
function fernlight_companion_ai_render_site_brief() {
	$settings             = fernlight_companion_ai_site_brief_settings();
	$guidelines           = get_option( 'fernlight_pro_ai_guardrails', array() );
	$settings['audience'] = is_array( $guidelines ) ? ( $guidelines['audience'] ?? '' ) : '';
	$settings['voice']    = is_array( $guidelines ) ? ( $guidelines['voice'] ?? '' ) : '';
	echo '<h2>' . esc_html__( 'Site Brief', 'fernlight-companion' ) . '</h2><p>' . esc_html__( 'Give connected agents the site purpose, intended visitor action and material to preserve. Leave unknown facts blank. Do not enter credentials or secrets. Audience and voice share the same saved values as Editing Guidelines.', 'fernlight-companion' ) . '</p>';
	if ( current_user_can( 'manage_options' ) ) {
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		wp_nonce_field( 'fernlight_ai_tools_command' );
		echo '<input type="hidden" name="action" value="fernlight_ai_tools_command"><input type="hidden" name="command" value="save-brief">';
		foreach ( array(
			'purpose'            => __( 'Site purpose', 'fernlight-companion' ),
			'audience'           => __( 'Audience (shared with Editing Guidelines)', 'fernlight-companion' ),
			'voice'              => __( 'Voice guidance (shared with Editing Guidelines)', 'fernlight-companion' ),
			'primary_action'     => __( 'Primary visitor action', 'fernlight-companion' ),
			'protected_material' => __( 'Additional material to preserve', 'fernlight-companion' ),
		) as $key => $label ) {
			echo '<p><label for="fernlight-brief-' . esc_attr( $key ) . '">' . esc_html( $label ) . '</label><br><textarea class="large-text" rows="2" id="fernlight-brief-' . esc_attr( $key ) . '" name="brief[' . esc_attr( $key ) . ']">' . esc_textarea( $settings[ $key ] ) . '</textarea></p>';
		}
		$selected_ids = wp_parse_id_list( $settings['reference_ids'] );
		$choices      = get_posts(
			array(
				'post_type'      => array( 'page', 'post' ),
				'post_status'    => array( 'publish', 'draft', 'pending', 'private' ),
				'posts_per_page' => 100,
				'orderby'        => 'title',
				'order'          => 'ASC',
			)
		);
		foreach ( $selected_ids as $id ) {
			if ( get_post( $id ) ) {
				$choices[] = get_post( $id ); }
		}
		echo '<p><label for="fernlight-brief-references">' . esc_html__( 'Reference pages and posts', 'fernlight-companion' ) . '</label><br><select class="large-text" multiple size="6" id="fernlight-brief-references" name="brief[reference_ids][]">';
		$seen = array();
		foreach ( $choices as $post ) {
			if ( isset( $seen[ $post->ID ] ) || ! current_user_can( 'edit_post', $post->ID ) ) {
				continue; }
			$seen[ $post->ID ] = true;
			echo '<option value="' . esc_attr( $post->ID ) . '" ' . selected( in_array( $post->ID, $selected_ids, true ), true, false ) . '>' . esc_html( get_the_title( $post ) . ' (' . $post->post_type . ')' ) . '</option>';
		}
		echo '</select></p><p>' . esc_html__( 'Select up to 20 references for structure or voice. Shows the first 100 candidates in title order, plus saved selections. Agents only receive references they can edit.', 'fernlight-companion' ) . '</p>';
		echo '<p><label for="fernlight-brief-environment">' . esc_html__( 'Owner environment confirmation', 'fernlight-companion' ) . '</label> <select id="fernlight-brief-environment" name="brief[environment_confirmation]">';
		foreach ( array(
			''            => __( 'Unconfirmed', 'fernlight-companion' ),
			'production'  => __( 'Production', 'fernlight-companion' ),
			'staging'     => __( 'Staging', 'fernlight-companion' ),
			'development' => __( 'Development', 'fernlight-companion' ),
			'local'       => __( 'Local', 'fernlight-companion' ),
		) as $value => $label ) {
			echo '<option value="' . esc_attr( $value ) . '" ' . selected( $settings['environment_confirmation'], $value, false ) . '>' . esc_html( $label ) . '</option>';
		}
		echo '</select></p><p>' . esc_html__( 'This records owner intent; it does not change WordPress environment configuration. The agent sees both values and any disagreement.', 'fernlight-companion' ) . '</p>';
		echo '<p>' . esc_html__( 'WordPress environment:', 'fernlight-companion' ) . ' ' . esc_html( wp_get_environment_type() ) . '</p>';
		if ( $settings['environment_confirmation'] && wp_get_environment_type() !== $settings['environment_confirmation'] ) {
			echo '<p>' . esc_html__( 'The owner confirmation differs from the WordPress configuration. Confirm the intended site before requesting changes.', 'fernlight-companion' ) . '</p>';
		}
		submit_button( __( 'Save Site Brief', 'fernlight-companion' ) );
		echo '</form>';
	}
	echo '<details><summary>' . esc_html__( 'Agent brief preview', 'fernlight-companion' ) . '</summary><pre class="fern-ai-code">' . esc_html( wp_json_encode( fernlight_companion_ai_agent_brief(), JSON_PRETTY_PRINT ) ) . '</pre></details>';
}
