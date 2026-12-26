<?php
/**
 * Каталог WooCommerce: стандартный цикл товаров.
 *
 * @package Os
 */

defined( 'ABSPATH' ) || exit;

get_header();

$categories = os_mock_categories();
$title      = function_exists( 'woocommerce_page_title' ) ? woocommerce_page_title( false ) : __( 'Каталог', 'os' );
$count      = (int) $wp_query->found_posts;
$shop_url   = os_shop_url();
$vehicle    = os_picker_current_vehicle();
?>
<main id="main" class="wrap parts-page">
	<?php os_breadcrumbs(); ?>
	<section class="stock-head">
		<div>
			<p class="eyebrow"><?php esc_html_e( 'Каталог', 'os' ); ?></p>
			<h1><?php echo esc_html( $title ); ?></h1>
			<p><?php echo esc_html( sprintf( /* translators: %d product count */ __( '%d позиций на складе', 'os' ), $count ) ); ?></p>
		</div>
		<div class="stock-car" data-stock-car>
			<p data-stock-car-label><?php echo esc_html( $vehicle ? os_vehicle_label( $vehicle ) : __( 'Автомобиль не выбран', 'os' ) ); ?></p>
			<div class="stock-car__actions">
				<a class="btn btn--small" data-stock-car-action href="<?php echo esc_url( os_page_url( 'podbor-po-avto' ) ); ?>"><?php echo esc_html( $vehicle ? __( 'Сменить авто', 'os' ) : __( 'Выбрать авто', 'os' ) ); ?></a>
				<button class="btn btn--ghost btn--small" type="button" data-vehicle-reset<?php echo $vehicle ? '' : ' hidden'; ?>><?php esc_html_e( 'Сбросить авто', 'os' ); ?></button>
			</div>
		</div>
	</section>
	<?php get_template_part( 'template-parts/category', 'nav' ); ?>
	<div class="parts-shell">
		<aside class="parts-side">
			<div class="cat-rail" aria-label="<?php esc_attr_e( 'Узлы каталога', 'os' ); ?>">
				<a class="is-active" href="<?php echo esc_url( $shop_url ); ?>"><?php esc_html_e( 'Все узлы', 'os' ); ?></a>
				<?php foreach ( $categories as $category ) : ?>
					<a href="<?php echo esc_url( os_section_url( $category['id'] ) ); ?>">
						<?php echo esc_html( $category['name'] ); ?>
						<small><?php echo esc_html( $category['lead'] ); ?></small>
					</a>
				<?php endforeach; ?>
			</div>
			<button class="btn btn--ghost filters-toggle" type="button" data-filters-toggle aria-expanded="false"><?php esc_html_e( 'Уточнить', 'os' ); ?></button>
			<form class="parts-filters" data-filters-panel>
				<div class="parts-filters__group">
					<span><?php esc_html_e( 'Бренд', 'os' ); ?></span>
					<div class="chip-checks">
						<label class="check"><input type="checkbox" name="brand[]" value="Bosch"><span>Bosch</span></label>
						<label class="check"><input type="checkbox" name="brand[]" value="Brembo"><span>Brembo</span></label>
						<label class="check"><input type="checkbox" name="brand[]" value="KYB"><span>KYB</span></label>
					</div>
				</div>
				<div class="parts-filters__row">
					<div class="price-row">
						<input type="number" name="priceMin" min="0" placeholder="<?php esc_attr_e( 'цена от', 'os' ); ?>">
						<input type="number" name="priceMax" min="0" placeholder="<?php esc_attr_e( 'до', 'os' ); ?>">
					</div>
					<label class="check"><input type="checkbox" name="stock" value="1"><span><?php esc_html_e( 'В наличии', 'os' ); ?></span></label>
					<button class="btn btn--dark btn--small" type="submit"><?php esc_html_e( 'Показать', 'os' ); ?></button>
				</div>
			</form>
		</aside>
		<section class="parts-main">
			<form class="search-panel" action="<?php echo esc_url( home_url( '/' ) ); ?>" method="get" data-search-reset="<?php echo esc_url( os_catalog_search_reset_url() ); ?>">
				<input type="hidden" name="post_type" value="product">
				<input type="search" name="s" placeholder="<?php esc_attr_e( 'Поиск по названию, описанию или артикулу', 'os' ); ?>" aria-label="<?php esc_attr_e( 'Поиск по названию, описанию или артикулу', 'os' ); ?>" value="<?php echo esc_attr( os_catalog_search_query() ); ?>">
				<?php os_search_clear_button(); ?>
				<button class="btn btn--dark" type="submit"><?php esc_html_e( 'Найти', 'os' ); ?></button>
			</form>
			<div class="parts-toolbar">
				<p><?php esc_html_e( 'Сортировать предложения склада', 'os' ); ?></p>
			</div>
			<?php if ( woocommerce_product_loop() ) : ?>
				<div class="parts-list">
					<?php
					while ( have_posts() ) {
						the_post();
						get_template_part( 'template-parts/catalog', 'rows' );
					}
					?>
				</div>
				<?php
				if ( function_exists( 'woocommerce_pagination' ) ) {
					woocommerce_pagination();
				}
				?>
			<?php else : ?>
				<p><?php esc_html_e( 'Товары не найдены', 'os' ); ?></p>
			<?php endif; ?>
		</section>
	</div>
</main>
<?php
get_footer();
