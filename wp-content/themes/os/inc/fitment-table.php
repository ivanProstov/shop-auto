<?php
/**
 * Реляционная применяемость: таблица связей товар-машина.
 *
 * @package Os
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'OS_FITMENT_DB_VERSION', '1' );

/**
 * Имя таблицы применяемости.
 *
 * @return string
 */
function os_fitment_table() {
	global $wpdb;
	return $wpdb->prefix . 'os_product_fitment';
}

/**
 * Создаёт таблицу применяемости и индексы поиска.
 */
function os_fitment_install_table() {
	global $wpdb;

	require_once ABSPATH . 'wp-admin/includes/upgrade.php';

	$table   = os_fitment_table();
	$charset = $wpdb->get_charset_collate();
	$sql     = "CREATE TABLE {$table} (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		product_id bigint(20) unsigned NOT NULL,
		vehicle_id bigint(20) unsigned NOT NULL DEFAULT 0,
		make varchar(191) NOT NULL DEFAULT '',
		model varchar(191) NOT NULL DEFAULT '',
		make_name varchar(191) NOT NULL DEFAULT '',
		model_name varchar(191) NOT NULL DEFAULT '',
		generation varchar(191) NOT NULL DEFAULT '',
		year_start smallint(5) unsigned DEFAULT NULL,
		year_end smallint(5) unsigned DEFAULT NULL,
		engine varchar(64) NOT NULL DEFAULT '',
		volume varchar(32) NOT NULL DEFAULT '',
		transmission varchar(64) NOT NULL DEFAULT '',
		PRIMARY KEY  (id),
		KEY product_id (product_id),
		KEY vehicle_id (vehicle_id),
		KEY make (make),
		KEY model (model),
		KEY make_model (make, model),
		KEY generation (generation),
		KEY year_start (year_start),
		KEY year_end (year_end),
		KEY engine (engine),
		KEY volume (volume),
		KEY transmission (transmission),
		KEY picker (make, model, engine, volume, transmission)
	) {$charset};";

	dbDelta( $sql );
	update_option( 'os_fitment_db_version', OS_FITMENT_DB_VERSION );
}
add_action( 'after_setup_theme', 'os_fitment_maybe_install_table' );

/**
 * Ставит таблицу при первой загрузке темы или смене схемы.
 */
function os_fitment_maybe_install_table() {
	if ( get_option( 'os_fitment_db_version' ) !== OS_FITMENT_DB_VERSION ) {
		os_fitment_install_table();
	}
}

/**
 * Таблица уже заполнена миграцией и её можно читать.
 *
 * @return bool
 */
function os_fitment_table_in_use() {
	return os_fitment_table_ready() && (bool) get_option( 'os_fitment_migrated' );
}

/**
 * Есть ли таблица применяемости.
 *
 * @return bool
 */
function os_fitment_table_ready() {
	global $wpdb;

	static $ready = null;
	if ( null !== $ready ) {
		return $ready;
	}

	$table = os_fitment_table();
	$ready = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ) === $table;

	return $ready;
}

/**
 * Находит или создаёт запись справочника для строки применяемости.
 *
 * @param array<string, mixed> $row Строка применяемости.
 * @return int
 */
function os_fitment_ensure_vehicle( $row ) {
	global $wpdb;

	$vehicle_id = isset( $row['vehicle_id'] ) ? absint( $row['vehicle_id'] ) : 0;
	$table      = os_vehicles_table();
	if ( $vehicle_id ) {
		$exists = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$table} WHERE id = %d", $vehicle_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		if ( $exists ) {
			return $exists;
		}
	}

	$brand      = isset( $row['make_name'] ) ? trim( (string) $row['make_name'] ) : '';
	$model      = isset( $row['model_name'] ) ? trim( (string) $row['model_name'] ) : '';
	$generation = isset( $row['generation'] ) ? trim( (string) $row['generation'] ) : '';
	if ( '' === $brand || '' === $model ) {
		return 0;
	}

	$year_start = isset( $row['year_start'] ) ? os_vehicles_year( $row['year_start'] ) : null;
	$year_end   = isset( $row['year_end'] ) ? os_vehicles_year( $row['year_end'] ) : null;
	$found      = (int) $wpdb->get_var(
		$wpdb->prepare(
			"SELECT id FROM {$table} WHERE brand = %s AND model = %s AND generation = %s LIMIT 1", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$brand,
			$model,
			$generation
		)
	);
	if ( $found ) {
		return $found;
	}

	$wpdb->insert(
		$table,
		array(
			'brand'      => $brand,
			'model'      => $model,
			'generation' => $generation,
			'year_start' => $year_start,
			'year_end'   => $year_end,
		),
		array( '%s', '%s', '%s', '%d', '%d' )
	);

	return (int) $wpdb->insert_id;
}

