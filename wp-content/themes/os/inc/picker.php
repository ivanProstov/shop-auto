<?php
/**
 * Подбор по авто: справочник, каскад формы и фильтр каталога.
 *
 * @package Os
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Марки справочника.
 *
 * @return array<int, string>
 */
function os_picker_brands() {
	global $wpdb;

	os_vehicles_maybe_install_table();
	$table  = os_vehicles_table();
	$brands = $wpdb->get_col( "SELECT DISTINCT brand FROM {$table} WHERE brand <> '' ORDER BY brand" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared

	return array_values( array_filter( array_map( 'strval', (array) $brands ) ) );
}

/**
 * Модели выбранной марки.
 *
 * @param string $brand Марка.
 * @return array<int, string>
 */
function os_picker_models( $brand ) {
	global $wpdb;

	$brand = trim( (string) $brand );
	if ( '' === $brand ) {
		return array();
	}

	$table  = os_vehicles_table();
	$models = $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT model FROM {$table} WHERE brand = %s AND model <> '' ORDER BY model", $brand ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared

	return array_values( array_filter( array_map( 'strval', (array) $models ) ) );
}

/**
 * Поколения выбранной модели.
 *
 * @param string $brand Марка.
 * @param string $model Модель.
 * @return array<int, array{id: int, generation: string, year_start: string, year_end: string}>
 */
function os_picker_generations( $brand, $model ) {
	global $wpdb;

	$brand = trim( (string) $brand );
	$model = trim( (string) $model );
	if ( '' === $brand || '' === $model ) {
		return array();
	}

	$table = os_vehicles_table();
	$rows  = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT id, generation, year_start, year_end FROM {$table} WHERE brand = %s AND model = %s ORDER BY year_start, generation",
			$brand,
			$model
		),
		ARRAY_A
	); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared

	$data = array();
	foreach ( (array) $rows as $row ) {
		$data[] = array(
			'id'         => (int) $row['id'],
			'generation' => (string) $row['generation'],
			'year_start' => null === $row['year_start'] ? '' : (string) $row['year_start'],
			'year_end'   => null === $row['year_end'] ? '' : (string) $row['year_end'],
		);
	}

	return $data;
}

/**
 * Годы поколения: от начала до конца, пустой конец — текущий год.
 *
 * @param string $year_start Год начала.
 * @param string $year_end   Год окончания.
 * @return array<int, string>
 */
function os_picker_years( $year_start, $year_end ) {
	$start = os_vehicles_year( $year_start );
	$end   = os_vehicles_year( $year_end );
	$now   = (int) gmdate( 'Y' );

	if ( ! $start && ! $end ) {
		return array();
	}
	if ( ! $start ) {
		$start = $end;
	}
	if ( ! $end ) {
		$end = $now;
	}
	if ( $end < $start ) {
		$end = $start;
	}

	$years = array();
	for ( $year = $end; $year >= $start; $year-- ) {
		$years[] = (string) $year;
	}

	return $years;
}

/**
 * Запись справочника по id или по марке, модели и поколению.
 *
 * @param array<string, mixed> $vehicle Выбранный автомобиль.
 * @return array<string, mixed>|null
 */
function os_picker_vehicle_row( $vehicle ) {
	global $wpdb;

	$table = os_vehicles_table();
	$id    = isset( $vehicle['vehicle_id'] ) ? absint( $vehicle['vehicle_id'] ) : 0;
	if ( $id ) {
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT id, brand, model, generation, year_start, year_end FROM {$table} WHERE id = %d", $id ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		if ( is_array( $row ) ) {
			return $row;
		}
	}

	$brand      = isset( $vehicle['make_name'] ) ? trim( (string) $vehicle['make_name'] ) : '';
	$model      = isset( $vehicle['model_name'] ) ? trim( (string) $vehicle['model_name'] ) : '';
	$generation = isset( $vehicle['generation'] ) ? trim( (string) $vehicle['generation'] ) : '';
	if ( '' === $brand || '' === $model ) {
		return null;
	}

	if ( '' !== $generation ) {
		$row = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT id, brand, model, generation, year_start, year_end FROM {$table} WHERE brand = %s AND model = %s AND generation = %s LIMIT 1",
				$brand,
				$model,
				$generation
			),
			ARRAY_A
		); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return is_array( $row ) ? $row : null;
	}

	return null;
}

