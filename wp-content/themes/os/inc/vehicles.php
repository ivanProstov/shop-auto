<?php
/**
 * Справочник автомобилей: таблица БД и служебные функции.
 *
 * @package Os
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'OS_VEHICLES_DB_VERSION', '1' );

/**
 * Имя таблицы справочника.
 */
function os_vehicles_table() {
	global $wpdb;
	return $wpdb->prefix . 'os_vehicles';
}

/**
 * Создаёт таблицу справочника через dbDelta.
 */
function os_vehicles_install_table() {
	global $wpdb;

	require_once ABSPATH . 'wp-admin/includes/upgrade.php';

	$table   = os_vehicles_table();
	$charset = $wpdb->get_charset_collate();
	$sql     = "CREATE TABLE {$table} (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		brand varchar(191) NOT NULL,
		model varchar(191) NOT NULL,
		generation varchar(191) NOT NULL DEFAULT '',
		year_start smallint(5) unsigned DEFAULT NULL,
		year_end smallint(5) unsigned DEFAULT NULL,
		PRIMARY KEY  (id),
		KEY brand (brand),
		KEY brand_model (brand, model)
	) {$charset};";

	dbDelta( $sql );
	update_option( 'os_vehicles_db_version', OS_VEHICLES_DB_VERSION );
}
add_action( 'after_setup_theme', 'os_vehicles_maybe_install_table' );

/**
 * Ставит таблицу при первой загрузке темы или смене версии схемы.
 */
function os_vehicles_maybe_install_table() {
	if ( get_option( 'os_vehicles_db_version' ) !== OS_VEHICLES_DB_VERSION ) {
		os_vehicles_install_table();
	}
}


/**
 * Сводка по текущему справочнику.
 *
 * @return array{records:int,brands:int,models:int}
 */
function os_vehicles_stats() {
	global $wpdb;

	$table = os_vehicles_table();
	$ready = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) );
	if ( $ready !== $table ) {
		return array(
			'records' => 0,
			'brands'  => 0,
			'models'  => 0,
		);
	}

	return array(
		'records' => (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table}" ), // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		'brands'  => (int) $wpdb->get_var( "SELECT COUNT(DISTINCT brand) FROM {$table}" ), // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		'models'  => (int) $wpdb->get_var( "SELECT COUNT(*) FROM (SELECT brand, model FROM {$table} GROUP BY brand, model) AS t" ), // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	);
}

/**
 * Нормализует год: пустое значение даёт null.
 *
 * @param mixed $value Сырое значение ячейки.
 * @return int|null
 */
function os_vehicles_year( $value ) {
	$value = trim( (string) $value );
	if ( '' === $value || ! preg_match( '/^\d{4}$/', $value ) ) {
		return null;
	}
	return (int) $value;
}

