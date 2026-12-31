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
 * На витрине белорусский рубль показываем кодом BYN.
 *
 * @param string $symbol   Символ валюты.
 * @param string $currency Код валюты.
 * @return string
 */
function os_byn_currency_symbol( $symbol, $currency ) {
	if ( 'BYN' === $currency ) {
		return 'BYN';
	}

	return $symbol;
}
add_filter( 'woocommerce_currency_symbol', 'os_byn_currency_symbol', 10, 2 );

/**
 * Цена на витрине: число, пробел, валюта.
 *
 * @return string
 */
function os_woocommerce_price_format() {
	return '%2$s&nbsp;%1$s';
}
add_filter( 'woocommerce_price_format', 'os_woocommerce_price_format' );

/**
 * Пустая или нулевая цена: на витрине её не показываем числом.
 *
 * @param float|string|null $amount Сумма.
 * @return bool
 */
function os_price_is_empty( $amount ) {
	return null === $amount || '' === $amount || (float) $amount <= 0;
}

/**
 * Подпись вместо нулевой цены.
 *
 * @return string
 */
function os_price_on_request_label() {
	return __( 'Нет в наличии', 'os' );
}

/**
 * Единая текстовая цена витрины.
 *
 * @param float|string|null $amount           Сумма.
 * @param bool              $zero_as_request  Для цены товара ноль заменяется подписью. Для фильтра цены ноль остаётся числом.
 * @return string
 */
function os_format_price( $amount, $zero_as_request = true ) {
	if ( $zero_as_request && os_price_is_empty( $amount ) ) {
		return os_price_on_request_label();
	}

	$symbol = function_exists( 'get_woocommerce_currency_symbol' ) ? get_woocommerce_currency_symbol() : 'BYN';

	return os_compact_price_number( $amount ) . ' ' . $symbol;
}

/**
 * Единая HTML-цена витрины.
 *
 * @param float|string|null $amount Сумма.
 * @return string
 */
function os_format_price_html( $amount ) {
	if ( os_price_is_empty( $amount ) ) {
		return '<span class="os-price-request">' . esc_html( os_price_on_request_label() ) . '</span>';
	}

	return os_card_price_amount_html( $amount );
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
 * Рабочий адрес рубрики: /catalog/ярлык/.
 *
 * Иерархический get_term_link даёт путь через родителей,
 * а правила сайта открывают только плоский адрес рубрики.
 *
 * @param WP_Term|int|string $term Рубрика, её ID или ярлык.
 * @return string
 */
function os_product_cat_url( $term ) {
	if ( is_numeric( $term ) ) {
		$term = get_term( (int) $term, 'product_cat' );
	} elseif ( is_string( $term ) ) {
		$term = get_term_by( 'slug', $term, 'product_cat' );
	}

	if ( ! $term instanceof WP_Term || 'product_cat' !== $term->taxonomy ) {
		return os_catalog_url();
	}

	return home_url( '/catalog/' . $term->slug . '/' );
}

/**
 * Подменяет иерархический permalink рубрики на плоский рабочий адрес.
 *
 * @param string  $url      Исходный адрес.
 * @param WP_Term $term     Рубрика.
 * @param string  $taxonomy Таксономия.
 * @return string
 */
function os_product_cat_term_link( $url, $term, $taxonomy ) {
	if ( 'product_cat' !== $taxonomy || ! $term instanceof WP_Term ) {
		return $url;
	}

	return os_product_cat_url( $term );
}
add_filter( 'term_link', 'os_product_cat_term_link', 10, 3 );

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

	return os_product_cat_apply_vehicle_counts( $visible );
}

/**
 * Автомобиль, по которому нужно пересчитать счётчики рубрик.
 *
 * @return array<string, string>|null
 */
function os_product_cat_count_vehicle() {
	if ( function_exists( 'os_fitment_enabled' ) && ! os_fitment_enabled() ) {
		return null;
	}

	if ( function_exists( 'os_picker_current_vehicle' ) ) {
		return os_picker_current_vehicle();
	}

	return function_exists( 'os_current_vehicle' ) ? os_current_vehicle() : null;
}

/**
 * Количество подходящих товаров в каждой рубрике, включая подрубрики.
 *
 * @param array<string, string> $vehicle Автомобиль.
 * @return array<int, int>
 */
function os_product_cat_vehicle_counts( $vehicle ) {
	static $cache = array();

	$key = wp_json_encode( $vehicle );
	if ( isset( $cache[ $key ] ) ) {
		return $cache[ $key ];
	}

	$ids = function_exists( 'os_picker_matching_product_ids' ) ? os_picker_matching_product_ids( $vehicle ) : array();
	if ( ! $ids || array( 0 ) === $ids ) {
		$cache[ $key ] = array();
		return $cache[ $key ];
	}

	global $wpdb;

	$id_list = implode( ',', array_map( 'intval', $ids ) );
	$rows    = $wpdb->get_results(
		"SELECT tr.object_id, tt.term_id
		FROM {$wpdb->term_relationships} tr
		INNER JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id
		WHERE tt.taxonomy = 'product_cat' AND tr.object_id IN ({$id_list})"
	); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared

	$parents = array();
	$terms   = get_terms(
		array(
			'taxonomy'   => 'product_cat',
			'hide_empty' => false,
		)
	);
	if ( ! is_wp_error( $terms ) ) {
		foreach ( $terms as $term ) {
			$parents[ (int) $term->term_id ] = (int) $term->parent;
		}
	}

	$sets = array();
	foreach ( (array) $rows as $row ) {
		$product_id = (int) $row->object_id;
		$term_id    = (int) $row->term_id;
		while ( $term_id ) {
			$sets[ $term_id ][ $product_id ] = true;
			$term_id = isset( $parents[ $term_id ] ) ? $parents[ $term_id ] : 0;
		}
	}

	$counts = array();
	foreach ( $sets as $term_id => $products ) {
		$counts[ (int) $term_id ] = count( $products );
	}

	$cache[ $key ] = $counts;
	return $counts;
}

/**
 * Подменяет count рубрик на число товаров, подходящих к выбранной машине.
 *
 * @param array<int, WP_Term> $terms Рубрики.
 * @return array<int, WP_Term>
 */
