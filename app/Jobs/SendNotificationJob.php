<?php

declare(strict_types=1);

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use App\Services\SendNotificationService;
use Illuminate\Queue\Attributes\Backoff;
use Illuminate\Queue\Attributes\Timeout;
use Illuminate\Queue\Attributes\Tries;

/* Queue job для отправки одного NotificationMessage через provider. */
#[Tries(2), Timeout(30), Backoff([1, 5, 10])]
final class SendNotificationJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly string $messageId,
    ) {
    }

    /* Делегирует бизнес-логику отправки сервису доставки. */
    public function handle(SendNotificationService $service): void
    {
        $service->send($this->messageId);
    }

    /* После исчерпания retries фиксирует сообщение как discarded. */
    public function failed(\Throwable $e): void
    {
        app(SendNotificationService::class)->markRetryExhausted($this->messageId, $e);
    }

    /**
     * @return array<int, string>
     */
    public function tags(): array
    {
        return [
            'notification',
            "notification-message:$this->messageId",
        ];
    }
}
