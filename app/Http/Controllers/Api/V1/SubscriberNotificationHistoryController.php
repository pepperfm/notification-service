<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use App\Http\Resources\NotificationMessageResource;
use App\Services\SubscriberDeliveryHistoryService;

/* Отдает историю уведомлений для одного recipient. */
final readonly class SubscriberNotificationHistoryController
{
    /* Валидирует pagination query и возвращает paginated resource collection. */
    public function __invoke(
        Request $request,
        string $recipientId,
        SubscriberDeliveryHistoryService $history,
    ): AnonymousResourceCollection {
        $validator = Validator::make($request->query(), [
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);
        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        return NotificationMessageResource::collection(
            $history->forRecipient($recipientId, $validator->validated()),
        );
    }
}
