<?php

declare(strict_types=1);

namespace Paulmixxx\Telegram;

/**
 * Обновление из getUpdates. message — null для типов, которые пакет пока не разбирает (callback_query и т.п.).
 */
final readonly class Update
{
    public function __construct(
        public int $id,
        public ?Message $message,
    ) {
    }

    /** @param array<mixed> $raw */
    public static function fromArray(array $raw): ?self
    {
        if (!\is_int($raw['update_id'] ?? null)) {
            return null;
        }

        return new self($raw['update_id'], self::message($raw['message'] ?? null));
    }

    private static function message(mixed $raw): ?Message
    {
        if (!\is_array($raw) || !\is_array($raw['chat'] ?? null) || !\is_int($raw['chat']['id'] ?? null)) {
            return null;
        }

        $from = \is_array($raw['from'] ?? null) ? $raw['from'] : [];

        return new Message(
            chatId: (string) $raw['chat']['id'],
            chatType: \is_string($raw['chat']['type'] ?? null) ? $raw['chat']['type'] : '',
            text: \is_string($raw['text'] ?? null) ? $raw['text'] : '',
            fromUsername: \is_string($from['username'] ?? null) ? $from['username'] : null,
        );
    }
}
