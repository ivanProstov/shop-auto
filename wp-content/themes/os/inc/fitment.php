<?php
/**
 * Хелперы применяемости: чтение и нормализация _os_fitment, витрина и подбор по машине.
 *
 * @package Os
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Допустимые типы двигателя в применяемости.
 *
 * @return array<int, string>
 */
function os_fitment_engine_types() {
	return array( 'бензин', 'дизель', 'электро', 'гибрид' );
}

/**
 * Нормализует тип двигателя.
 *
 * @param string $value Сырое значение.
 * @return string
 */
function os_fitment_normalize_engine_type( $value ) {
	$value = function_exists( 'mb_strtolower' ) ? mb_strtolower( trim( (string) $value ) ) : strtolower( trim( (string) $value ) );
	$map   = array(
		'бензин'  => 'бензин',
		'petrol'  => 'бензин',
		'gasoline'=> 'бензин',
		'дизель'  => 'дизель',
		'diesel'  => 'дизель',
		'электро' => 'электро',
		'electric'=> 'электро',
		'гибрид'  => 'гибрид',
		'hybrid'  => 'гибрид',
	);

	return isset( $map[ $value ] ) ? $map[ $value ] : '';
}

/**
 * Нормализует объём двигателя.
 *
 * @param string $value Сырое значение.
 * @return string
 */
function os_fitment_normalize_engine_volume( $value ) {
	$value = str_replace( ',', '.', trim( (string) $value ) );
	if ( '' === $value ) {
		return '';
	}
	if ( ! preg_match( '/^\d+(\.\d+)?$/', $value ) ) {
		return '';
	}

	return $value;
}

/**
 * Разумные тип и объём двигателя для строки справочника.
 *
 * @param string $make_name  Марка.
 * @param string $model_name Модель.
 * @param string $generation Поколение.
 * @param int    $vehicle_id ID записи справочника.
 * @return array{engine_type: string, engine_volume: string}
 */
function os_fitment_default_engine( $make_name, $model_name, $generation = '', $vehicle_id = 0 ) {
	$haystack = function_exists( 'mb_strtolower' )
		? mb_strtolower( $make_name . ' ' . $model_name . ' ' . $generation )
		: strtolower( $make_name . ' ' . $model_name . ' ' . $generation );

	if ( preg_match( '/электро|electric|tesla|leaf|id\.|e-tron|ioniq 5|ioniq 6|ev6/u', $haystack ) ) {
		return array(
			'engine_type'   => 'электро',
			'engine_volume' => '',
		);
	}

	$volumes = array(
		'camry'    => '2.5',
		'corolla'  => '1.6',
		'rav4'     => '2.0',
		'3 серия'  => '2.0',
		'5 серия'  => '2.0',
		'rio'      => '1.6',
		'sportage' => '2.0',
		'vesta'    => '1.6',
		'tucson'   => '2.0',
		'solaris'  => '1.6',
		'tiguan'   => '2.0',
		'polo'     => '1.6',
	);

	$model_key = function_exists( 'mb_strtolower' ) ? mb_strtolower( $model_name ) : strtolower( $model_name );
	$volume    = isset( $volumes[ $model_key ] ) ? $volumes[ $model_key ] : '2.0';

	if ( preg_match( '/гибрид|hybrid/u', $haystack ) ) {
		return array(
			'engine_type'   => 'гибрид',
			'engine_volume' => $volume,
		);
	}

	$diesel_models = array( '3 серия', '5 серия', 'tiguan', 'tucson' );
	if ( in_array( $model_key, $diesel_models, true ) && $vehicle_id && 0 === ( (int) $vehicle_id % 3 ) ) {
		return array(
			'engine_type'   => 'дизель',
			'engine_volume' => $volume,
		);
	}

	return array(
		'engine_type'   => 'бензин',
		'engine_volume' => $volume,
	);
}

/**
 * Допустимые типы коробки передач в применяемости.
 *
 * @return array<int, string>
 */
function os_fitment_transmission_types() {
	return array( 'автомат', 'механика', 'робот', 'вариатор' );
}

/**
 * Нормализует тип коробки передач. Пустое значение допустимо.
 *
 * @param string $value Сырое значение.
 * @return string
 */
function os_fitment_normalize_transmission( $value ) {
	$value = function_exists( 'mb_strtolower' ) ? mb_strtolower( trim( (string) $value ) ) : strtolower( trim( (string) $value ) );
	$map   = array(
		'автомат'    => 'автомат',
		'акпп'       => 'автомат',
		'automatic'  => 'автомат',
		'auto'       => 'автомат',
		'механика'   => 'механика',
		'мкпп'       => 'механика',
		'manual'     => 'механика',
		'робот'      => 'робот',
		'amt'        => 'робот',
		'dsg'        => 'робот',
		'вариатор'   => 'вариатор',
		'cvt'        => 'вариатор',
	);

	return isset( $map[ $value ] ) ? $map[ $value ] : '';
}

