<?php
/**
 * Тема Ось: подключения, поддержка WooCommerce и SEO-хуки.
 *
 * @package Os
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'OS_THEME_VERSION', '0.2.78' );

require_once get_template_directory() . '/inc/os-modules.php';

/**
 * Поддержка темы.
 */
function os_setup() {
	load_theme_textdomain( 'os', get_template_directory() . '/languages' );

	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'automatic-feed-links' );
	add_theme_support(
		'html5',
		array(
			'search-form',
			'comment-form',
			'comment-list',
			'gallery',
			'caption',
			'style',
			'script',
			'navigation-widgets',
		)
	);

	add_theme_support( 'woocommerce' );
	add_theme_support( 'wc-product-gallery-zoom' );
	add_theme_support( 'wc-product-gallery-lightbox' );
	add_theme_support( 'wc-product-gallery-slider' );

	register_nav_menus(
		array(
			'primary' => __( 'Основное меню', 'os' ),
			'footer'  => __( 'Меню в подвале', 'os' ),
		)
	);
}
add_action( 'after_setup_theme', 'os_setup' );

/**
 * Классы страницы как в статике ОСЬ.
 *
 * @param array<int, string> $classes Классы body.
 * @return array<int, string>
 */
function os_body_class( $classes ) {
	$classes[] = is_front_page() ? 'page-home' : 'page-inner';
	return $classes;
}
add_filter( 'body_class', 'os_body_class' );

/**
 * Стили, шрифты и скрипт без фреймворков.
 */
function os_enqueue_assets() {
	wp_enqueue_style(
		'os-fonts',
		'https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&family=Playfair+Display:wght@500;600;700&display=swap',
		array(),
		null
	);

	wp_enqueue_style(
		'os-main',
		get_template_directory_uri() . '/assets/css/main.css',
		array( 'os-fonts' ),
		OS_THEME_VERSION
	);

	wp_enqueue_style(
		'os-pages',
		get_template_directory_uri() . '/assets/css/pages.css',
		array( 'os-main' ),
		OS_THEME_VERSION
	);

	wp_enqueue_style(
		'os-theme',
		get_template_directory_uri() . '/assets/css/theme.css',
		array( 'os-pages' ),
		OS_THEME_VERSION
	);

	wp_enqueue_script(
		'os-theme',
		get_template_directory_uri() . '/assets/js/theme.js',
		array(),
		OS_THEME_VERSION,
		true
	);

	wp_localize_script(
		'os-theme',
		'osTheme',
		array(
			'makes'         => os_mock_vehicle_tree(),
			'catalogUrl'    => os_catalog_url(),
			'shopUrl'       => os_shop_url(),
			'garageUrl'     => os_page_url( 'garage' ),
			'ajaxUrl'       => admin_url( 'admin-ajax.php' ),
			'pickerNonce'   => wp_create_nonce( 'os_picker' ),
			'wcAjaxUrl'     => class_exists( 'WC_AJAX' ) ? WC_AJAX::get_endpoint( 'add_to_cart' ) : home_url( '/?wc-ajax=add_to_cart' ),
			'wishlistNonce' => wp_create_nonce( 'os_wishlist' ),
			'fitmentNonce'  => wp_create_nonce( 'os_product_fitment' ),
			'analogNonce'   => wp_create_nonce( 'os_product_analogs' ),
			'cartAdded'     => __( 'Товар добавлен в корзину', 'os' ),
			'cartError'     => __( 'Не удалось добавить товар в корзину', 'os' ),
			'fitEmptyTitle' => __( 'Автомобиль не выбран', 'os' ),
			'fitEmptyText'  => __( 'Выберите машину, чтобы сразу увидеть, встанет ли деталь.', 'os' ),
			'fitEmptyAction' => __( 'Выбрать авто', 'os' ),
			'fitOkStatus'   => __( 'Подходит', 'os' ),
			'fitMissStatus' => __( 'Не подходит', 'os' ),
			'fitOkText'     => __( 'Выбранная машина есть в применяемости этой детали.', 'os' ),
			'fitMissText'   => __( 'Выбранной машины нет в применяемости этой детали.', 'os' ),
			'fitChange'     => __( 'Сменить авто', 'os' ),
			'fitReset'      => __( 'Сбросить авто', 'os' ),
			'fitCurrent'    => __( 'Сейчас выбрано: %s', 'os' ),
		)
	);
}
add_action( 'wp_enqueue_scripts', 'os_enqueue_assets' );

/**
 * Отключаем стандартные стили WooCommerce: вид задаёт тема Ось.
 *
 * @return array<string, mixed>
 */
function os_dequeue_woocommerce_styles( $styles ) {
	return array();
}
add_filter( 'woocommerce_enqueue_styles', 'os_dequeue_woocommerce_styles' );

/**
 * Favicon из статики ОСЬ.
 */
function os_favicon() {
	echo '<link rel="icon" href="' . esc_url( os_img( 'favicon.svg' ) ) . '" type="image/svg+xml">' . "\n";
}
add_action( 'wp_head', 'os_favicon', 2 );

/**
 * Yoast SEO сам собирает title. Если плагина нет, оставляем стандартный title-tag.
 */
function os_document_title_parts( $parts ) {
	if ( defined( 'WPSEO_VERSION' ) ) {
		return $parts;
	}

	if ( is_front_page() ) {
		$parts['title']   = get_bloginfo( 'name' );
		$parts['tagline'] = get_bloginfo( 'description' );
	}

	return $parts;
}
add_filter( 'document_title_parts', 'os_document_title_parts' );

/**
 * WooCommerce: убираем стандартные обёртки, шаблоны темы рисуют свои.
 */
function os_woocommerce_setup() {
	if ( ! class_exists( 'WooCommerce' ) ) {
		return;
	}

	remove_action( 'woocommerce_before_main_content', 'woocommerce_output_content_wrapper', 10 );
	remove_action( 'woocommerce_after_main_content', 'woocommerce_output_content_wrapper_end', 10 );
	remove_action( 'woocommerce_sidebar', 'woocommerce_get_sidebar', 10 );
}
add_action( 'wp', 'os_woocommerce_setup' );

/**
 * Хлебные крошки: Yoast, иначе WooCommerce, иначе запасной список темы.
 */
function os_breadcrumbs() {
	if ( function_exists( 'yoast_breadcrumb' ) ) {
		yoast_breadcrumb( '<nav class="crumbs breadcrumbs" aria-label="' . esc_attr__( 'Хлебные крошки', 'os' ) . '">', '</nav>' );
		return;
	}

	if ( function_exists( 'woocommerce_breadcrumb' ) && ( is_woocommerce() || is_cart() || is_checkout() || is_account_page() ) ) {
		woocommerce_breadcrumb(
			array(
				'wrap_before' => '<nav class="crumbs breadcrumbs" aria-label="' . esc_attr__( 'Хлебные крошки', 'os' ) . '">',
				'wrap_after'  => '</nav>',
				'delimiter'   => '<span>/</span>',
			)
		);
		return;
	}

	os_fallback_breadcrumbs();
}
