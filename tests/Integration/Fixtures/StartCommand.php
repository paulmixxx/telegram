<?php

declare(strict_types=1);

namespace Paulmixxx\Telegram\Tests\Integration\Fixtures;

use Paulmixxx\Telegram\Attribute\AsTelegramCommand;
use Paulmixxx\Telegram\Message;
use Paulmixxx\Telegram\Routing\CommandHandler;

#[AsTelegramCommand('start')]
final readonly class StartCommand implements CommandHandler
{
    public function handle(Message $message, string $argument): string
    {
        return 'start '.$argument;
    }
}
