<?php
/**
 * Тема Ось: подключения, поддержка WooCommerce и SEO-хуки.
 *
 * @package Os
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'OS_THEME_VERSION', '0.3.108' );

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
		array(),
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
			'fitmentEnabled' => os_fitment_enabled(),
			'catalogUrl'    => os_catalog_url(),
			'shopUrl'       => os_shop_url(),
			'garageUrl'     => os_page_url( 'garage' ),
			'ajaxUrl'       => admin_url( 'admin-ajax.php' ),
			'pickerNonce'   => wp_create_nonce( 'os_picker' ),
			'wcAjaxUrl'     => class_exists( 'WC_AJAX' ) ? WC_AJAX::get_endpoint( 'add_to_cart' ) : home_url( '/?wc-ajax=add_to_cart' ),
			'cartNonce'     => wp_create_nonce( 'os_cart' ),
			'wishlistNonce' => wp_create_nonce( 'os_wishlist' ),
			'wishlistLimit' => os_wishlist_limit(),
			'wishlistLimitMessage' => sprintf(
				/* translators: %d wishlist limit */
				__( 'В избранном можно хранить не больше %d товаров.', 'os' ),
				os_wishlist_limit()
			),
			'wishlistSummary' => __( '%1$d из %2$d товаров', 'os' ),
			'wishlistEmptySummary' => sprintf(
				/* translators: %d wishlist limit */
				__( 'Можно сохранить до %d товаров.', 'os' ),
				os_wishlist_limit()
			),
			'fitmentNonce'  => wp_create_nonce( 'os_product_fitment' ),
			'analogNonce'   => wp_create_nonce( 'os_product_crosses' ),
			'quickCheckout' => os_quick_checkout_enabled(),
			'quickCheckoutNonce' => wp_create_nonce( 'os_quick_checkout' ),
			'quickCheckoutOpen' => isset( $_GET['quick-checkout'] ), // phpcs:ignore WordPress.Security.NonceVerification.Recommended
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
 * До первой отрисовки прячем кадр и держим размеры дерева рубрик.
 */
