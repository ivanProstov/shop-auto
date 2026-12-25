<?php
/**
 * Витрина WooCommerce: ссылки, карточки и поиск по товарам.
 *
 * @package Os
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * URL каталога WooCommerce.
 *
 * @return string
 */
function os_shop_url() {
	if ( function_exists( 'wc_get_page_permalink' ) ) {
		$url = wc_get_page_permalink( 'shop' );
		if ( $url ) {
			return $url;
		}
	}

	return home_url( '/shop/' );
}

/**
 * URL страницы каталога рубрик.
 *
 * @return string
 */
function os_catalog_url() {
	return os_page_url( 'catalog' );
}

/**
 * URL опубликованной страницы по ярлыку.
 *
 * @param string $slug Ярлык страницы.
 * @return string
 */
function os_page_url( $slug ) {
	$page = get_page_by_path( $slug );
	if ( $page instanceof WP_Post ) {
		return get_permalink( $page );
	}

	return home_url( '/' . ltrim( $slug, '/' ) . '/' );
}

/**
 * Видимость категории: visible, hide_in_grid или hidden.
 *
 * @param int|WP_Term $term Категория или её ID.
 * @return string
 */
function os_product_cat_visibility( $term ) {
	$term_id = $term instanceof WP_Term ? (int) $term->term_id : (int) $term;
	if ( $term_id <= 0 ) {
		return 'visible';
	}

	$value = (string) get_term_meta( $term_id, 'os_cat_visibility', true );
	if ( in_array( $value, array( 'visible', 'hide_in_grid', 'hidden' ), true ) ) {
		return $value;
	}

	if ( get_term_meta( $term_id, 'hide_in_grid', true ) ) {
		return 'hide_in_grid';
	}

	return 'visible';
}

/**
 * Категория скрыта в сетке, но доступна по прямой ссылке.
 *
 * @param int|WP_Term $term Категория или её ID.
 * @return bool
 */
function os_product_cat_is_hidden_in_grid( $term ) {
	return 'hide_in_grid' === os_product_cat_visibility( $term );
}

/**
 * Категория полностью скрыта: нет в сетке и нет по прямой ссылке.
 *
 * @param int|WP_Term $term Категория или её ID.
 * @return bool
 */
function os_product_cat_is_fully_hidden( $term ) {
	return 'hidden' === os_product_cat_visibility( $term );
}

/**
 * Категории товаров WooCommerce для витрины.
 *
 * По умолчанию не отдаёт полностью скрытые рубрики.
 * Рубрики с hide_in_grid остаются в списке: их убирает только сетка catalog.php.
 *
 * @param array<string, mixed> $args {
 *     @type bool     $include_hidden_in_grid Включать категории, скрытые в сетке.
 *     @type bool     $include_fully_hidden   Включать полностью скрытые категории.
 *     @type int|null $parent                 Если задан, вернуть только прямых потомков.
 * }
 * @return array<int, WP_Term>
 */
function os_product_categories( $args = array() ) {
	$args = wp_parse_args(
		$args,
		array(
			'include_hidden_in_grid' => true,
			'include_fully_hidden'   => false,
			'parent'                 => null,
		)
	);

	$exclude = array();
	$default = (int) get_option( 'default_product_cat' );
	if ( $default ) {
		$exclude[] = $default;
	}

	$query = array(
		'taxonomy'   => 'product_cat',
		'hide_empty' => false,
		'exclude'    => $exclude,
	);

	if ( null !== $args['parent'] ) {
		$query['parent'] = (int) $args['parent'];
	}

	$terms = get_terms( $query );

	if ( is_wp_error( $terms ) || ! is_array( $terms ) ) {
		return array();
	}

	$visible = array();
	foreach ( $terms as $term ) {
		$state = os_product_cat_visibility( $term );
		if ( 'hidden' === $state && empty( $args['include_fully_hidden'] ) ) {
			continue;
		}
		if ( 'hide_in_grid' === $state && empty( $args['include_hidden_in_grid'] ) ) {
			continue;
		}
		$visible[] = $term;
	}

	return $visible;
}

/**
 * Прямые потомки рубрики через get_terms(..., parent).
 *
 * @param int                  $parent_id ID родительской категории.
 * @param array<string, mixed> $args      Те же флаги видимости, что у os_product_categories().
 * @return array<int, WP_Term>
 */
