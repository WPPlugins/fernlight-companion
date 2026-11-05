<?php
/**
 * Companion edition information and premium license management.
 *
 * @package fernlight-companion
 */

defined( 'ABSPATH' ) || exit;

/**
 * Whether this install includes the premium module.
 *
 * @return bool
 */
function fernlight_companion_has_premium_package() {
	return file_exists( FERNLIGHT_COMPANION_DIR . 'premium/fernlight-pro.php' );
}

/**
 * Explain native package replacement or manage an installed premium license.
 *
 * @return void
 */
function fernlight_companion_render_license_tab() {
	?>
	<h2><?php esc_html_e( 'Companion Pro', 'fernlight-companion' ); ?></h2>
	<?php
	if ( ! fernlight_companion_has_premium_package() ) {
		?>
		<p><?php esc_html_e( 'Companion is one plugin with free and premium editions. All features in this free edition work without a license.', 'fernlight-companion' ); ?></p>
		<ol>
			<li><?php esc_html_e( 'Purchase Pro and download the premium Companion ZIP from your customer account or purchase receipt.', 'fernlight-companion' ); ?></li>
			<li><?php esc_html_e( 'Go to Plugins → Add New Plugin → Upload Plugin. Choose the premium ZIP, then select Replace current with uploaded.', 'fernlight-companion' ); ?></li>
			<li><?php esc_html_e( 'Return to License & Pro to activate your license. Your content and settings remain in place, with one Companion plugin installed.', 'fernlight-companion' ); ?></li>
		</ol>
		<p><a class="button button-primary" href="<?php echo esc_url( function_exists( 'fernlight_pro_pricing_url' ) ? fernlight_pro_pricing_url() : 'https://fernlighttheme.com/pricing' ); ?>"><?php esc_html_e( 'Explore Pro plans', 'fernlight-companion' ); ?></a></p>
		<?php
		return;
	}

	if ( defined( 'FERNLIGHT_PRO_FILE' ) && FERNLIGHT_PRO_FILE !== FERNLIGHT_COMPANION_FILE ) {
		echo '<p>' . esc_html__( 'The retired Fernlight Pro add-on is still active. Deactivate that add-on to use this combined Companion premium edition.', 'fernlight-companion' ) . '</p>';
		return;
	}

	$fs = function_exists( 'fernlight_pro_fs' ) ? fernlight_pro_fs() : null;
	if ( ! is_object( $fs ) ) {
		echo '<p>' . esc_html__( 'License management is unavailable. Free Companion features remain available.', 'fernlight-companion' ) . '</p>';
		return;
	}

	printf(
		'<p><a class="button button-primary" href="%1$s">%2$s</a></p>',
		esc_url( $fs->is_registered() ? $fs->get_account_url() : $fs->get_reconnect_url() ),
		esc_html__( 'Activate or manage license', 'fernlight-companion' )
	);
	echo '<p>' . esc_html__( 'The premium edition is installed. Your license enables eligible Pro features and licensed updates through Freemius. Free features remain available without a paid license.', 'fernlight-companion' ) . '</p>';
}
