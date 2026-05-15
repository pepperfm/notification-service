<?php

declare(strict_types=1);

use App\Enums\NotificationPriorityEnum;
use Tests\TestCase;

uses(TestCase::class);

it('keeps notification queue names and horizon supervisors aligned', function (): void {
    $defaults = config('horizon.defaults');

    expect(config('notifications.queues.high'))->toBe('notifications-high')
        ->and(config('notifications.queues.default'))->toBe('notifications-default')
        ->and(NotificationPriorityEnum::Transactional->queueName())->toBe('notifications-high')
        ->and(NotificationPriorityEnum::Marketing->queueName())->toBe('notifications-default')
        ->and($defaults)->toHaveKeys([
            'supervisor-notifications-high',
            'supervisor-notifications-default',
        ])
        ->and($defaults['supervisor-notifications-high']['queue'])->toBe(['notifications-high'])
        ->and($defaults['supervisor-notifications-default']['queue'])->toBe(['notifications-default'])
        ->and($defaults['supervisor-notifications-high']['balance'])->toBeFalse()
        ->and($defaults['supervisor-notifications-default']['balance'])->toBeFalse();
});