function os_product_cat_children( $parent_id, $args = array() ) {
	$args['parent'] = (int) $parent_id;
	return os_product_categories( $args );
}

/**
 * Подпись числа товаров в рубрике.
 *
 * @param int $count Количество товаров.
 * @return string
 */
function os_product_cat_count_label( $count ) {
	$count  = (int) $count;
	$mod100 = $count % 100;
	$mod10  = $count % 10;

	if ( $mod100 > 10 && $mod100 < 20 ) {
		return sprintf( __( '%d товаров', 'os' ), $count );
	}
	if ( 1 === $mod10 ) {
		return sprintf( __( '%d товар', 'os' ), $count );
	}
	if ( $mod10 > 1 && $mod10 < 5 ) {
		return sprintf( __( '%d товара', 'os' ), $count );
	}

	return sprintf( __( '%d товаров', 'os' ), $count );
}

/**
 * Вложенный список подкатегорий каталога до четвёртого уровня.
 *
 * Дерево строится через get_terms с parent. Картинки берутся из thumbnail_id.
 * Уровень 2 — строки с небольшой миниатюрой. Уровни 3 и 4 — текстовые подменю.
 *
 * @param int $parent_id ID родителя.
 * @param int $level     Текущий уровень, начиная со 2.
 * @param int $max_level Максимальная глубина дерева.
 */
function os_render_product_cat_children( $parent_id, $level = 2, $max_level = 4 ) {
	if ( $level > $max_level ) {
		return;
	}

	$children = os_product_cat_children(
		(int) $parent_id,
		array(
			'include_hidden_in_grid' => false,
		)
	);
	if ( ! $children ) {
		return;
	}

	$list_class = 2 === (int) $level ? 'catalog-tree catalog-tree--branch' : 'catalog-tree catalog-tree--flyout';
	echo '<ul class="' . esc_attr( $list_class ) . '" data-cat-level="' . esc_attr( (string) $level ) . '">';

	foreach ( $children as $child ) {
		$term_link = get_term_link( $child );
		if ( is_wp_error( $term_link ) ) {
			continue;
		}

		$grandchildren = ( $level < $max_level )
			? os_product_cat_children(
				(int) $child->term_id,
				array(
					'include_hidden_in_grid' => false,
				)
			)
			: array();
		$item_class    = 'catalog-tree__item' . ( $grandchildren ? ' has-children' : '' );

		echo '<li class="' . esc_attr( $item_class ) . '">';
		echo '<div class="catalog-tree__row">';
		echo '<a class="catalog-tree__link" href="' . esc_url( $term_link ) . '">';
		if ( 2 === (int) $level ) {
			echo '<img class="catalog-tree__thumb" src="' . esc_url( os_product_category_image( $child ) ) . '" alt="">';
		}
		echo '<span>' . esc_html( $child->name ) . '</span>';
		echo '</a>';
		if ( $grandchildren ) {
			echo '<button class="catalog-tree__toggle" type="button" aria-expanded="false">';
			echo '<span class="sr-only">' . esc_html( sprintf( __( 'Показать подкатегории: %s', 'os' ), $child->name ) ) . '</span>';
			echo '</button>';
		}
		echo '</div>';

		if ( $grandchildren ) {
			os_render_product_cat_children( (int) $child->term_id, $level + 1, $max_level );
		}

		echo '</li>';
	}

	echo '</ul>';
}

/**
 * Вложенный список подрубрик для сетки шапки.
 *
 * Дерево строится через get_terms с parent, как на странице каталога.
 *
 * @param int $parent_id ID родителя.
 * @param int $level     Текущий уровень, начиная со 2.
 * @param int $max_level Максимальная глубина дерева.
 */
function os_render_header_product_cat_branch( $parent_id, $level = 2, $max_level = 4 ) {
	if ( $level > $max_level ) {
		return;
	}

	$children = os_product_cat_children(
		(int) $parent_id,
		array(
			'include_hidden_in_grid' => false,
		)
	);
	if ( ! $children ) {
		return;
	}

	echo '<ul class="catalog-mega__list" data-cat-level="' . esc_attr( (string) $level ) . '">';

	foreach ( $children as $child ) {
		$term_link = get_term_link( $child );
		if ( is_wp_error( $term_link ) ) {
			continue;
		}

		$grandchildren = ( $level < $max_level )
			? os_product_cat_children(
				(int) $child->term_id,
				array(
					'include_hidden_in_grid' => false,
				)
			)
			: array();
		$item_class    = $grandchildren ? 'has-children' : '';

		echo '<li' . ( $item_class ? ' class="' . esc_attr( $item_class ) . '"' : '' ) . '>';
		echo '<a href="' . esc_url( $term_link ) . '">' . esc_html( $child->name ) . '</a>';

		if ( $grandchildren ) {
			os_render_header_product_cat_branch( (int) $child->term_id, $level + 1, $max_level );
		}

		echo '</li>';
	}

	echo '</ul>';
}

