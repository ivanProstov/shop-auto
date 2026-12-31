<?php
/**
 * Складская строка текущего товара WooCommerce.
 *
 * @package Os
 */

$product = os_loop_product();
if ( ! $product ) {
	return;
}

$url      = $product->get_permalink();
$sku      = $product->get_sku() ? $product->get_sku() : (string) $product->get_id();
$in_stock = $product->is_in_stock();
$oem      = os_product_oem( $product );
$qty      = $product->managing_stock() ? max( 0, (int) $product->get_stock_quantity() ) : null;
?>
<article class="part-row">
	<a class="part-row__photo" href="<?php echo esc_url( $url ); ?>">
		<img src="<?php echo esc_url( os_product_image_url( $product ) ); ?>" alt="<?php echo esc_attr( $product->get_name() ); ?>" width="160" height="120" loading="lazy">
	</a>
	<div class="part-row__info">
		<p class="part-row__brand"><?php echo os_search_highlight( $sku ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></p>
		<h2><a href="<?php echo esc_url( $url ); ?>"><?php echo os_search_highlight( $product->get_name() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a></h2>
		<p class="part-row__sku">
			<?php if ( $oem ) : ?>
				OEM <?php echo os_search_highlight( $oem ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> ·
			<?php endif; ?>
			<a href="<?php echo esc_url( $url ); ?>"><?php esc_html_e( 'Открыть карточку', 'os' ); ?></a>
		</p>
	</div>
	<div class="part-row__meta">
		<?php if ( null !== $qty ) : ?>
			<p class="part-row__qty <?php echo $in_stock ? 'is-ok' : 'is-wait'; ?>">
				<?php
				echo esc_html(
					sprintf(
						/* translators: %d stock quantity */
						__( 'Остаток: %d шт.', 'os' ),
						$qty
					)
				);
				?>
			</p>
		<?php endif; ?>
		<?php if ( ! os_price_is_empty( $product->get_price() ) ) : ?>
			<p class="part-row__stock <?php echo $in_stock ? 'is-ok' : 'is-wait'; ?>"><?php echo esc_html( $in_stock ? __( 'В наличии', 'os' ) : __( 'Под заказ', 'os' ) ); ?></p>
			<p class="part-row__eta"><?php echo esc_html( os_product_eta_label( $product ) ); ?></p>
		<?php endif; ?>
	</div>
	<div class="part-row__buy">
		<strong><?php echo wp_kses_post( os_format_price_html( $product->get_price() ) ); ?></strong>
		<?php echo os_loop_action_button_html( $product ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
	</div>
</article>