/**
 * Список нормализованных значений применяемости.
 *
 * @param mixed    $value      Строка, список или пустое значение.
 * @param callable $normalizer Нормализатор одного значения.
 * @return array<int, string>
 */
function os_fitment_normalize_list( $value, $normalizer ) {
	if ( is_string( $value ) ) {
		$value = trim( $value );
		if ( '' === $value ) {
			$value = array();
		} elseif ( preg_match( '/^\d+,\d+$/', $value ) ) {
			$value = array( $value );
		} else {
			$value = preg_split( '/\s*[;,]\s*/', $value );
		}
	}
	if ( ! is_array( $value ) ) {
		$value = ( '' === trim( (string) $value ) ) ? array() : array( $value );
	}

	$list = array();
	foreach ( $value as $item ) {
		$normalized = call_user_func( $normalizer, $item );
		if ( '' !== $normalized && ! in_array( $normalized, $list, true ) ) {
			$list[] = $normalized;
		}
	}

	return $list;
}

/**
 * Подпись списка применяемости. Пустой список значит «все».
 *
 * @param array<int, string> $values Значения.
 * @return string
 */
function os_fitment_list_label( $values ) {
	$values = is_array( $values ) ? array_values( array_filter( array_map( 'strval', $values ) ) ) : array();
	return $values ? implode( ', ', $values ) : __( 'все', 'os' );
}

/**
 * Ключ одной машины в применяемости.
 *
 * @param array<string, mixed> $row Строка применяемости.
 * @return string
 */
function os_fitment_vehicle_group_key( $row ) {
	$vehicle_id = isset( $row['vehicle_id'] ) ? absint( $row['vehicle_id'] ) : 0;
	if ( $vehicle_id ) {
		return 'id:' . $vehicle_id;
	}

	return implode(
		'|',
		array(
			isset( $row['make'] ) ? (string) $row['make'] : '',
			isset( $row['model'] ) ? (string) $row['model'] : '',
			isset( $row['generation'] ) ? (string) $row['generation'] : '',
			isset( $row['year_start'] ) ? (string) $row['year_start'] : '',
			isset( $row['year_end'] ) ? (string) $row['year_end'] : '',
		)
	);
}

/**
 * Нормализует одну пару «тип двигателя + объём».
 *
 * @param mixed $pair Пара или пустое значение.
 * @return array{engine: string, volume: string}|null
 */
function os_fitment_normalize_engine_pair( $pair ) {
	if ( ! is_array( $pair ) ) {
		return null;
	}

	$engine_raw = '';
	if ( isset( $pair['engine'] ) ) {
		$engine_raw = $pair['engine'];
	} elseif ( isset( $pair['type'] ) ) {
		$engine_raw = $pair['type'];
	} elseif ( isset( $pair['engine_type'] ) ) {
		$engine_raw = $pair['engine_type'];
	}
	$engine = os_fitment_normalize_engine_type( $engine_raw );
	$volume = isset( $pair['volume'] ) ? os_fitment_normalize_engine_volume( $pair['volume'] ) : ( isset( $pair['engine_volume'] ) ? os_fitment_normalize_engine_volume( $pair['engine_volume'] ) : '' );
	if ( 'электро' === $engine ) {
		$volume = '';
	}
	if ( '' === $engine && '' === $volume ) {
		return null;
	}

	return array(
		'engine' => $engine,
		'volume' => $volume,
	);
}

/**
 * Ключ пары двигателя для уникальности.
 *
 * @param array{engine?: string, type?: string, volume?: string} $pair Пара.
 * @return string
 */
function os_fitment_engine_pair_key( $pair ) {
	$engine = isset( $pair['engine'] ) ? (string) $pair['engine'] : ( isset( $pair['type'] ) ? (string) $pair['type'] : '' );
	return $engine . '|' . ( isset( $pair['volume'] ) ? (string) $pair['volume'] : '' );
}

/**
 * Уникальные пары двигателя.
 *
 * @param array<int, mixed> $pairs Сырые пары.
 * @return array<int, array{engine: string, volume: string}>
 */
function os_fitment_unique_engine_pairs( $pairs ) {
	$unique = array();
	foreach ( (array) $pairs as $pair ) {
		$normalized = os_fitment_normalize_engine_pair( $pair );
		if ( ! $normalized ) {
			continue;
		}
		$unique[ os_fitment_engine_pair_key( $normalized ) ] = $normalized;
	}

	return array_values( $unique );
}

/**
 * Пары двигателя строки: новый список или старые поля.
 *
 * Пустой список значит «все двигатели».
 *
 * @param array<string, mixed> $row Строка.
 * @return array<int, array{engine: string, volume: string}>
 */