/**
 * Сетка категорий в шапке до четвёртого уровня.
 *
 * Использует ту же выборку get_terms с parent, что и страница каталога.
 *
 * @param int $max_level Максимальная глубина дерева.
 */
function os_render_header_product_cat_tree( $max_level = 4 ) {
	$categories = os_product_categories(
		array(
			'parent'                 => 0,
			'include_hidden_in_grid' => false,
		)
	);

	if ( ! $categories ) {
		return;
	}

	echo '<div class="catalog-mega__grid" data-cat-level="1" data-header-catalog-tree>';

	foreach ( $categories as $category ) {
		$term_link = get_term_link( $category );
		if ( is_wp_error( $term_link ) ) {
			continue;
		}

		$children  = ( $max_level > 1 )
			? os_product_cat_children(
				(int) $category->term_id,
				array(
					'include_hidden_in_grid' => false,
				)
			)
			: array();
		$col_class = 'catalog-mega__col' . ( $children ? ' has-children' : '' );

		echo '<section class="' . esc_attr( $col_class ) . '">';
		echo '<a class="catalog-mega__heading" href="' . esc_url( $term_link ) . '">';
		echo '<img src="' . esc_url( os_product_category_image( $category ) ) . '" alt="">';
		echo '<span>' . esc_html( $category->name ) . '</span>';
		echo '</a>';

		if ( $children ) {
			os_render_header_product_cat_branch( (int) $category->term_id, 2, $max_level );
		}

		echo '</section>';
	}

	echo '</div>';
}

/**
 * Картинка категории: файл темы по ярлыку или запасное фото склада.
 *
 * @param WP_Term|string $term Категория или её ярлык.
 * @return string
 */
function os_product_category_image( $term ) {
	$slug = $term instanceof WP_Term ? $term->slug : (string) $term;

	if ( $term instanceof WP_Term ) {
		$thumbnail_id = (int) get_term_meta( $term->term_id, 'thumbnail_id', true );
		if ( $thumbnail_id ) {
			$url = wp_get_attachment_image_url( $thumbnail_id, 'large' );
			if ( $url ) {
				return $url;
			}
		}
	} elseif ( $slug ) {
		$found = get_term_by( 'slug', $slug, 'product_cat' );
		if ( $found instanceof WP_Term ) {
			$thumbnail_id = (int) get_term_meta( $found->term_id, 'thumbnail_id', true );
			if ( $thumbnail_id ) {
				$url = wp_get_attachment_image_url( $thumbnail_id, 'large' );
				if ( $url ) {
					return $url;
				}
			}
		}
	}

	$map  = array(
		'to-i-filtry'     => 'part-filter.jpg',
		'то-и-фильтры'    => 'part-filter.jpg',
		'tormoza'         => 'part-brake.jpg',
		'тормоза'         => 'part-brake.jpg',
		'podveska'        => 'part-shock.jpg',
		'подвеска'        => 'part-shock.jpg',
		'dvigatel'        => 'part-engine.jpg',
		'двигатель'       => 'part-engine.jpg',
		'elektrika'       => 'part-electric.jpg',
		'электрика'       => 'part-electric.jpg',
		'masla'           => 'part-oil.jpg',
		'масла'           => 'part-oil.jpg',
		'kuzov'           => 'car-sedan.jpg',
		'кузов'           => 'car-sedan.jpg',
		'akkumuliatory'   => 'part-electric.jpg',
		'akkumulyatory'   => 'part-electric.jpg',
		'аккумуляторы'    => 'part-electric.jpg',
		'avtohimiya'      => 'part-oil.jpg',
		'auto-himiya'     => 'part-oil.jpg',
		'автохимия'       => 'part-oil.jpg',
		'instrument'      => 'workshop.jpg',
		'инструмент'      => 'workshop.jpg',
		'shiny-i-diski'   => 'car-suv.jpg',
		'шины-и-диски'    => 'car-suv.jpg',
		'avtozvuk'        => 'part-electric.jpg',
		'автозвук'        => 'part-electric.jpg',
		'transmissiya'    => 'workshop.jpg',
		'трансмиссия'     => 'workshop.jpg',
	);

	$file = isset( $map[ $slug ] ) ? $map[ $slug ] : 'workshop.jpg';

	return os_img( $file );
}

