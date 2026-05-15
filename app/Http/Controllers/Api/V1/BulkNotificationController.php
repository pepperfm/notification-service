<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\IdempotencyConflictException;
use App\Http\Requests\SubmitBulkNotificationRequest;
use App\Http\Resources\NotificationBatchResource;
use App\Services\SubmitBulkNotificationService;

/* Принимает bulk-заявку и возвращает созданный или найденный batch. */
final readonly class BulkNotificationController
{
    /* Обрабатывает POST /notifications/bulk с учетом idempotency conflict. */
    public function __invoke(
        SubmitBulkNotificationRequest $request,
        SubmitBulkNotificationService $service,
    ): \Illuminate\Http\JsonResponse {
        try {
            $batch = $service->submit($request->validated());
        } catch (IdempotencyConflictException $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 409);
        }

        return NotificationBatchResource::make($batch)
            ->response()
            ->setStatusCode(202);
    }
}
