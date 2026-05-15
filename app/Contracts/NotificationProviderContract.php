<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Models\NotificationMessage;
use App\Support\ProviderSendResult;

/* Контракт provider adapter для отправки уведомления во внешний канал. */
interface NotificationProviderContract
{
    /* Возвращает техническое имя provider для записей попыток доставки. */
    public function name(): string;

    /* Выполняет отправку одного сообщения и возвращает нормализованный результат. */
    public function send(NotificationMessage $message): ProviderSendResult;
}
