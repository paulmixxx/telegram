<?php

declare(strict_types=1);

namespace Paulmixxx\Telegram\Tests\Unit;

use Paulmixxx\Telegram\Message;
use Paulmixxx\Telegram\Polling\Poller;
use Paulmixxx\Telegram\Polling\UpdatesProcessed;
use Paulmixxx\Telegram\Routing\CommandHandler;
use Paulmixxx\Telegram\Routing\CommandRouter;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ServiceLocator;

final class PollerTest extends TestCase
{
    public function testRepliesToMessagesAndAdvancesOffset(): void
    {
        $telegram = new FakeTelegram()
            ->willReturnMessages([FakeTelegram::privateMessage('/ping'), FakeTelegram::privateMessage('без ответа')], firstUpdateId: 100)
            ->willReturn(['message_id' => 1])
            ->willReturn([]);
        $poller = new Poller($telegram->bot, $this->router(), new SpyLogger());

        self::assertSame(2, $poller->pollOnce(30));
        self::assertSame(0, $poller->pollOnce(30));

        self::assertSame(3, $telegram->requestCount());
        self::assertSame(['chat_id' => '42', 'text' => 'pong'], $telegram->payload(1));
        self::assertSame(102, $telegram->payload(2)['offset']);
    }

    public function testFailedUpdateIsLoggedAndOthersAreHandled(): void
    {
        $telegram = new FakeTelegram()
            ->willReturnMessages([FakeTelegram::privateMessage('/boom'), FakeTelegram::privateMessage('/ping')])
            ->willReturn(['message_id' => 1]);
        $logger = new SpyLogger();
        $resetter = new SpyResetter();

        new Poller($telegram->bot, $this->router(), $logger, $resetter)->pollOnce(30);

        self::assertSame(['Telegram update failed'], $logger->errors);
        self::assertSame(['chat_id' => '42', 'text' => 'pong'], $telegram->payload(1));
        self::assertSame(2, $resetter->resets, 'Сервисы сбрасываются после каждого обновления, в том числе после ошибки');
    }

    public function testDispatchesEventAfterNonEmptyBatch(): void
    {
        $telegram = new FakeTelegram()
            ->willReturnMessages([FakeTelegram::privateMessage('без ответа')])
            ->willReturn([]);
        $events = new SpyEventDispatcher();
        $poller = new Poller($telegram->bot, $this->router(), new SpyLogger(), events: $events);

        $poller->pollOnce(30);
        $poller->pollOnce(30);

        self::assertEquals([new UpdatesProcessed('default', 1)], $events->events);
    }

    public function testAcknowledgeConfirmsHandledUpdates(): void
    {
        $telegram = new FakeTelegram()
            ->willReturnMessages([FakeTelegram::privateMessage('без ответа')], firstUpdateId: 7)
            ->willReturn([]);
        $poller = new Poller($telegram->bot, $this->router(), new SpyLogger());

        $poller->pollOnce(30);
        $poller->acknowledge();

        self::assertSame(['offset' => 8, 'timeout' => 0, 'allowed_updates' => ['message'], 'limit' => 1], $telegram->payload(1));
    }

    public function testAcknowledgeWithoutUpdatesDoesNothing(): void
    {
        $telegram = new FakeTelegram();

        new Poller($telegram->bot, $this->router(), new SpyLogger())->acknowledge();

        self::assertSame(0, $telegram->requestCount());
    }

    private function router(): CommandRouter
    {
        $handlers = new ServiceLocator([
            'ping' => static fn (): CommandHandler => new class implements CommandHandler {
                public function handle(Message $message, string $argument): string
                {
                    return 'pong';
                }
            },
            'boom' => static fn (): CommandHandler => new class implements CommandHandler {
                public function handle(Message $message, string $argument): never
                {
                    throw new \RuntimeException('boom');
                }
            },
        ]);

        return new CommandRouter($handlers, null, 'easy_bot', true);
    }
}
