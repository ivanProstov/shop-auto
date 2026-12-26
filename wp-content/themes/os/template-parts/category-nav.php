<?php
/**
 * Навигация по соседним и дочерним рубрикам текущего уровня.
 * На /shop/ показывает корневые рубрики каталога.
 *
 * @package Os
 */

defined( 'ABSPATH' ) || exit;

$term       = os_current_product_cat();
$siblings   = array();
$children   = array();
$current_id = 0;
$is_shop    = function_exists( 'is_shop' ) && is_shop() && ! $term;

if ( $term ) {
	$nav        = os_product_cat_nav( $term );
	$siblings   = $nav['siblings'];
	$children   = $nav['children'];
	$current_id = (int) $term->term_id;
} elseif ( $is_shop ) {
	$children = os_product_cat_children(
		0,
		array(
			'include_hidden_in_grid' => true,
		)
	);
}

if ( ! $siblings && ! $children ) {
	return;
}
?>
<nav class="cat-nav" aria-label="<?php echo esc_attr( $is_shop ? __( 'Рубрики каталога', 'os' ) : __( 'Рубрики этого раздела', 'os' ) ); ?>">
	<?php if ( $siblings ) : ?>
		<div class="cat-nav__group">
			<p class="cat-nav__label"><?php esc_html_e( 'Соседние рубрики', 'os' ); ?></p>
			<div class="cat-nav__row">
				<?php foreach ( $siblings as $sibling ) : ?>
					<?php os_product_cat_nav_chip( $sibling, $current_id ); ?>
				<?php endforeach; ?>
			</div>
		</div>
	<?php endif; ?>

	<?php if ( $children ) : ?>
		<div class="cat-nav__group">
			<p class="cat-nav__label"><?php echo esc_html( $is_shop ? __( 'Рубрики', 'os' ) : __( 'Подрубрики', 'os' ) ); ?></p>
			<div class="cat-nav__row">
				<?php foreach ( $children as $child ) : ?>
					<?php os_product_cat_nav_chip( $child, $current_id, true ); ?>
				<?php endforeach; ?>
			</div>
		</div>
	<?php endif; ?>
</nav>
