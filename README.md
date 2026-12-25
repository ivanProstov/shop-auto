# AutoShop WP

Локальный WordPress для магазина автозапчастей ОСЬ.

Репозиторий: `shop-auto`. Папка проекта: `AutoShop WP`.

## Локальный запуск

Нужны Docker и Docker Compose.

```bash
cp .env.example .env
docker compose up -d
```

Сайт: [http://localhost:8080](http://localhost:8080)

Первый запуск можно завершить мастером WordPress или командой:

```bash
docker compose --profile cli run --rm wpcli core install \
  --url=http://localhost:8080 \
  --title="ОСЬ" \
  --admin_user=admin \
  --admin_password=admin_local \
  --admin_email=admin@os-parts.local \
  --skip-email
```

Админка: [http://localhost:8080/wp-admin](http://localhost:8080/wp-admin)

Остановка:

```bash
docker compose down
```

Полная очистка локальных данных:

```bash
docker compose down -v
```

## Состав

- `wordpress`: PHP 8.3 и Apache, порт `8080`
- `db`: MariaDB 11.4
- `wpcli`: служебный контейнер WP-CLI, профиль `cli`

Страницы отдаёт PHP на сервере. Витрина не строится как SPA на React или Vue. Уникальные `title` страниц даёт стандартный механизм WordPress (`title-tag`). Meta description и расширенное SEO позже подключим через Yoast SEO или аналог.

Кастомная тема WooCommerce появится следующим этапом. Сейчас основа — чистый WordPress.

## Деплой без Docker

На сервере без контейнеров WordPress должен работать на обычном PHP. Git на таком сервере использовать нельзя: тему, плагины и `wp-config` заливают вручную по FTP с локальной машины. Подробности плана: `doc/13-autoshop-wp-deploy.md` в соседней папке документации.
