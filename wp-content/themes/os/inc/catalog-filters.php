<?php
/**
 * Фильтры выдачи каталога: бренд, цена, наличие и атрибуты рубрики.
 *
 * @package Os
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Фильтр «оригинал / аналог» на выдаче.
 * Выключен, пока нет кросс-номеров: задача 26.
 *
 * @return bool
 */
function os_catalog_origin_filter_enabled() {
	return false;
}

/**
 * Поиск над списком товаров на выдаче.
 * Код формы сохранён, на витрине пока не выводим.
 *
 * @return bool
 */
function os_catalog_listing_search_enabled() {
	return false;
}

/**
 * Подпись общего числа товаров в текущей выдаче.
 *
 * @param int $count Количество найденных товаров.
 * @return string
 */
function os_catalog_found_label( $count ) {
	return sprintf(
		/* translators: %s: число товаров со склонением, например «14 товаров». */
		__( 'Найдено: %s', 'os' ),
		os_product_cat_count_label( $count )
	);
}

/**
 * Пока фильтр выключен, прячем его и стилями.
 *
 * @param array<int, string> $classes Классы body.
 * @return array<int, string>
 */
function os_catalog_origin_body_class( $classes ) {
	if ( ! os_catalog_origin_filter_enabled() ) {
		$classes[] = 'os-origin-filter-off';
	}

	return $classes;
}
add_filter( 'body_class', 'os_catalog_origin_body_class' );

/**
 * Страница списка товаров: магазин, рубрика или поиск.
 *
 * @return bool
 */
function os_is_catalog_listing() {
	if ( function_exists( 'is_shop' ) && is_shop() ) {
		return true;
	}

	if ( function_exists( 'is_product_taxonomy' ) && is_product_taxonomy() ) {
		return true;
	}

	return is_search();
}

/**
 * Текущие значения фильтров из адреса.
 *
 * @return array{brands: array<int, int>, min_price: string, max_price: string, stock: string, origin: string, specs: array<string, array<int, string>>}
 */
