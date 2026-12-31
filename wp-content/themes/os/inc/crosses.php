<?php
/**
 * Кроссы товара: номера других брендов на ту же деталь.
 *
 * Оригинал в базе не хранится: эталон — OEM-номер.
 *
 * @package Os
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'OS_CROSSES_DB_VERSION', '1' );

/**
 * Имя таблицы кроссов.
 *
 * @return string
 */
function os_crosses_table() {
	global $wpdb;
	return $wpdb->prefix . 'os_product_crosses';
}

/**
 * Создаёт таблицу кроссов.
 */
function os_crosses_install_table() {
	global $wpdb;

	require_once ABSPATH . 'wp-admin/includes/upgrade.php';

	$table   = os_crosses_table();
	$charset = $wpdb->get_charset_collate();
	$sql     = "CREATE TABLE {$table} (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		product_id bigint(20) unsigned NOT NULL,
		brand varchar(191) NOT NULL DEFAULT '',
		number varchar(191) NOT NULL DEFAULT '',
		number_key varchar(191) NOT NULL DEFAULT '',
		verified tinyint(1) unsigned NOT NULL DEFAULT 0,
		PRIMARY KEY  (id),
		UNIQUE KEY product_cross (product_id, brand, number_key),
		KEY product_id (product_id),
		KEY brand (brand),
		KEY number_key (number_key)
	) {$charset};";

	dbDelta( $sql );
	update_option( 'os_crosses_db_version', OS_CROSSES_DB_VERSION );
}
add_action( 'after_setup_theme', 'os_crosses_maybe_install_table' );

/**
 * Ставит таблицу при первой загрузке темы или смене схемы.
 */
function os_crosses_maybe_install_table() {
	if ( get_option( 'os_crosses_db_version' ) !== OS_CROSSES_DB_VERSION ) {
		os_crosses_install_table();
	}
}

/**
 * Нормализует номер детали для сравнения.
 *
 * @param string $number Номер.
 * @return string
 */
function os_cross_number_key( $number ) {
	$number = strtoupper( trim( (string) $number ) );
	$number = preg_replace( '/[\s\-_.\/]+/', '', $number );
	return is_string( $number ) ? $number : '';
}

/**
 * Нормализует бренд для сравнения.
 *
 * @param string $brand Бренд.
 * @return string
 */
function os_cross_brand_key( $brand ) {
	$brand = trim( (string) $brand );
	if ( function_exists( 'mb_strtolower' ) ) {
		return mb_strtolower( $brand, 'UTF-8' );
	}
	return strtolower( $brand );
}

/**
 * Артикул товара без ведущего бренда, если бренд уже есть в SKU.
 *
 * @param WC_Product $product Товар.
 * @return string
 */
function os_product_article_number( $product ) {
	if ( ! $product instanceof WC_Product ) {
		return '';
	}

	$sku   = trim( (string) $product->get_sku() );
	$brand = trim( (string) os_product_brand( $product ) );
	if ( '' === $sku ) {
		return '';
	}
	if ( '' === $brand ) {
		return $sku;
	}

	$sku_key   = os_cross_number_key( $sku );
	$brand_key = os_cross_number_key( $brand );
	if ( $brand_key && 0 === strpos( $sku_key, $brand_key ) && strlen( $sku_key ) > strlen( $brand_key ) ) {
		$pattern = '/^' . preg_quote( $brand, '/' ) . '[\s\-_.]*/iu';
		$cut     = preg_replace( $pattern, '', $sku );
		if ( is_string( $cut ) && '' !== trim( $cut ) ) {
			return trim( $cut );
		}
	}

	return $sku;
}

/**
 * Товар оригинальный, если его артикул совпадает с OEM.
 *
 * @param WC_Product|int $product Товар или ID.
 * @return bool
 */
function os_product_is_original( $product ) {
	$product = $product instanceof WC_Product ? $product : wc_get_product( $product );
	if ( ! $product instanceof WC_Product ) {
		return false;
	}

	$oem = os_cross_number_key( os_product_oem( $product ) );
	if ( '' === $oem ) {
		return false;
	}

	$sku     = os_cross_number_key( $product->get_sku() );
	$article = os_cross_number_key( os_product_article_number( $product ) );

	return ( '' !== $sku && $sku === $oem ) || ( '' !== $article && $article === $oem );
}

/**
 * Номер кросса совпадает с OEM текущего товара.
 *
 * @param WC_Product|int $product Товар или ID.
 * @param string         $number  Номер кросса.
 * @return bool
 */
