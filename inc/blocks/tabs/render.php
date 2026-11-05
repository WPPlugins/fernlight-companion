<?php
/**
 * Fernlight Tabs block — server-side render.
 *
 * @package fernlight-companion
 *
 * @var array    $attributes Block attributes.
 * @var string   $content    Inner block content (unused).
 * @var WP_Block $block      Block instance.
 */

defined( 'ABSPATH' ) || exit;

$fernlight_tabs       = isset( $attributes['tabs'] ) ? (array) $attributes['tabs'] : array();
$fernlight_active_tab = isset( $attributes['activeTab'] ) ? absint( $attributes['activeTab'] ) : 0;
$fernlight_block_id   = 'fern-tabs-' . wp_unique_id();

if ( empty( $fernlight_tabs ) ) {
	return;
}

$fernlight_active_tab = max( 0, min( $fernlight_active_tab, count( $fernlight_tabs ) - 1 ) );

$fernlight_wrapper_attrs = get_block_wrapper_attributes(
	array(
		'class'          => 'fern-tabs',
		'data-fern-tabs' => (string) $fernlight_active_tab,
		'id'             => $fernlight_block_id,
	)
);
?>
<div <?php echo $fernlight_wrapper_attrs; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
	<div class="fern-tabs__nav" hidden role="tablist" aria-label="<?php esc_attr_e( 'Tabs', 'fernlight-companion' ); ?>">
		<?php foreach ( $fernlight_tabs as $fernlight_i => $fernlight_tab ) : ?>
			<?php
			$fernlight_tab_id   = esc_attr( $fernlight_block_id . '-tab-' . $fernlight_i );
			$fernlight_panel_id = esc_attr( $fernlight_block_id . '-panel-' . $fernlight_i );
			$fernlight_active   = ( $fernlight_i === $fernlight_active_tab );
			?>
			<button
				id="<?php echo esc_attr( $fernlight_tab_id ); ?>"
				class="fern-tabs__btn<?php echo $fernlight_active ? ' is-active' : ''; ?>"
				type="button"
				role="tab"
				aria-selected="<?php echo $fernlight_active ? 'true' : 'false'; ?>"
				aria-controls="<?php echo esc_attr( $fernlight_panel_id ); ?>"
				tabindex="<?php echo $fernlight_active ? '0' : '-1'; ?>"
			>
				<?php echo esc_html( isset( $fernlight_tab['label'] ) ? $fernlight_tab['label'] : '' ); ?>
			</button>
		<?php endforeach; ?>
	</div>

	<?php foreach ( $fernlight_tabs as $fernlight_i => $fernlight_tab ) : ?>
		<?php
		$fernlight_tab_id   = esc_attr( $fernlight_block_id . '-tab-' . $fernlight_i );
		$fernlight_panel_id = esc_attr( $fernlight_block_id . '-panel-' . $fernlight_i );
		$fernlight_active   = ( $fernlight_i === $fernlight_active_tab );
		?>
		<div
			id="<?php echo esc_attr( $fernlight_panel_id ); ?>"
			class="fern-tabs__panel<?php echo $fernlight_active ? ' is-active' : ''; ?>"
			data-tab-label="<?php echo esc_attr( $fernlight_tab_id ); ?>"
		>
			<h3 class="fern-tabs__fallback-label"><?php echo esc_html( isset( $fernlight_tab['label'] ) ? $fernlight_tab['label'] : '' ); ?></h3>
			<?php
			if ( ! empty( $fernlight_tab['content'] ) ) {
				echo wp_kses_post( $fernlight_tab['content'] );
			}
			?>
		</div>
	<?php endforeach; ?>
</div>