function os_fitment_row_engines( $row ) {
	if ( isset( $row['engines'] ) ) {
		return os_fitment_unique_engine_pairs( $row['engines'] );
	}

	$types   = array();
	$volumes = array();
	if ( isset( $row['engine_types'] ) ) {
		$types = os_fitment_normalize_list( $row['engine_types'], 'os_fitment_normalize_engine_type' );
	} elseif ( isset( $row['engine_type'] ) ) {
		$types = os_fitment_normalize_list( $row['engine_type'], 'os_fitment_normalize_engine_type' );
	}
	if ( isset( $row['volumes'] ) ) {
		$volumes = os_fitment_normalize_list( $row['volumes'], 'os_fitment_normalize_engine_volume' );
	} elseif ( isset( $row['engine_volume'] ) ) {
		$volumes = os_fitment_normalize_list( $row['engine_volume'], 'os_fitment_normalize_engine_volume' );
	}

	$pairs = array();
	if ( $types && $volumes ) {
		if ( 1 === count( $types ) ) {
			foreach ( $volumes as $volume ) {
				$pairs[] = array(
					'engine' => $types[0],
					'volume' => $volume,
				);
			}
		} elseif ( 1 === count( $volumes ) ) {
			foreach ( $types as $type ) {
				$pairs[] = array(
					'engine' => $type,
					'volume' => $volumes[0],
				);
			}
		} else {
			foreach ( $types as $type ) {
				foreach ( $volumes as $volume ) {
					$pairs[] = array(
						'engine' => $type,
						'volume' => $volume,
					);
				}
			}
		}
	} elseif ( $types ) {
		foreach ( $types as $type ) {
			$pairs[] = array(
				'engine' => $type,
				'volume' => '',
			);
		}
	} elseif ( $volumes ) {
		foreach ( $volumes as $volume ) {
			$pairs[] = array(
				'engine' => '',
				'volume' => $volume,
			);
		}
	}

	return os_fitment_unique_engine_pairs( $pairs );
}

/**
 * Подпись пар двигателя. Пустой список значит «все».
 *
 * @param array<int, array{engine: string, volume: string}> $pairs Пары.
 * @return string
 */
function os_fitment_engines_label( $pairs ) {
	$pairs = os_fitment_unique_engine_pairs( $pairs );
	if ( ! $pairs ) {
		return __( 'все', 'os' );
	}

	$labels = array();
	foreach ( $pairs as $pair ) {
		$labels[] = trim( $pair['engine'] . ' ' . $pair['volume'] );
	}

	return implode( ', ', $labels );
}

/**
 * Схлопывает строки одной машины и собирает пары двигателя.
 *
 * @param array<int, mixed> $rows Сырые или нормализованные строки.
 * @return array<int, array<string, mixed>>
 */
function os_fitment_collapse_rows( $rows ) {
	$grouped = array();
	foreach ( $rows as $row ) {
		if ( ! is_array( $row ) ) {
			continue;
		}
		$key           = os_fitment_vehicle_group_key( $row );
		$engines       = os_fitment_row_engines( $row );
		$transmissions = os_fitment_row_transmissions( $row );
		if ( ! isset( $grouped[ $key ] ) ) {
			$grouped[ $key ]                  = $row;
			$grouped[ $key ]['engines']       = $engines;
			$grouped[ $key ]['transmissions'] = $transmissions;
			$grouped[ $key ]['_engines_all']  = ! $engines;
			$grouped[ $key ]['_gears_all']    = ! $transmissions;
			continue;
		}
		if ( ! $engines ) {
			$grouped[ $key ]['_engines_all'] = true;
		}
		if ( ! $transmissions ) {
			$grouped[ $key ]['_gears_all'] = true;
		}
		$grouped[ $key ]['engines']       = os_fitment_unique_engine_pairs( array_merge( $grouped[ $key ]['engines'], $engines ) );
		$grouped[ $key ]['transmissions'] = array_values( array_unique( array_merge( $grouped[ $key ]['transmissions'], $transmissions ) ) );
	}

	foreach ( $grouped as $key => $row ) {
		if ( ! empty( $row['_engines_all'] ) ) {
			$grouped[ $key ]['engines'] = array();
		}
		if ( ! empty( $row['_gears_all'] ) ) {
			$grouped[ $key ]['transmissions'] = array();
		}
		unset( $grouped[ $key ]['_engines_all'], $grouped[ $key ]['_gears_all'] );
		$engines = $grouped[ $key ]['engines'];
		$types   = array();
		$volumes = array();
		foreach ( $engines as $pair ) {
			if ( '' !== $pair['engine'] && ! in_array( $pair['engine'], $types, true ) ) {
				$types[] = $pair['engine'];
			}
			if ( '' !== $pair['volume'] && ! in_array( $pair['volume'], $volumes, true ) ) {
				$volumes[] = $pair['volume'];
			}
		}
		$grouped[ $key ]['engine_types']  = $types;
		$grouped[ $key ]['volumes']       = $volumes;
		$grouped[ $key ]['engine_type']   = os_fitment_engines_label( $engines );
		$grouped[ $key ]['engine_volume'] = $volumes ? implode( ', ', $volumes ) : '';
		$grouped[ $key ]['transmission']  = $grouped[ $key ]['transmissions'] ? implode( ', ', $grouped[ $key ]['transmissions'] ) : '';
	}

	return array_values( $grouped );
}

