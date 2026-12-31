<?php
/**
 * Быстрое оформление заказа: имя и телефон из корзины.
 *
 * @package Os
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Имя и телефон покупателя для окна быстрого оформления.
 *
 * @return array{name: string, phone: string}
 */
function os_quick_checkout_customer_fields() {
	$fields = array(
		'name'  => '',
		'phone' => '',
	);

	if ( ! is_user_logged_in() ) {
		return $fields;
	}

	$user_id = get_current_user_id();
	$phone   = '';
	$name    = '';

	if ( function_exists( 'WC' ) && WC()->customer ) {
		$phone = (string) WC()->customer->get_billing_phone();
		$name  = (string) WC()->customer->get_billing_first_name();
	}

	if ( '' === $phone ) {
		$phone = (string) get_user_meta( $user_id, 'billing_phone', true );
	}

	if ( '' === $name ) {
		$name = (string) get_user_meta( $user_id, 'billing_first_name', true );
	}

	if ( '' === $name ) {
		$name = (string) get_user_meta( $user_id, 'first_name', true );
	}

	$fields['name']  = $name;
	$fields['phone'] = $phone;

	return $fields;
}

/**
 * Оставляет в телефоне допустимые символы.
 *
 * @param string $phone Сырой номер.
 * @return string
 */
function os_quick_checkout_sanitize_phone( $phone ) {
	$phone = trim( (string) $phone );
	$phone = preg_replace( '/[^\d+\-\s()]/', '', $phone );

	return is_string( $phone ) ? trim( $phone ) : '';
}

/**
 * Проверяет, что в телефоне достаточно цифр.
 *
 * @param string $phone Номер.
 * @return bool
 */
function os_quick_checkout_phone_is_valid( $phone ) {
	$digits = preg_replace( '/\D+/', '', (string) $phone );

	return is_string( $digits ) && strlen( $digits ) >= 7;
}

/**
 * Печатает окно быстрого оформления на странице корзины.
 */
function os_quick_checkout_render_dialog() {
	if ( ! os_quick_checkout_enabled() || ! function_exists( 'is_cart' ) || ! is_cart() ) {
		return;
	}

	if ( ! function_exists( 'WC' ) || ! WC()->cart || WC()->cart->is_empty() ) {
		return;
	}

	$fields = os_quick_checkout_customer_fields();
	?>
	<div class="quick-checkout" data-quick-checkout hidden>
		<div class="quick-checkout__overlay" data-quick-checkout-close></div>
		<div class="quick-checkout__dialog" role="dialog" aria-modal="true" aria-labelledby="os-quick-checkout-title">
			<div class="quick-checkout__head">
				<div>
					<p class="eyebrow"><?php esc_html_e( 'Заказ', 'os' ); ?></p>
					<h2 id="os-quick-checkout-title"><?php esc_html_e( 'Быстрое оформление', 'os' ); ?></h2>
				</div>
				<button class="quick-checkout__close" type="button" data-quick-checkout-close>
					<?php esc_html_e( 'Закрыть', 'os' ); ?>
				</button>
			</div>
			<p class="quick-checkout__lead"><?php esc_html_e( 'Укажите имя и телефон, менеджер свяжется для подтверждения заказа.', 'os' ); ?></p>
			<form class="quick-checkout__form" data-quick-checkout-form novalidate>
				<label>
					<span><?php esc_html_e( 'Имя', 'os' ); ?></span>
					<input type="text" name="name" value="<?php echo esc_attr( $fields['name'] ); ?>" autocomplete="name" required>
				</label>
				<label>
					<span><?php esc_html_e( 'Телефон', 'os' ); ?> <abbr title="<?php esc_attr_e( 'Обязательное поле', 'os' ); ?>">*</abbr></span>
					<input type="tel" name="phone" value="<?php echo esc_attr( $fields['phone'] ); ?>" autocomplete="tel" inputmode="tel" required>
				</label>
				<p class="quick-checkout__error" data-quick-checkout-error hidden></p>
				<button class="btn" type="submit"><?php esc_html_e( 'Оформить заказ', 'os' ); ?></button>
			</form>
		</div>
	</div>
	<?php
}
add_action( 'wp_footer', 'os_quick_checkout_render_dialog', 5 );

/**
 * Если быстрое оформление включено, обычная страница checkout возвращает в корзину.
 */