/**
 * URL страницы раздела каталога.
 *
 * @param string $category_id Идентификатор витринной категории.
 * @return string
 */
function os_section_url( $category_id ) {
	$map = array(
		'to'           => 'to-i-filtry',
		'brakes'       => 'tormoza',
		'oils'         => 'masla',
		'electric'     => 'elektrika',
		'suspension'   => 'podveska',
		'engine'       => 'dvigatel',
		'body'         => 'kuzov',
		'transmission' => 'transmissiya',
	);

	if ( isset( $map[ $category_id ] ) ) {
		return os_page_url( $map[ $category_id ] );
	}

	return os_shop_url();
}

/**
 * Картинка товара: миниатюра WooCommerce или запасной файл темы.
 *
 * @param WC_Product|null $product Товар.
 * @return string
 */
function os_product_image_url( $product ) {
	if ( $product instanceof WC_Product ) {
		$image_id = $product->get_image_id();
		if ( $image_id ) {
			$url = wp_get_attachment_image_url( $image_id, 'medium' );
			if ( $url ) {
				return $url;
			}
		}
	}

	return os_img( 'part-filter.jpg' );
}

/**
 * Фото карточки: главное изображение и галерея, иначе запасная картинка.
 *
 * @param WC_Product $product Товар.
 * @return array<int, array{full: string, thumb: string, alt: string}>
 */
function os_product_gallery_items( $product ) {
	$items = array();
	$ids   = array();

	if ( $product instanceof WC_Product ) {
		$main_id = (int) $product->get_image_id();
		if ( $main_id ) {
			$ids[] = $main_id;
		}
		foreach ( $product->get_gallery_image_ids() as $gallery_id ) {
			$gallery_id = (int) $gallery_id;
			if ( $gallery_id && ! in_array( $gallery_id, $ids, true ) ) {
				$ids[] = $gallery_id;
			}
		}
	}

	foreach ( $ids as $image_id ) {
		$full  = wp_get_attachment_image_url( $image_id, 'large' );
		$thumb = wp_get_attachment_image_url( $image_id, 'thumbnail' );
		if ( ! $full ) {
			continue;
		}
		$alt     = (string) get_post_meta( $image_id, '_wp_attachment_image_alt', true );
		$items[] = array(
			'full'  => $full,
			'thumb' => $thumb ? $thumb : $full,
			'alt'   => $alt,
		);
	}

	if ( ! $items ) {
		$fallback = os_product_image_url( $product );
		$items[]  = array(
			'full'  => $fallback,
			'thumb' => $fallback,
			'alt'   => $product instanceof WC_Product ? $product->get_name() : '',
		);
	}

	return $items;
}

/**
 * Идентификаторы избранного из cookie.
 *
 * @return array<int, int>
 */
function os_wishlist_cookie_ids() {
	$raw = isset( $_COOKIE['os_wishlist'] ) ? sanitize_text_field( wp_unslash( $_COOKIE['os_wishlist'] ) ) : '';
	if ( '' === $raw ) {
		return array();
	}

	$ids = array();
	foreach ( explode( ',', $raw ) as $part ) {
		$id = absint( $part );
		if ( $id ) {
			$ids[] = $id;
		}
	}

	return array_values( array_unique( $ids ) );
}

/**
 * Сохраняет избранное в cookie.
 *
 * @param array<int, int> $ids ID товаров.
 */
function os_wishlist_set_cookie( $ids ) {
	$ids   = array_values( array_unique( array_filter( array_map( 'absint', $ids ) ) ) );
	$value = implode( ',', $ids );
	setcookie( 'os_wishlist', $value, time() + YEAR_IN_SECONDS, COOKIEPATH ? COOKIEPATH : '/', COOKIE_DOMAIN, is_ssl(), false );
	$_COOKIE['os_wishlist'] = $value;
}

