<?php
/**
 * Карточка товара WooCommerce: фото, описание, цена, корзина и избранное.
 *
 * @package Os
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<main id="main" class="wrap parts-page">
	<?php os_breadcrumbs(); ?>

	<?php
	while ( have_posts() ) :
		the_post();
		$product = wc_get_product( get_the_ID() );
		if ( ! $product ) {
			continue;
		}

		$sku         = $product->get_sku() ? $product->get_sku() : (string) $product->get_id();
		$oem         = $product->get_meta( '_oem' );
		$gallery     = os_product_gallery_items( $product );
		$in_wishlist = os_wishlist_has( $product->get_id() );
		$can_buy     = $product->is_purchasable() && $product->is_in_stock();
		$lead        = $product->get_short_description();
		$details     = $product->get_description();
		?>
		<article class="sku-sheet" itemscope itemtype="https://schema.org/Product">
			<header class="sku-sheet__head">
				<div class="sku-codes">
					<span><?php esc_html_e( 'Арт.', 'os' ); ?> <b itemprop="sku"><?php echo esc_html( $sku ); ?></b></span>
					<?php if ( $oem ) : ?>
						<span>OEM <b itemprop="mpn"><?php echo esc_html( $oem ); ?></b></span>
					<?php endif; ?>
				</div>
				<?php woocommerce_template_single_title(); ?>
				<?php if ( $lead ) : ?>
					<div itemprop="description"><?php echo wp_kses_post( wpautop( $lead ) ); ?></div>
				<?php endif; ?>
			</header>
			<div class="sku-sheet__grid">
				<div class="sku-photo" data-product-gallery>
					<img
						class="sku-gallery__main"
						data-gallery-main
						src="<?php echo esc_url( $gallery[0]['full'] ); ?>"
						alt="<?php echo esc_attr( $gallery[0]['alt'] ? $gallery[0]['alt'] : $product->get_name() ); ?>"
					>
					<?php if ( count( $gallery ) > 1 ) : ?>
						<div class="sku-gallery__thumbs" role="list">
							<?php foreach ( $gallery as $index => $image ) : ?>
								<button
									class="sku-gallery__thumb<?php echo 0 === $index ? ' is-active' : ''; ?>"
									type="button"
									data-gallery-thumb
									data-full="<?php echo esc_url( $image['full'] ); ?>"
									data-alt="<?php echo esc_attr( $image['alt'] ? $image['alt'] : $product->get_name() ); ?>"
									aria-label="<?php echo esc_attr( sprintf( __( 'Фото %d', 'os' ), $index + 1 ) ); ?>"
								>
									<img src="<?php echo esc_url( $image['thumb'] ); ?>" alt="">
								</button>
							<?php endforeach; ?>
						</div>
					<?php endif; ?>
				</div>
				<div class="sku-main">
					<section class="sku-block sku-block--plain">
						<h2><?php esc_html_e( 'Основная информация', 'os' ); ?></h2>
						<dl class="sku-specs">
							<div><dt><?php esc_html_e( 'Артикул', 'os' ); ?></dt><dd><?php echo esc_html( $sku ); ?></dd></div>
							<div><dt><?php esc_html_e( 'Склад', 'os' ); ?></dt><dd><?php echo esc_html( os_product_stock_label( $product ) ); ?></dd></div>
						</dl>
					</section>
					<?php if ( $details && wp_strip_all_tags( $details ) !== wp_strip_all_tags( $lead ) ) : ?>
						<section class="sku-block sku-block--plain sku-desc">
							<h2><?php esc_html_e( 'Описание', 'os' ); ?></h2>
							<div><?php echo wp_kses_post( wpautop( $details ) ); ?></div>
						</section>
					<?php endif; ?>
					<section class="sku-fit">
						<div>
							<p class="eyebrow"><?php esc_html_e( 'Проверка применяемости', 'os' ); ?></p>
							<h2><?php esc_html_e( 'Автомобиль не выбран', 'os' ); ?></h2>
							<p><?php esc_html_e( 'Выберите машину, чтобы сразу увидеть, встанет ли деталь.', 'os' ); ?></p>
						</div>
						<a class="btn btn--small" href="<?php echo esc_url( os_page_url( 'podbor-po-avto' ) ); ?>"><?php esc_html_e( 'Выбрать авто', 'os' ); ?></a>
					</section>
				</div>
				<aside class="sku-buy" itemprop="offers" itemscope itemtype="https://schema.org/Offer">
					<p class="eyebrow"><?php esc_html_e( 'Предложения', 'os' ); ?></p>
					<p class="sku-buy__stock"><?php echo esc_html( os_product_stock_label( $product ) ); ?></p>
					<p class="sku-buy__eta"><?php echo esc_html( $product->is_in_stock() ? __( 'сегодня со склада', 'os' ) : __( 'поставка 2–3 дня', 'os' ) ); ?></p>
					<strong class="sku-buy__price"><?php echo wp_kses_post( $product->get_price_html() ); ?></strong>
					<meta itemprop="priceCurrency" content="<?php echo esc_attr( get_woocommerce_currency() ); ?>">
					<p><?php esc_html_e( 'Склад Москва, Рябиновая 26. Самовывоз в день заказа.', 'os' ); ?></p>
					<form class="sku-cart" data-add-to-cart method="post" action="<?php echo esc_url( $product->add_to_cart_url() ); ?>">
						<input type="hidden" name="product_id" value="<?php echo esc_attr( (string) $product->get_id() ); ?>">
						<input type="hidden" name="quantity" value="1">
						<button class="btn" type="submit" <?php disabled( ! $can_buy ); ?>>
							<?php esc_html_e( 'Добавить в корзину', 'os' ); ?>
						</button>
						<p class="sku-buy__note" data-cart-note hidden></p>
					</form>
					<button
						class="btn btn--ghost sku-wish<?php echo $in_wishlist ? ' is-active' : ''; ?>"
						type="button"
						data-wishlist
						data-product-id="<?php echo esc_attr( (string) $product->get_id() ); ?>"
						aria-pressed="<?php echo $in_wishlist ? 'true' : 'false'; ?>"
					>
						<?php echo esc_html( $in_wishlist ? __( 'В избранном', 'os' ) : __( 'Добавить в избранное', 'os' ) ); ?>
					</button>
					<a class="btn btn--ghost" href="<?php echo esc_url( os_page_url( 'podbor-po-avto' ) ); ?>"><?php esc_html_e( 'Сменить автомобиль', 'os' ); ?></a>
				</aside>
			</div>
		</article>
		<?php
		os_product_schema( $product );
	endwhile;
	?>
</main>
<?php
get_footer();
