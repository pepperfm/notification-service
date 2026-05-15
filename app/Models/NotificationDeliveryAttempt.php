<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Database\Factories\NotificationDeliveryAttemptFactory;
use App\Enums\DeliveryStatusEnum;
use App\Support\ProviderSendResult;

/**
 * Таблица: notification_delivery_attempts.
 * PK: id UUID.
 * Fillable: message_id, attempt_number, provider, status_before, status_after, provider_message_id,
 * error_code, error_message, started_at, finished_at.
 * Casts: attempt_number=integer, status_before/status_after=DeliveryStatusEnum,
 * started_at/finished_at=datetime.
 * Relations: message.
 *
 * @property string $id
 * @property string $message_id
 * @property int $attempt_number
 * @property string $provider
 * @property DeliveryStatusEnum $status_before
 * @property DeliveryStatusEnum|null $status_after
 * @property string|null $provider_message_id
 * @property string|null $error_code
 * @property string|null $error_message
 * @property \Illuminate\Support\Carbon|null $started_at
 * @property \Illuminate\Support\Carbon|null $finished_at
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read NotificationMessage $message
 */
#[Fillable([
    'message_id',
    'attempt_number',
    'provider',
    'status_before',
    'status_after',
    'provider_message_id',
    'error_code',
    'error_message',
    'started_at',
    'finished_at',
])]
class NotificationDeliveryAttempt extends Model
{
    /** @use HasFactory<NotificationDeliveryAttemptFactory> */
    use HasFactory, HasUuids;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'attempt_number' => 'integer',
            'finished_at' => 'datetime',
            'started_at' => 'datetime',
            'status_after' => DeliveryStatusEnum::class,
            'status_before' => DeliveryStatusEnum::class,
        ];
    }

    /* Завершает attempt финальным статусом и деталями provider результата. */
    public function finish(DeliveryStatusEnum $statusAfter, ?ProviderSendResult $result = null): void
    {
        $this->status_after = $statusAfter;
        $this->finished_at = now();

        if ($result instanceof ProviderSendResult) {
            $this->provider_message_id = $result->providerMessageId;
            $this->error_code = $result->errorCode;
            $this->error_message = $result->errorMessage;
        }
    }

    /**
     * @return BelongsTo<NotificationMessage, $this>
     */
    public function message(): BelongsTo
    {
        return $this->belongsTo(NotificationMessage::class, 'message_id');
    }
}
