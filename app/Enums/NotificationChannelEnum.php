<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasValues;

/* Каналы, через которые сервис может отправлять уведомления. */
enum NotificationChannelEnum: string
{
    use HasValues;

    case Sms = 'sms';
    case Email = 'email';
}
