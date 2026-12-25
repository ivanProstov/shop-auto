<?php
/**
 * Витринные заглушки: категории, марки, гараж и автопарки.
 * Товары каталога берутся из WooCommerce, эти массивы для витрины не используются.
 *
 * @package Os
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * URL картинки темы.
 *
 * @param string $file Имя файла в assets/img.
 * @return string
 */
function os_img( $file ) {
	return get_template_directory_uri() . '/assets/img/' . ltrim( $file, '/' );
}

/**
 * Категории витрины.
 *
 * @return array<int, array<string, string>>
 */
function os_mock_categories() {
	return array(
		array(
			'id'    => 'to',
			'name'  => 'ТО и фильтры',
			'image' => 'part-filter.jpg',
			'lead'  => 'Масляные, воздушные и салонные фильтры',
		),
		array(
			'id'    => 'brakes',
			'name'  => 'Тормоза',
			'image' => 'part-brake.jpg',
			'lead'  => 'Диски, колодки, суппорты',
		),
		array(
			'id'    => 'suspension',
			'name'  => 'Подвеска',
			'image' => 'part-shock.jpg',
			'lead'  => 'Амортизаторы, рычаги, опоры',
		),
		array(
			'id'    => 'engine',
			'name'  => 'Двигатель',
			'image' => 'part-engine.jpg',
			'lead'  => 'Ремни, помпы, датчики',
		),
		array(
			'id'    => 'electric',
			'name'  => 'Электрика',
			'image' => 'part-electric.jpg',
			'lead'  => 'АКБ, фары, генераторы',
		),
		array(
			'id'    => 'oils',
			'name'  => 'Масла и жидкости',
			'image' => 'part-oil.jpg',
			'lead'  => 'Моторные масла и антифриз',
		),
		array(
			'id'    => 'body',
			'name'  => 'Кузов',
			'image' => 'car-sedan.jpg',
			'lead'  => 'Оптика, зеркала, крепёж',
		),
		array(
			'id'    => 'transmission',
			'name'  => 'Трансмиссия',
			'image' => 'workshop.jpg',
			'lead'  => 'Сцепление, ШРУС, приводы',
		),
	);
}

/**
 * Дерево марок для формы подбора.
 *
 * @return array<string, array<string, mixed>>
 */
function os_mock_vehicle_tree() {
	return array(
		'toyota'     => array(
			'name'   => 'Toyota',
			'models' => array(
				'camry'   => array( 'name' => 'Camry', 'years' => range( 2024, 2018 ), 'engines' => array( '2.0', '2.5', '3.5' ) ),
				'rav4'    => array( 'name' => 'RAV4', 'years' => range( 2024, 2019 ), 'engines' => array( '2.0', '2.5' ) ),
				'corolla' => array( 'name' => 'Corolla', 'years' => range( 2024, 2019 ), 'engines' => array( '1.6', '1.8' ) ),
			),
		),
		'bmw'        => array(
			'name'   => 'BMW',
			'models' => array(
				'3'  => array( 'name' => '3 серии', 'years' => range( 2024, 2019 ), 'engines' => array( '2.0', '3.0' ) ),
				'5'  => array( 'name' => '5 серии', 'years' => range( 2023, 2017 ), 'engines' => array( '2.0', '3.0' ) ),
				'x5' => array( 'name' => 'X5', 'years' => range( 2024, 2018 ), 'engines' => array( '3.0', '4.4' ) ),
			),
		),
		'kia'        => array(
			'name'   => 'Kia',
			'models' => array(
				'rio'      => array( 'name' => 'Rio', 'years' => range( 2024, 2017 ), 'engines' => array( '1.4', '1.6' ) ),
				'sportage' => array( 'name' => 'Sportage', 'years' => range( 2024, 2018 ), 'engines' => array( '2.0', '2.4' ) ),
			),
		),
		'hyundai'    => array(
			'name'   => 'Hyundai',
			'models' => array(
				'solaris' => array( 'name' => 'Solaris', 'years' => range( 2024, 2017 ), 'engines' => array( '1.4', '1.6' ) ),
				'tucson'  => array( 'name' => 'Tucson', 'years' => range( 2024, 2018 ), 'engines' => array( '2.0', '2.4' ) ),
			),
		),
		'vw'         => array(
			'name'   => 'Volkswagen',
			'models' => array(
				'polo'   => array( 'name' => 'Polo', 'years' => range( 2022, 2015 ), 'engines' => array( '1.4', '1.6' ) ),
				'tiguan' => array( 'name' => 'Tiguan', 'years' => range( 2024, 2017 ), 'engines' => array( '1.4', '2.0' ) ),
			),
		),
		'lada'       => array(
			'name'   => 'Lada',
			'models' => array(
				'vesta'  => array( 'name' => 'Vesta', 'years' => range( 2024, 2018 ), 'engines' => array( '1.6', '1.8' ) ),
				'granta' => array( 'name' => 'Granta', 'years' => range( 2024, 2018 ), 'engines' => array( '1.6' ) ),
			),
		),
	);
}

