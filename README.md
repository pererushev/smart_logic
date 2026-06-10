# Notification Service

Микросервис массовых SMS/Email уведомлений на Laravel с RabbitMQ, PostgreSQL и Redis.

## Возможности

- Массовая рассылка по каналам `sms` и `email`
- Приоритизация: `transactional` (очередь `notifications.high`) и `marketing` (`notifications.normal`)
- Статусы доставки: `queued`, `sent`, `delivered`, `discarded`
- Персистентные очереди RabbitMQ (at-least-once)
- Идемпотентность запросов через Redis + уникальный ключ в БД
- Защита от повторной отправки на уровне бизнес-логики (exactly-once processing)
- Автоматические retry при временных сбоях провайдера
- Mock-провайдеры SMS/Email для тестирования без внешних шлюзов

## Быстрый старт (Docker)

### Требования

- Docker и Docker Compose

### Запуск одной командой

```bash
docker compose up --build
```

После старта:

| Сервис | URL |
|--------|-----|
| API | http://localhost:8080 |
| Swagger UI | http://localhost:8080/api/documentation |
| RabbitMQ Management | http://localhost:15672 (guest/guest) |

### Пример запроса — массовая рассылка

```bash
curl -X POST http://localhost:8080/api/v1/notifications/bulk \
  -H "Content-Type: application/json" \
  -d '{
    "channel": "sms",
    "priority": "transactional",
    "message": "Ваш код доступа: 4821",
    "subscriber_ids": ["user-1", "user-2"],
    "idempotency_key": "req-2026-06-10-001"
  }'
```

Ответ `202 Accepted`:

```json
{
  "bulk_dispatch_id": "uuid",
  "notification_ids": ["uuid", "uuid"],
  "duplicate": false
}
```

### Пример — статусы подписчика

```bash
curl http://localhost:8080/api/v1/subscribers/user-1/notifications
```

Опциональный фильтр: `?status=delivered`

## API

| Метод | Endpoint | Описание |
|-------|----------|----------|
| POST | `/api/v1/notifications/bulk` | Запуск массовой рассылки |
| GET | `/api/v1/subscribers/{subscriberId}/notifications` | История уведомлений подписчика |

Полная спецификация: **Swagger UI** — http://localhost:8080/api/documentation

**Postman-коллекция:** импортируйте файл [`postman/Notification-Service.postman_collection.json`](postman/Notification-Service.postman_collection.json) в Postman или Insomnia. Переменная `baseUrl` по умолчанию — `http://localhost:8080`.

### Mock-провайдеры (для тестов)

Поведение зависит от префикса `subscriber_id`:

| Префикс | Результат |
|---------|-----------|
| `invalid-*` | Статус `discarded` (постоянная ошибка) |
| `unavailable-*` | Временная ошибка, retry |
| `pending-*` | Статус `sent` (без подтверждения доставки) |
| остальные | Статус `delivered` |

## Архитектура

```
Client → API → PostgreSQL (notifications)
              ↓
         RabbitMQ (high / normal queues)
              ↓
         Queue Worker → Mock Provider → обновление статуса в PostgreSQL
              
Idempotency: Redis + unique(idempotency_key)
```

Worker обрабатывает очереди в порядке: `notifications.high`, затем `notifications.normal`.

## Локальная разработка без Docker

```bash
composer install
cp .env.example .env
php artisan key:generate
# Настройте PostgreSQL, RabbitMQ, Redis в .env
php artisan migrate
php artisan serve
php artisan queue:work rabbitmq --queue=notifications.high,notifications.normal
```

## Тесты

```bash
composer install
php artisan test
```

Интеграционные тесты проверяют цепочку: API → очередь → провайдер → статус в БД.

## Остановка

```bash
docker compose down
```

С удалением данных:

```bash
docker compose down -v
```
