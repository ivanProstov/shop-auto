<?php
/**
 * Разбор JSON пар двигателя для строки применяемости.
 *
 * @package Os
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * JSON пар двигателя для поля в строке машины.
 *
 * @param array<int, array{engine?: string, type?: string, volume?: string}> $pairs Пары.
 * @return string
 */
function os_fitment_admin_engines_json( $pairs ) {
	$out = array();
	foreach ( os_fitment_unique_engine_pairs( $pairs ) as $pair ) {
		$out[] = array(
			'engine' => $pair['engine'],
			'volume' => $pair['volume'],
		);
	}
	$json = wp_json_encode( $out, JSON_UNESCAPED_UNICODE );
	return is_string( $json ) ? $json : '[]';
}

/**
 * Ключ ошибки JSON для текущего пользователя.
 *
 * @param int $product_id ID товара.
 * @return string
 */
function os_fitment_admin_error_key( $product_id ) {
	return 'os_fitment_json_error_' . get_current_user_id() . '_' . (int) $product_id;
}

/**
 * Разбирает JSON пар двигателя одной машины.
 *
 * @param string $raw Сырой текст поля.
 * @return array<int, array{engine: string, volume: string}>|WP_Error
 */
function os_fitment_admin_parse_engines_json( $raw ) {
	$raw = trim( (string) $raw );
	if ( '' === $raw ) {
		return array();
	}

	$decoded = json_decode( $raw, true );
	if ( JSON_ERROR_NONE !== json_last_error() ) {
		return new WP_Error( 'os_fitment_json', sprintf( __( 'Применяемость не сохранена: битый JSON пар двигателя (%s).', 'os' ), json_last_error_msg() ) );
	}
	if ( ! is_array( $decoded ) ) {
		return new WP_Error( 'os_fitment_json', __( 'Применяемость не сохранена: пары двигателя должны быть JSON-массивом.', 'os' ) );
	}
	if ( $decoded && array_keys( $decoded ) !== range( 0, count( $decoded ) - 1 ) ) {
		return new WP_Error( 'os_fitment_json', __( 'Применяемость не сохранена: пары двигателя должны быть JSON-массивом.', 'os' ) );
	}

	foreach ( $decoded as $pair ) {
		if ( ! is_array( $pair ) ) {
			return new WP_Error( 'os_fitment_json', __( 'Применяемость не сохранена: каждая пара двигателя должна быть объектом engine + volume.', 'os' ) );
		}
	}

	return os_fitment_unique_engine_pairs( $decoded );
}