/**
 * Нормализует выбранный автомобиль из массива запроса или cookie.
 *
 * @param array<string, mixed> $raw Сырые поля.
 * @return array<string, string>|null
 */
function os_picker_normalize_vehicle( $raw ) {
	if ( ! is_array( $raw ) ) {
		return null;
	}

	$make_name  = isset( $raw['make_name'] ) ? sanitize_text_field( (string) $raw['make_name'] ) : '';
	$model_name = isset( $raw['model_name'] ) ? sanitize_text_field( (string) $raw['model_name'] ) : '';
	$make       = isset( $raw['make'] ) ? sanitize_text_field( (string) $raw['make'] ) : '';
	$model      = isset( $raw['model'] ) ? sanitize_text_field( (string) $raw['model'] ) : '';

	if ( '' === $make_name && '' !== $make && ! preg_match( '/^[a-z0-9-]+$/', $make ) ) {
		$make_name = $make;
	}
	if ( '' === $model_name && '' !== $model && ! preg_match( '/^[a-z0-9%-]+$/', $model ) ) {
		$model_name = $model;
	}

	$vehicle = array(
		'make'         => sanitize_title( $make_name ? $make_name : $make ),
		'model'        => sanitize_title( $model_name ? $model_name : $model ),
		'make_name'    => $make_name,
		'model_name'   => $model_name,
		'generation'   => isset( $raw['generation'] ) ? sanitize_text_field( (string) $raw['generation'] ) : '',
		'vehicle_id'   => isset( $raw['vehicle_id'] ) ? (string) absint( $raw['vehicle_id'] ) : '',
		'year'         => isset( $raw['year'] ) ? sanitize_text_field( (string) $raw['year'] ) : '',
		'engine'       => isset( $raw['engine'] ) ? os_fitment_normalize_engine_type( $raw['engine'] ) : '',
		'volume'       => isset( $raw['volume'] ) ? os_fitment_normalize_engine_volume( $raw['volume'] ) : '',
		'transmission' => isset( $raw['transmission'] ) ? os_fitment_normalize_transmission( $raw['transmission'] ) : '',
	);

	if ( '' === $vehicle['volume'] && isset( $raw['engine'] ) && '' === $vehicle['engine'] ) {
		$vehicle['volume'] = os_fitment_normalize_engine_volume( $raw['engine'] );
	}

	if ( ! $vehicle['make'] ) {
		return null;
	}

	$row = os_picker_vehicle_row( $vehicle );
	if ( $row ) {
		$vehicle['vehicle_id'] = (string) (int) $row['id'];
		$vehicle['make_name']  = (string) $row['brand'];
		$vehicle['model_name'] = (string) $row['model'];
		$vehicle['make']       = sanitize_title( $row['brand'] );
		$vehicle['model']      = sanitize_title( $row['model'] );
		if ( '' === $vehicle['generation'] ) {
			$vehicle['generation'] = (string) $row['generation'];
		}
	}

	return $vehicle;
}

/**
 * Автомобиль из GET-параметров подбора.
 *
 * @return array<string, string>|null
 */
