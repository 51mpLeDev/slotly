# Slotly backend

Laravel 12 API для сервиса онлайн-записи Slotly.

## Запуск

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
php artisan serve --host=127.0.0.1 --port=8000
```

Тесты:

```bash
php artisan test
```

Подробности установки, API и webhook описаны в корневом `README.md`.
