<?php

declare(strict_types=1);

namespace Paulmixxx\Telegram\Exception;

/**
 * Бот заблокирован пользователем, удалён из чата или чата нет: повторять отправку бессмысленно.
 */
final class ChatUnavailableException extends TelegramApiException
{
    public function __construct(
        public readonly string $chatId,
        string $description,
        int $errorCode,
    ) {
        parent::__construct(\sprintf('Telegram chat %s is unavailable: %s', $chatId, $description), $errorCode);
    }
}
