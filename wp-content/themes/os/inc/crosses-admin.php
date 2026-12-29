<?php
/**
 * Админка кроссов: метабокс товара и общий список.
 *
 * @package Os
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Метабокс кроссов на карточке товара.
 */
function os_crosses_admin_add_metabox() {
	add_meta_box(
		'os-product-crosses',
		__( 'Аналоги и замены', 'os' ),
		'os_crosses_admin_render_metabox',
		'product',
		'normal',
		'default'
	);
}
add_action( 'add_meta_boxes', 'os_crosses_admin_add_metabox' );

/**
 * Пункт меню со всеми кроссами.
 */
function os_crosses_admin_menu() {
	add_submenu_page(
		'woocommerce',
		__( 'Аналоги и замены', 'os' ),
		__( 'Аналоги и замены', 'os' ),
		'manage_woocommerce',
		'os-crosses-list',
		'os_crosses_admin_list_page'
	);
}
add_action( 'admin_menu', 'os_crosses_admin_menu' );

/**
 * Рисует метабокс кроссов.
 *
 * @param WP_Post $post Товар.
 */
function os_crosses_admin_render_metabox( $post ) {
	$product = wc_get_product( $post->ID );
	if ( ! $product instanceof WC_Product ) {
		return;
	}

	os_crosses_maybe_install_table();

	$rows     = os_product_crosses( $product );
	$oem      = os_product_oem( $product );
	$original = os_product_original_state( $product );

	wp_nonce_field( 'os_crosses_save', 'os_crosses_nonce' );
	?>
	<p>
		<?php esc_html_e( 'Аналоги и замены — номера других брендов на ту же деталь. OEM остаётся якорем оригинала. Связь взаимная: если у этого товара указан номер другого бренда и такой товар есть в каталоге, обратная связь запишется сама.', 'os' ); ?>
	</p>
	<p>
		<?php if ( $oem ) : ?>
			<strong>OEM:</strong> <?php echo esc_html( $oem ); ?>
			<?php echo os_original_badge_html( $original ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		<?php else : ?>
			<?php esc_html_e( 'OEM у товара не заполнен: бейдж оригинала появится после заполнения OEM.', 'os' ); ?>
		<?php endif; ?>
	</p>
	<table class="widefat striped" id="os-crosses-table">
		<thead>
			<tr>
				<th><?php esc_html_e( 'Бренд', 'os' ); ?></th>
				<th><?php esc_html_e( 'Номер', 'os' ); ?></th>
				<th><?php esc_html_e( 'Оригинал', 'os' ); ?></th>
				<th><?php esc_html_e( 'Проверено', 'os' ); ?></th>
				<th><?php esc_html_e( 'Действия', 'os' ); ?></th>
			</tr>
		</thead>
		<tbody>
			<?php if ( $rows ) : ?>
				<?php foreach ( $rows as $index => $row ) : ?>
					<?php os_crosses_admin_row_html( $index, $row, $product ); ?>
				<?php endforeach; ?>
			<?php else : ?>
				<tr class="os-crosses-empty">
					<td colspan="5"><?php esc_html_e( 'Аналоги и замены ещё не добавлены.', 'os' ); ?></td>
				</tr>
			<?php endif; ?>
		</tbody>
	</table>
	<p style="margin-top:12px;">
		<button type="button" class="button" id="os-crosses-add"><?php esc_html_e( 'Добавить ещё', 'os' ); ?></button>
	</p>
	<style>
		#os-crosses-table input[type="text"] { width: 100%; max-width: 260px; }
		#os-crosses-table .os-origin-badge { margin-left: 0; }
		.os-origin-badge {
			display: inline-flex;
			align-items: center;
			min-height: 22px;
			padding: 0 8px;
			border-radius: 999px;
			font-size: 12px;
			font-weight: 600;
		}
		.os-origin-badge.is-original { background: #edfaef; color: #007017; }
		.os-origin-badge.is-aftermarket { background: #f0f0f1; color: #50575e; }
	</style>
	<script>
	(function () {
		var tableBody = document.querySelector('#os-crosses-table tbody');
		var addButton = document.getElementById('os-crosses-add');
		if (!tableBody || !addButton) return;

		function nextIndex() {
			return tableBody.querySelectorAll('.os-crosses-row').length;
		}

		function ensureEmptyState() {
			if (tableBody.querySelector('.os-crosses-row')) return;
			if (tableBody.querySelector('.os-crosses-empty')) return;
			var empty = document.createElement('tr');
			empty.className = 'os-crosses-empty';
			empty.innerHTML = '<td colspan="5">Аналоги и замены ещё не добавлены.</td>';
			tableBody.appendChild(empty);
		}

		function addRow() {
			var empty = tableBody.querySelector('.os-crosses-empty');
			if (empty) empty.remove();
			var index = nextIndex();
			var tr = document.createElement('tr');
			tr.className = 'os-crosses-row';
			tr.innerHTML =
				'<td><input type="text" name="os_crosses[' + index + '][brand]" value="" placeholder="Бренд"></td>' +
				'<td><input type="text" name="os_crosses[' + index + '][number]" value="" placeholder="Номер"></td>' +
				'<td><span class="os-origin-badge is-aftermarket">Не оригинал</span></td>' +
				'<td><label><input type="checkbox" name="os_crosses[' + index + '][verified]" value="1"> Проверено</label></td>' +
				'<td><button type="button" class="button-link-delete" data-cross-remove>Удалить</button></td>';
			tableBody.appendChild(tr);
		}

		addButton.addEventListener('click', addRow);
		tableBody.addEventListener('click', function (event) {
			var button = event.target.closest('[data-cross-remove]');
			if (!button) return;
			var row = button.closest('.os-crosses-row');
			if (row) row.remove();
			ensureEmptyState();
		});
	})();
	</script>
	<?php
}

/**
 * Одна строка метабокса.
 *
 * @param int                  $index   Индекс.
 * @param array<string, mixed> $row     Строка кросса.
 * @param WC_Product           $product Товар.
 */
function os_crosses_admin_row_html( $index, $row, $product ) {
	$brand    = isset( $row['brand'] ) ? (string) $row['brand'] : '';
	$number   = isset( $row['number'] ) ? (string) $row['number'] : '';
	$verified = ! empty( $row['verified'] );
	$original = os_cross_number_is_original( $product, $number );
	?>
	<tr class="os-crosses-row">
		<td><input type="text" name="os_crosses[<?php echo esc_attr( (string) $index ); ?>][brand]" value="<?php echo esc_attr( $brand ); ?>"></td>
		<td><input type="text" name="os_crosses[<?php echo esc_attr( (string) $index ); ?>][number]" value="<?php echo esc_attr( $number ); ?>"></td>
		<td><?php echo os_original_badge_html( $original ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></td>
		<td>
			<label>
				<input type="checkbox" name="os_crosses[<?php echo esc_attr( (string) $index ); ?>][verified]" value="1" <?php checked( $verified ); ?>>
				<?php esc_html_e( 'Проверено', 'os' ); ?>
			</label>
		</td>
		<td><button type="button" class="button-link-delete" data-cross-remove><?php esc_html_e( 'Удалить', 'os' ); ?></button></td>
	</tr>
	<?php
}

/**
 * Сохраняет кроссы из метабокса.
 *
 * @param int $product_id ID товара.
 */
function os_crosses_admin_save( $product_id ) {
	if ( ! isset( $_POST['os_crosses_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['os_crosses_nonce'] ) ), 'os_crosses_save' ) ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $product_id ) ) {
		return;
	}

	$raw  = isset( $_POST['os_crosses'] ) && is_array( $_POST['os_crosses'] ) ? wp_unslash( $_POST['os_crosses'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
	$rows = array();
	foreach ( $raw as $item ) {
		if ( ! is_array( $item ) ) {
			continue;
		}
		$rows[] = array(
			'brand'    => isset( $item['brand'] ) ? sanitize_text_field( $item['brand'] ) : '',
			'number'   => isset( $item['number'] ) ? sanitize_text_field( $item['number'] ) : '',
			'verified' => ! empty( $item['verified'] ),
		);
	}

	os_crosses_save_product_rows( $product_id, $rows );
}
add_action( 'woocommerce_process_product_meta', 'os_crosses_admin_save', 40 );

/**
 * Страница всех кроссов.
 */
function os_crosses_admin_list_page() {
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		wp_die( esc_html__( 'Недостаточно прав.', 'os' ) );
	}

	global $wpdb;

	os_crosses_maybe_install_table();

	$table  = os_crosses_table();
	$brand  = isset( $_GET['brand'] ) ? sanitize_text_field( wp_unslash( $_GET['brand'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$search = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$paged  = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

	$per_page = 50;
	$offset   = ( $paged - 1 ) * $per_page;
	$where    = array( '1=1' );
	$params   = array();

	if ( '' !== $brand ) {
		$where[]  = 'brand = %s';
		$params[] = $brand;
	}
	if ( '' !== $search ) {
		$like     = '%' . $wpdb->esc_like( $search ) . '%';
		$key_like = '%' . $wpdb->esc_like( os_cross_number_key( $search ) ) . '%';
		$where[]  = '(number LIKE %s OR number_key LIKE %s)';
		$params[] = $like;
		$params[] = $key_like;
	}

	$where_sql = implode( ' AND ', $where );
	$count_sql = "SELECT COUNT(*) FROM {$table} WHERE {$where_sql}";
	$total     = (int) ( $params ? $wpdb->get_var( $wpdb->prepare( $count_sql, $params ) ) : $wpdb->get_var( $count_sql ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared

	$list_sql  = "SELECT id, product_id, brand, number, verified FROM {$table} WHERE {$where_sql} ORDER BY brand, number, product_id LIMIT %d OFFSET %d";
	$list_args = array_merge( $params, array( $per_page, $offset ) );
	$rows      = $wpdb->get_results( $wpdb->prepare( $list_sql, $list_args ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
	$brands    = $wpdb->get_col( "SELECT DISTINCT brand FROM {$table} WHERE brand <> '' ORDER BY brand" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	$pages     = max( 1, (int) ceil( $total / $per_page ) );
	$base      = add_query_arg(
		array_filter(
			array(
				'page'  => 'os-crosses-list',
				'brand' => $brand,
				's'     => $search,
			)
		),
		admin_url( 'admin.php' )
	);
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Аналоги и замены', 'os' ); ?></h1>
		<p><?php esc_html_e( 'Все аналоги и замены. Оригинал определяется по OEM товара, отдельного флага в базе нет.', 'os' ); ?></p>
		<p><?php echo esc_html( sprintf( __( 'Найдено записей: %d', 'os' ), $total ) ); ?></p>

		<form method="get" style="margin:12px 0 16px;display:flex;flex-wrap:wrap;gap:12px;align-items:flex-end;">
			<input type="hidden" name="page" value="os-crosses-list">
			<p style="margin:0;">
				<label for="os-crosses-brand"><strong><?php esc_html_e( 'Бренд', 'os' ); ?></strong></label><br>
				<select id="os-crosses-brand" name="brand">
					<option value=""><?php esc_html_e( 'Все бренды', 'os' ); ?></option>
					<?php foreach ( $brands as $brand_name ) : ?>
						<option value="<?php echo esc_attr( $brand_name ); ?>" <?php selected( $brand, $brand_name ); ?>><?php echo esc_html( $brand_name ); ?></option>
					<?php endforeach; ?>
				</select>
			</p>
			<p style="margin:0;">
				<label for="os-crosses-search"><strong><?php esc_html_e( 'Номер', 'os' ); ?></strong></label><br>
				<input type="search" id="os-crosses-search" name="s" value="<?php echo esc_attr( $search ); ?>" placeholder="<?php esc_attr_e( 'Поиск по номеру', 'os' ); ?>" style="min-width:220px;">
			</p>
			<p style="margin:0;">
				<?php submit_button( __( 'Найти', 'os' ), 'secondary', '', false ); ?>
				<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=os-crosses-list' ) ); ?>"><?php esc_html_e( 'Сбросить', 'os' ); ?></a>
			</p>
		</form>

		<table class="widefat striped">
			<thead>
				<tr>
					<th><?php esc_html_e( 'Товар', 'os' ); ?></th>
					<th><?php esc_html_e( 'Бренд товара', 'os' ); ?></th>
					<th><?php esc_html_e( 'Артикул', 'os' ); ?></th>
					<th><?php esc_html_e( 'OEM', 'os' ); ?></th>
					<th><?php esc_html_e( 'Аналоги и замены', 'os' ); ?></th>
					<th><?php esc_html_e( 'Проверено', 'os' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php if ( $rows ) : ?>
					<?php foreach ( $rows as $row ) : ?>
						<?php
						$product      = wc_get_product( (int) $row['product_id'] );
						$product_name = $product ? $product->get_name() : sprintf( __( 'Товар #%d', 'os' ), (int) $row['product_id'] );
						$edit_url     = $product ? get_edit_post_link( $product->get_id() ) : '';
						$oem          = $product ? os_product_oem( $product ) : '';
						$cross_orig   = $product ? os_cross_number_is_original( $product, $row['number'] ) : false;
						?>
						<tr>
							<td>
								<?php if ( $edit_url ) : ?>
									<a href="<?php echo esc_url( $edit_url ); ?>"><?php echo esc_html( $product_name ); ?></a>
								<?php else : ?>
									<?php echo esc_html( $product_name ); ?>
								<?php endif; ?>
								<?php
								if ( $product ) {
									echo ' ';
									echo os_original_badge_html( os_product_original_state( $product ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
								}
								?>
							</td>
							<td><?php echo $product ? esc_html( os_product_brand( $product ) ) : '—'; ?></td>
							<td><?php echo $product ? esc_html( $product->get_sku() ) : '—'; ?></td>
							<td>
								<?php echo $oem ? esc_html( $oem ) : '—'; ?>
							</td>
							<td>
								<?php echo esc_html( $row['brand'] . ' · ' . $row['number'] ); ?>
								<?php echo os_original_badge_html( $cross_orig ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							</td>
							<td><?php echo ! empty( $row['verified'] ) ? esc_html__( 'Да', 'os' ) : esc_html__( 'Нет', 'os' ); ?></td>
						</tr>
					<?php endforeach; ?>
				<?php else : ?>
					<tr>
						<td colspan="6"><?php esc_html_e( 'Аналоги и замены не найдены.', 'os' ); ?></td>
					</tr>
				<?php endif; ?>
			</tbody>
		</table>

		<?php if ( $pages > 1 ) : ?>
			<div class="tablenav">
				<div class="tablenav-pages">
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
		<style>
			.os-origin-badge {
				display: inline-flex;
				align-items: center;
				min-height: 22px;
				padding: 0 8px;
				border-radius: 999px;
				font-size: 12px;
				font-weight: 600;
			}
			.os-origin-badge.is-original { background: #edfaef; color: #007017; }
			.os-origin-badge.is-aftermarket { background: #f0f0f1; color: #50575e; }
		</style>
	</div>
	<?php
}
