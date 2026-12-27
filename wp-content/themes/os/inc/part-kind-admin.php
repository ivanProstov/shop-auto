<?php
/**
 * Справочник типов деталей и поле типа на карточке товара.
 *
 * @package Os
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Похоже ли значение на процентную запись UTF-8.
 *
 * @param string $value Строка.
 * @return bool
 */
function os_part_kind_is_encoded( $value ) {
	return (bool) preg_match( '/%[0-9a-f]{2}/i', (string) $value );
}

/**
 * Человекочитаемая подпись типа детали.
 *
 * @param string $code Код типа.
 * @return string
 */
function os_part_kind_human_label( $code ) {
	$code = sanitize_title( (string) $code );
	if ( '' === $code ) {
		return '';
	}

	$defaults = os_part_kind_default_choices();
	if ( isset( $defaults[ $code ] ) ) {
		return $defaults[ $code ];
	}

	$term = get_term_by( 'slug', $code, 'product_cat' );
	if ( $term && ! is_wp_error( $term ) && '' !== (string) $term->name ) {
		return (string) $term->name;
	}

	$decoded = rawurldecode( $code );
	$decoded = str_replace( '-', ' ', $decoded );

	return $decoded;
}

/**
 * Код типа для показа в админке: процентную запись раскрываем в кириллицу.
 *
 * @param string $code Код типа.
 * @return string
 */
function os_part_kind_display_code( $code ) {
	$code = (string) $code;
	return os_part_kind_is_encoded( $code ) ? rawurldecode( $code ) : $code;
}

/**
 * Стартовый список типов, пока справочник ещё не сохранён.
 *
 * @return array<string, string>
 */
function os_part_kind_default_choices() {
	return array(
		'filter-oil'       => __( 'Фильтр масляный', 'os' ),
		'filter-air'       => __( 'Фильтр воздушный', 'os' ),
		'filter-cabin'     => __( 'Фильтр салонный', 'os' ),
		'filter-kit'       => __( 'Комплект фильтров', 'os' ),
		'spark-plug'       => __( 'Свечи зажигания', 'os' ),
		'belt'             => __( 'Ремень', 'os' ),
		'pads-front'       => __( 'Колодки передние', 'os' ),
		'pads-rear'        => __( 'Колодки задние', 'os' ),
		'pads'             => __( 'Колодки', 'os' ),
		'oil-engine'       => __( 'Масло моторное', 'os' ),
		'oil-transmission' => __( 'Масло трансмиссионное', 'os' ),
		'shock'            => __( 'Амортизатор', 'os' ),
		'battery'          => __( 'Аккумулятор', 'os' ),
		'electric'         => __( 'Электрика', 'os' ),
		'kit'              => __( 'Комплект', 'os' ),
	);
}

/**
 * Коды типов, которые уже стоят у товаров.
 *
 * @return array<int, string>
 */
