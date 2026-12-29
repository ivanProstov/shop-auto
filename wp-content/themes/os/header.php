<?php
/**
 * Шапка темы Ось.
 *
 * @package Os
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$os_categories = os_product_categories(
	array(
		'include_hidden_in_grid' => false,
		'parent'                 => 0,
	)
);
$os_has_menu   = has_nav_menu( 'primary' );
?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip-link" href="#main"><?php esc_html_e( 'К содержанию', 'os' ); ?></a>

<div class="topbar">
	<div class="wrap topbar__inner">
		<p><?php esc_html_e( 'Москва · склад на Рябиновой', 'os' ); ?></p>
		<nav>
			<a href="<?php echo esc_url( home_url( '/delivery/' ) ); ?>"><?php esc_html_e( 'Доставка', 'os' ); ?></a>
			<a href="<?php echo esc_url( home_url( '/wholesale/' ) ); ?>"><?php esc_html_e( 'Опт', 'os' ); ?></a>
			<a href="<?php echo esc_url( home_url( '/contacts/' ) ); ?>"><?php esc_html_e( 'Контакты', 'os' ); ?></a>
		</nav>
		<p>+7 495 120-77-40</p>
	</div>
</div>

<header class="header" id="header">
	<div class="wrap header__inner">
		<button class="icon-btn header__burger" type="button" aria-expanded="false" aria-controls="mobile-nav" data-menu-toggle>
			<span class="sr-only"><?php esc_html_e( 'Открыть меню', 'os' ); ?></span>
			<span></span><span></span>
		</button>
		<a class="logo" href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="<?php esc_attr_e( 'ОСЬ, на главную', 'os' ); ?>">
			<span class="logo__mark">О</span>
			<span><strong><?php bloginfo( 'name' ); ?></strong><small><?php esc_html_e( 'автозапчасти', 'os' ); ?></small></span>
		</a>
		<button class="catalog-btn" type="button" data-catalog-toggle aria-expanded="false" aria-controls="catalog-mega" aria-haspopup="true"><?php esc_html_e( 'Каталог', 'os' ); ?></button>
		<form class="header-search" action="<?php echo esc_url( home_url( '/' ) ); ?>" method="get" role="search" data-search-reset="<?php echo esc_url( os_catalog_search_reset_url() ); ?>">
			<input type="hidden" name="post_type" value="product">
			<input type="search" name="s" placeholder="<?php esc_attr_e( 'Поиск по названию, описанию или артикулу', 'os' ); ?>" aria-label="<?php esc_attr_e( 'Поиск по названию, описанию или артикулу', 'os' ); ?>" value="<?php echo esc_attr( os_catalog_search_query() ); ?>">
			<?php os_search_clear_button(); ?>
			<button class="btn" type="submit"><?php esc_html_e( 'Найти', 'os' ); ?></button>
		</form>
		<div class="header__actions">
			<?php if ( os_fitment_enabled() ) : ?>
			<a class="icon-btn" href="<?php echo esc_url( os_page_url( 'podbor-po-avto' ) ); ?>" aria-label="<?php esc_attr_e( 'Подбор по авто', 'os' ); ?>">
				<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="8"></circle><path d="M12 8v4l3 2"></path></svg>
			</a>
			<?php endif; ?>
			<a class="icon-btn" href="<?php echo esc_url( os_page_url( 'garage' ) ); ?>" aria-label="<?php esc_attr_e( 'Гараж', 'os' ); ?>">
				<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 16V9l8-5 8 5v7"></path><path d="M8 16v4h8v-4"></path></svg>
			</a>
			<a class="icon-btn" href="<?php echo esc_url( os_wishlist_url() ); ?>" aria-label="<?php esc_attr_e( 'Избранное', 'os' ); ?>">
				<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 20s-7-4.4-7-9.2A3.8 3.8 0 0 1 12 7.2 3.8 3.8 0 0 1 19 10.8C19 15.6 12 20 12 20Z"></path></svg>
				<span class="cart-btn__count" data-wishlist-count><?php echo esc_html( (string) os_wishlist_count() ); ?></span>
			</a>
			<a class="icon-btn" href="<?php echo esc_url( home_url( '/cart/' ) ); ?>" aria-label="<?php esc_attr_e( 'Корзина', 'os' ); ?>">
				<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 7h15l-1.4 8.2a2 2 0 0 1-2 1.6H9.2a2 2 0 0 1-2-1.7L6 7Z"></path><path d="M6 7 5.2 4H3"></path></svg>
				<span class="cart-btn__count" data-cart-count><?php echo esc_html( (string) ( function_exists( 'WC' ) && WC()->cart ? (int) WC()->cart->get_cart_contents_count() : 0 ) ); ?></span>
			</a>
		</div>
	</div>
	<nav class="subnav wrap" aria-label="<?php esc_attr_e( 'Разделы каталога', 'os' ); ?>">
		<?php if ( $os_has_menu ) : ?>
			<?php
			wp_nav_menu(
				array(
					'theme_location' => 'primary',
					'container'      => false,
					'menu_class'     => 'subnav__list',
					'depth'          => 1,
					'fallback_cb'    => false,
				)
			);
			?>
		<?php else : ?>
			<a href="<?php echo esc_url( os_catalog_url() ); ?>"><?php esc_html_e( 'Каталог', 'os' ); ?></a>
			<?php foreach ( $os_categories as $category ) : ?>
				<a href="<?php echo esc_url( get_term_link( $category ) ); ?>"><?php echo esc_html( $category->name ); ?></a>
			<?php endforeach; ?>
		<?php endif; ?>
	</nav>
	<div class="catalog-mega" id="catalog-mega" data-catalog-mega hidden>
		<div class="wrap catalog-mega__panel">
			<?php os_render_header_catalog_mega( 4 ); ?>
		</div>
	</div>
</header>

<div class="mobile-nav" id="mobile-nav" hidden>
	<nav aria-label="<?php esc_attr_e( 'Мобильное меню', 'os' ); ?>">
		<?php if ( $os_has_menu ) : ?>
			<?php
			wp_nav_menu(
				array(
					'theme_location' => 'primary',
					'container'      => false,
					'menu_class'     => 'mobile-nav__list',
					'depth'          => 1,
					'fallback_cb'    => false,
				)
			);
			?>
		<?php else : ?>
			<a href="<?php echo esc_url( os_catalog_url() ); ?>"><?php esc_html_e( 'Каталог', 'os' ); ?></a>
			<?php foreach ( $os_categories as $category ) : ?>
				<a href="<?php echo esc_url( get_term_link( $category ) ); ?>"><?php echo esc_html( $category->name ); ?></a>
			<?php endforeach; ?>
		<?php endif; ?>
	</nav>
	<div class="mobile-nav__catalog">
		<p class="mobile-nav__catalog-label"><?php esc_html_e( 'Каталог', 'os' ); ?></p>
		<?php os_render_header_product_cat_tree( 4 ); ?>
	</div>
</div>
<div class="overlay" data-overlay hidden></div>
