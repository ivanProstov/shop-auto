<?php
/**
 * Админка справочника автомобилей: меню, импорт и список.
 *
 * @package Os
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Пункт меню в WooCommerce.
 */
function os_vehicles_admin_menu() {
	add_submenu_page(
		'woocommerce',
		__( 'Импорт автомобилей', 'os' ),
		__( 'Импорт автомобилей', 'os' ),
		'manage_woocommerce',
		'os-vehicles-import',
		'os_vehicles_import_page'
	);
	add_submenu_page(
		'woocommerce',
		__( 'Все автомобили', 'os' ),
		__( 'Все автомобили', 'os' ),
		'manage_woocommerce',
		'os-vehicles-list',
		'os_vehicles_list_page'
	);
}
add_action( 'admin_menu', 'os_vehicles_admin_menu' );

/**
 * Вкладки раздела справочника.
 *
 * @param string $current Текущая вкладка: import|list.
 */
function os_vehicles_admin_tabs( $current ) {
	$import_url = admin_url( 'admin.php?page=os-vehicles-import' );
	$list_url   = admin_url( 'admin.php?page=os-vehicles-list' );
	?>
	<nav class="nav-tab-wrapper" style="margin-bottom:16px;">
		<a href="<?php echo esc_url( $import_url ); ?>" class="nav-tab <?php echo 'import' === $current ? 'nav-tab-active' : ''; ?>">Импорт автомобилей</a>
		<a href="<?php echo esc_url( $list_url ); ?>" class="nav-tab <?php echo 'list' === $current ? 'nav-tab-active' : ''; ?>">Все автомобили</a>
	</nav>
	<?php
}


/**
 * Сопоставляет заголовки файла с полями справочника.
 *
 * @param array<int, string> $headers Заголовки первой строки.
 * @return array<string, int>|WP_Error
 */
function os_vehicles_map_headers( $headers ) {
	$aliases = array(
		'brand'      => array( 'марка', 'brand', 'make' ),
		'model'      => array( 'модель', 'model' ),
		'generation' => array( 'поколение', 'generation' ),
		'year_start' => array( 'год начала', 'year_start', 'year from', 'yearfrom' ),
		'year_end'   => array( 'год окончания', 'year_end', 'year to', 'yearto' ),
	);

	$normalized = array();
	foreach ( $headers as $index => $header ) {
		$key                  = mb_strtolower( trim( (string) $header ) );
		$normalized[ $key ] = (int) $index;
	}

	$map = array();
	foreach ( $aliases as $field => $names ) {
		foreach ( $names as $name ) {
			if ( isset( $normalized[ $name ] ) ) {
				$map[ $field ] = $normalized[ $name ];
				break;
			}
		}
	}

	foreach ( array( 'brand', 'model', 'generation', 'year_start', 'year_end' ) as $required ) {
		if ( ! isset( $map[ $required ] ) ) {
			return new WP_Error( 'os_vehicles_headers', 'В файле нужны колонки: марка, модель, поколение, год начала, год окончания.' );
		}
	}

	return $map;
}

/**
 * Превращает строки таблицы в записи справочника.
 *
 * @param array<int, array<int, string>> $rows Строки без заголовка.
 * @param array<string, int>             $map  Индексы колонок.
 * @return array<int, array<string, mixed>>
 */
function os_vehicles_rows_from_table( $rows, $map ) {
	$out = array();
	foreach ( $rows as $row ) {
		$brand = isset( $row[ $map['brand'] ] ) ? trim( (string) $row[ $map['brand'] ] ) : '';
		$model = isset( $row[ $map['model'] ] ) ? trim( (string) $row[ $map['model'] ] ) : '';
		if ( '' === $brand || '' === $model ) {
			continue;
		}
		$out[] = array(
			'brand'      => $brand,
			'model'      => $model,
			'generation' => isset( $row[ $map['generation'] ] ) ? trim( (string) $row[ $map['generation'] ] ) : '',
			'year_start' => os_vehicles_year( $row[ $map['year_start'] ] ?? '' ),
			'year_end'   => os_vehicles_year( $row[ $map['year_end'] ] ?? '' ),
		);
	}
	return $out;
}

