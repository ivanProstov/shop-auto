<?php
/**
 * Каталог WooCommerce: стандартный цикл товаров.
 *
 * @package Os
 */

defined( 'ABSPATH' ) || exit;

get_header();

$title   = function_exists( 'woocommerce_page_title' ) ? woocommerce_page_title( false ) : __( 'Каталог', 'os' );
$count   = (int) $wp_query->found_posts;
$vehicle = os_picker_current_vehicle();
?>
<main id="main" class="wrap parts-page">
	<div data-catalog-crumbs>
		<?php os_breadcrumbs(); ?>
	</div>
	<section class="stock-head" data-catalog-head>
		<div>
			<p class="eyebrow"><?php esc_html_e( 'Каталог', 'os' ); ?></p>
			<h1><?php echo esc_html( $title ); ?></h1>
		</div>
		<?php if ( os_fitment_enabled() ) : ?>
		<div class="stock-car" data-stock-car>
			<p data-stock-car-label><?php echo esc_html( $vehicle ? os_vehicle_label( $vehicle ) : __( 'Автомобиль не выбран', 'os' ) ); ?></p>
			<div class="stock-car__actions">
				<button class="btn btn--small" type="button" data-stock-car-action data-vehicle-picker-open><?php echo esc_html( $vehicle ? __( 'Сменить авто', 'os' ) : __( 'Выбрать авто', 'os' ) ); ?></button>
				<button class="btn btn--ghost btn--small" type="button" data-vehicle-reset<?php echo $vehicle ? '' : ' hidden'; ?>><?php esc_html_e( 'Сбросить авто', 'os' ); ?></button>
			</div>
		</div>
		<?php endif; ?>
	</section>
	<?php if ( os_fitment_enabled() ) : ?>
	<div class="vehicle-picker" data-vehicle-picker hidden>
		<div class="vehicle-picker__overlay" data-vehicle-picker-close></div>
		<div class="vehicle-picker__dialog" role="dialog" aria-modal="true" aria-labelledby="os-vehicle-picker-title">
			<div class="vehicle-picker__head">
				<div>
					<p class="eyebrow"><?php esc_html_e( 'Подбор', 'os' ); ?></p>
					<h2 id="os-vehicle-picker-title"><?php esc_html_e( 'Выберите автомобиль', 'os' ); ?></h2>
				</div>
				<button class="vehicle-picker__close" type="button" data-vehicle-picker-close><?php esc_html_e( 'Закрыть', 'os' ); ?></button>
			</div>
			<div class="finder" data-finder>
				<?php
				get_template_part(
					'template-parts/vehicle',
					'finder',
					array(
						'action'       => '',
						'submit_label' => __( 'Применить', 'os' ),
					)
				);
				?>
			</div>
		</div>
	</div>
	<?php endif; ?>
	<div class="catalog-board">
		<div class="catalog-board__rail">
			<?php get_template_part( 'template-parts/category', 'nav' ); ?>
			<aside class="parts-side" data-catalog-side>
				<?php get_template_part( 'template-parts/catalog', 'filters' ); ?>
			</aside>
		</div>
		<div class="parts-shell" data-catalog-results>
		<section class="parts-main">
			<?php if ( os_catalog_listing_search_enabled() ) : ?>
				<form class="search-panel" action="<?php echo esc_url( home_url( '/' ) ); ?>" method="get" data-search-reset="<?php echo esc_url( os_catalog_search_reset_url() ); ?>">
					<input type="hidden" name="post_type" value="product">
					<input type="search" name="s" placeholder="<?php esc_attr_e( 'Поиск по названию, описанию или артикулу', 'os' ); ?>" aria-label="<?php esc_attr_e( 'Поиск по названию, описанию или артикулу', 'os' ); ?>" value="<?php echo esc_attr( os_catalog_search_query() ); ?>">
					<?php os_search_clear_button(); ?>
					<button class="btn btn--dark" type="submit"><?php esc_html_e( 'Найти', 'os' ); ?></button>
				</form>
			<?php endif; ?>
			<div class="parts-toolbar">
				<?php get_template_part( 'template-parts/catalog', 'count', array( 'count' => $count ) ); ?>
				<label class="parts-sort">
					<span><?php esc_html_e( 'Сортировка', 'os' ); ?></span>
					<select data-catalog-sort data-os-native-select aria-label="<?php esc_attr_e( 'Сортировка товаров', 'os' ); ?>">
						<?php foreach ( os_catalog_sort_choices() as $sort_key => $sort_label ) : ?>
							<option value="<?php echo esc_url( os_catalog_listing_url( array( 'sort' => $sort_key ) ) ); ?>" <?php selected( os_catalog_sort_request(), $sort_key ); ?>>
								<?php echo esc_html( $sort_label ); ?>
							</option>
						<?php endforeach; ?>
					</select>
				</label>
			</div>
			<?php $filter_chips = os_catalog_filter_chips(); ?>
			<?php if ( $filter_chips ) : ?>
				<ul class="catalog-chips">
					<?php foreach ( $filter_chips as $chip ) : ?>
						<li>
							<a href="<?php echo esc_url( $chip['url'] ); ?>" data-catalog-chip>
								<?php echo esc_html( $chip['label'] ); ?>
								<span class="catalog-chips__x" aria-hidden="true">×</span>
								<span class="sr-only"><?php echo esc_html( sprintf( /* translators: %s filter label */ __( 'Убрать фильтр %s', 'os' ), $chip['label'] ) ); ?></span>
							</a>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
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
	</div>
</main>
<?php
get_footer();