/**
 * Строка применяемости для записи в мета.
 *
 * @param array<string, mixed> $row Нормализованная строка.
 * @return array<string, mixed>
 */
function os_fitment_storage_row( $row ) {
	return array(
		'vehicle_id'    => isset( $row['vehicle_id'] ) ? absint( $row['vehicle_id'] ) : 0,
		'make'          => isset( $row['make'] ) ? (string) $row['make'] : '',
		'model'         => isset( $row['model'] ) ? (string) $row['model'] : '',
		'make_name'     => isset( $row['make_name'] ) ? (string) $row['make_name'] : '',
		'model_name'    => isset( $row['model_name'] ) ? (string) $row['model_name'] : '',
		'generation'    => isset( $row['generation'] ) ? (string) $row['generation'] : '',
		'year_start'    => isset( $row['year_start'] ) ? $row['year_start'] : '',
		'year_end'      => isset( $row['year_end'] ) ? $row['year_end'] : '',
		'engines'       => os_fitment_row_engines( $row ),
		'transmissions' => os_fitment_row_transmissions( $row ),
	);
}

/**
 * Типы двигателя строки, собранные из пар.
 *
 * @param array<string, mixed> $row Строка.
 * @return array<int, string>
 */
function os_fitment_row_engine_types( $row ) {
	$types = array();
	foreach ( os_fitment_row_engines( $row ) as $pair ) {
		if ( '' !== $pair['engine'] && ! in_array( $pair['engine'], $types, true ) ) {
			$types[] = $pair['engine'];
		}
	}

	return $types;
}

/**
 * Объёмы строки, собранные из пар.
 *
 * @param array<string, mixed> $row Строка.
 * @return array<int, string>
 */
function os_fitment_row_volumes( $row ) {
	$volumes = array();
	foreach ( os_fitment_row_engines( $row ) as $pair ) {
		if ( '' !== $pair['volume'] && ! in_array( $pair['volume'], $volumes, true ) ) {
			$volumes[] = $pair['volume'];
		}
	}

	return $volumes;
}

/**
 * Коробки строки: новый массив или старое одиночное поле.
 *
 * @param array<string, mixed> $row Строка.
 * @return array<int, string>
 */
function os_fitment_row_transmissions( $row ) {
	if ( isset( $row['transmissions'] ) ) {
		return os_fitment_normalize_list( $row['transmissions'], 'os_fitment_normalize_transmission' );
	}
	return os_fitment_normalize_list( isset( $row['transmission'] ) ? $row['transmission'] : '', 'os_fitment_normalize_transmission' );
}

/**
 * Разумный тип коробки для строки справочника.
 *
 * @param string $make_name  Марка.
 * @param string $model_name Модель.
 * @param string $generation Поколение.
 * @param int    $vehicle_id ID записи справочника.
 * @param int    $year_start Год начала поколения.
 * @return string
 */
function os_fitment_default_transmission( $make_name, $model_name, $generation = '', $vehicle_id = 0, $year_start = 0 ) {
	$model_key = function_exists( 'mb_strtolower' ) ? mb_strtolower( (string) $model_name ) : strtolower( (string) $model_name );
	$year      = absint( $year_start );
	$id        = absint( $vehicle_id );

	if ( in_array( $model_key, array( 'corolla', 'rav4' ), true ) && $year >= 2013 ) {
		return 'вариатор';
	}
	if ( 'tiguan' === $model_key ) {
		return 'робот';
	}
	if ( 'polo' === $model_key && $year >= 2010 && $id && 0 === ( $id % 2 ) ) {
		return 'робот';
	}
	if ( 'vesta' === $model_key && $year >= 2015 && $id && 0 === ( $id % 4 ) ) {
		return 'робот';
	}

	$manual_models = array( 'rio', 'solaris', 'polo', 'vesta', 'corolla' );
	if ( in_array( $model_key, $manual_models, true ) && ( ! $year || $year < 2018 ) && $id && 1 === ( $id % 2 ) ) {
		return 'механика';
	}
	if ( in_array( $model_key, array( '3 серия', '5 серия' ), true ) && $year && $year < 2005 && $id && 0 === ( $id % 3 ) ) {
		return 'механика';
	}

	unset( $make_name, $generation );

	return 'автомат';
}

/**
 * Применяемость товара: список марка/модель.
 *
 * @param WC_Product $product Товар.
 * @return array<int, array{make: string, model: string, make_name: string, model_name: string, key: string}>
 */