function os_picker_request_vehicle() {
	if ( function_exists( 'os_fitment_enabled' ) && ! os_fitment_enabled() ) {
		return null;
	}

	$keys = array( 'make', 'model', 'make_name', 'model_name', 'generation', 'vehicle_id', 'vehicle_year', 'engine', 'volume', 'transmission' );
	$raw  = array();
	foreach ( $keys as $key ) {
		if ( isset( $_GET[ $key ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$raw[ $key ] = wp_unslash( $_GET[ $key ] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		}
	}

	if ( empty( $raw['make'] ) && empty( $raw['make_name'] ) ) {
		return null;
	}

	if ( ! empty( $raw['vehicle_year'] ) && empty( $raw['year'] ) ) {
		$raw['year'] = $raw['vehicle_year'];
	}

	return os_picker_normalize_vehicle( $raw );
}

/**
 * Текущий автомобиль: сначала GET подбора, затем cookie.
 *
 * @return array<string, string>|null
 */
function os_picker_current_vehicle() {
	$request = os_picker_request_vehicle();
	if ( $request ) {
		return $request;
	}

	return os_current_vehicle();
}

/**
 * GET-параметры выбранного автомобиля.
 *
 * @param array<string, string> $vehicle Автомобиль.
 * @return array<string, string>
 */
function os_picker_vehicle_query_args( $vehicle ) {
	$args = array(
		'fit' => '1',
	);

	foreach ( array( 'make', 'model', 'make_name', 'model_name', 'generation', 'vehicle_id', 'engine', 'volume', 'transmission' ) as $key ) {
		if ( ! empty( $vehicle[ $key ] ) ) {
			$args[ $key ] = (string) $vehicle[ $key ];
		}
	}

	if ( ! empty( $vehicle['year'] ) ) {
		$args['vehicle_year'] = (string) $vehicle['year'];
	}

	return $args;
}

/**
 * Страница выдачи товаров, где действует фильтр по авто.
 *
 * @return bool
 */
function os_picker_is_catalog_listing() {
	if ( is_admin() ) {
		return false;
	}

	if ( function_exists( 'is_shop' ) && is_shop() ) {
		return true;
	}

	if ( function_exists( 'is_product_taxonomy' ) && is_product_taxonomy() ) {
		return true;
	}

	if ( function_exists( 'is_post_type_archive' ) && is_post_type_archive( 'product' ) ) {
		return true;
	}

	return is_search();
}

/**
 * Если авто сохранено в куке, переносит его в параметры запроса выдачи.
 */
function os_picker_sync_vehicle_query() {
	if ( ! os_picker_is_catalog_listing() || os_picker_request_vehicle() ) {
		return;
	}

	$vehicle = os_current_vehicle();
	if ( ! $vehicle ) {
		return;
	}

	wp_safe_redirect( add_query_arg( os_picker_vehicle_query_args( $vehicle ) ) );
	exit;
}
add_action( 'template_redirect', 'os_picker_sync_vehicle_query', 5 );

/**
 * Год входит в диапазон строки применяемости.
 *
 * @param array<string, mixed> $row  Строка применяемости.
 * @param string               $year Выбранный год.
 * @return bool
 */
function os_picker_year_in_row( $row, $year ) {
	$year = os_vehicles_year( $year );
	if ( ! $year ) {
		return true;
	}

	$start = isset( $row['year_start'] ) ? os_vehicles_year( $row['year_start'] ) : null;
	$end   = isset( $row['year_end'] ) ? os_vehicles_year( $row['year_end'] ) : null;
	if ( $start && $year < $start ) {
		return false;
	}
	if ( $end && $year > $end ) {
		return false;
	}

	return true;
}

/**
 * Строка применяемости относится к выбранной машине.
 *
 * @param array<string, mixed>  $row     Строка применяемости.
 * @param array<string, string> $vehicle Автомобиль.
 * @return bool
 */
function os_picker_row_matches_vehicle( $row, $vehicle ) {
	$vehicle_id = isset( $vehicle['vehicle_id'] ) ? absint( $vehicle['vehicle_id'] ) : 0;
	$row_id     = isset( $row['vehicle_id'] ) ? absint( $row['vehicle_id'] ) : 0;
	if ( $vehicle_id && $row_id ) {
		if ( $vehicle_id !== $row_id ) {
			return false;
		}
	} else {
		$make  = isset( $vehicle['make'] ) ? (string) $vehicle['make'] : '';
		$model = isset( $vehicle['model'] ) ? (string) $vehicle['model'] : '';
		if ( ! $make || $row['make'] !== $make ) {
			return false;
		}
		if ( $model && $row['model'] !== $model ) {
			return false;
		}
		$generation = isset( $vehicle['generation'] ) ? (string) $vehicle['generation'] : '';
		if ( '' !== $generation && '' !== (string) $row['generation'] && $generation !== (string) $row['generation'] ) {
			return false;
		}
	}

	return os_picker_year_in_row( $row, isset( $vehicle['year'] ) ? $vehicle['year'] : '' );
}

/**
 * Параметры двигателя и коробки выбранной машины как строка применяемости.
 *
 * @param array<string, string> $vehicle Автомобиль.
 * @return array<string, mixed>
 */
function os_picker_vehicle_params_row( $vehicle ) {
	$engine = isset( $vehicle['engine'] ) ? (string) $vehicle['engine'] : '';
	$volume = isset( $vehicle['volume'] ) ? (string) $vehicle['volume'] : '';
	$gear   = isset( $vehicle['transmission'] ) ? (string) $vehicle['transmission'] : '';
	$pairs  = array();
	if ( '' !== $engine || '' !== $volume ) {
		$pairs[] = array(
			'engine' => $engine,
			'volume' => $volume,
		);
	}

	return array(
		'engines'       => $pairs,
		'transmissions' => '' !== $gear ? array( $gear ) : array(),
	);
}

/**
 * Подходит ли товар к выбранной машине с учётом поколения, года и параметров.
 *
 * Марка обязательна. Модель, поколение, год, двигатель, объём и коробка
 * учитываются только если они переданы в запросе.
 *
 * @param WC_Product                 $product Товар.
 * @param array<string, string>|null $vehicle Автомобиль.
 * @return bool
 */
function os_product_fits_picker_vehicle( $product, $vehicle ) {
	if ( ! is_array( $vehicle ) || empty( $vehicle['make'] ) ) {
		return true;
	}

	$params = os_picker_vehicle_params_row( $vehicle );
	foreach ( os_product_fitment( $product ) as $row ) {
		if ( os_picker_row_matches_vehicle( $row, $vehicle ) && os_fitment_rows_params_match( $params, $row ) ) {
			return true;
		}
	}

	return false;
}

/**
 * Id опубликованных товаров, подходящих к машине.
 *
 * @param array<string, string> $vehicle Автомобиль.
 * @return array<int, int>
 */
function os_picker_matching_product_ids( $vehicle ) {
	static $cache = array();

	$key = wp_json_encode( $vehicle );
	if ( isset( $cache[ $key ] ) ) {
		return $cache[ $key ];
	}

	$transient_key = 'os_picker_ids_' . md5( ( function_exists( 'os_catalog_cache_version' ) ? os_catalog_cache_version() : '1' ) . '|' . $key );
	$cached        = get_transient( $transient_key );
	if ( is_array( $cached ) ) {
		$cache[ $key ] = $cached;
		return $cached;
	}

	$ids = array();
	if ( function_exists( 'os_fitment_table_in_use' ) && os_fitment_table_in_use() ) {
		$ids = os_fitment_table_product_ids_for_vehicle( $vehicle );
	} else {
		$query_args = array(
			'post_type'              => 'product',
			'post_status'            => 'publish',
			'posts_per_page'         => -1,
			'fields'                 => 'ids',
			'no_found_rows'          => true,
			'update_post_meta_cache' => true,
			'update_post_term_cache' => false,
		);
		$fitment_query = function_exists( 'os_fitment_vehicle_meta_query' ) ? os_fitment_vehicle_meta_query( $vehicle ) : null;
		if ( $fitment_query ) {
			$query_args['meta_query'] = array( $fitment_query ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
		}
		$ids = get_posts( $query_args );
	}
	if ( $ids ) {
		_prime_post_caches( $ids, true, true );
	}

	$matched = array();
	foreach ( $ids as $product_id ) {
		$product = wc_get_product( $product_id );
		if ( $product instanceof WC_Product && os_product_fits_picker_vehicle( $product, $vehicle ) ) {
			$matched[] = (int) $product_id;
		}
	}

	$matched       = $matched ? $matched : array( 0 );
	$cache[ $key ] = $matched;
	set_transient( $transient_key, $matched, HOUR_IN_SECONDS );

	return $matched;
}

/**
 * Варианты двигателя, объёма и коробки из применяемости товаров к этой машине.
 *
 * @param array<string, string> $vehicle Автомобиль.
 * @return array{engines: array<int, string>, volumes: array<int, string>, transmissions: array<int, string>}
 */
function os_picker_fitment_options( $vehicle ) {
	$engines       = array();
	$volumes       = array();
	$transmissions = array();
	$ids = os_picker_matching_product_ids( $vehicle );
	if ( array( 0 ) === $ids ) {
		$ids = array();
	}
	if ( $ids ) {
		_prime_post_caches( $ids, true, true );
	}

	foreach ( $ids as $product_id ) {
		$product = wc_get_product( $product_id );
		if ( ! $product instanceof WC_Product ) {
			continue;
		}
		foreach ( os_product_fitment( $product ) as $row ) {
			if ( ! os_picker_row_matches_vehicle( $row, $vehicle ) ) {
				continue;
			}
			foreach ( os_fitment_row_engines( $row ) as $pair ) {
				if ( '' !== $pair['engine'] && ! in_array( $pair['engine'], $engines, true ) ) {
					$engines[] = $pair['engine'];
				}
				if ( '' !== $pair['volume'] && ! in_array( $pair['volume'], $volumes, true ) ) {
					$volumes[] = $pair['volume'];
				}
			}
			foreach ( os_fitment_row_transmissions( $row ) as $gear ) {
				if ( '' !== $gear && ! in_array( $gear, $transmissions, true ) ) {
					$transmissions[] = $gear;
				}
			}
		}
	}

	sort( $engines, SORT_NATURAL | SORT_FLAG_CASE );
	sort( $volumes, SORT_NATURAL | SORT_FLAG_CASE );
	sort( $transmissions, SORT_NATURAL | SORT_FLAG_CASE );

	return array(
		'engines'       => $engines,
		'volumes'       => $volumes,
		'transmissions' => $transmissions,
	);
}

/**
 * Фильтр витрины: при параметрах подбора оставляем только подходящие товары.
 *
 * @param WP_Query $query Запрос.
 */
function os_picker_filter_catalog( $query ) {
	if ( is_admin() || ! $query->is_main_query() ) {
		return;
	}

	$vehicle = os_picker_request_vehicle();
	if ( ! $vehicle ) {
		return;
	}

	$is_product_query = $query->is_post_type_archive( 'product' ) || $query->is_tax( get_object_taxonomies( 'product' ) ) || $query->is_search();
	if ( ! $is_product_query && function_exists( 'is_shop' ) ) {
		$is_product_query = is_shop();
	}
	if ( ! $is_product_query ) {
		return;
	}

	$query->set( 'post__in', os_picker_matching_product_ids( $vehicle ) );
}
add_action( 'pre_get_posts', 'os_picker_filter_catalog' );

/**
 * AJAX: каскад марки, модели, поколения, года и параметров применяемости.
 */
function os_ajax_picker_options() {
	check_ajax_referer( 'os_picker', 'nonce' );

	$type       = isset( $_POST['type'] ) ? sanitize_key( wp_unslash( $_POST['type'] ) ) : '';
	$brand      = isset( $_POST['brand'] ) ? sanitize_text_field( wp_unslash( $_POST['brand'] ) ) : '';
	$model      = isset( $_POST['model'] ) ? sanitize_text_field( wp_unslash( $_POST['model'] ) ) : '';
	$generation = isset( $_POST['generation'] ) ? sanitize_text_field( wp_unslash( $_POST['generation'] ) ) : '';
	$vehicle_id = isset( $_POST['vehicle_id'] ) ? absint( wp_unslash( $_POST['vehicle_id'] ) ) : 0;
	$year       = isset( $_POST['year'] ) ? sanitize_text_field( wp_unslash( $_POST['year'] ) ) : '';

	if ( 'models' === $type ) {
		$models = array();
		foreach ( os_picker_models( $brand ) as $model_name ) {
			$models[] = array(
				'name' => $model_name,
				'slug' => sanitize_title( $model_name ),
			);
		}
		wp_send_json_success( $models );
	}

	if ( 'generations' === $type ) {
		wp_send_json_success( os_picker_generations( $brand, $model ) );
	}

	if ( 'years' === $type ) {
		$row = os_picker_vehicle_row(
			array(
				'vehicle_id' => $vehicle_id,
				'make_name'  => $brand,
				'model_name' => $model,
				'generation' => $generation,
			)
		);
		if ( ! $row ) {
			wp_send_json_success( array() );
		}
		wp_send_json_success(
			os_picker_years(
				null === $row['year_start'] ? '' : (string) $row['year_start'],
				null === $row['year_end'] ? '' : (string) $row['year_end']
			)
		);
	}

	if ( 'params' === $type ) {
		$vehicle = os_picker_normalize_vehicle(
			array(
				'make_name'  => $brand,
				'model_name' => $model,
				'generation' => $generation,
				'vehicle_id' => $vehicle_id,
				'year'       => $year,
			)
		);
		wp_send_json_success( $vehicle ? os_picker_fitment_options( $vehicle ) : array(
			'engines'       => array(),
			'volumes'       => array(),
			'transmissions' => array(),
		) );
	}

	wp_send_json_success( array() );
}
add_action( 'wp_ajax_os_picker_options', 'os_ajax_picker_options' );
add_action( 'wp_ajax_nopriv_os_picker_options', 'os_ajax_picker_options' );
