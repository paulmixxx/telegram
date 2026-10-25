<?php

declare(strict_types=1);

namespace Paulmixxx\Telegram\Tests\Integration\Fixtures;

use Paulmixxx\Telegram\Bot;

final readonly class BotConsumer
{
    public function __construct(
        public Bot $bot,
        public Bot $alertsBot,
    ) {
    }
}
