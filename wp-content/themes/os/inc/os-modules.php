<?php
/**
 * Подключает модули темы Ось.
 *
 * @package Os
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$os_inc = get_template_directory() . '/inc/';

require_once $os_inc . 'mock-data.php';
require_once $os_inc . 'template-tags.php';
require_once $os_inc . 'theme-settings.php';
require_once $os_inc . 'quick-checkout.php';
require_once $os_inc . 'vehicles.php';
require_once $os_inc . 'fitment-table.php';
require_once $os_inc . 'fitment.php';
require_once $os_inc . 'picker.php';
require_once $os_inc . 'woocommerce.php';
require_once $os_inc . 'catalog-filters.php';
require_once $os_inc . 'fitment-ajax.php';
require_once $os_inc . 'vehicles-admin.php';
require_once $os_inc . 'fitment-json.php';
require_once $os_inc . 'fitment-admin.php';
require_once $os_inc . 'fitment-xlsx.php';
require_once $os_inc . 'part-kind-admin.php';
require_once $os_inc . 'oem-admin.php';
require_once $os_inc . 'crosses.php';
require_once $os_inc . 'crosses-admin.php';