function os_cross_number_is_original( $product, $number ) {
	$product = $product instanceof WC_Product ? $product : wc_get_product( $product );
	if ( ! $product instanceof WC_Product ) {
		return false;
	}

	$oem = os_cross_number_key( os_product_oem( $product ) );
	$key = os_cross_number_key( $number );

	return '' !== $oem && '' !== $key && $oem === $key;
}

/**
 * HTML бейджа оригинала. Пусто, если статус неизвестен.
 *
 * @param bool|null $is_original true оригинал, false нет, null скрыть.
 * @return string
 */
function os_original_badge_html( $is_original ) {
	if ( null === $is_original ) {
		return '';
	}

	if ( $is_original ) {
		return '<span class="os-origin-badge is-original">' . esc_html__( 'Оригинал', 'os' ) . '</span>';
	}

	return '<span class="os-origin-badge is-aftermarket">' . esc_html__( 'Не оригинал', 'os' ) . '</span>';
}

/**
 * Статус оригинала для бейджа: null, если OEM нет.
 *
 * @param WC_Product $product Товар.
 * @return bool|null
 */
function os_product_original_state( $product ) {
	if ( ! $product instanceof WC_Product || '' === os_product_oem( $product ) ) {
		return null;
	}

	return os_product_is_original( $product );
}

/**
 * Ищет товар каталога по бренду и номеру кросса.
 *
 * @param string $brand  Бренд кросса.
 * @param string $number Номер кросса.
 * @return WC_Product|null
 */
function os_cross_find_product( $brand, $number ) {
	$brand  = trim( (string) $brand );
	$number = trim( (string) $number );
	$key    = os_cross_number_key( $number );
	if ( '' === $key ) {
		return null;
	}

	$candidates = array();
	$sku_id     = wc_get_product_id_by_sku( $number );
	if ( $sku_id ) {
		$candidates[] = (int) $sku_id;
	}
	if ( $brand ) {
		$prefixed = wc_get_product_id_by_sku( $brand . ' ' . $number );
		if ( $prefixed ) {
			$candidates[] = (int) $prefixed;
		}
	}

	global $wpdb;
	$like_rows = $wpdb->get_col(
		$wpdb->prepare(
			"SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_sku' AND meta_value <> '' AND REPLACE(REPLACE(REPLACE(REPLACE(UPPER(meta_value), ' ', ''), '-', ''), '_', ''), '.', '') LIKE %s LIMIT 20",
			'%' . $wpdb->esc_like( $key )
		)
	);
	foreach ( $like_rows as $found_id ) {
		$candidates[] = (int) $found_id;
	}

	$brand_key = os_cross_brand_key( $brand );
	foreach ( array_unique( $candidates ) as $product_id ) {
		$product = wc_get_product( $product_id );
		if ( ! $product instanceof WC_Product ) {
			continue;
		}
		$sku_key     = os_cross_number_key( $product->get_sku() );
		$article_key = os_cross_number_key( os_product_article_number( $product ) );
		if ( $sku_key !== $key && $article_key !== $key && substr( $sku_key, -strlen( $key ) ) !== $key ) {
			continue;
		}
		if ( $brand_key && os_cross_brand_key( os_product_brand( $product ) ) !== $brand_key ) {
			continue;
		}
		return $product;
	}

	return null;
}

/**
 * Строки кроссов, записанные у товара.
 *
 * @param int $product_id ID товара.
 * @return array<int, array<string, mixed>>
 */
function os_crosses_stored_rows( $product_id ) {
	global $wpdb;

	os_crosses_maybe_install_table();

	$product_id = (int) $product_id;
	if ( ! $product_id ) {
		return array();
	}

	$table = os_crosses_table();
	$rows  = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT id, product_id, brand, number, number_key, verified FROM {$table} WHERE product_id = %d ORDER BY brand, number",
			$product_id
		),
		ARRAY_A
	); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared

	return is_array( $rows ) ? $rows : array();
}

/**
 * Кроссы товара: свои строки плюс обратные ссылки других товаров.
 *
 * @param WC_Product|int $product Товар или ID.
 * @return array<int, array<string, mixed>>
 */
