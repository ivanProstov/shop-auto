<?php
/**
 * Блок заказа справа от списка корзины.
 *
 * @package Os
 */

defined( 'ABSPATH' ) || exit;

$items_count = WC()->cart->get_cart_contents_count();
$coupons     = WC()->cart->get_coupons();
$tax_total   = (float) WC()->cart->get_taxes_total();
?>
<aside class="cart-order" data-cart-summary>
	<?php do_action( 'woocommerce_before_cart_totals' ); ?>
	<h2><?php esc_html_e( 'Ваш заказ', 'os' ); ?></h2>
	<dl class="cart-order__rows">
		<div>
			<dt><?php esc_html_e( 'Всего', 'os' ); ?></dt>
			<dd>
				<?php echo esc_html( sprintf( __( '%d шт.', 'os' ), $items_count ) ); ?>
			</dd>
		</div>
		<div>
			<dt><?php esc_html_e( 'Стоимость товаров в заказе', 'os' ); ?></dt>
			<dd><?php echo wp_kses_post( os_format_price_html( WC()->cart->get_displayed_subtotal() ) ); ?></dd>
		</div>
		<?php foreach ( $coupons as $code => $coupon ) : ?>
			<div>
				<dt><?php echo esc_html( wc_cart_totals_coupon_label( $coupon, false ) ); ?></dt>
				<dd><?php wc_cart_totals_coupon_html( $coupon ); ?></dd>
			</div>
		<?php endforeach; ?>
		<?php if ( wc_tax_enabled() && $tax_total > 0 ) : ?>
			<div>
				<dt><?php echo esc_html( WC()->countries->tax_or_vat() ); ?></dt>
				<dd><?php echo wp_kses_post( os_format_price_html( $tax_total ) ); ?></dd>
			</div>
		<?php endif; ?>
	</dl>
	<?php if ( wc_coupons_enabled() ) : ?>
		<form class="cart-order__coupon" method="post" action="<?php echo esc_url( os_cart_page_url( os_cart_current_page() ) ); ?>">
			<label class="screen-reader-text" for="coupon_code"><?php esc_html_e( 'Промокод или купон', 'os' ); ?></label>
			<input type="hidden" name="cart-page" value="<?php echo esc_attr( (string) os_cart_current_page() ); ?>">
			<input type="text" name="coupon_code" id="coupon_code" value="" placeholder="<?php esc_attr_e( 'Промокод или купон', 'os' ); ?>">
			<button class="btn btn--ghost" type="submit" name="apply_coupon" value="<?php esc_attr_e( 'Применить', 'os' ); ?>"><?php esc_html_e( 'Применить', 'os' ); ?></button>
			<?php wp_nonce_field( 'woocommerce-cart', 'woocommerce-cart-nonce' ); ?>
		</form>
	<?php endif; ?>
	<p class="cart-order__total">
		<span><?php esc_html_e( 'Итого к оплате', 'os' ); ?></span>
		<strong data-cart-total><?php echo wp_kses_post( os_format_price_html( WC()->cart->get_total( 'edit' ) ) ); ?></strong>
	</p>
	<?php if ( os_quick_checkout_enabled() ) : ?>
		<button class="btn cart-order__checkout" type="button" data-quick-checkout-open><?php esc_html_e( 'Оформить заказ', 'os' ); ?></button>
	<?php else : ?>
		<a class="btn cart-order__checkout" href="<?php echo esc_url( wc_get_checkout_url() ); ?>"><?php esc_html_e( 'Перейти к оформлению', 'os' ); ?></a>
	<?php endif; ?>
	<?php do_action( 'woocommerce_after_cart_totals' ); ?>
</aside>
