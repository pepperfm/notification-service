<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Database\Factories\NotificationBatchFactory;
use App\Enums\NotificationChannelEnum;
use App\Enums\NotificationPriorityEnum;

/**
 * Таблица: notification_batches.
 * PK: id UUID.
 * Fillable: idempotency_key, channel, priority, message_subject, message_body, total_recipients, accepted_at.
 * Casts: accepted_at=datetime, channel=NotificationChannelEnum, priority=NotificationPriorityEnum, total_recipients=integer.
 * Relations: messages, idempotencyRecord.
 *
 * @property string $id
 * @property string $idempotency_key
 * @property NotificationChannelEnum $channel
 * @property NotificationPriorityEnum $priority
 * @property string|null $message_subject
 * @property string $message_body
 * @property int $total_recipients
 * @property \Illuminate\Support\Carbon|null $accepted_at
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \Illuminate\Database\Eloquent\Collection<int, NotificationMessage> $messages
 * @property-read NotificationIdempotencyKey|null $idempotencyRecord
 */
#[Fillable([
    'idempotency_key',
    'channel',
    'priority',
    'message_subject',
    'message_body',
    'total_recipients',
    'accepted_at',
])]
class NotificationBatch extends Model
{
    /** @use HasFactory<NotificationBatchFactory> */
    use HasFactory, HasUuids;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'accepted_at' => 'datetime',
            'channel' => NotificationChannelEnum::class,
            'priority' => NotificationPriorityEnum::class,
            'total_recipients' => 'integer',
        ];
    }

    /**
     * @return HasMany<NotificationMessage, $this>
     */
    public function messages(): HasMany
    {
        return $this->hasMany(NotificationMessage::class, 'batch_id');
    }

    /**
     * @return HasOne<NotificationIdempotencyKey, $this>
     */
    public function idempotencyRecord(): HasOne
    {
        return $this->hasOne(NotificationIdempotencyKey::class, 'batch_id');
    }
}
