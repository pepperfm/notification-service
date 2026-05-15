# Notification Service

## Обзор

Notification Service - Laravel-микросервис для массовой отправки SMS и Email уведомлений. Контекст создан по `TZ.pdf` и текущему состоянию репозитория: приложение пока является базовым Laravel 13 скелетом с PostgreSQL, Redis, Horizon, Sail и Pest.

Сервис должен принимать API-запрос на рассылку, сохранять намерение отправки, ставить задания в очередь с учетом приоритета, вызывать внешние SMS/Email provider adapters и хранить историю статусов доставки по каждому подписчику.

## Основные возможности

- API запуска массовой рассылки по каналу `sms` или `email`.
- Передача текста сообщения и массива идентификаторов получателей.
- Приоритезация трафика: транзакционные уведомления должны обгонять маркетинговые.
- История и текущий статус всех уведомлений конкретного подписчика.
- Статусы доставки: `queued`, `sent`, `delivered`, `discarded`.
- Retry при временной недоступности provider adapters.
- Idempotency для защиты от повторной отправки одного и того же сообщения.
- Интеграционные тесты всей цепочки: queue -> database status changes -> provider adapter call.
- Запуск окружения одной командой через Docker Compose.
- Описание API через OpenAPI/Swagger или Postman collection.

## Технологический стек

- **Язык:** PHP 8.4
- **Framework:** Laravel 13.9
- **Database:** PostgreSQL 17 через `pgsql`
- **Queue / broker:** Laravel Queue на Redis в текущем скелете; ТЗ допускает Kafka/RabbitMQ, но текущий стек уже содержит Redis + Horizon
- **Cache / in-memory:** Redis
- **Queue dashboard:** Laravel Horizon 5
- **DTO / data mapping:** `spatie/laravel-data` 4
- **API docs tooling:** `pepperfm/swagger-nuxt-ui-for-laravel`
- **Testing:** Pest 4, PHPUnit 12
- **Static analysis / style:** Larastan 3, Pint 1
- **Local runtime:** Laravel Sail, `compose.yml`

## Текущее состояние репозитория

- Базовый Laravel skeleton без доменных моделей уведомлений.
- Есть `app/Models/User.php`, стандартные migrations для users/cache/jobs и примерные Pest tests.
- `compose.yml` уже поднимает `app`, `pgsql`, `redis`.
- `.env.example` настроен на `DB_CONNECTION=pgsql`, `QUEUE_CONNECTION=redis`, `CACHE_STORE=redis`, `SESSION_DRIVER=redis`.
- `config/horizon.php` установлен, но очереди пока ограничены `default`.
- В базе по Boost `database-schema` таблиц сейчас нет, migrations еще не применены в активном окружении.
- Каталог `.git` существует, но пустой: `git status` не работает, поэтому AI Factory настроен в no-git mode.

## Архитектурные заметки

Выбранный базовый подход: Structured Laravel Monolith. Проект развивается как обычное Laravel-приложение со стандартными директориями `app/Models`, `app/Http`, `app/Jobs`, `app/Services`, `app/Enums`, `app/Contracts` и точечными adapters для SMS/Email providers.

Причина выбора: для тестового notification service важнее быстро читаемый Laravel-way код, надежная очередь, idempotency, retry и интеграционные тесты, чем тяжелый Domain/Ports/Slices каркас. Бизнес-логика не должна попадать в controllers/routes, но ее достаточно держать в application services, Eloquent models/enums и queue jobs с четкой ответственностью.

## Нефункциональные требования

- **Reliability:** persisted queue, retry, at-least-once delivery, бизнес-идемпотентность для приближения к exactly-once на уровне отправки.
- **Idempotency:** повторный входящий запрос не должен создавать повторную реальную отправку.
- **Observability:** структурные logs для batch/request id, recipient id, provider, status transition и failed attempts.
- **Testing:** feature/integration tests для API, queue jobs, status transitions и provider fakes.
- **Docker:** `docker compose up` должен поднимать app, database, broker/cache.
- **API contract:** публичные endpoints должны быть документированы через OpenAPI/Swagger или Postman.

## Архитектура

Подробные архитектурные правила находятся в `.ai-factory/ARCHITECTURE.md`.

**Pattern:** Structured Laravel Monolith
