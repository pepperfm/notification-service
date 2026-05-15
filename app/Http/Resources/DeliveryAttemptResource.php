<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Http\Resources\Concerns\SerializesBackedEnums;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\NotificationDeliveryAttempt */
class DeliveryAttemptResource extends JsonResource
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
            'message_id' => $this->message_id,
            'attempt_number' => $this->attempt_number,
            'provider' => $this->provider,
            'status_before' => $this->enumValue($this->status_before),
            'status_after' => $this->enumValue($this->status_after),
            'provider_message_id' => $this->provider_message_id,
            'error' => [
                'code' => $this->error_code,
                'message' => $this->error_message,
            ],
            'started_at' => $this->started_at?->toISOString(),
            'finished_at' => $this->finished_at?->toISOString(),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
