<?php
/**
 * Карточка товара WooCommerce: фото, описание, цена, корзина, избранное, применяемость и аналоги.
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
		$brand       = os_product_brand( $product );
		$oem         = $product->get_meta( '_oem' );
		$gallery     = os_product_gallery_items( $product );
		$in_wishlist = os_wishlist_has( $product->get_id() );
		$is_variable       = $product->is_type( 'variable' );
		$is_grouped        = $product->is_type( 'grouped' );
		$is_external       = $product->is_type( 'external' );
		$variations        = $is_variable ? os_product_variations_payload( $product ) : array();
		$grouped_children  = $is_grouped ? os_grouped_child_products( $product ) : array();
		$external_url      = $is_external ? $product->get_product_url() : '';
		$external_label    = $is_external && $product->get_button_text() ? $product->get_button_text() : __( 'Перейти на сайт партнёра', 'os' );
		$can_buy           = ! $is_variable && ! $is_grouped && ! $is_external && $product->is_purchasable() && $product->is_in_stock();
		if ( $is_grouped ) {
			foreach ( $grouped_children as $child ) {
				if ( $child->is_purchasable() && $child->is_in_stock() ) {
					$can_buy = true;
					break;
				}
			}
		}
		$stock_label = $is_variable ? __( 'Выберите вариант', 'os' ) : os_product_stock_label( $product );
		if ( $is_grouped ) {
			$stock_label = $can_buy ? __( 'В наличии', 'os' ) : __( 'Под заказ', 'os' );
		}
		if ( $is_external ) {
			$stock_label = __( 'У партнёра', 'os' );
		}
		$lead        = $product->get_short_description();
		$details     = $product->get_description();
		$fitment     = os_product_fitment( $product );
		$fit_state   = os_product_fit_state( $product );
		$analog_ids    = os_product_analog_ids( $product );
		$analog_total  = count( $analog_ids );
		$analog_limit  = os_analog_preview_limit();
		$analogs       = os_product_analogs( $product, $analog_limit, 0 );
		$analog_shown  = count( $analogs );
		$shop_url    = os_shop_url();
		?>
		<article class="sku-sheet" itemscope itemtype="https://schema.org/Product">
			<header class="sku-sheet__head">
				<div class="sku-codes">
					<span><?php esc_html_e( 'Арт.', 'os' ); ?> <b itemprop="sku" data-product-sku><?php echo esc_html( $sku ); ?></b></span>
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
					<button class="sku-gallery__open" type="button" data-gallery-open aria-label="<?php esc_attr_e( 'Открыть фото на весь экран', 'os' ); ?>">
						<img
							class="sku-gallery__main"
							data-gallery-main
							src="<?php echo esc_url( $gallery[0]['full'] ); ?>"
							alt="<?php echo esc_attr( $gallery[0]['alt'] ? $gallery[0]['alt'] : $product->get_name() ); ?>"
						>
					</button>
					<?php if ( count( $gallery ) > 1 ) : ?>
						<div class="sku-gallery__thumbs" role="list" data-gallery-thumbs>
							<?php foreach ( $gallery as $index => $image ) : ?>
								<button
									class="sku-gallery__thumb<?php echo 0 === $index ? ' is-active' : ''; ?>"
									type="button"
									data-gallery-thumb
									data-gallery-index="<?php echo esc_attr( (string) $index ); ?>"
									data-full="<?php echo esc_url( $image['full'] ); ?>"
									data-thumb="<?php echo esc_url( $image['thumb'] ); ?>"
									data-alt="<?php echo esc_attr( $image['alt'] ? $image['alt'] : $product->get_name() ); ?>"
									aria-label="<?php echo esc_attr( sprintf( __( 'Фото %d', 'os' ), $index + 1 ) ); ?>"
								>
									<img class="sku-gallery__thumb-img" src="<?php echo esc_url( $image['thumb'] ); ?>" alt="">
								</button>
							<?php endforeach; ?>
						</div>
					<?php endif; ?>
				</div>
				<div class="sku-main">
					<section class="sku-block sku-block--plain">
						<h2><?php esc_html_e( 'Основная информация', 'os' ); ?></h2>
						<dl class="sku-specs">
							<div><dt><?php esc_html_e( 'Артикул', 'os' ); ?></dt><dd data-product-sku-copy><?php echo esc_html( $sku ); ?></dd></div>
							<div><dt><?php esc_html_e( 'Бренд', 'os' ); ?></dt><dd data-product-brand data-default-brand="<?php echo esc_attr( $brand ? $brand : '—' ); ?>"><?php echo esc_html( $brand ? $brand : '—' ); ?></dd></div>
							<div><dt><?php esc_html_e( 'Склад', 'os' ); ?></dt><dd data-product-stock><?php echo esc_html( $stock_label ); ?></dd></div>
						</dl>
					</section>
					<?php if ( $is_variable ) : ?>
						<section class="sku-block sku-block--plain sku-vars" data-product-variations>
							<h2><?php esc_html_e( 'Вариант', 'os' ); ?></h2>
							<?php foreach ( $product->get_variation_attributes() as $attribute_name => $options ) : ?>
								<?php
								$field_name = 'attribute_' . sanitize_title( $attribute_name );
								$label      = wc_attribute_label( $attribute_name, $product );
								?>
								<div class="sku-var is-needed" data-variation-group="<?php echo esc_attr( $field_name ); ?>">
									<p class="sku-var__label"><?php echo esc_html( $label ); ?></p>
									<div class="sku-var__opts" role="list">
										<?php foreach ( $options as $option ) : ?>
											<?php
											$option_label = $option;
											if ( taxonomy_exists( $attribute_name ) ) {
												$term = get_term_by( 'slug', $option, $attribute_name );
												if ( $term && ! is_wp_error( $term ) ) {
													$option_label = $term->name;
												}
											}
											?>
											<button
												class="sku-var__opt"
												type="button"
												data-variation-attr="<?php echo esc_attr( $field_name ); ?>"
												data-variation-value="<?php echo esc_attr( $option ); ?>"
											>
												<?php echo esc_html( $option_label ); ?>
											</button>
										<?php endforeach; ?>
									</div>
								</div>
							<?php endforeach; ?>
							<script type="application/json" data-variation-json><?php echo wp_json_encode( $variations, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE ); ?></script>
						</section>
					<?php endif; ?>
					<?php if ( $is_grouped ) : ?>
						<section class="sku-block sku-block--plain sku-group" data-grouped-table>
							<h2><?php esc_html_e( 'Состав комплекта', 'os' ); ?></h2>
							<?php if ( $grouped_children ) : ?>
								<div class="table-wrap">
									<table>
										<thead>
											<tr>
												<th><?php esc_html_e( 'Товар', 'os' ); ?></th>
												<th><?php esc_html_e( 'Артикул', 'os' ); ?></th>
												<th><?php esc_html_e( 'Наличие', 'os' ); ?></th>
												<th><?php esc_html_e( 'Цена', 'os' ); ?></th>
												<th></th>
											</tr>
										</thead>
										<tbody>
											<?php foreach ( $grouped_children as $child ) : ?>
												<?php
												$child_buy = $child->is_purchasable() && $child->is_in_stock();
												$child_sku = $child->get_sku() ? $child->get_sku() : (string) $child->get_id();
												?>
												<tr data-grouped-child="<?php echo esc_attr( (string) $child->get_id() ); ?>" data-can-buy="<?php echo $child_buy ? '1' : '0'; ?>">
													<td><a href="<?php echo esc_url( $child->get_permalink() ); ?>"><?php echo esc_html( $child->get_name() ); ?></a></td>
													<td><?php echo esc_html( $child_sku ); ?></td>
													<td><?php echo esc_html( os_product_stock_label( $child ) ); ?></td>
													<td><?php echo wp_kses_post( os_product_card_price_html( $child ) ); ?></td>
													<td>
														<button class="btn btn--small" type="button" data-add-cart="<?php echo esc_attr( (string) $child->get_id() ); ?>" <?php disabled( ! $child_buy ); ?>>
															<?php esc_html_e( 'В корзину', 'os' ); ?>
														</button>
													</td>
												</tr>
											<?php endforeach; ?>
										</tbody>
									</table>
								</div>
							<?php else : ?>
								<p><?php esc_html_e( 'В комплекте пока нет позиций.', 'os' ); ?></p>
							<?php endif; ?>
						</section>
					<?php endif; ?>
					<?php if ( $details && wp_strip_all_tags( $details ) !== wp_strip_all_tags( $lead ) ) : ?>
						<section class="sku-block sku-block--plain sku-desc">
							<h2><?php esc_html_e( 'Описание', 'os' ); ?></h2>
							<div><?php echo wp_kses_post( wpautop( $details ) ); ?></div>
						</section>
					<?php endif; ?>
					<section
						class="<?php echo esc_attr( $fit_state['class'] ); ?>"
						data-product-fit
						data-fitment="<?php echo esc_attr( implode( ',', os_product_fitment_keys( $product ) ) ); ?>"
						data-fitment-rows="<?php echo esc_attr( wp_json_encode( os_product_fitment( $product ) ) ); ?>"
					>
						<div>
							<p class="eyebrow"><?php esc_html_e( 'Проверка применяемости', 'os' ); ?></p>
							<h2 data-product-fit-title><?php echo esc_html( $fit_state['title'] ); ?></h2>
							<p class="sku-fit__status" data-product-fit-status <?php echo empty( $fit_state['status'] ) ? 'hidden' : ''; ?>><?php echo esc_html( $fit_state['status'] ); ?></p>
							<p data-product-fit-text><?php echo esc_html( $fit_state['text'] ); ?></p>
						</div>
						<div class="sku-fit__actions">
							<a class="btn btn--small" href="<?php echo esc_url( $fit_state['url'] ); ?>" data-product-fit-action><?php echo esc_html( $fit_state['action'] ); ?></a>
							<button class="btn btn--ghost btn--small" type="button" data-vehicle-reset data-product-fit-reset<?php echo empty( $fit_state['status'] ) ? ' hidden' : ''; ?>><?php esc_html_e( 'Сбросить авто', 'os' ); ?></button>
						</div>
					</section>
				</div>
				<aside class="sku-buy" itemprop="offers" itemscope itemtype="https://schema.org/Offer">
					<p class="eyebrow"><?php esc_html_e( 'Предложения', 'os' ); ?></p>
					<p class="sku-buy__stock" data-product-stock-badge><?php echo esc_html( $stock_label ); ?></p>
					<p class="sku-buy__eta" data-product-eta>
						<?php
						if ( $is_variable ) {
							esc_html_e( 'цена и наличие после выбора', 'os' );
						} elseif ( $is_external ) {
							esc_html_e( 'покупка на сайте партнёра', 'os' );
						} elseif ( $is_grouped ) {
							esc_html_e( 'позиции комплекта можно взять отдельно', 'os' );
						} else {
							echo esc_html( $product->is_in_stock() ? __( 'сегодня со склада', 'os' ) : __( 'поставка 2–3 дня', 'os' ) );
						}
						?>
					</p>
					<strong class="sku-buy__price" data-product-price><?php echo wp_kses_post( os_product_card_price_html( $product ) ); ?></strong>
					<meta itemprop="priceCurrency" content="<?php echo esc_attr( get_woocommerce_currency() ); ?>">
					<p><?php echo esc_html( $is_external ? __( 'Оплата и доставка на стороне партнёра.', 'os' ) : __( 'Склад Москва, Рябиновая 26. Самовывоз в день заказа.', 'os' ) ); ?></p>
					<?php if ( $is_external ) : ?>
						<div class="sku-cart">
							<?php if ( $external_url ) : ?>
								<a class="btn" href="<?php echo esc_url( $external_url ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( $external_label ); ?></a>
							<?php else : ?>
								<button class="btn" type="button" disabled><?php esc_html_e( 'Ссылка партнёра не задана', 'os' ); ?></button>
							<?php endif; ?>
						</div>
					<?php elseif ( $is_grouped ) : ?>
						<div class="sku-cart">
							<button class="btn" type="button" data-grouped-add <?php disabled( ! $can_buy ); ?>>
								<?php esc_html_e( 'Добавить комплект в корзину', 'os' ); ?>
							</button>
							<p class="sku-buy__note" data-cart-note hidden></p>
						</div>
					<?php else : ?>
					<form class="sku-cart" data-add-to-cart method="post" action="<?php echo esc_url( $product->add_to_cart_url() ); ?>"<?php echo $is_variable ? ' data-variable-cart' : ''; ?>>
						<input type="hidden" name="product_id" value="<?php echo esc_attr( (string) $product->get_id() ); ?>">
						<input type="hidden" name="quantity" value="1">
						<?php if ( $is_variable ) : ?>
							<input type="hidden" name="variation_id" value="" data-variation-id>
							<?php foreach ( array_keys( $product->get_variation_attributes() ) as $attribute_name ) : ?>
								<input type="hidden" name="<?php echo esc_attr( 'attribute_' . sanitize_title( $attribute_name ) ); ?>" value="" data-variation-input="<?php echo esc_attr( 'attribute_' . sanitize_title( $attribute_name ) ); ?>">
							<?php endforeach; ?>
						<?php endif; ?>
						<button class="btn<?php echo $is_variable ? ' is-need-choice' : ''; ?>" type="submit" <?php disabled( ! $can_buy ); ?><?php echo $is_variable ? ' data-can-buy="0"' : ''; ?>>
							<?php echo esc_html( $is_variable ? __( 'Выберите вариант', 'os' ) : __( 'Добавить в корзину', 'os' ) ); ?>
						</button>
						<p class="sku-buy__note" data-cart-note hidden></p>
					</form>
					<?php endif; ?>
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
			<?php if ( $fitment ) : ?>
				<?php
				$fitment_limit  = os_fitment_preview_limit();
				$fitment_total  = count( $fitment );
				$fitment_page   = array_slice( $fitment, 0, $fitment_limit );
				$fitment_facets = os_product_fitment_facets( $product );
				$fitment_shown  = count( $fitment_page );
				?>
				<section
					class="sku-block sku-fitment"
					data-fitment-block
					data-product-id="<?php echo esc_attr( (string) $product->get_id() ); ?>"
					data-fitment-total="<?php echo esc_attr( (string) $fitment_total ); ?>"
					data-fitment-shown="<?php echo esc_attr( (string) $fitment_shown ); ?>"
					data-fitment-models="<?php echo esc_attr( wp_json_encode( $fitment_facets['models'] ) ); ?>"
				>
					<h2><?php esc_html_e( 'Применяемость', 'os' ); ?></h2>
					<div class="sku-fitment__filters">
						<label>
							<span><?php esc_html_e( 'Марка', 'os' ); ?></span>
							<select data-fitment-make>
								<option value=""><?php esc_html_e( 'Все марки', 'os' ); ?></option>
								<?php foreach ( $fitment_facets['makes'] as $make_slug => $make_name ) : ?>
									<option value="<?php echo esc_attr( $make_slug ); ?>"><?php echo esc_html( $make_name ); ?></option>
								<?php endforeach; ?>
							</select>
						</label>
						<label>
							<span><?php esc_html_e( 'Модель', 'os' ); ?></span>
							<select data-fitment-model disabled>
								<option value=""><?php esc_html_e( 'Все модели', 'os' ); ?></option>
							</select>
						</label>
					</div>
					<div class="table-wrap">
						<table>
							<thead>
								<tr>
									<th><?php esc_html_e( 'Марка', 'os' ); ?></th>
									<th><?php esc_html_e( 'Модель', 'os' ); ?></th>
									<th><?php esc_html_e( 'Поколение', 'os' ); ?></th>
									<th><?php esc_html_e( 'Годы', 'os' ); ?></th>
									<th><?php esc_html_e( 'Двигатель', 'os' ); ?></th>
									<th><?php esc_html_e( 'Объём', 'os' ); ?></th>
									<th><?php esc_html_e( 'Коробка', 'os' ); ?></th>
									<th></th>
								</tr>
							</thead>
							<tbody data-product-cars>
								<?php foreach ( $fitment_page as $row ) : ?>
									<?php echo os_fitment_row_html( $row, $shop_url ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
								<?php endforeach; ?>
							</tbody>
						</table>
					</div>
					<p class="sku-fitment__status" data-fitment-status>
						<?php echo esc_html( sprintf( __( 'Показано %1$d из %2$d', 'os' ), $fitment_shown, $fitment_total ) ); ?>
					</p>
					<?php if ( $fitment_total > $fitment_limit ) : ?>
						<button
							class="btn btn--ghost sku-fitment__toggle"
							type="button"
							data-fitment-toggle
							aria-expanded="false"
						>
							<?php echo esc_html( sprintf( __( 'Показать все (%d)', 'os' ), $fitment_total ) ); ?>
						</button>
					<?php endif; ?>
				</section>
			<?php endif; ?>
			<?php if ( $analogs ) : ?>
			<section
				class="sku-block"
				data-related-section
				data-product-id="<?php echo esc_attr( (string) $product->get_id() ); ?>"
				data-analog-total="<?php echo esc_attr( (string) $analog_total ); ?>"
				data-analog-shown="<?php echo esc_attr( (string) $analog_shown ); ?>"
			>
				<h2><?php esc_html_e( 'Аналоги и замены', 'os' ); ?></h2>
				<div class="parts-list" data-related-grid>
					<?php foreach ( $analogs as $analog ) : ?>
						<?php echo os_analog_card_html( $analog ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<?php endforeach; ?>
				</div>
				<p class="sku-analogs__status" data-analog-status>
					<?php echo esc_html( sprintf( __( 'Показано %1$d из %2$d', 'os' ), $analog_shown, $analog_total ) ); ?>
				</p>
				<?php if ( $analog_total > $analog_limit ) : ?>
					<button class="btn btn--ghost sku-analogs__toggle" type="button" data-analog-toggle>
						<?php esc_html_e( 'Показать ещё', 'os' ); ?>
					</button>
				<?php endif; ?>
			</section>
			<?php endif; ?>
		</article>
		<?php
		os_product_schema( $product );
	endwhile;
	?>
</main>
<div class="sku-lightbox" data-gallery-lightbox hidden>
	<button class="sku-lightbox__close" type="button" data-lightbox-close aria-label="<?php esc_attr_e( 'Закрыть просмотр', 'os' ); ?>">×</button>
	<button class="sku-lightbox__nav sku-lightbox__nav--prev" type="button" data-lightbox-prev aria-label="<?php esc_attr_e( 'Предыдущее фото', 'os' ); ?>">‹</button>
	<img class="sku-lightbox__img" data-lightbox-image alt="">
	<button class="sku-lightbox__nav sku-lightbox__nav--next" type="button" data-lightbox-next aria-label="<?php esc_attr_e( 'Следующее фото', 'os' ); ?>">›</button>
</div>
<?php
get_footer();