/**
 * Текущий список избранного: user meta у вошедшего, иначе cookie.
 *
 * @return array<int, int>
 */
function os_wishlist_ids() {
	$cookie = os_wishlist_cookie_ids();

	if ( is_user_logged_in() ) {
		$saved = get_user_meta( get_current_user_id(), '_os_wishlist', true );
		$saved = is_array( $saved ) ? array_values( array_unique( array_filter( array_map( 'absint', $saved ) ) ) ) : array();
		$ids   = array_values( array_unique( array_merge( $saved, $cookie ) ) );
		if ( $ids !== $saved ) {
			update_user_meta( get_current_user_id(), '_os_wishlist', $ids );
		}
		return $ids;
	}

	return $cookie;
}

/**
 * Товар уже в избранном.
 *
 * @param int $product_id ID товара.
 * @return bool
 */
function os_wishlist_has( $product_id ) {
	return in_array( absint( $product_id ), os_wishlist_ids(), true );
}

/**
 * Добавляет или убирает товар из избранного.
 */
function os_ajax_wishlist_toggle() {
	check_ajax_referer( 'os_wishlist', 'nonce' );

	$product_id = isset( $_POST['product_id'] ) ? absint( wp_unslash( $_POST['product_id'] ) ) : 0;
	$product    = $product_id ? wc_get_product( $product_id ) : null;
	if ( ! $product instanceof WC_Product ) {
		wp_send_json_error( array( 'message' => __( 'Товар не найден', 'os' ) ), 404 );
	}

	$ids = os_wishlist_ids();
	$on  = in_array( $product_id, $ids, true );
	if ( $on ) {
		$ids = array_values( array_diff( $ids, array( $product_id ) ) );
		$on  = false;
	} else {
		$ids[] = $product_id;
		$on    = true;
	}

	if ( is_user_logged_in() ) {
		update_user_meta( get_current_user_id(), '_os_wishlist', $ids );
	}
	os_wishlist_set_cookie( $ids );

	wp_send_json_success(
		array(
			'inWishlist' => $on,
			'ids'        => $ids,
			'label'      => $on ? __( 'В избранном', 'os' ) : __( 'Добавить в избранное', 'os' ),
		)
	);
}
add_action( 'wp_ajax_os_wishlist_toggle', 'os_ajax_wishlist_toggle' );
add_action( 'wp_ajax_nopriv_os_wishlist_toggle', 'os_ajax_wishlist_toggle' );

/**
 * Счётчик корзины в шапке после AJAX-добавления.
 *
 * @param array<string, string> $fragments Фрагменты WooCommerce.
 * @return array<string, string>
 */
function os_cart_count_fragment( $fragments ) {
	$count = ( function_exists( 'WC' ) && WC()->cart ) ? (int) WC()->cart->get_cart_contents_count() : 0;
	$fragments['span.cart-btn__count'] = '<span class="cart-btn__count" data-cart-count>' . $count . '</span>';
	return $fragments;
}
add_filter( 'woocommerce_add_to_cart_fragments', 'os_cart_count_fragment' );

/**
 * Подпись остатка.
 *
 * @param WC_Product $product Товар.
 * @return string
 */
function os_product_stock_label( $product ) {
	if ( ! $product instanceof WC_Product ) {
		return __( 'Под заказ', 'os' );
	}

	if ( ! $product->is_in_stock() ) {
		return __( 'Под заказ', 'os' );
	}

	if ( $product->managing_stock() ) {
		$qty = (int) $product->get_stock_quantity();
		if ( $qty > 0 ) {
			return sprintf(
				/* translators: %d stock quantity */
				__( '%d шт.', 'os' ),
				$qty
			);
		}
	}

	return __( 'В наличии', 'os' );
}

/**
 * Текущий товар WooCommerce из цикла.
 *
 * @return WC_Product|null
 */
function os_loop_product() {
	$product = wc_get_product( get_the_ID() );
	return $product instanceof WC_Product ? $product : null;
}

/**
 * Поиск по витрине всегда идёт среди товаров.
 *
 * @param WP_Query $query Запрос.
 */
function os_search_products_only( $query ) {
	if ( is_admin() || ! $query->is_main_query() || ! $query->is_search() ) {
		return;
	}

	$query->set( 'post_type', 'product' );
}
add_action( 'pre_get_posts', 'os_search_products_only' );