/**
 * Демо-строки склада.
 *
 * @return array<int, array<string, mixed>>
 */
function os_mock_products() {
	return array(
		array(
			'slug'         => 'filtr-maslyanyy-os-1001',
			'name'         => 'Фильтр масляный Bosch 0986',
			'brand'        => 'Bosch',
			'sku'          => 'OS-1001',
			'oem'          => '04152-YZZA6',
			'category'     => 'to',
			'kind'         => 'Аналог',
			'stock'        => '86 шт.',
			'stock_qty'    => 86,
			'eta'          => 'сегодня со склада',
			'price'        => '740 ₽',
			'price_amount' => '740',
			'currency'     => 'RUB',
			'image'        => 'part-filter.jpg',
			'lead'         => 'Оригинальный размер, клапан в корпусе, для регулярного ТО.',
		),
		array(
			'slug'         => 'kolodki-tormoznye-os-1002',
			'name'         => 'Колодки передние Brembo P 83 077',
			'brand'        => 'Brembo',
			'sku'          => 'OS-1002',
			'oem'          => '04465-33480',
			'category'     => 'brakes',
			'kind'         => 'Аналог',
			'stock'        => '24 шт.',
			'stock_qty'    => 24,
			'eta'          => 'сегодня со склада',
			'price'        => '6 890 ₽',
			'price_amount' => '6890',
			'currency'     => 'RUB',
			'image'        => 'part-brake.jpg',
			'lead'         => 'Стабильное торможение без скрипа, датчик износа в комплекте.',
		),
		array(
			'slug'         => 'amortizator-os-1003',
			'name'         => 'Амортизатор передний KYB Excel-G',
			'brand'        => 'KYB',
			'sku'          => 'OS-1003',
			'oem'          => '48510-8Z215',
			'category'     => 'suspension',
			'kind'         => 'Аналог',
			'stock'        => '18 шт.',
			'stock_qty'    => 18,
			'eta'          => 'сегодня со склада',
			'price'        => '9 120 ₽',
			'price_amount' => '9120',
			'currency'     => 'RUB',
			'image'        => 'part-shock.jpg',
			'lead'         => 'Газомасляная стойка для спокойного хода на городских дорогах.',
		),
		array(
			'slug'         => 'filtr-vozdushnyy-os-1004',
			'name'         => 'Фильтр воздушный Mann C 27 019',
			'brand'        => 'Mann',
			'sku'          => 'OS-1004',
			'oem'          => '13717582908',
			'category'     => 'to',
			'kind'         => 'Аналог',
			'stock'        => '41 шт.',
			'stock_qty'    => 41,
			'eta'          => 'сегодня со склада',
			'price'        => '1 280 ₽',
			'price_amount' => '1280',
			'currency'     => 'RUB',
			'image'        => 'part-filter.jpg',
			'lead'         => 'Плотная штора, точная посадка в корпус воздуховода.',
		),
		array(
			'slug'         => 'maslo-mobil-os-1005',
			'name'         => 'Масло Mobil 1 5W-30, 4 л',
			'brand'        => 'Mobil',
			'sku'          => 'OS-1005',
			'oem'          => 'MOBIL-5W30-4',
			'category'     => 'oils',
			'kind'         => 'Оригинал',
			'stock'        => '120 шт.',
			'stock_qty'    => 120,
			'eta'          => 'сегодня со склада',
			'price'        => '5 340 ₽',
			'price_amount' => '5340',
			'currency'     => 'RUB',
			'image'        => 'part-oil.jpg',
			'lead'         => 'Синтетика для бензиновых моторов, допуск для городского цикла.',
		),
		array(
			'slug'         => 'akb-varta-os-1006',
			'name'         => 'АКБ Varta Blue Dynamic 70 А·ч',
			'brand'        => 'OEM',
			'sku'          => 'OS-1006',
			'oem'          => '570901076',
			'category'     => 'electric',
			'kind'         => 'Оригинал',
			'stock'        => '15 шт.',
			'stock_qty'    => 15,
			'eta'          => 'сегодня со склада',
			'price'        => '11 200 ₽',
			'price_amount' => '11200',
			'currency'     => 'RUB',
			'image'        => 'part-electric.jpg',
			'lead'         => 'Пусковой ток для зимы, обратная полярность, гарантия 24 месяца.',
		),
	);
}

