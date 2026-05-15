<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Database\Factories\NotificationIdempotencyKeyFactory;

/**
 * Таблица: notification_idempotency_keys.
 * PK: id UUID.
 * Fillable: idempotency_key, payload_hash, batch_id, response_status, response_body, completed_at.
 * Casts: response_status=integer, response_body=array, completed_at=datetime.
 * Relations: batch.
 *
 * @property string $id
 * @property string $idempotency_key
 * @property string $payload_hash
 * @property string|null $batch_id
 * @property int|null $response_status
 * @property array<string, mixed>|null $response_body
 * @property \Illuminate\Support\Carbon|null $completed_at
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read NotificationBatch|null $batch
 */
#[Fillable([
    'idempotency_key',
    'payload_hash',
    'batch_id',
    'response_status',
    'response_body',
    'completed_at',
])]
class NotificationIdempotencyKey extends Model
{
    /** @use HasFactory<NotificationIdempotencyKeyFactory> */
    use HasFactory, HasUuids;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'completed_at' => 'datetime',
            'response_body' => 'array',
            'response_status' => 'integer',
        ];
    }

    /**
     * @param array<string, mixed> $responseBody
     * @param NotificationBatch $batch
     * @param int $responseStatus
     */
    public function complete(NotificationBatch $batch, int $responseStatus, array $responseBody): void
    {
        $this->batch()->associate($batch);
        $this->response_status = $responseStatus;
        $this->response_body = $responseBody;
        $this->completed_at = now();
    }

    /* Показывает, что idempotency record уже связан с готовым ответом. */
    public function isCompleted(): bool
    {
        return filled($this->completed_at);
    }

    /**
     * @return BelongsTo<NotificationBatch, $this>
     */
    public function batch(): BelongsTo
    {
        return $this->belongsTo(NotificationBatch::class, 'batch_id');
    }
}
