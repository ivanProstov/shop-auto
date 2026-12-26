<?php
/**
 * OEM как глобальный атрибут товара pa_oem.
 *
 * Витрина читает OEM только из pa_oem.
 * Метаполе _oem остаётся резервной копией после миграции.
 *
 * @package Os
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Создаёт глобальный атрибут OEM, если его ещё нет.
 */
function os_oem_ensure_attribute() {
	if ( ! function_exists( 'wc_create_attribute' ) || ! function_exists( 'wc_attribute_taxonomy_id_by_name' ) ) {
		return;
	}

	if ( ! wc_attribute_taxonomy_id_by_name( 'oem' ) ) {
		wc_create_attribute(
			array(
				'name'         => 'OEM',
				'slug'         => 'oem',
				'type'         => 'select',
				'order_by'     => 'name',
				'has_archives' => false,
			)
		);
		delete_transient( 'wc_attribute_taxonomies' );
	}

	if ( ! taxonomy_exists( 'pa_oem' ) ) {
		register_taxonomy(
			'pa_oem',
			array( 'product' ),
			array(
				'hierarchical' => false,
				'label'        => 'OEM',
				'query_var'    => true,
				'rewrite'      => false,
				'public'       => false,
				'show_ui'      => false,
			)
		);
	}
}
add_action( 'init', 'os_oem_ensure_attribute', 4 );

/**
 * OEM товара из атрибута pa_oem.
 *
 * @param WC_Product|int $product Товар или его ID.
 * @return string
 */
function os_product_oem( $product ) {
	$product_id = $product instanceof WC_Product ? $product->get_id() : (int) $product;
	if ( ! $product_id || ! taxonomy_exists( 'pa_oem' ) ) {
		return '';
	}

	$terms = get_the_terms( $product_id, 'pa_oem' );
	if ( ! is_array( $terms ) || ! $terms ) {
		return '';
	}

	return (string) $terms[0]->name;
}

/**
 * Записывает OEM только в атрибут pa_oem.
 *
 * @param int    $product_id ID товара.
 * @param string $oem        Значение OEM.
 */
function os_oem_assign( $product_id, $oem ) {
	$product_id = (int) $product_id;
	$oem        = trim( (string) $oem );
	$attributes = get_post_meta( $product_id, '_product_attributes', true );
	if ( ! is_array( $attributes ) ) {
		$attributes = array();
	}

	if ( '' === $oem ) {
		unset( $attributes['pa_oem'] );
		if ( taxonomy_exists( 'pa_oem' ) ) {
			wp_set_object_terms( $product_id, array(), 'pa_oem' );
		}
		update_post_meta( $product_id, '_product_attributes', $attributes );
		return;
	}

	os_oem_ensure_attribute();

	$term = get_term_by( 'name', $oem, 'pa_oem' );
	if ( ! $term ) {
		$inserted = wp_insert_term( $oem, 'pa_oem' );
		if ( is_wp_error( $inserted ) ) {
			$term = get_term_by( 'slug', sanitize_title( $oem ), 'pa_oem' );
		} else {
			$term = get_term( (int) $inserted['term_id'], 'pa_oem' );
		}
	}

	if ( $term && ! is_wp_error( $term ) ) {
		wp_set_object_terms( $product_id, array( (int) $term->term_id ), 'pa_oem' );
	}

	$attributes['pa_oem'] = array(
		'name'         => 'pa_oem',
		'value'        => '',
		'position'     => isset( $attributes['pa_oem']['position'] ) ? (int) $attributes['pa_oem']['position'] : count( $attributes ),
		'is_visible'   => 1,
		'is_variation' => 0,
		'is_taxonomy'  => 1,
	);

	update_post_meta( $product_id, '_product_attributes', $attributes );
}

/**
 * Поле OEM в основных данных товара. Значение берётся из pa_oem.
 */
function os_oem_admin_field() {
	global $post;

	$product_id = $post ? (int) $post->ID : 0;
	$oem        = $product_id ? os_product_oem( $product_id ) : '';
	wp_nonce_field( 'os_oem_save', 'os_oem_nonce' );
	echo '<input type="hidden" name="os_oem_original" value="' . esc_attr( $oem ) . '" />';

	woocommerce_wp_text_input(
		array(
			'id'          => 'os_oem',
			'label'       => __( 'OEM', 'os' ),
			'value'       => $oem,
			'desc_tip'    => true,
			'description' => __( 'Номер OEM. Сохраняется в атрибут товара pa_oem.', 'os' ),
		)
	);
}
add_action( 'woocommerce_product_options_general_product_data', 'os_oem_admin_field' );

/**
 * Сохраняет OEM в атрибут pa_oem.
 *
 * @param int $product_id ID товара.
 */
function os_oem_admin_save( $product_id ) {
	if ( ! isset( $_POST['os_oem_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['os_oem_nonce'] ) ), 'os_oem_save' ) ) {
		return;
	}

	$oem      = isset( $_POST['os_oem'] ) ? sanitize_text_field( wp_unslash( $_POST['os_oem'] ) ) : '';
	$original = isset( $_POST['os_oem_original'] ) ? sanitize_text_field( wp_unslash( $_POST['os_oem_original'] ) ) : '';

	// Если поле не меняли, оставляем значение, которое WooCommerce сохранил из вкладки атрибутов.
	if ( $oem === $original ) {
		return;
	}

	os_oem_assign( $product_id, $oem );
}
add_action( 'woocommerce_process_product_meta', 'os_oem_admin_save', 30 );

/**
 * Один раз переносит существующие _oem в атрибут pa_oem.
 * Метаполе _oem не удаляется и остаётся резервной копией.
 */
function os_oem_migrate_existing() {
	if ( get_option( 'os_oem_attribute_migrated' ) ) {
		return;
	}

	if ( ! taxonomy_exists( 'pa_oem' ) ) {
		os_oem_ensure_attribute();
	}
	if ( ! taxonomy_exists( 'pa_oem' ) ) {
		return;
	}

	$query = new WP_Query(
		array(
			'post_type'      => 'product',
			'post_status'    => 'any',
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'meta_query'     => array(
				array(
					'key'     => '_oem',
					'compare' => '!=',
					'value'   => '',
				),
			),
		)
	);

	foreach ( $query->posts as $product_id ) {
		if ( os_product_oem( (int) $product_id ) ) {
			continue;
		}
		$oem = (string) get_post_meta( $product_id, '_oem', true );
		if ( '' === $oem ) {
			continue;
		}
		os_oem_assign( (int) $product_id, $oem );
	}

	update_option( 'os_oem_attribute_migrated', 1, false );
}
add_action( 'init', 'os_oem_migrate_existing', 20 );