function os_product_fitment( $product ) {
	if ( ! $product instanceof WC_Product ) {
		return array();
	}

	if ( function_exists( 'os_fitment_table_product_rows' ) ) {
		$table_rows = os_fitment_table_product_rows( $product->get_id() );
		if ( is_array( $table_rows ) && $table_rows ) {
			return $table_rows;
		}
		if ( is_array( $table_rows ) && function_exists( 'os_fitment_table_in_use' ) && os_fitment_table_in_use() ) {
			return array();
		}
	}

	return os_product_fitment_from_meta( $product );
}

/**
 * Применяемость товара из резервного JSON `_os_fitment`.
 *
 * @param WC_Product $product Товар.
 * @return array<int, array<string, mixed>>
 */
function os_product_fitment_from_meta( $product ) {
	if ( ! $product instanceof WC_Product ) {
		return array();
	}

	$raw = $product->get_meta( '_os_fitment' );
	if ( is_string( $raw ) && '' !== $raw ) {
		$decoded = json_decode( $raw, true );
		$raw     = is_array( $decoded ) ? $decoded : array();
	}
	if ( ! is_array( $raw ) ) {
		return array();
	}

	$tree = os_mock_vehicle_tree();
	$rows = array();
	foreach ( $raw as $item ) {
		$make       = '';
		$model      = '';
		$make_name  = '';
		$model_name = '';
		$generation = '';
		$year_start = '';
		$year_end   = '';
		$vehicle_id = 0;
		$engines       = array();
		$transmissions = array();
		if ( is_string( $item ) && false !== strpos( $item, ':' ) ) {
			list( $make, $model ) = array_pad( explode( ':', $item, 2 ), 2, '' );
		} elseif ( is_array( $item ) ) {
			$make       = isset( $item['make'] ) ? (string) $item['make'] : ( isset( $item['brand'] ) ? (string) $item['brand'] : '' );
			$model      = isset( $item['model'] ) ? (string) $item['model'] : '';
			$make_name  = isset( $item['make_name'] ) ? (string) $item['make_name'] : ( isset( $item['brand'] ) ? (string) $item['brand'] : '' );
			$model_name = isset( $item['model_name'] ) ? (string) $item['model_name'] : '';
			$generation = isset( $item['generation'] ) ? (string) $item['generation'] : '';
			$year_start = isset( $item['year_start'] ) ? (string) $item['year_start'] : '';
			$year_end   = isset( $item['year_end'] ) ? (string) $item['year_end'] : '';
			$vehicle_id = isset( $item['vehicle_id'] ) ? absint( $item['vehicle_id'] ) : 0;
			$engines       = os_fitment_row_engines( $item );
			$transmissions = os_fitment_row_transmissions( $item );
		}
		$make_slug  = sanitize_title( $make );
		$model_slug = sanitize_title( $model );
		if ( ! $make_slug || ! $model_slug ) {
			continue;
		}
		if ( '' === $make_name ) {
			$make_name = isset( $tree[ $make_slug ]['name'] ) ? $tree[ $make_slug ]['name'] : $make;
		}
		if ( '' === $model_name ) {
			$model_name = isset( $tree[ $make_slug ]['models'][ $model_slug ]['name'] ) ? $tree[ $make_slug ]['models'][ $model_slug ]['name'] : $model;
		}
		$rows[] = array(
			'make'          => $make_slug,
			'model'         => $model_slug,
			'make_name'     => $make_name,
			'model_name'    => $model_name,
			'generation'    => $generation,
			'year_start'    => $year_start,
			'year_end'      => $year_end,
			'vehicle_id'    => $vehicle_id,
			'engines'       => $engines,
			'transmissions' => $transmissions,
			'key'           => $make_slug . ':' . $model_slug,
		);
	}

	return os_fitment_collapse_rows( $rows );
}

/**
 * Ключи применяемости вида make:model.
 *
 * @param WC_Product $product Товар.
 * @return array<int, string>
 */
function os_product_fitment_keys( $product ) {
	return array_values(
		array_unique(
			array_map(
				static function ( $row ) {
					return $row['key'];
				},
				os_product_fitment( $product )
			)
		)
	);
}

/**
 * Сколько строк применяемости показывать на карточке сразу.
 *
 * @return int
 */
function os_fitment_preview_limit() {
	return 8;
}

/**
 * Потолок одной AJAX-порции применяемости.
 *
 * @return int
 */
function os_fitment_ajax_limit() {
	return 50;
}

/**
 * Подпись годов применяемости.
 *
 * @param array<string, mixed> $row Строка применяемости.
 * @return string
 */
function os_fitment_years_label( $row ) {
	$year_start = isset( $row['year_start'] ) ? (string) $row['year_start'] : '';
	$year_end   = isset( $row['year_end'] ) ? (string) $row['year_end'] : '';
	if ( $year_start && $year_end ) {
		return $year_start . '–' . $year_end;
	}
	if ( $year_start ) {
		return $year_start . '–';
	}
	if ( $year_end ) {
		return '–' . $year_end;
	}

	return '';
}

