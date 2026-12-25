<?php
/**
 * Главная: hero, подбор, категории, хиты, гараж и опт.
 *
 * @package Os
 */

get_header();

$categories = os_product_categories(
	array(
		'include_hidden_in_grid' => false,
		'parent'                 => 0,
	)
);
$fleets     = os_mock_fleets();
$garage     = os_mock_garage();
$makes      = os_mock_vehicle_tree();
$catalog    = os_shop_url();
$featured   = new WP_Query(
	array(
		'post_type'      => 'product',
		'post_status'    => 'publish',
		'posts_per_page' => 8,
	)
);
?>
<main id="main">
	<section class="hero">
		<div class="hero__media"><img src="<?php echo esc_url( os_img( 'hero-warehouse.jpg' ) ); ?>" alt="<?php esc_attr_e( 'Склад автозапчастей ОСЬ', 'os' ); ?>"></div>
		<div class="wrap hero__content">
			<div class="hero__copy">
				<p class="eyebrow"><?php esc_html_e( 'Интернет-магазин автозапчастей', 'os' ); ?></p>
				<h1><?php esc_html_e( 'Подбор по авто, артикулу и VIN', 'os' ); ?></h1>
				<p class="hero__lead"><?php esc_html_e( 'Каталог для частных машин и автопарков: оригинал, аналоги, склад и срок отгрузки в одной карточке.', 'os' ); ?></p>
			</div>
			<div class="finder" data-finder>
				<div class="finder__tabs">
					<button type="button" class="is-active" data-finder-tab="car"><?php esc_html_e( 'По автомобилю', 'os' ); ?></button>
					<button type="button" data-finder-tab="sku"><?php esc_html_e( 'По артикулу', 'os' ); ?></button>
					<button type="button" data-finder-tab="vin"><?php esc_html_e( 'По VIN', 'os' ); ?></button>
				</div>
				<form data-finder-car action="<?php echo esc_url( $catalog ); ?>" method="get">
					<label class="field"><?php esc_html_e( 'Марка', 'os' ); ?>
						<select name="make" data-make>
							<option value=""><?php esc_html_e( 'Марка', 'os' ); ?></option>
							<?php foreach ( $makes as $make_id => $make ) : ?>
								<option value="<?php echo esc_attr( $make_id ); ?>"><?php echo esc_html( $make['name'] ); ?></option>
							<?php endforeach; ?>
						</select>
					</label>
					<label class="field"><?php esc_html_e( 'Модель', 'os' ); ?><select name="model" data-model><option value=""><?php esc_html_e( 'Модель', 'os' ); ?></option></select></label>
					<label class="field"><?php esc_html_e( 'Год', 'os' ); ?><select name="year" data-year><option value=""><?php esc_html_e( 'Год', 'os' ); ?></option></select></label>
					<label class="field"><?php esc_html_e( 'Двигатель', 'os' ); ?><select name="engine" data-engine><option value=""><?php esc_html_e( 'Двигатель', 'os' ); ?></option></select></label>
					<button class="btn" type="submit"><?php esc_html_e( 'Подобрать', 'os' ); ?></button>
				</form>
				<form data-finder-sku action="<?php echo esc_url( home_url( '/' ) ); ?>" method="get" hidden>
					<input type="hidden" name="post_type" value="product">
					<label class="field"><?php esc_html_e( 'Артикул или OEM', 'os' ); ?><input type="search" name="s" placeholder="OS-1001 или 04152-YZZA6"></label>
					<button class="btn" type="submit"><?php esc_html_e( 'Найти', 'os' ); ?></button>
				</form>
				<form data-finder-vin action="<?php echo esc_url( os_page_url( 'garage' ) ); ?>" method="get" hidden>
					<label class="field">VIN<input type="text" name="vin" maxlength="17" placeholder="XW7BF4HK10S123401"></label>
					<button class="btn" type="submit"><?php esc_html_e( 'Открыть гараж', 'os' ); ?></button>
				</form>
			</div>
		</div>
	</section>

	<section class="section">
		<div class="wrap trust">
			<article><strong><?php esc_html_e( '1 190 позиций в демо', 'os' ); ?></strong><p><?php esc_html_e( 'Каталог рассчитан на десятки тысяч артикулов, складов и аналогов.', 'os' ); ?></p></article>
			<article><strong><?php esc_html_e( 'Применяемость', 'os' ); ?></strong><p><?php esc_html_e( 'После выбора машины каталог оставляет только подходящие детали.', 'os' ); ?></p></article>
			<article><strong><?php esc_html_e( 'Автопарки', 'os' ); ?></strong><p><?php esc_html_e( 'У компании несколько машин, общий заказ и отдельный менеджер.', 'os' ); ?></p></article>
		</div>
	</section>

	<section class="section">
		<div class="wrap section__head">
			<div><p class="eyebrow"><?php esc_html_e( 'Популярные категории', 'os' ); ?></p><h2><?php esc_html_e( 'Соберите заказ по узлам', 'os' ); ?></h2></div>
			<a class="text-link" href="<?php echo esc_url( $catalog ); ?>"><?php esc_html_e( 'Весь каталог', 'os' ); ?></a>
		</div>
		<div class="wrap cats">
			<?php foreach ( $categories as $category ) : ?>
				<?php
				$term_link = get_term_link( $category );
				if ( is_wp_error( $term_link ) ) {
					continue;
				}
				?>
				<a class="cat" href="<?php echo esc_url( $term_link ); ?>">
					<img src="<?php echo esc_url( os_product_category_image( $category ) ); ?>" alt="<?php echo esc_attr( $category->name ); ?>">
					<span><strong><?php echo esc_html( $category->name ); ?></strong><small><?php echo esc_html( $category->description ); ?></small></span>
				</a>
			<?php endforeach; ?>
		</div>
	</section>

	<section class="section">
		<div class="wrap section__head">
			<div><p class="eyebrow"><?php esc_html_e( 'Товар недели', 'os' ); ?></p><h2><?php esc_html_e( 'Хиты склада с отгрузкой сегодня', 'os' ); ?></h2></div>
			<a class="text-link" href="<?php echo esc_url( $catalog ); ?>"><?php esc_html_e( 'Смотреть все', 'os' ); ?></a>
		</div>
		<div class="wrap products">
			<?php if ( $featured->have_posts() ) : ?>
				<?php
				while ( $featured->have_posts() ) :
					$featured->the_post();
					$product = os_loop_product();
					if ( ! $product ) {
						continue;
					}
					$url = $product->get_permalink();
					$sku = $product->get_sku() ? $product->get_sku() : (string) $product->get_id();
					$oem = $product->get_meta( '_oem' );
					?>
					<article class="product">
						<a class="product__media" href="<?php echo esc_url( $url ); ?>">
							<img src="<?php echo esc_url( os_product_image_url( $product ) ); ?>" alt="<?php echo esc_attr( $product->get_name() ); ?>" width="640" height="480" loading="lazy">
						</a>
						<div class="product__body">
							<p class="product__meta"><?php echo esc_html( $sku ); ?></p>
							<h2><a href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $product->get_name() ); ?></a></h2>
							<?php if ( $oem ) : ?>
								<p class="product__sku">OEM <?php echo esc_html( $oem ); ?></p>
							<?php endif; ?>
							<p class="product__stock"><?php echo esc_html( os_product_stock_label( $product ) ); ?></p>
							<p class="product__eta"><?php echo $product->is_in_stock() ? esc_html__( 'сегодня со склада', 'os' ) : esc_html__( 'поставка 2–3 дня', 'os' ); ?></p>
							<p class="product__price"><?php echo wp_kses_post( wc_price( $product->get_price() ) ); ?></p>
							<a class="btn btn--small" href="<?php echo esc_url( $url ); ?>"><?php esc_html_e( 'Открыть', 'os' ); ?></a>
						</div>
					</article>
				<?php endwhile; ?>
				<?php wp_reset_postdata(); ?>
			<?php else : ?>
				<p><?php esc_html_e( 'Товары не найдены', 'os' ); ?></p>
			<?php endif; ?>
		</div>
	</section>

	<section class="section">
		<div class="wrap section__head">
			<div><p class="eyebrow"><?php esc_html_e( 'Гараж', 'os' ); ?></p><h2><?php esc_html_e( 'Сохранённые автомобили по VIN', 'os' ); ?></h2></div>
			<a class="text-link" href="<?php echo esc_url( os_page_url( 'garage' ) ); ?>"><?php esc_html_e( 'Открыть гараж', 'os' ); ?></a>
		</div>
		<div class="wrap garage-list">
			<?php foreach ( $garage as $car ) : ?>
				<article class="car-card">
					<img src="<?php echo esc_url( os_img( $car['image'] ) ); ?>" alt="<?php echo esc_attr( $car['title'] ); ?>">
					<header>
						<h3><?php echo esc_html( $car['title'] . ' · ' . $car['year'] ); ?></h3>
					</header>
					<p>VIN <?php echo esc_html( $car['vin'] ); ?></p>
					<p><?php echo esc_html( $car['plate'] ); ?></p>
				</article>
			<?php endforeach; ?>
		</div>
	</section>

	<section class="section">
		<div class="wrap section__head">
			<div><p class="eyebrow"><?php esc_html_e( 'Автопарки', 'os' ); ?></p><h2><?php esc_html_e( 'Снабжение сразу для нескольких машин', 'os' ); ?></h2></div>
			<a class="text-link" href="<?php echo esc_url( home_url( '/fleet/' ) ); ?>"><?php esc_html_e( 'Открыть парки', 'os' ); ?></a>
		</div>
		<div class="wrap fleet-grid">
			<?php foreach ( $fleets as $fleet ) : ?>
				<a class="fleet-card" href="<?php echo esc_url( home_url( '/fleet/' ) ); ?>">
					<img src="<?php echo esc_url( os_img( $fleet['image'] ) ); ?>" alt="<?php echo esc_attr( $fleet['name'] ); ?>">
					<div class="fleet-card__body">
						<p class="eyebrow"><?php echo esc_html( $fleet['city'] ); ?></p>
						<h3><?php echo esc_html( $fleet['name'] ); ?></h3>
						<p><?php echo esc_html( $fleet['vehicles'] . ' машин · ' . $fleet['contact'] ); ?></p>
					</div>
				</a>
			<?php endforeach; ?>
		</div>
	</section>

	<section class="section">
		<div class="wrap section__head">
			<div><p class="eyebrow"><?php esc_html_e( 'Опт', 'os' ); ?></p><h2><?php esc_html_e( 'Поставки для автопарков и сервисов', 'os' ); ?></h2></div>
			<a class="text-link" href="<?php echo esc_url( home_url( '/wholesale/' ) ); ?>"><?php esc_html_e( 'Оптовые поставки', 'os' ); ?></a>
		</div>
		<div class="wrap steps">
			<article><strong><?php esc_html_e( '1. Выберите машину', 'os' ); ?></strong><p><?php esc_html_e( 'Марка, модель, год и двигатель или VIN из гаража.', 'os' ); ?></p></article>
			<article><strong><?php esc_html_e( '2. Соберите узлы', 'os' ); ?></strong><p><?php esc_html_e( 'Фильтры, тормоза, подвеска и электрика с проверкой склада.', 'os' ); ?></p></article>
			<article><strong><?php esc_html_e( '3. Отгрузите парк', 'os' ); ?></strong><p><?php esc_html_e( 'Один заказ можно разложить по машинам компании.', 'os' ); ?></p></article>
		</div>
	</section>
</main>
<?php
get_footer();
