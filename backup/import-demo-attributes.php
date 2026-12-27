<?php
/**
 * Демо-атрибуты для фильтров: масла, аккумуляторы, шины.
 * Значения берутся из названий товаров.
 *
 * Запуск: wp eval-file import-demo-attributes.php
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Создаёт глобальный атрибут WooCommerce, если его ещё нет.
 *
 * @param string $slug  Slug без pa_.
 * @param string $label Подпись.
 */
function os_demo_ensure_attribute( $slug, $label ) {
	if ( ! wc_attribute_taxonomy_id_by_name( $slug ) ) {
		wc_create_attribute(
			array(
				'name'         => $label,
				'slug'         => $slug,
				'type'         => 'select',
				'order_by'     => 'name',
				'has_archives' => false,
			)
		);
		delete_transient( 'wc_attribute_taxonomies' );
	}

	$taxonomy = 'pa_' . $slug;
	if ( ! taxonomy_exists( $taxonomy ) ) {
		register_taxonomy(
			$taxonomy,
			array( 'product' ),
			array(
				'hierarchical' => false,
				'label'        => $label,
				'query_var'    => true,
				'rewrite'      => false,
				'public'       => false,
				'show_ui'      => false,
			)
		);
	}
}

/**
 * Пишет одно значение атрибута товару.
 *
 * @param WC_Product $product Товар.
 * @param string     $slug    Slug без pa_.
 * @param string     $value   Значение.
 */
function os_demo_set_product_attribute( $product, $slug, $value ) {
	$taxonomy = 'pa_' . $slug;
	$value    = trim( (string) $value );
	if ( '' === $value || ! taxonomy_exists( $taxonomy ) ) {
		return;
	}

	$term = get_term_by( 'name', $value, $taxonomy );
	if ( ! $term ) {
		$inserted = wp_insert_term( $value, $taxonomy );
		if ( is_wp_error( $inserted ) ) {
			$term = get_term_by( 'slug', sanitize_title( $value ), $taxonomy );
		} else {
			$term = get_term( (int) $inserted['term_id'], $taxonomy );
		}
	}
	if ( ! ( $term instanceof WP_Term ) ) {
		return;
	}

	wp_set_object_terms( $product->get_id(), array( (int) $term->term_id ), $taxonomy );

	$attribute = new WC_Product_Attribute();
	$attribute->set_id( (int) wc_attribute_taxonomy_id_by_name( $slug ) );
	$attribute->set_name( $taxonomy );
	$attribute->set_options( array( (int) $term->term_id ) );
	$attribute->set_visible( true );
	$attribute->set_variation( false );

	$attributes              = $product->get_attributes();
	$attributes[ $taxonomy ] = $attribute;
	$product->set_attributes( $attributes );
}

/**
 * Товары рубрики вместе с дочерними.
 *
 * @param int $term_id Id рубрики.
 * @return array<int, int>
 */
function os_demo_category_product_ids( $term_id ) {
	$ids = get_posts(
		array(
			'post_type'              => 'product',
			'post_status'            => 'publish',
			'posts_per_page'         => -1,
			'fields'                 => 'ids',
			'no_found_rows'          => true,
			'update_post_meta_cache' => false,
			'update_post_term_cache' => false,
			'tax_query'              => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
				array(
					'taxonomy'         => 'product_cat',
					'field'            => 'term_id',
					'terms'            => array( (int) $term_id ),
					'include_children' => true,
				),
			),
		)
	);

	return array_map( 'intval', (array) $ids );
}

$attributes = array(
	'viscosity'    => 'Вязкость',
	'volume'       => 'Объём, л',
	'composition'  => 'Состав',
	'capacity'     => 'Ёмкость, Ач',
	'cca'          => 'Пусковой ток, А',
	'polarity'     => 'Полярность',
	'season'       => 'Сезон',
	'tire_width'   => 'Ширина, мм',
	'tire_profile' => 'Профиль, %',
	'rim'          => 'Диаметр диска',
);

foreach ( $attributes as $slug => $label ) {
	os_demo_ensure_attribute( $slug, $label );
}

$filled = array(
	'oils'      => 0,
	'batteries' => 0,
	'tires'     => 0,
);

foreach ( os_demo_category_product_ids( 950 ) as $product_id ) {
	$product = wc_get_product( $product_id );
	if ( ! $product ) {
		continue;
	}
	$title = $product->get_name();
	if ( preg_match( '/\b(\d{1,2})W-?(\d{2})\b/i', $title, $match ) ) {
		os_demo_set_product_attribute( $product, 'viscosity', $match[1] . 'W-' . $match[2] );
	}
	if ( preg_match( '/(\d+)\s*л\b/u', $title, $match ) ) {
		os_demo_set_product_attribute( $product, 'volume', $match[1] . ' л' );
	}
	if ( preg_match( '/полусинтетическ/u', $title ) ) {
		os_demo_set_product_attribute( $product, 'composition', 'полусинтетическое' );
	} elseif ( preg_match( '/синтетическ/u', $title ) ) {
		os_demo_set_product_attribute( $product, 'composition', 'синтетическое' );
	} elseif ( preg_match( '/минеральн/u', $title ) ) {
		os_demo_set_product_attribute( $product, 'composition', 'минеральное' );
	}
	$product->save();
	++$filled['oils'];
}

foreach ( os_demo_category_product_ids( 1007 ) as $product_id ) {
	$product = wc_get_product( $product_id );
	if ( ! $product ) {
		continue;
	}
	$title = $product->get_name();
	if ( preg_match( '/(\d+)\s*Ач\s+(\d+)\s*А/u', $title, $match ) ) {
		os_demo_set_product_attribute( $product, 'capacity', $match[1] . ' Ач' );
		os_demo_set_product_attribute( $product, 'cca', $match[2] . ' А' );
	}
	if ( preg_match( '/прямая/u', $title ) ) {
		os_demo_set_product_attribute( $product, 'polarity', 'прямая' );
	} elseif ( preg_match( '/обратная/u', $title ) ) {
		os_demo_set_product_attribute( $product, 'polarity', 'обратная' );
	}
	$product->save();
	++$filled['batteries'];
}

foreach ( os_demo_category_product_ids( 1508 ) as $product_id ) {
	$product = wc_get_product( $product_id );
	if ( ! $product ) {
		continue;
	}
	$title = $product->get_name();
	if ( preg_match( '/(\d{3})\/(\d{2})\s*R(\d{2})/u', $title, $match ) ) {
		os_demo_set_product_attribute( $product, 'tire_width', $match[1] );
		os_demo_set_product_attribute( $product, 'tire_profile', $match[2] );
		os_demo_set_product_attribute( $product, 'rim', 'R' . $match[3] );
	}
	if ( preg_match( '/зимн/u', $title ) ) {
		os_demo_set_product_attribute( $product, 'season', 'зимняя' );
	} elseif ( preg_match( '/летн/u', $title ) ) {
		os_demo_set_product_attribute( $product, 'season', 'летняя' );
	} elseif ( preg_match( '/всесезон/u', $title ) ) {
		os_demo_set_product_attribute( $product, 'season', 'всесезонная' );
	}
	$product->save();
	++$filled['tires'];
}

echo 'oils=' . $filled['oils'] . ' batteries=' . $filled['batteries'] . ' tires=' . $filled['tires'] . "\n";
