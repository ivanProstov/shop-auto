<?php
/**
 * Вспомогательные функции шаблонов.
 *
 * @package Os
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Запасные хлебные крошки, если нет Yoast и WooCommerce.
 */
function os_fallback_breadcrumbs() {
	$items   = array();
	$items[] = array(
		'url'  => home_url( '/' ),
		'name' => __( 'Главная', 'os' ),
	);

	if ( is_front_page() ) {
		return;
	}

	if ( is_page() ) {
		$items[] = array(
			'url'  => '',
			'name' => get_the_title(),
		);
	} elseif ( is_singular() ) {
		$items[] = array(
			'url'  => os_shop_url(),
			'name' => __( 'Каталог', 'os' ),
		);
		$items[] = array(
			'url'  => '',
			'name' => get_the_title(),
		);
	} else {
		$items[] = array(
			'url'  => '',
			'name' => wp_get_document_title(),
		);
	}

	echo '<nav class="crumbs breadcrumbs" aria-label="' . esc_attr__( 'Хлебные крошки', 'os' ) . '">';

	$last = count( $items ) - 1;
	foreach ( $items as $index => $item ) {
		if ( $index > 0 ) {
			echo '<span>/</span>';
		}
		if ( $index !== $last && ! empty( $item['url'] ) ) {
			echo '<a href="' . esc_url( $item['url'] ) . '">' . esc_html( $item['name'] ) . '</a>';
		} else {
			echo '<span>' . esc_html( $item['name'] ) . '</span>';
		}
	}

	echo '</nav>';
}

/**
 * Schema.org Product для карточки WooCommerce.
 *
 * @param WC_Product $product Товар.
 */
function os_product_schema( $product ) {
	if ( ! $product instanceof WC_Product ) {
		return;
	}

	$schema = array(
		'@context'    => 'https://schema.org',
		'@type'       => 'Product',
		'name'        => $product->get_name(),
		'sku'         => $product->get_sku(),
		'description' => wp_strip_all_tags( $product->get_short_description() ? $product->get_short_description() : $product->get_name() ),
		'offers'      => array(
			'@type'         => 'Offer',
			'priceCurrency' => get_woocommerce_currency(),
			'price'         => $product->get_price(),
			'availability'  => $product->is_in_stock() ? 'https://schema.org/InStock' : 'https://schema.org/PreOrder',
			'url'           => $product->get_permalink(),
		),
	);

	echo '<script type="application/ld+json">' . wp_json_encode( $schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . '</script>';
}

/**
 * URL демо-страниц темы. Пока ведут на якоря и шаблоны-заглушки.
 *
 * @param string $path Путь.
 * @return string
 */
function os_url( $path ) {
	return home_url( '/' . ltrim( $path, '/' ) );
}
