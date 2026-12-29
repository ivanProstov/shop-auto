<?php
/**
 * Подвал темы Ось.
 *
 * @package Os
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<footer class="footer">
	<div class="wrap footer__grid">
		<div>
			<a class="logo" href="<?php echo esc_url( home_url( '/' ) ); ?>">
				<span class="logo__mark">О</span>
				<span><strong><?php bloginfo( 'name' ); ?></strong><small><?php esc_html_e( 'автозапчасти', 'os' ); ?></small></span>
			</a>
			<p><?php esc_html_e( 'Большой каталог запчастей для частных машин и корпоративных автопарков.', 'os' ); ?></p>
		</div>
		<div>
			<strong><?php esc_html_e( 'Каталог', 'os' ); ?></strong>
			<a href="<?php echo esc_url( os_page_url( 'to-i-filtry' ) ); ?>"><?php esc_html_e( 'ТО и фильтры', 'os' ); ?></a>
			<a href="<?php echo esc_url( os_page_url( 'tormoza' ) ); ?>"><?php esc_html_e( 'Тормоза', 'os' ); ?></a>
			<a href="<?php echo esc_url( os_section_url( 'suspension' ) ); ?>"><?php esc_html_e( 'Подвеска', 'os' ); ?></a>
			<a href="<?php echo esc_url( os_page_url( 'masla' ) ); ?>"><?php esc_html_e( 'Масла', 'os' ); ?></a>
		</div>
		<div>
			<strong><?php esc_html_e( 'Клиентам', 'os' ); ?></strong>
			<a href="<?php echo esc_url( os_page_url( 'garage' ) ); ?>"><?php esc_html_e( 'Гараж', 'os' ); ?></a>
			<a href="<?php echo esc_url( home_url( '/fleet/' ) ); ?>"><?php esc_html_e( 'Автопарки', 'os' ); ?></a>
			<a href="<?php echo esc_url( home_url( '/wholesale/' ) ); ?>"><?php esc_html_e( 'Оптовые поставки', 'os' ); ?></a>
			<a href="<?php echo esc_url( home_url( '/delivery/' ) ); ?>"><?php esc_html_e( 'Доставка', 'os' ); ?></a>
		</div>
		<?php if ( os_fitment_enabled() ) : ?>
		<div>
			<strong><?php esc_html_e( 'Сейчас выбрано', 'os' ); ?></strong>
			<p data-current-car><?php echo esc_html( os_vehicle_label( os_current_vehicle() ) ); ?></p>
			<a href="<?php echo esc_url( os_page_url( 'podbor-po-avto' ) ); ?>"><?php esc_html_e( 'Сменить автомобиль', 'os' ); ?></a>
		</div>
		<?php endif; ?>
	</div>
	<div class="wrap footer__bottom">
		<p><?php esc_html_e( '© 2026 ОСЬ. Демо-витрина магазина автозапчастей.', 'os' ); ?></p>
		<p><?php esc_html_e( 'Москва, Рябиновая, 26 · +7 495 120-77-40', 'os' ); ?></p>
	</div>
</footer>
<?php wp_footer(); ?>
</body>
</html>