function os_product_crosses( $product ) {
	$product = $product instanceof WC_Product ? $product : wc_get_product( $product );
	if ( ! $product instanceof WC_Product ) {
		return array();
	}

	$product_id = $product->get_id();
	$merged     = array();

	foreach ( os_crosses_stored_rows( $product_id ) as $row ) {
		$key            = os_cross_brand_key( $row['brand'] ) . '|' . $row['number_key'];
		$merged[ $key ] = array(
			'id'         => (int) $row['id'],
			'brand'      => (string) $row['brand'],
			'number'     => (string) $row['number'],
			'number_key' => (string) $row['number_key'],
			'verified'   => ! empty( $row['verified'] ),
			'source'     => 'stored',
		);
	}

	$brand   = os_product_brand( $product );
	$article = os_product_article_number( $product );
	$sku     = (string) $product->get_sku();
	$keys    = array_values( array_unique( array_filter( array( os_cross_number_key( $article ), os_cross_number_key( $sku ) ) ) ) );

	if ( $brand && $keys ) {
		global $wpdb;
		$table        = os_crosses_table();
		$placeholders = implode( ',', array_fill( 0, count( $keys ), '%s' ) );
		$params       = array_merge( array( $brand ), $keys, array( $product_id ) );
		$reverse      = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT product_id, verified FROM {$table} WHERE brand = %s AND number_key IN ({$placeholders}) AND product_id <> %d", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare
				$params
			),
			ARRAY_A
		);

		foreach ( $reverse as $rev ) {
			$other = wc_get_product( (int) $rev['product_id'] );
			if ( ! $other instanceof WC_Product ) {
				continue;
			}
			$other_brand  = os_product_brand( $other );
			$other_number = os_product_article_number( $other );
			if ( '' === $other_brand || '' === $other_number ) {
				continue;
			}
			$key = os_cross_brand_key( $other_brand ) . '|' . os_cross_number_key( $other_number );
			if ( isset( $merged[ $key ] ) ) {
				continue;
			}
			$merged[ $key ] = array(
				'id'         => 0,
				'brand'      => $other_brand,
				'number'     => $other_number,
				'number_key' => os_cross_number_key( $other_number ),
				'verified'   => ! empty( $rev['verified'] ),
				'source'     => 'reverse',
			);
		}
	}

	$rows = array_values( $merged );
	usort(
		$rows,
		static function ( $left, $right ) {
			$brand_cmp = strcasecmp( (string) $left['brand'], (string) $right['brand'] );
			if ( 0 !== $brand_cmp ) {
				return $brand_cmp;
			}
			return strcasecmp( (string) $left['number'], (string) $right['number'] );
		}
	);

	return $rows;
}

/**
 * Карточки кроссов для витрины: номер и товар каталога, если он найден.
 *
 * @param WC_Product $product Товар.
 * @param int        $limit   Сколько вернуть, 0 — все.
 * @param int        $offset  Смещение.
 * @return array<int, array<string, mixed>>
 */
function os_product_cross_items( $product, $limit = 0, $offset = 0 ) {
	$rows = os_product_crosses( $product );
	if ( $limit > 0 ) {
		$rows = array_slice( $rows, max( 0, (int) $offset ), (int) $limit );
	}

	$items = array();
	foreach ( $rows as $row ) {
		$match   = os_cross_find_product( $row['brand'], $row['number'] );
		$items[] = array(
			'brand'    => $row['brand'],
			'number'   => $row['number'],
			'verified' => ! empty( $row['verified'] ),
			'product'  => $match,
			'original' => os_cross_number_is_original( $product, $row['number'] ) || ( $match && os_product_is_original( $match ) ),
		);
	}

	return $items;
}

/**
 * Сколько кроссов показывать на карточке сразу.
 *
 * @return int
 */
function os_cross_preview_limit() {
	return 8;
}

/**
 * Потолок одной AJAX-порции кроссов.
 *
 * @return int
 */
function os_cross_ajax_limit() {
	return 24;
}

/**
 * Записывает кроссы товара и синхронизирует обратные связи.
 *
 * @param int                              $product_id ID товара.
 * @param array<int, array<string, mixed>> $rows       Строки brand, number, verified.
 */
