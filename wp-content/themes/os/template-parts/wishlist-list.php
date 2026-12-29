<?php
/**
 * Список избранного: строки товаров и пустое состояние.
 *
 * @package Os
 */

$wishlist_products = os_wishlist_products();
?>
<?php if ( $wishlist_products ) : ?>
	<div class="parts-list" data-wishlist-list>
		<?php foreach ( $wishlist_products as $wishlist_product ) : ?>
			<?php
			$wishlist_url   = $wishlist_product->get_permalink();
			$wishlist_sku   = $wishlist_product->get_sku() ? $wishlist_product->get_sku() : (string) $wishlist_product->get_id();
			$wishlist_oem   = os_product_oem( $wishlist_product );
			$wishlist_stock = $wishlist_product->is_in_stock();
			$wishlist_buy   = $wishlist_product->is_purchasable() && $wishlist_stock && $wishlist_product->is_type( 'simple' );
			?>
			<article class="part-row" data-wishlist-row data-product-id="<?php echo esc_attr( (string) $wishlist_product->get_id() ); ?>">
				<a class="part-row__photo" href="<?php echo esc_url( $wishlist_url ); ?>">
					<img src="<?php echo esc_url( os_product_image_url( $wishlist_product ) ); ?>" alt="<?php echo esc_attr( $wishlist_product->get_name() ); ?>" width="160" height="120" loading="lazy">
				</a>
				<div class="part-row__info">
					<p class="part-row__brand"><?php echo esc_html( os_product_brand( $wishlist_product ) . ' · ' . $wishlist_sku ); ?></p>
					<h2><a href="<?php echo esc_url( $wishlist_url ); ?>"><?php echo esc_html( $wishlist_product->get_name() ); ?></a></h2>
					<p class="part-row__sku">
						<?php if ( $wishlist_oem ) : ?>
							OEM <?php echo esc_html( $wishlist_oem ); ?> ·
						<?php endif; ?>
						<a href="<?php echo esc_url( $wishlist_url ); ?>"><?php esc_html_e( 'Открыть карточку', 'os' ); ?></a>
					</p>
				</div>
				<div class="part-row__meta">
					<p class="part-row__stock <?php echo $wishlist_stock ? 'is-ok' : 'is-wait'; ?>"><?php echo esc_html( os_product_stock_label( $wishlist_product ) ); ?></p>
					<p class="part-row__eta"><?php echo $wishlist_stock ? esc_html__( 'сегодня со склада', 'os' ) : esc_html__( 'поставка 2–3 дня', 'os' ); ?></p>
				</div>
				<div class="part-row__buy">
					<strong><?php echo wp_kses_post( os_format_price_html( $wishlist_product->get_price() ) ); ?></strong>
					<?php if ( $wishlist_product->is_type( 'simple' ) ) : ?>
						<?php echo os_cart_control_html( $wishlist_product, __( 'В корзину', 'os' ), $wishlist_buy ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<?php else : ?>
						<a class="btn btn--small" href="<?php echo esc_url( $wishlist_url ); ?>"><?php esc_html_e( 'Открыть', 'os' ); ?></a>
					<?php endif; ?>
					<button class="btn btn--ghost btn--small" type="button" data-wishlist-remove data-product-id="<?php echo esc_attr( (string) $wishlist_product->get_id() ); ?>">
						<?php esc_html_e( 'Убрать', 'os' ); ?>
					</button>
				</div>
			</article>
		<?php endforeach; ?>
	</div>
<?php else : ?>
	<div class="wishlist-empty" data-wishlist-empty>
		<p><?php esc_html_e( 'В избранном пока пусто. Откройте карточку товара и нажмите «Добавить в избранное».', 'os' ); ?></p>
		<a class="btn" href="<?php echo esc_url( os_shop_url() ); ?>"><?php esc_html_e( 'Перейти в каталог', 'os' ); ?></a>
	</div>
<?php endif; ?>