function os_quick_checkout_redirect_checkout() {
	if ( is_admin() || ! os_quick_checkout_enabled() || ! function_exists( 'is_checkout' ) || ! is_checkout() ) {
		return;
	}

	if ( function_exists( 'is_wc_endpoint_url' ) && is_wc_endpoint_url( 'order-received' ) ) {
		return;
	}

	if ( ! function_exists( 'WC' ) || ! WC()->cart || WC()->cart->is_empty() ) {
		return;
	}

	wp_safe_redirect( add_query_arg( 'quick-checkout', '1', wc_get_cart_url() ) );
	exit;
}
add_action( 'template_redirect', 'os_quick_checkout_redirect_checkout', 8 );

/**
 * Создаёт заказ по имени и телефону из окна быстрого оформления.
 */
function os_ajax_quick_checkout() {
	check_ajax_referer( 'os_quick_checkout', 'nonce' );

	if ( ! os_quick_checkout_enabled() ) {
		wp_send_json_error( array( 'message' => __( 'Быстрое оформление выключено.', 'os' ) ), 403 );
	}

	if ( ! function_exists( 'WC' ) || ! WC()->cart || WC()->cart->is_empty() ) {
		wp_send_json_error( array( 'message' => __( 'Корзина пуста.', 'os' ) ), 400 );
	}

	$name  = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';
	$phone = isset( $_POST['phone'] ) ? os_quick_checkout_sanitize_phone( wp_unslash( $_POST['phone'] ) ) : '';

	if ( '' === $name ) {
		wp_send_json_error( array( 'message' => __( 'Укажите имя.', 'os' ) ), 400 );
	}

	if ( ! os_quick_checkout_phone_is_valid( $phone ) ) {
		wp_send_json_error( array( 'message' => __( 'Укажите телефон.', 'os' ) ), 400 );
	}

	$order = os_quick_checkout_create_order( $name, $phone );
	if ( is_wp_error( $order ) ) {
		wp_send_json_error( array( 'message' => $order->get_error_message() ), 400 );
	}

	wp_send_json_success(
		array(
			'redirect' => $order->get_checkout_order_received_url(),
		)
	);
}
add_action( 'wp_ajax_os_quick_checkout', 'os_ajax_quick_checkout' );
add_action( 'wp_ajax_nopriv_os_quick_checkout', 'os_ajax_quick_checkout' );

/**
 * Собирает заказ WooCommerce из текущей корзины.
 *
 * @param string $name  Имя покупателя.
 * @param string $phone Телефон покупателя.
 * @return WC_Order|WP_Error
 */
function os_quick_checkout_create_order( $name, $phone ) {
	$cart = WC()->cart;

	try {
		$order = wc_create_order(
			array(
				'customer_id' => get_current_user_id(),
				'status'      => 'pending',
				'created_via' => 'os_quick_checkout',
			)
		);
	} catch ( Exception $e ) {
		return new WP_Error( 'os_quick_checkout_order', __( 'Не удалось создать заказ.', 'os' ) );
	}

	if ( ! $order instanceof WC_Order ) {
		return new WP_Error( 'os_quick_checkout_order', __( 'Не удалось создать заказ.', 'os' ) );
	}

	foreach ( $cart->get_cart() as $cart_item ) {
		$product = isset( $cart_item['data'] ) ? $cart_item['data'] : null;
		if ( ! $product instanceof WC_Product ) {
			continue;
		}

		$order->add_product(
			$product,
			(int) $cart_item['quantity'],
			array(
				'variation' => isset( $cart_item['variation'] ) ? $cart_item['variation'] : array(),
			)
		);
	}

	foreach ( $cart->get_applied_coupons() as $coupon_code ) {
		$order->apply_coupon( $coupon_code );
	}

	$order->set_billing_first_name( $name );
	$order->set_billing_phone( $phone );
	$order->set_payment_method( 'os_quick' );
	$order->set_payment_method_title( __( 'Быстрое оформление', 'os' ) );
	$order->calculate_totals();
	$order->update_status( 'processing', __( 'Заказ создан через быстрое оформление.', 'os' ) );

	if ( is_user_logged_in() ) {
		$customer = new WC_Customer( get_current_user_id() );
		$customer->set_billing_first_name( $name );
		$customer->set_billing_phone( $phone );
		$customer->save();
	}

	$cart->empty_cart();

	return $order;
}
