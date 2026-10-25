<?php

declare(strict_types=1);

namespace Paulmixxx\Telegram\Tests\Integration\Fixtures;

use Paulmixxx\Telegram\Attribute\AsTelegramFallback;
use Paulmixxx\Telegram\Message;
use Paulmixxx\Telegram\Routing\CommandHandler;

#[AsTelegramFallback]
final readonly class HelpFallback implements CommandHandler
{
    public function handle(Message $message, string $argument): string
    {
        return 'help';
    }
}