/**
 * Ищет товары ещё и по артикулу WooCommerce.
 *
 * @param string   $search SQL поиска.
 * @param WP_Query $query  Запрос.
 * @return string
 */
function os_search_product_sku( $search, $query ) {
	global $wpdb;

	if ( is_admin() || ! $query->is_main_query() || ! $query->is_search() ) {
		return $search;
	}

	$term = $query->get( 's' );
	if ( ! is_string( $term ) || '' === $term ) {
		return $search;
	}

	$like    = '%' . $wpdb->esc_like( $term ) . '%';
	$sku_sql = $wpdb->prepare(
		"{$wpdb->posts}.ID IN (SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_sku' AND meta_value LIKE %s)",
		$like
	);

	if ( $search ) {
		$inner  = preg_replace( '/^\s*AND\s*/', '', $search );
		$search = ' AND ( ' . $inner . ' OR (' . $sku_sql . ') )';
	} else {
		$search = ' AND ( ' . $sku_sql . ' )';
	}

	return $search;
}
add_filter( 'posts_search', 'os_search_product_sku', 20, 2 );

/**
 * Страница /catalog/ занимает ярлык, поэтому архивы рубрик
 * /catalog/имя-рубрики/ добавляем отдельными правилами.
 */
function os_catalog_category_rewrites() {
	add_rewrite_rule( '^catalog/([^/]+)/page/?([0-9]{1,})/?$', 'index.php?product_cat=$matches[1]&paged=$matches[2]', 'top' );
	add_rewrite_rule( '^catalog/([^/]+)/?$', 'index.php?product_cat=$matches[1]', 'top' );
}
add_action( 'init', 'os_catalog_category_rewrites' );

/**
 * Старые кириллические адреса рубрик ведут на латинские ярлыки.
 */
function os_redirect_cyrillic_catalog_slugs() {
	$raw  = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '';
	$path = rawurldecode( (string) wp_parse_url( $raw, PHP_URL_PATH ) );
	if ( ! preg_match( '#^/catalog/([^/]+)(/.*)?$#u', $path, $matches ) ) {
		return;
	}

	$map = array(
		'то-и-фильтры'  => 'to-i-filtry',
		'тормоза'       => 'tormoza',
		'масла'         => 'masla',
		'электрика'     => 'elektrika',
		'подвеска'      => 'podveska',
		'кузов'         => 'kuzov',
		'аккумуляторы'  => 'akkumulyatory',
		'автохимия'     => 'auto-himiya',
		'инструмент'    => 'instrument',
		'шины-и-диски'  => 'shiny-i-diski',
		'автозвук'      => 'avtozvuk',
		'двигатель'     => 'dvigatel',
	);

	$slug = $matches[1];
	if ( ! isset( $map[ $slug ] ) ) {
		return;
	}

	$rest = isset( $matches[2] ) ? $matches[2] : '/';
	wp_safe_redirect( home_url( '/catalog/' . $map[ $slug ] . $rest ), 301 );
	exit;
}
add_action( 'template_redirect', 'os_redirect_cyrillic_catalog_slugs', 1 );

/**
 * Поле видимости на форме новой категории.
 */
function os_product_cat_add_visibility_field() {
	?>
	<div class="form-field term-os-cat-visibility-wrap">
		<label for="os_cat_visibility"><?php esc_html_e( 'Видимость категории', 'os' ); ?></label>
		<select name="os_cat_visibility" id="os_cat_visibility">
			<option value="visible"><?php esc_html_e( 'Видимая — в сетке каталога и по прямой ссылке', 'os' ); ?></option>
			<option value="hide_in_grid"><?php esc_html_e( 'Скрытая с сайта — нет в сетке, открывается по прямой ссылке', 'os' ); ?></option>
			<option value="hidden"><?php esc_html_e( 'Полностью скрытая — нет в сетке и по прямой ссылке', 'os' ); ?></option>
		</select>
		<p><?php esc_html_e( 'Состояние «скрытая с сайта» записывает поле hide_in_grid. Прямой адрес /catalog/имя-рубрики/ при этом продолжает открываться.', 'os' ); ?></p>
		<?php wp_nonce_field( 'os_save_product_cat_visibility', 'os_cat_visibility_nonce' ); ?>
	</div>
	<?php
}
add_action( 'product_cat_add_form_fields', 'os_product_cat_add_visibility_field' );

