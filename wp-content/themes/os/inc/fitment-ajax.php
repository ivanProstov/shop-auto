<?php
/**
 * AJAX-обработчики применяемости и аналогов на карточке товара.
 *
 * @package Os
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * AJAX: порция применяемости для карточки товара.
 */
function os_ajax_product_fitment() {
	check_ajax_referer( 'os_product_fitment', 'nonce' );

	$product_id = isset( $_POST['product_id'] ) ? absint( wp_unslash( $_POST['product_id'] ) ) : 0;
	$product    = $product_id ? wc_get_product( $product_id ) : null;
	if ( ! $product instanceof WC_Product || 'publish' !== $product->get_status() ) {
		wp_send_json_error( array( 'message' => __( 'Товар не найден', 'os' ) ), 404 );
	}

	$offset = isset( $_POST['offset'] ) ? absint( wp_unslash( $_POST['offset'] ) ) : 0;
	$limit  = isset( $_POST['limit'] ) ? absint( wp_unslash( $_POST['limit'] ) ) : os_fitment_preview_limit();
	$make   = isset( $_POST['make'] ) ? sanitize_title( wp_unslash( $_POST['make'] ) ) : '';
	$model  = isset( $_POST['model'] ) ? sanitize_title( wp_unslash( $_POST['model'] ) ) : '';
	$slice  = os_product_fitment_slice( $product, $offset, $limit, $make, $model );
	$shop   = os_shop_url();
	$html   = '';
	foreach ( $slice['rows'] as $row ) {
		$html .= os_fitment_row_html( $row, $shop );
	}

	$shown = min( $slice['total'], $offset + count( $slice['rows'] ) );
	wp_send_json_success(
		array(
			'html'     => $html,
			'total'    => $slice['total'],
			'offset'   => $offset,
			'shown'    => $shown,
			'has_more' => $shown < $slice['total'],
		)
	);
}
add_action( 'wp_ajax_os_product_fitment', 'os_ajax_product_fitment' );
add_action( 'wp_ajax_nopriv_os_product_fitment', 'os_ajax_product_fitment' );

/**
 * AJAX: порция аналогов для карточки товара.
 */
function os_ajax_product_analogs() {
	check_ajax_referer( 'os_product_analogs', 'nonce' );

	$product_id = isset( $_POST['product_id'] ) ? absint( wp_unslash( $_POST['product_id'] ) ) : 0;
	$product    = $product_id ? wc_get_product( $product_id ) : null;
	if ( ! $product instanceof WC_Product || 'publish' !== $product->get_status() ) {
		wp_send_json_error( array( 'message' => __( 'Товар не найден', 'os' ) ), 404 );
	}

	$offset = isset( $_POST['offset'] ) ? absint( wp_unslash( $_POST['offset'] ) ) : 0;
	$limit  = isset( $_POST['limit'] ) ? absint( wp_unslash( $_POST['limit'] ) ) : os_analog_ajax_limit();
	$limit  = max( 1, min( os_analog_ajax_limit(), $limit ) );
	$total  = count( os_product_analog_ids( $product ) );
	$rows   = os_product_analogs( $product, $limit, $offset );
	$html   = '';
	foreach ( $rows as $analog ) {
		$html .= os_analog_card_html( $analog );
	}

	$shown = min( $total, $offset + count( $rows ) );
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
add_action( 'wp_ajax_os_product_analogs', 'os_ajax_product_analogs' );
add_action( 'wp_ajax_nopriv_os_product_analogs', 'os_ajax_product_analogs' );

/**
 * AJAX: модели и поколения справочника для метабокса применяемости.
 */
function os_fitment_admin_lookup() {
	if ( ! current_user_can( 'edit_products' ) ) {
		wp_send_json_error( array( 'message' => 'forbidden' ), 403 );
	}
	check_ajax_referer( 'os_fitment_lookup', 'nonce' );

	global $wpdb;
	$table = os_vehicles_table();
	$type  = isset( $_GET['type'] ) ? sanitize_key( wp_unslash( $_GET['type'] ) ) : '';
	$brand = isset( $_GET['brand'] ) ? sanitize_text_field( wp_unslash( $_GET['brand'] ) ) : '';
	$model = isset( $_GET['model'] ) ? sanitize_text_field( wp_unslash( $_GET['model'] ) ) : '';

	if ( 'models' === $type && '' !== $brand ) {
		$models = $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT model FROM {$table} WHERE brand = %s ORDER BY model", $brand ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		wp_send_json_success( array_values( $models ) );
	}

	if ( 'generations' === $type && '' !== $brand && '' !== $model ) {
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT id, generation, year_start, year_end FROM {$table} WHERE brand = %s AND model = %s ORDER BY year_start, generation",
				$brand,
				$model
			),
			ARRAY_A
		); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$data = array();
		foreach ( $rows as $row ) {
			$data[] = array(
				'id'         => (int) $row['id'],
				'generation' => (string) $row['generation'],
				'year_start' => null === $row['year_start'] ? '' : (string) $row['year_start'],
				'year_end'   => null === $row['year_end'] ? '' : (string) $row['year_end'],
			);
		}
		wp_send_json_success( $data );
	}

	wp_send_json_success( array() );
}
add_action( 'wp_ajax_os_fitment_lookup', 'os_fitment_admin_lookup' );