function os_crosses_save_product_rows( $product_id, $rows ) {
	global $wpdb;

	os_crosses_maybe_install_table();

	$product_id = (int) $product_id;
	$product    = wc_get_product( $product_id );
	if ( ! $product instanceof WC_Product ) {
		return;
	}

	$table    = os_crosses_table();
	$previous = os_crosses_stored_rows( $product_id );
	$clean    = array();
	$seen     = array();
	$self_key = os_cross_brand_key( os_product_brand( $product ) ) . '|' . os_cross_number_key( os_product_article_number( $product ) );

	foreach ( $rows as $row ) {
		$brand  = isset( $row['brand'] ) ? sanitize_text_field( (string) $row['brand'] ) : '';
		$number = isset( $row['number'] ) ? sanitize_text_field( (string) $row['number'] ) : '';
		$key    = os_cross_number_key( $number );
		if ( '' === $brand || '' === $key ) {
			continue;
		}
		$pair = os_cross_brand_key( $brand ) . '|' . $key;
		if ( $pair === $self_key || isset( $seen[ $pair ] ) ) {
			continue;
		}
		$seen[ $pair ] = true;
		$clean[]       = array(
			'brand'      => $brand,
			'number'     => $number,
			'number_key' => $key,
			'verified'   => empty( $row['verified'] ) ? 0 : 1,
		);
	}

	$wpdb->delete( $table, array( 'product_id' => $product_id ), array( '%d' ) );

	foreach ( $clean as $row ) {
		$wpdb->insert(
			$table,
			array(
				'product_id' => $product_id,
				'brand'      => $row['brand'],
				'number'     => $row['number'],
				'number_key' => $row['number_key'],
				'verified'   => $row['verified'],
			),
			array( '%d', '%s', '%s', '%s', '%d' )
		);
	}

	os_crosses_sync_reverse_rows( $product, $previous, $clean );
	os_bump_catalog_cache();
}

/**
 * Пишет обратный кросс на найденный товар и снимает удалённые связи.
 *
 * @param WC_Product                       $product  Товар.
 * @param array<int, array<string, mixed>> $previous Прежние строки.
 * @param array<int, array<string, mixed>> $current  Новые строки.
 */
function os_crosses_sync_reverse_rows( $product, $previous, $current ) {
	global $wpdb;

	$table      = os_crosses_table();
	$self_brand = os_product_brand( $product );
	$self_num   = os_product_article_number( $product );
	$self_key   = os_cross_number_key( $self_num );
	if ( '' === $self_brand || '' === $self_key ) {
		return;
	}

	$current_pairs = array();
	foreach ( $current as $row ) {
		$current_pairs[ os_cross_brand_key( $row['brand'] ) . '|' . $row['number_key'] ] = $row;
		$other = os_cross_find_product( $row['brand'], $row['number'] );
		if ( ! $other instanceof WC_Product || $other->get_id() === $product->get_id() ) {
			continue;
		}
		$exists = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT id FROM {$table} WHERE product_id = %d AND brand = %s AND number_key = %s",
				$other->get_id(),
				$self_brand,
				$self_key
			)
		); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		if ( $exists ) {
			$wpdb->update(
				$table,
				array( 'verified' => (int) $row['verified'] ),
				array( 'id' => $exists ),
				array( '%d' ),
				array( '%d' )
			);
			continue;
		}
		$wpdb->insert(
			$table,
			array(
				'product_id' => $other->get_id(),
				'brand'      => $self_brand,
				'number'     => $self_num,
				'number_key' => $self_key,
				'verified'   => (int) $row['verified'],
			),
			array( '%d', '%s', '%s', '%s', '%d' )
		);
	}

	foreach ( $previous as $old ) {
		$pair = os_cross_brand_key( $old['brand'] ) . '|' . $old['number_key'];
		if ( isset( $current_pairs[ $pair ] ) ) {
			continue;
		}
		$other = os_cross_find_product( $old['brand'], $old['number'] );
		if ( ! $other instanceof WC_Product ) {
			continue;
		}
		$wpdb->delete(
			$table,
			array(
				'product_id' => $other->get_id(),
				'brand'      => $self_brand,
				'number_key' => $self_key,
			),
			array( '%d', '%s', '%s' )
		);
	}
}

/**
 * Удаляет кроссы товара и ссылки на его номер.
 *
 * @param int $post_id ID записи.
 */
function os_crosses_delete_product( $post_id ) {
	if ( 'product' !== get_post_type( $post_id ) ) {
		return;
	}

	global $wpdb;
	os_crosses_maybe_install_table();

	$product = wc_get_product( $post_id );
	$table   = os_crosses_table();
	$wpdb->delete( $table, array( 'product_id' => (int) $post_id ), array( '%d' ) );

	if ( $product instanceof WC_Product ) {
		$brand = os_product_brand( $product );
		$key   = os_cross_number_key( os_product_article_number( $product ) );
		if ( $brand && $key ) {
			$wpdb->delete(
				$table,
				array(
					'brand'      => $brand,
					'number_key' => $key,
				),
				array( '%s', '%s' )
			);
		}
	}
}
add_action( 'before_delete_post', 'os_crosses_delete_product' );

/**
 * HTML строки кросса на карточке товара.
 *
 * @param array<string, mixed> $item Кросс и найденный товар.
 * @return string
 */
