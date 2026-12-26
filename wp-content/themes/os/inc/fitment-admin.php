<?php
/**
 * Метабокс применяемости на странице редактирования товара.
 *
 * @package Os
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Регистрирует метабокс применяемости.
 */
function os_fitment_admin_add_metabox() {
	add_meta_box(
		'os-product-fitment',
		__( 'Применяемость', 'os' ),
		'os_fitment_admin_render_metabox',
		'product',
		'normal',
		'default'
	);
}
add_action( 'add_meta_boxes', 'os_fitment_admin_add_metabox' );

/**
 * Строки применяемости для таблицы.
 *
 * @param WC_Product $product Товар.
 * @return array<int, array<string, mixed>>
 */
function os_fitment_admin_rows( $product ) {
	$rows = array();
	foreach ( os_product_fitment( $product ) as $row ) {
		$rows[] = array(
			'vehicle_id'    => isset( $row['vehicle_id'] ) ? (int) $row['vehicle_id'] : 0,
			'make'          => $row['make'],
			'model'         => $row['model'],
			'make_name'     => $row['make_name'],
			'model_name'    => $row['model_name'],
			'generation'    => isset( $row['generation'] ) ? (string) $row['generation'] : '',
			'year_start'    => isset( $row['year_start'] ) ? (string) $row['year_start'] : '',
			'year_end'      => isset( $row['year_end'] ) ? (string) $row['year_end'] : '',
			'engines'       => os_fitment_row_engines( $row ),
			'transmissions' => os_fitment_row_transmissions( $row ),
		);
	}

	return $rows;
}

/**
 * Список объёмов для селекта пары двигателя.
 *
 * @param array<int, array<string, mixed>> $rows Строки таблицы.
 * @return array<int, string>
 */
function os_fitment_admin_volume_options( $rows ) {
	$volumes = array( '0.8', '1.0', '1.2', '1.3', '1.4', '1.5', '1.6', '1.8', '2.0', '2.2', '2.4', '2.5', '2.7', '3.0', '3.2', '3.5', '4.0', '4.4', '5.0', '5.5', '6.0' );
	foreach ( $rows as $row ) {
		foreach ( isset( $row['engines'] ) ? (array) $row['engines'] : array() as $pair ) {
			$volume = isset( $pair['volume'] ) ? (string) $pair['volume'] : '';
			if ( '' !== $volume && ! in_array( $volume, $volumes, true ) ) {
				$volumes[] = $volume;
			}
		}
	}
	usort(
		$volumes,
		static function ( $left, $right ) {
			return (float) $left <=> (float) $right;
		}
	);

	return $volumes;
}

/**
 * Галочки коробки на уровне машины.
 *
 * @param string             $index    Индекс строки.
 * @param array<int, string> $selected Выбранные коробки.
 */
function os_fitment_admin_transmission_checks_html( $index, $selected ) {
	$selected = is_array( $selected ) ? $selected : array();
	echo '<div class="os-fitment-checks" data-fitment-transmissions>';
	foreach ( os_fitment_transmission_types() as $option ) {
		printf(
			'<label><input type="checkbox" name="os_fitment[%1$s][transmissions][]" value="%2$s"%3$s> %4$s</label>',
			esc_attr( (string) $index ),
			esc_attr( $option ),
			checked( in_array( $option, $selected, true ), true, false ),
			esc_html( $option )
		);
	}
	echo '</div>';
}

/**
 * Чипы пар двигателя и компактная форма добавления.
 *
 * @param string                                               $index   Индекс строки.
 * @param array<int, array{engine: string, volume: string}>    $engines Пары.
 * @param array<int, string>                                   $volumes Объёмы селекта.
 */
function os_fitment_admin_engines_html( $index, $engines, $volumes ) {
	$index   = (string) $index;
	$engines = is_array( $engines ) ? $engines : array();
	?>
	<div class="os-fitment-engines" data-fitment-engines>
		<div class="os-fitment-chips" data-fitment-chips>
			<?php foreach ( $engines as $pair_index => $pair ) : ?>
				<?php
				$engine = isset( $pair['engine'] ) ? (string) $pair['engine'] : '';
				$volume = isset( $pair['volume'] ) ? (string) $pair['volume'] : '';
				$label  = trim( $engine . ' ' . $volume );
				?>
				<span class="os-fitment-chip" data-fitment-chip data-engine="<?php echo esc_attr( $engine ); ?>" data-volume="<?php echo esc_attr( $volume ); ?>">
					<span><?php echo esc_html( $label ); ?></span>
					<button type="button" class="os-fitment-chip-remove" data-fitment-chip-remove aria-label="<?php esc_attr_e( 'Удалить пару', 'os' ); ?>">×</button>
					<input type="hidden" name="os_fitment[<?php echo esc_attr( $index ); ?>][engines][<?php echo esc_attr( (string) $pair_index ); ?>][engine]" value="<?php echo esc_attr( $engine ); ?>">
					<input type="hidden" name="os_fitment[<?php echo esc_attr( $index ); ?>][engines][<?php echo esc_attr( (string) $pair_index ); ?>][volume]" value="<?php echo esc_attr( $volume ); ?>">
				</span>
			<?php endforeach; ?>
		</div>
		<p class="os-fitment-engines-all" data-fitment-engines-all<?php echo $engines ? ' hidden' : ''; ?>><?php esc_html_e( 'все двигатели', 'os' ); ?></p>
		<button type="button" class="button button-small" data-fitment-add-pair><?php esc_html_e( 'Добавить пару', 'os' ); ?></button>
		<div class="os-fitment-pair-form" data-fitment-pair-form hidden>
			<select data-pair-engine>
				<?php foreach ( os_fitment_engine_types() as $type ) : ?>
					<option value="<?php echo esc_attr( $type ); ?>"><?php echo esc_html( $type ); ?></option>
				<?php endforeach; ?>
			</select>
			<select data-pair-volume>
				<option value=""><?php esc_html_e( 'без объёма', 'os' ); ?></option>
				<?php foreach ( $volumes as $volume ) : ?>
					<option value="<?php echo esc_attr( $volume ); ?>"><?php echo esc_html( $volume ); ?></option>
				<?php endforeach; ?>
			</select>
			<button type="button" class="button button-small" data-pair-done><?php esc_html_e( 'Готово', 'os' ); ?></button>
		</div>
	</div>
	<?php
}

/**
 * Годы для селектов строки.
 *
 * @param string $current Текущий год.
 * @return array<int, string>
 */
function os_fitment_admin_year_options( $current = '' ) {
	$years = array();
	for ( $year = 1950; $year <= ( (int) gmdate( 'Y' ) + 1 ); $year++ ) {
		$years[] = (string) $year;
	}
	$current = trim( (string) $current );
	if ( '' !== $current && ! in_array( $current, $years, true ) ) {
		$years[] = $current;
		sort( $years, SORT_NUMERIC );
	}

	return $years;
}

/**
 * Подпись годов в свёрнутой строке.
 *
 * @param string $year_start Год начала.
 * @param string $year_end   Год окончания.
 * @return string
 */
function os_fitment_admin_years_label( $year_start, $year_end ) {
	$year_start = trim( (string) $year_start );
	$year_end   = trim( (string) $year_end );
	if ( $year_start && $year_end && $year_start !== $year_end ) {
		return $year_start . '–' . $year_end;
	}

	return $year_start ? $year_start : $year_end;
}

