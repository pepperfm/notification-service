<?php

declare(strict_types=1);

return [
    'queues' => [
        'high' => env('NOTIFICATIONS_HIGH_QUEUE', 'notifications-high'),
        'default' => env('NOTIFICATIONS_DEFAULT_QUEUE', 'notifications-default'),
    ],

    'providers' => [
        'sms' => env('NOTIFICATIONS_SMS_PROVIDER', 'fake-sms'),
        'email' => env('NOTIFICATIONS_EMAIL_PROVIDER', 'fake-email'),
    ],

    'fake' => [
        'sms' => [
            'mode' => env('NOTIFICATIONS_FAKE_SMS_MODE', 'delivered'),
        ],

        'email' => [
            'mode' => env('NOTIFICATIONS_FAKE_EMAIL_MODE', 'delivered'),
        ],
    ],
];