/**
 * Читает CSV в массив строк.
 *
 * @param string $path Путь к файлу.
 * @return array<int, array<int, string>>|WP_Error
 */
function os_vehicles_read_csv( $path ) {
	$handle = fopen( $path, 'r' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
	if ( ! $handle ) {
		return new WP_Error( 'os_vehicles_csv', 'Не удалось открыть CSV-файл.' );
	}

	$rows = array();
	while ( false !== ( $data = fgetcsv( $handle ) ) ) {
		if ( 1 === count( $data ) && null === $data[0] ) {
			continue;
		}
		$rows[] = array_map(
			static function ( $value ) {
				return null === $value ? '' : (string) $value;
			},
			$data
		);
	}
	fclose( $handle ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose

	if ( isset( $rows[0][0] ) ) {
		$rows[0][0] = preg_replace( '/^\xEF\xBB\xBF/', '', (string) $rows[0][0] );
	}

	return $rows;
}

/**
 * Достаёт текст из узла shared string.
 *
 * @param SimpleXMLElement $node Узел si или is.
 */
function os_vehicles_xlsx_text( $node ) {
	if ( isset( $node->t ) ) {
		return (string) $node->t;
	}
	$text = '';
	if ( isset( $node->r ) ) {
		foreach ( $node->r as $run ) {
			$text .= (string) $run->t;
		}
	}
	return $text;
}

/**
 * Читает первый лист XLSX без внешних библиотек.
 *
 * @param string $path Путь к файлу.
 * @return array<int, array<int, string>>|WP_Error
 */
function os_vehicles_read_xlsx( $path ) {
	if ( ! class_exists( 'ZipArchive' ) ) {
		return new WP_Error( 'os_vehicles_zip', 'На сервере нет ZipArchive, загрузите CSV.' );
	}

	$zip = new ZipArchive();
	if ( true !== $zip->open( $path ) ) {
		return new WP_Error( 'os_vehicles_xlsx', 'Не удалось открыть XLSX-файл.' );
	}

	$shared = array();
	$ss     = $zip->getFromName( 'xl/sharedStrings.xml' );
	if ( false !== $ss ) {
		$xml = simplexml_load_string( $ss );
		if ( $xml ) {
			foreach ( $xml->si as $si ) {
				$shared[] = os_vehicles_xlsx_text( $si );
			}
		}
	}

	$sheet_xml = $zip->getFromName( 'xl/worksheets/sheet1.xml' );
	$zip->close();
	if ( false === $sheet_xml ) {
		return new WP_Error( 'os_vehicles_sheet', 'В книге нет листа sheet1.' );
	}

	$sheet = simplexml_load_string( $sheet_xml );
	if ( ! $sheet || ! isset( $sheet->sheetData->row ) ) {
		return new WP_Error( 'os_vehicles_sheet', 'Не удалось прочитать лист Excel.' );
	}

	$rows = array();
	foreach ( $sheet->sheetData->row as $row ) {
		$line = array();
		foreach ( $row->c as $cell ) {
			$ref = (string) $cell['r'];
			$col = 0;
			if ( preg_match( '/^([A-Z]+)/', $ref, $match ) ) {
				$letters = $match[1];
				for ( $i = 0, $len = strlen( $letters ); $i < $len; $i++ ) {
					$col = $col * 26 + ( ord( $letters[ $i ] ) - 64 );
				}
				$col -= 1;
			} else {
				$col = count( $line );
			}

			$type  = (string) $cell['t'];
			$value = '';
			if ( 's' === $type ) {
				$idx   = (int) $cell->v;
				$value = $shared[ $idx ] ?? '';
			} elseif ( 'inlineStr' === $type && isset( $cell->is ) ) {
				$value = os_vehicles_xlsx_text( $cell->is );
			} elseif ( isset( $cell->v ) ) {
				$value = (string) $cell->v;
				if ( is_numeric( $value ) && (float) $value == (int) $value ) {
					$value = (string) (int) $value;
				}
			}
			$line[ $col ] = $value;
		}
		if ( $line ) {
			ksort( $line );
			$max = max( array_keys( $line ) );
			$filled = array();
			for ( $i = 0; $i <= $max; $i++ ) {
				$filled[] = $line[ $i ] ?? '';
			}
			$rows[] = $filled;
		}
	}

	return $rows;
}

/**
 * Разбирает загруженный файл в записи справочника.
 *
 * @param string $path     Временный путь.
 * @param string $filename Исходное имя файла.
 * @return array<int, array<string, mixed>>|WP_Error
 */
function os_vehicles_parse_file( $path, $filename ) {
	$ext = strtolower( pathinfo( $filename, PATHINFO_EXTENSION ) );
	if ( 'csv' === $ext ) {
		$table = os_vehicles_read_csv( $path );
	} elseif ( 'xlsx' === $ext ) {
		$table = os_vehicles_read_xlsx( $path );
	} else {
		return new WP_Error( 'os_vehicles_ext', 'Загрузите файл .xlsx или .csv.' );
	}

	if ( is_wp_error( $table ) ) {
		return $table;
	}
	if ( count( $table ) < 2 ) {
		return new WP_Error( 'os_vehicles_empty', 'В файле нет строк данных.' );
	}

	$map = os_vehicles_map_headers( $table[0] );
	if ( is_wp_error( $map ) ) {
		return $map;
	}

	return os_vehicles_rows_from_table( array_slice( $table, 1 ), $map );
}

/**
 * Полностью заменяет справочник новыми записями.
 *
 * @param array<int, array<string, mixed>> $rows Записи.
 * @return int Количество записанных строк.
 */
function os_vehicles_replace_all( $rows ) {
	global $wpdb;

	os_vehicles_install_table();
	$table = os_vehicles_table();
	$wpdb->query( "TRUNCATE TABLE {$table}" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared

	$inserted = 0;
	foreach ( array_chunk( $rows, 200 ) as $chunk ) {
		$placeholders = array();
		$values       = array();
		foreach ( $chunk as $row ) {
			$year_start     = null === $row['year_start'] ? 'NULL' : '%d';
			$year_end       = null === $row['year_end'] ? 'NULL' : '%d';
			$placeholders[] = "(%s, %s, %s, {$year_start}, {$year_end})";
			$values[]       = $row['brand'];
			$values[]       = $row['model'];
			$values[]       = $row['generation'];
			if ( null !== $row['year_start'] ) {
				$values[] = $row['year_start'];
			}
			if ( null !== $row['year_end'] ) {
				$values[] = $row['year_end'];
			}
		}
		$sql = "INSERT INTO {$table} (brand, model, generation, year_start, year_end) VALUES " . implode( ', ', $placeholders );
		$wpdb->query( $wpdb->prepare( $sql, $values ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$inserted += count( $chunk );
	}

	return $inserted;
}

/**
 * Обрабатывает форму импорта.
 *
 * @return array<string, mixed>|null
 */
function os_vehicles_handle_import() {
	if ( empty( $_POST['os_vehicles_import'] ) ) {
		return null;
	}
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		return array( 'error' => 'Недостаточно прав для импорта.' );
	}
	if ( ! isset( $_POST['os_vehicles_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['os_vehicles_nonce'] ) ), 'os_vehicles_import' ) ) {
		return array( 'error' => 'Сессия устарела, обновите страницу и повторите загрузку.' );
	}
	if ( empty( $_FILES['os_vehicles_file']['tmp_name'] ) || ! is_uploaded_file( $_FILES['os_vehicles_file']['tmp_name'] ) ) {
		return array( 'error' => 'Выберите файл справочника.' );
	}

	$filename = isset( $_FILES['os_vehicles_file']['name'] ) ? (string) $_FILES['os_vehicles_file']['name'] : '';
	$rows     = os_vehicles_parse_file( $_FILES['os_vehicles_file']['tmp_name'], $filename );
	if ( is_wp_error( $rows ) ) {
		return array( 'error' => $rows->get_error_message() );
	}
	if ( ! $rows ) {
		return array( 'error' => 'После разбора файла не осталось записей.' );
	}

	os_vehicles_replace_all( $rows );
	$stats = os_vehicles_stats();

	return array(
		'success' => true,
		'stats'   => $stats,
		'file'    => $filename,
	);
}

/**
 * Страница «Импорт автомобилей».
 */
function os_vehicles_import_page() {
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		wp_die( esc_html__( 'Недостаточно прав.', 'os' ) );
	}

	$result = os_vehicles_handle_import();
	$stats  = os_vehicles_stats();
	$sample = array();

	if ( $stats['records'] > 0 ) {
		global $wpdb;
		$table  = os_vehicles_table();
		$sample = $wpdb->get_results( "SELECT brand, model, generation, year_start, year_end FROM {$table} ORDER BY brand, model, year_start, generation LIMIT 12", ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Импорт автомобилей', 'os' ); ?></h1>
		<?php os_vehicles_admin_tabs( 'import' ); ?>
		<p>Загрузите справочник из Excel или CSV. Колонки: марка, модель, поколение, год начала, год окончания. Данные пишутся в таблицу <code><?php echo esc_html( os_vehicles_table() ); ?></code>, витрина на этом этапе не меняется.</p>

		<?php if ( is_array( $result ) && ! empty( $result['error'] ) ) : ?>
			<div class="notice notice-error"><p><?php echo esc_html( $result['error'] ); ?></p></div>
		<?php elseif ( is_array( $result ) && ! empty( $result['success'] ) ) : ?>
			<div class="notice notice-success">
				<p>
					<?php
					echo esc_html(
						sprintf(
							'Импорт завершён: %1$d записей, %2$d марок, %3$d моделей.',
							(int) $result['stats']['records'],
							(int) $result['stats']['brands'],
							(int) $result['stats']['models']
						)
					);
					?>
				</p>
			</div>
		<?php endif; ?>

		<div class="card" style="max-width:720px;padding:16px 20px;">
			<h2>Текущий справочник</h2>
			<p>
				Записей: <strong><?php echo esc_html( (string) $stats['records'] ); ?></strong>,
				марок: <strong><?php echo esc_html( (string) $stats['brands'] ); ?></strong>,
				моделей: <strong><?php echo esc_html( (string) $stats['models'] ); ?></strong>
			</p>
			<p><a href="<?php echo esc_url( admin_url( 'admin.php?page=os-vehicles-list' ) ); ?>">Открыть полный список автомобилей</a></p>
			<form method="post" enctype="multipart/form-data">
				<?php wp_nonce_field( 'os_vehicles_import', 'os_vehicles_nonce' ); ?>
				<input type="hidden" name="os_vehicles_import" value="1">
				<p>
					<label for="os_vehicles_file"><strong>Файл справочника</strong></label><br>
					<input type="file" id="os_vehicles_file" name="os_vehicles_file" accept=".xlsx,.csv,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,text/csv" required>
				</p>
				<?php submit_button( 'Загрузить справочник', 'primary', 'submit', false ); ?>
			</form>
		</div>

		<?php if ( $sample ) : ?>
			<h2>Превью</h2>
			<table class="widefat striped" style="max-width:960px;">
				<thead>
					<tr>
						<th>Марка</th>
						<th>Модель</th>
						<th>Поколение</th>
						<th>Год начала</th>
						<th>Год окончания</th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $sample as $row ) : ?>
						<tr>
							<td><?php echo esc_html( $row['brand'] ); ?></td>
							<td><?php echo esc_html( $row['model'] ); ?></td>
							<td><?php echo esc_html( $row['generation'] ); ?></td>
							<td><?php echo esc_html( (string) $row['year_start'] ); ?></td>
							<td><?php echo esc_html( (string) $row['year_end'] ); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		<?php endif; ?>
	</div>
	<?php
}

/**
 * Страница полного списка справочника.
 */
function os_vehicles_list_page() {
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		wp_die( esc_html__( 'Недостаточно прав.', 'os' ) );
	}

	global $wpdb;

	os_vehicles_maybe_install_table();

	$table  = os_vehicles_table();
	$search = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$brand  = isset( $_GET['brand'] ) ? sanitize_text_field( wp_unslash( $_GET['brand'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$model  = isset( $_GET['model'] ) ? sanitize_text_field( wp_unslash( $_GET['model'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$year   = isset( $_GET['year'] ) ? absint( $_GET['year'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$paged  = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( $year && ( $year < 1900 || $year > 2100 ) ) {
		$year = 0;
	}

	$per_page = 50;
	$offset   = ( $paged - 1 ) * $per_page;
	$where    = array( '1=1' );
	$params   = array();

	if ( '' !== $search ) {
		$like     = '%' . $wpdb->esc_like( $search ) . '%';
		$where[]  = '(brand LIKE %s OR model LIKE %s OR generation LIKE %s)';
		$params[] = $like;
		$params[] = $like;
		$params[] = $like;
	}
	if ( '' !== $brand ) {
		$where[]  = 'brand = %s';
		$params[] = $brand;
	}
	if ( '' !== $model ) {
		$where[]  = 'model = %s';
		$params[] = $model;
	}
	if ( $year ) {
		$where[]  = '(year_start IS NULL OR year_start <= %d)';
		$where[]  = '(year_end IS NULL OR year_end >= %d)';
		$params[] = $year;
		$params[] = $year;
	}

	$where_sql = implode( ' AND ', $where );
	$count_sql = "SELECT COUNT(*) FROM {$table} WHERE {$where_sql}";
	$total     = (int) ( $params ? $wpdb->get_var( $wpdb->prepare( $count_sql, $params ) ) : $wpdb->get_var( $count_sql ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared

	$list_sql  = "SELECT id, brand, model, generation, year_start, year_end FROM {$table} WHERE {$where_sql} ORDER BY brand, model, year_start, generation LIMIT %d OFFSET %d";
	$list_args = array_merge( $params, array( $per_page, $offset ) );
	$rows      = $wpdb->get_results( $wpdb->prepare( $list_sql, $list_args ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared

	$brands     = $wpdb->get_col( "SELECT DISTINCT brand FROM {$table} ORDER BY brand" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	$model_rows = $wpdb->get_results( "SELECT DISTINCT brand, model FROM {$table} ORDER BY brand, model", ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	$models     = array();
	foreach ( $model_rows as $model_row ) {
		if ( '' === $brand || $brand === $model_row['brand'] ) {
			$models[] = $model_row['model'];
		}
	}
	$models = array_values( array_unique( $models ) );

	$has_filters = ( '' !== $search || '' !== $brand || '' !== $model || $year );
	$pages       = max( 1, (int) ceil( $total / $per_page ) );
	$filter_args = array(
		'page'  => 'os-vehicles-list',
		's'     => $search,
		'brand' => $brand,
		'model' => $model,
		'year'  => $year ? (string) $year : '',
	);
	$base        = add_query_arg( array_filter( $filter_args, static function ( $value ) { return '' !== $value && null !== $value; } ), admin_url( 'admin.php' ) );
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Все автомобили', 'os' ); ?></h1>
		<?php os_vehicles_admin_tabs( 'list' ); ?>
		<p>Полный справочник из таблицы <code><?php echo esc_html( $table ); ?></code>. Найдено записей: <strong><?php echo esc_html( (string) $total ); ?></strong>.</p>

		<form method="get" id="os-vehicles-filters" style="margin:12px 0 16px;display:flex;flex-wrap:wrap;gap:12px;align-items:flex-end;">
			<input type="hidden" name="page" value="os-vehicles-list">
			<div class="os-suggest-wrap" style="margin:0;">
				<label for="os-vehicles-brand"><strong>Марка</strong></label><br>
				<input type="hidden" name="brand" id="os-vehicles-brand-value" value="<?php echo esc_attr( $brand ); ?>">
				<input type="text" id="os-vehicles-brand" class="os-suggest-input" value="<?php echo esc_attr( $brand ); ?>" placeholder="Выберите или найдите марку" autocomplete="off" style="min-width:220px;">
				<ul class="os-suggest-list" id="os-vehicles-brand-list" hidden></ul>
			</div>
			<div class="os-suggest-wrap" style="margin:0;">
				<label for="os-vehicles-model"><strong>Модель</strong></label><br>
				<input type="hidden" name="model" id="os-vehicles-model-value" value="<?php echo esc_attr( $model ); ?>">
				<input type="text" id="os-vehicles-model" class="os-suggest-input" value="<?php echo esc_attr( $model ); ?>" placeholder="<?php echo '' === $brand ? 'Сначала выберите марку' : 'Выберите или найдите модель'; ?>" autocomplete="off" style="min-width:220px;" <?php disabled( '' === $brand ); ?>>
				<ul class="os-suggest-list" id="os-vehicles-model-list" hidden></ul>
			</div>
			<p style="margin:0;">
				<label for="os-vehicles-year"><strong>Год</strong></label><br>
				<input type="number" id="os-vehicles-year" name="year" min="1900" max="2100" value="<?php echo $year ? esc_attr( (string) $year ) : ''; ?>" style="width:110px;">
			</p>
			<p style="margin:0;">
				<label for="os-vehicles-search"><strong>Поиск</strong></label><br>
				<input type="search" id="os-vehicles-search" name="s" value="<?php echo esc_attr( $search ); ?>" style="min-width:200px;">
			</p>
			<p style="margin:0;">
				<?php submit_button( 'Найти', 'secondary', '', false ); ?>
				<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=os-vehicles-list' ) ); ?>">Сбросить</a>
			</p>
		</form>
		<style>
			.os-suggest-wrap { position: relative; z-index: 30; }
			.os-suggest-input {
				background-image: linear-gradient(45deg, transparent 50%, #50575e 50%), linear-gradient(135deg, #50575e 50%, transparent 50%);
				background-position: calc(100% - 14px) 50%, calc(100% - 9px) 50%;
				background-size: 5px 5px, 5px 5px;
				background-repeat: no-repeat;
				padding-right: 24px;
			}
			.os-suggest-input:disabled {
				background-color: #f0f0f1;
				color: #8c8f94;
				cursor: not-allowed;
			}
			.os-suggest-list {
				position: absolute;
				z-index: 40;
				left: 0;
				right: 0;
				top: 100%;
				margin: 2px 0 0;
				padding: 0;
				max-height: 220px;
				overflow: auto;
				background: #fff;
				border: 1px solid #8c8f94;
				box-shadow: 0 2px 6px rgba(0,0,0,.12);
				list-style: none;
			}
			.os-suggest-list li {
				margin: 0;
				padding: 6px 10px;
				cursor: pointer;
			}
			.os-suggest-list li:hover,
			.os-suggest-list li.is-active { background: #f0f0f1; }
		</style>
		<script>
		(function () {
			var brands = <?php echo wp_json_encode( array_values( $brands ) ); ?>;
			var modelRows = <?php echo wp_json_encode( $model_rows ); ?>;
			var brandInput = document.getElementById('os-vehicles-brand');
			var modelInput = document.getElementById('os-vehicles-model');
			var brandValue = document.getElementById('os-vehicles-brand-value');
			var modelValue = document.getElementById('os-vehicles-model-value');
			var brandList = document.getElementById('os-vehicles-brand-list');
			var modelList = document.getElementById('os-vehicles-model-list');
			var form = document.getElementById('os-vehicles-filters');
			if (!brandInput || !modelInput || !form) return;

			function norm(value) {
				return String(value || '').toLocaleLowerCase('ru-RU');
			}

			function modelsForBrand(brand) {
				var seen = {};
				var out = [];
				modelRows.forEach(function (row) {
					if (brand && row.brand !== brand) return;
					if (seen[row.model]) return;
					seen[row.model] = true;
					out.push(row.model);
				});
				return out;
			}

			function hide(list) {
				list.hidden = true;
				list.innerHTML = '';
			}

			function render(list, items, onPick) {
				list.innerHTML = '';
				if (!items.length) {
					hide(list);
					return;
				}
				items.forEach(function (item) {
					var li = document.createElement('li');
					li.textContent = item;
					li.addEventListener('mousedown', function (event) {
						event.preventDefault();
						onPick(item);
					});
					list.appendChild(li);
				});
				list.hidden = false;
			}

			function filterItems(items, query) {
				var q = norm(query);
				if (!q) return items;
				return items.filter(function (item) {
					return norm(item).indexOf(q) !== -1;
				});
			}

			function syncModelState() {
				var enabled = !!brandValue.value;
				modelInput.disabled = !enabled;
				modelInput.placeholder = enabled ? 'Выберите или найдите модель' : 'Сначала выберите марку';
				if (!enabled) {
					modelInput.value = '';
					modelValue.value = '';
					hide(modelList);
				}
			}

			function pickBrand(value) {
				brandInput.value = value;
				brandValue.value = value;
				hide(brandList);
				modelInput.value = '';
				modelValue.value = '';
				syncModelState();
				modelInput.focus();
			}

			function pickModel(value) {
				modelInput.value = value;
				modelValue.value = value;
				hide(modelList);
			}

			brandInput.addEventListener('input', function () {
				brandValue.value = brands.indexOf(brandInput.value) !== -1 ? brandInput.value : '';
				syncModelState();
				render(brandList, filterItems(brands, brandInput.value), pickBrand);
			});
			brandInput.addEventListener('focus', function () {
				render(brandList, filterItems(brands, brandInput.value === brandValue.value ? '' : brandInput.value), pickBrand);
			});
			brandInput.addEventListener('click', function () {
				render(brandList, filterItems(brands, brandInput.value === brandValue.value ? '' : brandInput.value), pickBrand);
			});
			brandInput.addEventListener('blur', function () {
				setTimeout(function () { hide(brandList); }, 120);
				if (brandInput.value && brands.indexOf(brandInput.value) !== -1) {
					brandValue.value = brandInput.value;
				} else if (!brandInput.value) {
					brandValue.value = '';
				}
				syncModelState();
			});

			modelInput.addEventListener('input', function () {
				if (modelInput.disabled) return;
				modelValue.value = '';
				render(modelList, filterItems(modelsForBrand(brandValue.value), modelInput.value), pickModel);
			});
			modelInput.addEventListener('focus', function () {
				if (modelInput.disabled) return;
				render(modelList, filterItems(modelsForBrand(brandValue.value), modelInput.value === modelValue.value ? '' : modelInput.value), pickModel);
			});
			modelInput.addEventListener('click', function () {
				if (modelInput.disabled) return;
				render(modelList, filterItems(modelsForBrand(brandValue.value), modelInput.value === modelValue.value ? '' : modelInput.value), pickModel);
			});
			modelInput.addEventListener('blur', function () {
				setTimeout(function () { hide(modelList); }, 120);
				if (modelInput.value && modelsForBrand(brandValue.value).indexOf(modelInput.value) !== -1) {
					modelValue.value = modelInput.value;
				}
			});

			form.addEventListener('submit', function () {
				if (!brandValue.value && brands.indexOf(brandInput.value) !== -1) {
					brandValue.value = brandInput.value;
				}
				if (!modelValue.value && modelsForBrand(brandValue.value).indexOf(modelInput.value) !== -1) {
					modelValue.value = modelInput.value;
				}
			});

			syncModelState();
		})();
		</script>

		<table class="widefat striped">
			<thead>
				<tr>
					<th>Марка</th>
					<th>Модель</th>
					<th>Поколение</th>
					<th>Год начала</th>
					<th>Год окончания</th>
				</tr>
			</thead>
			<tbody>
				<?php if ( $rows ) : ?>
					<?php foreach ( $rows as $row ) : ?>
						<tr>
							<td><?php echo esc_html( $row['brand'] ); ?></td>
							<td><?php echo esc_html( $row['model'] ); ?></td>
							<td><?php echo esc_html( $row['generation'] ); ?></td>
							<td><?php echo esc_html( (string) $row['year_start'] ); ?></td>
							<td><?php echo esc_html( (string) $row['year_end'] ); ?></td>
						</tr>
					<?php endforeach; ?>
				<?php else : ?>
					<tr>
						<td colspan="5">Записей не найдено.</td>
					</tr>
				<?php endif; ?>
			</tbody>
		</table>

		<?php if ( $pages > 1 ) : ?>
			<div class="tablenav bottom">
				<div class="tablenav-pages">
					<span class="displaying-num"><?php echo esc_html( sprintf( '%d записей', $total ) ); ?></span>
					<?php
					echo wp_kses_post(
						paginate_links(
							array(
								'base'      => add_query_arg( 'paged', '%#%', $base ),
								'format'    => '',
								'current'   => $paged,
								'total'     => $pages,
								'prev_text' => '&laquo;',
								'next_text' => '&raquo;',
							)
						)
					);
					?>
				</div>
			</div>
		<?php endif; ?>
	</div>
	<?php
}
