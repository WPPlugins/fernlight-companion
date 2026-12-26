<?php
/**
 * Server-render: fernlight/newsletter.
 *
 * Connects to an email provider through either a standard form action URL or
 * a shortcode registered by an installed newsletter plugin. Provider scripts
 * and arbitrary embed HTML are deliberately not stored in block attributes.
 *
 * @package fernlight-companion
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$fernlight_heading        = isset( $attributes['heading'] ) ? trim( (string) $attributes['heading'] ) : __( 'Less clutter. More clarity.', 'fernlight-companion' );
$fernlight_intro          = isset( $attributes['intro'] ) ? trim( (string) $attributes['intro'] ) : __( 'One or two short emails a week. Practical, never preachy. Unsubscribe whenever.', 'fernlight-companion' );
$fernlight_button_text    = isset( $attributes['buttonText'] ) ? trim( (string) $attributes['buttonText'] ) : __( 'Send it', 'fernlight-companion' );
$fernlight_fineprint      = isset( $attributes['fineprint'] ) ? trim( (string) $attributes['fineprint'] ) : __( 'No spam. No selling your address. Unsubscribe in one click.', 'fernlight-companion' );
$fernlight_variant        = isset( $attributes['variant'] ) && 'compact' === $attributes['variant'] ? 'compact' : 'default';
$fernlight_form_action    = isset( $attributes['formAction'] ) ? trim( (string) $attributes['formAction'] ) : '';
$fernlight_field_name     = isset( $attributes['emailFieldName'] ) ? preg_replace( '/[^A-Za-z0-9_\-\[\]]/', '', (string) $attributes['emailFieldName'] ) : 'email';
$fernlight_form_shortcode = isset( $attributes['formShortcode'] ) ? trim( (string) $attributes['formShortcode'] ) : '';

if ( '' === $fernlight_field_name ) {
	$fernlight_field_name = 'email';
}

$fernlight_class = 'fern-newsletter';
if ( 'compact' === $fernlight_variant ) {
	$fernlight_class .= ' fern-newsletter--compact';
}

$fernlight_wrapper_attributes = get_block_wrapper_attributes( array( 'class' => $fernlight_class ) );
$fernlight_input_id           = wp_unique_id( 'fernlight-newsletter-email-' );
$fernlight_shortcode_tag      = '';

if ( preg_match( '/^\s*\[([A-Za-z0-9_-]+)/', $fernlight_form_shortcode, $fernlight_shortcode_match ) ) {
	$fernlight_shortcode_tag = $fernlight_shortcode_match[1];
}
$fernlight_has_shortcode = '' !== $fernlight_shortcode_tag && shortcode_exists( $fernlight_shortcode_tag );
?>
<section <?php echo $fernlight_wrapper_attributes; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
	<div class="fern-newsletter-inner">
		<?php if ( '' !== $fernlight_heading ) : ?>
			<h2 class="fern-newsletter-heading">
			<?php
			echo wp_kses(
				$fernlight_heading,
				array(
					'em'     => array(),
					'strong' => array(),
				)
			);
			?>
											</h2>
		<?php endif; ?>
		<?php if ( '' !== $fernlight_intro ) : ?>
			<p class="fern-newsletter-intro"><?php echo wp_kses_post( $fernlight_intro ); ?></p>
		<?php endif; ?>
		<?php if ( $fernlight_has_shortcode ) : ?>
			<div class="fern-ml-form">
				<?php echo do_shortcode( $fernlight_form_shortcode ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Registered shortcodes own their rendered output. ?>
			</div>
		<?php elseif ( '' !== $fernlight_form_action ) : ?>
			<form class="fern-newsletter-row" action="<?php echo esc_url( $fernlight_form_action ); ?>" method="post">
				<label class="screen-reader-text" for="<?php echo esc_attr( $fernlight_input_id ); ?>"><?php esc_html_e( 'Email address', 'fernlight-companion' ); ?></label>
				<input id="<?php echo esc_attr( $fernlight_input_id ); ?>" class="fern-newsletter-input" type="email" name="<?php echo esc_attr( $fernlight_field_name ); ?>" autocomplete="email" placeholder="<?php echo esc_attr_x( 'Email address', 'newsletter form field placeholder', 'fernlight-companion' ); ?>" required>
				<button class="fern-newsletter-button" type="submit"><?php echo esc_html( $fernlight_button_text ); ?></button>
			</form>
		<?php else : ?>
			<div class="fern-newsletter-row" data-newsletter-placeholder="true">
				<input class="fern-newsletter-input" type="email" placeholder="<?php echo esc_attr_x( 'Email address', 'newsletter form field placeholder', 'fernlight-companion' ); ?>" disabled>
				<button class="fern-newsletter-button" type="button" disabled><?php echo esc_html( $fernlight_button_text ); ?></button>
			</div>
		<?php endif; ?>
		<?php if ( '' !== $fernlight_fineprint ) : ?>
			<p class="fern-newsletter-fineprint"><?php echo esc_html( $fernlight_fineprint ); ?></p>
		<?php endif; ?>
	</div>
</section>
