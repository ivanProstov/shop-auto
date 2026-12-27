<?php
/**
 * Поиск по товарам WooCommerce.
 *
 * @package Os
 */

get_header();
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
	<div class="parts-shell">
		<aside class="parts-side">
			<?php get_template_part( 'template-parts/catalog', 'filters' ); ?>
		</aside>
		<section class="parts-main">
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
