<?php
/**
 * Страница «Заказ принят».
 *
 * @package Os
 *
 * @var WC_Order|false $order
 */

defined( 'ABSPATH' ) || exit;

$shop_url = os_catalog_url();
?>
<div class="woocommerce-order order-received">
	<?php if ( $order instanceof WC_Order ) : ?>
		<?php do_action( 'woocommerce_before_thankyou', $order->get_id() ); ?>

		<?php
		$is_failed  = $order->has_status( 'failed' );
		$item_count = count( $order->get_items() );
		$mod10      = $item_count % 10;
		$mod100     = $item_count % 100;
		$items_word = 'позиций';

		if ( 1 === $mod10 && 11 !== $mod100 ) {
			$items_word = 'позиция';
		} elseif ( $mod10 >= 2 && $mod10 <= 4 && ( $mod100 < 12 || $mod100 > 14 ) ) {
			$items_word = 'позиции';
		}
		?>

		<div class="order-received__hero">
			<section class="order-received__status<?php echo $is_failed ? ' order-received__status--fail' : ''; ?>">
				<p class="eyebrow"><?php echo $is_failed ? esc_html__( 'Заказ', 'os' ) : esc_html__( 'Заказ оформлен', 'os' ); ?></p>
				<h1><?php echo $is_failed ? esc_html__( 'Оплата не прошла', 'os' ) : esc_html__( 'Заказ принят', 'os' ); ?></h1>
				<?php if ( $is_failed ) : ?>
					<p class="order-received__lead"><?php esc_html_e( 'Заказ не удалось подтвердить. Можно вернуться в магазин и оформить его ещё раз.', 'os' ); ?></p>
				<?php else : ?>
					<p class="order-received__promise"><?php esc_html_e( 'Мы с вами свяжемся для подтверждения заказа', 'os' ); ?></p>
				<?php endif; ?>
			</section>

			<aside class="order-received__details">
				<h2><?php esc_html_e( 'Детали', 'os' ); ?></h2>
				<dl class="order-received__meta">
					<div>
						<dt><?php esc_html_e( 'Номер', 'os' ); ?></dt>
						<dd><?php echo esc_html( $order->get_order_number() ); ?></dd>
					</div>
					<div>
						<dt><?php esc_html_e( 'Дата', 'os' ); ?></dt>
						<dd><?php echo esc_html( wc_format_datetime( $order->get_date_created() ) ); ?></dd>
					</div>
					<?php if ( $order->get_billing_first_name() ) : ?>
						<div>
							<dt><?php esc_html_e( 'Имя', 'os' ); ?></dt>
							<dd><?php echo esc_html( $order->get_billing_first_name() ); ?></dd>
						</div>
					<?php endif; ?>
					<?php if ( $order->get_billing_phone() ) : ?>
						<div>
							<dt><?php esc_html_e( 'Телефон', 'os' ); ?></dt>
							<dd><?php echo esc_html( $order->get_billing_phone() ); ?></dd>
						</div>
					<?php endif; ?>
					<div class="order-received__meta-total">
						<dt><?php esc_html_e( 'Итого', 'os' ); ?></dt>
						<dd><?php echo wp_kses_post( os_format_price_html( (float) $order->get_total() ) ); ?></dd>
					</div>
				</dl>
			</aside>
		</div>

		<div class="order-received__actions">
			<a class="btn order-received__shop" href="<?php echo esc_url( $shop_url ); ?>"><?php esc_html_e( 'Вернуться в магазин', 'os' ); ?></a>
			<?php if ( $is_failed ) : ?>
				<a class="btn btn--ghost" href="<?php echo esc_url( $order->get_checkout_payment_url() ); ?>"><?php esc_html_e( 'Оплатить заказ', 'os' ); ?></a>
			<?php endif; ?>
		</div>

		<?php if ( $item_count > 0 ) : ?>
			<details class="order-received__goods">
				<summary>
					<span class="order-received__goods-title"><?php esc_html_e( 'Состав заказа', 'os' ); ?></span>
					<span class="order-received__goods-meta">
						<span><?php echo esc_html( $item_count . ' ' . $items_word ); ?></span>
						<span class="order-received__goods-toggle" aria-hidden="true"></span>
					</span>
				</summary>
				<ul class="order-received__items">
					<?php foreach ( $order->get_items() as $item ) : ?>
						<?php
						$product   = $item->get_product();
						$permalink = $product instanceof WC_Product ? $product->get_permalink() : '';
						$image     = $product instanceof WC_Product ? os_product_image_url( $product ) : '';
						?>
						<li class="order-received__item">
							<?php if ( $permalink ) : ?>
								<a class="order-received__photo" href="<?php echo esc_url( $permalink ); ?>">
									<img src="<?php echo esc_url( $image ); ?>" alt="" width="72" height="54" loading="lazy">
								</a>
							<?php else : ?>
								<span class="order-received__photo">
									<img src="<?php echo esc_url( $image ); ?>" alt="" width="72" height="54" loading="lazy">
								</span>
							<?php endif; ?>
							<div class="order-received__info">
								<?php if ( $permalink ) : ?>
									<a href="<?php echo esc_url( $permalink ); ?>"><?php echo esc_html( $item->get_name() ); ?></a>
								<?php else : ?>
									<strong><?php echo esc_html( $item->get_name() ); ?></strong>
								<?php endif; ?>
								<p><?php echo esc_html( sprintf( __( '%d шт.', 'os' ), $item->get_quantity() ) ); ?></p>
							</div>
							<strong class="order-received__sum"><?php echo wp_kses_post( os_format_price_html( (float) $item->get_total() ) ); ?></strong>
						</li>
					<?php endforeach; ?>
				</ul>
			</details>
		<?php endif; ?>

		<?php do_action( 'woocommerce_thankyou_' . $order->get_payment_method(), $order->get_id() ); ?>
	<?php else : ?>
		<section class="order-received__status">
			<p class="eyebrow"><?php esc_html_e( 'Заказ', 'os' ); ?></p>
			<h1><?php esc_html_e( 'Заказ принят', 'os' ); ?></h1>
			<p class="order-received__promise"><?php esc_html_e( 'Мы с вами свяжемся для подтверждения заказа', 'os' ); ?></p>
		</section>
		<div class="order-received__actions">
			<a class="btn order-received__shop" href="<?php echo esc_url( $shop_url ); ?>"><?php esc_html_e( 'Вернуться в магазин', 'os' ); ?></a>
		</div>
	<?php endif; ?>
</div>
