<?php

declare(strict_types=1);

namespace Paulmixxx\Telegram;

/**
 * Входящее текстовое сообщение. Для сообщений без текста (стикер, фото) text — пустая строка.
 */
final readonly class Message
{
    public function __construct(
        public string $chatId,
        public string $chatType,
        public string $text,
        public ?string $fromUsername = null,
    ) {
    }

    public function isPrivate(): bool
    {
        return 'private' === $this->chatType;
    }
}
