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
$wishlist_limit = os_wishlist_limit();
?>
<main id="main" class="wrap wishlist-page">
	<?php os_breadcrumbs(); ?>
	<section class="page-hero">
		<p class="eyebrow"><?php esc_html_e( 'Кабинет', 'os' ); ?></p>
		<h1><?php echo esc_html( get_the_title() ? get_the_title() : __( 'Избранное', 'os' ) ); ?></h1>
		<p data-wishlist-summary>
			<?php
			echo esc_html(
				$wishlist_count
					? sprintf(
						/* translators: 1: current count, 2: wishlist limit */
						__( '%1$d из %2$d товаров', 'os' ),
						$wishlist_count,
						$wishlist_limit
					)
					: sprintf(
						/* translators: %d wishlist limit */
						__( 'Можно сохранить до %d товаров.', 'os' ),
						$wishlist_limit
					)
			);
			?>
		</p>
	</section>
	<?php get_template_part( 'template-parts/wishlist', 'list' ); ?>
</main>
<?php
get_footer();