/**
 * HTML одной машины: свёрнутая строка и редактор.
 *
 * @param int                  $index   Индекс.
 * @param array<string, mixed> $row     Данные строки.
 * @param array<int, string>   $volumes Объёмы селекта.
 * @param array<int, string>   $brands  Марки справочника.
 */
function os_fitment_admin_row_html( $index, $row, $volumes, $brands ) {
	$index         = (string) $index;
	$engines       = isset( $row['engines'] ) ? (array) $row['engines'] : array();
	$transmissions = isset( $row['transmissions'] ) ? (array) $row['transmissions'] : array();
	$year_start    = isset( $row['year_start'] ) ? (string) $row['year_start'] : '';
	$year_end      = isset( $row['year_end'] ) ? (string) $row['year_end'] : '';
	$make_name     = isset( $row['make_name'] ) ? (string) $row['make_name'] : '';
	$model_name    = isset( $row['model_name'] ) ? (string) $row['model_name'] : '';
	$generation    = isset( $row['generation'] ) ? (string) $row['generation'] : '';
	?>
	<tr class="os-fitment-row is-collapsed">
		<td>
			<input type="hidden" name="os_fitment[<?php echo esc_attr( $index ); ?>][vehicle_id]" value="<?php echo esc_attr( (string) (int) $row['vehicle_id'] ); ?>" data-fitment-vehicle>
			<input type="hidden" name="os_fitment[<?php echo esc_attr( $index ); ?>][make]" value="<?php echo esc_attr( (string) $row['make'] ); ?>" data-fitment-make>
			<input type="hidden" name="os_fitment[<?php echo esc_attr( $index ); ?>][model]" value="<?php echo esc_attr( (string) $row['model'] ); ?>" data-fitment-model>
			<input type="hidden" name="os_fitment[<?php echo esc_attr( $index ); ?>][make_name]" value="<?php echo esc_attr( $make_name ); ?>" data-fitment-make-name>
			<input type="hidden" name="os_fitment[<?php echo esc_attr( $index ); ?>][model_name]" value="<?php echo esc_attr( $model_name ); ?>" data-fitment-model-name>
			<input type="hidden" name="os_fitment[<?php echo esc_attr( $index ); ?>][generation]" value="<?php echo esc_attr( $generation ); ?>" data-fitment-generation>
			<input type="hidden" name="os_fitment[<?php echo esc_attr( $index ); ?>][year_start]" value="<?php echo esc_attr( $year_start ); ?>" data-fitment-year-start>
			<input type="hidden" name="os_fitment[<?php echo esc_attr( $index ); ?>][year_end]" value="<?php echo esc_attr( $year_end ); ?>" data-fitment-year-end>
			<span data-fitment-make-label><?php echo esc_html( $make_name ); ?></span>
		</td>
		<td><span data-fitment-model-label><?php echo esc_html( $model_name ); ?></span></td>
		<td><span data-fitment-generation-label><?php echo esc_html( $generation ); ?></span></td>
		<td><span data-fitment-years-label><?php echo esc_html( os_fitment_admin_years_label( $year_start, $year_end ) ); ?></span></td>
		<td>
			<div class="os-fitment-chips os-fitment-chips-compact" data-fitment-chips-compact>
				<?php if ( $engines ) : ?>
					<?php foreach ( $engines as $pair ) : ?>
						<span class="os-fitment-chip"><?php echo esc_html( trim( ( isset( $pair['engine'] ) ? $pair['engine'] : '' ) . ' ' . ( isset( $pair['volume'] ) ? $pair['volume'] : '' ) ) ); ?></span>
					<?php endforeach; ?>
				<?php else : ?>
					<span class="os-fitment-engines-all"><?php esc_html_e( 'все двигатели', 'os' ); ?></span>
				<?php endif; ?>
			</div>
		</td>
		<td class="os-fitment-actions">
			<button type="button" class="button button-small" data-fitment-edit><?php esc_html_e( 'Редактировать', 'os' ); ?></button>
			<button type="button" class="button-link-delete" data-fitment-remove><?php esc_html_e( 'Удалить', 'os' ); ?></button>
		</td>
	</tr>
	<tr class="os-fitment-editor" hidden>
		<td colspan="6">
			<div class="os-fitment-editor-grid">
				<label><?php esc_html_e( 'Марка', 'os' ); ?>
					<select data-edit-brand>
						<option value=""><?php esc_html_e( 'Выберите марку', 'os' ); ?></option>
						<?php foreach ( $brands as $brand ) : ?>
							<option value="<?php echo esc_attr( (string) $brand ); ?>"<?php selected( $make_name, (string) $brand ); ?>><?php echo esc_html( (string) $brand ); ?></option>
						<?php endforeach; ?>
					</select>
				</label>
				<label><?php esc_html_e( 'Модель', 'os' ); ?>
					<select data-edit-model>
						<option value="<?php echo esc_attr( $model_name ); ?>"><?php echo esc_html( $model_name ); ?></option>
					</select>
				</label>
				<label><?php esc_html_e( 'Поколение', 'os' ); ?>
					<select data-edit-generation>
						<option value="<?php echo esc_attr( $generation ); ?>" data-vehicle-id="<?php echo esc_attr( (string) (int) $row['vehicle_id'] ); ?>" data-year-start="<?php echo esc_attr( $year_start ); ?>" data-year-end="<?php echo esc_attr( $year_end ); ?>"><?php echo esc_html( $generation ); ?></option>
					</select>
				</label>
				<label><?php esc_html_e( 'Год начала', 'os' ); ?>
					<select data-edit-year-start>
						<option value=""></option>
						<?php foreach ( os_fitment_admin_year_options( $year_start ) as $year ) : ?>
							<option value="<?php echo esc_attr( $year ); ?>"<?php selected( $year_start, $year ); ?>><?php echo esc_html( $year ); ?></option>
						<?php endforeach; ?>
					</select>
				</label>
				<label><?php esc_html_e( 'Год окончания', 'os' ); ?>
					<select data-edit-year-end>
						<option value=""></option>
						<?php foreach ( os_fitment_admin_year_options( $year_end ) as $year ) : ?>
							<option value="<?php echo esc_attr( $year ); ?>"<?php selected( $year_end, $year ); ?>><?php echo esc_html( $year ); ?></option>
						<?php endforeach; ?>
					</select>
				</label>
			</div>
			<div class="os-fitment-editor-block">
				<strong><?php esc_html_e( 'Коробка', 'os' ); ?></strong>
				<?php os_fitment_admin_transmission_checks_html( $index, $transmissions ); ?>
			</div>
			<div class="os-fitment-editor-block">
				<strong><?php esc_html_e( 'Двигатель и объём', 'os' ); ?></strong>
				<?php os_fitment_admin_engines_html( $index, $engines, $volumes ); ?>
			</div>
			<p class="os-fitment-editor-actions">
				<button type="button" class="button" data-fitment-collapse><?php esc_html_e( 'Свернуть', 'os' ); ?></button>
			</p>
		</td>
	</tr>
	<?php
}

/**
 * Метабокс: таблица машин и чипы пар двигателя.
 *
 * @param WP_Post $post Запись товара.
 */
