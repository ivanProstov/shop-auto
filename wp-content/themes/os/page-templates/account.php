<?php
/**
 * Template Name: Личный кабинет
 *
 * Заглушка расширенного кабинета: профиль, заказы, избранное, подписки.
 *
 * @package Os
 */

get_header();
?>
<main id="main" class="wrap">
	<?php os_breadcrumbs(); ?>
	<?php
	if ( have_posts() ) {
		the_post();
	}
	?>
	<section class="page-hero">
		<p class="eyebrow"><?php esc_html_e( 'Кабинет', 'os' ); ?></p>
		<h1><?php echo esc_html( get_the_title() ? get_the_title() : __( 'Личный кабинет', 'os' ) ); ?></h1>
		<p><?php esc_html_e( 'Заглушка кабинета. Регистрация и данные клиента подключим позже.', 'os' ); ?></p>
	</section>

	<div class="info-grid">
		<article class="info-card">
			<h2><?php esc_html_e( 'Профиль и гараж', 'os' ); ?></h2>
			<p><?php esc_html_e( 'Сохранённые автомобили по VIN появятся здесь после входа.', 'os' ); ?></p>
		</article>
		<article class="info-card">
			<h2><?php esc_html_e( 'История заказов', 'os' ); ?></h2>
			<p><?php esc_html_e( 'Список прошлых заказов WooCommerce.', 'os' ); ?></p>
		</article>
		<article class="info-card">
			<h2><?php esc_html_e( 'Избранное', 'os' ); ?></h2>
			<p><?php esc_html_e( 'Отложенные запчасти без оформления заказа.', 'os' ); ?></p>
			<p><a class="text-link" href="<?php echo esc_url( os_wishlist_url() ); ?>"><?php esc_html_e( 'Открыть избранное', 'os' ); ?></a></p>
		</article>
		<article class="info-card">
			<h2><?php esc_html_e( 'Подписки на наличие', 'os' ); ?></h2>
			<p><?php esc_html_e( 'Уведомление, когда выбранный товар снова появится на складе.', 'os' ); ?></p>
		</article>
	</div>
</main>
<?php
get_footer();