/**
 * Параметры каталога из строки применяемости.
 *
 * Марка и модель обязательны. Двигатель, объём и коробка попадают в URL
 * только когда в строке указано одно значение.
 *
 * @param array<string, mixed> $row Строка применяемости.
 * @return array<string, string>
 */
function os_fitment_row_shop_args( $row ) {
	$args = array(
		'fit'   => '1',
		'make'  => isset( $row['make'] ) ? (string) $row['make'] : '',
		'model' => isset( $row['model'] ) ? (string) $row['model'] : '',
	);

	$engines = os_fitment_row_engines( $row );
	$types   = os_fitment_row_engine_types( $row );
	$volumes = os_fitment_row_volumes( $row );
	$gears   = os_fitment_row_transmissions( $row );

	if ( 1 === count( $engines ) ) {
		if ( '' !== $engines[0]['engine'] ) {
			$args['engine'] = $engines[0]['engine'];
		}
		if ( '' !== $engines[0]['volume'] ) {
			$args['volume'] = $engines[0]['volume'];
		}
	} else {
		if ( 1 === count( $types ) ) {
			$args['engine'] = $types[0];
		}
		if ( 1 === count( $volumes ) ) {
			$args['volume'] = $volumes[0];
		}
	}

	if ( 1 === count( $gears ) ) {
		$args['transmission'] = $gears[0];
	}

	return $args;
}

/**
 * HTML одной строки таблицы применяемости.
 *
 * @param array<string, mixed> $row      Строка применяемости.
 * @param string               $shop_url URL магазина.
 * @return string
 */
function os_fitment_row_html( $row, $shop_url ) {
	ob_start();
	?>
	<tr>
		<td><?php echo esc_html( isset( $row['make_name'] ) ? (string) $row['make_name'] : '' ); ?></td>
		<td><?php echo esc_html( isset( $row['model_name'] ) ? (string) $row['model_name'] : '' ); ?></td>
		<td><?php echo esc_html( isset( $row['generation'] ) ? (string) $row['generation'] : '' ); ?></td>
		<td><?php echo esc_html( os_fitment_years_label( $row ) ); ?></td>
		<td><?php echo esc_html( os_fitment_engines_label( os_fitment_row_engines( $row ) ) ); ?></td>
		<td><?php echo esc_html( os_fitment_row_engines( $row ) ? os_fitment_list_label( os_fitment_row_volumes( $row ) ) : __( 'все', 'os' ) ); ?></td>
		<td><?php echo esc_html( os_fitment_list_label( os_fitment_row_transmissions( $row ) ) ); ?></td>
		<td>
			<a class="text-link" href="<?php echo esc_url( add_query_arg( os_fitment_row_shop_args( $row ), $shop_url ) ); ?>">
				<?php esc_html_e( 'Подобрать к этой машине', 'os' ); ?>
			</a>
		</td>
	</tr>
	<?php
	return (string) ob_get_clean();
}

/**
 * Марки и модели применяемости товара для фильтра.
 *
 * @param WC_Product $product Товар.
 * @return array{makes: array<string, string>, models: array<string, array<string, string>>}
 */
function os_product_fitment_facets( $product ) {
	$makes  = array();
	$models = array();
	foreach ( os_product_fitment( $product ) as $row ) {
		$makes[ $row['make'] ] = $row['make_name'];
		if ( ! isset( $models[ $row['make'] ] ) ) {
			$models[ $row['make'] ] = array();
		}
		$models[ $row['make'] ][ $row['model'] ] = $row['model_name'];
	}
	asort( $makes, SORT_NATURAL | SORT_FLAG_CASE );
	foreach ( $models as $make => $make_models ) {
		asort( $make_models, SORT_NATURAL | SORT_FLAG_CASE );
		$models[ $make ] = $make_models;
	}

	return array(
		'makes'  => $makes,
		'models' => $models,
	);
}

/**
 * Порция применяемости с фильтром по марке и модели.
 *
 * @param WC_Product $product Товар.
 * @param int        $offset  Смещение.
 * @param int        $limit   Сколько строк вернуть.
 * @param string     $make    Slug марки.
 * @param string     $model   Slug модели.
 * @return array{rows: array<int, array<string, mixed>>, total: int, offset: int, limit: int}
 */
function os_product_fitment_slice( $product, $offset, $limit, $make = '', $model = '' ) {
	$make   = sanitize_title( (string) $make );
	$model  = sanitize_title( (string) $model );
	$offset = max( 0, (int) $offset );
	$limit  = max( 1, min( os_fitment_ajax_limit(), (int) $limit ) );
	$rows   = array();

	foreach ( os_product_fitment( $product ) as $row ) {
		if ( $make && $row['make'] !== $make ) {
			continue;
		}
		if ( $model && $row['model'] !== $model ) {
			continue;
		}
		$rows[] = $row;
	}

	return array(
		'rows'   => array_slice( $rows, $offset, $limit ),
		'total'  => count( $rows ),
		'offset' => $offset,
		'limit'  => $limit,
	);
}


