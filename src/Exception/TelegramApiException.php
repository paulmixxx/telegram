<?php

declare(strict_types=1);

namespace Paulmixxx\Telegram\Exception;

class TelegramApiException extends \RuntimeException
{
    public static function failed(string $method, string $description, int $errorCode = 0, ?\Throwable $previous = null): self
    {
        return new self(\sprintf('Telegram %s failed: %s', $method, $description), $errorCode, $previous);
    }
}
