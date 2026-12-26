<?php
/**
 * Template Name: Подбор по авто
 *
 * Страница подбора запчастей по справочнику автомобилей и применяемости.
 *
 * @package Os
 */

defined( 'ABSPATH' ) || exit;

get_header();

if ( have_posts() ) {
	the_post();
}

$vehicle = os_picker_current_vehicle();
?>
<main id="main" class="wrap">
	<?php os_breadcrumbs(); ?>
	<section class="page-hero">
		<p class="eyebrow"><?php esc_html_e( 'Подбор', 'os' ); ?></p>
		<h1><?php the_title(); ?></h1>
		<p><?php esc_html_e( 'Выберите марку, модель, поколение и год. Двигатель, объём и коробку можно уточнить по применяемости товаров.', 'os' ); ?></p>
	</section>
	<div class="finder" data-finder>
		<?php get_template_part( 'template-parts/vehicle', 'finder', array( 'action' => os_shop_url() ) ); ?>
	</div>
	<?php if ( $vehicle ) : ?>
		<p><?php echo esc_html( sprintf( /* translators: %s vehicle label */ __( 'Сейчас выбрано: %s', 'os' ), os_vehicle_label( $vehicle ) ) ); ?></p>
		<p><a class="btn" href="<?php echo esc_url( add_query_arg( array_filter( array(
			'fit'          => '1',
			'make'         => $vehicle['make'],
			'model'        => $vehicle['model'],
			'make_name'    => isset( $vehicle['make_name'] ) ? $vehicle['make_name'] : '',
			'model_name'   => isset( $vehicle['model_name'] ) ? $vehicle['model_name'] : '',
			'generation'   => isset( $vehicle['generation'] ) ? $vehicle['generation'] : '',
			'vehicle_id'   => isset( $vehicle['vehicle_id'] ) ? $vehicle['vehicle_id'] : '',
			'vehicle_year' => isset( $vehicle['year'] ) ? $vehicle['year'] : '',
			'engine'       => isset( $vehicle['engine'] ) ? $vehicle['engine'] : '',
			'volume'       => isset( $vehicle['volume'] ) ? $vehicle['volume'] : '',
			'transmission' => isset( $vehicle['transmission'] ) ? $vehicle['transmission'] : '',
		) ), os_shop_url() ) ); ?>"><?php esc_html_e( 'Открыть каталог', 'os' ); ?></a></p>
	<?php endif; ?>
</main>
<?php
get_footer();