function os_cross_card_html( $item ) {
	$brand    = isset( $item['brand'] ) ? (string) $item['brand'] : '';
	$number   = isset( $item['number'] ) ? (string) $item['number'] : '';
	$product  = isset( $item['product'] ) && $item['product'] instanceof WC_Product ? $item['product'] : null;
	$original = ! empty( $item['original'] );
	$badge    = os_original_badge_html( $original );

	ob_start();
	if ( $product ) {
		$url   = $product->get_permalink();
		$sku   = $product->get_sku() ? $product->get_sku() : (string) $product->get_id();
		$oem   = os_product_oem( $product );
		$stock = $product->is_in_stock();
		$buy   = $product->is_purchasable() && $stock;
		?>
		<article class="part-row" data-analog data-analog-volume="<?php echo esc_attr( os_product_volume_slug( $product ) ); ?>" data-analog-brand="<?php echo esc_attr( os_product_brand( $product ) ); ?>">
			<a class="part-row__photo" href="<?php echo esc_url( $url ); ?>">
				<img src="<?php echo esc_url( os_product_image_url( $product ) ); ?>" alt="<?php echo esc_attr( $product->get_name() ); ?>" width="160" height="120" loading="lazy">
			</a>
			<div class="part-row__info">
				<p class="part-row__brand">
					<?php echo esc_html( $brand . ' · ' . $number ); ?>
					<?php echo $badge; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</p>
				<h2><a href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $product->get_name() ); ?></a></h2>
				<p class="part-row__sku">
					<?php echo esc_html( os_product_brand( $product ) . ' · ' . $sku ); ?>
					<?php if ( $oem ) : ?>
						· OEM <?php echo esc_html( $oem ); ?>
					<?php endif; ?>
				</p>
			</div>
			<div class="part-row__meta">
				<?php if ( ! os_price_is_empty( $product->get_price() ) ) : ?>
					<p class="part-row__stock <?php echo $stock ? 'is-ok' : 'is-wait'; ?>"><?php echo esc_html( os_product_stock_label( $product ) ); ?></p>
					<p class="part-row__eta"><?php echo esc_html( os_product_eta_label( $product ) ); ?></p>
				<?php endif; ?>
			</div>
			<div class="part-row__buy">
				<strong><?php echo wp_kses_post( os_format_price_html( $product->get_price() ) ); ?></strong>
				<?php echo os_cart_control_html( $product, __( 'В корзину', 'os' ), $buy ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</div>
		</article>
		<?php
		return (string) ob_get_clean();
	}
	?>
	<article class="part-row part-row--cross" data-analog>
		<div class="part-row__info">
			<p class="part-row__brand">
				<?php echo esc_html( $brand . ' · ' . $number ); ?>
				<?php echo $badge; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</p>
			<h2><?php echo esc_html( $brand . ' ' . $number ); ?></h2>
			<p class="part-row__sku"><?php esc_html_e( 'Этого номера нет в каталоге.', 'os' ); ?></p>
		</div>
	</article>
	<?php
	return (string) ob_get_clean();
}

/**
 * AJAX: порция кроссов для карточки товара.
 */
function os_ajax_product_crosses() {
	check_ajax_referer( 'os_product_crosses', 'nonce' );

	$product_id = isset( $_POST['product_id'] ) ? absint( wp_unslash( $_POST['product_id'] ) ) : 0;
	$product    = $product_id ? wc_get_product( $product_id ) : null;
	if ( ! $product instanceof WC_Product || 'publish' !== $product->get_status() ) {
		wp_send_json_error( array( 'message' => __( 'Товар не найден', 'os' ) ), 404 );
	}

	$offset = isset( $_POST['offset'] ) ? absint( wp_unslash( $_POST['offset'] ) ) : 0;
	$limit  = isset( $_POST['limit'] ) ? absint( wp_unslash( $_POST['limit'] ) ) : os_cross_ajax_limit();
	$limit  = max( 1, min( os_cross_ajax_limit(), $limit ) );
	$total  = count( os_product_crosses( $product ) );
	$items  = os_product_cross_items( $product, $limit, $offset );
	$html   = '';
	foreach ( $items as $item ) {
		$html .= os_cross_card_html( $item );
	}

	$shown = min( $total, $offset + count( $items ) );
	wp_send_json_success(
		array(
			'html'     => $html,
			'total'    => $total,
			'offset'   => $offset,
			'shown'    => $shown,
			'has_more' => $shown < $total,
		)
	);
}
add_action( 'wp_ajax_os_product_crosses', 'os_ajax_product_crosses' );
add_action( 'wp_ajax_nopriv_os_product_crosses', 'os_ajax_product_crosses' );
