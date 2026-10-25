<?php

declare(strict_types=1);

namespace Paulmixxx\Telegram\Attribute;

#[\Attribute(\Attribute::TARGET_CLASS | \Attribute::IS_REPEATABLE)]
final readonly class AsTelegramCommand
{
    /** @param string $name команда без слэша: 'start' для «/start» */
    public function __construct(
        public string $name,
        public string $bot = 'default',
    ) {
    }
}