/**
 * Текущий автомобиль из cookie витрины.
 *
 * @return array{make: string, model: string, year: string, engine: string}|null
 */
function os_current_vehicle() {
	if ( function_exists( 'os_fitment_enabled' ) && ! os_fitment_enabled() ) {
		return null;
	}

	if ( empty( $_COOKIE['os_vehicle'] ) ) {
		return null;
	}

	$raw  = wp_unslash( $_COOKIE['os_vehicle'] );
	$data = json_decode( $raw, true );
	if ( ! is_array( $data ) ) {
		$data = json_decode( rawurldecode( $raw ), true );
	}
	if ( ! is_array( $data ) ) {
		return null;
	}

	if ( function_exists( 'os_picker_normalize_vehicle' ) ) {
		return os_picker_normalize_vehicle( $data );
	}

	$make  = isset( $data['make'] ) ? sanitize_title( (string) $data['make'] ) : '';
	$model = isset( $data['model'] ) ? sanitize_title( (string) $data['model'] ) : '';
	if ( ! $make ) {
		return null;
	}

	return array(
		'make'   => $make,
		'model'  => $model,
		'year'   => isset( $data['year'] ) ? sanitize_text_field( (string) $data['year'] ) : '',
		'engine' => isset( $data['engine'] ) ? sanitize_text_field( (string) $data['engine'] ) : '',
	);
}

/**
 * Подпись выбранного автомобиля.
 *
 * @param array<string, string>|null $vehicle Автомобиль.
 * @return string
 */
function os_vehicle_label( $vehicle ) {
	if ( ! is_array( $vehicle ) || empty( $vehicle['make'] ) ) {
		return __( 'Автомобиль не выбран', 'os' );
	}

	$tree  = os_mock_vehicle_tree();
	$make  = ! empty( $vehicle['make_name'] ) ? $vehicle['make_name'] : ( isset( $tree[ $vehicle['make'] ]['name'] ) ? $tree[ $vehicle['make'] ]['name'] : $vehicle['make'] );
	$model = '';
	if ( ! empty( $vehicle['model'] ) || ! empty( $vehicle['model_name'] ) ) {
		$model = ! empty( $vehicle['model_name'] ) ? $vehicle['model_name'] : ( isset( $tree[ $vehicle['make'] ]['models'][ $vehicle['model'] ]['name'] ) ? $tree[ $vehicle['make'] ]['models'][ $vehicle['model'] ]['name'] : $vehicle['model'] );
	}
	$label = trim( $make . ' ' . $model );
	if ( ! empty( $vehicle['generation'] ) ) {
		$label .= ' ' . $vehicle['generation'];
	}
	if ( ! empty( $vehicle['year'] ) ) {
		$label .= ', ' . $vehicle['year'];
	}
	$engine_bits = array();
	if ( ! empty( $vehicle['engine'] ) ) {
		$engine_bits[] = $vehicle['engine'];
	}
	if ( ! empty( $vehicle['volume'] ) ) {
		$engine_bits[] = $vehicle['volume'];
	}
	if ( $engine_bits ) {
		$label .= ' · ' . implode( ' ', $engine_bits );
	}
	if ( ! empty( $vehicle['transmission'] ) ) {
		$label .= ' · ' . $vehicle['transmission'];
	}

	return $label;
}

/**
 * Подходит ли товар к выбранной машине.
 *
 * @param WC_Product                      $product Товар.
 * @param array<string, string>|null      $vehicle Автомобиль.
 * @return bool
 */
function os_product_fits_vehicle( $product, $vehicle ) {
	if ( ! is_array( $vehicle ) || empty( $vehicle['make'] ) ) {
		return true;
	}

	if ( function_exists( 'os_product_fits_picker_vehicle' ) ) {
		return os_product_fits_picker_vehicle( $product, $vehicle );
	}

	if ( empty( $vehicle['model'] ) ) {
		foreach ( os_product_fitment_keys( $product ) as $key ) {
			if ( 0 === strpos( (string) $key, $vehicle['make'] . ':' ) ) {
				return true;
			}
		}
		return false;
	}

	return in_array( $vehicle['make'] . ':' . $vehicle['model'], os_product_fitment_keys( $product ), true );
}

/**
 * Состояние блока проверки применяемости.
 *
 * @param WC_Product $product Товар.
 * @return array{class: string, title: string, text: string, action: string}
 */
function os_product_fit_state( $product ) {
	$vehicle = os_current_vehicle();
	$picker  = os_page_url( 'podbor-po-avto' );

	if ( ! $vehicle ) {
		return array(
			'class'  => 'sku-fit',
			'title'  => __( 'Автомобиль не выбран', 'os' ),
			'status' => '',
			'text'   => __( 'Выберите машину, чтобы сразу увидеть, встанет ли деталь.', 'os' ),
			'action' => __( 'Выбрать авто', 'os' ),
			'url'    => $picker,
		);
	}

	$fits = os_product_fits_vehicle( $product, $vehicle );
	return array(
		'class'  => $fits ? 'sku-fit is-ok' : 'sku-fit is-miss',
		'title'  => os_vehicle_label( $vehicle ),
		'status' => $fits ? __( 'Подходит', 'os' ) : __( 'Не подходит', 'os' ),
		'text'   => $fits
			? __( 'Выбранная машина есть в применяемости этой детали.', 'os' )
			: __( 'Выбранной машины нет в применяемости этой детали.', 'os' ),
		'action' => __( 'Сменить авто', 'os' ),
		'url'    => $picker,
	);
}