function os_part_kind_stored_codes() {
	global $wpdb;

	$values = $wpdb->get_col( "SELECT DISTINCT meta_value FROM {$wpdb->postmeta} WHERE meta_key = '_os_part_kind' AND meta_value <> ''" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	$codes  = array();
	foreach ( (array) $values as $value ) {
		$kind = sanitize_title( (string) $value );
		if ( '' !== $kind ) {
			$codes[] = $kind;
		}
	}

	return array_values( array_unique( $codes ) );
}

/**
 * Нормализует справочник: код => подпись.
 *
 * @param mixed $raw Сырое значение опции.
 * @return array<string, string>
 */
function os_part_kind_normalize_catalog( $raw ) {
	$catalog = array();
	if ( ! is_array( $raw ) ) {
		return $catalog;
	}

	foreach ( $raw as $code => $label ) {
		$code  = sanitize_title( (string) $code );
		$label = trim( sanitize_text_field( (string) $label ) );
		if ( '' === $code ) {
			continue;
		}
		$catalog[ $code ] = '' !== $label ? $label : $code;
	}

	return $catalog;
}

/**
 * Сохраняет справочник типов.
 *
 * @param array<string, string> $catalog Справочник.
 */
function os_part_kind_save_catalog( $catalog ) {
	update_option( 'os_part_kinds', os_part_kind_normalize_catalog( $catalog ), false );
}

/**
 * Справочник типов деталей.
 *
 * @return array<string, string>
 */
function os_part_kind_catalog() {
	$stored  = get_option( 'os_part_kinds', null );
	$catalog = null === $stored ? os_part_kind_default_choices() : os_part_kind_normalize_catalog( $stored );
	$changed = null === $stored;

	foreach ( os_part_kind_stored_codes() as $code ) {
		$label = isset( $catalog[ $code ] ) ? (string) $catalog[ $code ] : '';
		if ( '' === $label || $label === $code || os_part_kind_is_encoded( $label ) ) {
			$catalog[ $code ] = os_part_kind_human_label( $code );
			$changed          = true;
		}
	}

	if ( $changed ) {
		os_part_kind_save_catalog( $catalog );
	}

	return $catalog;
}

/**
 * Типы детали для списка в карточке товара.
 *
 * @return array<string, string>
 */
function os_part_kind_choices() {
	return os_part_kind_catalog();
}

/**
 * Сколько товаров используют код типа.
 *
 * @param string $code Код типа.
 * @return int
 */
function os_part_kind_product_count( $code ) {
	$code = sanitize_title( (string) $code );
	if ( '' === $code ) {
		return 0;
	}

	$counts = os_part_kind_product_counts();

	return isset( $counts[ $code ] ) ? (int) $counts[ $code ] : 0;
}

/**
 * Сколько товаров у каждого кода типа.
 *
 * @return array<string, int>
 */
function os_part_kind_product_counts() {
	static $counts = null;
	if ( null !== $counts ) {
		return $counts;
	}

	global $wpdb;
	$rows   = $wpdb->get_results( "SELECT meta_value, COUNT(*) AS total FROM {$wpdb->postmeta} WHERE meta_key = '_os_part_kind' GROUP BY meta_value" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	$counts = array();
	foreach ( (array) $rows as $row ) {
		$code = sanitize_title( (string) $row->meta_value );
		if ( '' === $code ) {
			continue;
		}
		$counts[ $code ] = isset( $counts[ $code ] ) ? $counts[ $code ] + (int) $row->total : (int) $row->total;
	}

	return $counts;
}

/**
 * Меняет код типа у всех товаров.
 *
 * @param string $from Старый код.
 * @param string $to   Новый код.
 * @return int Сколько товаров обновлено.
 */
function os_part_kind_replace_code( $from, $to ) {
	global $wpdb;

	$from = sanitize_title( (string) $from );
	$to   = sanitize_title( (string) $to );
	if ( '' === $from || '' === $to || $from === $to ) {
		return 0;
	}

	$from_decoded = rawurldecode( $from );
	$updated      = $wpdb->query(
		$wpdb->prepare(
			"UPDATE {$wpdb->postmeta} SET meta_value = %s WHERE meta_key = '_os_part_kind' AND (meta_value = %s OR meta_value = %s)",
			$to,
			$from,
			$from_decoded
		)
	);

	return false === $updated ? 0 : (int) $updated;
}

/**
 * Пункт меню в WooCommerce.
 */
function os_part_kind_admin_menu() {
	add_submenu_page(
		'woocommerce',
		__( 'Типы деталей', 'os' ),
		__( 'Типы деталей', 'os' ),
		'manage_woocommerce',
		'os-part-kinds',
		'os_part_kind_admin_page'
	);
}
add_action( 'admin_menu', 'os_part_kind_admin_menu' );

/**
 * Обрабатывает добавление, переименование и удаление типа.
 *
 * @return string Сообщение для страницы.
 */
function os_part_kind_handle_admin_post() {
	if ( empty( $_POST['os_part_kind_admin_action'] ) ) {
		return '';
	}

	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		return __( 'Недостаточно прав.', 'os' );
	}

	check_admin_referer( 'os_part_kind_admin', 'os_part_kind_admin_nonce' );

	$action  = sanitize_key( wp_unslash( $_POST['os_part_kind_admin_action'] ) );
	$catalog = os_part_kind_catalog();

	if ( 'add' === $action ) {
		$code  = isset( $_POST['os_part_kind_code'] ) ? sanitize_title( wp_unslash( $_POST['os_part_kind_code'] ) ) : '';
		$label = isset( $_POST['os_part_kind_label'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['os_part_kind_label'] ) ) ) : '';
		if ( '' === $code || '' === $label ) {
			return __( 'Укажите код и подпись нового типа.', 'os' );
		}
		if ( isset( $catalog[ $code ] ) ) {
			return __( 'Тип с таким кодом уже есть.', 'os' );
		}
		$catalog[ $code ] = $label;
		os_part_kind_save_catalog( $catalog );
		return __( 'Тип добавлен.', 'os' );
	}

	if ( 'rename' === $action ) {
		$old   = isset( $_POST['os_part_kind_old'] ) ? sanitize_title( wp_unslash( $_POST['os_part_kind_old'] ) ) : '';
		$code  = isset( $_POST['os_part_kind_code'] ) ? sanitize_title( wp_unslash( $_POST['os_part_kind_code'] ) ) : '';
		$label = isset( $_POST['os_part_kind_label'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['os_part_kind_label'] ) ) ) : '';
		if ( '' === $old || ! isset( $catalog[ $old ] ) ) {
			return __( 'Тип для переименования не найден.', 'os' );
		}
		if ( '' === $code || '' === $label ) {
			return __( 'Укажите новый код и подпись.', 'os' );
		}
		if ( $code !== $old && isset( $catalog[ $code ] ) ) {
			return __( 'Тип с таким кодом уже есть.', 'os' );
		}

		unset( $catalog[ $old ] );
		$catalog[ $code ] = $label;
		os_part_kind_save_catalog( $catalog );

		$updated = 0;
		if ( $code !== $old ) {
			$updated = os_part_kind_replace_code( $old, $code );
		}

		return sprintf(
			/* translators: %d: number of products */
			__( 'Тип переименован. Код обновлён у товаров: %d.', 'os' ),
			$updated
		);
	}

	if ( 'delete' === $action ) {
		$code = isset( $_POST['os_part_kind_old'] ) ? sanitize_title( wp_unslash( $_POST['os_part_kind_old'] ) ) : '';
		if ( '' === $code || ! isset( $catalog[ $code ] ) ) {
			return __( 'Тип для удаления не найден.', 'os' );
		}
		$count = os_part_kind_product_count( $code );
		if ( $count > 0 ) {
			return sprintf(
				/* translators: %d: number of products */
				__( 'Тип нельзя удалить: он стоит у товаров, %d.', 'os' ),
				$count
			);
		}
		unset( $catalog[ $code ] );
		os_part_kind_save_catalog( $catalog );
		return __( 'Тип удалён.', 'os' );
	}

	return '';
}

