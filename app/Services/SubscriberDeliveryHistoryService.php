<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;
use App\Models\NotificationMessage;

/* Читает историю доставки сообщений для конкретного recipient. */
final readonly class SubscriberDeliveryHistoryService
{
    /**
     * @param array<string, mixed> $pagination
     * @param string $recipientId
     *
     * @return LengthAwarePaginator<int, NotificationMessage>
     */
    public function forRecipient(string $recipientId, array $pagination): LengthAwarePaginator
    {
        $page = Arr::int($pagination, 'page', 1);
        $perPage = Arr::int($pagination, 'per_page', 15);

        return NotificationMessage::query()
            ->with([
                'attempts' => static fn($query) => $query->oldest('attempt_number'),
                'batch',
            ])
            ->where('recipient_id', $recipientId)
            ->latest()
            ->latest('id')
            ->paginate($perPage, ['*'], 'page', $page)
            ->withQueryString();
    }
}
