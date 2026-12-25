<?php
/**
 * Обычная страница.
 *
 * @package Os
 */

get_header();
?>
<main id="main" class="wrap">
	<?php os_breadcrumbs(); ?>
	<?php while ( have_posts() ) : ?>
		<?php the_post(); ?>
		<article <?php post_class(); ?>>
			<h1><?php the_title(); ?></h1>
			<div><?php the_content(); ?></div>
		</article>
	<?php endwhile; ?>
</main>
<?php
get_footer();
