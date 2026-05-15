<?php

declare(strict_types=1);

namespace App\Exceptions;

/* Неповторяемая ошибка provider: сообщение переводится в discarded. */
final class PermanentProviderException extends \RuntimeException
{
    public function __construct(
        public readonly string $provider,
        public readonly string $errorCode,
        string $message,
    ) {
        parent::__construct($message);
    }

    /* Фабрика окончательного отказа из-за некорректного получателя. */
    public static function invalidRecipient(string $provider): self
    {
        return new self(
            provider: $provider,
            errorCode: 'invalid_recipient',
            message: 'Recipient address is invalid.',
        );
    }
}
