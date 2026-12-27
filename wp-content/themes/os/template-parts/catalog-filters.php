<?php
/**
 * Форма фильтров выдачи каталога.
 *
 * @package Os
 */

defined( 'ABSPATH' ) || exit;

$request     = os_catalog_filter_request();
$brands      = os_catalog_filter_brands();
$specs       = os_catalog_filter_specs();
$keep        = os_catalog_filter_keep_args();
$active      = os_catalog_filters_active();
$brand_limit = 10;
$brand_extra = count( $brands ) > $brand_limit;
$expand_brands = false;

if ( $brand_extra && $request['brands'] ) {
	foreach ( array_slice( $brands, $brand_limit ) as $brand ) {
		if ( in_array( (int) $brand->term_id, $request['brands'], true ) ) {
			$expand_brands = true;
			break;
		}
	}
}
?>
<div class="filters-drawer" data-filters-drawer>
	<div class="filters-drawer__bar">
		<button class="btn btn--ghost filters-toggle" type="button" data-filters-toggle aria-expanded="false" aria-controls="os-catalog-filters">
			<?php esc_html_e( 'Фильтры', 'os' ); ?>
			<?php if ( $active ) : ?>
				<span class="filters-toggle__dot" aria-hidden="true"></span>
			<?php endif; ?>
		</button>
		<?php if ( $active ) : ?>
			<a class="filters-reset" href="<?php echo esc_url( os_catalog_filter_reset_url() ); ?>"><?php esc_html_e( 'Сбросить', 'os' ); ?></a>
		<?php endif; ?>
	</div>
	<div class="filters-overlay" data-filters-overlay hidden></div>
	<form id="os-catalog-filters" class="parts-filters" data-filters-panel method="get" action="<?php echo esc_url( os_catalog_filter_form_action() ); ?>">
		<div class="parts-filters__head">
			<strong><?php esc_html_e( 'Фильтры', 'os' ); ?></strong>
			<button class="filters-close" type="button" data-filters-close><?php esc_html_e( 'Закрыть', 'os' ); ?></button>
		</div>
		<?php foreach ( $keep as $key => $value ) : ?>
			<?php if ( 's' === $key ) : ?>
				<?php continue; ?>
			<?php endif; ?>
			<input type="hidden" name="<?php echo esc_attr( $key ); ?>" value="<?php echo esc_attr( $value ); ?>">
		<?php endforeach; ?>
		<?php if ( os_catalog_sort_request() ) : ?>
			<input type="hidden" name="sort" value="<?php echo esc_attr( os_catalog_sort_request() ); ?>">
		<?php endif; ?>

		<div class="parts-filters__group">
			<span><?php esc_html_e( 'Поиск', 'os' ); ?></span>
			<label class="parts-filters__find">
				<span class="sr-only"><?php esc_html_e( 'Поиск по названию, описанию или артикулу', 'os' ); ?></span>
				<input type="search" name="s" placeholder="<?php esc_attr_e( 'Поиск по названию, описанию или артикулу', 'os' ); ?>" aria-label="<?php esc_attr_e( 'Поиск по названию, описанию или артикулу', 'os' ); ?>" value="<?php echo esc_attr( os_catalog_search_query() ); ?>" autocomplete="off">
			</label>
		</div>

		<div class="parts-filters__group">
			<span><?php esc_html_e( 'Цена, BYN', 'os' ); ?></span>
			<div class="price-row">
				<input type="number" name="min_price" min="0" step="0.01" inputmode="decimal" placeholder="<?php esc_attr_e( 'от', 'os' ); ?>" value="<?php echo esc_attr( $request['min_price'] ); ?>">
				<input type="number" name="max_price" min="0" step="0.01" inputmode="decimal" placeholder="<?php esc_attr_e( 'до', 'os' ); ?>" value="<?php echo esc_attr( $request['max_price'] ); ?>">
			</div>
		</div>

		<div class="parts-filters__group">
			<span><?php esc_html_e( 'Наличие', 'os' ); ?></span>
			<div class="chip-checks chip-checks--stock">
				<label class="check"><input type="radio" name="stock" value="" <?php checked( '' === $request['stock'] ); ?>><span><?php esc_html_e( 'Любое', 'os' ); ?></span></label>
				<label class="check"><input type="radio" name="stock" value="instock" <?php checked( 'instock' === $request['stock'] ); ?>><span><?php esc_html_e( 'В наличии', 'os' ); ?></span></label>
				<label class="check"><input type="radio" name="stock" value="order" <?php checked( 'order' === $request['stock'] ); ?>><span><?php esc_html_e( 'Под заказ', 'os' ); ?></span></label>
			</div>
		</div>

		<?php if ( os_catalog_origin_filter_enabled() ) : ?>
			<div class="parts-filters__group parts-filters__origin">
				<span><?php esc_html_e( 'Тип', 'os' ); ?></span>
				<div class="chip-checks">
					<label class="check"><input type="radio" name="origin" value="" <?php checked( '' === $request['origin'] ); ?>><span><?php esc_html_e( 'Все', 'os' ); ?></span></label>
					<label class="check"><input type="radio" name="origin" value="original" <?php checked( 'original' === $request['origin'] ); ?>><span><?php esc_html_e( 'Оригинал', 'os' ); ?></span></label>
					<label class="check"><input type="radio" name="origin" value="analog" <?php checked( 'analog' === $request['origin'] ); ?>><span><?php esc_html_e( 'Аналог', 'os' ); ?></span></label>
				</div>
			</div>
		<?php endif; ?>

		<div class="parts-filters__group">
			<span><?php esc_html_e( 'Бренд', 'os' ); ?></span>
			<?php if ( count( $brands ) > 8 ) : ?>
				<input class="parts-filters__search" type="search" data-brand-search placeholder="<?php esc_attr_e( 'Найти бренд', 'os' ); ?>" aria-label="<?php esc_attr_e( 'Найти бренд', 'os' ); ?>">
			<?php endif; ?>
			<div class="chip-checks chip-checks--brands<?php echo $expand_brands ? ' is-expanded' : ''; ?>" data-brand-list>
				<?php if ( $brands ) : ?>
					<?php foreach ( $brands as $index => $brand ) : ?>
						<label class="check<?php echo $index >= $brand_limit ? ' is-extra' : ''; ?>" data-brand-name="<?php echo esc_attr( function_exists( 'mb_strtolower' ) ? mb_strtolower( $brand->name ) : strtolower( $brand->name ) ); ?>">
							<input type="checkbox" name="brand[]" value="<?php echo esc_attr( (string) $brand->term_id ); ?>" <?php checked( in_array( (int) $brand->term_id, $request['brands'], true ) ); ?>>
							<span class="brand-row__name"><?php echo esc_html( $brand->name ); ?></span>
							<span class="brand-row__count">(<?php echo esc_html( (string) (int) $brand->count ); ?>)</span>
						</label>
					<?php endforeach; ?>
				<?php else : ?>
					<p class="parts-filters__empty"><?php esc_html_e( 'Для этой выдачи брендов нет.', 'os' ); ?></p>
				<?php endif; ?>
			</div>
			<?php if ( $brand_extra ) : ?>
				<button class="parts-filters__more" type="button" data-brand-more aria-expanded="<?php echo $expand_brands ? 'true' : 'false'; ?>">
					<?php echo $expand_brands ? esc_html__( 'Свернуть', 'os' ) : esc_html__( 'Показать все', 'os' ); ?>
				</button>
			<?php endif; ?>
		</div>

		<?php foreach ( $specs as $spec ) : ?>
			<?php
			$selected    = isset( $request['specs'][ $spec['slug'] ] ) ? $request['specs'][ $spec['slug'] ] : array();
			$spec_limit  = 10;
			$spec_extra  = count( $spec['terms'] ) > $spec_limit;
			$expand_spec = false;
			if ( $spec_extra && $selected ) {
				foreach ( array_slice( $spec['terms'], $spec_limit ) as $term ) {
					if ( in_array( $term->slug, $selected, true ) ) {
						$expand_spec = true;
						break;
					}
				}
			}
			?>
			<div class="parts-filters__group">
				<span><?php echo esc_html( $spec['label'] ); ?></span>
				<div class="chip-checks chip-checks--specs<?php echo $expand_spec ? ' is-expanded' : ''; ?>" data-spec-list>
					<?php foreach ( $spec['terms'] as $index => $term ) : ?>
						<label class="check<?php echo $index >= $spec_limit ? ' is-extra' : ''; ?>">
							<input type="checkbox" name="spec[<?php echo esc_attr( $spec['slug'] ); ?>][]" value="<?php echo esc_attr( rawurldecode( $term->slug ) ); ?>" <?php checked( in_array( $term->slug, $selected, true ) ); ?>>
							<span class="brand-row__name"><?php echo esc_html( $term->name ); ?></span>
							<span class="brand-row__count">(<?php echo esc_html( (string) (int) $term->count ); ?>)</span>
						</label>
					<?php endforeach; ?>
				</div>
				<?php if ( $spec_extra ) : ?>
					<button class="parts-filters__more" type="button" data-spec-more aria-expanded="<?php echo $expand_spec ? 'true' : 'false'; ?>">
						<?php echo $expand_spec ? esc_html__( 'Свернуть', 'os' ) : esc_html__( 'Показать все', 'os' ); ?>
					</button>
				<?php endif; ?>
			</div>
		<?php endforeach; ?>

		<div class="parts-filters__actions">
			<button class="btn btn--dark" type="submit"><?php esc_html_e( 'Показать', 'os' ); ?></button>
			<?php if ( $active ) : ?>
				<a class="btn btn--ghost" href="<?php echo esc_url( os_catalog_filter_reset_url() ); ?>"><?php esc_html_e( 'Сбросить', 'os' ); ?></a>
			<?php endif; ?>
		</div>
	</form>
</div>
