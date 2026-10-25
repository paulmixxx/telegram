<?php

declare(strict_types=1);

namespace Paulmixxx\Telegram\Attribute;

/**
 * Обработчик сообщений, для которых нет команды: обычный текст и неизвестные команды.
 */
#[\Attribute(\Attribute::TARGET_CLASS)]
final readonly class AsTelegramFallback
{
    public function __construct(
        public string $bot = 'default',
    ) {
    }
}