/**
 * Раскладывает строку применяемости на записи таблицы.
 *
 * @param int                  $product_id ID товара.
 * @param array<string, mixed> $row        Строка применяемости.
 * @return array<int, array<string, mixed>>
 */
function os_fitment_table_rows_from_storage( $product_id, $row ) {
	$engines       = os_fitment_row_engines( $row );
	$transmissions = os_fitment_row_transmissions( $row );
	if ( ! $engines ) {
		$engines = array(
			array(
				'engine' => '',
				'volume' => '',
			),
		);
	}
	if ( ! $transmissions ) {
		$transmissions = array( '' );
	}

	$vehicle_id = os_fitment_ensure_vehicle( $row );
	$make       = isset( $row['make'] ) ? (string) $row['make'] : '';
	$model      = isset( $row['model'] ) ? (string) $row['model'] : '';
	$make_name  = isset( $row['make_name'] ) ? (string) $row['make_name'] : '';
	$model_name = isset( $row['model_name'] ) ? (string) $row['model_name'] : '';
	if ( '' === $make && '' !== $make_name ) {
		$make = sanitize_title( $make_name );
	}
	if ( '' === $model && '' !== $model_name ) {
		$model = sanitize_title( $model_name );
	}

	$base = array(
		'product_id' => (int) $product_id,
		'vehicle_id' => $vehicle_id,
		'make'       => $make,
		'model'      => $model,
		'make_name'  => $make_name,
		'model_name' => $model_name,
		'generation' => isset( $row['generation'] ) ? (string) $row['generation'] : '',
		'year_start' => isset( $row['year_start'] ) ? os_vehicles_year( $row['year_start'] ) : null,
		'year_end'   => isset( $row['year_end'] ) ? os_vehicles_year( $row['year_end'] ) : null,
	);

	$out = array();
	foreach ( $engines as $pair ) {
		foreach ( $transmissions as $gear ) {
			$out[] = array_merge(
				$base,
				array(
					'engine'       => isset( $pair['engine'] ) ? (string) $pair['engine'] : '',
					'volume'       => isset( $pair['volume'] ) ? (string) $pair['volume'] : '',
					'transmission' => (string) $gear,
				)
			);
		}
	}

	return $out;
}

/**
 * Пишет применяемость товара в таблицу и оставляет JSON как резервную копию.
 *
 * @param int                       $product_id ID товара.
 * @param array<int, array<mixed>>  $rows       Строки применяемости.
 * @param array<string, mixed>      $args       write_meta и bump_cache.
 * @return int Сколько записей таблицы записано.
 */
function os_fitment_save_product_rows( $product_id, $rows, $args = array() ) {
	global $wpdb;

	$product_id = (int) $product_id;
	if ( ! $product_id ) {
		return 0;
	}

	$write_meta = ! isset( $args['write_meta'] ) || $args['write_meta'];
	$bump_cache = ! isset( $args['bump_cache'] ) || $args['bump_cache'];

	os_fitment_maybe_install_table();
	$table = os_fitment_table();
	$wpdb->delete( $table, array( 'product_id' => $product_id ), array( '%d' ) );

	$storage = array();
	$written = 0;
	foreach ( (array) $rows as $row ) {
		if ( ! is_array( $row ) ) {
			continue;
		}
		$storage[] = os_fitment_storage_row( $row );
		foreach ( os_fitment_table_rows_from_storage( $product_id, $row ) as $record ) {
			if ( '' === $record['make'] || '' === $record['model'] ) {
				continue;
			}
			$wpdb->insert(
				$table,
				$record,
				array( '%d', '%d', '%s', '%s', '%s', '%s', '%s', '%d', '%d', '%s', '%s', '%s' )
			);
			++$written;
		}
	}

	if ( $write_meta ) {
		update_post_meta( $product_id, '_os_fitment', wp_json_encode( $storage, JSON_UNESCAPED_UNICODE ) );
	}
	if ( $bump_cache && function_exists( 'os_bump_catalog_cache' ) ) {
		os_bump_catalog_cache();
	}

	wp_cache_delete( 'os_fitment_rows_' . $product_id, 'os' );

	return $written;
}

