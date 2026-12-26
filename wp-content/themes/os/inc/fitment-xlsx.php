<?php
/**
 * Выгрузка и загрузка применяемости товара в Excel.
 *
 * @package Os
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Колонки Excel применяемости.
 *
 * @return array<int, string>
 */
function os_fitment_xlsx_headers() {
	return array( 'марка', 'модель', 'поколение', 'год_начала', 'год_окончания', 'коробка', 'двигатели' );
}

/**
 * Ключ черновика импорта.
 *
 * @param int $product_id ID товара.
 * @return string
 */
function os_fitment_xlsx_draft_key( $product_id ) {
	return 'os_fitment_xlsx_' . get_current_user_id() . '_' . (int) $product_id;
}

/**
 * Строки применяемости для Excel.
 *
 * @param WC_Product $product Товар.
 * @return array<int, array<int, string>>
 */
function os_fitment_xlsx_export_rows( $product ) {
	$rows = array( os_fitment_xlsx_headers() );
	foreach ( os_product_fitment( $product ) as $row ) {
		$engines = array();
		foreach ( os_fitment_row_engines( $row ) as $pair ) {
			$engines[] = trim( $pair['engine'] . ' ' . $pair['volume'] );
		}
		$rows[] = array(
			isset( $row['make_name'] ) ? (string) $row['make_name'] : '',
			isset( $row['model_name'] ) ? (string) $row['model_name'] : '',
			isset( $row['generation'] ) ? (string) $row['generation'] : '',
			isset( $row['year_start'] ) ? (string) $row['year_start'] : '',
			isset( $row['year_end'] ) ? (string) $row['year_end'] : '',
			implode( ', ', os_fitment_row_transmissions( $row ) ),
			implode( ', ', $engines ),
		);
	}

	return $rows;
}

/**
 * Буква колонки Excel.
 *
 * @param int $index Индекс с нуля.
 * @return string
 */
function os_fitment_xlsx_col( $index ) {
	$index  = (int) $index;
	$letter = '';
	while ( $index >= 0 ) {
		$letter = chr( 65 + ( $index % 26 ) ) . $letter;
		$index  = (int) floor( $index / 26 ) - 1;
	}
	return $letter;
}

/**
 * Собирает простой XLSX без внешних библиотек.
 *
 * @param array<int, array<int, string>> $rows Строки листа.
 * @return string|WP_Error Бинарное содержимое файла.
 */
