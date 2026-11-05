<?php
/**
 * License and tier wrapper for Fernlight Companion Pro.
 *
 * This class is intentionally small. It detects Freemius when the SDK is wired,
 * while still allowing local/dev use through stored options and filters.
 *
 * @package fernlight-companion
 */

defined( 'ABSPATH' ) || exit;

/**
 * Central license state wrapper.
 */
class Fernlight_Pro_License {

	/**
	 * Tier order from lowest to highest.
	 *
	 * @var string[]
	 */
	const TIERS = array( 'free', 'creator', 'agency' );

	/**
	 * Dev override flag.
	 *
	 * In local dev, set FERNLIGHT_PRO_DEV_MODE=true or pass
	 * fernlight_pro_license_tier=personal at runtime.
	 *
	 * @return bool
	 */
	public static function is_dev_override() {
		if ( defined( 'FERNLIGHT_PRO_DEV_MODE' ) && FERNLIGHT_PRO_DEV_MODE ) {
			return true;
		}

		// The stored option / filter only unlocks the dev tier on non-production
		// environments, so a stray option carried into production (e.g. cloned
		// from staging) cannot silently grant paid features. The wp-config
		// constant above remains authoritative for deliberate developer use.
		if ( function_exists( 'wp_get_environment_type' ) && 'production' === wp_get_environment_type() ) {
			return false;
		}

		$mode = get_option( 'fernlight_pro_dev_mode', false );
		return (bool) apply_filters( 'fernlight_pro_dev_mode', (bool) $mode );
	}

	/**
	 * Return the current license tier.
	 *
	 * @return string
	 */
	public static function get_tier() {
		$tier = self::freemius_tier();

		if ( '' === $tier ) {
			if ( self::is_dev_override() ) {
				$tier = get_option( 'fernlight_pro_license_tier', 'creator' );
			} else {
				$tier = 'free';
			}
		}

		$tier = is_string( $tier ) ? sanitize_key( $tier ) : 'free';

		if ( ! in_array( $tier, self::TIERS, true ) ) {
			$tier = 'free';
		}

		/**
		 * Filters the active Fernlight Companion Pro tier.
		 *
		 * @param string $tier Tier key.
		 */
		$filtered = apply_filters( 'fernlight_pro_license_tier', $tier );
		$filtered = is_string( $filtered ) ? sanitize_key( $filtered ) : '';

		// Re-validate after filtering so get_tier() always returns a known tier;
		// an override filter can still move between tiers, but never to garbage.
		return in_array( $filtered, self::TIERS, true ) ? $filtered : $tier;
	}

	/**
	 * Return a small, admin-safe license status payload.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_status_summary() {
		$tier = self::get_tier();
		$dev  = self::is_dev_override();
		$fs   = self::has_freemius();

		if ( $dev ) {
			$mode = __( 'Developer override', 'fernlight-companion' );
		} elseif ( $fs ) {
			$mode = __( 'Freemius connected', 'fernlight-companion' );
		} else {
			$mode = __( 'Manual fallback', 'fernlight-companion' );
		}

		/**
		 * Filters the license status payload.
		 *
		 * @param array<string, mixed> $status License status payload.
		 */
		return apply_filters(
			'fernlight_pro_license_status_summary',
			array(
				'tier'              => $tier,
				'source'            => $mode,
				'has_freemius'      => $fs,
				'dev_mode'          => $dev,
				'should_prompt_sdk' => ( ! $dev && ! $fs ),
			)
		);
	}

	/**
	 * Check whether the current tier is at least the requested tier.
	 *
	 * @param string $minimum Minimum tier.
	 * @return bool
	 */
	public static function is_at_least( $minimum ) {
		$tier_index    = array_search( self::get_tier(), self::TIERS, true );
		$minimum_index = array_search( sanitize_key( $minimum ), self::TIERS, true );

		if ( false === $tier_index || false === $minimum_index ) {
			return false;
		}

		return $tier_index >= $minimum_index;
	}

	/**
	 * Whether Freemius appears to be connected and active.
	 *
	 * @return bool
	 */
	public static function has_freemius() {
		return function_exists( 'fernlight_pro_fs' ) && is_object( fernlight_pro_fs() );
	}

	/**
	 * Return a Freemius plan slug when the SDK is available.
	 *
	 * @return string
	 */
	private static function freemius_tier() {
		if ( ! self::has_freemius() ) {
			return '';
		}

		$fs = fernlight_pro_fs();
		if ( ! is_object( $fs ) || ! method_exists( $fs, 'can_use_premium_code' ) ) {
			return '';
		}

		if ( ! $fs->can_use_premium_code() ) {
			return 'free';
		}

			$plan_name = '';
			$plan_slug = '';
			$plan_id   = '';
		$plan_data     = method_exists( $fs, 'get_plan' ) ? $fs->get_plan() : null;
		if ( is_object( $plan_data ) ) {
			$plan_name = isset( $plan_data->name ) ? (string) $plan_data->name : '';
			$plan_slug = isset( $plan_data->slug ) ? (string) $plan_data->slug : '';
			$plan_id   = isset( $plan_data->id ) ? (string) $plan_data->id : '';
		}

		if ( '' === $plan_slug && method_exists( $fs, 'get_plan_name' ) ) {
			$plan_name = (string) $fs->get_plan_name();
		}

		if ( '' === $plan_slug && method_exists( $fs, 'get_plan_id' ) ) {
			$plan_id = (string) $fs->get_plan_id();
		}

		if ( '' !== $plan_slug ) {
			$tier = sanitize_key( $plan_slug );
			return self::normalize_freemius_tier( $tier );
		}

		if ( '' !== $plan_name ) {
			$tier = sanitize_key( $plan_name );
			return self::normalize_freemius_tier( $tier );
		}

		if ( '' !== $plan_id && method_exists( $fs, 'get_plan' ) ) {
			$creator_ids = array_map( 'strval', (array) apply_filters( 'fernlight_pro_freemius_creator_plan_ids', array() ) );
			$agency_ids  = array_map( 'strval', (array) apply_filters( 'fernlight_pro_freemius_agency_plan_ids', array() ) );

			// Legacy: any pre-3-tier "business" plan id folds into agency.
			$legacy_business_ids = array_map( 'strval', (array) apply_filters( 'fernlight_pro_freemius_business_plan_ids', array() ) );

			if ( in_array( $plan_id, $agency_ids, true ) || in_array( $plan_id, $legacy_business_ids, true ) ) {
				return 'agency';
			}

			if ( in_array( $plan_id, $creator_ids, true ) ) {
				return 'creator';
			}
		}

		return 'creator';
	}

	/**
	 * Map any Freemius identifier into a Fernlight tier.
	 *
	 * @param string $tier Candidate tier slug from Freemius.
	 * @return string
	 */
	private static function normalize_freemius_tier( $tier ) {
		$tier = sanitize_key( $tier );

		if ( '' === $tier ) {
			return 'creator';
		}

		if ( in_array( $tier, self::TIERS, true ) ) {
			return $tier;
		}

		// Agency and any legacy "business"/"pro"/"agency"-flavored slug fold into agency.
		if ( strpos( $tier, 'agency' ) !== false || strpos( $tier, 'business' ) !== false || strpos( $tier, 'pro' ) !== false ) {
			return 'agency';
		}

		// Creator and any legacy "personal"/"starter" slug fold into creator.
		if ( strpos( $tier, 'creator' ) !== false || strpos( $tier, 'personal' ) !== false || strpos( $tier, 'starter' ) !== false ) {
			return 'creator';
		}

		return 'creator';
	}
}
