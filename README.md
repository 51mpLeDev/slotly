# Slotly

Slotly — MVP сервиса онлайн-записи для сервисного бизнеса. Администратор настраивает расписание и публикует ссылку, клиент выбирает свободный слот и подтверждает телефон, запись сохраняется в базе и отправляет webhook.

Интерфейс на русском языке. Код подтверждения в тестовом режиме всегда `0000`.

## Архитектура

Репозиторий разделён на два приложения:

- `backend` — Laravel 12, REST API, Sanctum cookie SPA authentication, SQLite, сервисный слой.
- `frontend` — Vue 3, TypeScript, Vite, Vue Router, Pinia, Axios, Tailwind CSS.

Бизнес-логика слотов, вместимости и отмены находится на backend. Frontend только отображает данные API.

Основные backend-сервисы:

- `AuthService` — отправка и проверка тестового кода, регистрация и вход.
- `ScheduleService` — создание и обновление расписания, публичный slug.
- `AvailabilityService` — генерация слотов по 60 минут с учётом рабочих дней, прошедшего времени и занятости.
- `BookingService` — атомарное создание и отмена записи.
- `WebhookService` — отправка `booking.created` через Laravel HTTP Client, событие и listener.

Защита от переполнения слота не опирается на особенности SQLite. В транзакции повторно проверяется число подтверждённых записей, а занятое место фиксируется строкой в `booking_seats` с уникальным ограничением `(schedule_id, booking_date, start_time, seat_number)`. На MySQL и PostgreSQL дополнительно используется `lockForUpdate`. Отмена меняет статус на `cancelled` и освобождает место, запись из базы не удаляется.

## Требования

- PHP 8.3+
- Composer
- Node.js 20+
- npm
- расширение PHP `pdo_sqlite`

## Установка backend

```bash
cd backend
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
```

`--seed` необязателен. Он создаёт демонстрационного администратора и клиента.

## Установка frontend

```bash
cd frontend
npm install
```

## Настройка `.env`

Основные параметры backend:

```env
APP_URL=http://localhost:8000
FRONTEND_URL=http://localhost:5173
SANCTUM_STATEFUL_DOMAINS=localhost:5173,127.0.0.1:5173,localhost:8000,127.0.0.1:8000
SESSION_DOMAIN=null
SESSION_SAME_SITE=lax
DB_CONNECTION=sqlite
AUTH_TEST_CODE=0000
WEBHOOK_URL=
```

Открывайте frontend и backend на одном хосте: либо `localhost`, либо `127.0.0.1`. Cookie сессии не общие для этих двух имён.

Если `WEBHOOK_URL` пустой, backend пишет локальную имитацию события в `webhook_logs` со статусом `simulated`.

Чтобы отправить настоящий HTTP-запрос, укажите внешний URL. Встроенный приёмник `http://127.0.0.1:8000/api/dev/webhook-sink` нельзя вызывать из `php artisan serve`: этот сервер однопоточный и запрос к самому себе завершается таймаутом. Запись при этом сохраняется.

## Миграции

```bash
cd backend
php artisan migrate
```

Повторный запуск с очисткой:

```bash
php artisan migrate:fresh --seed
```

## Запуск

Backend:

```bash
cd backend
php artisan serve --host=127.0.0.1 --port=8000
```

Frontend:

```bash
cd frontend
npm run dev -- --host 127.0.0.1 --port 5173
```

Vite проксирует `/api` и `/sanctum` на `http://localhost:8000`, поэтому браузер работает с API как с тем же origin. Авторизация идёт через cookie. Токены не сохраняются в `localStorage`.

Откройте [http://127.0.0.1:5173](http://127.0.0.1:5173).

## Тестовый сценарий

1. Зарегистрируйте администратора на `/register`.
2. На `/dashboard/schedule` выберите рабочие дни, время, групповой формат и вместимость `3`.
3. Скопируйте публичную ссылку с панели.
4. Откройте ссылку и запишите трёх клиентов на один слот. Код каждого клиента — `0000`.
5. Четвёртый клиент должен получить сообщение, что мест нет.
6. Один из трёх клиентов отменяет запись в `/client/bookings`.
7. Четвёртый клиент снова может записаться на этот слот.
8. Администратор видит все бронирования в `/dashboard/bookings`.
9. Клиент видит свои записи в `/client/bookings`.
10. В таблице `webhook_logs` появляется событие `booking.created`.

## Тестовые учётные данные

После `php artisan migrate --seed`:

| Роль | Телефон | Код |
| --- | --- | --- |
| Администратор | `+79000000001` | `0000` |
| Клиент | `+79000000011` | `0000` |

Публичная ссылка сидера: `/booking/demo-studio`.

Новых пользователей можно создавать с любым свободным номером. Код всегда `0000`.

## API

Все ответы имеют вид:

```json
{ "success": true, "message": "OK", "data": {} }
```

Ошибки:

```json
{ "success": false, "message": "Текст ошибки", "errors": {} }
```

### Auth

- `POST /api/auth/send-code` — `{ "phone", "intent" }`, где `intent`: `login`, `register_admin` или `booking`.
- `POST /api/auth/verify-code` — проверка кода и вход в cookie-сессию.
- `POST /api/auth/logout`
- `GET /api/auth/me`

Перед изменяющими запросами SPA вызывает `GET /sanctum/csrf-cookie`.

### Admin

- `GET /api/admin/schedule`
- `POST /api/admin/schedule`
- `PUT /api/admin/schedule`
- `GET /api/admin/bookings`
- `GET /api/admin/dashboard`

### Public booking

- `GET /api/public/{slug}`
- `GET /api/public/{slug}/availability`
- `POST /api/public/{slug}/book` — `{ "date": "2026-12-25", "start_time": "10:00" }`, только для авторизованного клиента.

### Client

- `GET /api/client/bookings`
- `POST /api/client/bookings/{id}/cancel`

Типичные статусы: `200`, `201`, `401`, `403`, `404`, `409`, `422`.

## Webhook

При создании записи listener отправляет:

```json
{
  "event": "booking.created",
  "data": {
    "booking_id": 1,
    "client_name": "Ivan",
    "client_phone": "+79000000000",
    "admin_id": 2,
    "date": "2026-12-25",
    "start_time": "10:00",
    "end_time": "11:00",
    "created_at": "2026-12-24T12:00:00Z"
  }
}
```

Ошибка внешнего сервиса логируется и не отменяет уже созданную запись.

## Тесты

```bash
cd backend
php artisan test
```

## Информация о выполнении тестового задания

**Дата выполнения:** 26.12.2026  
**Фактически затраченное время:** 2 часа 40 минут.

**Инструменты искусственного интеллекта:**
- Cursor AI — разработка, анализ кода, исправление ошибок и тестирование.
