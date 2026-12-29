<?php
/**
 * Template Name: Избранное
 *
 * Список отложенных товаров из cookie или профиля покупателя.
 *
 * @package Os
 */

get_header();

if ( have_posts() ) {
	the_post();
}

$wishlist_count = os_wishlist_count();
?>
<main id="main" class="wrap">
	<?php os_breadcrumbs(); ?>
	<section class="page-hero">
		<p class="eyebrow"><?php esc_html_e( 'Кабинет', 'os' ); ?></p>
		<h1><?php echo esc_html( get_the_title() ? get_the_title() : __( 'Избранное', 'os' ) ); ?></h1>
		<p>
			<?php
			echo esc_html(
				$wishlist_count
					? sprintf(
						/* translators: %d wishlist items count */
						_n( '%d отложенный товар', '%d отложенных товаров', $wishlist_count, 'os' ),
						$wishlist_count
					)
					: __( 'Отложенные запчасти без оформления заказа.', 'os' )
			);
			?>
		</p>
	</section>
	<?php get_template_part( 'template-parts/wishlist', 'list' ); ?>
</main>
<?php
get_footer();
