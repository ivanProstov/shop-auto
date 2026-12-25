<?php
/**
 * Template Name: Гараж
 *
 * Заглушка гаража: сохранённые автомобили по VIN.
 *
 * @package Os
 */

get_header();

$cars = os_mock_garage();
$vin  = isset( $_GET['vin'] ) ? sanitize_text_field( wp_unslash( $_GET['vin'] ) ) : '';
?>
<main id="main" class="wrap">
	<?php os_breadcrumbs(); ?>
	<?php
	if ( have_posts() ) {
		the_post();
	}
	?>
	<section class="page-hero">
		<p class="eyebrow"><?php esc_html_e( 'Гараж', 'os' ); ?></p>
		<h1><?php echo esc_html( get_the_title() ? get_the_title() : __( 'Гараж', 'os' ) ); ?></h1>
		<p><?php esc_html_e( 'Заглушка гаража. Машины пока демонстрационные, без записи в базу.', 'os' ); ?></p>
	</section>

	<?php if ( $vin ) : ?>
		<p><?php echo esc_html( sprintf( /* translators: %s VIN */ __( 'Запрос VIN: %s', 'os' ), $vin ) ); ?></p>
	<?php endif; ?>

	<div class="garage-list">
		<?php foreach ( $cars as $car ) : ?>
			<article class="car-card">
				<img src="<?php echo esc_url( os_img( $car['image'] ) ); ?>" alt="<?php echo esc_attr( $car['title'] ); ?>">
				<h2><?php echo esc_html( $car['title'] . ' · ' . $car['year'] ); ?></h2>
				<p>VIN: <?php echo esc_html( $car['vin'] ); ?></p>
				<p><?php echo esc_html( $car['plate'] ); ?></p>
			</article>
		<?php endforeach; ?>
	</div>
</main>
<?php
get_footer();
