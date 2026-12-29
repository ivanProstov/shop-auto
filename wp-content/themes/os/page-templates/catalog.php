<?php
/**
 * Template Name: Каталог рубрик
 *
 * Двухколоночная навигация: разделы слева, подрубрики справа, поиск по рубрикам.
 *
 * @package Os
 */

defined( 'ABSPATH' ) || exit;

get_header();

if ( have_posts() ) {
	the_post();
}

$categories = os_header_catalog_mega_children( 0 );
$active_id  = $categories ? (int) $categories[0]->term_id : 0;
?>
<main id="main" class="wrap catalog-page">
	<?php os_breadcrumbs(); ?>
	<section class="page-hero catalog-hero">
		<p class="eyebrow"><?php esc_html_e( 'Каталог', 'os' ); ?></p>
		<h1><?php the_title(); ?></h1>
		<p><?php esc_html_e( 'Выберите раздел слева — справа откроются его подрубрики.', 'os' ); ?></p>
	</section>
	<?php if ( $categories ) : ?>
		<div class="catalog-browse" data-catalog-tree>
			<label class="catalog-browse__search">
				<span class="sr-only"><?php esc_html_e( 'Поиск по рубрикам', 'os' ); ?></span>
				<input
					type="search"
					data-catalog-page-search
					placeholder="<?php esc_attr_e( 'Найти рубрику', 'os' ); ?>"
					autocomplete="off"
				>
			</label>
			<div class="catalog-browse__split" data-catalog-page-split>
				<nav class="catalog-browse__roots" aria-label="<?php esc_attr_e( 'Разделы каталога', 'os' ); ?>">
					<?php foreach ( $categories as $category ) : ?>
						<?php
						$term_link = get_term_link( $category );
						if ( is_wp_error( $term_link ) ) {
							continue;
						}
						$is_active  = (int) $category->term_id === $active_id;
						$search_key = function_exists( 'mb_strtolower' ) ? mb_strtolower( $category->name ) : strtolower( $category->name );
						?>
						<a
							class="catalog-browse__root<?php echo $is_active ? ' is-active' : ''; ?>"
							href="<?php echo esc_url( $term_link ); ?>"
							data-catalog-root="<?php echo esc_attr( (string) $category->term_id ); ?>"
							data-search="<?php echo esc_attr( $search_key ); ?>"
						>
							<img src="<?php echo esc_url( os_product_category_image( $category ) ); ?>" alt="">
							<span class="catalog-browse__root-name"><?php echo esc_html( $category->name ); ?></span>
							<span class="catalog-browse__count" data-cat-count="<?php echo esc_attr( (string) (int) $category->term_id ); ?>">(<?php echo esc_html( (string) (int) $category->count ); ?>)</span>
						</a>
					<?php endforeach; ?>
				</nav>
				<div class="catalog-browse__stage">
					<?php foreach ( $categories as $category ) : ?>
						<?php
						$term_link = get_term_link( $category );
						if ( is_wp_error( $term_link ) ) {
							continue;
						}
						$is_active = (int) $category->term_id === $active_id;
						$children  = os_header_catalog_mega_children( (int) $category->term_id );
						?>
						<section
							class="catalog-browse__pane<?php echo $is_active ? ' is-active' : ''; ?>"
							data-catalog-panel="<?php echo esc_attr( (string) $category->term_id ); ?>"
							<?php echo $is_active ? '' : ' hidden'; ?>
						>
							<header class="catalog-browse__pane-head">
								<div>
									<p class="eyebrow"><?php esc_html_e( 'Раздел', 'os' ); ?></p>
									<h2>
										<a href="<?php echo esc_url( $term_link ); ?>"><?php echo esc_html( $category->name ); ?></a>
										<span class="catalog-browse__count" data-cat-count="<?php echo esc_attr( (string) (int) $category->term_id ); ?>">(<?php echo esc_html( (string) (int) $category->count ); ?>)</span>
									</h2>
								</div>
								<a class="catalog-browse__all" href="<?php echo esc_url( $term_link ); ?>"><?php esc_html_e( 'Смотреть товары', 'os' ); ?></a>
							</header>
							<?php if ( $children ) : ?>
								<?php os_render_catalog_page_subs( (int) $category->term_id, 2, 4, $category->name ); ?>
							<?php else : ?>
								<p class="catalog-browse__empty"><?php esc_html_e( 'В этом разделе пока нет подрубрик.', 'os' ); ?></p>
							<?php endif; ?>
						</section>
					<?php endforeach; ?>
				</div>
			</div>
			<p class="catalog-browse__empty" data-catalog-page-empty hidden><?php esc_html_e( 'Рубрики не найдены', 'os' ); ?></p>
		</div>
	<?php else : ?>
		<p><?php esc_html_e( 'Рубрики каталога пока не созданы', 'os' ); ?></p>
	<?php endif; ?>
</main>
<?php
get_footer();