/**
 * Страница справочника типов деталей.
 */
function os_part_kind_admin_page() {
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		wp_die( esc_html__( 'Недостаточно прав.', 'os' ) );
	}

	$message = os_part_kind_handle_admin_post();
	$catalog = os_part_kind_catalog();
	$edit    = isset( $_GET['edit'] ) ? sanitize_title( wp_unslash( $_GET['edit'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$page    = admin_url( 'admin.php?page=os-part-kinds' );
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Типы деталей', 'os' ); ?></h1>
		<p><?php esc_html_e( 'Справочник для поля «Тип детали» в карточке товара. При смене кода он обновляется у всех товаров с этим типом.', 'os' ); ?></p>
		<?php if ( '' !== $message ) : ?>
			<div class="notice notice-info is-dismissible"><p><?php echo esc_html( $message ); ?></p></div>
		<?php endif; ?>

		<h2><?php esc_html_e( 'Добавить тип', 'os' ); ?></h2>
		<form method="post" action="<?php echo esc_url( $page ); ?>" style="margin-bottom:24px;">
			<?php wp_nonce_field( 'os_part_kind_admin', 'os_part_kind_admin_nonce' ); ?>
			<input type="hidden" name="os_part_kind_admin_action" value="add">
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="os_part_kind_code"><?php esc_html_e( 'Код', 'os' ); ?></label></th>
					<td><input name="os_part_kind_code" id="os_part_kind_code" type="text" class="regular-text" placeholder="cabin-lamp" required></td>
				</tr>
				<tr>
					<th scope="row"><label for="os_part_kind_label"><?php esc_html_e( 'Подпись', 'os' ); ?></label></th>
					<td><input name="os_part_kind_label" id="os_part_kind_label" type="text" class="regular-text" placeholder="<?php esc_attr_e( 'Лампа салона', 'os' ); ?>" required></td>
				</tr>
			</table>
			<?php submit_button( __( 'Добавить', 'os' ), 'primary', 'submit', false ); ?>
		</form>

		<h2><?php esc_html_e( 'Существующие типы', 'os' ); ?></h2>
		<table class="widefat striped">
			<thead>
				<tr>
					<th><?php esc_html_e( 'Код', 'os' ); ?></th>
					<th><?php esc_html_e( 'Подпись', 'os' ); ?></th>
					<th><?php esc_html_e( 'Товаров', 'os' ); ?></th>
					<th><?php esc_html_e( 'Действия', 'os' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php if ( ! $catalog ) : ?>
					<tr><td colspan="4"><?php esc_html_e( 'Типов пока нет.', 'os' ); ?></td></tr>
				<?php endif; ?>
				<?php foreach ( $catalog as $code => $label ) : ?>
					<tr>
						<?php if ( $edit === $code ) : ?>
							<td colspan="4">
								<form method="post" action="<?php echo esc_url( $page ); ?>">
									<?php wp_nonce_field( 'os_part_kind_admin', 'os_part_kind_admin_nonce' ); ?>
									<input type="hidden" name="os_part_kind_admin_action" value="rename">
									<input type="hidden" name="os_part_kind_old" value="<?php echo esc_attr( $code ); ?>">
									<label>
										<?php esc_html_e( 'Код', 'os' ); ?>
										<input name="os_part_kind_code" type="text" value="<?php echo esc_attr( $code ); ?>" required>
									</label>
									<label>
										<?php esc_html_e( 'Подпись', 'os' ); ?>
										<input name="os_part_kind_label" type="text" value="<?php echo esc_attr( $label ); ?>" required>
									</label>
									<?php submit_button( __( 'Переименовать', 'os' ), 'primary', 'submit', false ); ?>
									<a class="button" href="<?php echo esc_url( $page ); ?>"><?php esc_html_e( 'Отмена', 'os' ); ?></a>
								</form>
							</td>
						<?php else : ?>
							<td><code><?php echo esc_html( os_part_kind_display_code( $code ) ); ?></code></td>
							<td><?php echo esc_html( $label ); ?></td>
							<td><?php echo esc_html( (string) os_part_kind_product_count( $code ) ); ?></td>
							<td>
								<a class="button" href="<?php echo esc_url( add_query_arg( 'edit', $code, $page ) ); ?>"><?php esc_html_e( 'Переименовать', 'os' ); ?></a>
								<form method="post" action="<?php echo esc_url( $page ); ?>" style="display:inline;" onsubmit="return confirm('<?php echo esc_js( __( 'Удалить этот тип?', 'os' ) ); ?>');">
									<?php wp_nonce_field( 'os_part_kind_admin', 'os_part_kind_admin_nonce' ); ?>
									<input type="hidden" name="os_part_kind_admin_action" value="delete">
									<input type="hidden" name="os_part_kind_old" value="<?php echo esc_attr( $code ); ?>">
									<?php submit_button( __( 'Удалить', 'os' ), 'delete', 'submit', false ); ?>
								</form>
							</td>
						<?php endif; ?>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	</div>
	<?php
}

/**
 * Поле типа детали в блоке основных данных товара.
 */
function os_part_kind_admin_field() {
	global $post;

	$product = $post ? wc_get_product( $post->ID ) : null;
	$current = $product instanceof WC_Product ? sanitize_title( (string) $product->get_meta( '_os_part_kind' ) ) : '';
	$choices = os_part_kind_choices();
	$options = array( '' => __( 'Не задан, определить по названию', 'os' ) );
	foreach ( $choices as $kind => $label ) {
		$shown            = '' !== $label ? $label : os_part_kind_human_label( $kind );
		$display_code     = os_part_kind_display_code( $kind );
		$options[ $kind ] = os_part_kind_is_encoded( $kind ) ? $shown : $shown . ' (' . $display_code . ')';
	}
	if ( '' !== $current && ! isset( $options[ $current ] ) ) {
		$options[ $current ] = os_part_kind_human_label( $current );
	}

	wp_nonce_field( 'os_part_kind_save', 'os_part_kind_nonce' );

	woocommerce_wp_select(
		array(
			'id'          => 'os_part_kind',
			'label'       => __( 'Тип детали', 'os' ),
			'value'       => $current,
			'options'     => $options,
			'desc_tip'    => true,
			'description' => __( 'Список берётся из справочника «Типы деталей». Используется при подборе аналогов.', 'os' ),
		)
	);
}
add_action( 'woocommerce_product_options_general_product_data', 'os_part_kind_admin_field' );

/**
 * Сохраняет тип детали в метаполе товара.
 *
 * @param int $product_id ID товара.
 */
function os_part_kind_admin_save( $product_id ) {
	if ( ! isset( $_POST['os_part_kind_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['os_part_kind_nonce'] ) ), 'os_part_kind_save' ) ) {
		return;
	}

	$kind    = isset( $_POST['os_part_kind'] ) ? sanitize_title( wp_unslash( $_POST['os_part_kind'] ) ) : '';
	$choices = os_part_kind_choices();

	if ( '' === $kind ) {
		delete_post_meta( $product_id, '_os_part_kind' );
		return;
	}

	if ( ! isset( $choices[ $kind ] ) && $kind !== sanitize_title( (string) get_post_meta( $product_id, '_os_part_kind', true ) ) ) {
		return;
	}

	update_post_meta( $product_id, '_os_part_kind', $kind );
}
add_action( 'woocommerce_process_product_meta', 'os_part_kind_admin_save' );