function os_product_cat_apply_vehicle_counts( $terms ) {
	if ( is_admin() ) {
		return $terms;
	}

	$vehicle = os_product_cat_count_vehicle();
	if ( ! $vehicle || ! $terms ) {
		return $terms;
	}

	$counts = os_product_cat_vehicle_counts( $vehicle );
	foreach ( $terms as $term ) {
		$term_id     = (int) $term->term_id;
		$term->count = isset( $counts[ $term_id ] ) ? (int) $counts[ $term_id ] : 0;
	}

	return $terms;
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
 * Текущая рубрика каталога на архиве product_cat.
 *
 * @return WP_Term|null
 */
function os_current_product_cat() {
	if ( ! function_exists( 'is_product_taxonomy' ) || ! is_product_taxonomy() ) {
		return null;
	}

	$term = get_queried_object();
	if ( ! $term instanceof WP_Term || 'product_cat' !== $term->taxonomy ) {
		return null;
	}

	return $term;
}

/**
 * Верхняя рубрика раздела: сама категория, если она корневая.
 *
 * @param WP_Term $term Текущая рубрика.
 * @return WP_Term
 */
function os_product_cat_top_ancestor( $term ) {
	$guard = 0;

	while ( $term instanceof WP_Term && (int) $term->parent > 0 && $guard < 8 ) {
		$parent = get_term( (int) $term->parent, 'product_cat' );
		if ( ! $parent instanceof WP_Term ) {
			break;
		}
		$term = $parent;
		++$guard;
	}

	return $term;
}

/**
 * Родители текущей рубрики: их нужно раскрыть, чтобы текущая была видна.
 *
 * @param WP_Term|null $term Текущая рубрика.
 * @return array<int, int>
 */
function os_product_cat_nav_open_ids( $term ) {
	return os_product_cat_nav_ancestor_ids( $term );
}

/**
 * Цепочка родителей текущей рубрики, без самой текущей.
 *
 * @param WP_Term|null $term Текущая рубрика.
 * @return array<int, int>
 */
function os_product_cat_nav_ancestor_ids( $term ) {
	$ancestor_ids = array();
	if ( ! $term instanceof WP_Term ) {
		return $ancestor_ids;
	}

	$guard     = 0;
	$parent_id = (int) $term->parent;

	while ( $parent_id > 0 && $guard < 8 ) {
		$ancestor_ids[] = $parent_id;
		$parent         = get_term( $parent_id, 'product_cat' );
		if ( ! $parent instanceof WP_Term ) {
			break;
		}
		$parent_id = (int) $parent->parent;
		++$guard;
	}

	return $ancestor_ids;
}

/**
 * Карта дочерних рубрик: parent_id => список терминов.
 *
 * @return array<int, array<int, WP_Term>>
 */
function os_product_cat_children_map() {
	$map   = array();
	$terms = os_product_categories(
		array(
			'include_hidden_in_grid' => true,
		)
	);

	foreach ( $terms as $term ) {
		$parent_id         = (int) $term->parent;
		$map[ $parent_id ] = isset( $map[ $parent_id ] ) ? $map[ $parent_id ] : array();
		$map[ $parent_id ][] = $term;
	}

	return $map;
}

/**
 * Карта рубрик мегаменю: один запрос на всё дерево, без скрытых в сетке.
 *
 * @return array<int, array<int, WP_Term>>
 */
function os_header_catalog_mega_map() {
	static $map = null;

	if ( null !== $map ) {
		return $map;
	}

	$map   = array();
	$terms = os_product_categories(
		array(
			'include_hidden_in_grid' => false,
		)
	);

	foreach ( $terms as $term ) {
		$parent_id           = (int) $term->parent;
		$map[ $parent_id ]   = isset( $map[ $parent_id ] ) ? $map[ $parent_id ] : array();
		$map[ $parent_id ][] = $term;
	}

	return $map;
}

/**
 * Дочерние рубрики из карты мегаменю.
 *
 * @param int $parent_id ID родителя.
 * @return array<int, WP_Term>
 */
function os_header_catalog_mega_children( $parent_id ) {
	$map = os_header_catalog_mega_map();
	return isset( $map[ (int) $parent_id ] ) ? $map[ (int) $parent_id ] : array();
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
 * Одна ветка компактного дерева рубрик.
 *
 * @param WP_Term                         $item         Рубрика.
 * @param int                             $current_id   ID текущей рубрики.
 * @param array<int, array<int, WP_Term>> $map          Дочерние рубрики.
 * @param array<int, int>                 $open_ids     Раскрытые родители.
 * @param array<int, int>                 $ancestor_ids Родительская цепочка.
 * @param int                             $level        Уровень, с нуля.
 */
function os_render_product_cat_nav_branch( $item, $current_id, $map, $open_ids, $ancestor_ids, $level = 0 ) {
	$link = get_term_link( $item );
	if ( is_wp_error( $link ) ) {
		return;
	}
	if ( function_exists( 'os_catalog_filter_url' ) ) {
		$link = os_catalog_filter_url( $link );
	}

	$term_id     = (int) $item->term_id;
	$children    = isset( $map[ $term_id ] ) ? $map[ $term_id ] : array();
	$is_current  = $term_id === (int) $current_id;
	$is_ancestor = in_array( $term_id, $ancestor_ids, true );
	$is_open     = $children && in_array( $term_id, $open_ids, true );
	$name_key    = function_exists( 'mb_strtolower' ) ? mb_strtolower( $item->name ) : strtolower( $item->name );
	$link_class  = 'cat-tree__link';
	if ( $is_current ) {
		$link_class .= ' is-active';
	} elseif ( $is_ancestor ) {
		$link_class .= ' is-ancestor';
	}
	?>
	<li
		class="cat-tree__item<?php echo $children ? ' has-children' : ''; ?><?php echo $is_open ? ' is-open' : ''; ?>"
		data-cat-tree-item
		data-cat-name="<?php echo esc_attr( $name_key ); ?>"
		<?php echo $is_current ? ' data-cat-current' : ''; ?>
		<?php echo $is_ancestor ? ' data-cat-ancestor' : ''; ?>
	>
		<div class="cat-tree__row">
			<?php if ( $children ) : ?>
				<button
					class="cat-tree__toggle"
					type="button"
					data-cat-tree-toggle
					aria-expanded="<?php echo $is_open ? 'true' : 'false'; ?>"
				>
					<span class="sr-only"><?php echo esc_html( sprintf( __( 'Показать подрубрики: %s', 'os' ), $item->name ) ); ?></span>
				</button>
			<?php else : ?>
				<span class="cat-tree__spacer" aria-hidden="true"></span>
			<?php endif; ?>
			<a
				href="<?php echo esc_url( $link ); ?>"
				class="<?php echo esc_attr( $link_class ); ?>"
				<?php echo $is_current ? ' aria-current="page"' : ''; ?>
			>
				<span class="cat-tree__name"><?php echo esc_html( $item->name ); ?></span>
				<small data-cat-count="<?php echo esc_attr( (string) $term_id ); ?>"><?php echo esc_html( os_product_cat_count_label( (int) $item->count ) ); ?></small>
			</a>
		</div>
		<?php if ( $children ) : ?>
			<ul class="cat-tree__list" data-cat-tree-children<?php echo $is_open ? '' : ' hidden'; ?>>
				<?php foreach ( $children as $child ) : ?>
					<?php os_render_product_cat_nav_branch( $child, $current_id, $map, $open_ids, $ancestor_ids, $level + 1 ); ?>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>
	</li>
	<?php
}

/**
 * Компактное дерево рубрик с поиском.
 *
 * @param array<int, WP_Term> $roots        Корни дерева.
 * @param int                 $current_id   ID текущей рубрики.
 * @param array<int, int>     $open_ids     Раскрытые родители.
 * @param array<int, int>     $ancestor_ids Родительская цепочка.
 */
function os_render_product_cat_nav_tree( $roots, $current_id, $open_ids = array(), $ancestor_ids = array() ) {
	if ( ! $roots ) {
		return;
	}

	$map = os_product_cat_children_map();
	?>
	<div class="cat-tree" data-cat-tree>
		<input
			class="cat-tree__search"
			type="search"
			data-cat-tree-search
			placeholder="<?php esc_attr_e( 'Найти рубрику', 'os' ); ?>"
			aria-label="<?php esc_attr_e( 'Найти рубрику', 'os' ); ?>"
		>
		<ul class="cat-tree__list cat-tree__list--root">
			<?php foreach ( $roots as $root ) : ?>
				<?php os_render_product_cat_nav_branch( $root, $current_id, $map, $open_ids, $ancestor_ids, 0 ); ?>
			<?php endforeach; ?>
		</ul>
		<p class="cat-tree__empty" data-cat-tree-empty hidden><?php esc_html_e( 'Такой рубрики нет.', 'os' ); ?></p>
	</div>
	<?php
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
 * Подрубрики выбранного раздела в правой колонке мегаменю.
 *
 * @param int    $parent_id ID родителя.
 * @param int    $level     Текущий уровень.
 * @param int    $max_level Максимальная глубина.
 * @param string $path      Путь родителей для поиска.
 */
function os_render_header_catalog_mega_subs( $parent_id, $level = 2, $max_level = 4, $path = '' ) {
	if ( $level > $max_level ) {
		return;
	}

	$children = os_header_catalog_mega_children( (int) $parent_id );
	if ( ! $children ) {
		return;
	}

	echo '<ul class="catalog-mega__subs" data-cat-level="' . esc_attr( (string) $level ) . '">';

	foreach ( $children as $child ) {
		$term_link = get_term_link( $child );
		if ( is_wp_error( $term_link ) ) {
			continue;
		}

		$term_path     = '' === $path ? $child->name : $path . ' / ' . $child->name;
		$search_key    = function_exists( 'mb_strtolower' ) ? mb_strtolower( $term_path ) : strtolower( $term_path );
		$grandchildren = ( $level < $max_level )
			? os_header_catalog_mega_children( (int) $child->term_id )
			: array();

		echo '<li data-catalog-mega-sub data-search="' . esc_attr( $search_key ) . '">';
		echo '<a href="' . esc_url( $term_link ) . '"><span>' . esc_html( $child->name ) . '</span><span class="catalog-mega__count" data-cat-count="' . esc_attr( (string) (int) $child->term_id ) . '">(' . esc_html( (string) (int) $child->count ) . ')</span></a>';
		if ( $grandchildren ) {
			os_render_header_catalog_mega_subs( (int) $child->term_id, $level + 1, $max_level, $term_path );
		}
		echo '</li>';
	}

	echo '</ul>';
}

/**
 * Подрубрики выбранного раздела на странице /catalog/.
 *
 * @param int    $parent_id ID родителя.
 * @param int    $level     Текущий уровень.
 * @param int    $max_level Максимальная глубина.
 * @param string $path      Путь родителей для поиска.
 */
function os_render_catalog_page_subs( $parent_id, $level = 2, $max_level = 4, $path = '' ) {
	if ( $level > $max_level ) {
		return;
	}

	$children = os_header_catalog_mega_children( (int) $parent_id );
	if ( ! $children ) {
		return;
	}

	echo '<ul class="catalog-browse__subs" data-cat-level="' . esc_attr( (string) $level ) . '">';

	foreach ( $children as $child ) {
		$term_link = get_term_link( $child );
		if ( is_wp_error( $term_link ) ) {
			continue;
		}

		$term_path     = '' === $path ? $child->name : $path . ' / ' . $child->name;
		$search_key    = function_exists( 'mb_strtolower' ) ? mb_strtolower( $term_path ) : strtolower( $term_path );
		$grandchildren = ( $level < $max_level ) ? os_header_catalog_mega_children( (int) $child->term_id ) : array();

		echo '<li data-catalog-page-sub data-search="' . esc_attr( $search_key ) . '">';
		echo '<a href="' . esc_url( $term_link ) . '"><span>' . esc_html( $child->name ) . '</span><span class="catalog-browse__count" data-cat-count="' . esc_attr( (string) (int) $child->term_id ) . '">(' . esc_html( (string) (int) $child->count ) . ')</span></a>';
		if ( $grandchildren ) {
			os_render_catalog_page_subs( (int) $child->term_id, $level + 1, $max_level, $term_path );
		}
		echo '</li>';
	}

	echo '</ul>';
}

/**
 * Мегаменю каталога в шапке: разделы слева, подрубрики справа, поиск по рубрикам.
 *
 * @param int $max_level Максимальная глубина дерева.
 */
function os_render_header_catalog_mega( $max_level = 4 ) {
	$categories = os_header_catalog_mega_children( 0 );
	if ( ! $categories ) {
		return;
	}

	$active_id = (int) $categories[0]->term_id;
	$current   = os_current_product_cat();
	if ( $current instanceof WP_Term ) {
		$active_id = (int) os_product_cat_top_ancestor( $current )->term_id;
	}

	?>
	<div class="catalog-mega__layout" data-header-catalog>
		<label class="catalog-mega__search">
			<span class="sr-only"><?php esc_html_e( 'Поиск по каталогу', 'os' ); ?></span>
			<input
				type="search"
				data-catalog-mega-search
				placeholder="<?php esc_attr_e( 'Найти рубрику', 'os' ); ?>"
				autocomplete="off"
			>
		</label>
		<div class="catalog-mega__split" data-catalog-mega-split>
			<nav class="catalog-mega__roots" aria-label="<?php esc_attr_e( 'Разделы каталога', 'os' ); ?>">
				<?php foreach ( $categories as $category ) : ?>
					<?php
					$term_link = get_term_link( $category );
					if ( is_wp_error( $term_link ) ) {
						continue;
					}
					$is_active  = (int) $category->term_id === $active_id;
					$search_key = function_exists( 'mb_strtolower' ) ? mb_strtolower( $category->name ) : strtolower( $category->name );
					?>
					<a
						class="catalog-mega__root<?php echo $is_active ? ' is-active' : ''; ?>"
						href="<?php echo esc_url( $term_link ); ?>"
						data-catalog-mega-root="<?php echo esc_attr( (string) $category->term_id ); ?>"
						data-search="<?php echo esc_attr( $search_key ); ?>"
					>
						<span><?php echo esc_html( $category->name ); ?></span>
						<span class="catalog-mega__count" data-cat-count="<?php echo esc_attr( (string) (int) $category->term_id ); ?>">(<?php echo esc_html( (string) (int) $category->count ); ?>)</span>
					</a>
				<?php endforeach; ?>
			</nav>
			<div class="catalog-mega__stage">
				<?php foreach ( $categories as $category ) : ?>
					<?php
					$term_link = get_term_link( $category );
					if ( is_wp_error( $term_link ) ) {
						continue;
					}
					$is_active = (int) $category->term_id === $active_id;
					$children  = ( $max_level > 1 )
						? os_header_catalog_mega_children( (int) $category->term_id )
						: array();
					?>
					<section
						class="catalog-mega__pane<?php echo $is_active ? ' is-active' : ''; ?>"
						data-catalog-mega-pane="<?php echo esc_attr( (string) $category->term_id ); ?>"
						<?php echo $is_active ? '' : ' hidden'; ?>
					>
						<div class="catalog-mega__pane-head">
							<a class="catalog-mega__pane-title" href="<?php echo esc_url( $term_link ); ?>"><?php echo esc_html( $category->name ); ?></a>
							<a class="catalog-mega__pane-all" href="<?php echo esc_url( os_shop_url() ); ?>"><?php esc_html_e( 'Все товары', 'os' ); ?></a>
						</div>
						<?php if ( $children ) : ?>
							<?php os_render_header_catalog_mega_subs( (int) $category->term_id, 2, $max_level, $category->name ); ?>
						<?php else : ?>
							<p class="catalog-mega__empty"><?php esc_html_e( 'В этом разделе пока нет подрубрик.', 'os' ); ?></p>
						<?php endif; ?>
					</section>
				<?php endforeach; ?>
			</div>
		</div>
		<p class="catalog-mega__found-empty" data-catalog-mega-empty hidden><?php esc_html_e( 'Рубрики не найдены', 'os' ); ?></p>
	</div>
	<?php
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
 * Собрать URL фото по списку вложений.
 *
 * @param array<int, int> $ids          ID вложений.
 * @param string          $fallback_alt Запасной alt.
 * @return array<int, array{full: string, thumb: string, alt: string}>
 */
function os_gallery_items_from_ids( $ids, $fallback_alt = '' ) {
	$items = array();

	foreach ( $ids as $image_id ) {
		$image_id = (int) $image_id;
		if ( ! $image_id ) {
			continue;
		}
		$full  = wp_get_attachment_image_url( $image_id, 'large' );
		$thumb = wp_get_attachment_image_url( $image_id, 'thumbnail' );
		if ( ! $full ) {
			continue;
		}
		$alt     = (string) get_post_meta( $image_id, '_wp_attachment_image_alt', true );
		$items[] = array(
			'full'  => $full,
			'thumb' => $thumb ? $thumb : $full,
			'alt'   => $alt ? $alt : $fallback_alt,
		);
	}

	return $items;
}

/**
 * Фото карточки: главное изображение и галерея, иначе запасная картинка.
 *
 * @param WC_Product $product Товар.
 * @return array<int, array{full: string, thumb: string, alt: string}>
 */
function os_product_gallery_items( $product ) {
	$ids = array();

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

	$fallback_alt = $product instanceof WC_Product ? $product->get_name() : '';
	$items        = os_gallery_items_from_ids( $ids, $fallback_alt );

	if ( ! $items ) {
		$fallback = os_product_image_url( $product );
		$items[]  = array(
			'full'  => $fallback,
			'thumb' => $fallback,
			'alt'   => $fallback_alt,
		);
	}

	return $items;
}

/**
 * Галерея вариации: своё фото и доп. снимки, иначе галерея родителя.
 *
 * @param WC_Product|null $variation Вариация.
 * @param WC_Product      $parent    Родительский товар.
 * @return array<int, array{full: string, thumb: string, alt: string}>
 */
function os_variation_gallery_items( $variation, $parent ) {
	$fallback_alt = $parent instanceof WC_Product ? $parent->get_name() : '';
	$own_id       = $variation instanceof WC_Product ? (int) get_post_thumbnail_id( $variation->get_id() ) : 0;

	if ( $own_id ) {
		$ids = array( $own_id );
		$raw = (string) get_post_meta( $variation->get_id(), '_product_image_gallery', true );
		if ( $raw ) {
			foreach ( explode( ',', $raw ) as $gallery_id ) {
				$gallery_id = (int) $gallery_id;
				if ( $gallery_id && ! in_array( $gallery_id, $ids, true ) ) {
					$ids[] = $gallery_id;
				}
			}
		}
		$items = os_gallery_items_from_ids( $ids, $fallback_alt );
		if ( $items ) {
			return $items;
		}
	}

	return os_product_gallery_items( $parent );
}

/**
 * Данные вариаций для карточки товара.
 *
 * @param WC_Product $product Товар.
 * @return array<int, array<string, mixed>>
 */
function os_product_variations_payload( $product ) {
	if ( ! $product instanceof WC_Product_Variable ) {
		return array();
	}

	$payload = array();
	foreach ( $product->get_available_variations() as $variation ) {
		$image = isset( $variation['image'] ) && is_array( $variation['image'] ) ? $variation['image'] : array();
		$payload[] = array(
			'variation_id'   => (int) $variation['variation_id'],
			'attributes'     => isset( $variation['attributes'] ) ? $variation['attributes'] : array(),
			'sku'            => isset( $variation['sku'] ) ? (string) $variation['sku'] : '',
			'price_html'     => '',
			'is_in_stock'    => ! empty( $variation['is_in_stock'] ),
			'is_purchasable' => ! empty( $variation['is_purchasable'] ),
			'has_price'      => false,
			'stock_label'    => '',
			'image'          => array(
				'full'  => ! empty( $image['full_src'] ) ? $image['full_src'] : ( ! empty( $image['src'] ) ? $image['src'] : '' ),
				'thumb' => ! empty( $image['gallery_thumbnail_src'] ) ? $image['gallery_thumbnail_src'] : ( ! empty( $image['thumb_src'] ) ? $image['thumb_src'] : '' ),
				'alt'   => ! empty( $image['alt'] ) ? $image['alt'] : '',
			),
		);
		$variation_obj = wc_get_product( (int) $variation['variation_id'] );
		$gallery_items = os_variation_gallery_items( $variation_obj, $product );
		$payload[ count( $payload ) - 1 ]['gallery'] = $gallery_items;
		if ( $gallery_items ) {
			$payload[ count( $payload ) - 1 ]['image'] = array(
				'full'  => $gallery_items[0]['full'],
				'thumb' => $gallery_items[0]['thumb'],
				'alt'   => $gallery_items[0]['alt'],
			);
		}
		if ( $variation_obj instanceof WC_Product ) {
			$payload[ count( $payload ) - 1 ]['price_html']  = os_product_card_price_html( $variation_obj );
			$payload[ count( $payload ) - 1 ]['stock_label'] = os_product_stock_label( $variation_obj );
			$payload[ count( $payload ) - 1 ]['brand']       = os_product_brand( $variation_obj );
			$payload[ count( $payload ) - 1 ]['volume']      = os_product_volume_slug( $variation_obj );
			$payload[ count( $payload ) - 1 ]['cart_qty']    = os_cart_item_quantity( $variation_obj->get_id() );
			$payload[ count( $payload ) - 1 ]['cart_max']    = os_cart_control_max( $variation_obj );
			$payload[ count( $payload ) - 1 ]['has_price']   = ! os_price_is_empty( $variation_obj->get_price() );
			if ( ! $payload[ count( $payload ) - 1 ]['sku'] ) {
				$payload[ count( $payload ) - 1 ]['sku'] = (string) $variation_obj->get_id();
			}
		} elseif ( isset( $variation['price_html'] ) ) {
			$payload[ count( $payload ) - 1 ]['price_html'] = $variation['price_html'];
		}
	}

	return $payload;
}

/**
 * Сколько товаров можно держать в избранном.
 *
 * @return int
 */
function os_wishlist_limit() {
	return 50;
}

/**
 * Обрезает список избранного до лимита, оставляя последние добавленные.
 *
 * @param array<int, int> $ids ID товаров.
 * @return array<int, int>
 */
function os_wishlist_trim_ids( $ids ) {
	$ids = array_values( array_unique( array_filter( array_map( 'absint', $ids ) ) ) );
	$limit = os_wishlist_limit();
	if ( count( $ids ) > $limit ) {
		$ids = array_slice( $ids, -$limit );
	}

	return $ids;
}

/**
 * Оставляет только существующие видимые товары.
 *
 * @param array<int, int> $ids ID товаров.
 * @return array<int, int>
 */
function os_wishlist_valid_ids( $ids ) {
	$valid = array();
	foreach ( os_wishlist_trim_ids( $ids ) as $product_id ) {
		$product = wc_get_product( $product_id );
		if ( $product instanceof WC_Product && $product->is_visible() ) {
			$valid[] = $product_id;
		}
	}

	return $valid;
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

	return os_wishlist_valid_ids( $ids );
}

/**
 * Сохраняет избранное в cookie.
 *
 * @param array<int, int> $ids ID товаров.
 */
function os_wishlist_set_cookie( $ids ) {
	$ids   = os_wishlist_valid_ids( $ids );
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
		$saved = is_array( $saved ) ? os_wishlist_valid_ids( $saved ) : array();
		$ids   = os_wishlist_valid_ids( array_merge( $saved, $cookie ) );
		if ( $ids !== $saved ) {
			update_user_meta( get_current_user_id(), '_os_wishlist', $ids );
		}
		if ( $ids !== $cookie ) {
			os_wishlist_set_cookie( $ids );
		}
		return $ids;
	}

	$raw = isset( $_COOKIE['os_wishlist'] ) ? sanitize_text_field( wp_unslash( $_COOKIE['os_wishlist'] ) ) : '';
	if ( implode( ',', $cookie ) !== $raw ) {
		os_wishlist_set_cookie( $cookie );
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
 * Сколько товаров сейчас в избранном.
 *
 * @return int
 */
function os_wishlist_count() {
	return count( os_wishlist_ids() );
}

/**
 * Адрес страницы избранного.
 *
 * @return string
 */
function os_wishlist_url() {
	return os_page_url( 'izbrannoe' );
}

/**
 * Создаёт страницу избранного, если её ещё нет.
 */
function os_ensure_wishlist_page() {
	$page = get_page_by_path( 'izbrannoe' );
	if ( $page instanceof WP_Post ) {
		if ( 'page-templates/wishlist.php' !== get_page_template_slug( $page ) ) {
			update_post_meta( $page->ID, '_wp_page_template', 'page-templates/wishlist.php' );
		}
		return;
	}

	$page_id = wp_insert_post(
		array(
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_title'   => __( 'Избранное', 'os' ),
			'post_name'    => 'izbrannoe',
			'post_content' => '',
		),
		true
	);

	if ( $page_id && ! is_wp_error( $page_id ) ) {
		update_post_meta( $page_id, '_wp_page_template', 'page-templates/wishlist.php' );
	}
}
add_action( 'init', 'os_ensure_wishlist_page' );

/**
 * Товары избранного в порядке сохранения.
 *
 * @return array<int, WC_Product>
 */
function os_wishlist_products() {
	$products = array();

	foreach ( os_wishlist_ids() as $product_id ) {
		$product = wc_get_product( $product_id );
		if ( $product instanceof WC_Product && $product->is_visible() ) {
			$products[] = $product;
		}
	}

	return $products;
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
		if ( count( $ids ) >= os_wishlist_limit() ) {
			wp_send_json_error(
				array(
					'message' => sprintf(
						/* translators: %d wishlist limit */
						__( 'В избранном можно хранить не больше %d товаров.', 'os' ),
						os_wishlist_limit()
					),
					'count'   => count( $ids ),
					'limit'   => os_wishlist_limit(),
				),
				400
			);
		}
		$ids[] = $product_id;
		$on    = true;
	}

	$ids = os_wishlist_trim_ids( $ids );

	if ( is_user_logged_in() ) {
		update_user_meta( get_current_user_id(), '_os_wishlist', $ids );
	}
	os_wishlist_set_cookie( $ids );

	wp_send_json_success(
		array(
			'inWishlist' => $on,
			'ids'        => $ids,
			'count'      => count( $ids ),
			'limit'      => os_wishlist_limit(),
			'label'      => $on ? __( 'В избранном', 'os' ) : __( 'Добавить в избранное', 'os' ),
		)
	);
}
add_action( 'wp_ajax_os_wishlist_toggle', 'os_ajax_wishlist_toggle' );
add_action( 'wp_ajax_nopriv_os_wishlist_toggle', 'os_ajax_wishlist_toggle' );

/**
 * Пункт избранного в меню кабинета WooCommerce.
 *
 * @param array<string, string> $items Пункты меню.
 * @return array<string, string>
 */
function os_wishlist_account_menu_items( $items ) {
	$logout = isset( $items['customer-logout'] ) ? $items['customer-logout'] : '';
	unset( $items['customer-logout'] );
	$items['wishlist'] = __( 'Избранное', 'os' );
	if ( '' !== $logout ) {
		$items['customer-logout'] = $logout;
	}

	return $items;
}
add_filter( 'woocommerce_account_menu_items', 'os_wishlist_account_menu_items' );

/**
 * Адрес пункта «Избранное» в кабинете ведёт на страницу списка.
 *
 * @param string $url      Исходный адрес.
 * @param string $endpoint Конечная точка кабинета.
 * @return string
 */
function os_wishlist_account_menu_url( $url, $endpoint ) {
	if ( 'wishlist' === $endpoint ) {
		return os_wishlist_url();
	}

	return $url;
}
add_filter( 'woocommerce_get_endpoint_url', 'os_wishlist_account_menu_url', 10, 2 );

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
 * Компактная запись суммы без лишних копеек.
 *
 * @param float|string $amount Сумма.
 * @return string
 */
function os_compact_price_number( $amount ) {
	$amount   = (float) $amount;
	$decimals = ( abs( $amount - round( $amount ) ) < 0.001 ) ? 0 : 2;

	return number_format( $amount, $decimals, ',', ' ' );
}

/**
 * Сумма цены карточки: целая часть, копейки только если они не нулевые.
 *
 * @param float|string $amount Сумма.
 * @return string
 */
function os_card_price_amount_html( $amount ) {
	if ( os_price_is_empty( $amount ) ) {
		return '<span class="os-price-request">' . esc_html( os_price_on_request_label() ) . '</span>';
	}

	$currency = get_woocommerce_currency_symbol();

	return '<span class="woocommerce-Price-amount amount"><bdi>' . esc_html( os_compact_price_number( $amount ) ) . '&nbsp;<span class="woocommerce-Price-currencySymbol" translate="no">' . esc_html( $currency ) . '</span></bdi></span>';
}

/**
 * Дочерние товары групповой позиции.
 *
 * @param WC_Product $product Товар.
 * @return WC_Product[]
 */
function os_grouped_child_products( $product ) {
	if ( ! $product instanceof WC_Product || ! $product->is_type( 'grouped' ) ) {
		return array();
	}

	$children = array();
	foreach ( $product->get_children() as $child_id ) {
		$child = wc_get_product( $child_id );
		if ( $child instanceof WC_Product ) {
			$children[] = $child;
		}
	}

	return $children;
}

/**
 * Диапазон цен дочерних товаров.
 *
 * @param WC_Product $product Групповой товар.
 * @return array{0: float, 1: float}
 */
function os_grouped_price_bounds( $product ) {
	$prices = array();
	foreach ( os_grouped_child_products( $product ) as $child ) {
		$price = (float) wc_get_price_to_display( $child );
		if ( $price > 0 ) {
			$prices[] = $price;
		}
	}

	if ( ! $prices ) {
		return array( 0.0, 0.0 );
	}

	return array( min( $prices ), max( $prices ) );
}

/**
 * Компактный диапазон цены в одну строку.
 *
 * @param float $min Минимум.
 * @param float $max Максимум.
 * @return string
 */
function os_card_price_range_html( $min, $max ) {
	$currency = get_woocommerce_currency_symbol();
	$label    = sprintf(
		/* translators: 1: minimum price, 2: maximum price, 3: currency symbol */
		__( 'от %1$s до %2$s %3$s', 'os' ),
		os_compact_price_number( $min ),
		os_compact_price_number( $max ),
		$currency
	);

	return '<span class="sku-buy__range"><span>' . esc_html( os_compact_price_number( $min ) ) . '</span><span class="sku-buy__range-sep" aria-hidden="true">–</span><span>' . esc_html( os_compact_price_number( $max ) ) . '</span><span class="sku-buy__range-cur">' . esc_html( $currency ) . '</span></span><span class="screen-reader-text">' . esc_html( $label ) . '</span>';
}

/**
 * Цена для карточки товара: у вариативного без выбора — диапазон в одну строку.
 *
 * @param WC_Product $product Товар.
 * @return string
 */
function os_product_card_price_html( $product ) {
	if ( ! $product instanceof WC_Product ) {
		return '';
	}

	if ( $product->is_type( 'variable' ) ) {
		$min = (float) $product->get_variation_price( 'min', true );
		$max = (float) $product->get_variation_price( 'max', true );

		if ( $min > 0 && $max > 0 && $min !== $max ) {
			return os_card_price_range_html( $min, $max );
		}
	}

	if ( $product->is_type( 'grouped' ) ) {
		list( $min, $max ) = os_grouped_price_bounds( $product );
		if ( $min > 0 && $max > 0 && $min !== $max ) {
			return os_card_price_range_html( $min, $max );
		}
		if ( $min > 0 ) {
			return '<span class="price">' . os_card_price_amount_html( $min ) . '</span>';
		}
	}

	$display_price = (float) wc_get_price_to_display( $product );
	$regular_raw   = $product->get_regular_price();
	$sale_raw      = $product->get_sale_price();

	if ( $product->is_on_sale() && '' !== $regular_raw && '' !== $sale_raw ) {
		$regular = (float) wc_get_price_to_display( $product, array( 'price' => $regular_raw ) );
		$sale    = (float) wc_get_price_to_display( $product, array( 'price' => $sale_raw ) );

		if ( $regular > $sale ) {
			return '<span class="price"><del aria-hidden="true">' . os_card_price_amount_html( $regular ) . '</del><span class="screen-reader-text">' . esc_html( sprintf( /* translators: %s: regular price */ __( 'Первоначальная цена: %s', 'os' ), os_compact_price_number( $regular ) . ' ' . get_woocommerce_currency_symbol() ) ) . '</span><ins aria-hidden="true">' . os_card_price_amount_html( $sale ) . '</ins><span class="screen-reader-text">' . esc_html( sprintf( /* translators: %s: sale price */ __( 'Текущая цена: %s', 'os' ), os_compact_price_number( $sale ) . ' ' . get_woocommerce_currency_symbol() ) ) . '</span></span>';
		}
	}

	if ( os_price_is_empty( $display_price ) ) {
		return '<span class="price">' . os_format_price_html( $display_price ) . '</span>';
	}

	return '<span class="price">' . os_card_price_amount_html( $display_price ) . '</span>';
}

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

	if ( os_price_is_empty( $product->get_price() ) ) {
		return __( 'Нет в наличии', 'os' );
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
 * Срок поставки: для товара без цены строка пустая.
 *
 * @param WC_Product $product Товар.
 * @return string
 */
function os_product_eta_label( $product ) {
	if ( ! $product instanceof WC_Product || os_price_is_empty( $product->get_price() ) ) {
		return '';
	}

	return $product->is_in_stock() ? __( 'сегодня со склада', 'os' ) : __( 'поставка 2–3 дня', 'os' );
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
 * Кнопка действия в строке каталога: корзина, параметры, состав группы или сайт партнёра.
 *
 * @param WC_Product $product Товар.
 * @return string
 */
function os_loop_action_button_html( $product ) {
	if ( ! $product instanceof WC_Product ) {
		return '';
	}

	$url   = $product->get_permalink();
	$class = 'btn btn--small part-row__btn';
	$attrs = '';

	if ( $product->is_type( 'simple' ) ) {
		$can_buy = $product->is_purchasable() && $product->is_in_stock() && ! os_price_is_empty( $product->get_price() );
		return os_cart_control_html( $product, __( 'В корзину', 'os' ), $can_buy );
	}

	if ( $product->is_type( 'variable' ) ) {
		$label = __( 'Выберите параметры', 'os' );
	} elseif ( $product->is_type( 'grouped' ) ) {
		$label = __( 'Выбрать комплект', 'os' );
	} elseif ( $product->is_type( 'external' ) ) {
		$partner_url = $product->get_product_url();
		$label       = __( 'Купить у партнёра', 'os' );
		if ( $partner_url ) {
			$url   = $partner_url;
			$attrs = ' target="_blank" rel="noopener noreferrer"';
		}
	} else {
		$label = __( 'Открыть', 'os' );
	}

	return sprintf(
		'<a class="%1$s" href="%2$s"%3$s>%4$s</a>',
		esc_attr( $class ),
		esc_url( $url ),
		$attrs,
		esc_html( $label )
	);
}

/**
 * Сколько единиц товара уже лежит в корзине.
 *
 * @param int $product_id ID товара или вариации.
 * @return int
 */
function os_cart_item_quantity( $product_id ) {
	$product_id = absint( $product_id );
	if ( ! $product_id || ! function_exists( 'WC' ) || ! WC()->cart ) {
		return 0;
	}

	$quantity = 0;
	foreach ( WC()->cart->get_cart() as $item ) {
		$item_product_id   = isset( $item['product_id'] ) ? (int) $item['product_id'] : 0;
		$item_variation_id = isset( $item['variation_id'] ) ? (int) $item['variation_id'] : 0;
		if ( $item_product_id === $product_id || $item_variation_id === $product_id ) {
			$quantity += isset( $item['quantity'] ) ? (int) $item['quantity'] : 0;
		}
	}

	return $quantity;
}

/**
 * Максимум, который можно положить в корзину.
 *
 * @param WC_Product $product Товар.
 * @return int 0 значит без лимита.
 */
function os_cart_control_max( $product ) {
	if ( ! $product instanceof WC_Product ) {
		return 0;
	}

	if ( $product->is_sold_individually() ) {
		return 1;
	}

	if ( $product->managing_stock() && ! $product->backorders_allowed() ) {
		return max( 0, (int) $product->get_stock_quantity() );
	}

	return 0;
}

/**
 * Кнопка «в корзину» или счётчик количества, если товар уже добавлен.
 *
 * @param WC_Product $product Товар.
 * @param string     $label   Подпись кнопки добавления.
 * @param bool       $enabled Можно ли покупать.
 * @return string
 */
function os_cart_control_html( $product, $label = '', $enabled = true ) {
	if ( ! $product instanceof WC_Product ) {
		return '';
	}

	$product_id = (int) $product->get_id();
	$quantity   = os_cart_item_quantity( $product_id );
	$max        = os_cart_control_max( $product );
	$label      = $label ? $label : __( 'В корзину', 'os' );
	$can_buy    = $enabled && $product->is_purchasable() && $product->is_in_stock() && ! os_price_is_empty( $product->get_price() );

	ob_start();
	?>
	<div
		class="cart-qty"
		data-cart-control
		data-product-id="<?php echo esc_attr( (string) $product_id ); ?>"
		data-max="<?php echo esc_attr( (string) $max ); ?>"
		data-label="<?php echo esc_attr( $label ); ?>"
		data-can-buy="<?php echo $can_buy ? '1' : '0'; ?>"
	>
		<?php echo os_cart_control_inner_html( $quantity, $label, $can_buy, $max ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
	</div>
	<?php
	return (string) ob_get_clean();
}

/**
 * Внутренняя разметка кнопки или счётчика.
 *
 * @param int    $quantity Количество в корзине.
 * @param string $label    Подпись кнопки добавления.
 * @param bool   $can_buy  Можно ли покупать.
 * @param int    $max      Лимит количества, 0 без лимита.
 * @return string
 */
function os_cart_control_inner_html( $quantity, $label, $can_buy, $max ) {
	$quantity = max( 0, (int) $quantity );
	if ( $quantity < 1 ) {
		return sprintf(
			'<button class="btn btn--small" type="button" data-cart-add %1$s>%2$s</button>',
			$can_buy ? '' : 'disabled',
			esc_html( $label )
		);
	}

	$minus_label = 1 === $quantity ? __( 'Удалить из корзины', 'os' ) : __( 'Уменьшить количество', 'os' );
	$plus_off    = $max > 0 && $quantity >= $max;

	ob_start();
	?>
	<div class="cart-qty__stepper">
		<button class="cart-qty__btn" type="button" data-cart-minus aria-label="<?php echo esc_attr( $minus_label ); ?>">
			<?php if ( 1 === $quantity ) : ?>
				<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
					<path d="M4 7h16"></path>
					<path d="M9 7V5h6v2"></path>
					<path d="M7 7l1 13h8l1-13"></path>
				</svg>
			<?php else : ?>
				<span aria-hidden="true">−</span>
			<?php endif; ?>
		</button>
		<span class="cart-qty__value" data-cart-qty><?php echo esc_html( (string) $quantity ); ?></span>
		<button class="cart-qty__btn" type="button" data-cart-plus aria-label="<?php echo esc_attr__( 'Увеличить количество', 'os' ); ?>" <?php disabled( $plus_off ); ?>>
			<span aria-hidden="true">+</span>
		</button>
	</div>
	<?php
	return (string) ob_get_clean();
}

/**
 * Ключ позиции корзины для простого товара.
 *
 * @param int $product_id ID товара.
 * @return string
 */
function os_cart_item_key( $product_id ) {
	$product_id = absint( $product_id );
	if ( ! $product_id || ! function_exists( 'WC' ) || ! WC()->cart ) {
		return '';
	}

	foreach ( WC()->cart->get_cart() as $key => $item ) {
		$item_product_id   = isset( $item['product_id'] ) ? (int) $item['product_id'] : 0;
		$item_variation_id = isset( $item['variation_id'] ) ? (int) $item['variation_id'] : 0;
		if ( $item_variation_id === $product_id || ( $item_product_id === $product_id && ! $item_variation_id ) ) {
			return (string) $key;
		}
	}

	return '';
}

/**
 * AJAX: добавить товар или выставить количество в корзине.
 */
function os_ajax_cart_update() {
	check_ajax_referer( 'os_cart', 'nonce' );

	if ( ! function_exists( 'WC' ) ) {
		wp_send_json_error( array( 'message' => 'cart' ), 400 );
	}

	if ( ! WC()->cart ) {
		wc_load_cart();
	}

	$product_id = isset( $_POST['product_id'] ) ? absint( wp_unslash( $_POST['product_id'] ) ) : 0;
	$mode       = isset( $_POST['mode'] ) ? sanitize_key( wp_unslash( $_POST['mode'] ) ) : 'add';
	$quantity   = isset( $_POST['quantity'] ) ? (int) wp_unslash( $_POST['quantity'] ) : 1;
	$product    = $product_id ? wc_get_product( $product_id ) : null;

	if ( ! $product instanceof WC_Product || ! $product->is_purchasable() || os_price_is_empty( $product->get_price() ) ) {
		wp_send_json_error( array( 'message' => 'product' ), 400 );
	}

	$parent_id     = $product_id;
	$variation_id  = 0;
	$variation     = array();
	if ( $product->is_type( 'variation' ) ) {
		$parent_id    = (int) $product->get_parent_id();
		$variation_id = $product_id;
		$variation    = $product->get_variation_attributes();
	}

	if ( 'set' === $mode ) {
		$key = os_cart_item_key( $product_id );
		if ( $quantity < 1 ) {
			if ( $key ) {
				WC()->cart->remove_cart_item( $key );
			}
		} elseif ( $key ) {
			WC()->cart->set_quantity( $key, $quantity, true );
		} else {
			WC()->cart->add_to_cart( $parent_id, $quantity, $variation_id, $variation );
		}
	} else {
		$quantity = max( 1, $quantity );
		$added    = WC()->cart->add_to_cart( $parent_id, $quantity, $variation_id, $variation );
		if ( ! $added ) {
			wp_send_json_error( array( 'message' => 'add' ), 400 );
		}
	}

	wp_send_json_success(
		array(
			'quantity'   => os_cart_item_quantity( $product_id ),
			'cart_count' => (int) WC()->cart->get_cart_contents_count(),
			'max'        => os_cart_control_max( $product ),
		)
	);
}
add_action( 'wp_ajax_os_cart_update', 'os_ajax_cart_update' );
add_action( 'wp_ajax_nopriv_os_cart_update', 'os_ajax_cart_update' );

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
 * Поиск из шапки не уводит на карточку, даже если найден один товар.
 *
 * @return bool
 */
function os_keep_single_search_result_page() {
	return false;
}
add_filter( 'woocommerce_redirect_single_search_result', 'os_keep_single_search_result_page' );

/**
 * Ищет товары по части названия, описания или артикула.
 *
 * Каждое слово запроса должно встретиться хотя бы в одном из этих полей.
 * Регистр не важен, совпадение частичное.
 *
 * @param string   $search SQL поиска.
 * @param WP_Query $query  Запрос.
 * @return string
 */
function os_search_product_fields( $search, $query ) {
	global $wpdb;

	if ( is_admin() ) {
		return $search;
	}

	$term = $query->get( 's' );
	if ( ! is_string( $term ) ) {
		return $search;
	}

	$term = trim( $term );
	if ( '' === $term ) {
		return $search;
	}

	$post_type        = $query->get( 'post_type' );
	$is_product_query = ( 'product' === $post_type )
		|| ( is_array( $post_type ) && in_array( 'product', $post_type, true ) )
		|| $query->is_search()
		|| $query->is_post_type_archive( 'product' )
		|| $query->is_tax( get_object_taxonomies( 'product' ) );

	if ( ! $is_product_query ) {
		return $search;
	}

	$tokens  = preg_split( '/\s+/u', $term );
	$clauses = array();

	foreach ( (array) $tokens as $token ) {
		$token = trim( (string) $token );
		if ( '' === $token ) {
			continue;
		}

		$like      = '%' . $wpdb->esc_like( $token ) . '%';
		$clauses[] = $wpdb->prepare(
			"(
				LOWER({$wpdb->posts}.post_title) LIKE LOWER(%s)
				OR LOWER({$wpdb->posts}.post_excerpt) LIKE LOWER(%s)
				OR LOWER({$wpdb->posts}.post_content) LIKE LOWER(%s)
				OR {$wpdb->posts}.ID IN (
					SELECT post_id FROM {$wpdb->postmeta}
					WHERE meta_key = '_sku' AND LOWER(meta_value) LIKE LOWER(%s)
				)
			)",
			$like,
			$like,
			$like,
			$like
		);
	}

	if ( ! $clauses ) {
		return $search;
	}

	return ' AND (' . implode( ' AND ', $clauses ) . ') ';
}
add_filter( 'posts_search', 'os_search_product_fields', 20, 2 );

/**
 * Текущий поисковый запрос каталога без крайних пробелов.
 *
 * @return string
 */
function os_catalog_search_query() {
	$query = trim( (string) get_search_query() );
	if ( '' !== $query ) {
		return $query;
	}

	if ( isset( $_GET['s'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return trim( sanitize_text_field( wp_unslash( $_GET['s'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	}

	return '';
}

/**
 * Куда вернуть покупателя после сброса поиска.
 *
 * @return string
 */
function os_catalog_search_reset_url() {
	if ( function_exists( 'is_product_taxonomy' ) && is_product_taxonomy() ) {
		$term = get_queried_object();
		if ( $term instanceof WP_Term && 'product_cat' === $term->taxonomy ) {
			$link = get_term_link( $term );
			if ( ! is_wp_error( $link ) ) {
				return $link;
			}
		}
	}

	return os_shop_url();
}

/**
 * Пустой поиск товаров возвращает полный каталог.
 */
function os_redirect_empty_product_search() {
	if ( is_admin() || ! is_search() ) {
		return;
	}

	if ( '' !== os_catalog_search_query() ) {
		return;
	}

	wp_safe_redirect( os_shop_url() );
	exit;
}
add_action( 'template_redirect', 'os_redirect_empty_product_search', 3 );

/**
 * После сохранения корзины открывает её обычным GET-запросом.
 *
 * WooCommerce не делает редирект, если форма отправлена с самой страницы корзины.
 * Без этого обновление страницы просит подтвердить повторную отправку формы.
 */
function os_redirect_cart_after_post() {
	if ( is_admin() || ! function_exists( 'is_cart' ) || ! is_cart() ) {
		return;
	}

	if ( 'POST' !== strtoupper( (string) ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) ) {
		return;
	}

	if ( empty( $_POST['woocommerce-cart-nonce'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
		return;
	}

	$requested_with = isset( $_SERVER['HTTP_X_REQUESTED_WITH'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_X_REQUESTED_WITH'] ) ) : '';
	if ( 'os-cart' === $requested_with ) {
		return;
	}

	wp_safe_redirect( os_cart_page_url( os_cart_current_page() ) );
	exit;
}
add_action( 'template_redirect', 'os_redirect_cart_after_post', 20 );

/**
 * Сколько позиций корзины показывать на одной странице.
 *
 * @return int
 */
function os_cart_per_page() {
	return 100;
}

/**
 * Видимые позиции корзины в порядке списка.
 *
 * @return array<string, array>
 */
function os_cart_visible_items() {
	$items = array();

	if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
		return $items;
	}

	foreach ( WC()->cart->get_cart() as $cart_item_key => $cart_item ) {
		$product = apply_filters( 'woocommerce_cart_item_product', $cart_item['data'], $cart_item, $cart_item_key );
		$visible = apply_filters( 'woocommerce_cart_item_visible', true, $cart_item, $cart_item_key );

		if ( ! $product instanceof WC_Product || ! $product->exists() || $cart_item['quantity'] <= 0 || ! $visible ) {
			continue;
		}

		$items[ $cart_item_key ] = $cart_item;
	}

	return $items;
}

/**
 * Число страниц корзины.
 *
 * @param int|null $total Число видимых позиций.
 * @return int
 */
function os_cart_page_count( $total = null ) {
	if ( null === $total ) {
		$total = count( os_cart_visible_items() );
	}

	return max( 1, (int) ceil( (int) $total / os_cart_per_page() ) );
}

/**
 * Запрошенная страница корзины.
 *
 * @return int
 */
function os_cart_requested_page() {
	$page = 1;

	if ( isset( $_POST['cart-page'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$page = absint( wp_unslash( $_POST['cart-page'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
	} elseif ( isset( $_GET['cart-page'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$page = absint( wp_unslash( $_GET['cart-page'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	}

	return max( 1, $page );
}

/**
 * Текущая страница корзины в пределах доступных страниц.
 *
 * @return int
 */
function os_cart_current_page() {
	return min( os_cart_requested_page(), os_cart_page_count() );
}

/**
 * Ссылка на страницу корзины.
 *
 * @param int $page Номер страницы.
 * @return string
 */
function os_cart_page_url( $page ) {
	$page = max( 1, (int) $page );
	$url  = wc_get_cart_url();

	if ( $page > 1 ) {
		$url = add_query_arg( 'cart-page', $page, $url );
	}

	return $url;
}

/**
 * Если в адресе страница больше доступной, открывает последнюю страницу корзины.
 */
function os_redirect_cart_page_overflow() {
	if ( is_admin() || ! function_exists( 'is_cart' ) || ! is_cart() ) {
		return;
	}

	if ( 'GET' !== strtoupper( (string) ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) ) {
		return;
	}

	if ( ! isset( $_GET['cart-page'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return;
	}

	$requested = os_cart_requested_page();
	$current   = os_cart_current_page();

	if ( $requested === $current && $requested > 1 ) {
		return;
	}

	wp_safe_redirect( os_cart_page_url( $current ) );
	exit;
}
add_action( 'template_redirect', 'os_redirect_cart_page_overflow', 21 );

/**
 * Заголовок поиска без пустых кавычек, если запрос пустой.
 *
 * @param string $title Заголовок архива.
 * @return string
 */
function os_search_page_title( $title ) {
	if ( function_exists( 'is_product_taxonomy' ) && is_product_taxonomy() ) {
		$term = get_queried_object();
		if ( $term instanceof WP_Term && 'product_cat' === $term->taxonomy ) {
			return $term->name;
		}

		return $title;
	}

	if ( ! is_search() ) {
		return $title;
	}

	$query = os_catalog_search_query();
	if ( '' === $query ) {
		return __( 'Поиск', 'os' );
	}

	return sprintf(
		/* translators: %s search query */
		__( 'Результат поиска: «%s»', 'os' ),
		$query
	);
}
add_filter( 'woocommerce_page_title', 'os_search_page_title' );

/**
 * Крошка поиска без пустых кавычек.
 *
 * @param array<int, array<int, string>> $crumbs Крошки WooCommerce.
 * @return array<int, array<int, string>>
 */
function os_search_breadcrumb( $crumbs ) {
	if ( ! is_search() || ! is_array( $crumbs ) || empty( $crumbs ) ) {
		return $crumbs;
	}

	if ( function_exists( 'is_product_taxonomy' ) && is_product_taxonomy() ) {
		return $crumbs;
	}

	$last = count( $crumbs ) - 1;
	$query = os_catalog_search_query();
	$crumbs[ $last ][0] = '' === $query
		? __( 'Поиск', 'os' )
		: sprintf(
			/* translators: %s search query */
			__( 'Результат поиска «%s»', 'os' ),
			$query
		);

	return $crumbs;
}
add_filter( 'woocommerce_get_breadcrumb', 'os_search_breadcrumb' );

/**
 * Подсвечивает совпадение с поисковым запросом в тексте выдачи.
 *
 * @param string $text Исходный текст.
 * @return string
 */
function os_search_highlight( $text ) {
	$text  = (string) $text;
	$query = os_catalog_search_query();
	if ( '' === $query ) {
		return esc_html( $text );
	}

	$escaped = esc_html( $text );
	$tokens  = preg_split( '/\s+/u', $query );
	$marked  = $escaped;

	foreach ( (array) $tokens as $token ) {
		$token = trim( (string) $token );
		if ( '' === $token ) {
			continue;
		}

		$pattern = '/' . preg_quote( esc_html( $token ), '/' ) . '/iu';
		$next    = preg_replace( $pattern, '<mark>$0</mark>', $marked );
		if ( is_string( $next ) ) {
			$marked = $next;
		}
	}

	return $marked;
}

/**
 * Крестик сброса поиска, если запрос уже выполнен.
 */
function os_search_clear_button() {
	if ( '' === os_catalog_search_query() ) {
		return;
	}
	?>
	<a class="search-clear" href="<?php echo esc_url( os_catalog_search_reset_url() ); ?>" aria-label="<?php esc_attr_e( 'Сбросить поиск', 'os' ); ?>">
		<span aria-hidden="true">&times;</span>
	</a>
	<?php
}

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

/**
 * Бренд товара: мета-поле или первое слово названия.
 *
 * @param WC_Product $product Товар.
 * @return string
 */
function os_product_brand( $product ) {
	$term = os_product_brand_term( $product );
	return $term ? (string) $term->name : '';
}

/**
 * Термин бренда из таксономии product_brand.
 *
 * @param WC_Product $product Товар.
 * @return WP_Term|null
 */
function os_product_brand_term( $product ) {
	if ( ! $product instanceof WC_Product || ! taxonomy_exists( 'product_brand' ) ) {
		return null;
	}

	$terms = get_the_terms( $product->get_id(), 'product_brand' );
	if ( ( empty( $terms ) || is_wp_error( $terms ) ) && $product->is_type( 'variation' ) ) {
		$terms = get_the_terms( $product->get_parent_id(), 'product_brand' );
	}
	if ( empty( $terms ) || is_wp_error( $terms ) ) {
		return null;
	}

	return $terms[0];
}

/**
 * Slug бренда для сравнения аналогов.
 *
 * @param WC_Product $product Товар.
 * @return string
 */
function os_product_brand_key( $product ) {
	$term = os_product_brand_term( $product );
	return $term ? (string) $term->slug : '';
}

/**
 * Разрешает назначать product_brand вариациям.
 */
function os_register_brand_for_variations() {
	if ( taxonomy_exists( 'product_brand' ) ) {
		register_taxonomy_for_object_type( 'product_brand', 'product_variation' );
	}
}
add_action( 'init', 'os_register_brand_for_variations', 30 );

/**
 * Slug объёма товара или вариации.
 *
 * @param WC_Product $product Товар.
 * @return string
 */
function os_product_volume_slug( $product ) {
	if ( ! $product instanceof WC_Product ) {
		return '';
	}

	if ( $product->is_type( 'variation' ) ) {
		$attrs = $product->get_attributes();
		if ( ! empty( $attrs['pa_obem'] ) ) {
			return (string) $attrs['pa_obem'];
		}
	}

	$terms = wc_get_product_terms( $product->get_id(), 'pa_obem', array( 'fields' => 'slugs' ) );
	if ( ! empty( $terms ) && ! is_wp_error( $terms ) && 1 === count( $terms ) ) {
		return (string) $terms[0];
	}

	return '';
}

/**
 * Самая глубокая рубрика товара.
 *
 * @param int $product_id ID товара.
 * @return int
 */
function os_product_deepest_cat_id( $product_id ) {
	$terms = get_the_terms( $product_id, 'product_cat' );
	if ( empty( $terms ) || is_wp_error( $terms ) ) {
		return 0;
	}

	$best_id    = 0;
	$best_depth = -1;
	foreach ( $terms as $term ) {
		$depth = count( get_ancestors( (int) $term->term_id, 'product_cat' ) );
		if ( $depth > $best_depth ) {
			$best_depth = $depth;
			$best_id    = (int) $term->term_id;
		}
	}

	return $best_id;
}


/**
 * Нормализованное название товара для разбора типа детали.
 *
 * @param WC_Product $product Товар.
 * @return string
 */
function os_product_name_key( $product ) {
	$name = $product instanceof WC_Product ? (string) $product->get_name() : '';
	return function_exists( 'mb_strtolower' ) ? mb_strtolower( $name, 'UTF-8' ) : strtolower( $name );
}

/**
 * Есть ли фрагмент в нормализованном названии.
 *
 * @param string $name   Название.
 * @param string $needle Фрагмент.
 * @return bool
 */
function os_name_has( $name, $needle ) {
	if ( function_exists( 'mb_strpos' ) ) {
		return false !== mb_strpos( $name, $needle );
	}

	return false !== strpos( $name, $needle );
}

/**
 * Тип детали для подбора аналогов.
 *
 * Сначала берём мета-поле `_os_part_kind`, иначе определяем по названию и типу товара.
 *
 * @param WC_Product $product Товар.
 * @return string
 */
function os_product_part_kind( $product ) {
	if ( ! $product instanceof WC_Product ) {
		return '';
	}

	$meta = sanitize_title( (string) $product->get_meta( '_os_part_kind' ) );
	if ( '' !== $meta ) {
		return $meta;
	}

	$name = os_product_name_key( $product );

	if ( $product->is_type( 'grouped' ) || os_name_has( $name, 'комплект' ) ) {
		if ( os_name_has( $name, 'фильтр' ) ) {
			return 'filter-kit';
		}
		return 'kit';
	}
	if ( os_name_has( $name, 'фильтр маслян' ) ) {
		return 'filter-oil';
	}
	if ( os_name_has( $name, 'фильтр воздуш' ) ) {
		return 'filter-air';
	}
	if ( os_name_has( $name, 'фильтр салон' ) ) {
		return 'filter-cabin';
	}
	if ( os_name_has( $name, 'свеч' ) ) {
		return 'spark-plug';
	}
	if ( os_name_has( $name, 'ремень' ) ) {
		return 'belt';
	}
	if ( os_name_has( $name, 'колодк' ) ) {
		if ( os_name_has( $name, 'задн' ) ) {
			return 'pads-rear';
		}
		if ( os_name_has( $name, 'передн' ) ) {
			return 'pads-front';
		}
		return 'pads';
	}
	if ( os_name_has( $name, 'масло' ) ) {
		return 'oil-engine';
	}
	if ( os_name_has( $name, 'амортизатор' ) ) {
		return 'shock';
	}
	if ( os_name_has( $name, 'акб' ) || os_name_has( $name, 'аккумулятор' ) ) {
		return 'battery';
	}

	return '';
}

/**
 * Ключевые характеристики товара для сравнения аналогов.
 *
 * @param WC_Product $product Товар.
 * @return array<int, string>
 */
function os_product_analog_kinds( $product ) {
	$kind = os_product_part_kind( $product );
	$kinds = $kind ? array( $kind ) : array();

	if ( $product instanceof WC_Product && $product->is_type( 'grouped' ) ) {
		foreach ( os_grouped_child_products( $product ) as $child ) {
			$child_kind = os_product_part_kind( $child );
			if ( $child_kind ) {
				$kinds[] = $child_kind;
			}
		}
	}

	return array_values( array_unique( $kinds ) );
}

/**
 * Один ли тип детали у двух товаров.
 *
 * Сначала сравниваем `_os_part_kind`. Если типа нет хотя бы у одного товара,
 * берём самую глубокую рубрику `product_cat`.
 *
 * @param WC_Product $product Товар.
 * @param WC_Product $analog  Кандидат.
 * @return bool
 */
function os_product_analog_same_type( $product, $analog ) {
	$product_kinds = os_product_analog_kinds( $product );
	$analog_kind   = os_product_part_kind( $analog );

	if ( $product_kinds && $analog_kind ) {
		return in_array( $analog_kind, $product_kinds, true );
	}

	$product_cat = os_product_deepest_cat_id( $product->get_id() );
	$analog_cat  = os_product_deepest_cat_id( $analog->get_id() );

	return $product_cat && $product_cat === $analog_cat;
}

/**
 * Совпадает ли применяемость аналога с машинами текущего товара.
 *
 * Выбранная в фильтре машина на блок аналогов не влияет: сравниваются
 * только применяемости двух товаров.
 *
 * @param WC_Product $product Товар.
 * @param WC_Product $analog  Кандидат.
 * @return bool
 */
function os_product_analog_fitment_matches( $product, $analog ) {
	return os_product_analogs_share_vehicle( $product, $analog );
}

/**
 * Совпадают ли ключевые характеристики двух товаров.
 *
 * @param WC_Product $product Товар.
 * @param WC_Product $analog  Кандидат.
 * @return bool
 */
function os_product_analog_matches( $product, $analog ) {
	if ( ! os_product_analog_same_type( $product, $analog ) ) {
		return false;
	}

	$volume        = os_product_volume_slug( $product );
	$analog_volume = os_product_volume_slug( $analog );
	if ( $volume && $analog_volume && $volume !== $analog_volume ) {
		return false;
	}

	return true;
}


/**
 * Аналоги товара: тот же тип детали, та же применяемость, другой бренд.
 *
 * @param WC_Product $product Товар.
 * @param int        $limit   Сколько позиций вернуть.
 * @return array<int, WC_Product>
 */
function os_product_analogs( $product, $limit = 0, $offset = 0 ) {
	$ids = os_product_analog_ids( $product );
	if ( $limit > 0 ) {
		$ids = array_slice( $ids, max( 0, (int) $offset ), (int) $limit );
	}

	if ( $ids ) {
		_prime_post_caches( $ids, true, true );
	}

	$analogs = array();
	foreach ( $ids as $analog_id ) {
		$analog = wc_get_product( $analog_id );
		if ( $analog instanceof WC_Product && $analog->is_visible() ) {
			$analogs[] = $analog;
		}
	}

	return $analogs;
}

/**
 * Сколько аналогов показывать на карточке сразу.
 *
 * @return int
 */
function os_analog_preview_limit() {
	return 8;
}

/**
 * Потолок одной AJAX-порции аналогов.
 *
 * @return int
 */
function os_analog_ajax_limit() {
	return 24;
}

/**
 * Версия кэша каталога: аналоги и подбор по машине.
 *
 * @return string
 */
function os_catalog_cache_version() {
	return (string) get_option( 'os_catalog_cache_ver', '1' );
}

/**
 * Сбрасывает кэш аналогов и подбора после изменения товара.
 */
function os_bump_catalog_cache() {
	update_option( 'os_catalog_cache_ver', (string) time(), false );
}
add_action( 'save_post_product', 'os_bump_catalog_cache' );
add_action( 'deleted_post', 'os_bump_catalog_cache' );

/**
 * Кандидаты в аналоги: тот же тип детали или рубрика, плюс пересечение применяемости.
 *
 * @param WC_Product $product Товар.
 * @return array<int, int>
 */
function os_product_analog_candidate_ids( $product ) {
	$exclude_ids = array( $product->get_id() );
	if ( $product->is_type( 'grouped' ) ) {
		$exclude_ids = array_merge( $exclude_ids, array_map( 'intval', $product->get_children() ) );
	}

	$args = array(
		'post_type'              => 'product',
		'post_status'            => 'publish',
		'posts_per_page'         => -1,
		'post__not_in'           => $exclude_ids,
		'fields'                 => 'ids',
		'no_found_rows'          => true,
		'update_post_meta_cache' => true,
		'update_post_term_cache' => true,
	);

	$kind_values = array();
	$raw_kind    = (string) $product->get_meta( '_os_part_kind' );
	if ( '' !== $raw_kind ) {
		$kind_values[] = $raw_kind;
		$kind_values[] = sanitize_title( $raw_kind );
		$kind_values[] = rawurldecode( $raw_kind );
	}
	foreach ( os_product_analog_kinds( $product ) as $kind ) {
		$kind_values[] = $kind;
		$kind_values[] = rawurldecode( $kind );
	}
	$kind_values = array_values( array_unique( array_filter( $kind_values ) ) );

	$meta_query = array( 'relation' => 'AND' );
	if ( $kind_values ) {
		$meta_query[] = array(
			'relation' => 'OR',
			array(
				'key'     => '_os_part_kind',
				'value'   => $kind_values,
				'compare' => 'IN',
			),
			array(
				'key'     => '_os_part_kind',
				'compare' => 'NOT EXISTS',
			),
			array(
				'key'     => '_os_part_kind',
				'value'   => '',
				'compare' => '=',
			),
		);
	} else {
		$cat_id = os_product_deepest_cat_id( $product->get_id() );
		if ( $cat_id ) {
			$args['tax_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
				array(
					'taxonomy' => 'product_cat',
					'field'    => 'term_id',
					'terms'    => array( $cat_id ),
				),
			);
		}
	}

	$table_ready = function_exists( 'os_fitment_table_in_use' ) && os_fitment_table_in_use();
	if ( $table_ready ) {
		$related_ids = os_fitment_table_related_product_ids( $product );
		$has_fitment = function_exists( 'os_product_fitment' ) && os_product_fitment( $product );
		if ( $has_fitment ) {
			if ( ! $related_ids ) {
				return array();
			}
			$args['post__in'] = $related_ids;
		}
	} else {
		$fitment_query = os_product_analog_fitment_meta_query( $product );
		if ( $fitment_query ) {
			$meta_query[] = $fitment_query;
		}
	}

	if ( count( $meta_query ) > 1 ) {
		$args['meta_query'] = $meta_query; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
	}

	$query = new WP_Query( $args );

	return array_map( 'intval', $query->posts );
}

/**
 * Meta_query по применяемости для кандидатов в аналоги.
 *
 * @param WC_Product $product Товар.
 * @return array<string, mixed>|null
 */
function os_product_analog_fitment_meta_query( $product ) {
	$rows = os_product_fitment( $product );
	if ( ! $rows ) {
		return null;
	}

	$clauses = array( 'relation' => 'OR' );
	foreach ( os_product_fitment_vehicle_ids( $product ) as $vehicle_id ) {
		$clauses[] = array(
			'key'     => '_os_fitment',
			'value'   => '"vehicle_id":' . (int) $vehicle_id,
			'compare' => 'LIKE',
		);
	}
	foreach ( $rows as $row ) {
		if ( empty( $row['make'] ) || empty( $row['model'] ) ) {
			continue;
		}
		$clauses[] = array(
			'relation' => 'AND',
			array(
				'key'     => '_os_fitment',
				'value'   => '"make":"' . $row['make'] . '"',
				'compare' => 'LIKE',
			),
			array(
				'key'     => '_os_fitment',
				'value'   => '"model":"' . $row['model'] . '"',
				'compare' => 'LIKE',
			),
		);
	}

	return count( $clauses ) > 1 ? $clauses : null;
}

/**
 * Meta_query товаров, у которых в применяемости есть выбранная машина.
 *
 * @param array<string, string> $vehicle Автомобиль.
 * @return array<string, mixed>|null
 */
function os_fitment_vehicle_meta_query( $vehicle ) {
	if ( ! is_array( $vehicle ) ) {
		return null;
	}

	$vehicle_id = isset( $vehicle['vehicle_id'] ) ? absint( $vehicle['vehicle_id'] ) : 0;
	if ( $vehicle_id ) {
		return array(
			'key'     => '_os_fitment',
			'value'   => '"vehicle_id":' . $vehicle_id,
			'compare' => 'LIKE',
		);
	}

	$make  = isset( $vehicle['make'] ) ? (string) $vehicle['make'] : '';
	$model = isset( $vehicle['model'] ) ? (string) $vehicle['model'] : '';
	if ( '' === $make ) {
		return null;
	}

	$query = array(
		array(
			'key'     => '_os_fitment',
			'value'   => '"make":"' . $make . '"',
			'compare' => 'LIKE',
		),
	);

	if ( '' !== $model ) {
		$query['relation'] = 'AND';
		$query[]           = array(
			'key'     => '_os_fitment',
			'value'   => '"model":"' . $model . '"',
			'compare' => 'LIKE',
		);
	}

	return $query;
}

/**
 * Id всех подходящих аналогов товара.
 *
 * @param WC_Product $product Товар.
 * @return array<int, int>
 */
function os_product_analog_ids( $product ) {
	if ( ! $product instanceof WC_Product ) {
		return array();
	}

	static $runtime = array();

	$cache_key = 'os_analog_ids_' . md5( os_catalog_cache_version() . '|' . $product->get_id() );
	if ( isset( $runtime[ $cache_key ] ) ) {
		return $runtime[ $cache_key ];
	}

	$cached = get_transient( $cache_key );
	if ( is_array( $cached ) ) {
		$runtime[ $cache_key ] = $cached;
		return $cached;
	}

	$brand_key     = os_product_brand_key( $product );
	$candidate_ids = os_product_analog_candidate_ids( $product );
	if ( $candidate_ids ) {
		_prime_post_caches( $candidate_ids, true, true );
	}

	$ids = array();
	foreach ( $candidate_ids as $analog_id ) {
		$analog = wc_get_product( $analog_id );
		if ( ! $analog instanceof WC_Product || ! $analog->is_visible() ) {
			continue;
		}
		$analog_brand = os_product_brand_key( $analog );
		if ( $brand_key && $analog_brand && $analog_brand === $brand_key ) {
			continue;
		}
		if ( ! os_product_analog_matches( $product, $analog ) ) {
			continue;
		}
		if ( ! os_product_analog_fitment_matches( $product, $analog ) ) {
			continue;
		}
		$ids[] = (int) $analog_id;
	}

	$ids                   = array_values( array_unique( $ids ) );
	$runtime[ $cache_key ] = $ids;
	set_transient( $cache_key, $ids, HOUR_IN_SECONDS );

	return $ids;
}

/**
 * HTML карточки аналога.
 *
 * @param WC_Product $analog Аналог.
 * @return string
 */
function os_analog_card_html( $analog ) {
	if ( ! $analog instanceof WC_Product ) {
		return '';
	}

	$analog_url   = $analog->get_permalink();
	$analog_sku   = $analog->get_sku() ? $analog->get_sku() : (string) $analog->get_id();
	$analog_oem   = os_product_oem( $analog );
	$analog_stock = $analog->is_in_stock();
	$analog_buy   = $analog->is_purchasable() && $analog_stock;

	ob_start();
	?>
	<article class="part-row" data-analog data-analog-volume="<?php echo esc_attr( os_product_volume_slug( $analog ) ); ?>" data-analog-brand="<?php echo esc_attr( os_product_brand( $analog ) ); ?>">
		<a class="part-row__photo" href="<?php echo esc_url( $analog_url ); ?>">
			<img src="<?php echo esc_url( os_product_image_url( $analog ) ); ?>" alt="<?php echo esc_attr( $analog->get_name() ); ?>" width="160" height="120" loading="lazy">
		</a>
		<div class="part-row__info">
			<p class="part-row__brand"><?php echo esc_html( os_product_brand( $analog ) . ' · ' . $analog_sku ); ?></p>
			<h2><a href="<?php echo esc_url( $analog_url ); ?>"><?php echo esc_html( $analog->get_name() ); ?></a></h2>
			<p class="part-row__sku">
				<?php if ( $analog_oem ) : ?>
					OEM <?php echo esc_html( $analog_oem ); ?> ·
				<?php endif; ?>
				<a href="<?php echo esc_url( $analog_url ); ?>"><?php esc_html_e( 'Возможные замены', 'os' ); ?></a>
			</p>
		</div>
		<div class="part-row__meta">
			<?php if ( ! os_price_is_empty( $analog->get_price() ) ) : ?>
				<p class="part-row__stock <?php echo $analog_stock ? 'is-ok' : 'is-wait'; ?>"><?php echo esc_html( os_product_stock_label( $analog ) ); ?></p>
				<p class="part-row__eta"><?php echo esc_html( os_product_eta_label( $analog ) ); ?></p>
			<?php endif; ?>
		</div>
		<div class="part-row__buy">
			<strong><?php echo wp_kses_post( os_format_price_html( $analog->get_price() ) ); ?></strong>
			<?php echo os_cart_control_html( $analog, __( 'В корзину', 'os' ), $analog_buy ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		</div>
	</article>
	<?php
	return (string) ob_get_clean();
}

/**
 * Поле бренда у вариации: термин product_brand.
 *
 * @param int     $loop           Индекс вариации.
 * @param array   $variation_data Данные вариации.
 * @param WP_Post $variation      Вариация.
 */
function os_variation_brand_field( $loop, $variation_data, $variation ) {
	$terms   = taxonomy_exists( 'product_brand' ) ? get_terms(
		array(
			'taxonomy'   => 'product_brand',
			'hide_empty' => false,
		)
	) : array();
	$current = wp_get_object_terms( $variation->ID, 'product_brand', array( 'fields' => 'ids' ) );
	$current = ( ! empty( $current ) && ! is_wp_error( $current ) ) ? (int) $current[0] : 0;

	echo '<p class="form-row form-row-full"><label for="os_variation_brand_' . esc_attr( (string) $loop ) . '">' . esc_html__( 'Бренд', 'os' ) . '</label>';
	echo '<select id="os_variation_brand_' . esc_attr( (string) $loop ) . '" name="os_variation_brand[' . esc_attr( (string) $loop ) . ']">';
	echo '<option value="0">' . esc_html__( 'Как у товара', 'os' ) . '</option>';
	if ( ! empty( $terms ) && ! is_wp_error( $terms ) ) {
		foreach ( $terms as $term ) {
			printf(
				'<option value="%1$d"%2$s>%3$s</option>',
				(int) $term->term_id,
				selected( $current, (int) $term->term_id, false ),
				esc_html( $term->name )
			);
		}
	}
	echo '</select></p>';
}
add_action( 'woocommerce_product_after_variable_attributes', 'os_variation_brand_field', 10, 3 );

/**
 * Сохраняет бренд вариации в таксономии product_brand.
 *
 * @param int $variation_id ID вариации.
 * @param int $loop         Индекс.
 */
function os_variation_brand_save( $variation_id, $loop ) {
	if ( ! taxonomy_exists( 'product_brand' ) || ! isset( $_POST['os_variation_brand'][ $loop ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
		return;
	}

	$term_id = absint( wp_unslash( $_POST['os_variation_brand'][ $loop ] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
	if ( $term_id ) {
		wp_set_object_terms( $variation_id, array( $term_id ), 'product_brand' );
		return;
	}

	wp_set_object_terms( $variation_id, array(), 'product_brand' );
}
add_action( 'woocommerce_save_product_variation', 'os_variation_brand_save', 10, 2 );

