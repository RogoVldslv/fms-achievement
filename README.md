# ФМШ Достижения

Веб-платформа сообщества выпускников и учеников ФМШ: каталог участников с рейтингом и фильтрацией, профили с результатами ЕГЭ и достижениями, личный кабинет, обмен контактами по запросу и панель модерации.

## Стек

- Laravel 13, PHP 8.4, MariaDB 11.8
- Livewire, Filament 5.4, Tailwind CSS v4 (Vite)
- Laravel Sail (Docker)


## Первый запуск

1. Создайте файл конфигурации окружения:

```bash
cp .env.example .env
```

2. Установите PHP-зависимости (вместе с ними установится Sail):

```bash
docker run --rm \
    --user "$(id -u):$(id -g)" \
    --env COMPOSER_HOME=/tmp/composer \
    --volume "$(pwd):/var/www/html" \
    --workdir /var/www/html \
    laravelsail/php84-composer:latest \
    composer install '--ignore-platform-req=ext-*' --no-interaction
```

3. Соберите контейнеры и выполните первоначальную настройку (создание ключа приложения, миграции, установка JS-зависимостей и сборка фронтенда):

```bash
./vendor/bin/sail up -d --build
./vendor/bin/sail composer run setup
```

При необходимости наполните базу демо-данными:

```bash
./vendor/bin/sail artisan db:seed
```

## Ежедневный запуск и основные команды

```bash
# Запустить / остановить окружение
./vendor/bin/sail up -d
./vendor/bin/sail down

# Сборка фронтенда (dev-сервер или production-сборка)
./vendor/bin/sail npm run dev
./vendor/bin/sail npm run build

# Миграции и сидеры
./vendor/bin/sail artisan migrate
./vendor/bin/sail artisan db:seed

# Запуск тестов
./vendor/bin/sail test
```

## Локальные адреса

| Сервис | Адрес |
| --- | --- |
| Приложение | http://localhost:8080 |
| Adminer | http://localhost:8081 |
| MariaDB (для внешних клиентов) | `127.0.0.1:3307` |

Параметры подключения по умолчанию в `.env.example`: база `fms_history`, пользователь `sail`, пароль `password` (внутри Docker-сети хост `mariadb`, порт `3306`).
