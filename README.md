# Notification Service

Laravel 13 микросервис для массовой отправки SMS/Email уведомлений. Сервис принимает bulk-заявку, сохраняет batch/messages с UUID identifiers, кладет per-recipient jobs в Redis queues и ведет историю delivery attempts.

## Стек

- PHP 8.4, Laravel 13
- PostgreSQL, Redis, Laravel Queue, Horizon
- Pest 4, Pint, Larastan
- Docker Compose / Laravel Sail

## Быстрый старт

Требования:

- Docker с Compose plugin
- GNU Make
- Git

Первый запуск после `git clone`:

```bash
make bootstrap
```

Команда делает полный локальный bootstrap:

- создает `.env` из `.env.example`, если файла еще нет;
- проставляет `WWWUSER` / `WWWGROUP` из текущих `id -u` / `id -g`;
- делает `./sail up -d --build`;
- ставит Composer dependencies внутри контейнера;
- генерирует `APP_KEY`, только если он пустой;
- запускает migrations.

Приложение слушает `APP_PORT` из `.env`, по умолчанию `http://localhost`. Если порт `80` занят, укажи другой порт:

```dotenv
APP_PORT=81
```

После изменения порта перезапусти контейнеры:

```bash
make restart
```

## Ежедневные команды

Повторно поднять проект:

```bash
make up
```

Остановить контейнеры:

```bash
make stop
```

Остановить и удалить контейнеры/сети:

```bash
make down
```

Проверить состояние контейнеров:

```bash
make ps
```

Применить миграции:

```bash
make migrate
```

Обновить проект после pull:

```bash
make deploy
```

Запустить Horizon:

```bash
make horizon
```

## Проверка

Тесты:

```bash
make test
```

Форматирование:

```bash
make pint
```

Полная локальная проверка:

```bash
make check
```

## Очереди

Очереди задаются в `config/notifications.php`:

- `notifications-high` - transactional notifications.
- `notifications-default` - marketing notifications.

В Horizon настроены отдельные supervisors для этих очередей. Это важно: strict priority не завязан на порядок queues внутри одного auto-balanced supervisor.

## API

### POST `/api/v1/notifications/bulk`

Создает batch и ставит send jobs в очередь. Idempotency key можно передать заголовком `Idempotency-Key` или полем `idempotency_key`.

```bash
curl -X POST http://localhost/api/v1/notifications/bulk \
  -H 'Content-Type: application/json' \
  -H 'Idempotency-Key: demo-key-1' \
  -d '{
    "channel": "sms",
    "priority": "transactional",
    "message": {
      "subject": "Login code",
      "body": "Your login code is 123456."
    },
    "recipients": ["subscriber-1", "subscriber-2"]
  }'
```

Response `202 Accepted`:

```json
{
  "data": {
    "id": "019e324d-...",
    "idempotency_key": "demo-key-1",
    "channel": "sms",
    "priority": "transactional",
    "message": {
      "subject": "Login code",
      "body": "Your login code is 123456."
    },
    "total_recipients": 2,
    "messages": [
      {
        "id": "019e324e-...",
        "recipient_id": "subscriber-1",
        "status": "queued",
        "provider_message_id": null
      }
    ]
  }
}
```

Idempotency behavior:

- Same key + same payload returns the original batch and does not create duplicate messages/jobs.
- Same key + different payload returns `409 Conflict`.
- Payload hash normalizes recipient order before comparison.

### GET `/api/v1/subscribers/{recipientId}/notifications`

Возвращает историю уведомлений подписчика newest first. Поддерживает `page` и `per_page` (`1..100`).

```bash
curl 'http://localhost/api/v1/subscribers/subscriber-1/notifications?per_page=15'
```

Response `200 OK`:

```json
{
  "data": [
    {
      "id": "019e3250-...",
      "recipient_id": "subscriber-1",
      "status": "delivered",
      "provider_message_id": "sms-019e3250-...",
      "last_error": {
        "code": null,
        "message": null
      },
      "batch": {
        "id": "019e324d-...",
        "channel": "sms",
        "priority": "transactional",
        "message_subject": "Login code"
      },
      "attempts": []
    }
  ],
  "links": {},
  "meta": {}
}
```

## Delivery statuses

- `queued` - сообщение принято и job поставлен в очередь.
- `sent` - provider принял сообщение, финальная delivery confirmation еще не получена.
- `delivered` - provider сообщил успешную доставку.
- `discarded` - сообщение больше не будет отправляться: permanent provider failure или исчерпаны retries.

## Fake providers

Provider выбирается по `channel`:

- `sms` -> `NOTIFICATIONS_SMS_PROVIDER=fake-sms`
- `email` -> `NOTIFICATIONS_EMAIL_PROVIDER=fake-email`

Режимы fake providers:

- `sent`
- `delivered`
- `temporary_failure`
- `permanent_failure`

Переменные:

```dotenv
NOTIFICATIONS_FAKE_SMS_MODE=delivered
NOTIFICATIONS_FAKE_EMAIL_MODE=delivered
```

Temporary failure бросает retryable exception, job повторяется с backoff `[1, 5, 10]`. Permanent failure переводит message в `discarded` без повторной отправки.

## Логи

Runtime logging намеренно минимальный: сервис не пишет success/debug события для обычной отправки, чтения истории, provider fakes и idempotent replay. Сейчас логируются только failure-события, которые не должны потеряться: permanent discard и исчерпание retries. Тело сообщения и одноразовые коды не пишутся в runtime logs.
