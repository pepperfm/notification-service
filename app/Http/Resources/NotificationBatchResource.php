<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Http\Resources\Concerns\SerializesBackedEnums;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\NotificationBatch */
class NotificationBatchResource extends JsonResource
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
            'idempotency_key' => $this->idempotency_key,
            'channel' => $this->enumValue($this->channel),
            'priority' => $this->enumValue($this->priority),
            'message' => [
                'subject' => $this->message_subject,
                'body' => $this->message_body,
            ],
            'total_recipients' => $this->total_recipients,
            'accepted_at' => $this->accepted_at?->toISOString(),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
            'messages' => NotificationMessageResource::collection($this->whenLoaded('messages')),
        ];
    }
}
