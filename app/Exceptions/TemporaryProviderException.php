<?php

declare(strict_types=1);

namespace App\Exceptions;

/* Retryable ошибка provider: job должен быть повторен очередью. */
final class TemporaryProviderException extends \RuntimeException
{
    public function __construct(
        public readonly string $provider,
        public readonly string $errorCode,
        string $message,
    ) {
        parent::__construct($message);
    }

    /* Фабрика стандартной временной недоступности provider. */
    public static function unavailable(string $provider): self
    {
        return new self(
            provider: $provider,
            errorCode: 'temporary_unavailable',
            message: 'Notification provider is temporarily unavailable.',
        );
    }
}