function os_cat_nav_scroll_boot() {
	?>
	<style id="os-cat-nav-critical">
		html { background: #f4f0e8; }
		html.os-cat-scroll-hold body { opacity: 0; }
		html.os-cat-scroll-ready body { opacity: 1; transition: opacity 140ms ease; }
		.cat-nav { display: grid; gap: 16px; margin: 0; padding: 16px; }
		.cat-tree { display: grid; gap: 10px; }
		.cat-tree__list { list-style: none; margin: 0; padding: 0; display: grid; gap: 4px; }
		.cat-nav:not(.is-expanded) { max-height: 390px; gap: 8px; padding: 10px 12px; overflow: hidden; }
		.cat-nav:not(.is-expanded) .cat-nav__more { display: none; }
		.cat-nav:not(.is-expanded) .cat-tree__list--root { overflow-x: hidden; overflow-y: auto; }
		html.os-cat-nav-expanded .cat-nav { max-height: none; overflow: visible; }
		html.os-cat-nav-expanded .cat-tree__list--root { overflow: visible; }
		@media (min-width: 980px) {
			.catalog-board { display: grid; grid-template-columns: 280px minmax(0, 1fr); gap: 16px; align-items: stretch; }
			.catalog-board__rail { display: grid; gap: 16px; width: 280px; align-content: start; }
			html.os-cat-nav-expanded .catalog-board { align-items: start; }
			html.os-cat-nav-expanded .catalog-board__rail { display: contents; }
			html.os-cat-nav-expanded .catalog-board .cat-nav { grid-column: 1 / -1; grid-row: 1; width: 100%; }
			html.os-cat-nav-expanded .catalog-board .parts-side { grid-column: 1; grid-row: 2; width: 280px; }
			html.os-cat-nav-expanded .catalog-board > .parts-shell { grid-column: 2; grid-row: 2; }
		}
		.cat-tree__list[hidden],
		.cat-tree__item[hidden] { display: none; }
		.cat-tree__link { display: flex; align-items: center; min-width: 0; max-width: 100%; min-height: 36px; }
		.cat-tree__name { min-width: 0; overflow-wrap: anywhere; }
		.cat-tree__link small { white-space: nowrap; }
		@media (prefers-reduced-motion: reduce) {
			html.os-cat-scroll-ready body { transition: none; }
		}
	</style>
	<script>
	(function () {
		try {
			if (window.localStorage.getItem("os.catNavExpanded") === "1") {
				document.documentElement.classList.add("os-cat-nav-expanded");
			}
		} catch (error) {}
		var key = "os.catNavScroll";
		var data = null;
		try { data = JSON.parse(sessionStorage.getItem(key) || "null"); } catch (error) { data = null; }
		if (!data) return;

		var root = document.documentElement;
		root.classList.add("os-cat-scroll-hold");

		function restoreList() {
			var list = document.querySelector(".cat-tree__list--root");
			if (list && typeof data.listY === "number") list.scrollTop = data.listY;
		}

		function restorePage() {
			if (typeof data.pageY === "number") window.scrollTo(0, data.pageY);
		}

		function reveal(clearSaved) {
			restoreList();
			restorePage();
			if (clearSaved) {
				try { sessionStorage.removeItem(key); } catch (error) {}
			}
			root.classList.remove("os-cat-scroll-hold");
			root.classList.add("os-cat-scroll-ready");
		}

		var observer = new MutationObserver(restoreList);
		observer.observe(root, { childList: true, subtree: true });

		document.addEventListener("DOMContentLoaded", function () {
			observer.disconnect();
			reveal(true);
		});
		window.setTimeout(function () { reveal(false); }, 1200);
	})();
	</script>
	<?php
}
add_action( 'wp_head', 'os_cat_nav_scroll_boot', 1 );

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

	if ( function_exists( 'is_product_taxonomy' ) && is_product_taxonomy() ) {
		$term = get_queried_object();
		if ( $term instanceof WP_Term && 'product_cat' === $term->taxonomy ) {
			$parts['title'] = $term->name;
		}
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
	remove_action( 'woocommerce_cart_collaterals', 'woocommerce_cross_sell_display' );
}
add_action( 'wp', 'os_woocommerce_setup' );

/**
 * После обновления корзины прячем кадр, пока не вернём прежнюю прокрутку.
 */
function os_cart_scroll_restore_script() {
	if ( ! function_exists( 'is_cart' ) || ! is_cart() ) {
		return;
	}
	?>
	<style id="os-cart-scroll-critical">
		html.os-cart-scroll-hold { background: #f4f0e8; }
		html.os-cart-scroll-hold body { opacity: 0; }
	</style>
	<script>
	(function () {
		var root = document.documentElement;
		try {
			var raw = sessionStorage.getItem("osCartScroll");
			if (raw === null) return;
			var top = parseInt(raw, 10);
			if (isNaN(top) || top <= 0) return;
			if ("scrollRestoration" in history) history.scrollRestoration = "manual";
			root.classList.add("os-cart-scroll-hold");

			function restore() {
				window.scrollTo(0, top);
			}

			function pinNotices() {
				document.querySelectorAll(".woocommerce-message, .woocommerce-error, .woocommerce-info").forEach(function (notice) {
					notice.focus = function () {
						HTMLElement.prototype.focus.call(notice, { preventScroll: true });
					};
				});
			}

			function reveal() {
				restore();
				pinNotices();
				root.classList.remove("os-cart-scroll-hold");
			}

			restore();
			document.addEventListener("DOMContentLoaded", reveal);
			window.addEventListener("load", restore);
			window.setTimeout(reveal, 1200);
		} catch (error) {
			root.classList.remove("os-cart-scroll-hold");
		}
	})();
	</script>
	<?php
}
add_action( 'wp_head', 'os_cart_scroll_restore_script', 1 );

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
