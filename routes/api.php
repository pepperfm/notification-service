<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\V1\BulkNotificationController;
use App\Http\Controllers\Api\V1\SubscriberNotificationHistoryController;

Route::prefix('v1')->name('api.v1.')->group(static function (): void {
    Route::post('notifications/bulk', BulkNotificationController::class)
        ->name('notifications.bulk.store');

    Route::get('subscribers/{recipientId}/notifications', SubscriberNotificationHistoryController::class)
        ->name('subscribers.notifications.index');
});
