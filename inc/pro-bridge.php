<?php
/**
 * Fernlight Companion Pro integration seams.
 *
 * These helpers live in Companion because tier detection, upgrade links, and
 * editor integrations are plugin functionality. Function guards retain
 * compatibility with older Fernlight releases that defined the same API.
 *
 * @package fernlight-companion
 */

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'fernlight_pro_active' ) ) {
	/**
	 * Check whether Fernlight Companion Pro is active.
	 *
	 * @return bool
	 */
	function fernlight_pro_active() {
		return (bool) apply_filters(
			'fernlight_pro_active',
			defined( 'FERNLIGHT_PRO_VERSION' ) || function_exists( 'fernlight_pro' )
		);
	}
}

if ( ! function_exists( 'fernlight_pro_tier' ) ) {
	/**
	 * Return the current Fernlight Companion Pro tier.
	 *
	 * @return string
	 */
	function fernlight_pro_tier() {
		$tier = apply_filters( 'fernlight_pro_tier', 'free' );

		return is_string( $tier ) && '' !== $tier ? sanitize_key( $tier ) : 'free';
	}
}

if ( ! function_exists( 'fernlight_pro_tier_normalized' ) ) {
	/**
	 * Normalize a Fernlight Companion Pro tier.
	 *
	 * @param string $tier Raw tier value.
	 * @return string
	 */
	function fernlight_pro_tier_normalized( $tier ) {
		$current = is_string( $tier ) ? sanitize_key( $tier ) : '';

		return '' !== $current ? $current : 'free';
	}
}

if ( ! function_exists( 'fernlight_pro_tier_label' ) ) {
	/**
	 * Return the display label for a Fernlight Companion Pro tier.
	 *
	 * @param string $tier Tier slug.
	 * @return string
	 */
	function fernlight_pro_tier_label( $tier ) {
		$tier  = fernlight_pro_tier_normalized( $tier );
		$label = apply_filters( 'fernlight_pro_tier_label', ucfirst( $tier ), $tier );

		return is_string( $label ) && '' !== $label ? $label : ucfirst( $tier );
	}
}

if ( ! function_exists( 'fernlight_pro_pricing_url' ) ) {
	/**
	 * Return the Fernlight Companion Pro pricing URL.
	 *
	 * @return string
	 */
	function fernlight_pro_pricing_url() {
		return apply_filters( 'fernlight_pro_pricing_url', 'https://fernlighttheme.com/pricing' );
	}
}

if ( ! function_exists( 'fernlight_pro_support_url' ) ) {
	/**
	 * Return the Fernlight support URL.
	 *
	 * @return string
	 */
	function fernlight_pro_support_url() {
		return apply_filters( 'fernlight_pro_support_url', 'https://fernlighttheme.com/support' );
	}
}

if ( ! function_exists( 'fernlight_pro_upgrade_cta' ) ) {
	/**
	 * Return the upgrade call-to-action descriptor for the current tier.
	 *
	 * @param string $tier Current tier slug.
	 * @return array{label:string,url:string,class:string,icon:string,show_support:bool}
	 */
	function fernlight_pro_upgrade_cta( $tier ) {
		$tier    = fernlight_pro_tier_normalized( $tier );
		$default = array(
			'label'        => __( 'Explore Fernlight Companion Pro', 'fernlight-companion' ),
			'url'          => fernlight_pro_pricing_url(),
			'class'        => 'button-primary',
			'icon'         => 'dashicons-arrow-up-alt2',
			'show_support' => true,
		);
		$cta     = apply_filters( 'fernlight_pro_upgrade_cta', $default, $tier );

		return wp_parse_args( is_array( $cta ) ? $cta : array(), $default );
	}
}

if ( ! function_exists( 'fernlight_block_patterns' ) ) {
	/**
	 * Return Fernlight pattern slugs exposed by the active stack.
	 *
	 * @return string[]
	 */
	function fernlight_block_patterns() {
		$patterns = array();

		if ( class_exists( 'WP_Block_Patterns_Registry' ) ) {
			$registry = WP_Block_Patterns_Registry::get_instance();

			foreach ( $registry->get_all_registered() as $pattern ) {
				$slug = isset( $pattern['slug'] ) ? $pattern['slug'] : '';

				if ( 0 === strpos( $slug, 'fernlight/' ) ) {
					$patterns[] = $slug;
				}
			}
		}

		return apply_filters( 'fernlight_block_patterns', array_values( array_unique( $patterns ) ) );
	}
}

if ( ! function_exists( 'fernlight_style_variations' ) ) {
	/**
	 * Return Fernlight style-variation slugs exposed by the active stack.
	 *
	 * @return string[]
	 */
	function fernlight_style_variations() {
		$variations = array();
		$files      = glob( get_theme_file_path( 'styles/*.json' ) );

		if ( $files ) {
			foreach ( $files as $file ) {
				$variations[] = basename( $file, '.json' );
			}
		}

		return apply_filters( 'fernlight_style_variations', array_values( array_unique( $variations ) ) );
	}
}
