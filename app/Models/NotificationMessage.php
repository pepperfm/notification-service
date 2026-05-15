<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Database\Factories\NotificationMessageFactory;
use App\Enums\DeliveryStatusEnum;
use App\Support\ProviderSendResult;

/**
 * Таблица: notification_messages.
 * PK: id UUID.
 * Fillable: batch_id, recipient_id, status, queued_at, sent_at, delivered_at, discarded_at,
 * provider_message_id, last_error_code, last_error_message.
 * Casts: status=DeliveryStatusEnum, queued_at/sent_at/delivered_at/discarded_at=datetime.
 * Relations: batch, attempts.
 *
 * @property string $id
 * @property string $batch_id
 * @property string $recipient_id
 * @property DeliveryStatusEnum $status
 * @property \Illuminate\Support\Carbon|null $queued_at
 * @property \Illuminate\Support\Carbon|null $sent_at
 * @property \Illuminate\Support\Carbon|null $discarded_at
 * @property \Illuminate\Support\Carbon|null $delivered_at
 * @property string|null $provider_message_id
 * @property string|null $last_error_code
 * @property string|null $last_error_message
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read NotificationBatch $batch
 * @property-read \Illuminate\Database\Eloquent\Collection<int, NotificationDeliveryAttempt> $attempts
 */
#[Fillable([
    'batch_id',
    'recipient_id',
    'status',
    'queued_at',
    'sent_at',
    'delivered_at',
    'discarded_at',
    'provider_message_id',
    'last_error_code',
    'last_error_message',
])]
class NotificationMessage extends Model
{
    /** @use HasFactory<NotificationMessageFactory> */
    use HasFactory, HasUuids;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'discarded_at' => 'datetime',
            'delivered_at' => 'datetime',
            'queued_at' => 'datetime',
            'sent_at' => 'datetime',
            'status' => DeliveryStatusEnum::class,
        ];
    }

    /* Проверяет, находится ли сообщение в финальном статусе. */
    public function isTerminal(): bool
    {
        return $this->deliveryStatus()->isTerminal();
    }

    /* Фиксирует, что provider принял сообщение к отправке. */
    public function markSent(string $providerMessageId): void
    {
        $this->transitionTo(DeliveryStatusEnum::Sent, providerMessageId: $providerMessageId);
    }

    /* Фиксирует успешную доставку сообщения. */
    public function markDelivered(string $providerMessageId): void
    {
        $this->transitionTo(DeliveryStatusEnum::Delivered, providerMessageId: $providerMessageId);
    }

    /* Фиксирует окончательный отказ без дальнейших retry. */
    public function markDiscarded(?string $errorCode = null, ?string $errorMessage = null): void
    {
        $this->transitionTo(
            DeliveryStatusEnum::Discarded,
            errorCode: $errorCode,
            errorMessage: $errorMessage,
        );
    }

    /* Применяет нормализованный результат provider к сообщению. */
    public function applyProviderResult(ProviderSendResult $result): void
    {
        $this->transitionTo(
            next: $result->deliveryStatus(),
            providerMessageId: $result->providerMessageId,
            errorCode: $result->errorCode,
            errorMessage: $result->errorMessage,
        );
    }

    /* Центральное место проверки и применения переходов статуса. */
    private function transitionTo(
        DeliveryStatusEnum $next,
        ?string $providerMessageId = null,
        ?string $errorCode = null,
        ?string $errorMessage = null,
    ): void {
        $current = $this->deliveryStatus();

        if (!$current->canTransitionTo($next)) {
            throw new \LogicException("Cannot transition notification message $this->id from $current->value to $next->value.");
        }

        $this->status = $next;

        if (filled($providerMessageId)) {
            $this->provider_message_id = $providerMessageId;
        }
        if (filled($errorCode)) {
            $this->last_error_code = $errorCode;
        }
        if (filled($errorMessage)) {
            $this->last_error_message = $errorMessage;
        }

        match ($next) {
            DeliveryStatusEnum::Queued => null,
            DeliveryStatusEnum::Sent => $this->sent_at ??= now(),
            DeliveryStatusEnum::Delivered => $this->markDeliveredTimestamps(),
            DeliveryStatusEnum::Discarded => $this->discarded_at ??= now(),
        };
    }

    /* Безопасно возвращает enum даже если модель еще не применила cast. */
    private function deliveryStatus(): DeliveryStatusEnum
    {
        $status = $this->getAttribute('status');
        if ($status instanceof DeliveryStatusEnum) {
            return $status;
        }

        return DeliveryStatusEnum::from($status ?? DeliveryStatusEnum::Queued->value);
    }

    /* Delivered всегда подразумевает, что сообщение уже было sent. */
    private function markDeliveredTimestamps(): void
    {
        $this->sent_at ??= now();
        $this->delivered_at ??= now();
    }

    /**
     * @return BelongsTo<NotificationBatch, $this>
     */
    public function batch(): BelongsTo
    {
        return $this->belongsTo(NotificationBatch::class, 'batch_id');
    }

    /**
     * @return HasMany<NotificationDeliveryAttempt, $this>
     */
    public function attempts(): HasMany
    {
        return $this->hasMany(NotificationDeliveryAttempt::class, 'message_id');
    }
}
