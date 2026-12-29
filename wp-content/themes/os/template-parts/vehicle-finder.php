<?php
/**
 * Форма подбора: марка, модель, поколение, год, двигатель, объём, коробка.
 *
 * @package Os
 */

$brands       = os_picker_brands();
$action       = isset( $args['action'] ) ? $args['action'] : os_shop_url();
$submit_label = isset( $args['submit_label'] ) ? $args['submit_label'] : __( 'Подобрать', 'os' );
?>
<form data-finder-car action="<?php echo esc_url( $action ); ?>" method="get">
	<label class="field"><?php esc_html_e( 'Марка', 'os' ); ?>
		<select name="make_name" data-make required>
			<option value=""><?php esc_html_e( 'Марка', 'os' ); ?></option>
			<?php foreach ( $brands as $brand ) : ?>
				<option value="<?php echo esc_attr( $brand ); ?>" data-slug="<?php echo esc_attr( sanitize_title( $brand ) ); ?>"><?php echo esc_html( $brand ); ?></option>
			<?php endforeach; ?>
		</select>
	</label>
	<label class="field"><?php esc_html_e( 'Модель', 'os' ); ?>
		<select name="model_name" data-model disabled>
			<option value=""><?php esc_html_e( 'Модель', 'os' ); ?></option>
		</select>
	</label>
	<label class="field"><?php esc_html_e( 'Поколение', 'os' ); ?>
		<select name="generation" data-generation disabled>
			<option value=""><?php esc_html_e( 'Поколение', 'os' ); ?></option>
		</select>
	</label>
	<label class="field"><?php esc_html_e( 'Год', 'os' ); ?>
		<select name="vehicle_year" data-year disabled>
			<option value=""><?php esc_html_e( 'Год', 'os' ); ?></option>
		</select>
	</label>
	<label class="field"><?php esc_html_e( 'Двигатель', 'os' ); ?>
		<select name="engine" data-engine disabled>
			<option value=""><?php esc_html_e( 'Все двигатели', 'os' ); ?></option>
		</select>
	</label>
	<label class="field"><?php esc_html_e( 'Объём', 'os' ); ?>
		<select name="volume" data-volume disabled>
			<option value=""><?php esc_html_e( 'Все объёмы', 'os' ); ?></option>
		</select>
	</label>
	<label class="field"><?php esc_html_e( 'Коробка', 'os' ); ?>
		<select name="transmission" data-transmission disabled>
			<option value=""><?php esc_html_e( 'Все коробки', 'os' ); ?></option>
		</select>
	</label>
	<input type="hidden" name="vehicle_id" data-vehicle-id value="">
	<input type="hidden" name="fit" value="1">
	<button class="btn" type="submit"><?php echo esc_html( $submit_label ); ?></button>
</form>
