# Architecture: Structured Laravel Monolith

## Обзор

Notification Service строится как прагматичный Laravel-way монолит со стандартной структурой фреймворка и тонким сервисным слоем для ключевых use cases. Laravel остается основным application framework: HTTP routing, validation, Eloquent persistence, queue jobs, Horizon, configuration и dependency injection используются напрямую, без тяжелого Domain/Ports/Slices каркаса.

Такой подход подходит для тестового микросервиса: он быстрее читается, проще проверяется и при этом оставляет надежность в явных местах. Бизнес-правила отправки не должны жить в controllers или route closures; они концентрируются в service classes, Eloquent models/enums и queue jobs с четкой ответственностью.

## Причины выбора

- **Тип проекта:** асинхронный notification service для массовой отправки SMS/Email.
- **Tech stack:** PHP 8.4, Laravel 13, PostgreSQL, Redis Queue, Horizon, Pest.
- **Ключевой фактор:** нужно показать надежную доставку, idempotency, retry, приоритеты и тесты без чрезмерной архитектурной церемонии.

## Структура папок

```text
app/
├── Actions/                  # Небольшие одноцелевые use case classes, если service становится слишком широким
├── Contracts/                # Интерфейсы для заменяемых adapters, например notification providers
├── Enums/                    # Backed enums: канал, приоритет, статус доставки, provider result
├── Http/
│   ├── Controllers/Api/      # Тонкие API controllers
│   ├── Requests/             # FormRequest validation для входящих payloads
│   └── Resources/            # JSON resources для API responses
├── Jobs/                     # Queue jobs; вызывают services/adapters и фиксируют retry/failure flow
├── Models/                   # Eloquent models: batch, message, attempt, idempotency record
├── Providers/                # Laravel service providers и bindings adapters
└── Services/                 # Application services: submit bulk, dispatch, status/history queries

config/
├── horizon.php               # Supervisors и очереди приоритетов
├── queue.php                 # Redis queue configuration
└── notifications.php         # Доменные настройки notification service, если понадобится

database/
├── factories/                # Factories для тестов
└── migrations/               # PostgreSQL schema

routes/
├── api.php                   # Versioned JSON API endpoints
├── web.php
└── console.php

tests/
├── Feature/                  # API + queue integration tests
└── Unit/                     # Узкие тесты enums/services/status transitions
```

Папки добавляются по мере необходимости. Если сущность используется только в одном месте, ее не нужно заранее выносить в отдельный слой.

## Правила зависимостей

- Разрешено: `Controller -> Request -> Service -> Eloquent Model`.
- Разрешено: `Job -> Service/Provider adapter -> Eloquent Model`.
- Разрешено: `Service -> Contract interface`, если реализация должна подменяться в tests.
- Разрешено: `Provider -> bind Contract to fake/local adapter`.
- Запрещено: route closures с бизнес-логикой.
- Запрещено: controllers напрямую вызывают SMS/Email provider или вручную управляют retry/status workflow.
- Запрещено: jobs содержат весь use case целиком; job отвечает за queue boundary, retry и вызов нужного service/adaptor.
- Запрещено: создавать `app/Notifications/Domain/Ports/Slices` без отдельного решения о переходе к более строгой архитектуре.

## Коммуникация слоев и модулей

- HTTP controller валидирует вход через `FormRequest`, вызывает application service и возвращает `JsonResource` или explicit JSON response.
- `SubmitBulkNotificationService` создает batch/messages, применяет idempotency key, сохраняет состояние и dispatches jobs в очередь нужного приоритета.
- `SendNotificationJob` загружает message, вызывает dispatch/send service, фиксирует attempt и полагается на Laravel retry для временных ошибок.
- Provider adapters реализуют простой contract и живут за DI binding, чтобы tests могли подставлять fake provider.
- Query service или controller method читает историю подписчика через Eloquent relations/resources, без повторного вычисления статусов на лету.

## Ключевые принципы

1. **Laravel first.** Использовать стандартные Laravel mechanisms: FormRequest, Resources, Eloquent, Jobs, Events where useful, Queue, Horizon, Service Container.
2. **Тонкий HTTP слой.** Controllers не принимают архитектурных решений о доставке, idempotency, provider selection или retry.
3. **Состояние в PostgreSQL, скорость в Redis.** Redis подходит для queue/cache/locks, но delivery records и idempotency outcome должны быть восстановимы из базы.
4. **At-least-once infrastructure, business idempotency.** Queue может повторить job; повторная реальная отправка блокируется уникальными ключами и статусами в БД.
5. **Priority через queue topology.** Транзакционные уведомления идут в high-priority очередь, маркетинговые - в default/low очередь; не имитировать приоритет через `sleep`.
6. **Явные статусы.** `queued`, `sent`, `delivered`, `discarded` выражаются backed enum и меняются через понятные methods/service flow.
7. **Tests доказывают behavior.** Главная ценность tests - доказать API -> database -> queue job -> provider fake -> status transition.

## Примеры кода

### Application service для запуска рассылки

```php
<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\NotificationPriorityEnum;
use App\Http\Requests\SubmitBulkNotificationRequest;
use App\Jobs\SendNotificationJob;
use App\Models\NotificationBatch;
use Illuminate\Support\Facades\DB;

final readonly class SubmitBulkNotificationService
{
    public function submit(SubmitBulkNotificationRequest $request): NotificationBatch
    {
        return DB::transaction(function () use ($request): NotificationBatch {
            $batch = NotificationBatch::createFromRequest($request);

            foreach ($batch->messages as $message) {
                SendNotificationJob::dispatch($message->id)
                    ->onQueue($batch->priority === NotificationPriorityEnum::Transactional
                        ? 'notifications-high'
                        : 'notifications-default');
            }

            return $batch;
        });
    }
}
```

### Provider contract без тяжелого ports layer

```php
<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Models\NotificationMessage;
use App\Support\ProviderSendResult;

interface NotificationProvider
{
    public function send(NotificationMessage $message): ProviderSendResult;
}
```

## Антипаттерны

- Не строить full DDD/Hexagonal каркас ради тестового задания, если стандартные Laravel abstractions уже решают задачу.
- Не размещать idempotency/retry/status transitions в controller.
- Не вызывать provider напрямую из route/controller.
- Не хранить delivery outcome только в Redis/cache.
- Не смешивать high-priority и marketing jobs в одной очереди без отдельного механизма приоритета.
- Не добавлять Kafka/RabbitMQ без явной необходимости: текущий Laravel Queue + Redis/Horizon достаточно для первого production-like решения.
