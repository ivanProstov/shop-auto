<?php
/**
 * Template Name: Подбор по авто
 *
 * Страница подбора запчастей по марке, модели, году и двигателю.
 *
 * @package Os
 */

defined( 'ABSPATH' ) || exit;

get_header();

if ( have_posts() ) {
	the_post();
}

$makes   = os_mock_vehicle_tree();
$shop    = os_shop_url();
$make    = isset( $_GET['make'] ) ? sanitize_text_field( wp_unslash( $_GET['make'] ) ) : '';
$model   = isset( $_GET['model'] ) ? sanitize_text_field( wp_unslash( $_GET['model'] ) ) : '';
$year    = isset( $_GET['year'] ) ? sanitize_text_field( wp_unslash( $_GET['year'] ) ) : '';
$engine  = isset( $_GET['engine'] ) ? sanitize_text_field( wp_unslash( $_GET['engine'] ) ) : '';
$picked  = $make && isset( $makes[ $make ] );
?>
<main id="main" class="wrap">
	<?php os_breadcrumbs(); ?>
	<section class="page-hero">
		<p class="eyebrow"><?php esc_html_e( 'Подбор', 'os' ); ?></p>
		<h1><?php the_title(); ?></h1>
		<p><?php esc_html_e( 'Выберите марку, модель, год и двигатель. После этого можно открыть каталог.', 'os' ); ?></p>
	</section>
	<div class="finder" data-finder>
		<form data-finder-car action="<?php echo esc_url( get_permalink() ); ?>" method="get">
			<label class="field"><?php esc_html_e( 'Марка', 'os' ); ?>
				<select name="make" data-make>
					<option value=""><?php esc_html_e( 'Марка', 'os' ); ?></option>
					<?php foreach ( $makes as $make_id => $make_item ) : ?>
						<option value="<?php echo esc_attr( $make_id ); ?>" <?php selected( $make, $make_id ); ?>><?php echo esc_html( $make_item['name'] ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>
			<label class="field"><?php esc_html_e( 'Модель', 'os' ); ?><select name="model" data-model><option value=""><?php echo $model ? esc_html( $model ) : esc_html__( 'Модель', 'os' ); ?></option></select></label>
			<label class="field"><?php esc_html_e( 'Год', 'os' ); ?><select name="year" data-year><option value=""><?php echo $year ? esc_html( $year ) : esc_html__( 'Год', 'os' ); ?></option></select></label>
			<label class="field"><?php esc_html_e( 'Двигатель', 'os' ); ?><select name="engine" data-engine><option value=""><?php echo $engine ? esc_html( $engine ) : esc_html__( 'Двигатель', 'os' ); ?></option></select></label>
			<button class="btn" type="submit"><?php esc_html_e( 'Подобрать', 'os' ); ?></button>
		</form>
	</div>
	<?php if ( $picked ) : ?>
		<p>
			<?php
			echo esc_html(
				sprintf(
					/* translators: 1: make, 2: model, 3: year, 4: engine */
					__( 'Выбрано: %1$s %2$s %3$s %4$s', 'os' ),
					$makes[ $make ]['name'],
					$model,
					$year,
					$engine
				)
			);
			?>
		</p>
		<p><a class="btn" href="<?php echo esc_url( $shop ); ?>"><?php esc_html_e( 'Открыть каталог', 'os' ); ?></a></p>
	<?php endif; ?>
</main>
<?php
get_footer();
