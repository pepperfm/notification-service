<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasValues;

/* Приоритеты рассылки, влияющие на выбор очереди обработки. */
enum NotificationPriorityEnum: string
{
    use HasValues;

    case Transactional = 'transactional';
    case Marketing = 'marketing';

    /* Возвращает имя очереди для текущего приоритета уведомления. */
    public function queueName(): string
    {
        return match ($this) {
            self::Transactional => (string) config('notifications.queues.high', 'notifications-high'),
            self::Marketing => (string) config('notifications.queues.default', 'notifications-default'),
        };
    }
}