function os_fitment_admin_render_metabox( $post ) {
	$product = wc_get_product( $post->ID );
	if ( ! $product instanceof WC_Product ) {
		return;
	}

	os_vehicles_maybe_install_table();

	global $wpdb;
	$table   = os_vehicles_table();
	$brands  = $wpdb->get_col( "SELECT DISTINCT brand FROM {$table} ORDER BY brand" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	$rows    = os_fitment_admin_rows( $product );
	$volumes = os_fitment_admin_volume_options( $rows );

	wp_nonce_field( 'os_fitment_save', 'os_fitment_nonce' );
	$xlsx_nonce = wp_create_nonce( 'os_fitment_xlsx' );
	$export_url = add_query_arg(
		array(
			'action'     => 'os_fitment_xlsx_export',
			'product_id' => (int) $post->ID,
			'nonce'      => $xlsx_nonce,
		),
		admin_url( 'admin-ajax.php' )
	);
	?>
	<p><?php esc_html_e( 'Одна строка — одна машина из справочника. Пары двигателя и объёма добавляются кнопкой «Добавить пару». Если пар нет, подходят все двигатели. Коробка выбирается галочками: пустые галочки значат все коробки.', 'os' ); ?></p>
	<div class="os-fitment-xlsx" id="os-fitment-xlsx" data-product-id="<?php echo esc_attr( (string) (int) $post->ID ); ?>" data-nonce="<?php echo esc_attr( $xlsx_nonce ); ?>" data-ajax="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>">
		<div class="os-fitment-xlsx-export">
			<a class="button" href="<?php echo esc_url( $export_url ); ?>"><?php esc_html_e( 'Выгрузить в Excel', 'os' ); ?></a>
		</div>
		<div class="os-fitment-xlsx-import">
			<strong class="os-fitment-xlsx-import-title"><?php esc_html_e( 'Загрузить из Excel', 'os' ); ?></strong>
			<label class="os-fitment-xlsx-file-label" for="os-fitment-xlsx-file"><?php esc_html_e( 'Файл для загрузки', 'os' ); ?></label>
			<input type="file" id="os-fitment-xlsx-file" accept=".xlsx,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet">
			<button type="button" class="button button-primary" id="os-fitment-xlsx-upload"><?php esc_html_e( 'Загрузить', 'os' ); ?></button>
		</div>
		<div id="os-fitment-xlsx-report" class="os-fitment-xlsx-report" hidden></div>
	</div>
	<table class="widefat striped" id="os-fitment-table">
		<thead>
			<tr>
				<th><?php esc_html_e( 'Марка', 'os' ); ?></th>
				<th><?php esc_html_e( 'Модель', 'os' ); ?></th>
				<th><?php esc_html_e( 'Поколение', 'os' ); ?></th>
				<th><?php esc_html_e( 'Годы', 'os' ); ?></th>
				<th><?php esc_html_e( 'Двигатель и объём', 'os' ); ?></th>
				<th><?php esc_html_e( 'Действия', 'os' ); ?></th>
			</tr>
		</thead>
		<tbody>
			<?php if ( $rows ) : ?>
				<?php foreach ( $rows as $index => $row ) : ?>
					<?php os_fitment_admin_row_html( $index, $row, $volumes, $brands ); ?>
				<?php endforeach; ?>
			<?php else : ?>
				<tr class="os-fitment-empty">
					<td colspan="6"><?php esc_html_e( 'Машины ещё не добавлены.', 'os' ); ?></td>
				</tr>
			<?php endif; ?>
		</tbody>
	</table>

	<div class="os-fitment-add" style="margin-top:12px;display:flex;flex-wrap:wrap;gap:12px;align-items:flex-end;">
		<div class="os-suggest-wrap" style="margin:0;position:relative;z-index:30;">
			<label for="os-fitment-brand"><strong><?php esc_html_e( 'Марка', 'os' ); ?></strong></label><br>
			<input type="text" id="os-fitment-brand" class="os-suggest-input" placeholder="<?php esc_attr_e( 'Выберите или найдите марку', 'os' ); ?>" autocomplete="off" style="min-width:200px;">
			<ul class="os-suggest-list" id="os-fitment-brand-list" hidden></ul>
		</div>
		<div class="os-suggest-wrap" style="margin:0;position:relative;z-index:30;">
			<label for="os-fitment-model"><strong><?php esc_html_e( 'Модель', 'os' ); ?></strong></label><br>
			<input type="text" id="os-fitment-model" class="os-suggest-input" placeholder="<?php esc_attr_e( 'Сначала выберите марку', 'os' ); ?>" autocomplete="off" style="min-width:200px;" disabled>
			<ul class="os-suggest-list" id="os-fitment-model-list" hidden></ul>
		</div>
		<div class="os-suggest-wrap" style="margin:0;position:relative;z-index:30;">
			<label for="os-fitment-generation"><strong><?php esc_html_e( 'Поколение', 'os' ); ?></strong></label><br>
			<input type="text" id="os-fitment-generation" class="os-suggest-input" placeholder="<?php esc_attr_e( 'Сначала выберите модель', 'os' ); ?>" autocomplete="off" style="min-width:220px;" disabled>
			<ul class="os-suggest-list" id="os-fitment-generation-list" hidden></ul>
		</div>
		<p style="margin:0;">
			<button type="button" class="button" id="os-fitment-add" disabled><?php esc_html_e( 'Добавить машину', 'os' ); ?></button>
		</p>
	</div>
	<style>
		#os-product-fitment,
		#os-product-fitment .inside { overflow: visible; }
		#os-fitment-table { margin-top: 8px; }
		.os-fitment-xlsx { display: flex; flex-wrap: wrap; gap: 12px; align-items: stretch; margin: 0 0 12px; }
		.os-fitment-xlsx-export,
		.os-fitment-xlsx-import {
			display: flex;
			flex-wrap: wrap;
			gap: 8px;
			align-items: center;
			padding: 10px 12px;
			border: 1px solid #c3c4c7;
			border-radius: 4px;
			background: #fff;
		}
		.os-fitment-xlsx-export { background: #f6f7f7; }
		.os-fitment-xlsx-import { flex: 1 1 360px; background: #f0f6fc; border-color: #72aee6; }
		.os-fitment-xlsx-import-title { margin-right: 4px; }
		.os-fitment-xlsx-file-label { color: #1d2327; }
		.os-fitment-xlsx-report { flex: 1 0 100%; margin-top: 4px; }
		.os-fitment-xlsx-report ul { margin: 6px 0 0 18px; }
		.os-fitment-xlsx-errors { color: #b32d2e; }
		.os-fitment-engines { min-width: 220px; }
		.os-fitment-actions { white-space: nowrap; }
		.os-fitment-actions .button { margin-right: 6px; }
		.os-fitment-editor td { background: #f6f7f7; }
		.os-fitment-editor-grid { display: flex; flex-wrap: wrap; gap: 10px 14px; margin-bottom: 10px; }
		.os-fitment-editor-grid label { display: flex; flex-direction: column; gap: 4px; font-size: 12px; }
		.os-fitment-editor-grid select { min-width: 140px; }
		.os-fitment-editor-block { margin: 0 0 10px; }
		.os-fitment-editor-actions { margin: 0; }
		.os-fitment-chips-compact { margin: 0; }
		.os-fitment-chips { display: flex; flex-wrap: wrap; gap: 4px; margin-bottom: 6px; }
		.os-fitment-chip {
			display: inline-flex;
			align-items: center;
			gap: 4px;
			padding: 2px 6px;
			border: 1px solid #c3c4c7;
			border-radius: 12px;
			background: #f6f7f7;
			font-size: 12px;
			line-height: 1.4;
		}
		.os-fitment-chip-remove {
			border: 0;
			background: transparent;
			color: #646970;
			cursor: pointer;
			padding: 0;
			font-size: 14px;
			line-height: 1;
		}
		.os-fitment-engines-all { margin: 0 0 6px; color: #646970; font-size: 12px; }
		.os-fitment-pair-form { display: flex; flex-wrap: wrap; gap: 6px; align-items: center; margin-top: 6px; }
		.os-fitment-pair-form select { min-width: 90px; }
		.os-fitment-checks { display: flex; flex-wrap: wrap; gap: 4px 8px; max-width: 240px; }
		.os-fitment-checks label { display: inline-flex; align-items: center; gap: 4px; white-space: nowrap; font-size: 12px; }
		.os-fitment-add .os-suggest-input {
			background-image: linear-gradient(45deg, transparent 50%, #50575e 50%), linear-gradient(135deg, #50575e 50%, transparent 50%);
			background-position: calc(100% - 14px) 50%, calc(100% - 9px) 50%;
			background-size: 5px 5px, 5px 5px;
			background-repeat: no-repeat;
			padding-right: 24px;
		}
		.os-fitment-add .os-suggest-input:disabled {
			background-color: #f0f0f1;
			color: #8c8f94;
			cursor: not-allowed;
		}
		.os-fitment-add .os-suggest-list {
			position: fixed;
			z-index: 100000;
			margin: 0;
			padding: 0;
			max-height: 220px;
			overflow: auto;
			background: #fff;
			border: 1px solid #8c8f94;
			box-shadow: 0 2px 6px rgba(0,0,0,.12);
			list-style: none;
		}
		.os-fitment-add .os-suggest-list li {
			margin: 0;
			padding: 6px 10px;
			cursor: pointer;
		}
		.os-fitment-add .os-suggest-list li:hover,
		.os-fitment-add .os-suggest-list li.is-active { background: #f0f0f1; }
	</style>
	<script>
	(function () {
		var brands = <?php echo wp_json_encode( array_values( $brands ) ); ?>;
		var volumes = <?php echo wp_json_encode( array_values( $volumes ) ); ?>;
		var engineTypes = <?php echo wp_json_encode( array_values( os_fitment_engine_types() ) ); ?>;
		var ajaxUrl = <?php echo wp_json_encode( admin_url( 'admin-ajax.php' ) ); ?>;
		var nonce = <?php echo wp_json_encode( wp_create_nonce( 'os_fitment_lookup' ) ); ?>;
		var tableBody = document.querySelector('#os-fitment-table tbody');
		var brandInput = document.getElementById('os-fitment-brand');
		var modelInput = document.getElementById('os-fitment-model');
		var generationInput = document.getElementById('os-fitment-generation');
		var brandList = document.getElementById('os-fitment-brand-list');
		var modelList = document.getElementById('os-fitment-model-list');
		var generationList = document.getElementById('os-fitment-generation-list');
		var addButton = document.getElementById('os-fitment-add');
		if (!tableBody || !brandInput || !modelInput || !generationInput || !addButton) return;

		var state = { brand: '', model: '', generation: null, models: [], generations: [] };
		var nextIndex = tableBody.querySelectorAll('.os-fitment-row').length;

		function norm(value) {
			return String(value || '').toLocaleLowerCase('ru-RU');
		}

		function hide(list) {
			list.hidden = true;
			list.innerHTML = '';
			list.style.top = '';
			list.style.bottom = '';
			list.style.left = '';
			list.style.width = '';
		}

		function placeList(list, input) {
			var rect = input.getBoundingClientRect();
			var maxHeight = 220;
			var spaceBelow = window.innerHeight - rect.bottom - 8;
			var spaceAbove = rect.top - 8;
			var openUp = spaceBelow < 140 && spaceAbove > spaceBelow;
			list.style.position = 'fixed';
			list.style.left = rect.left + 'px';
			list.style.width = Math.max(rect.width, 200) + 'px';
			list.style.right = 'auto';
			list.style.zIndex = '100000';
			if (openUp) {
				list.style.top = 'auto';
				list.style.bottom = (window.innerHeight - rect.top + 2) + 'px';
				list.style.maxHeight = Math.min(maxHeight, Math.max(120, spaceAbove)) + 'px';
			} else {
				list.style.bottom = 'auto';
				list.style.top = (rect.bottom + 2) + 'px';
				list.style.maxHeight = Math.min(maxHeight, Math.max(120, spaceBelow)) + 'px';
			}
		}

		function filterItems(items, query, label) {
			var q = norm(query);
			if (!q) return items;
			return items.filter(function (item) {
				return norm(label ? label(item) : item).indexOf(q) !== -1;
			});
		}

		function render(list, input, items, onPick, label) {
			list.innerHTML = '';
			if (!items.length) {
				hide(list);
				return;
			}
			items.forEach(function (item) {
				var li = document.createElement('li');
				li.textContent = label ? label(item) : item;
				li.addEventListener('mousedown', function (event) {
					event.preventDefault();
					onPick(item);
				});
				list.appendChild(li);
			});
			list.hidden = false;
			placeList(list, input);
		}

		function defaultEngine(brand, model, generation, vehicleId) {
			var hay = String(brand + ' ' + model + ' ' + generation).toLocaleLowerCase('ru-RU');
			if (/электро|electric|tesla|leaf|id\.|e-tron|ioniq 5|ioniq 6|ev6/.test(hay)) {
				return { engine: 'электро', volume: '' };
			}
			var volumeMap = {
				'camry': '2.5', 'corolla': '1.6', 'rav4': '2.0', '3 серия': '2.0', '5 серия': '2.0',
				'rio': '1.6', 'sportage': '2.0', 'vesta': '1.6', 'tucson': '2.0', 'solaris': '1.6',
				'tiguan': '2.0', 'polo': '1.6'
			};
			var modelKey = String(model || '').toLocaleLowerCase('ru-RU');
			var volume = volumeMap[modelKey] || '2.0';
			if (/гибрид|hybrid/.test(hay)) return { engine: 'гибрид', volume: volume };
			var dieselModels = ['3 серия', '5 серия', 'tiguan', 'tucson'];
			if (dieselModels.indexOf(modelKey) !== -1 && vehicleId && (vehicleId % 3 === 0)) {
				return { engine: 'дизель', volume: volume };
			}
			return { engine: 'бензин', volume: volume };
		}

		function defaultTransmission(brand, model, generation, vehicleId, yearStart) {
			var modelKey = String(model || '').toLocaleLowerCase('ru-RU');
			var year = parseInt(yearStart, 10) || 0;
			var id = parseInt(vehicleId, 10) || 0;
			if ((modelKey === 'corolla' || modelKey === 'rav4') && year >= 2013) return 'вариатор';
			if (modelKey === 'tiguan') return 'робот';
			if (modelKey === 'polo' && year >= 2010 && id && id % 2 === 0) return 'робот';
			if (modelKey === 'vesta' && year >= 2015 && id && id % 4 === 0) return 'робот';
			var manualModels = ['rio', 'solaris', 'polo', 'vesta', 'corolla'];
			if (manualModels.indexOf(modelKey) !== -1 && (!year || year < 2018) && id && id % 2 === 1) return 'механика';
			if ((modelKey === '3 серия' || modelKey === '5 серия') && year && year < 2005 && id && id % 3 === 0) return 'механика';
			return 'автомат';
		}

		function generationLabel(item) {
			var years = [];
			if (item.year_start) years.push(item.year_start);
			if (item.year_end) years.push(item.year_end);
			return item.generation + (years.length ? ' (' + years.join('–') + ')' : '');
		}

		function syncAddState() {
			addButton.disabled = !(state.brand && state.model && state.generation);
		}

		function resetModel() {
			state.model = '';
			state.models = [];
			modelInput.value = '';
			modelInput.disabled = !state.brand;
			modelInput.placeholder = state.brand ? 'Выберите или найдите модель' : 'Сначала выберите марку';
			hide(modelList);
			resetGeneration();
		}

		function resetGeneration() {
			state.generation = null;
			state.generations = [];
			generationInput.value = '';
			generationInput.disabled = !state.model;
			generationInput.placeholder = state.model ? 'Выберите или найдите поколение' : 'Сначала выберите модель';
			hide(generationList);
			syncAddState();
		}

		function lookup(params) {
			var query = new URLSearchParams(params);
			query.set('action', 'os_fitment_lookup');
			query.set('nonce', nonce);
			return fetch(ajaxUrl + '?' + query.toString(), { credentials: 'same-origin' }).then(function (response) {
				return response.json();
			});
		}

		function pickBrand(value) {
			state.brand = value;
			brandInput.value = value;
			hide(brandList);
			resetModel();
			lookup({ type: 'models', brand: value }).then(function (payload) {
				state.models = payload && payload.success ? payload.data : [];
				modelInput.focus();
			});
		}

		function pickModel(value) {
			state.model = value;
			modelInput.value = value;
			hide(modelList);
			resetGeneration();
			lookup({ type: 'generations', brand: state.brand, model: value }).then(function (payload) {
				state.generations = payload && payload.success ? payload.data : [];
				generationInput.focus();
			});
		}

		function pickGeneration(item) {
			state.generation = item;
			generationInput.value = generationLabel(item);
			hide(generationList);
			syncAddState();
		}

		function bindSuggest(input, list, getItems, onPick, label, enabled) {
			function open() {
				if (enabled && !enabled()) return;
				render(list, input, getItems(), onPick, label);
			}
			input.addEventListener('focus', open);
			input.addEventListener('click', open);
			input.addEventListener('input', function () {
				if (enabled && !enabled()) return;
				render(list, input, filterItems(getItems(), input.value, label), onPick, label);
			});
			input.addEventListener('blur', function () {
				setTimeout(function () { hide(list); }, 120);
			});
		}

		bindSuggest(brandInput, brandList, function () { return brands; }, pickBrand);
		bindSuggest(modelInput, modelList, function () { return state.models; }, pickModel, null, function () { return !modelInput.disabled; });
		bindSuggest(generationInput, generationList, function () { return state.generations; }, pickGeneration, generationLabel, function () { return !generationInput.disabled; });

		function repositionOpenLists() {
			if (!brandList.hidden) placeList(brandList, brandInput);
			if (!modelList.hidden) placeList(modelList, modelInput);
			if (!generationList.hidden) placeList(generationList, generationInput);
		}
		window.addEventListener('scroll', repositionOpenLists, true);
		window.addEventListener('resize', repositionOpenLists);

		function transmissionChecksHtml(index, selected) {
			var html = '<div class="os-fitment-checks" data-fitment-transmissions>';
			['автомат', 'механика', 'робот', 'вариатор'].forEach(function (option) {
				html += '<label><input type="checkbox" name="os_fitment[' + index + '][transmissions][]" value="' + option + '"' + (selected.indexOf(option) !== -1 ? ' checked' : '') + '> ' + option + '</label>';
			});
			html += '</div>';
			return html;
		}

		function pairFormHtml() {
			var html = '<div class="os-fitment-pair-form" data-fitment-pair-form hidden>';
			html += '<select data-pair-engine>';
			engineTypes.forEach(function (type) {
				html += '<option value="' + type + '">' + type + '</option>';
			});
			html += '</select><select data-pair-volume><option value="">без объёма</option>';
			volumes.forEach(function (volume) {
				html += '<option value="' + volume + '">' + volume + '</option>';
			});
			html += '</select><button type="button" class="button button-small" data-pair-done>Готово</button></div>';
			return html;
		}

		function enginesHtml(index, pairs) {
			var html = '<div class="os-fitment-engines" data-fitment-engines><div class="os-fitment-chips" data-fitment-chips>';
			(pairs || []).forEach(function (pair, pairIndex) {
				html += chipHtml(index, pairIndex, pair.engine || '', pair.volume || '');
			});
			html += '</div><p class="os-fitment-engines-all" data-fitment-engines-all' + ((pairs && pairs.length) ? ' hidden' : '') + '>все двигатели</p>';
			html += '<button type="button" class="button button-small" data-fitment-add-pair>Добавить пару</button>';
			html += pairFormHtml() + '</div>';
			return html;
		}

		function chipHtml(rowIndex, pairIndex, engine, volume) {
			var label = String(engine + ' ' + volume).trim();
			return '<span class="os-fitment-chip" data-fitment-chip data-engine="' + engine + '" data-volume="' + volume + '">' +
				'<span>' + label + '</span>' +
				'<button type="button" class="os-fitment-chip-remove" data-fitment-chip-remove aria-label="Удалить пару">×</button>' +
				'<input type="hidden" name="os_fitment[' + rowIndex + '][engines][' + pairIndex + '][engine]" value="' + engine + '">' +
				'<input type="hidden" name="os_fitment[' + rowIndex + '][engines][' + pairIndex + '][volume]" value="' + volume + '">' +
				'</span>';
		}

		function syncEnginesEmpty(wrap) {
			var chips = wrap.querySelectorAll('[data-fitment-chip]');
			var empty = wrap.querySelector('[data-fitment-engines-all]');
			if (empty) empty.hidden = chips.length > 0;
		}

		function editorRow(row) {
			var next = row ? row.nextElementSibling : null;
			return next && next.classList.contains('os-fitment-editor') ? next : null;
		}

		function dataRowFromEvent(target) {
			var row = target.closest('.os-fitment-row');
			if (row) return row;
			var editor = target.closest('.os-fitment-editor');
			return editor ? editor.previousElementSibling : null;
		}

		function yearsLabel(start, end) {
			start = String(start || '');
			end = String(end || '');
			if (start && end && start !== end) return start + '–' + end;
			return start || end;
		}

		function syncCompactChips(row) {
			var editor = editorRow(row);
			var compact = row.querySelector('[data-fitment-chips-compact]');
			if (!editor || !compact) return;
			var chips = editor.querySelectorAll('[data-fitment-chip]');
			compact.innerHTML = '';
			if (!chips.length) {
				compact.innerHTML = '<span class="os-fitment-engines-all">все двигатели</span>';
				return;
			}
			chips.forEach(function (chip) {
				var span = document.createElement('span');
				span.className = 'os-fitment-chip';
				span.textContent = String((chip.getAttribute('data-engine') || '') + ' ' + (chip.getAttribute('data-volume') || '')).trim();
				compact.appendChild(span);
			});
		}

		function syncCompactLabels(row) {
			row.querySelector('[data-fitment-make-label]').textContent = row.querySelector('[data-fitment-make-name]').value;
			row.querySelector('[data-fitment-model-label]').textContent = row.querySelector('[data-fitment-model-name]').value;
			row.querySelector('[data-fitment-generation-label]').textContent = row.querySelector('[data-fitment-generation]').value;
			row.querySelector('[data-fitment-years-label]').textContent = yearsLabel(row.querySelector('[data-fitment-year-start]').value, row.querySelector('[data-fitment-year-end]').value);
			syncCompactChips(row);
		}

		function fillSelect(select, values, current, labelFn) {
			select.innerHTML = '';
			values.forEach(function (item) {
				var option = document.createElement('option');
				var value = labelFn ? item.generation : item;
				option.value = value;
				option.textContent = labelFn ? labelFn(item) : item;
				if (labelFn) {
					option.setAttribute('data-vehicle-id', item.id || '');
					option.setAttribute('data-year-start', item.year_start || '');
					option.setAttribute('data-year-end', item.year_end || '');
				}
				if (String(value) === String(current)) option.selected = true;
				select.appendChild(option);
			});
		}

		function loadEditorOptions(row) {
			var editor = editorRow(row);
			if (!editor) return Promise.resolve();
			var brand = row.querySelector('[data-fitment-make-name]').value;
			var model = row.querySelector('[data-fitment-model-name]').value;
			var generation = row.querySelector('[data-fitment-generation]').value;
			var brandSelect = editor.querySelector('[data-edit-brand]');
			var modelSelect = editor.querySelector('[data-edit-model]');
			var generationSelect = editor.querySelector('[data-edit-generation]');
			brandSelect.value = brand;
			return lookup({ type: 'models', brand: brand }).then(function (payload) {
				fillSelect(modelSelect, payload && payload.success ? payload.data : [model], model);
				return lookup({ type: 'generations', brand: brand, model: model });
			}).then(function (payload) {
				fillSelect(generationSelect, payload && payload.success ? payload.data : [{ generation: generation, id: row.querySelector('[data-fitment-vehicle]').value, year_start: row.querySelector('[data-fitment-year-start]').value, year_end: row.querySelector('[data-fitment-year-end]').value }], generation, generationLabel);
			});
		}

		function setRowExpanded(row, open) {
			var editor = editorRow(row);
			if (!editor) return;
			editor.hidden = !open;
			row.classList.toggle('is-collapsed', !open);
			row.classList.toggle('is-expanded', open);
			var editButton = row.querySelector('[data-fitment-edit]');
			if (editButton) editButton.textContent = open ? 'Свернуть' : 'Редактировать';
			if (open) loadEditorOptions(row);
			else syncCompactLabels(row);
		}

		function reindexEngines(row, rowIndex) {
			var editor = editorRow(row) || row;
			editor.querySelectorAll('[data-fitment-chip]').forEach(function (chip, pairIndex) {
				var engineInput = chip.querySelector('input[name$="[engine]"]');
				var volumeInput = chip.querySelector('input[name$="[volume]"]');
				if (engineInput) engineInput.name = 'os_fitment[' + rowIndex + '][engines][' + pairIndex + '][engine]';
				if (volumeInput) volumeInput.name = 'os_fitment[' + rowIndex + '][engines][' + pairIndex + '][volume]';
			});
		}

		function reindex() {
			tableBody.querySelectorAll('.os-fitment-row').forEach(function (row, index) {
				row.querySelectorAll('input[name^="os_fitment["]').forEach(function (input) {
					input.name = input.name.replace(/os_fitment\[\d+]/, 'os_fitment[' + index + ']');
				});
				var editor = editorRow(row);
				if (editor) {
					editor.querySelectorAll('input[name^="os_fitment["]').forEach(function (input) {
						input.name = input.name.replace(/os_fitment\[\d+]/, 'os_fitment[' + index + ']');
					});
				}
				reindexEngines(row, index);
			});
			nextIndex = tableBody.querySelectorAll('.os-fitment-row').length;
			var empty = tableBody.querySelector('.os-fitment-empty');
			if (!nextIndex && !empty) {
				var tr = document.createElement('tr');
				tr.className = 'os-fitment-empty';
				tr.innerHTML = '<td colspan="6">Машины ещё не добавлены.</td>';
				tableBody.appendChild(tr);
			}
			if (nextIndex && empty) empty.remove();
		}

		function syncVolumeSelect(form) {
			var engineSelect = form.querySelector('[data-pair-engine]');
			var volumeSelect = form.querySelector('[data-pair-volume]');
			if (!engineSelect || !volumeSelect) return;
			var electric = engineSelect.value === 'электро';
			volumeSelect.disabled = electric;
			if (electric) volumeSelect.value = '';
		}

		tableBody.addEventListener('click', function (event) {
			var editButton = event.target.closest('[data-fitment-edit]');
			if (editButton) {
				var editRow = editButton.closest('.os-fitment-row');
				setRowExpanded(editRow, editRow.classList.contains('is-collapsed'));
				return;
			}

			var collapseButton = event.target.closest('[data-fitment-collapse]');
			if (collapseButton) {
				setRowExpanded(collapseButton.closest('.os-fitment-editor').previousElementSibling, false);
				return;
			}

			var removeRow = event.target.closest('[data-fitment-remove]');
			if (removeRow) {
				if (!window.confirm('Удалить эту машину из применяемости?')) return;
				var doomed = removeRow.closest('.os-fitment-row');
				var doomedEditor = editorRow(doomed);
				doomed.remove();
				if (doomedEditor) doomedEditor.remove();
				reindex();
				return;
			}

			var removeChip = event.target.closest('[data-fitment-chip-remove]');
			if (removeChip) {
				var wrap = removeChip.closest('[data-fitment-engines]');
				var row = dataRowFromEvent(removeChip);
				removeChip.closest('[data-fitment-chip]').remove();
				reindexEngines(row, Array.prototype.indexOf.call(tableBody.querySelectorAll('.os-fitment-row'), row));
				syncEnginesEmpty(wrap);
				syncCompactChips(row);
				return;
			}

			var addPair = event.target.closest('[data-fitment-add-pair]');
			if (addPair) {
				var engines = addPair.closest('[data-fitment-engines]');
				var formBox = engines.querySelector('[data-fitment-pair-form]');
				formBox.hidden = !formBox.hidden;
				if (!formBox.hidden) {
					syncVolumeSelect(formBox);
					formBox.querySelector('[data-pair-engine]').focus();
				}
				return;
			}

			var done = event.target.closest('[data-pair-done]');
			if (done) {
				var pairWrap = done.closest('[data-fitment-engines]');
				var pairForm = done.closest('[data-fitment-pair-form]');
				var pairRow = dataRowFromEvent(done);
				var engine = pairForm.querySelector('[data-pair-engine]').value;
				var volume = engine === 'электро' ? '' : pairForm.querySelector('[data-pair-volume]').value;
				var exists = false;
				pairWrap.querySelectorAll('[data-fitment-chip]').forEach(function (chip) {
					if (chip.getAttribute('data-engine') === engine && chip.getAttribute('data-volume') === volume) exists = true;
				});
				if (!exists) {
					var rowIndex = Array.prototype.indexOf.call(tableBody.querySelectorAll('.os-fitment-row'), pairRow);
					var pairIndex = pairWrap.querySelectorAll('[data-fitment-chip]').length;
					pairWrap.querySelector('[data-fitment-chips]').insertAdjacentHTML('beforeend', chipHtml(rowIndex, pairIndex, engine, volume));
				}
				pairForm.hidden = true;
				syncEnginesEmpty(pairWrap);
				syncCompactChips(pairRow);
			}
		});

		tableBody.addEventListener('change', function (event) {
			if (event.target.matches('[data-pair-engine]')) {
				syncVolumeSelect(event.target.closest('[data-fitment-pair-form]'));
				return;
			}

			var editor = event.target.closest('.os-fitment-editor');
			if (!editor) return;
			var row = editor.previousElementSibling;
			if (event.target.matches('[data-edit-brand]')) {
				row.querySelector('[data-fitment-make-name]').value = event.target.value;
				row.querySelector('[data-fitment-make]').value = event.target.value;
				row.querySelector('[data-fitment-model-name]').value = '';
				row.querySelector('[data-fitment-model]').value = '';
				row.querySelector('[data-fitment-generation]').value = '';
				row.querySelector('[data-fitment-vehicle]').value = '0';
				lookup({ type: 'models', brand: event.target.value }).then(function (payload) {
					fillSelect(editor.querySelector('[data-edit-model]'), payload && payload.success ? payload.data : [], '');
					fillSelect(editor.querySelector('[data-edit-generation]'), [], '');
				});
				return;
			}
			if (event.target.matches('[data-edit-model]')) {
				row.querySelector('[data-fitment-model-name]').value = event.target.value;
				row.querySelector('[data-fitment-model]').value = event.target.value;
				row.querySelector('[data-fitment-generation]').value = '';
				row.querySelector('[data-fitment-vehicle]').value = '0';
				lookup({ type: 'generations', brand: row.querySelector('[data-fitment-make-name]').value, model: event.target.value }).then(function (payload) {
					fillSelect(editor.querySelector('[data-edit-generation]'), payload && payload.success ? payload.data : [], '', generationLabel);
				});
				return;
			}
			if (event.target.matches('[data-edit-generation]')) {
				var option = event.target.options[event.target.selectedIndex];
				row.querySelector('[data-fitment-generation]').value = event.target.value;
				row.querySelector('[data-fitment-vehicle]').value = option ? (option.getAttribute('data-vehicle-id') || '0') : '0';
				if (option && option.getAttribute('data-year-start')) {
					row.querySelector('[data-fitment-year-start]').value = option.getAttribute('data-year-start');
					editor.querySelector('[data-edit-year-start]').value = option.getAttribute('data-year-start');
				}
				if (option && option.getAttribute('data-year-end')) {
					row.querySelector('[data-fitment-year-end]').value = option.getAttribute('data-year-end');
					editor.querySelector('[data-edit-year-end]').value = option.getAttribute('data-year-end');
				}
				return;
			}
			if (event.target.matches('[data-edit-year-start]')) {
				row.querySelector('[data-fitment-year-start]').value = event.target.value;
				return;
			}
			if (event.target.matches('[data-edit-year-end]')) {
				row.querySelector('[data-fitment-year-end]').value = event.target.value;
			}
		});

		var xlsxBox = document.getElementById('os-fitment-xlsx');
		var xlsxFile = document.getElementById('os-fitment-xlsx-file');
		var xlsxUpload = document.getElementById('os-fitment-xlsx-upload');
		var xlsxReport = document.getElementById('os-fitment-xlsx-report');
		if (xlsxBox && xlsxFile && xlsxUpload && xlsxReport) {
			function renderReport(html) {
				xlsxReport.hidden = false;
				xlsxReport.innerHTML = html;
			}
			xlsxUpload.addEventListener('click', function () {
				if (!xlsxFile.files || !xlsxFile.files[0]) {
					renderReport('<p class="os-fitment-xlsx-errors">Выберите Excel-файл.</p>');
					return;
				}
				var data = new FormData();
				data.append('action', 'os_fitment_xlsx_preview');
				data.append('nonce', xlsxBox.getAttribute('data-nonce'));
				data.append('product_id', xlsxBox.getAttribute('data-product-id'));
				data.append('file', xlsxFile.files[0]);
				xlsxUpload.disabled = true;
				fetch(xlsxBox.getAttribute('data-ajax'), { method: 'POST', credentials: 'same-origin', body: data })
					.then(function (response) { return response.json(); })
					.then(function (payload) {
						xlsxUpload.disabled = false;
						if (!payload || !payload.success) {
							var errors = payload && payload.data && payload.data.errors ? payload.data.errors : [];
							var message = payload && payload.data && payload.data.message ? payload.data.message : 'Не удалось прочитать файл.';
							var html = '<p class="os-fitment-xlsx-errors">' + message + '</p>';
							if (errors.length) {
								html += '<ul class="os-fitment-xlsx-errors">';
								errors.forEach(function (item) { html += '<li>' + item + '</li>'; });
								html += '</ul>';
							}
							renderReport(html);
							return;
						}
						var diff = payload.data.diff || [];
						var html = '<p>Превью: строк в файле ' + payload.data.count + ', изменений ' + payload.data.changed + '.</p>';
						if (!diff.length) {
							html += '<p>Изменений нет.</p>';
						} else {
							html += '<ul>';
							diff.forEach(function (item) {
								var action = item.action === 'added' ? 'добавлена' : (item.action === 'removed' ? 'удалена' : 'изменена');
								html += '<li>' + action + ': ' + item.label + '</li>';
							});
							html += '</ul>';
						}
						html += '<p><button type="button" class="button button-primary" id="os-fitment-xlsx-apply">Применить</button> <button type="button" class="button" id="os-fitment-xlsx-cancel">Отмена</button></p>';
						renderReport(html);
						var applyButton = document.getElementById('os-fitment-xlsx-apply');
						var cancelButton = document.getElementById('os-fitment-xlsx-cancel');
						if (cancelButton) {
							cancelButton.addEventListener('click', function () {
								xlsxReport.hidden = true;
								xlsxReport.innerHTML = '';
							});
						}
						if (applyButton) {
							applyButton.addEventListener('click', function () {
								var applyData = new FormData();
								applyData.append('action', 'os_fitment_xlsx_apply');
								applyData.append('nonce', xlsxBox.getAttribute('data-nonce'));
								applyData.append('product_id', xlsxBox.getAttribute('data-product-id'));
								applyData.append('token', payload.data.token);
								applyButton.disabled = true;
								fetch(xlsxBox.getAttribute('data-ajax'), { method: 'POST', credentials: 'same-origin', body: applyData })
									.then(function (response) { return response.json(); })
									.then(function (applyPayload) {
										if (!applyPayload || !applyPayload.success) {
											applyButton.disabled = false;
											renderReport('<p class="os-fitment-xlsx-errors">' + ((applyPayload && applyPayload.data && applyPayload.data.message) || 'Не удалось применить файл.') + '</p>');
											return;
										}
										window.location.reload();
									});
							});
						}
					})
					.catch(function () {
						xlsxUpload.disabled = false;
						renderReport('<p class="os-fitment-xlsx-errors">Не удалось загрузить файл.</p>');
					});
			});
		}

		addButton.addEventListener('click', function () {
			if (!state.generation) return;
			var item = state.generation;
			var empty = tableBody.querySelector('.os-fitment-empty');
			if (empty) empty.remove();
			var engine = defaultEngine(state.brand, state.model, item.generation || '', item.id || 0);
			var transmission = defaultTransmission(state.brand, state.model, item.generation || '', item.id || 0, item.year_start || '');
			var tr = document.createElement('tr');
			tr.className = 'os-fitment-row is-collapsed';
			tr.innerHTML =
				'<td>' +
					'<input type="hidden" name="os_fitment[' + nextIndex + '][vehicle_id]" value="' + String(item.id) + '" data-fitment-vehicle>' +
					'<input type="hidden" name="os_fitment[' + nextIndex + '][make]" value="">' +
					'<input type="hidden" name="os_fitment[' + nextIndex + '][model]" value="">' +
					'<input type="hidden" name="os_fitment[' + nextIndex + '][make_name]" value="">' +
					'<input type="hidden" name="os_fitment[' + nextIndex + '][model_name]" value="">' +
					'<input type="hidden" name="os_fitment[' + nextIndex + '][generation]" value="">' +
					'<input type="hidden" name="os_fitment[' + nextIndex + '][year_start]" value="">' +
					'<input type="hidden" name="os_fitment[' + nextIndex + '][year_end]" value="">' +
					'<span data-fitment-make-label></span>' +
				'</td>' +
				'<td><span data-fitment-model-label></span></td>' +
				'<td><span data-fitment-generation-label></span></td>' +
				'<td><span data-fitment-years-label></span></td>' +
				'<td><div class="os-fitment-chips os-fitment-chips-compact" data-fitment-chips-compact></div></td>' +
				'<td class="os-fitment-actions"><button type="button" class="button button-small" data-fitment-edit>Редактировать</button> <button type="button" class="button-link-delete" data-fitment-remove>Удалить</button></td>';
			var editor = document.createElement('tr');
			editor.className = 'os-fitment-editor';
			editor.hidden = true;
			var brandOptions = '<option value="">Выберите марку</option>';
			brands.forEach(function (brand) {
				brandOptions += '<option value="' + brand + '"' + (brand === state.brand ? ' selected' : '') + '>' + brand + '</option>';
			});
			var yearOptions = '<option value=""></option>';
			for (var year = 1950; year <= (new Date()).getFullYear() + 1; year++) {
				yearOptions += '<option value="' + year + '">' + year + '</option>';
			}
			editor.innerHTML = '<td colspan="6"><div class="os-fitment-editor-grid">' +
				'<label>Марка<select data-edit-brand>' + brandOptions + '</select></label>' +
				'<label>Модель<select data-edit-model><option value="' + state.model + '">' + state.model + '</option></select></label>' +
				'<label>Поколение<select data-edit-generation><option value="' + (item.generation || '') + '" data-vehicle-id="' + String(item.id) + '" data-year-start="' + (item.year_start || '') + '" data-year-end="' + (item.year_end || '') + '">' + (item.generation || '') + '</option></select></label>' +
				'<label>Год начала<select data-edit-year-start>' + yearOptions + '</select></label>' +
				'<label>Год окончания<select data-edit-year-end>' + yearOptions + '</select></label>' +
				'</div><div class="os-fitment-editor-block"><strong>Коробка</strong>' + transmissionChecksHtml(nextIndex, [transmission]) + '</div>' +
				'<div class="os-fitment-editor-block"><strong>Двигатель и объём</strong>' + enginesHtml(nextIndex, [engine]) + '</div>' +
				'<p class="os-fitment-editor-actions"><button type="button" class="button" data-fitment-collapse>Свернуть</button></p></td>';
			tr.querySelector('[name$="[make]"]').value = state.brand;
			tr.querySelector('[name$="[model]"]').value = state.model;
			tr.querySelector('[name$="[make_name]"]').value = state.brand;
			tr.querySelector('[name$="[model_name]"]').value = state.model;
			tr.querySelector('[name$="[generation]"]').value = item.generation || '';
			tr.querySelector('[name$="[year_start]"]').value = item.year_start || '';
			tr.querySelector('[name$="[year_end]"]').value = item.year_end || '';
			editor.querySelector('[data-edit-year-start]').value = item.year_start || '';
			editor.querySelector('[data-edit-year-end]').value = item.year_end || '';
			tableBody.appendChild(tr);
			tableBody.appendChild(editor);
			syncCompactLabels(tr);
			nextIndex += 1;
			brandInput.value = '';
			state.brand = '';
			resetModel();
		});
	})();
	</script>
	<?php
}

/**
 * Сохраняет применяемость товара из таблицы.
 *
 * @param int $product_id ID товара.
 */
function os_fitment_admin_save( $product_id ) {
	if ( ! isset( $_POST['os_fitment_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['os_fitment_nonce'] ) ), 'os_fitment_save' ) ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $product_id ) ) {
		return;
	}

	$raw  = isset( $_POST['os_fitment'] ) && is_array( $_POST['os_fitment'] ) ? wp_unslash( $_POST['os_fitment'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
	$rows = array();
	$seen = array();

	global $wpdb;
	$table = os_vehicles_table();

	foreach ( $raw as $item ) {
		if ( ! is_array( $item ) ) {
			continue;
		}
		$vehicle_id = isset( $item['vehicle_id'] ) ? absint( $item['vehicle_id'] ) : 0;
		$make_name  = isset( $item['make_name'] ) ? sanitize_text_field( $item['make_name'] ) : '';
		$model_name = isset( $item['model_name'] ) ? sanitize_text_field( $item['model_name'] ) : '';
		$generation = isset( $item['generation'] ) ? sanitize_text_field( $item['generation'] ) : '';
		$year_start = isset( $item['year_start'] ) ? os_vehicles_year( $item['year_start'] ) : null;
		$year_end   = isset( $item['year_end'] ) ? os_vehicles_year( $item['year_end'] ) : null;
		$make       = isset( $item['make'] ) ? sanitize_title( $item['make'] ) : '';
		$model      = isset( $item['model'] ) ? sanitize_title( $item['model'] ) : '';
		$engines    = os_fitment_unique_engine_pairs( isset( $item['engines'] ) && is_array( $item['engines'] ) ? $item['engines'] : array() );
		$transmissions = os_fitment_normalize_list( isset( $item['transmissions'] ) ? $item['transmissions'] : '', 'os_fitment_normalize_transmission' );

		if ( $vehicle_id ) {
			$vehicle = $wpdb->get_row( $wpdb->prepare( "SELECT id, brand, model, generation, year_start, year_end FROM {$table} WHERE id = %d", $vehicle_id ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			if ( ! $vehicle ) {
				continue;
			}
			$make_name  = (string) $vehicle['brand'];
			$model_name = (string) $vehicle['model'];
			$generation = (string) $vehicle['generation'];
			$year_start = null === $vehicle['year_start'] ? null : (int) $vehicle['year_start'];
			$year_end   = null === $vehicle['year_end'] ? null : (int) $vehicle['year_end'];
			$make       = sanitize_title( $make_name );
			$model      = sanitize_title( $model_name );
		}

		if ( ! $make || ! $model ) {
			continue;
		}

		$key = $vehicle_id ? 'id:' . $vehicle_id : $make . ':' . $model . ':' . $generation;
		$row = array(
			'vehicle_id'    => $vehicle_id,
			'make'          => $make,
			'model'         => $model,
			'make_name'     => $make_name ? $make_name : $make,
			'model_name'    => $model_name ? $model_name : $model,
			'generation'    => $generation,
			'year_start'    => $year_start,
			'year_end'      => $year_end,
			'engines'       => $engines,
			'transmissions' => $transmissions,
		);
		if ( isset( $seen[ $key ] ) ) {
			$index = $seen[ $key ];
			if ( ! $engines || ! $rows[ $index ]['engines'] ) {
				$rows[ $index ]['engines'] = array();
			} else {
				$rows[ $index ]['engines'] = os_fitment_unique_engine_pairs( array_merge( $rows[ $index ]['engines'], $engines ) );
			}
			if ( ! $transmissions || ! $rows[ $index ]['transmissions'] ) {
				$rows[ $index ]['transmissions'] = array();
			} else {
				$rows[ $index ]['transmissions'] = array_values( array_unique( array_merge( $rows[ $index ]['transmissions'], $transmissions ) ) );
			}
			continue;
		}
		$seen[ $key ] = count( $rows );
		$rows[]       = os_fitment_storage_row( $row );
	}

	update_post_meta( $product_id, '_os_fitment', wp_json_encode( $rows, JSON_UNESCAPED_UNICODE ) );
}
add_action( 'woocommerce_process_product_meta', 'os_fitment_admin_save' );
