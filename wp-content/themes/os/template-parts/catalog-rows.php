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
$oem      = $product->get_meta( '_oem' );
?>
<article class="part-row">
	<a class="part-row__photo" href="<?php echo esc_url( $url ); ?>">
		<img src="<?php echo esc_url( os_product_image_url( $product ) ); ?>" alt="<?php echo esc_attr( $product->get_name() ); ?>" width="160" height="120" loading="lazy">
	</a>
	<div class="part-row__info">
		<p class="part-row__brand"><?php echo esc_html( $sku ); ?></p>
		<h2><a href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $product->get_name() ); ?></a></h2>
		<p class="part-row__sku">
			<?php if ( $oem ) : ?>
				OEM <?php echo esc_html( $oem ); ?> ·
			<?php endif; ?>
			<a href="<?php echo esc_url( $url ); ?>"><?php esc_html_e( 'Открыть карточку', 'os' ); ?></a>
		</p>
	</div>
	<div class="part-row__meta">
		<p class="part-row__stock <?php echo $in_stock ? 'is-ok' : 'is-wait'; ?>"><?php echo esc_html( os_product_stock_label( $product ) ); ?></p>
		<p class="part-row__eta"><?php echo $in_stock ? esc_html__( 'сегодня со склада', 'os' ) : esc_html__( 'поставка 2–3 дня', 'os' ); ?></p>
	</div>
	<div class="part-row__buy">
		<strong><?php echo wp_kses_post( wc_price( $product->get_price() ) ); ?></strong>
		<a class="btn btn--small" href="<?php echo esc_url( $url ); ?>"><?php esc_html_e( 'Открыть', 'os' ); ?></a>
	</div>
</article>
