<?php
/**
 * Поиск по товарам WooCommerce.
 *
 * @package Os
 */

get_header();

$count = (int) $wp_query->found_posts;
?>
<main id="main" class="wrap parts-page">
	<?php os_breadcrumbs(); ?>
	<section class="stock-head">
		<div>
			<p class="eyebrow"><?php esc_html_e( 'Поиск', 'os' ); ?></p>
			<h1>
				<?php
				printf(
					/* translators: %s search query */
					esc_html__( 'Поиск: %s', 'os' ),
					esc_html( get_search_query() )
				);
				?>
			</h1>
		</div>
	</section>
	<div class="parts-shell" data-catalog-results>
		<aside class="parts-side" data-catalog-side>
			<?php get_template_part( 'template-parts/catalog', 'filters' ); ?>
		</aside>
		<section class="parts-main">
			<div class="parts-toolbar">
				<?php get_template_part( 'template-parts/catalog', 'count', array( 'count' => $count ) ); ?>
			</div>
			<?php if ( have_posts() ) : ?>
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
