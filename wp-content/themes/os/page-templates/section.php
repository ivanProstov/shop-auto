<?php
/**
 * Template Name: Раздел каталога
 *
 * Страница раздела: товары выбранной категории WooCommerce.
 *
 * @package Os
 */

defined( 'ABSPATH' ) || exit;

get_header();

if ( have_posts() ) {
	the_post();
}

$term_slug = get_post_meta( get_the_ID(), '_os_product_cat', true );
$query     = new WP_Query(
	array(
		'post_type'      => 'product',
		'post_status'    => 'publish',
		'posts_per_page' => 20,
		'tax_query'      => $term_slug ? array(
			array(
				'taxonomy' => 'product_cat',
				'field'    => 'slug',
				'terms'    => $term_slug,
			),
		) : array(),
	)
);
?>
<main id="main" class="wrap parts-page">
	<?php os_breadcrumbs(); ?>
	<section class="stock-head">
		<div>
			<p class="eyebrow"><?php esc_html_e( 'Каталог', 'os' ); ?></p>
			<h1><?php the_title(); ?></h1>
			<p><?php echo esc_html( sprintf( /* translators: %d product count */ __( '%d позиций на складе', 'os' ), (int) $query->found_posts ) ); ?></p>
		</div>
	</section>
	<?php if ( $query->have_posts() ) : ?>
		<div class="parts-list">
			<?php
			while ( $query->have_posts() ) {
				$query->the_post();
				get_template_part( 'template-parts/catalog', 'rows' );
			}
			wp_reset_postdata();
			?>
		</div>
	<?php else : ?>
		<p><?php esc_html_e( 'В этом разделе пока нет товаров', 'os' ); ?></p>
	<?php endif; ?>
</main>
<?php
get_footer();
