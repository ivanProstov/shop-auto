<?php
/**
 * Корзина: список товаров с выбором и удалением.
 *
 * @package Os
 */

defined( 'ABSPATH' ) || exit;

do_action( 'woocommerce_before_cart' );

$cart_items  = os_cart_visible_items();
$cart_total  = count( $cart_items );
$cart_pages  = os_cart_page_count( $cart_total );
$cart_page   = os_cart_current_page();
$cart_offset = ( $cart_page - 1 ) * os_cart_per_page();
$cart_slice  = array_slice( $cart_items, $cart_offset, os_cart_per_page(), true );
$cart_from   = $cart_total ? $cart_offset + 1 : 0;
$cart_to     = min( $cart_total, $cart_offset + count( $cart_slice ) );
?>
<form class="woocommerce-cart-form cart-page" action="<?php echo esc_url( os_cart_page_url( $cart_page ) ); ?>" method="post">
	<?php do_action( 'woocommerce_before_cart_table' ); ?>
	<input type="hidden" name="cart-page" value="<?php echo esc_attr( (string) $cart_page ); ?>">
	<div class="cart-toolbar">
		<label class="cart-check">
			<input type="checkbox" data-cart-select-all checked>
			<span><?php esc_html_e( 'Выбрать все', 'os' ); ?></span>
		</label>
		<button class="cart-toolbar__delete" type="button" data-cart-delete-selected><?php esc_html_e( 'Удалить', 'os' ); ?></button>
	</div>
	<div class="cart-list" data-cart-list>
		<?php do_action( 'woocommerce_before_cart_contents' ); ?>
		<?php
		foreach ( $cart_slice as $cart_item_key => $cart_item ) {
			$product    = apply_filters( 'woocommerce_cart_item_product', $cart_item['data'], $cart_item, $cart_item_key );
			$product_id = apply_filters( 'woocommerce_cart_item_product_id', $cart_item['product_id'], $cart_item, $cart_item_key );
			$visible    = apply_filters( 'woocommerce_cart_item_visible', true, $cart_item, $cart_item_key );

			if ( ! $product instanceof WC_Product || ! $product->exists() || $cart_item['quantity'] <= 0 || ! $visible ) {
				continue;
			}

			$product_name      = apply_filters( 'woocommerce_cart_item_name', WC()->cart->get_item_product_name( $cart_item, $product ), $cart_item, $cart_item_key );
			$product_permalink = apply_filters( 'woocommerce_cart_item_permalink', $product->is_visible() ? $product->get_permalink( $cart_item ) : '', $cart_item, $cart_item_key );
			$sku               = $product->get_sku() ? $product->get_sku() : (string) $product_id;
			$quantity          = (int) $cart_item['quantity'];
			$line_total        = os_format_price_html( (float) $product->get_price() * $quantity );
			$regular_price     = (float) $product->get_regular_price();
			$current_price     = (float) $product->get_price();
			$thumbnail         = apply_filters(
				'woocommerce_cart_item_thumbnail',
				sprintf(
					'<img src="%s" alt="%s" width="88" height="66" loading="lazy">',
					esc_url( os_product_image_url( $product ) ),
					esc_attr( $product->get_name() )
				),
				$cart_item,
				$cart_item_key
			);
			$max_quantity = $product->is_sold_individually() ? 1 : $product->get_max_purchase_quantity();
			$min_quantity = $product->is_sold_individually() ? 1 : 0;
			$in_wishlist  = os_wishlist_has( $product_id );
			$wish_label   = $in_wishlist ? __( 'В избранном', 'os' ) : __( 'В избранное', 'os' );
			?>
			<article class="cart-row woocommerce-cart-form__cart-item <?php echo esc_attr( apply_filters( 'woocommerce_cart_item_class', 'cart_item', $cart_item, $cart_item_key ) ); ?>" data-cart-key="<?php echo esc_attr( $cart_item_key ); ?>">
				<label class="cart-check cart-row__check">
					<input type="checkbox" data-cart-select value="<?php echo esc_attr( $cart_item_key ); ?>" checked>
					<span class="screen-reader-text"><?php echo esc_html( sprintf( __( 'Выбрать %s', 'os' ), wp_strip_all_tags( $product_name ) ) ); ?></span>
				</label>
				<?php if ( $product_permalink ) : ?>
					<a class="cart-row__photo" href="<?php echo esc_url( $product_permalink ); ?>"><?php echo $thumbnail; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
				<?php else : ?>
					<span class="cart-row__photo"><?php echo $thumbnail; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
				<?php endif; ?>
				<div class="cart-row__body">
					<strong>
						<?php if ( $product_permalink ) : ?>
							<a href="<?php echo esc_url( $product_permalink ); ?>"><?php echo wp_kses_post( $product_name ); ?></a>
						<?php else : ?>
							<?php echo wp_kses_post( $product_name ); ?>
						<?php endif; ?>
					</strong>
					<p class="cart-row__meta"><?php echo esc_html( $sku ); ?></p>
					<?php echo wc_get_formatted_cart_item_data( $cart_item ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<div class="cart-row__links">
						<button
							class="cart-row__wish<?php echo $in_wishlist ? ' is-active' : ''; ?>"
							type="button"
							data-wishlist
							data-product-id="<?php echo esc_attr( (string) $product_id ); ?>"
							data-wishlist-on="<?php echo esc_attr__( 'В избранном', 'os' ); ?>"
							data-wishlist-off="<?php echo esc_attr__( 'В избранное', 'os' ); ?>"
							aria-pressed="<?php echo $in_wishlist ? 'true' : 'false'; ?>"
						><?php echo esc_html( $wish_label ); ?></button>
						<button class="cart-row__remove" type="button" data-cart-remove><?php esc_html_e( 'Удалить', 'os' ); ?></button>
					</div>
				</div>
				<div class="cart-row__buy">
					<div class="cart-row__qty">
						<div class="qty" data-cart-page-qty>
							<button type="button" data-cart-page-minus aria-label="<?php echo esc_attr( 1 === $quantity ? __( 'Удалить из корзины', 'os' ) : __( 'Уменьшить количество', 'os' ) ); ?>">
								<?php if ( 1 === $quantity ) : ?>
									<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
										<path d="M4 7h16"></path>
										<path d="M9 7V5h6v2"></path>
										<path d="M7 7l1 13h8l1-13"></path>
									</svg>
								<?php else : ?>
									<span aria-hidden="true">−</span>
								<?php endif; ?>
							</button>
							<input
								type="number"
								name="cart[<?php echo esc_attr( $cart_item_key ); ?>][qty]"
								value="<?php echo esc_attr( (string) $quantity ); ?>"
								min="<?php echo esc_attr( (string) $min_quantity ); ?>"
								<?php echo $max_quantity > 0 ? 'max="' . esc_attr( (string) $max_quantity ) . '"' : ''; ?>
								step="1"
								inputmode="numeric"
								aria-label="<?php echo esc_attr( sprintf( __( 'Количество: %s', 'os' ), wp_strip_all_tags( $product_name ) ) ); ?>"
							>
							<button type="button" data-cart-page-plus aria-label="<?php esc_attr_e( 'Увеличить количество', 'os' ); ?>" <?php disabled( $max_quantity > 0 && $quantity >= $max_quantity ); ?>>+</button>
						</div>
						<p class="cart-row__stock"><?php echo esc_html( os_product_stock_label( $product ) ); ?></p>
					</div>
					<div class="cart-row__price">
						<?php if ( $product->is_on_sale() && $regular_price > $current_price ) : ?>
							<span class="cart-row__old"><?php echo wp_kses_post( os_format_price_html( $regular_price * $quantity ) ); ?></span>
						<?php endif; ?>
						<strong class="cart-row__sum"><?php echo wp_kses_post( $line_total ); ?></strong>
					</div>
				</div>
			</article>
			<?php
		}
		?>
		<?php do_action( 'woocommerce_cart_contents' ); ?>
		<?php if ( $cart_pages > 1 ) : ?>
			<nav class="woocommerce-pagination cart-pagination" aria-label="<?php esc_attr_e( 'Страницы корзины', 'os' ); ?>">
				<p class="cart-pagination__status">
					<?php
					echo esc_html(
						sprintf(
							/* translators: 1: first item number, 2: last item number, 3: total items */
							__( 'Товары %1$d–%2$d из %3$d', 'os' ),
							$cart_from,
							$cart_to,
							$cart_total
						)
					);
					?>
				</p>
				<?php
				echo wp_kses_post(
					paginate_links(
						array(
							'base'      => esc_url_raw( add_query_arg( 'cart-page', '%#%', wc_get_cart_url() ) ),
							'format'    => '',
							'current'   => $cart_page,
							'total'     => $cart_pages,
							'prev_text' => __( 'Назад', 'os' ),
							'next_text' => __( 'Вперёд', 'os' ),
							'type'      => 'list',
						)
					)
				);
				?>
			</nav>
		<?php endif; ?>
	</div>
	<div class="cart-page__actions">
		<button type="submit" class="screen-reader-text" name="update_cart" value="<?php esc_attr_e( 'Обновить корзину', 'os' ); ?>"><?php esc_html_e( 'Обновить корзину', 'os' ); ?></button>
		<?php wp_nonce_field( 'woocommerce-cart', 'woocommerce-cart-nonce' ); ?>
	</div>
	<?php do_action( 'woocommerce_after_cart_table' ); ?>
</form>
<?php do_action( 'woocommerce_before_cart_collaterals' ); ?>
<div class="cart-collaterals">
	<?php do_action( 'woocommerce_cart_collaterals' ); ?>
</div>
<?php
do_action( 'woocommerce_after_cart' );
