<?php

declare(strict_types=1);

namespace Paulmixxx\Telegram\Tests\Integration\Fixtures;

use Paulmixxx\Telegram\Attribute\AsTelegramCommand;
use Paulmixxx\Telegram\Message;
use Paulmixxx\Telegram\Routing\CommandHandler;

#[AsTelegramCommand('ping', bot: 'alerts')]
final readonly class AlertsPingCommand implements CommandHandler
{
    public function handle(Message $message, string $argument): string
    {
        return 'pong';
    }
}