/**
 * Строки применяемости товара из таблицы.
 *
 * @param int $product_id ID товара.
 * @return array<int, array<string, mixed>>|null Null, если таблицы ещё нет.
 */
function os_fitment_table_product_rows( $product_id ) {
	global $wpdb;

	$product_id = (int) $product_id;
	if ( ! $product_id || ! os_fitment_table_ready() ) {
		return null;
	}

	$cached = wp_cache_get( 'os_fitment_rows_' . $product_id, 'os' );
	if ( is_array( $cached ) ) {
		return $cached;
	}

	$table = os_fitment_table();
	$raw   = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT vehicle_id, make, model, make_name, model_name, generation, year_start, year_end, engine, volume, transmission FROM {$table} WHERE product_id = %d ORDER BY id ASC", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$product_id
		),
		ARRAY_A
	);
	if ( ! $raw ) {
		return array();
	}

	$rows = array();
	foreach ( $raw as $item ) {
		$engines = array();
		if ( '' !== (string) $item['engine'] || '' !== (string) $item['volume'] ) {
			$engines[] = array(
				'engine' => (string) $item['engine'],
				'volume' => (string) $item['volume'],
			);
		}
		$rows[] = array(
			'vehicle_id'    => (int) $item['vehicle_id'],
			'make'          => (string) $item['make'],
			'model'         => (string) $item['model'],
			'make_name'     => (string) $item['make_name'],
			'model_name'    => (string) $item['model_name'],
			'generation'    => (string) $item['generation'],
			'year_start'    => null === $item['year_start'] ? '' : (string) $item['year_start'],
			'year_end'      => null === $item['year_end'] ? '' : (string) $item['year_end'],
			'engines'       => $engines,
			'transmissions' => '' !== (string) $item['transmission'] ? array( (string) $item['transmission'] ) : array(),
			'key'           => $item['make'] . ':' . $item['model'],
		);
	}

	$rows = os_fitment_collapse_rows( $rows );
	wp_cache_set( 'os_fitment_rows_' . $product_id, $rows, 'os' );

	return $rows;
}

/**
 * Id опубликованных товаров по выбранной машине.
 *
 * @param array<string, string> $vehicle Автомобиль.
 * @return array<int, int>
 */