/**
 * Id записей справочника в применяемости товара.
 *
 * @param WC_Product $product Товар.
 * @return array<int, int>
 */
function os_product_fitment_vehicle_ids( $product ) {
	$ids = array();
	foreach ( os_product_fitment( $product ) as $row ) {
		if ( ! empty( $row['vehicle_id'] ) ) {
			$ids[] = (int) $row['vehicle_id'];
		}
	}

	return array_values( array_unique( $ids ) );
}

/**
 * Совместимы ли две пары двигателя.
 *
 * Пустой тип или объём у пары значит «все» для этого поля.
 *
 * @param array{engine?: string, type?: string, volume?: string} $left  Пара исходной строки.
 * @param array{engine?: string, type?: string, volume?: string} $right Пара кандидата.
 * @return bool
 */
function os_fitment_engine_pairs_match( $left, $right ) {
	$left_type    = isset( $left['engine'] ) ? (string) $left['engine'] : ( isset( $left['type'] ) ? (string) $left['type'] : '' );
	$right_type   = isset( $right['engine'] ) ? (string) $right['engine'] : ( isset( $right['type'] ) ? (string) $right['type'] : '' );
	$left_volume  = isset( $left['volume'] ) ? (string) $left['volume'] : '';
	$right_volume = isset( $right['volume'] ) ? (string) $right['volume'] : '';

	if ( '' !== $left_type && '' !== $right_type && $left_type !== $right_type ) {
		return false;
	}
	if ( '' !== $left_volume && '' !== $right_volume && $left_volume !== $right_volume ) {
		return false;
	}

	return true;
}

/**
 * Совместимы ли заполненные параметры двух строк применяемости.
 *
 * Пустой список пар двигателя или коробок значит «все». Если оба списка
 * заполнены, нужна хотя бы одна совместимая пара и общая коробка.
 *
 * @param array<string, mixed> $source Строка текущего товара.
 * @param array<string, mixed> $analog Строка кандидата.
 * @return bool
 */
function os_fitment_rows_params_match( $source, $analog ) {
	$left_engines  = os_fitment_row_engines( $source );
	$right_engines = os_fitment_row_engines( $analog );
	if ( $left_engines && $right_engines ) {
		$engine_match = false;
		foreach ( $left_engines as $left_pair ) {
			foreach ( $right_engines as $right_pair ) {
				if ( os_fitment_engine_pairs_match( $left_pair, $right_pair ) ) {
					$engine_match = true;
					break 2;
				}
			}
		}
		if ( ! $engine_match ) {
			return false;
		}
	}

	$left_gears  = os_fitment_row_transmissions( $source );
	$right_gears = os_fitment_row_transmissions( $analog );
	if ( $left_gears && $right_gears && ! array_intersect( $left_gears, $right_gears ) ) {
		return false;
	}

	return true;
}

/**
 * Есть ли у двух товаров общая машина с совместимыми параметрами применяемости.
 *
 * Если у обеих сторон есть записи справочника, пересечение считается по их id.
 * Если у одной из сторон применяемость пустая, оставляем прежний подбор
 * по рубрике и характеристикам, чтобы витрина не опустела.
 * Заполненные тип двигателя, объём и коробка должны совпасть на той же машине.
 *
 * @param WC_Product $product Товар.
 * @param WC_Product $analog  Кандидат.
 * @return bool
 */
function os_product_analogs_share_vehicle( $product, $analog ) {
	$left_rows  = os_product_fitment( $product );
	$right_rows = os_product_fitment( $analog );
	if ( ! $left_rows || ! $right_rows ) {
		return true;
	}

	$left_ids  = os_product_fitment_vehicle_ids( $product );
	$right_ids = os_product_fitment_vehicle_ids( $analog );
	$by_id     = $left_ids && $right_ids;

	foreach ( $left_rows as $left_row ) {
		foreach ( $right_rows as $right_row ) {
			$same_vehicle = false;
			if ( $by_id ) {
				$same_vehicle = ! empty( $left_row['vehicle_id'] ) && (int) $left_row['vehicle_id'] === (int) $right_row['vehicle_id'];
			} else {
				$same_vehicle = ! empty( $left_row['key'] ) && $left_row['key'] === $right_row['key'];
			}
			if ( $same_vehicle && os_fitment_rows_params_match( $left_row, $right_row ) ) {
				return true;
			}
		}
	}

	return false;
}
