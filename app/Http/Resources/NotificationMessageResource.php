<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Http\Resources\Concerns\SerializesBackedEnums;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\NotificationMessage */
class NotificationMessageResource extends JsonResource
{
    use SerializesBackedEnums;

    /**
     * @param Request $request
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'batch_id' => $this->batch_id,
            'recipient_id' => $this->recipient_id,
            'status' => $this->enumValue($this->status),
            'provider_message_id' => $this->provider_message_id,
            'last_error' => [
                'code' => $this->last_error_code,
                'message' => $this->last_error_message,
            ],
            'queued_at' => $this->queued_at?->toISOString(),
            'sent_at' => $this->sent_at?->toISOString(),
            'delivered_at' => $this->delivered_at?->toISOString(),
            'discarded_at' => $this->discarded_at?->toISOString(),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
            'batch' => $this->whenLoaded('batch', fn(): array => [
                'id' => $this->batch->id,
                'channel' => $this->enumValue($this->batch->channel),
                'priority' => $this->enumValue($this->batch->priority),
                'message_subject' => $this->batch->message_subject,
            ]),
            'attempts' => DeliveryAttemptResource::collection($this->whenLoaded('attempts')),
        ];
    }
}