function os_fitment_table_product_ids_for_vehicle( $vehicle ) {
	global $wpdb;

	if ( ! is_array( $vehicle ) || ! os_fitment_table_in_use() ) {
		return array();
	}

	$table  = os_fitment_table();
	$where  = array( "p.post_type = 'product'", "p.post_status = 'publish'" );
	$params = array();

	$vehicle_id = isset( $vehicle['vehicle_id'] ) ? absint( $vehicle['vehicle_id'] ) : 0;
	$make       = isset( $vehicle['make'] ) ? (string) $vehicle['make'] : '';
	$model      = isset( $vehicle['model'] ) ? (string) $vehicle['model'] : '';
	if ( $vehicle_id ) {
		$where[]  = 'f.vehicle_id = %d';
		$params[] = $vehicle_id;
	} elseif ( $make && $model ) {
		$where[]  = 'f.make = %s';
		$where[]  = 'f.model = %s';
		$params[] = $make;
		$params[] = $model;
	} elseif ( $make ) {
		$where[]  = 'f.make = %s';
		$params[] = $make;
	} else {
		return array();
	}

	$generation = isset( $vehicle['generation'] ) ? (string) $vehicle['generation'] : '';
	if ( '' !== $generation ) {
		$where[]  = "(f.generation = '' OR f.generation = %s)";
		$params[] = $generation;
	}

	$year = isset( $vehicle['year'] ) ? os_vehicles_year( $vehicle['year'] ) : null;
	if ( $year ) {
		$where[]  = '(f.year_start IS NULL OR f.year_start <= %d)';
		$where[]  = '(f.year_end IS NULL OR f.year_end >= %d)';
		$params[] = $year;
		$params[] = $year;
	}

	$engine = isset( $vehicle['engine'] ) ? (string) $vehicle['engine'] : '';
	if ( '' !== $engine ) {
		$where[]  = "(f.engine = '' OR f.engine = %s)";
		$params[] = $engine;
	}

	$volume = isset( $vehicle['volume'] ) ? (string) $vehicle['volume'] : '';
	if ( '' !== $volume ) {
		$where[]  = "(f.volume = '' OR f.volume = %s)";
		$params[] = $volume;
	}

	$gear = isset( $vehicle['transmission'] ) ? (string) $vehicle['transmission'] : '';
	if ( '' !== $gear ) {
		$where[]  = "(f.transmission = '' OR f.transmission = %s)";
		$params[] = $gear;
	}

	$sql = "SELECT DISTINCT f.product_id FROM {$table} f INNER JOIN {$wpdb->posts} p ON p.ID = f.product_id WHERE " . implode( ' AND ', $where );
	if ( $params ) {
		$sql = $wpdb->prepare( $sql, $params ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
	}

	return array_map( 'intval', (array) $wpdb->get_col( $sql ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
}

/**
 * Id товаров с той же применяемостью, что у текущего товара.
 *
 * @param WC_Product $product Товар.
 * @return array<int, int>
 */
function os_fitment_table_related_product_ids( $product ) {
	global $wpdb;

	if ( ! $product instanceof WC_Product || ! os_fitment_table_in_use() ) {
		return array();
	}

	$table      = os_fitment_table();
	$product_id = $product->get_id();

	$sql = $wpdb->prepare(
		"SELECT DISTINCT f2.product_id
		FROM {$table} f1
		INNER JOIN {$table} f2 ON (
			(f1.vehicle_id > 0 AND f1.vehicle_id = f2.vehicle_id)
			OR (f1.make = f2.make AND f1.model = f2.model)
		)
		INNER JOIN {$wpdb->posts} p ON p.ID = f2.product_id
		WHERE f1.product_id = %d
			AND f2.product_id <> %d
			AND p.post_type = 'product'
			AND p.post_status = 'publish'", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$product_id,
		$product_id
	);

	$ids = array_map( 'intval', (array) $wpdb->get_col( $sql ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared

	$empty_sql = "SELECT p.ID
		FROM {$wpdb->posts} p
		LEFT JOIN {$table} f ON f.product_id = p.ID
		WHERE p.post_type = 'product'
			AND p.post_status = 'publish'
			AND p.ID <> " . (int) $product_id . '
			AND f.id IS NULL';
	$empty_ids = array_map( 'intval', (array) $wpdb->get_col( $empty_sql ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared

	return array_values( array_unique( array_merge( $ids, $empty_ids ) ) );
}

/**
 * Переносит JSON применяемости всех товаров в таблицу.
 *
 * @return array{products:int,rows:int,vehicles_created:int}
 */
function os_fitment_migrate_from_meta() {
	global $wpdb;

	os_fitment_install_table();
	os_vehicles_maybe_install_table();

	$before_vehicles = (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . os_vehicles_table() ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
	$product_ids     = $wpdb->get_col( "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_os_fitment' AND meta_value <> ''" );
	$products        = 0;
	$rows            = 0;

	foreach ( (array) $product_ids as $product_id ) {
		$product = wc_get_product( (int) $product_id );
		if ( ! $product instanceof WC_Product ) {
			continue;
		}
		$fitment = os_product_fitment_from_meta( $product );
		if ( ! $fitment ) {
			continue;
		}
		$rows += os_fitment_save_product_rows(
			(int) $product_id,
			$fitment,
			array(
				'write_meta' => false,
				'bump_cache' => false,
			)
		);
		++$products;
	}

	$after_vehicles = (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . os_vehicles_table() ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
	update_option( 'os_fitment_migrated', '1', false );
	if ( function_exists( 'os_bump_catalog_cache' ) ) {
		os_bump_catalog_cache();
	}

	return array(
		'products'         => $products,
		'rows'             => $rows,
		'vehicles_created' => max( 0, $after_vehicles - $before_vehicles ),
	);
}