/**
 * Поле видимости в карточке категории.
 *
 * @param WP_Term $term Категория.
 */
function os_product_cat_edit_visibility_field( $term ) {
	$current = os_product_cat_visibility( $term );
	?>
	<tr class="form-field term-os-cat-visibility-wrap">
		<th scope="row">
			<label for="os_cat_visibility"><?php esc_html_e( 'Видимость категории', 'os' ); ?></label>
		</th>
		<td>
			<select name="os_cat_visibility" id="os_cat_visibility">
				<option value="visible" <?php selected( $current, 'visible' ); ?>><?php esc_html_e( 'Видимая — в сетке каталога и по прямой ссылке', 'os' ); ?></option>
				<option value="hide_in_grid" <?php selected( $current, 'hide_in_grid' ); ?>><?php esc_html_e( 'Скрытая с сайта — нет в сетке, открывается по прямой ссылке', 'os' ); ?></option>
				<option value="hidden" <?php selected( $current, 'hidden' ); ?>><?php esc_html_e( 'Полностью скрытая — нет в сетке и по прямой ссылке', 'os' ); ?></option>
			</select>
			<p class="description"><?php esc_html_e( 'Состояние «скрытая с сайта» записывает поле hide_in_grid. Прямой адрес /catalog/имя-рубрики/ при этом продолжает открываться.', 'os' ); ?></p>
			<?php wp_nonce_field( 'os_save_product_cat_visibility', 'os_cat_visibility_nonce' ); ?>
		</td>
	</tr>
	<?php
}
add_action( 'product_cat_edit_form_fields', 'os_product_cat_edit_visibility_field' );

/**
 * Сохраняет видимость категории из админки.
 *
 * @param int $term_id ID категории.
 */
function os_save_product_cat_visibility( $term_id ) {
	if ( ! current_user_can( 'manage_product_terms' ) && ! current_user_can( 'manage_categories' ) ) {
		return;
	}

	if ( isset( $_POST['os_cat_visibility_nonce'] ) && ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['os_cat_visibility_nonce'] ) ), 'os_save_product_cat_visibility' ) ) {
		return;
	}

	$visibility = isset( $_POST['os_cat_visibility'] ) ? sanitize_key( wp_unslash( $_POST['os_cat_visibility'] ) ) : 'visible';
	if ( ! in_array( $visibility, array( 'visible', 'hide_in_grid', 'hidden' ), true ) ) {
		$visibility = 'visible';
	}

	update_term_meta( $term_id, 'os_cat_visibility', $visibility );

	if ( 'hide_in_grid' === $visibility ) {
		update_term_meta( $term_id, 'hide_in_grid', '1' );
	} else {
		delete_term_meta( $term_id, 'hide_in_grid' );
	}
}
add_action( 'created_product_cat', 'os_save_product_cat_visibility' );
add_action( 'edited_product_cat', 'os_save_product_cat_visibility' );
add_action( 'edit_product_cat', 'os_save_product_cat_visibility' );

/**
 * Полностью скрытая категория отдаёт 404 по прямому URL.
 */
function os_block_fully_hidden_product_cat() {
	if ( ! is_tax( 'product_cat' ) ) {
		return;
	}

	$term = get_queried_object();
	if ( ! $term instanceof WP_Term || ! os_product_cat_is_fully_hidden( $term ) ) {
		return;
	}

	global $wp_query;
	$wp_query->set_404();
	status_header( 404 );
	nocache_headers();
}
add_action( 'template_redirect', 'os_block_fully_hidden_product_cat', 2 );

/**
 * Убирает скрытые категории из меню WordPress.
 *
 * @param array<int, WP_Post> $items Пункты меню.
 * @return array<int, WP_Post>
 */
function os_filter_hidden_cats_from_menu( $items ) {
	if ( is_admin() || ! is_array( $items ) ) {
		return $items;
	}

	$filtered = array();
	foreach ( $items as $item ) {
		if ( isset( $item->object, $item->object_id ) && 'product_cat' === $item->object ) {
			$state = os_product_cat_visibility( (int) $item->object_id );
			if ( 'visible' !== $state ) {
				continue;
			}
		}
		$filtered[] = $item;
	}

	return $filtered;
}
add_filter( 'wp_nav_menu_objects', 'os_filter_hidden_cats_from_menu' );

