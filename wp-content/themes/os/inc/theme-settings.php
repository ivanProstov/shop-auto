<?php
/**
 * Настройки темы ОСЬ: витринная применяемость и подбор по авто.
 *
 * @package Os
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Показывать ли на витрине применяемость и выбор автомобиля.
 *
 * По умолчанию выключено: опции ещё нет.
 *
 * @return bool
 */
function os_fitment_enabled() {
	return '1' === (string) get_option( 'os_show_fitment', '0' );
}

/**
 * Включено ли быстрое оформление заказа из корзины.
 *
 * @return bool
 */
function os_quick_checkout_enabled() {
	return '1' === (string) get_option( 'os_quick_checkout', '0' );
}

/**
 * Пункт меню настроек темы в WooCommerce.
 */
function os_theme_settings_admin_menu() {
	add_submenu_page(
		'woocommerce',
		__( 'Настройки ОСЬ', 'os' ),
		__( 'Настройки ОСЬ', 'os' ),
		'manage_woocommerce',
		'os-theme-settings',
		'os_theme_settings_admin_page'
	);
}
add_action( 'admin_menu', 'os_theme_settings_admin_menu' );

/**
 * Сохраняет переключатель применяемости.
 */
function os_theme_settings_handle_save() {
	if ( empty( $_POST['os_theme_settings_save'] ) ) {
		return;
	}

	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		return;
	}

	if ( ! isset( $_POST['os_theme_settings_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['os_theme_settings_nonce'] ) ), 'os_theme_settings' ) ) {
		return;
	}

	$enabled = ! empty( $_POST['os_show_fitment'] ) ? '1' : '0';
	update_option( 'os_show_fitment', $enabled, false );

	$quick_checkout = ! empty( $_POST['os_quick_checkout'] ) ? '1' : '0';
	update_option( 'os_quick_checkout', $quick_checkout, false );
}
add_action( 'admin_init', 'os_theme_settings_handle_save' );

/**
 * Страница настроек темы.
 */
function os_theme_settings_admin_page() {
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		return;
	}

	$enabled         = os_fitment_enabled();
	$quick_checkout  = os_quick_checkout_enabled();
	$saved           = ! empty( $_POST['os_theme_settings_save'] );
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Настройки ОСЬ', 'os' ); ?></h1>
		<?php if ( $saved ) : ?>
			<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Настройки сохранены.', 'os' ); ?></p></div>
		<?php endif; ?>
		<form method="post">
			<?php wp_nonce_field( 'os_theme_settings', 'os_theme_settings_nonce' ); ?>
			<input type="hidden" name="os_theme_settings_save" value="1">
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'Применяемость', 'os' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="os_show_fitment" value="1" <?php checked( $enabled ); ?>>
							<?php esc_html_e( 'Показывать применяемость', 'os' ); ?>
						</label>
						<p class="description">
							<?php esc_html_e( 'Если выключено, на витрине скрыты выбор автомобиля, иконка подбора в шапке и проверка применяемости, а страница «Подбор по авто» перенаправляет на главную. Блок «Аналоги и замены» на карточке товара не меняется.', 'os' ); ?>
						</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Оформление заказа', 'os' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="os_quick_checkout" value="1" <?php checked( $quick_checkout ); ?>>
							<?php esc_html_e( 'Включить быстрое оформление заказа', 'os' ); ?>
						</label>
						<p class="description">
							<?php esc_html_e( 'Если включено, кнопка оформления в корзине открывает окно с именем и телефоном и сразу создаёт заказ. Телефон обязателен. У авторизованного покупателя ранее указанный номер подставляется сам.', 'os' ); ?>
						</p>
					</td>
				</tr>
			</table>
			<?php submit_button( __( 'Сохранить', 'os' ) ); ?>
		</form>
	</div>
	<?php
}

/**
 * Закрывает страницу подбора по авто, пока применяемость выключена.
 */
function os_theme_settings_block_picker_page() {
	if ( os_fitment_enabled() || is_admin() ) {
		return;
	}

	if ( ! is_page() ) {
		return;
	}

	$template = (string) get_page_template_slug();
	$slug     = (string) get_post_field( 'post_name', get_queried_object_id() );
	if ( 'page-templates/picker.php' !== $template && 'podbor-po-avto' !== $slug ) {
		return;
	}

	wp_safe_redirect( home_url( '/' ) );
	exit;
}
add_action( 'template_redirect', 'os_theme_settings_block_picker_page', 1 );