function os_catalog_filter_request() {
	$brands = array();
	if ( isset( $_GET['brand'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$raw = wp_unslash( $_GET['brand'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$raw = is_array( $raw ) ? $raw : array( $raw );
		foreach ( $raw as $brand_id ) {
			$brand_id = absint( $brand_id );
			if ( $brand_id ) {
				$brands[] = $brand_id;
			}
		}
	}

	$min_price = isset( $_GET['min_price'] ) ? wc_format_decimal( wp_unslash( $_GET['min_price'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$max_price = isset( $_GET['max_price'] ) ? wc_format_decimal( wp_unslash( $_GET['max_price'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$stock     = isset( $_GET['stock'] ) ? sanitize_key( wp_unslash( $_GET['stock'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$origin    = '';
	if ( os_catalog_origin_filter_enabled() && isset( $_GET['origin'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$origin = sanitize_key( wp_unslash( $_GET['origin'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	}

	if ( ! in_array( $stock, array( 'instock', 'order' ), true ) ) {
		$stock = '';
	}
	if ( ! in_array( $origin, array( 'original', 'analog' ), true ) ) {
		$origin = '';
	}

	return array(
		'brands'    => array_values( array_unique( $brands ) ),
		'min_price' => is_numeric( $min_price ) ? (string) $min_price : '',
		'max_price' => is_numeric( $max_price ) ? (string) $max_price : '',
		'stock'     => $stock,
		'origin'    => $origin,
		'specs'     => os_catalog_filter_spec_request(),
	);
}

/**
 * Выбранные значения атрибутивных фильтров из адреса.
 *
 * @return array<string, array<int, string>>
 */
function os_catalog_filter_spec_request() {
	if ( ! isset( $_GET['spec'] ) || ! is_array( $_GET['spec'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return array();
	}

	$raw   = wp_unslash( $_GET['spec'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$specs = array();

	foreach ( $raw as $slug => $values ) {
		$slug = sanitize_title( (string) $slug );
		if ( '' === $slug ) {
			continue;
		}
		$values = is_array( $values ) ? $values : array( $values );
		$clean  = array();
		foreach ( $values as $value ) {
			$value = sanitize_title( rawurldecode( (string) $value ) );
			if ( '' !== $value ) {
				$clean[] = $value;
			}
		}
		if ( $clean ) {
			$specs[ $slug ] = array_values( array_unique( $clean ) );
		}
	}

	return $specs;
}

/**
 * Ключ сортировки выдачи.
 *
 * @return string
 */
function os_catalog_sort_request() {
	$sort = isset( $_GET['sort'] ) ? sanitize_key( wp_unslash( $_GET['sort'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$allowed = array( 'price_asc', 'price_desc', 'name', 'stock' );

	return in_array( $sort, $allowed, true ) ? $sort : '';
}

/**
 * Подписи вариантов сортировки.
 *
 * @return array<string, string>
 */
function os_catalog_sort_choices() {
	return array(
		''           => __( 'По умолчанию', 'os' ),
		'price_asc'  => __( 'Цена: по возрастанию', 'os' ),
		'price_desc' => __( 'Цена: по убыванию', 'os' ),
		'name'       => __( 'По названию', 'os' ),
		'stock'      => __( 'По наличию', 'os' ),
	);
}

/**
 * Сумма для подписи тега цены.
 *
 * @param string $amount Сумма из адреса.
 * @return string
 */
function os_catalog_money_label( $amount ) {
	if ( function_exists( 'os_format_price' ) ) {
		return os_format_price( $amount, false );
	}

	return $amount . ' BYN';
}

/**
 * Аргументы адреса: фильтры, машина и сортировка.
 *
 * @param array<string, mixed> $changes Замены поверх текущего запроса.
 * @return array<string, mixed>
 */
function os_catalog_state_args( $changes = array() ) {
	$request = os_catalog_filter_request();
	$state   = array(
		'brands'    => $request['brands'],
		'min_price' => $request['min_price'],
		'max_price' => $request['max_price'],
		'stock'     => $request['stock'],
		'origin'    => $request['origin'],
		'specs'     => $request['specs'],
		'sort'      => os_catalog_sort_request(),
	);

	foreach ( $changes as $key => $value ) {
		if ( array_key_exists( $key, $state ) ) {
			$state[ $key ] = $value;
		}
	}

	$args = os_catalog_filter_keep_args();
	if ( $state['brands'] ) {
		$args['brand'] = array_values( array_map( 'absint', (array) $state['brands'] ) );
	}
	if ( '' !== (string) $state['min_price'] ) {
		$args['min_price'] = (string) $state['min_price'];
	}
	if ( '' !== (string) $state['max_price'] ) {
		$args['max_price'] = (string) $state['max_price'];
	}
	if ( $state['stock'] ) {
		$args['stock'] = (string) $state['stock'];
	}
	if ( os_catalog_origin_filter_enabled() && $state['origin'] ) {
		$args['origin'] = (string) $state['origin'];
	}
	if ( ! empty( $state['specs'] ) && is_array( $state['specs'] ) ) {
		foreach ( $state['specs'] as $slug => $values ) {
			$values = array_values( array_filter( array_map( 'sanitize_title', (array) $values ) ) );
			if ( $values ) {
				$args['spec'][ sanitize_title( (string) $slug ) ] = array_map( 'rawurldecode', $values );
			}
		}
	}
	if ( $state['sort'] ) {
		$args['sort'] = (string) $state['sort'];
	}

	return $args;
}

/**
 * Первая страница текущей выдачи с заданными фильтрами и сортировкой.
 *
 * @param array<string, mixed> $changes Замены поверх текущего запроса.
 * @return string
 */
function os_catalog_listing_url( $changes = array() ) {
	$args = os_catalog_state_args( $changes );
	$url  = os_catalog_filter_form_action();

	return $args ? add_query_arg( $args, $url ) : $url;
}

/**
 * Теги применённых фильтров. Сортировка в теги не входит.
 *
 * @return array<int, array{label: string, url: string}>
 */
function os_catalog_filter_chips() {
	$request = os_catalog_filter_request();
	$chips   = array();

	foreach ( $request['brands'] as $brand_id ) {
		$term = get_term( (int) $brand_id, 'product_brand' );
		if ( ! ( $term instanceof WP_Term ) ) {
			continue;
		}
		$left    = array_values( array_diff( $request['brands'], array( (int) $brand_id ) ) );
		$chips[] = array(
			'label' => $term->name,
			'url'   => os_catalog_listing_url( array( 'brands' => $left ) ),
		);
	}

	if ( 'instock' === $request['stock'] ) {
		$chips[] = array(
			'label' => __( 'В наличии', 'os' ),
			'url'   => os_catalog_listing_url( array( 'stock' => '' ) ),
		);
	} elseif ( 'order' === $request['stock'] ) {
		$chips[] = array(
			'label' => __( 'Под заказ', 'os' ),
			'url'   => os_catalog_listing_url( array( 'stock' => '' ) ),
		);
	}

	if ( '' !== $request['min_price'] ) {
		$chips[] = array(
			'label' => sprintf(
				/* translators: %s formatted minimum price */
				__( 'от %s', 'os' ),
				os_catalog_money_label( $request['min_price'] )
			),
			'url'   => os_catalog_listing_url( array( 'min_price' => '' ) ),
		);
	}
	if ( '' !== $request['max_price'] ) {
		$chips[] = array(
			'label' => sprintf(
				/* translators: %s formatted maximum price */
				__( 'до %s', 'os' ),
				os_catalog_money_label( $request['max_price'] )
			),
			'url'   => os_catalog_listing_url( array( 'max_price' => '' ) ),
		);
	}

	$search = os_catalog_search_query();
	if ( '' !== $search ) {
		$chips[] = array(
			'label' => sprintf(
				/* translators: %s search query */
				__( 'Поиск: %s', 'os' ),
				$search
			),
			'url'   => remove_query_arg( 's', os_catalog_listing_url() ),
		);
	}

	foreach ( $request['specs'] as $slug => $values ) {
		$taxonomy = 'pa_' . $slug;
		$label    = os_catalog_filter_spec_label( $slug );
		foreach ( $values as $value ) {
			$term = get_term_by( 'slug', $value, $taxonomy );
			$name = ( $term instanceof WP_Term ) ? $term->name : $value;
			$left = $request['specs'];
			$left[ $slug ] = array_values( array_diff( $values, array( $value ) ) );
			if ( ! $left[ $slug ] ) {
				unset( $left[ $slug ] );
			}
			$chips[] = array(
				'label' => $label ? $label . ': ' . $name : $name,
				'url'   => os_catalog_listing_url( array( 'specs' => $left ) ),
			);
		}
	}

	return $chips;
}

/**
 * Есть ли хотя бы один выбранный фильтр каталога.
 *
 * @return bool
 */
function os_catalog_filters_active() {
	$request = os_catalog_filter_request();

	$origin_on = os_catalog_origin_filter_enabled() && $request['origin'];

	return (bool) ( $request['brands'] || '' !== $request['min_price'] || '' !== $request['max_price'] || $request['stock'] || $origin_on || $request['specs'] || '' !== os_catalog_search_query() );
}

/**
 * Параметры адреса, которые фильтры должны сохранить.
 *
 * @return array<string, string>
 */
function os_catalog_filter_keep_args() {
	$keep = array();
	$keys = array( 's', 'post_type', 'make', 'model', 'make_name', 'model_name', 'generation', 'vehicle_id', 'vehicle_year', 'engine', 'volume', 'transmission', 'fit' );

	foreach ( $keys as $key ) {
		if ( ! isset( $_GET[ $key ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			continue;
		}
		$value = sanitize_text_field( wp_unslash( $_GET[ $key ] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( '' !== $value ) {
			$keep[ $key ] = $value;
		}
	}

	return $keep;
}

/**
 * Добавляет текущие фильтры и машину к ссылке каталога.
 *
 * @param string $url Базовый адрес.
 * @return string
 */
function os_catalog_filter_url( $url ) {
	$args = os_catalog_state_args();

	return $args ? add_query_arg( $args, $url ) : $url;
}

/**
 * Адрес текущей выдачи без фильтров каталога.
 *
 * @return string
 */
function os_catalog_filter_reset_url() {
	$on_category = function_exists( 'is_product_taxonomy' ) && is_product_taxonomy();

	if ( $on_category ) {
		$term = get_queried_object();
		$url  = ( $term instanceof WP_Term ) ? get_term_link( $term ) : os_shop_url();
		if ( is_wp_error( $url ) ) {
			$url = os_shop_url();
		}
	} elseif ( is_search() ) {
		$url = home_url( '/' );
	} else {
		$url = os_shop_url();
	}

	$keep = os_catalog_filter_keep_args();
	if ( $on_category || ! is_search() ) {
		unset( $keep['s'], $keep['post_type'] );
	}

	return $keep ? add_query_arg( $keep, $url ) : $url;
}

/**
 * Адрес формы фильтров.
 *
 * @return string
 */
function os_catalog_filter_form_action() {
	if ( function_exists( 'is_product_taxonomy' ) && is_product_taxonomy() ) {
		$term = get_queried_object();
		if ( $term instanceof WP_Term ) {
			$link = get_term_link( $term );
			if ( ! is_wp_error( $link ) ) {
				return $link;
			}
		}
	}

	if ( is_search() ) {
		return home_url( '/' );
	}

	return os_shop_url();
}

/**
 * Бренды, которые есть в текущей рубрике или подборе по машине.
 *
 * @return array<int, WP_Term>
 */
function os_catalog_filter_brands() {
	if ( ! taxonomy_exists( 'product_brand' ) ) {
		return array();
	}

	$ids = os_catalog_filter_scope_ids();
	$args = array(
		'taxonomy'   => 'product_brand',
		'hide_empty' => true,
		'orderby'    => 'name',
		'order'      => 'ASC',
	);
	if ( null !== $ids ) {
		if ( ! $ids ) {
			return array();
		}
		$args['object_ids'] = $ids;
	}

	$terms = get_terms( $args );
	if ( is_wp_error( $terms ) ) {
		return array();
	}

	$counts = os_catalog_filter_brand_counts( $ids );
	foreach ( $terms as $term ) {
		$term_id = (int) $term->term_id;
		if ( isset( $counts[ $term_id ] ) ) {
			$term->count = $counts[ $term_id ];
		}
	}

	return $terms;
}

/**
 * Количество товаров бренда в текущей выдаче без фильтров бренда, цены и наличия.
 *
 * @param array<int, int>|null $ids Id товаров области или null для всего каталога.
 * @return array<int, int>
 */
function os_catalog_filter_brand_counts( $ids ) {
	global $wpdb;

	if ( null === $ids ) {
		return array();
	}
	if ( ! $ids ) {
		return array();
	}

	$id_list = implode( ',', array_map( 'intval', $ids ) );
	$rows    = $wpdb->get_results(
		"SELECT tt.term_id, COUNT(DISTINCT tr.object_id) AS total
		FROM {$wpdb->term_relationships} tr
		INNER JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id
		WHERE tt.taxonomy = 'product_brand' AND tr.object_id IN ({$id_list})
		GROUP BY tt.term_id"
	); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared

	$counts = array();
	foreach ( (array) $rows as $row ) {
		$counts[ (int) $row->term_id ] = (int) $row->total;
	}

	return $counts;
}

/**
 * Id товаров текущей выдачи без фильтров бренда, цены, наличия и типа.
 *
 * @return array<int, int>|null Null значит весь каталог.
 */
function os_catalog_filter_scope_ids() {
	$vehicle = function_exists( 'os_picker_request_vehicle' ) ? os_picker_request_vehicle() : null;
	$term    = function_exists( 'os_current_product_cat' ) ? os_current_product_cat() : null;
	$search  = os_catalog_search_query();

	if ( ! $vehicle && ! $term && '' === $search ) {
		return null;
	}

	$query_args = array(
		'post_type'              => 'product',
		'post_status'            => 'publish',
		'posts_per_page'         => -1,
		'fields'                 => 'ids',
		'no_found_rows'          => true,
		'update_post_meta_cache' => false,
		'update_post_term_cache' => false,
	);

	if ( $term instanceof WP_Term ) {
		$query_args['tax_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
			array(
				'taxonomy'         => 'product_cat',
				'field'            => 'term_id',
				'terms'            => array( (int) $term->term_id ),
				'include_children' => true,
			),
		);
	}

	if ( '' !== $search ) {
		$query_args['s'] = $search;
	}

	if ( $vehicle && function_exists( 'os_picker_matching_product_ids' ) ) {
		$query_args['post__in'] = os_picker_matching_product_ids( $vehicle );
	}

	$ids = get_posts( $query_args );
	return array_map( 'intval', (array) $ids );
}

/**
 * Накладывает фильтры на основной запрос выдачи.
 *
 * @param WP_Query $query Запрос.
 */
function os_catalog_filter_query( $query ) {
	if ( is_admin() || ! $query->is_main_query() ) {
		return;
	}

	$is_product_query = $query->is_post_type_archive( 'product' ) || $query->is_tax( get_object_taxonomies( 'product' ) ) || $query->is_search();
	if ( ! $is_product_query ) {
		return;
	}

	$request   = os_catalog_filter_request();
	$tax_query = (array) $query->get( 'tax_query' );
	$meta_query = (array) $query->get( 'meta_query' );
	$search    = os_catalog_search_query();

	if ( '' !== $search && ! $query->is_search() ) {
		$query->set( 's', $search );
	}

	if ( $request['brands'] ) {
		$tax_query[] = array(
			'taxonomy' => 'product_brand',
			'field'    => 'term_id',
			'terms'    => $request['brands'],
			'operator' => 'IN',
		);
	}

	foreach ( $request['specs'] as $slug => $values ) {
		$taxonomy = 'pa_' . $slug;
		if ( ! taxonomy_exists( $taxonomy ) || ! $values ) {
			continue;
		}
		$tax_query[] = array(
			'taxonomy' => $taxonomy,
			'field'    => 'slug',
			'terms'    => $values,
			'operator' => 'IN',
		);
	}

	// Фильтр оригинал/аналог: задача 26, после кросс-таблицы.
	if ( os_catalog_origin_filter_enabled() && $request['origin'] ) {
		$origin_query = os_catalog_origin_tax_query( $request['origin'] );
		if ( $origin_query ) {
			$tax_query[] = $origin_query;
		}
	}

	if ( '' !== $request['min_price'] || '' !== $request['max_price'] ) {
		$price = array(
			'key'     => '_price',
			'type'    => 'DECIMAL(10,2)',
			'compare' => 'BETWEEN',
			'value'   => array(
				'' !== $request['min_price'] ? (float) $request['min_price'] : 0,
				'' !== $request['max_price'] ? (float) $request['max_price'] : 999999,
			),
		);
		$meta_query[] = $price;
	}

	if ( 'instock' === $request['stock'] ) {
		$meta_query[] = array(
			'key'   => '_stock_status',
			'value' => 'instock',
		);
	} elseif ( 'order' === $request['stock'] ) {
		$meta_query[] = array(
			'key'     => '_stock_status',
			'value'   => 'instock',
			'compare' => '!=',
		);
	}

	if ( $tax_query ) {
		$query->set( 'tax_query', $tax_query );
	}
	$sort = os_catalog_sort_request();
	if ( 'price_asc' === $sort || 'price_desc' === $sort ) {
		$meta_query['os_sort_price'] = array(
			'key'     => '_price',
			'type'    => 'DECIMAL(10,2)',
			'compare' => 'EXISTS',
		);
		$query->set( 'orderby', array( 'os_sort_price' => 'price_asc' === $sort ? 'ASC' : 'DESC' ) );
		$query->set( 'order', 'price_asc' === $sort ? 'ASC' : 'DESC' );
	} elseif ( 'name' === $sort ) {
		$query->set( 'orderby', 'title' );
		$query->set( 'order', 'ASC' );
	} elseif ( 'stock' === $sort ) {
		$meta_query['os_sort_stock'] = array(
			'key'     => '_stock_status',
			'compare' => 'EXISTS',
		);
		$query->set( 'orderby', array( 'os_sort_stock' => 'ASC', 'title' => 'ASC' ) );
		$query->set( 'order', 'ASC' );
	}

	if ( $meta_query ) {
		$query->set( 'meta_query', $meta_query );
	}
}
add_action( 'pre_get_posts', 'os_catalog_filter_query', 20 );

/**
 * Условие выборки оригинал/аналог.
 * Сейчас пусто: отличать товары можно будет только по кросс-таблице задачи 24.
 *
 * @param string $origin original|analog.
 * @return array<string, mixed>|null
 */
function os_catalog_origin_tax_query( $origin ) {
	unset( $origin );

	return null;
}

/**
 * Доля товаров рубрики, при которой атрибут становится фильтром.
 *
 * @return float
 */
function os_catalog_attr_min_share() {
	return 0.5;
}

/**
 * Атрибуты, которые не становятся фильтрами выдачи.
 *
 * @return array<int, string>
 */
function os_catalog_filter_skipped_attributes() {
	return array( 'brand', 'oem', 'obem' );
}

/**
 * Подпись атрибута для фильтра и тега.
 *
 * @param string $slug Slug без pa_.
 * @return string
 */
function os_catalog_filter_spec_label( $slug ) {
	$slug = sanitize_title( (string) $slug );
	if ( function_exists( 'wc_attribute_label' ) ) {
		$label = wc_attribute_label( 'pa_' . $slug );
		if ( $label ) {
			return $label;
		}
	}

	return $slug;
}

/**
 * Порядок атрибутивных фильтров как на витрине Armtek.
 *
 * @return array<int, string>
 */
function os_catalog_filter_spec_order() {
	return array( 'viscosity', 'volume', 'composition', 'capacity', 'cca', 'polarity', 'season', 'tire_width', 'tire_profile', 'rim' );
}

/**
 * Атрибутивные фильтры рубрики или поиска.
 * Поле видно, если у товаров текущей выдачи есть хотя бы два значения атрибута.
 *
 * @return array<int, array{slug: string, taxonomy: string, label: string, terms: array<int, WP_Term>}>
 */
function os_catalog_filter_specs() {
	$on_category = function_exists( 'is_product_taxonomy' ) && is_product_taxonomy();
	if ( ! $on_category && ! is_search() ) {
		return array();
	}

	$ids = os_catalog_filter_scope_ids();
	if ( ! $ids ) {
		return array();
	}

	$specs = array();

	foreach ( os_catalog_filter_candidate_attributes() as $slug ) {
		$taxonomy = 'pa_' . $slug;
		if ( ! taxonomy_exists( $taxonomy ) ) {
			continue;
		}

		$terms = os_catalog_filter_spec_terms( $taxonomy, $ids );
		if ( count( $terms ) < 2 ) {
			continue;
		}

		$filled = 0;
		foreach ( $terms as $term ) {
			$filled += (int) $term->count;
		}
		if ( $filled < 2 ) {
			continue;
		}

		$specs[] = array(
			'slug'     => $slug,
			'taxonomy' => $taxonomy,
			'label'    => os_catalog_filter_spec_label( $slug ),
			'terms'    => $terms,
		);
	}

	return $specs;
}

/**
 * Кандидаты в атрибутивные фильтры.
 *
 * @return array<int, string>
 */
function os_catalog_filter_candidate_attributes() {
	if ( ! function_exists( 'wc_get_attribute_taxonomies' ) ) {
		return array();
	}

	$skipped = os_catalog_filter_skipped_attributes();
	$slugs   = array();
	foreach ( wc_get_attribute_taxonomies() as $attribute ) {
		$slug = (string) $attribute->attribute_name;
		if ( in_array( $slug, $skipped, true ) ) {
			continue;
		}
		$slugs[] = $slug;
	}

	$order = os_catalog_filter_spec_order();
	usort(
		$slugs,
		static function ( $left, $right ) use ( $order ) {
			$left_pos  = array_search( $left, $order, true );
			$right_pos = array_search( $right, $order, true );
			$left_pos  = false === $left_pos ? 100 : (int) $left_pos;
			$right_pos = false === $right_pos ? 100 : (int) $right_pos;
			if ( $left_pos === $right_pos ) {
				return strcasecmp( $left, $right );
			}
			return $left_pos <=> $right_pos;
		}
	);

	return $slugs;
}

/**
 * Значения атрибута среди товаров текущей выдачи.
 *
 * @param string           $taxonomy Таксономия pa_*.
 * @param array<int, int>  $ids      Id товаров области.
 * @return array<int, WP_Term>
 */
function os_catalog_filter_spec_terms( $taxonomy, $ids ) {
	$terms = get_terms(
		array(
			'taxonomy'   => $taxonomy,
			'hide_empty' => true,
			'object_ids' => $ids,
		)
	);
	if ( is_wp_error( $terms ) || ! $terms ) {
		return array();
	}

	$counts = os_catalog_filter_spec_counts( $taxonomy, $ids );
	$ready  = array();
	foreach ( $terms as $term ) {
		$term_id = (int) $term->term_id;
		$count   = isset( $counts[ $term_id ] ) ? (int) $counts[ $term_id ] : 0;
		if ( $count < 1 ) {
			continue;
		}
		$term->count = $count;
		$ready[]     = $term;
	}

	if ( count( $ready ) > 30 ) {
		return array();
	}

	usort(
		$ready,
		static function ( $left, $right ) {
			return strnatcasecmp( $left->name, $right->name );
		}
	);

	return $ready;
}

/**
 * Сколько товаров области имеют каждое значение атрибута.
 *
 * @param string          $taxonomy Таксономия pa_*.
 * @param array<int, int> $ids      Id товаров области.
 * @return array<int, int>
 */
function os_catalog_filter_spec_counts( $taxonomy, $ids ) {
	global $wpdb;

	if ( ! $ids ) {
		return array();
	}

	$id_list = implode( ',', array_map( 'intval', $ids ) );
	$rows    = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT tt.term_id, COUNT(DISTINCT tr.object_id) AS total
			FROM {$wpdb->term_relationships} tr
			INNER JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id
			WHERE tt.taxonomy = %s AND tr.object_id IN ({$id_list})
			GROUP BY tt.term_id",
			$taxonomy
		)
	); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared

	$counts = array();
	foreach ( (array) $rows as $row ) {
		$counts[ (int) $row->term_id ] = (int) $row->total;
	}

	return $counts;
}
