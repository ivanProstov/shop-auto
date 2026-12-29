<?php
/**
 * Счётчик найденных товаров над списком выдачи.
 *
 * @package Os
 *
 * @var array $args {
 *     @type int $count Количество товаров в текущей выдаче.
 * }
 */

defined( 'ABSPATH' ) || exit;

$count = isset( $args['count'] ) ? (int) $args['count'] : (int) $GLOBALS['wp_query']->found_posts;
?>
<p class="parts-count" data-catalog-count><?php echo esc_html( os_catalog_found_label( $count ) ); ?></p>
