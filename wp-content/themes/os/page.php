<?php
/**
 * Обычная страница. Корзина рисуется по макету ОСЬ.
 *
 * @package Os
 */

get_header();

$is_cart_page     = function_exists( 'is_cart' ) && is_cart();
$is_order_received = function_exists( 'is_wc_endpoint_url' ) && is_wc_endpoint_url( 'order-received' );
?>
<main id="main" class="wrap">
	<?php os_breadcrumbs(); ?>
	<?php if ( $is_cart_page ) : ?>
		<section class="page-hero cart-hero">
			<h1><?php esc_html_e( 'Моя корзина', 'os' ); ?></h1>
		</section>
		<div class="cart-board">
			<?php
			while ( have_posts() ) :
				the_post();
				the_content();
			endwhile;
			?>
		</div>
	<?php elseif ( $is_order_received ) : ?>
		<div class="order-received-board">
			<?php
			while ( have_posts() ) :
				the_post();
				the_content();
			endwhile;
			?>
		</div>
	<?php else : ?>
		<?php while ( have_posts() ) : ?>
			<?php the_post(); ?>
			<article <?php post_class(); ?>>
				<h1><?php the_title(); ?></h1>
				<div><?php the_content(); ?></div>
			</article>
		<?php endwhile; ?>
	<?php endif; ?>
</main>
<?php
get_footer();