/**
 * Хиты склада для главной.
 *
 * @return array<int, array<string, mixed>>
 */
function os_mock_featured() {
	return array_slice( os_mock_products(), 0, 4 );
}

/**
 * Одна демо-карточка по slug или первая из списка.
 *
 * @param string $slug Ярлык товара.
 * @return array<string, mixed>
 */
function os_mock_product( $slug = '' ) {
	$products = os_mock_products();

	foreach ( $products as $product ) {
		if ( $slug && $product['slug'] === $slug ) {
			return os_mock_product_details( $product );
		}
	}

	return os_mock_product_details( $products[0] );
}

/**
 * Дополняет строку склада полями карточки.
 *
 * @param array<string, mixed> $product Строка каталога.
 * @return array<string, mixed>
 */
function os_mock_product_details( $product ) {
	$product['fitment'] = array(
		array( 'make' => 'Toyota', 'model' => 'Camry' ),
		array( 'make' => 'Toyota', 'model' => 'RAV4' ),
		array( 'make' => 'Toyota', 'model' => 'Corolla' ),
	);
	$product['analogs'] = array_values(
		array_filter(
			os_mock_products(),
			static function ( $item ) use ( $product ) {
				return $item['slug'] !== $product['slug'] && $item['category'] === $product['category'];
			}
		)
	);

	if ( empty( $product['analogs'] ) ) {
		$product['analogs'] = array_slice( os_mock_products(), 1, 2 );
	}

	return $product;
}

/**
 * Демо-машины гаража.
 *
 * @return array<int, array<string, string>>
 */
function os_mock_garage() {
	return array(
		array(
			'title' => 'Toyota Camry',
			'year'  => '2019',
			'vin'   => 'XW7BF4HK10S123401',
			'plate' => 'А123ВС777',
			'image' => 'car-sedan.jpg',
		),
		array(
			'title' => 'Kia Rio',
			'year'  => '2018',
			'vin'   => 'Z94C241BBJR123456',
			'plate' => 'К456ОР199',
			'image' => 'car-suv.jpg',
		),
	);
}

/**
 * Демо-автопарки.
 *
 * @return array<int, array<string, string>>
 */
function os_mock_fleets() {
	return array(
		array(
			'name'     => 'Север Логистик',
			'city'     => 'Москва',
			'vehicles' => '48',
			'contact'  => 'Ирина Белова',
			'image'    => 'fleet-yard.jpg',
		),
		array(
			'name'     => 'Сити Такси',
			'city'     => 'Химки',
			'vehicles' => '126',
			'contact'  => 'Павел Орлов',
			'image'    => 'car-sedan.jpg',
		),
		array(
			'name'     => 'Сервис Про',
			'city'     => 'Подольск',
			'vehicles' => '19',
			'contact'  => 'Олег Данилов',
			'image'    => 'car-van.jpg',
		),
	);
}

/**
 * Имя категории по id.
 *
 * @param string $id Идентификатор.
 * @return string
 */
function os_category_name( $id ) {
	foreach ( os_mock_categories() as $category ) {
		if ( $category['id'] === $id ) {
			return $category['name'];
		}
	}

	return 'Каталог';
}
