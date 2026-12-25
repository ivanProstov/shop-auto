<?php
/**
 * Template Name: Каталог рубрик
 *
 * Навигация по дереву категорий WooCommerce до четырёх уровней.
 *
 * @package Os
 */

defined( 'ABSPATH' ) || exit;

get_header();

if ( have_posts() ) {
	the_post();
}

$categories = os_product_categories(
	array(
		'parent'                 => 0,
		'include_hidden_in_grid' => false,
	)
);
$categories = array_values(
	array_filter(
		$categories,
		static function ( $category ) {
			return ! os_product_cat_is_fully_hidden( $category );
		}
	)
);
?>
<main id="main" class="wrap catalog-page">
	<?php os_breadcrumbs(); ?>
	<section class="page-hero catalog-hero">
		<p class="eyebrow"><?php esc_html_e( 'Каталог', 'os' ); ?></p>
		<h1><?php the_title(); ?></h1>
		<p><?php esc_html_e( 'Выберите рубрику и откройте нужный уровень вложенности.', 'os' ); ?></p>
	</section>
	<?php if ( $categories ) : ?>
		<div class="catalog-nav" data-catalog-tree>
			<nav class="catalog-nav__side" aria-label="<?php esc_attr_e( 'Рубрики каталога', 'os' ); ?>">
				<p class="catalog-nav__label"><?php esc_html_e( 'Рубрики', 'os' ); ?></p>
				<ul class="catalog-nav__roots">
					<?php foreach ( $categories as $index => $category ) : ?>
						<?php
						$term_link = get_term_link( $category );
						if ( is_wp_error( $term_link ) ) {
							continue;
						}
						$panel_id = 'catalog-panel-' . (int) $category->term_id;
						$children = os_product_cat_children(
							(int) $category->term_id,
							array(
								'include_hidden_in_grid' => false,
							)
						);
						?>
						<li class="catalog-nav__item">
							<a
								class="catalog-nav__root<?php echo 0 === (int) $index ? ' is-active' : ''; ?>"
								href="<?php echo esc_url( $term_link ); ?>"
								data-catalog-root="<?php echo esc_attr( (string) $category->term_id ); ?>"
								aria-controls="<?php echo esc_attr( $panel_id ); ?>"
							>
								<img src="<?php echo esc_url( os_product_category_image( $category ) ); ?>" alt="">
								<span><?php echo esc_html( $category->name ); ?></span>
							</a>
							<?php if ( $children ) : ?>
								<button
									class="catalog-nav__toggle"
									type="button"
									data-catalog-toggle-root="<?php echo esc_attr( (string) $category->term_id ); ?>"
									aria-expanded="false"
									aria-controls="<?php echo esc_attr( $panel_id ); ?>"
								>
									<span class="sr-only"><?php echo esc_html( sprintf( __( 'Показать подкатегории: %s', 'os' ), $category->name ) ); ?></span>
								</button>
							<?php endif; ?>
						</li>
					<?php endforeach; ?>
				</ul>
			</nav>
			<div class="catalog-nav__stage">
				<?php foreach ( $categories as $index => $category ) : ?>
					<?php
					$term_link = get_term_link( $category );
					if ( is_wp_error( $term_link ) ) {
						continue;
					}
					$panel_id = 'catalog-panel-' . (int) $category->term_id;
					$children = os_product_cat_children(
						(int) $category->term_id,
						array(
							'include_hidden_in_grid' => false,
						)
					);
					?>
					<section
						class="catalog-panel<?php echo 0 === (int) $index ? ' is-active' : ''; ?>"
						id="<?php echo esc_attr( $panel_id ); ?>"
						data-catalog-panel="<?php echo esc_attr( (string) $category->term_id ); ?>"
					>
						<header class="catalog-panel__head">
							<a class="catalog-panel__cover" href="<?php echo esc_url( $term_link ); ?>">
								<img src="<?php echo esc_url( os_product_category_image( $category ) ); ?>" alt="<?php echo esc_attr( $category->name ); ?>">
							</a>
							<div class="catalog-panel__meta">
								<p class="eyebrow"><?php esc_html_e( 'Рубрика', 'os' ); ?></p>
								<h2><?php echo esc_html( $category->name ); ?></h2>
								<p><?php echo esc_html( os_product_cat_count_label( (int) $category->count ) ); ?></p>
								<a class="text-link" href="<?php echo esc_url( $term_link ); ?>"><?php esc_html_e( 'Смотреть товары', 'os' ); ?></a>
							</div>
						</header>
						<?php if ( $children ) : ?>
							<div class="catalog-panel__tree" data-catalog-flyouts>
								<p class="catalog-panel__caption"><?php esc_html_e( 'Подкатегории', 'os' ); ?></p>
								<?php os_render_product_cat_children( (int) $category->term_id, 2, 4 ); ?>
							</div>
						<?php else : ?>
							<p class="catalog-panel__empty"><?php esc_html_e( 'В этой рубрике пока нет вложенных разделов.', 'os' ); ?></p>
						<?php endif; ?>
					</section>
				<?php endforeach; ?>
			</div>
		</div>
	<?php else : ?>
		<p><?php esc_html_e( 'Рубрики каталога пока не созданы', 'os' ); ?></p>
	<?php endif; ?>
</main>
<?php
get_footer();
