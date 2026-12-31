<?php
/**
 * Пустая корзина.
 *
 * @package Os
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="empty-state" data-cart-empty>
	<p><?php esc_html_e( 'Корзина пуста. Откройте каталог и добавьте детали.', 'os' ); ?></p>
	<a class="btn" href="<?php echo esc_url( os_catalog_url() ); ?>"><?php esc_html_e( 'В каталог', 'os' ); ?></a>
</div>