function os_fitment_xlsx_build( $rows ) {
	if ( ! class_exists( 'ZipArchive' ) ) {
		return new WP_Error( 'os_fitment_xlsx', __( 'На сервере нет ZipArchive, Excel недоступен.', 'os' ) );
	}

	$sheet_rows = '';
	foreach ( $rows as $row_index => $row ) {
		$cells = '';
		foreach ( $row as $col_index => $value ) {
			$ref    = os_fitment_xlsx_col( $col_index ) . ( $row_index + 1 );
			$cells .= '<c r="' . $ref . '" t="inlineStr"><is><t>' . htmlspecialchars( (string) $value, ENT_XML1 | ENT_QUOTES, 'UTF-8' ) . '</t></is></c>';
		}
		$sheet_rows .= '<row r="' . ( $row_index + 1 ) . '">' . $cells . '</row>';
	}

	$tmp = wp_tempnam( 'os-fitment.xlsx' );
	$zip = new ZipArchive();
	if ( true !== $zip->open( $tmp, ZipArchive::OVERWRITE ) ) {
		return new WP_Error( 'os_fitment_xlsx', __( 'Не удалось создать Excel-файл.', 'os' ) );
	}

	$zip->addFromString(
		'[Content_Types].xml',
		'<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
		. '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
		. '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
		. '<Default Extension="xml" ContentType="application/xml"/>'
		. '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
		. '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
		. '</Types>'
	);
	$zip->addFromString(
		'_rels/.rels',
		'<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
		. '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
		. '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
		. '</Relationships>'
	);
	$zip->addFromString(
		'xl/workbook.xml',
		'<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
		. '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
		. '<sheets><sheet name="Применяемость" sheetId="1" r:id="rId1"/></sheets>'
		. '</workbook>'
	);
	$zip->addFromString(
		'xl/_rels/workbook.xml.rels',
		'<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
		. '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
		. '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
		. '</Relationships>'
	);
	$zip->addFromString(
		'xl/worksheets/sheet1.xml',
		'<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
		. '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>'
		. $sheet_rows
		. '</sheetData></worksheet>'
	);
	$zip->close();

	$binary = file_get_contents( $tmp ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
	wp_delete_file( $tmp );
	if ( false === $binary ) {
		return new WP_Error( 'os_fitment_xlsx', __( 'Не удалось прочитать созданный Excel-файл.', 'os' ) );
	}

	return $binary;
}

/**
 * Нормализует заголовок колонки.
 *
 * @param string $value Заголовок.
 * @return string
 */
function os_fitment_xlsx_header_key( $value ) {
	$value = function_exists( 'mb_strtolower' ) ? mb_strtolower( trim( (string) $value ) ) : strtolower( trim( (string) $value ) );
	$value = str_replace( array( ' ', '-' ), '_', $value );
	$map   = array(
		'марка'          => 'make',
		'make'           => 'make',
		'brand'          => 'make',
		'модель'         => 'model',
		'model'          => 'model',
		'поколение'      => 'generation',
		'generation'     => 'generation',
		'год_начала'     => 'year_start',
		'year_start'     => 'year_start',
		'год_окончания'  => 'year_end',
		'year_end'       => 'year_end',
		'коробка'        => 'transmissions',
		'transmissions'  => 'transmissions',
		'transmission'   => 'transmissions',
		'двигатели'      => 'engines',
		'engines'        => 'engines',
		'двигатель'      => 'engines',
	);

	return isset( $map[ $value ] ) ? $map[ $value ] : '';
}

/**
 * Разбирает пары двигателя из ячейки.
 *
 * @param string $raw Текст ячейки.
 * @return array<int, array{engine: string, volume: string}>|WP_Error
 */
function os_fitment_xlsx_parse_engines( $raw ) {
	$raw = trim( (string) $raw );
	if ( '' === $raw ) {
		return array();
	}

	$parts  = preg_split( '/\s*,\s*/', $raw );
	$pairs  = array();
	$errors = array();
	foreach ( $parts as $part ) {
		$part = trim( (string) $part );
		if ( '' === $part ) {
			continue;
		}
		$engine = '';
		$volume = '';
		if ( preg_match( '/^(.+?)\s+(\d+(?:[.,]\d+)?)$/u', $part, $match ) ) {
			$engine = $match[1];
			$volume = $match[2];
		} else {
			$engine = $part;
		}
		$normalized_engine = os_fitment_normalize_engine_type( $engine );
		if ( '' === $normalized_engine ) {
			$errors[] = sprintf( __( 'недопустимый двигатель «%s»', 'os' ), $part );
			continue;
		}
		$normalized_volume = '' === $volume ? '' : os_fitment_normalize_engine_volume( $volume );
		if ( '' !== $volume && '' === $normalized_volume ) {
			$errors[] = sprintf( __( 'недопустимый объём «%s»', 'os' ), $part );
			continue;
		}
		if ( 'электро' === $normalized_engine ) {
			$normalized_volume = '';
		}
		$pairs[] = array(
			'engine' => $normalized_engine,
			'volume' => $normalized_volume,
		);
	}

	if ( $errors ) {
		return new WP_Error( 'os_fitment_xlsx', implode( '; ', $errors ) );
	}

	return os_fitment_unique_engine_pairs( $pairs );
}

/**
 * Разбирает коробки из ячейки.
 *
 * @param string $raw Текст ячейки.
 * @return array<int, string>|WP_Error
 */
function os_fitment_xlsx_parse_transmissions( $raw ) {
	$raw = trim( (string) $raw );
	if ( '' === $raw ) {
		return array();
	}

	$parts  = preg_split( '/\s*,\s*/', $raw );
	$values = array();
	foreach ( $parts as $part ) {
		$part = trim( (string) $part );
		if ( '' === $part ) {
			continue;
		}
		$normalized = os_fitment_normalize_transmission( $part );
		if ( '' === $normalized ) {
			return new WP_Error( 'os_fitment_xlsx', sprintf( __( 'недопустимая коробка «%s»', 'os' ), $part ) );
		}
		$values[] = $normalized;
	}

	return array_values( array_unique( $values ) );
}

/**
 * Ищет машину в справочнике.
 *
 * @param string $make_name  Марка.
 * @param string $model_name Модель.
 * @param string $generation Поколение.
 * @return array<string, mixed>|null
 */
function os_fitment_xlsx_find_vehicle( $make_name, $model_name, $generation ) {
	global $wpdb;
	$table = os_vehicles_table();

	return $wpdb->get_row(
		$wpdb->prepare(
			"SELECT id, brand, model, generation, year_start, year_end FROM {$table} WHERE brand = %s AND model = %s AND generation = %s LIMIT 1",
			$make_name,
			$model_name,
			$generation
		),
		ARRAY_A
	); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
}

/**
 * Проверяет, есть ли марка и модель в справочнике.
 *
 * @param string $make_name  Марка.
 * @param string $model_name Модель.
 * @return bool
 */
function os_fitment_xlsx_model_exists( $make_name, $model_name ) {
	global $wpdb;
	$table = os_vehicles_table();
	$found = $wpdb->get_var(
		$wpdb->prepare(
			"SELECT id FROM {$table} WHERE brand = %s AND model = %s LIMIT 1",
			$make_name,
			$model_name
		)
	); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared

	return (bool) $found;
}

/**
 * Разбирает и проверяет Excel применяемости.
 *
 * @param string $path Путь к файлу.
 * @return array{rows: array<int, array<string, mixed>>, errors: array<int, string>}|WP_Error
 */
function os_fitment_xlsx_parse_file( $path ) {
	$table = os_vehicles_read_xlsx( $path );
	if ( is_wp_error( $table ) ) {
		return $table;
	}
	if ( count( $table ) < 2 ) {
		return new WP_Error( 'os_fitment_xlsx', __( 'В файле нет строк применяемости.', 'os' ) );
	}

	$map = array();
	foreach ( $table[0] as $index => $header ) {
		$key = os_fitment_xlsx_header_key( $header );
		if ( $key ) {
			$map[ $key ] = (int) $index;
		}
	}
	foreach ( array( 'make', 'model', 'generation', 'year_start', 'year_end', 'transmissions', 'engines' ) as $required ) {
		if ( ! isset( $map[ $required ] ) ) {
			return new WP_Error( 'os_fitment_xlsx', __( 'В файле нет нужных колонок: марка, модель, поколение, год_начала, год_окончания, коробка, двигатели.', 'os' ) );
		}
	}

	$rows   = array();
	$errors = array();
	$seen   = array();

	for ( $i = 1, $count = count( $table ); $i < $count; $i++ ) {
		$line      = $table[ $i ];
		$excel_row = $i + 1;
		$make_name = isset( $line[ $map['make'] ] ) ? trim( (string) $line[ $map['make'] ] ) : '';
		$model_name = isset( $line[ $map['model'] ] ) ? trim( (string) $line[ $map['model'] ] ) : '';
		$generation = isset( $line[ $map['generation'] ] ) ? trim( (string) $line[ $map['generation'] ] ) : '';
		$year_start_raw = isset( $line[ $map['year_start'] ] ) ? trim( (string) $line[ $map['year_start'] ] ) : '';
		$year_end_raw   = isset( $line[ $map['year_end'] ] ) ? trim( (string) $line[ $map['year_end'] ] ) : '';
		$gear_raw       = isset( $line[ $map['transmissions'] ] ) ? (string) $line[ $map['transmissions'] ] : '';
		$engine_raw     = isset( $line[ $map['engines'] ] ) ? (string) $line[ $map['engines'] ] : '';

		if ( '' === $make_name && '' === $model_name && '' === $generation && '' === $year_start_raw && '' === $year_end_raw && '' === trim( $gear_raw ) && '' === trim( $engine_raw ) ) {
			continue;
		}

		$row_errors = array();
		if ( '' === $make_name || '' === $model_name ) {
			$row_errors[] = __( 'нужны марка и модель', 'os' );
		} elseif ( ! os_fitment_xlsx_model_exists( $make_name, $model_name ) ) {
			$row_errors[] = __( 'марка или модель нет в справочнике', 'os' );
		}

		$vehicle = null;
		if ( $make_name && $model_name ) {
			$vehicle = os_fitment_xlsx_find_vehicle( $make_name, $model_name, $generation );
			if ( ! $vehicle ) {
				$row_errors[] = __( 'поколение не найдено в справочнике', 'os' );
			}
		}

		$year_start = null;
		$year_end   = null;
		if ( '' !== $year_start_raw ) {
			$year_start = os_vehicles_year( $year_start_raw );
			if ( null === $year_start ) {
				$row_errors[] = __( 'год начала должен быть числом из четырёх цифр', 'os' );
			}
		} elseif ( $vehicle ) {
			$year_start = null === $vehicle['year_start'] ? null : (int) $vehicle['year_start'];
		}
		if ( '' !== $year_end_raw ) {
			$year_end = os_vehicles_year( $year_end_raw );
			if ( null === $year_end ) {
				$row_errors[] = __( 'год окончания должен быть числом из четырёх цифр', 'os' );
			}
		} elseif ( $vehicle ) {
			$year_end = null === $vehicle['year_end'] ? null : (int) $vehicle['year_end'];
		}

		$transmissions = os_fitment_xlsx_parse_transmissions( $gear_raw );
		if ( is_wp_error( $transmissions ) ) {
			$row_errors[] = $transmissions->get_error_message();
			$transmissions = array();
		}
		$engines = os_fitment_xlsx_parse_engines( $engine_raw );
		if ( is_wp_error( $engines ) ) {
			$row_errors[] = $engines->get_error_message();
			$engines = array();
		}

		if ( $row_errors ) {
			$errors[] = sprintf( __( 'Строка %1$d: %2$s', 'os' ), $excel_row, implode( '; ', $row_errors ) );
			continue;
		}

		$key = 'id:' . (int) $vehicle['id'];
		if ( isset( $seen[ $key ] ) ) {
			$errors[] = sprintf( __( 'Строка %d: эта машина уже есть выше в файле.', 'os' ), $excel_row );
			continue;
		}
		$seen[ $key ] = true;

		$rows[] = os_fitment_storage_row(
			array(
				'vehicle_id'    => (int) $vehicle['id'],
				'make'          => sanitize_title( (string) $vehicle['brand'] ),
				'model'         => sanitize_title( (string) $vehicle['model'] ),
				'make_name'     => (string) $vehicle['brand'],
				'model_name'    => (string) $vehicle['model'],
				'generation'    => (string) $vehicle['generation'],
				'year_start'    => null === $year_start ? '' : (string) $year_start,
				'year_end'      => null === $year_end ? '' : (string) $year_end,
				'engines'       => $engines,
				'transmissions' => $transmissions,
			)
		);
	}

	return array(
		'rows'   => $rows,
		'errors' => $errors,
	);
}

/**
 * Ключ строки для сравнения.
 *
 * @param array<string, mixed> $row Строка.
 * @return string
 */
function os_fitment_xlsx_row_key( $row ) {
	if ( ! empty( $row['vehicle_id'] ) ) {
		return 'id:' . (int) $row['vehicle_id'];
	}

	return ( isset( $row['make'] ) ? $row['make'] : '' ) . ':' . ( isset( $row['model'] ) ? $row['model'] : '' ) . ':' . ( isset( $row['generation'] ) ? $row['generation'] : '' );
}

/**
 * Краткое описание строки для превью.
 *
 * @param array<string, mixed> $row Строка.
 * @return string
 */
function os_fitment_xlsx_row_label( $row ) {
	$engines = array();
	foreach ( os_fitment_row_engines( $row ) as $pair ) {
		$engines[] = trim( $pair['engine'] . ' ' . $pair['volume'] );
	}
	$gears = os_fitment_row_transmissions( $row );

	return sprintf(
		'%s %s %s, %s–%s, %s, %s',
		isset( $row['make_name'] ) ? $row['make_name'] : '',
		isset( $row['model_name'] ) ? $row['model_name'] : '',
		isset( $row['generation'] ) ? $row['generation'] : '',
		isset( $row['year_start'] ) ? $row['year_start'] : '',
		isset( $row['year_end'] ) ? $row['year_end'] : '',
		$engines ? implode( ', ', $engines ) : __( 'все двигатели', 'os' ),
		$gears ? implode( ', ', $gears ) : __( 'все коробки', 'os' )
	);
}

/**
 * Сравнивает текущую применяемость с импортом.
 *
 * @param array<int, array<string, mixed>> $current Текущие строки.
 * @param array<int, array<string, mixed>> $next    Новые строки.
 * @return array<int, array<string, string>>
 */
function os_fitment_xlsx_diff( $current, $next ) {
	$old = array();
	foreach ( $current as $row ) {
		$old[ os_fitment_xlsx_row_key( $row ) ] = os_fitment_storage_row( $row );
	}
	$new = array();
	foreach ( $next as $row ) {
		$new[ os_fitment_xlsx_row_key( $row ) ] = os_fitment_storage_row( $row );
	}

	$diff = array();
	foreach ( $new as $key => $row ) {
		if ( ! isset( $old[ $key ] ) ) {
			$diff[] = array(
				'action' => 'added',
				'label'  => os_fitment_xlsx_row_label( $row ),
			);
			continue;
		}
		if ( wp_json_encode( $old[ $key ] ) !== wp_json_encode( $row ) ) {
			$diff[] = array(
				'action' => 'changed',
				'label'  => os_fitment_xlsx_row_label( $old[ $key ] ) . ' → ' . os_fitment_xlsx_row_label( $row ),
			);
		}
	}
	foreach ( $old as $key => $row ) {
		if ( ! isset( $new[ $key ] ) ) {
			$diff[] = array(
				'action' => 'removed',
				'label'  => os_fitment_xlsx_row_label( $row ),
			);
		}
	}

	return $diff;
}

/**
 * AJAX: выгрузка применяемости в Excel.
 */
function os_fitment_xlsx_export() {
	$product_id = isset( $_GET['product_id'] ) ? absint( wp_unslash( $_GET['product_id'] ) ) : 0;
	if ( ! $product_id || ! current_user_can( 'edit_post', $product_id ) ) {
		wp_die( esc_html__( 'Недостаточно прав.', 'os' ), 403 );
	}
	check_ajax_referer( 'os_fitment_xlsx', 'nonce' );

	$product = wc_get_product( $product_id );
	if ( ! $product instanceof WC_Product ) {
		wp_die( esc_html__( 'Товар не найден.', 'os' ), 404 );
	}

	$binary = os_fitment_xlsx_build( os_fitment_xlsx_export_rows( $product ) );
	if ( is_wp_error( $binary ) ) {
		wp_die( esc_html( $binary->get_error_message() ), 500 );
	}

	$filename = 'fitment-' . $product_id . '.xlsx';
	nocache_headers();
	header( 'Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' );
	header( 'Content-Disposition: attachment; filename="' . $filename . '"' );
	header( 'Content-Length: ' . strlen( $binary ) );
	echo $binary; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	exit;
}
add_action( 'wp_ajax_os_fitment_xlsx_export', 'os_fitment_xlsx_export' );

/**
 * AJAX: проверка Excel и превью изменений.
 */
function os_fitment_xlsx_preview() {
	$product_id = isset( $_POST['product_id'] ) ? absint( wp_unslash( $_POST['product_id'] ) ) : 0;
	if ( ! $product_id || ! current_user_can( 'edit_post', $product_id ) ) {
		wp_send_json_error( array( 'message' => __( 'Недостаточно прав.', 'os' ) ), 403 );
	}
	check_ajax_referer( 'os_fitment_xlsx', 'nonce' );

	if ( empty( $_FILES['file']['tmp_name'] ) ) {
		wp_send_json_error( array( 'message' => __( 'Выберите Excel-файл.', 'os' ) ) );
	}

	$filename = isset( $_FILES['file']['name'] ) ? (string) $_FILES['file']['name'] : '';
	if ( 'xlsx' !== strtolower( pathinfo( $filename, PATHINFO_EXTENSION ) ) ) {
		wp_send_json_error( array( 'message' => __( 'Загрузите файл .xlsx.', 'os' ) ) );
	}

	$parsed = os_fitment_xlsx_parse_file( $_FILES['file']['tmp_name'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
	if ( is_wp_error( $parsed ) ) {
		wp_send_json_error( array( 'message' => $parsed->get_error_message() ) );
	}
	if ( $parsed['errors'] ) {
		delete_transient( os_fitment_xlsx_draft_key( $product_id ) );
		wp_send_json_error(
			array(
				'message' => __( 'Файл не применён: есть битые строки. Исправьте их и загрузите снова.', 'os' ),
				'errors'  => $parsed['errors'],
			)
		);
	}

	$product = wc_get_product( $product_id );
	$current = $product instanceof WC_Product ? os_product_fitment( $product ) : array();
	$diff    = os_fitment_xlsx_diff( $current, $parsed['rows'] );
	$token   = wp_generate_password( 20, false, false );
	set_transient(
		os_fitment_xlsx_draft_key( $product_id ),
		array(
			'token' => $token,
			'rows'  => $parsed['rows'],
		),
		15 * MINUTE_IN_SECONDS
	);

	wp_send_json_success(
		array(
			'token'   => $token,
			'count'   => count( $parsed['rows'] ),
			'changed' => count( $diff ),
			'diff'    => $diff,
		)
	);
}
add_action( 'wp_ajax_os_fitment_xlsx_preview', 'os_fitment_xlsx_preview' );

/**
 * AJAX: применяет проверенный Excel.
 */
function os_fitment_xlsx_apply() {
	$product_id = isset( $_POST['product_id'] ) ? absint( wp_unslash( $_POST['product_id'] ) ) : 0;
	if ( ! $product_id || ! current_user_can( 'edit_post', $product_id ) ) {
		wp_send_json_error( array( 'message' => __( 'Недостаточно прав.', 'os' ) ), 403 );
	}
	check_ajax_referer( 'os_fitment_xlsx', 'nonce' );

	$draft = get_transient( os_fitment_xlsx_draft_key( $product_id ) );
	$token = isset( $_POST['token'] ) ? sanitize_text_field( wp_unslash( $_POST['token'] ) ) : '';
	if ( ! is_array( $draft ) || empty( $draft['token'] ) || ! hash_equals( (string) $draft['token'], $token ) || ! isset( $draft['rows'] ) || ! is_array( $draft['rows'] ) ) {
		wp_send_json_error( array( 'message' => __( 'Превью устарело. Загрузите файл ещё раз.', 'os' ) ) );
	}

	update_post_meta( $product_id, '_os_fitment', wp_json_encode( $draft['rows'], JSON_UNESCAPED_UNICODE ) );
	delete_transient( os_fitment_xlsx_draft_key( $product_id ) );
	wp_send_json_success( array( 'count' => count( $draft['rows'] ) ) );
}
add_action( 'wp_ajax_os_fitment_xlsx_apply', 'os_fitment_xlsx_apply' );
