<?php
/**
 * Обёртка WooCommerce. Каталог и карточка товара рисует тема Ось.
 *
 * WooCommerce сначала ищет woocommerce.php и иначе не открывает archive-product.php
 * и single-product.php. Поэтому эти шаблоны подключаются здесь явно.
 *
 * @package Os
 */

defined( 'ABSPATH' ) || exit;

if ( function_exists( 'is_product' ) && is_product() ) {
	include get_template_directory() . '/single-product.php';
	return;
}

if ( function_exists( 'is_shop' ) && ( is_shop() || is_product_taxonomy() || is_post_type_archive( 'product' ) ) ) {
	include get_template_directory() . '/archive-product.php';
	return;
}

get_header();
?>
<main id="main" class="wrap parts-page">
	<?php os_breadcrumbs(); ?>
	<?php
	if ( function_exists( 'woocommerce_content' ) ) {
		woocommerce_content();
	}
	?>
</main>
<?php
get_footer();
